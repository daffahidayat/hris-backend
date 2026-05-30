<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Absensi;
use App\Models\Lembur; // <-- INI WAJIB DITAMBAHIN BIAR MODEL LEMBUR TERBACA
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class AbsensiController extends Controller
{
    // --- RUMUS JARAK (HAVERSINE) YANG UDAH DIBENERIN ---
    private function hitungJarak($lat1, $lon1, $lat2, $lon2) {
        $r = 6371000; // Radius bumi dalam meter
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = deg2rad($lat2 - $lat1);
        $dl = deg2rad($lon2 - $lon1);

        $a = sin($dp/2) * sin($dp/2) + cos($p1) * cos($p2) * sin($dl/2) * sin($dl/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return $r * $c;
    }

    public function index()
    {
        $riwayat = Absensi::where('user_id', Auth::id())
                ->orderBy('created_at', 'desc')
                ->get();

        return response()->json([
            'success' => true,
            'data'    => $riwayat
        ]);
    }

    public function store(Request $request)
    {
        $hariIni = Carbon::today();

        // 1. CEK ANTI-SPAM ABSEN HARIAN
        $cekAbsen = Absensi::where('user_id', Auth::id())
                    ->where('status', $request->status) 
                    ->whereDate('created_at', $hariIni)
                    ->first();

        if ($cekAbsen) {
            return response()->json([
                'success' => false,
                'message' => 'Waduh bro, lu udah absen ' . strtoupper($request->status) . ' hari ini!'
            ], 400); 
        }

        // 2. LOGIKA MAU PULANG WAJIB MASUK DULU
        if ($request->status === 'pulang') {
            $cekMasuk = Absensi::where('user_id', Auth::id())
                        ->where('status', 'masuk')
                        ->whereDate('created_at', $hariIni)
                        ->first();

            if (!$cekMasuk) {
                return response()->json([
                    'success' => false,
                    'message' => 'Eitss! Lu belum absen MASUK hari ini, masa udah mau PULANG aja bro 😂'
                ], 400);
            }
        }

        // 3. VALIDASI JARAK DI LEVEL SERVER (ANTI FAKE-GPS)
        // Kordinat target lu
        $targetLat = -6.327822; 
        $targetLng = 107.311627;
        $maxJarakMeter = 100;

        $jarak = $this->hitungJarak($request->latitude, $request->longitude, $targetLat, $targetLng);

        if ($jarak > $maxJarakMeter) {
            return response()->json([
                'success' => false,
                'message' => 'Ditolak Server! Jarak lu ' . round($jarak) . ' meter. Jangan coba-coba tembusin Fake GPS ya bro! 🚨'
            ], 400);
        }

        // 4. Validasi data dari HP
        $request->validate([
            'latitude' => 'required',
            'longitude' => 'required',
            'foto_selfie' => 'required', 
            'status' => 'required|in:masuk,pulang',
        ]);

        // 5. Simpan data foto
        $fotoPath = '';
        if ($request->hasFile('foto_selfie')) {
            $fotoPath = $request->file('foto_selfie')->store('absensi', 'public');
        } else {
            $fotoPath = $request->foto_selfie;
        }

        // 6. Simpan ke database
        $absensi = Absensi::create([
            'user_id' => Auth::id(), 
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'foto_selfie' => $fotoPath,
            'status' => $request->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Absen ' . $request->status . ' berhasil dicatat!',
            'data' => $absensi
        ], 201);
    }

    // =======================================================================
    // --- MODUL LEMBUR KARYAWAN ---
    // =======================================================================

    // FUNGSI AJUKAN LEMBUR (KARYAWAN)
    public function ajukanLembur(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required',
            'keterangan' => 'required|string'
        ]);

        $lembur = Lembur::create([
            'user_id' => Auth::id(),
            'tanggal' => $request->tanggal,
            'jam_mulai' => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'keterangan' => $request->keterangan,
            'status' => 'pending' // Default selalu pending pas diajuin
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mantap! Pengajuan lembur berhasil dikirim.',
            'data' => $lembur
        ], 201);
    }

    // FUNGSI LIHAT RIWAYAT LEMBUR
    public function riwayatLembur()
    {
        $lembur = Lembur::where('user_id', Auth::id())
                    ->orderBy('tanggal', 'desc')
                    ->get();
        
        return response()->json([
            'success' => true, 
            'data' => $lembur
        ]);
    }
}