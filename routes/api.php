<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AbsensiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// --- Pintu Masuk (Gak perlu login) ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// --- Fitur Dalam Aplikasi (Wajib pakai token/login) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // Rute bawaan Laravel buat ngecek siapa yang lagi login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Rute buat nyimpen data absen (koordinat, foto, status)
    Route::post('/absen', [AbsensiController::class, 'store']);
    
});