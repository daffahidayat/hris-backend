<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use Illuminate\Support\Facades\Auth;

class AbsensiController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validasi data yang dikirim dari HP
        $request->validate([
            'latitude' => 'required',
            'longitude' => 'required',
            'foto_selfie' => 'required|image|mimes:jpeg,png,jpg|max:2048', // Maksimal 2MB
            'status' => 'required|in:masuk,pulang',
        ]);

        // 2. Simpan file foto ke folder penyimpanan Laravel
        // (nanti fotonya masuk ke folder: storage/app/public/absensi)
        $fotoPath = $request->file('foto_selfie')->store('absensi', 'public');

        // 3. Simpan semua data ke database
        $absensi = Absensi::create([
            'user_id' => Auth::id(), // Otomatis ngambil ID karyawan yang lagi login
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'foto_selfie' => $fotoPath,
            'status' => $request->status,
        ]);

        // 4. Kasih balasan ke HP kalau sukses
        return response()->json([
            'message' => 'Absen ' . $request->status . ' berhasil dicatat!',
            'data' => $absensi
        ], 201);
    }
}