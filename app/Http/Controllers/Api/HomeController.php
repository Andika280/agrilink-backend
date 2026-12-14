<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cuaca;
use App\Models\Produk;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Statistik ringkasan produk
        $totalSemuaProduk = Produk::count();
        $totalProdukSaya = Produk::where('user_id', $user->id)->count();
        $totalStokSaya = Produk::where('user_id', $user->id)->sum('stok');

        // Ambil 4 produk terbaru beserta relasi petani
        $produkTerbaru = Produk::with('petani:id,name,no_wa,alamat')
            ->latest()
            ->take(4)
            ->get();

        // Ambil cuaca terbaru berdasarkan query ?kota= atau default Bandung
        $kota = $request->query('kota', 'Bandung');
        $cuaca = Cuaca::where('kota', 'like', '%' . $kota . '%')->latest()->first();

        if (!$cuaca) {
            $cuaca = [
                'kota' => ucfirst($kota),
                'kondisi' => 'Cerah Berawan',
                'suhu' => 26.5,
                'kelembaban' => 75,
                'kecepatan_angin' => 11.0,
                'rekomendasi_tanam' => 'Cuaca mendukung untuk aktivitas penyiraman pagi dan pemupukan.',
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Data ringkasan dashboard berhasil diambil',
            'data' => [
                'user' => $user,
                'statistik' => [
                    'total_semua_produk' => $totalSemuaProduk,
                    'total_produk_saya' => $totalProdukSaya,
                    'total_stok_saya' => (int) $totalStokSaya,
                ],
                'produk_terbaru' => $produkTerbaru,
                'cuaca' => $cuaca,
            ],
        ]);
    }
}