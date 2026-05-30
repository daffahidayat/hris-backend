<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AbsensiController;
use App\Http\Controllers\Api\AnalisisController;
use App\Http\Controllers\Api\IzinController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProfilController;
use App\Http\Controllers\Api\AdminController; // <-- Gua tambahin biar gak error
use App\Http\Controllers\Api\AdminLemburController; // <-- Buat fitur HRD

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// --- Pintu Masuk (Gak perlu login) ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// --- Fitur Dalam Aplikasi (Wajib pakai token/login) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // --- ABSENSI & KLASTER ---
    Route::get('/absen', [AbsensiController::class, 'index']); 
    Route::post('/absen', [AbsensiController::class, 'store']); 
    Route::get('/klaster', [AnalisisController::class, 'getKlaster']);
    
    // Cek User Login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // --- IZIN & CUTI ---
    Route::post('/izin', [IzinController::class, 'store']);
    Route::get('/izin', [IzinController::class, 'index']);
    Route::post('/izin/{id}/status', [IzinController::class, 'updateStatus']);
    Route::get('/izin/riwayat', [IzinController::class, 'riwayatKu']);

    // --- DASHBOARD ---
    Route::get('/dashboard/karyawan', [DashboardController::class, 'statKaryawan']);
    Route::get('/dashboard/admin', [DashboardController::class, 'statAdmin']);

    // --- PROFIL ---
    Route::get('/profil', [ProfilController::class, 'index']);
    Route::post('/profil/ganti-password', [ProfilController::class, 'gantiPassword']);

    // --- RUTE LEMBUR (KARYAWAN) ---
    Route::post('/lembur', [AbsensiController::class, 'ajukanLembur']);
    Route::get('/lembur/riwayat', [AbsensiController::class, 'riwayatLembur']);

    // ====================================================================
    // --- RUTE KHUSUS ADMIN (HRD) ---
    // ====================================================================
    Route::post('/admin/tambah-karyawan', [AdminController::class, 'tambahKaryawan']);
    
    // Ini yang tadi ketinggalan bro!
    Route::get('/admin/lembur', [AdminLemburController::class, 'index']);
    Route::put('/admin/lembur/{id}', [AdminLemburController::class, 'ubahStatus']);

    // --- RUTE SLIP GAJI ASLI ---
    Route::post('/admin/generate-payroll', [App\Http\Controllers\Api\SlipGajiController::class, 'generatePayroll']); // Buat tombol HRD
    Route::get('/slip-gaji', [App\Http\Controllers\Api\SlipGajiController::class, 'riwayatKu']); // Buat tampilan Karyawan

});