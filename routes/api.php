<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MarketplaceController;
use App\Http\Controllers\Api\AdminPetaniController;
use App\Http\Controllers\Api\PetaniProdukController;
use App\Http\Controllers\Api\EdukasiController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\WeatherController;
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
Route::get('/edukasi', [EdukasiController::class, 'index']);
Route::get('/edukasi/{id}', [EdukasiController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // CRUD Jual Panen (Dashboard Petani)
    Route::get('/petani/produk', [PetaniProdukController::class, 'index']);
    Route::get('/petani/produk/{id}', [PetaniProdukController::class, 'show']);
    Route::post('/petani/produk', [PetaniProdukController::class, 'store']);
    Route::put('/petani/produk/{id}', [PetaniProdukController::class, 'update']);
    Route::post('/petani/produk/{id}', [PetaniProdukController::class, 'update']);
    Route::delete('/petani/produk/{id}', [PetaniProdukController::class, 'destroy']);

    // CRUD Materi Edukasi Pertanian
    Route::post('/edukasi', [EdukasiController::class, 'store']);
    Route::put('/edukasi/{id}', [EdukasiController::class, 'update']);
    Route::post('/edukasi/{id}', [EdukasiController::class, 'update']);
    Route::delete('/edukasi/{id}', [EdukasiController::class, 'destroy']);
});

// =====================================================================
// MODUL 3 — BAGAS (Home, Kelola Profil & Informasi Cuaca)
// =====================================================================
Route::get('/cuaca', [WeatherController::class, 'index']);
Route::get('/cuaca/prakiraan', [WeatherController::class, 'forecast']);

Route::middleware('auth:sanctum')->group(function () {
    // Home / Ringkasan Dashboard
    Route::get('/home', [HomeController::class, 'index']);

    // Kelola Profil Pengguna
    Route::get('/profil', [ProfileController::class, 'show']);
    Route::put('/profil', [ProfileController::class, 'update']);
    Route::post('/profil', [ProfileController::class, 'update']); // Dukungan POST seperti di Modul 1
    Route::put('/profil/password', [ProfileController::class, 'updatePassword']);

    // Tambah Log Cuaca (Opsional untuk Admin/Petani)
    Route::post('/cuaca', [WeatherController::class, 'store']);
});