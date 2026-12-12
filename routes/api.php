<?php

use App\Http\Controllers\Api\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json([
        'success' => true,
        'message' => 'API Agrilink ID aktif!',
    ]);
});

// =====================================================================
// MODUL 1 — ANDIKA (Autentikasi, Akun Petani & Marketplace)
// =====================================================================
Route::get('/produk', [MarketplaceController::class, 'index']);
Route::get('/produk/{id}', [MarketplaceController::class, 'show']);
// TODO Andika: POST /api/login, POST /api/logout, CRUD /api/admin/petani

// =====================================================================
// MODUL 2 — ADISTY (Kelola Produk Panen & Edukasi Pertanian)
// =====================================================================
// TODO Adisty: GET /api/edukasi, CRUD /api/petani/produk

// =====================================================================
// MODUL 3 — BAGAS (Kelola Profil & Informasi Cuaca)
// =====================================================================
// TODO Bagas: GET /api/cuaca, GET/PUT /api/profil