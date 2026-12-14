<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cuaca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    /**
     * Helper HTTP client dengan IPv4 paksa & timeout 20 detik agar tidak kena cURL error 28 di Windows
     */
    private function httpClient()
    {
        return Http::withOptions([
            'force_ip_resolve' => 'v4',
            'connect_timeout' => 10,
        ])
            ->withHeaders([
                'Accept' => 'application/json',
                'User-Agent' => 'AgrilinkID/1.0 (https://github.com/Kendramaaa/AgrilinkID)',
            ])
            ->timeout(20)
            ->retry(2, 500);
    }

    public function index(Request $request)
    {
        $kota = trim($request->query('kota', 'Bandung'));
        $weatherApiKey = env('OPENWEATHER_API_KEY');

        if (empty($weatherApiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'OPENWEATHER_API_KEY belum dikonfigurasi di file .env backend.',
            ], 500);
        }

        $cacheKey = 'cuaca_realtime_' . strtolower($kota);

        try {
            $dataCuaca = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($kota, $weatherApiKey) {
                // 1. Ambil cuaca real-time & koordinat dari OpenWeatherMap API
                $currentRes = $this->httpClient()->get('https://api.openweathermap.org/data/2.5/weather', [
                    'q' => $kota . ',ID',
                    'appid' => $weatherApiKey,
                    'units' => 'metric',
                    'lang' => 'id',
                ]);

                if (!$currentRes->successful()) {
                    throw new \RuntimeException('Kota tidak ditemukan atau server cuaca sedang lambat.', $currentRes->status());
                }

                $raw = $currentRes->json();
                $suhu = (float) ($raw['main']['temp'] ?? 0);
                $kelembaban = (int) ($raw['main']['humidity'] ?? 0);
                $kondisi = ucfirst($raw['weather'][0]['description'] ?? '');
                $weatherMain = strtolower($raw['weather'][0]['main'] ?? '');
                $kecepatanAngin = round(($raw['wind']['speed'] ?? 0) * 3.6, 1);
                $namaKota = $raw['name'] ?? ucfirst($kota);
                $lat = $raw['coord']['lat'] ?? null;
                $lon = $raw['coord']['lon'] ?? null;

                // 2. Ambil data agroklimat real-time (elevasi mdpl & kelembaban tanah) dari Open-Meteo API
                $elevasi = 100;
                $soilMoisture = null;

                if ($lat !== null && $lon !== null) {
                    try {
                        $agroRes = $this->httpClient()->get('https://api.open-meteo.com/v1/forecast', [
                            'latitude' => $lat,
                            'longitude' => $lon,
                            'current' => 'soil_moisture_0_to_1cm',
                        ]);

                        if ($agroRes->successful()) {
                            $agroJson = $agroRes->json();
                            $elevasi = (int) round($agroJson['elevation'] ?? 100);
                            $soilMoisture = $agroJson['current']['soil_moisture_0_to_1cm'] ?? null;
                        }
                    } catch (\Throwable $e) {
                        // Lanjut tetap jalan meskipun Open-Meteo sedang lambat
                    }
                }

                // 3. Ambil 3 komoditas pertanian secara LIVE dari Wikipedia Indonesia API
                $komoditasLive = $this->fetchTanamanLiveDariWikipedia(
                    $suhu,
                    $kelembaban,
                    $kondisi,
                    $weatherMain,
                    $elevasi,
                    $soilMoisture,
                    $namaKota
                );

                return [
                    'kota' => $namaKota,
                    'kondisi' => $kondisi,
                    'suhu' => $suhu,
                    'kelembaban' => $kelembaban,
                    'kecepatan_angin' => $kecepatanAngin,
                    'elevasi_mdpl' => $elevasi,
                    'kelembaban_tanah' => $soilMoisture,
                    'updated_at' => isset($raw['dt']) ? date('c', $raw['dt']) : now()->toIso8601String(),
                    'rekomendasi_tanam' => $this->buatRekomendasi($suhu, $kondisi, $weatherMain, $soilMoisture),
                    'rekomendasi_komoditas' => $komoditasLive,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Data cuaca & rekomendasi real-time berhasil diambil',
                'data' => $dataCuaca,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getCode() === 404
                    ? "Kota '{$kota}' tidak ditemukan."
                    : 'Koneksi ke server cuaca sedang lambat (timeout). Silakan coba muat ulang beberapa detik lagi.',
            ], $e->getCode() === 404 ? 404 : 504);
        }
    }

    public function forecast(Request $request)
    {
        $kota = trim($request->query('kota', 'Bandung'));
        $weatherApiKey = env('OPENWEATHER_API_KEY');

        if (empty($weatherApiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'OPENWEATHER_API_KEY belum dikonfigurasi di file .env backend.',
            ], 500);
        }

        $cacheKey = 'prakiraan_5hari_' . strtolower($kota);

        try {
            $dataForecast = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($kota, $weatherApiKey) {
                $response = $this->httpClient()->get('https://api.openweathermap.org/data/2.5/forecast', [
                    'q' => $kota . ',ID',
                    'appid' => $weatherApiKey,
                    'units' => 'metric',
                    'lang' => 'id',
                ]);

                if (!$response->successful()) {
                    throw new \RuntimeException('Gagal mengambil prakiraan cuaca 5 hari.', $response->status());
                }

                $json = $response->json();
                $list = $json['list'] ?? [];
                $namaKota = $json['city']['name'] ?? ucfirst($kota);
                $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

                $perTanggal = [];
                foreach ($list as $item) {
                    $timestamp = $item['dt'];
                    $tgl = date('Y-m-d', $timestamp);

                    if (!isset($perTanggal[$tgl])) {
                        $hariIdx = (int) date('w', $timestamp);
                        $perTanggal[$tgl] = [
                            'hari' => $namaHari[$hariIdx] . ' (' . date('d/m', $timestamp) . ')',
                            'kondisi' => ucfirst($item['weather'][0]['description'] ?? ''),
                            'suhu_min' => $item['main']['temp_min'],
                            'suhu_max' => $item['main']['temp_max'],
                            'kelembaban' => [$item['main']['humidity']],
                        ];
                    } else {
                        $perTanggal[$tgl]['suhu_min'] = min($perTanggal[$tgl]['suhu_min'], $item['main']['temp_min']);
                        $perTanggal[$tgl]['suhu_max'] = max($perTanggal[$tgl]['suhu_max'], $item['main']['temp_max']);
                        $perTanggal[$tgl]['kelembaban'][] = $item['main']['humidity'];
                    }
                }

                $prakiraan = [];
                foreach (array_slice(array_values($perTanggal), 0, 5) as $hariData) {
                    $avgHum = (int) round(array_sum($hariData['kelembaban']) / count($hariData['kelembaban']));
                    $prakiraan[] = [
                        'hari' => $hariData['hari'],
                        'kondisi' => $hariData['kondisi'],
                        'suhu_min' => round($hariData['suhu_min']),
                        'suhu_max' => round($hariData['suhu_max']),
                        'kelembaban' => $avgHum,
                    ];
                }

                return [
                    'kota' => $namaKota,
                    'prakiraan' => $prakiraan,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Prakiraan cuaca 5 hari real-time berhasil diambil',
                'data' => $dataForecast,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil prakiraan cuaca 5 hari karena koneksi lambat.',
            ], 504);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kota' => 'required|string|max:100',
            'kondisi' => 'required|string|max:100',
            'suhu' => 'required|numeric',
            'kelembaban' => 'required|integer|min:0|max:100',
            'kecepatan_angin' => 'required|numeric|min:0',
            'rekomendasi_tanam' => 'nullable|string',
        ]);

        $cuaca = Cuaca::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data cuaca berhasil ditambahkan',
            'data' => $cuaca,
        ], 201);
    }

    private function buatRekomendasi(float $suhu, string $kondisi, string $weatherMain, ?float $soilMoisture): string
    {
        $isRain = in_array($weatherMain, ['rain', 'drizzle', 'thunderstorm']) || str_contains(strtolower($kondisi), 'hujan');
        $infoTanah = $soilMoisture !== null ? ' (kelembaban tanah ' . round($soilMoisture * 100) . '%)' : '';

        if ($isRain) {
            return "Kondisi hujan/basah{$infoTanah}: tunda penyemprotan pupuk daun & pastikan saluran drainase lancar.";
        }

        if ($suhu >= 30) {
            return "Suhu udara {$suhu}°C cukup terik{$infoTanah}: lakukan penyiraman pagi dan sore hari.";
        }

        return "Cuaca {$kondisi} ({$suhu}°C){$infoTanah} kondusif untuk pemupukan dan perawatan tanaman.";
    }

    private function fetchTanamanLiveDariWikipedia(
        float $suhu,
        int $kelembaban,
        string $kondisi,
        string $weatherMain,
        int $elevasi,
        ?float $soilMoisture,
        string $namaKota
    ): array {
        $isRain = in_array($weatherMain, ['rain', 'drizzle', 'thunderstorm']) || str_contains(strtolower($kondisi), 'hujan');
        $persenTanah = $soilMoisture !== null ? round($soilMoisture * 100) : null;

        // Pilih 3 komoditas pertanian umum Indonesia sesuai kondisi cuaca & elevasi real-time
        if ($isRain || ($persenTanah !== null && $persenTanah >= 35) || $kelembaban >= 85) {
            $judulWiki = 'Padi|Kangkung|Bayam';
            $status = 'Sangat Cocok';
            $icons = [
                ['icon' => 'bi bi-droplet-fill', 'color' => '#0288d1', 'bg' => '#e1f5fe'],
                ['icon' => 'bi bi-tree-fill',    'color' => '#2e7d32', 'bg' => '#e8f5e9'],
                ['icon' => 'bi bi-flower3',      'color' => '#ffa000', 'bg' => '#fff8e1'],
            ];
        } elseif ($suhu <= 24 && $elevasi >= 500) {
            $judulWiki = 'Kentang|Wortel|Kubis';
            $status = 'Sangat Cocok';
            $icons = [
                ['icon' => 'bi bi-flower1', 'color' => '#2e7d32', 'bg' => '#e8f5e9'],
                ['icon' => 'bi bi-snow2',   'color' => '#0288d1', 'bg' => '#e1f5fe'],
                ['icon' => 'bi bi-flower3', 'color' => '#ef6c00', 'bg' => '#fff3e0'],
            ];
        } elseif ($suhu >= 29) {
            $judulWiki = 'Bawang merah|Semangka|Jagung';
            $status = 'Sangat Cocok';
            $icons = [
                ['icon' => 'bi bi-sun-fill',             'color' => '#f57c00', 'bg' => '#fff3e0'],
                ['icon' => 'bi bi-brightness-high-fill', 'color' => '#d84315', 'bg' => '#fbe9e7'],
                ['icon' => 'bi bi-flower3',              'color' => '#ffa000', 'bg' => '#fff8e1'],
            ];
        } else {
            $judulWiki = 'Cabai|Jagung|Tomat';
            $status = 'Cocok';
            $icons = [
                ['icon' => 'bi bi-fire',      'color' => '#d84315', 'bg' => '#fbe9e7'],
                ['icon' => 'bi bi-flower3',   'color' => '#ffa000', 'bg' => '#fff8e1'],
                ['icon' => 'bi bi-tree-fill', 'color' => '#2e7d32', 'bg' => '#e8f5e9'],
            ];
        }

        // Ambil data judul & deskripsi ringkas langsung dari Wikipedia Indonesia API dalam 1 request
        $tanamanList = explode('|', $judulWiki);

        try {
            $response = $this->httpClient()->get('https://id.wikipedia.org/w/api.php', [
                'action'      => 'query',
                'titles'      => $judulWiki,
                'prop'        => 'pageprops',
                'ppprop'      => 'wikibase-shortdesc',
                'redirects'   => 1,
                'format'      => 'json',
            ]);

            if ($response->successful()) {
                $pages = $response->json('query.pages', []);
                $urutanTarget = explode('|', $judulWiki);
                $hasilWiki = [];

                foreach ($pages as $page) {
                    if (!isset($page['missing']) && !empty($page['title'])) {
                        $hasilWiki[$page['title']] = $page['pageprops']['wikibase-shortdesc'] ?? null;
                    }
                }

                // Pertahankan urutan sesuai prioritas cuaca kota
                $terurut = [];
                foreach ($urutanTarget as $nama) {
                    if (isset($hasilWiki[$nama])) {
                        $terurut[] = $nama;
                    }
                }

                if (count($terurut) > 0) {
                    $tanamanList = $terurut;
                }
            }
        } catch (\Throwable $e) {
            // Tetap jalan jika Wikipedia sedang lambat
        }

        $hasil = [];
        $infoTanah = $persenTanah !== null ? ", kelembaban tanah {$persenTanah}%" : '';

        foreach ($tanamanList as $index => $namaTanaman) {
            $style = $icons[$index % count($icons)];

            $hasil[] = [
                'nama'       => $namaTanaman,
                'status'     => $status,
                'deskripsi'  => "Data {$namaKota} ({$elevasi} mdpl, suhu {$suhu}°C, {$kondisi}{$infoTanah}) sesuai untuk budidaya {$namaTanaman}.",
                'icon'       => $style['icon'],
                'icon_color' => $style['color'],
                'icon_bg'    => $style['bg'],
            ];
        }

        return $hasil;
    }
}