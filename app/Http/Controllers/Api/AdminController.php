<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function tambahKaryawan(Request $request)
    {
        // 1. Pastikan yang akses beneran admin
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Ditolak! Hanya Admin yang bisa menambah karyawan baru.'
            ], 403);
        }

        // 2. Validasi inputan form dari admin
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
            'department' => 'required|string',
            'position' => 'required|string',
            'status_karyawan' => 'required|string',
            'homebased' => 'required|string',
            'birth_date' => 'required|date',
            'join_date' => 'required|date',
            'foto_profil' => 'nullable|string' // Menerima base64 string
        ]);

        // 3. Proses upload foto profil jika ada
        $fotoPath = null;
        if ($request->filled('foto_profil')) {
            $fotoBase64 = $request->foto_profil;
            
            // Bersihkan format base64 header jika ada
            if (preg_match('/^data:image\/(\w+);base64,/', $fotoBase64, $type)) {
                $fotoBase64 = substr($fotoBase64, strpos($fotoBase64, ',') + 1);
            }

            // Buat nama file unik berdasarkan timestamp
            $fotoPath = 'profil/' . uniqid() . '_' . time() . '.png';
            Storage::disk('public')->put($fotoPath, base64_decode($fotoBase64));
        }

        // 4. Daftarkan dan simpan ke tabel users
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Enkripsi password
            'role' => 'karyawan', // Otomatis default role-nya karyawan biasa
            'department' => $request->department,
            'position' => $request->position,
            'status_karyawan' => $request->status_karyawan,
            'homebased' => $request->homebased,
            'birth_date' => $request->birth_date,
            'join_date' => $request->join_date,
            'foto_profil' => $fotoPath,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mantap! Karyawan baru berhasil didaftarkan.',
            'data' => $user
        ], 201);
    }
}