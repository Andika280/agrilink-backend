<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\AdminPetaniController;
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
Route::post('/login', [AuthController::class, 'login']);
Route::get('/produk', [MarketplaceController::class, 'index']);
Route::get('/produk/{id}', [MarketplaceController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('/admin/petani', AdminPetaniController::class);

    // CRUD Produk (Dashboard Admin)
    Route::post('/produk', [MarketplaceController::class, 'store']);
    Route::put('/produk/{id}', [MarketplaceController::class, 'update']);
    Route::post('/produk/{id}', [MarketplaceController::class, 'update']);
    Route::delete('/produk/{id}', [MarketplaceController::class, 'destroy']);
});

// =====================================================================
// MODUL 2 — ADISTY (Kelola Produk Panen & Edukasi Pertanian)
// =====================================================================
// TODO Adisty: GET /api/edukasi, CRUD /api/petani/produk

// =====================================================================
// MODUL 3 — BAGAS (Kelola Profil & Informasi Cuaca)
// =====================================================================
// TODO Bagas: GET /api/cuaca, GET/PUT /api/profil