<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Lembur;

class AdminLemburController extends Controller
{
    // 1. Fungsi buat HRD lihat semua pengajuan lembur
    public function index()
    {
        // Tarik data lembur sekalian gabungin sama nama user-nya
        $lembur = Lembur::with('user:id,name')
                    ->orderBy('created_at', 'desc')
                    ->get();

        return response()->json([
            'success' => true,
            'data' => $lembur
        ]);
    }

    // 2. Fungsi buat HRD nge-klik tombol Approve / Reject
    public function ubahStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        $lembur = Lembur::find($id);

        if (!$lembur) {
            return response()->json([
                'success' => false, 
                'message' => 'Data lembur nggak ketemu bro!'
            ], 404);
        }

        $lembur->update([
            'status' => $request->status
        ]);

        $pesan = $request->status === 'approved' ? 'Disetujui' : 'Ditolak';

        return response()->json([
            'success' => true,
            'message' => 'Mantap! Pengajuan lembur berhasil ' . $pesan
        ]);
    }
}