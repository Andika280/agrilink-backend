<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\Request;

class MarketplaceController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::with('petani:id,name,no_wa,alamat');

        if ($request->filled('search')) {
            $query->where('nama_produk', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk marketplace berhasil diambil',
            'data' => $query->latest()->get(),
        ]);
    }

    public function show($id)
    {
        $produk = Produk::with('petani:id,name,no_wa,alamat')->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail produk berhasil diambil',
            'data' => $produk,
        ]);
    }
}