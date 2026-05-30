<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Absensi;

class AnalisisController extends Controller
{
    public function getKlaster() 
    {
        $users = User::all();
        $dataKaryawan = [];

        // 1. Kumpulin data total menit terlambat per user dulu
        foreach ($users as $user) {
            $totalTerlambat = Absensi::where('user_id', $user->id)
                ->where('status', 'masuk')
                ->get()
                ->sum(function($absen) {
                    $jamMasuk = \Carbon\Carbon::parse($absen->created_at);
                    // Kita anggap jadwal masuk normal jam 08:00
                    $jadwal = \Carbon\Carbon::parse($absen->created_at)->format('Y-m-d') . ' 08:00:00';
                    return $jamMasuk->diffInMinutes($jadwal, false) < 0 ? abs($jamMasuk->diffInMinutes($jadwal)) : 0;
                });

            $dataKaryawan[] = [
                'id' => $user->id,
                'nama' => $user->name,
                'total_terlambat' => $totalTerlambat,
                'cluster' => null
            ];
        }

        // --- ALGORITMA K-MEANS ---
        // Centroid Awal (Iterasi 0)
        $c1 = 0;   // Sangat Disiplin
        $c2 = 45;  // Normal
        $c3 = 120; // Perlu Pembinaan

        $isConverged = false;
        $iterasi = 0;
        $maxIterasi = 100; // Jaga-jaga biar nggak infinite loop

        while (!$isConverged && $iterasi < $maxIterasi) {
            $iterasi++;
            
            // Simpan centroid lama buat dicocokkan nanti
            $oldC1 = $c1;
            $oldC2 = $c2;
            $oldC3 = $c3;

            $anggotaC1 = [];
            $anggotaC2 = [];
            $anggotaC3 = [];

            // Langkah 1: Kelompokkan data ke Centroid terdekat (Euclidean 1D)
            foreach ($dataKaryawan as &$karyawan) { 
                $jarakC1 = abs($karyawan['total_terlambat'] - $c1);
                $jarakC2 = abs($karyawan['total_terlambat'] - $c2);
                $jarakC3 = abs($karyawan['total_terlambat'] - $c3);

                $minJarak = min($jarakC1, $jarakC2, $jarakC3);

                if ($minJarak == $jarakC1) {
                    $karyawan['cluster'] = 'Sangat Disiplin';
                    $anggotaC1[] = $karyawan['total_terlambat'];
                } elseif ($minJarak == $jarakC2) {
                    $karyawan['cluster'] = 'Normal';
                    $anggotaC2[] = $karyawan['total_terlambat'];
                } else {
                    $karyawan['cluster'] = 'Perlu Pembinaan';
                    $anggotaC3[] = $karyawan['total_terlambat'];
                }
            }

            // Langkah 2: Hitung Centroid Baru dari rata-rata anggota klaster
            $c1 = count($anggotaC1) > 0 ? array_sum($anggotaC1) / count($anggotaC1) : $c1;
            $c2 = count($anggotaC2) > 0 ? array_sum($anggotaC2) / count($anggotaC2) : $c2;
            $c3 = count($anggotaC3) > 0 ? array_sum($anggotaC3) / count($anggotaC3) : $c3;

            // Langkah 3: Cek apakah Centroid berubah? Kalau nggak, berarti konvergen (Selesai!)
            if ($c1 == $oldC1 && $c2 == $oldC2 && $c3 == $oldC3) {
                $isConverged = true;
            }
        }

        // Rapihin output buat dikirim ke Frontend
        $hasilAkhir = array_map(function($item) {
            return [
                'nama' => $item['nama'],
                'menit_terlambat' => $item['total_terlambat'],
                'status' => $item['cluster']
            ];
        }, $dataKaryawan);

        return response()->json([
            'success' => true,
            'keterangan' => 'K-Means berhasil dihitung',
            'total_iterasi' => $iterasi, // Biar kelihatan butuh berapa kali putaran
            'centroid_akhir' => [
                'Sangat Disiplin' => round($c1, 2),
                'Normal' => round($c2, 2),
                'Perlu Pembinaan' => round($c3, 2)
            ],
            'data' => $hasilAkhir
        ]);
    }
}