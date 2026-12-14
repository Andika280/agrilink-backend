<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cuaca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WeatherController extends Controller
{
    public function index(Request $request)
    {
        $kota = $request->query('kota', 'Bandung');
        $apiKey = env('OPENWEATHER_API_KEY');

        // 1. Ambil dari OpenWeatherMap jika API Key tersedia di .env
        if (!empty($apiKey)) {
            $response = Http::timeout(5)->get('https://api.openweathermap.org/data/2.5/weather', [
                'q' => $kota . ',ID',
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'id',
            ]);

            if ($response->successful()) {
                $raw = $response->json();
                $suhu = $raw['main']['temp'] ?? 26;
                $kelembaban = $raw['main']['humidity'] ?? 75;
                $kondisi = ucfirst($raw['weather'][0]['description'] ?? 'Cerah Berawan');

                return response()->json([
                    'success' => true,
                    'message' => 'Data cuaca berhasil diambil',
                    'data' => [
                        'kota' => $raw['name'] ?? ucfirst($kota),
                        'kondisi' => $kondisi,
                        'suhu' => $suhu,
                        'kelembaban' => $kelembaban,
                        'kecepatan_angin' => round(($raw['wind']['speed'] ?? 3) * 3.6, 1),
                        'rekomendasi_tanam' => $this->buatRekomendasi($suhu, $kondisi),
                    ],
                ]);
            }
        }

        // 2. Cek data terbaru dari database tabel cuacas
        $cuacaDb = Cuaca::where('kota', 'like', '%' . $kota . '%')->latest()->first();

        if ($cuacaDb) {
            return response()->json([
                'success' => true,
                'message' => 'Data cuaca berhasil diambil',
                'data' => $cuacaDb,
            ]);
        }

        // 3. Fallback default jika tabel cuacas masih kosong & tanpa API Key
        return response()->json([
            'success' => true,
            'message' => 'Data cuaca berhasil diambil',
            'data' => [
                'kota' => ucfirst($kota),
                'kondisi' => 'Cerah Berawan',
                'suhu' => 27.0,
                'kelembaban' => 74,
                'kecepatan_angin' => 12.0,
                'rekomendasi_tanam' => 'Cuaca stabil dan cerah berawan. Ideal untuk pemupukan dan perawatan tanaman.',
            ],
        ]);
    }

    public function forecast(Request $request)
    {
        $kota = $request->query('kota', 'Bandung');

        $prakiraan = [
            ['hari' => 'Besok', 'kondisi' => 'Hujan Ringan', 'suhu_min' => 21, 'suhu_max' => 27, 'kelembaban' => 82],
            ['hari' => 'Lusa', 'kondisi' => 'Berawan', 'suhu_min' => 22, 'suhu_max' => 28, 'kelembaban' => 76],
            ['hari' => 'Hari ke-3', 'kondisi' => 'Cerah', 'suhu_min' => 22, 'suhu_max' => 30, 'kelembaban' => 68],
            ['hari' => 'Hari ke-4', 'kondisi' => 'Cerah Berawan', 'suhu_min' => 21, 'suhu_max' => 29, 'kelembaban' => 70],
            ['hari' => 'Hari ke-5', 'kondisi' => 'Hujan Sedang', 'suhu_min' => 20, 'suhu_max' => 26, 'kelembaban' => 85],
        ];

        return response()->json([
            'success' => true,
            'message' => 'Prakiraan cuaca 5 hari berhasil diambil',
            'data' => [
                'kota' => ucfirst($kota),
                'prakiraan' => $prakiraan,
            ],
        ]);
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

        if (empty($validated['rekomendasi_tanam'])) {
            $validated['rekomendasi_tanam'] = $this->buatRekomendasi($validated['suhu'], $validated['kondisi']);
        }

        $cuaca = Cuaca::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data cuaca berhasil ditambahkan',
            'data' => $cuaca,
        ], 201);
    }

    private function buatRekomendasi($suhu, $kondisi): string
    {
        if (str_contains(strtolower($kondisi), 'hujan')) {
            return 'Tunda penyemprotan pestisida atau pupuk daun dan pastikan saluran drainase lahan lancar.';
        }

        if ($suhu > 31) {
            return 'Suhu udara cukup panas, tingkatkan intensitas penyiraman pada pagi dan sore hari.';
        }

        return 'Kondisi cuaca mendukung kegiatan budidaya, pemupukan, maupun panen.';
    }
}