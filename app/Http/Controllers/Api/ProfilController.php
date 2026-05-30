<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Izin;
use Carbon\Carbon;

class ProfilController extends Controller
{
    // Fungsi buat narik data profil & sisa cuti
    public function index(Request $request) {
        $user = $request->user();
        $tahunIni = Carbon::now()->year;

        // Hitung sisa cuti
        $cutiDiambil = Izin::where('user_id', $user->id)
                           ->where('tipe_izin', 'Cuti')
                           ->where('status', 'approved')
                           ->whereYear('tanggal', $tahunIni)
                           ->count();
                           
        $sisaCuti = 12 - $cutiDiambil;

        // --- HITUNG MASA KERJA (WORKING TIME) OTOMATIS ---
        $workingTime = '-';
        if ($user->join_date) {
            $joinDate = Carbon::parse($user->join_date);
            $sekarang = Carbon::now();
            
            $tahun = $joinDate->diffInYears($sekarang);
            $bulan = $joinDate->copy()->addYears($tahun)->diffInMonths($sekarang);
            $hari = $joinDate->copy()->addYears($tahun)->addMonths($bulan)->diffInDays($sekarang);
            
            $workingTime = "{$tahun} Years {$bulan} Month {$hari} Days.";
        }

        return response()->json([
            'success' => true,
            'data' => [
                'nama' => $user->name,
                'email' => $user->email,
                'role' => $user->role, 
                'sisa_cuti' => $sisaCuti,
                // --- DATA BARU DARI DATABASE DIMASUKIN KE SINI ---
                'department' => $user->department ?? 'Belum Diatur',
                'position' => $user->position ?? 'Belum Diatur',
                'status_karyawan' => $user->status_karyawan ?? 'Belum Diatur',
                'homebased' => $user->homebased ?? 'Belum Diatur',
                'birth_date' => $user->birth_date ? Carbon::parse($user->birth_date)->format('d-m-Y') : '-',
                'join_date' => $user->join_date ? Carbon::parse($user->join_date)->format('d-m-Y') : '-',
                'working_time' => $workingTime
            ]
        ]);
    }

    // Fungsi buat ganti password
    public function gantiPassword(Request $request) {
        $request->validate([
            'password_lama' => 'required',
            'password_baru' => 'required|min:6'
        ]);

        $user = Auth::user();

        // Cek apakah password lama yang diinput cocok sama yang di database
        if (!Hash::check($request->password_lama, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password lama lu salah bro!'
            ], 400);
        }

        // Kalau cocok, update ke password baru
        $user->password = Hash::make($request->password_baru);
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Mantap! Password berhasil diganti.'
        ]);
    }
}