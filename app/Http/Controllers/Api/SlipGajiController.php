<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SlipGaji;
use App\Models\User;
use App\Models\Lembur;
use App\Models\Absensi; // Sesuaikan kalau model absen lu beda namanya
use Carbon\Carbon;

class SlipGajiController extends Controller
{
    // 1. FUNGSI UNTUK ADMIN HRD: GENERATE GAJI OTOMATIS
    public function generatePayroll(Request $request)
    {
        // Default ke bulan ini kalau gak dikirim
        $bulan = $request->bulan ?? date('m');
        $tahun = $request->tahun ?? date('Y');
        $periode = $bulan . '-' . $tahun;
        $namaPeriode = Carbon::createFromDate($tahun, $bulan, 1)->translatedFormat('F Y');

        // Ambil semua user (karyawan)
        $users = User::all(); // Kalau lu punya role, bisa ditambah ->where('role', 'karyawan')

        foreach ($users as $user) {
            
            // --- A. KOMPONEN 1: GAJI POKOK ---
            $gajiPokok = $user->gaji_pokok ?? 5000000;

            // --- B. KOMPONEN 2: UANG LEMBUR ---
            // Cari data lembur bulan ini yang udah di-ACC
            $totalLemburKaryawan = Lembur::where('user_id', $user->id)
                ->where('status', 'approved')
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
                ->count();
            
            // Misal: 1x Lembur dihitung Rp 100.000
            $uangLembur = $totalLemburKaryawan * 100000;

            // --- C. KOMPONEN 3: POTONGAN (Karena Telat/Mangkir) ---
            // Cari absen terlambat bulan ini
            $totalTelat = Absensi::where('user_id', $user->id)
                ->where('status', 'terlambat') // Sesuaikan sama status absen di db lu
                ->whereMonth('created_at', $bulan)
                ->whereYear('created_at', $tahun)
                ->count();
            
            // Misal: 1x Telat dipotong Rp 50.000
            $potongan = $totalTelat * 50000;

            // --- RUMUS FINAL ---
            $totalTerima = $gajiPokok + $uangLembur - $potongan;

            // Simpan atau Update ke Tabel Slip Gaji
            SlipGaji::updateOrCreate(
                ['user_id' => $user->id, 'periode' => $namaPeriode], // Kunci pencarian
                [
                    'gaji_pokok' => $gajiPokok,
                    'tunjangan_lembur' => $uangLembur,
                    'potongan' => $potongan,
                    'total_terima' => $totalTerima,
                    'status' => 'TERBIT'
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Mantap! Payroll bulan ' . $namaPeriode . ' berhasil di-generate otomatis untuk semua karyawan.'
        ]);
    }

    // 2. FUNGSI UNTUK KARYAWAN: LIHAT SLIP GAJI SENDIRI
    public function riwayatKu(Request $request)
    {
        // Ambil slip gaji asli dari database sesuai ID user yang login
        $slip = SlipGaji::where('user_id', $request->user()->id)
                    ->orderBy('created_at', 'desc')
                    ->get();

        return response()->json([
            'success' => true,
            'data' => $slip
        ]);
    }
}