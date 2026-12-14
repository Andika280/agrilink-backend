<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PetaniProdukController extends Controller
{
    public function index(Request $request)
    {
        $query = Produk::with('petani:id,name,no_wa,alamat')
            ->where('user_id', $request->user()->id);

        if ($request->filled('search')) {
            $query->where('nama_produk', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar produk panen petani berhasil diambil',
            'data'    => $query->latest()->get(),
        ]);
    }

    public function show(Request $request, $id)
    {
        $produk = Produk::with('petani:id,name,no_wa,alamat')
            ->where('user_id', $request->user()->id)
            ->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk panen tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail produk panen berhasil diambil',
            'data'    => $produk,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->filled('nama_produk') && $request->filled('nama')) {
            $request->merge(['nama_produk' => $request->nama]);
        }

        $validated = $request->validate([
            'nama_produk' => 'required|string|max:255',
            'kategori'    => 'required|string|max:100',
            'harga'       => 'required|numeric|min:0',
            'stok'        => 'required|integer|min:0',
            'deskripsi'   => 'nullable|string',
        ]);

        $validated['user_id'] = $request->user()->id;

        if ($request->hasFile('foto')) {
            $request->validate([
                'foto' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            $validated['foto'] = $request->file('foto')->store('produk', 'public');
        } elseif ($request->hasFile('gambar')) {
            $request->validate([
                'gambar' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            $validated['foto'] = $request->file('gambar')->store('produk', 'public');
        } elseif ($request->filled('foto')) {
            $validated['foto'] = $request->foto;
        } elseif ($request->filled('gambar')) {
            $validated['foto'] = $request->gambar;
        }

        $produk = Produk::create($validated);
        $produk->load('petani:id,name,no_wa,alamat');

        return response()->json([
            'success' => true,
            'message' => 'Produk panen berhasil ditambahkan',
            'data'    => $produk,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $produk = Produk::where('user_id', $request->user()->id)->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk panen tidak ditemukan',
            ], 404);
        }

        if (!$request->filled('nama_produk') && $request->filled('nama')) {
            $request->merge(['nama_produk' => $request->nama]);
        }

        $validated = $request->validate([
            'nama_produk' => 'sometimes|required|string|max:255',
            'kategori'    => 'sometimes|required|string|max:100',
            'harga'       => 'sometimes|required|numeric|min:0',
            'stok'        => 'sometimes|required|integer|min:0',
            'deskripsi'   => 'nullable|string',
        ]);

        if ($request->hasFile('foto')) {
            $request->validate([
                'foto' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            if ($produk->foto && Storage::disk('public')->exists($produk->foto)) {
                Storage::disk('public')->delete($produk->foto);
            }
            $validated['foto'] = $request->file('foto')->store('produk', 'public');
        } elseif ($request->hasFile('gambar')) {
            $request->validate([
                'gambar' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            if ($produk->foto && Storage::disk('public')->exists($produk->foto)) {
                Storage::disk('public')->delete($produk->foto);
            }
            $validated['foto'] = $request->file('gambar')->store('produk', 'public');
        } elseif ($request->filled('foto')) {
            $validated['foto'] = $request->foto;
        } elseif ($request->filled('gambar')) {
            $validated['foto'] = $request->gambar;
        }

        $produk->update($validated);
        $produk->load('petani:id,name,no_wa,alamat');

        return response()->json([
            'success' => true,
            'message' => 'Produk panen berhasil diperbarui',
            'data'    => $produk,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $produk = Produk::where('user_id', $request->user()->id)->find($id);

        if (!$produk) {
            return response()->json([
                'success' => false,
                'message' => 'Produk panen tidak ditemukan',
            ], 404);
        }

        if ($produk->foto && Storage::disk('public')->exists($produk->foto)) {
            Storage::disk('public')->delete($produk->foto);
        }

        $produk->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk panen berhasil dihapus',
        ]);
    }
}