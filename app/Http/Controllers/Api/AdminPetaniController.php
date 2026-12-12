<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminPetaniController extends Controller
{
    private function isAdmin(Request $request): bool
    {
        return $request->user() && $request->user()->role === 'admin';
    }

    public function index(Request $request)
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak, khusus admin'], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar akun petani berhasil diambil',
            'data' => User::where('role', 'petani')->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak, khusus admin'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'no_wa' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $petani = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'petani',
            'no_wa' => $validated['no_wa'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Akun petani berhasil ditambahkan',
            'data' => $petani,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak, khusus admin'], 403);
        }

        $petani = User::where('role', 'petani')->find($id);

        if (!$petani) {
            return response()->json(['success' => false, 'message' => 'Akun petani tidak ditemukan'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail akun petani berhasil diambil',
            'data' => $petani,
        ]);
    }

    public function update(Request $request, $id)
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak, khusus admin'], 403);
        }

        $petani = User::where('role', 'petani')->find($id);

        if (!$petani) {
            return response()->json(['success' => false, 'message' => 'Akun petani tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'no_wa' => 'nullable|string|max:20',
            'alamat' => 'nullable|string',
        ]);

        $dataUpdate = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'no_wa' => $validated['no_wa'] ?? $petani->no_wa,
            'alamat' => $validated['alamat'] ?? $petani->alamat,
        ];

        if (!empty($validated['password'])) {
            $dataUpdate['password'] = Hash::make($validated['password']);
        }

        $petani->update($dataUpdate);

        return response()->json([
            'success' => true,
            'message' => 'Akun petani berhasil diperbarui',
            'data' => $petani,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if (!$this->isAdmin($request)) {
            return response()->json(['success' => false, 'message' => 'Akses ditolak, khusus admin'], 403);
        }

        $petani = User::where('role', 'petani')->find($id);

        if (!$petani) {
            return response()->json(['success' => false, 'message' => 'Akun petani tidak ditemukan'], 404);
        }

        $petani->delete();

        return response()->json([
            'success' => true,
            'message' => 'Akun petani berhasil dihapus',
        ]);
    }
}