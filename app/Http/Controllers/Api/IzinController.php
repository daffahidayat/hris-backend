<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Izin;

class IzinController extends Controller
{
    public function store(Request $request) {
        $request->validate([
            'tipe_izin' => 'required',
            'tanggal' => 'required|date',
            'alasan' => 'required',
        ]);

        $izin = Izin::create([
            'user_id' => $request->user()->id,
            'tipe_izin' => $request->tipe_izin,
            'tanggal' => $request->tanggal,
            'alasan' => $request->alasan,
            'bukti' => $request->bukti, 
            'status' => 'pending'
        ]);

        return response()->json(['success' => true, 'message' => 'Izin berhasil dikirim!']);
    }

    public function index() {
        $data = Izin::with('user')->orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'data' => $data]);
    }

    public function updateStatus(Request $request, $id) {
        $izin = Izin::findOrFail($id);
        $izin->update(['status' => $request->status]);
        return response()->json(['success' => true, 'message' => 'Status berhasil diupdate!']);
    }

    // Karyawan liat riwayat izinnya sendiri
    public function riwayatKu(Request $request) {
        $data = Izin::where('user_id', $request->user()->id)
                    ->orderBy('created_at', 'desc')
                    ->get();
                    
        return response()->json(['success' => true, 'data' => $data]);
    }
}