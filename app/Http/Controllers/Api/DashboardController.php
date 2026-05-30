<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\Izin; 
use Carbon\Carbon;   

class DashboardController extends Controller
{
    public function statKaryawan(Request $request) {
        $userId = $request->user()->id;
        $bulanIni = Carbon::now()->month;
        $tahunIni = Carbon::now()->year;

        // Hitung hadir: cari status 'pulang' di bulan & tahun ini
        $totalHadir = Absensi::where('user_id', $userId)
                           ->where('status', 'pulang')
                           ->whereMonth('created_at', $bulanIni)
                           ->whereYear('created_at', $tahunIni)
                           ->count();

        // Hitung sisa cuti: cari izin 'Cuti' yang di-approve tahun ini
        $cutiDiambil = Izin::where('user_id', $userId)
                           ->where('tipe_izin', 'Cuti')
                           ->where('status', 'approved')
                           ->whereYear('tanggal', $tahunIni)
                           ->count();
                           
        $sisaCuti = 12 - $cutiDiambil;

        // --- LOGIKA BARU: HITUNG TOTAL JAM KERJA ---
        // Ambil semua data absen bulan ini, kelompokkan per hari (tanggal)
        $absenBulanIni = Absensi::where('user_id', $userId)
                                ->whereMonth('created_at', $bulanIni)
                                ->whereYear('created_at', $tahunIni)
                                ->orderBy('created_at', 'asc')
                                ->get()
                                ->groupBy(function($date) {
                                    return Carbon::parse($date->created_at)->format('Y-m-d');
                                });

        $totalJamKerja = 0;

        foreach ($absenBulanIni as $tanggal => $dataAbsen) {
            $masuk = $dataAbsen->where('status', 'masuk')->first();
            $pulang = $dataAbsen->where('status', 'pulang')->first();

            // Kalau dia udah absen masuk dan pulang di hari itu, hitung durasinya
            if ($masuk && $pulang) {
                $waktuMasuk = Carbon::parse($masuk->created_at);
                $waktuPulang = Carbon::parse($pulang->created_at);
                
                // Hitung selisih dalam satuan jam (bisa desimal, misal 8.5 jam)
                $durasi = $waktuMasuk->diffInMinutes($waktuPulang) / 60;
                $totalJamKerja += $durasi;
            }
        }

        // Asumsi standar kerja: 20 hari x 8 jam = 160 Jam sebulan
        $targetJam = 160; 
        $aktualJam = round($totalJamKerja, 1); // Dibulatkan 1 angka di belakang koma
        
        $sisaJam = $targetJam - $aktualJam;
        if ($sisaJam < 0) $sisaJam = 0; // Biar nggak minus kalau lembur
        
        $persentase = ($aktualJam / $targetJam) * 100;
        if ($persentase > 100) $persentase = 100;

        return response()->json([
            'success' => true,
            'hadir' => $totalHadir,
            'sisa_cuti' => $sisaCuti,
            // Kirim data jam kerja ke Ionic
            'jam_kerja' => [
                'target' => $targetJam,
                'aktual' => $aktualJam,
                'sisa' => round($sisaJam, 1),
                'persentase' => round($persentase, 1)
            ]
        ]);
    }

    public function statAdmin() {
        $bulanIni = Carbon::now()->month;
        $tahunIni = Carbon::now()->year;
        
        $tepatWaktu = Absensi::where('status', 'masuk')
                           ->whereMonth('created_at', $bulanIni)
                           ->whereYear('created_at', $tahunIni)
                           ->whereTime('created_at', '<=', '08:00:00')
                           ->count();
                           
        $terlambat = Absensi::where('status', 'masuk')
                          ->whereMonth('created_at', $bulanIni)
                          ->whereYear('created_at', $tahunIni)
                          ->whereTime('created_at', '>', '08:00:00')
                          ->count();

        return response()->json([
            'success' => true,
            'tepat_waktu' => $tepatWaktu,
            'terlambat' => $terlambat
        ]);
    }
}