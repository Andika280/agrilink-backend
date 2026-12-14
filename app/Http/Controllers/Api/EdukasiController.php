<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Edukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EdukasiController extends Controller
{
    public function index(Request $request)
    {
        $query = Edukasi::query();

        if ($request->filled('search')) {
            $query->where('judul', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar materi edukasi berhasil diambil',
            'data'    => $query->latest()->get(),
        ]);
    }

    public function show($id)
    {
        $edukasi = Edukasi::find($id);

        if (!$edukasi) {
            return response()->json([
                'success' => false,
                'message' => 'Materi edukasi tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail materi edukasi berhasil diambil',
            'data'    => $edukasi,
        ]);
    }

    public function store(Request $request)
    {
        if (!$request->filled('konten') && $request->filled('deskripsi')) {
            $request->merge(['konten' => $request->deskripsi]);
        }

        $validated = $request->validate([
            'judul'     => 'required|string|max:255',
            'kategori'  => 'required|string|max:100',
            'ringkasan' => 'nullable|string',
            'konten'    => 'required|string',
            'penulis'   => 'nullable|string|max:150',
            'sumber'    => 'nullable|string|max:255',
            'video_url' => 'nullable|url|max:255',
        ]);

        $validated['user_id'] = $request->user()?->id;
        $validated['penulis'] = $validated['penulis'] ?? $request->user()?->name ?? 'Tim Agrilink ID';

        if ($request->hasFile('foto')) {
            $request->validate([
                'foto' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            $validated['foto'] = $request->file('foto')->store('edukasi', 'public');
        } elseif ($request->hasFile('gambar')) {
            $request->validate([
                'gambar' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            $validated['foto'] = $request->file('gambar')->store('edukasi', 'public');
        } elseif ($request->filled('foto')) {
            $validated['foto'] = $request->foto;
        } elseif ($request->filled('gambar')) {
            $validated['foto'] = $request->gambar;
        }

        $edukasi = Edukasi::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Materi edukasi berhasil ditambahkan',
            'data'    => $edukasi,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $edukasi = Edukasi::find($id);

        if (!$edukasi) {
            return response()->json([
                'success' => false,
                'message' => 'Materi edukasi tidak ditemukan',
            ], 404);
        }

        if (!$request->filled('konten') && $request->filled('deskripsi')) {
            $request->merge(['konten' => $request->deskripsi]);
        }

        $validated = $request->validate([
            'judul'     => 'sometimes|required|string|max:255',
            'kategori'  => 'sometimes|required|string|max:100',
            'ringkasan' => 'nullable|string',
            'konten'    => 'sometimes|required|string',
            'penulis'   => 'nullable|string|max:150',
            'sumber'    => 'nullable|string|max:255',
            'video_url' => 'nullable|url|max:255',
        ]);

        if ($request->hasFile('foto')) {
            $request->validate([
                'foto' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            if ($edukasi->foto && Storage::disk('public')->exists($edukasi->foto)) {
                Storage::disk('public')->delete($edukasi->foto);
            }
            $validated['foto'] = $request->file('foto')->store('edukasi', 'public');
        } elseif ($request->hasFile('gambar')) {
            $request->validate([
                'gambar' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            ]);
            if ($edukasi->foto && Storage::disk('public')->exists($edukasi->foto)) {
                Storage::disk('public')->delete($edukasi->foto);
            }
            $validated['foto'] = $request->file('gambar')->store('edukasi', 'public');
        } elseif ($request->filled('foto')) {
            $validated['foto'] = $request->foto;
        } elseif ($request->filled('gambar')) {
            $validated['foto'] = $request->gambar;
        }

        $edukasi->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Materi edukasi berhasil diperbarui',
            'data'    => $edukasi,
        ]);
    }

    public function destroy($id)
    {
        $edukasi = Edukasi::find($id);

        if (!$edukasi) {
            return response()->json([
                'success' => false,
                'message' => 'Materi edukasi tidak ditemukan',
            ], 404);
        }

        if ($edukasi->foto && Storage::disk('public')->exists($edukasi->foto)) {
            Storage::disk('public')->delete($edukasi->foto);
        }

        $edukasi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi edukasi berhasil dihapus',
        ]);
    }
}