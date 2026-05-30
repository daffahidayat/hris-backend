<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Izin extends Model
{
    use HasFactory;

    // Ini wajib ada biar Laravel ngijinin datanya masuk ke database
    protected $fillable = [
        'user_id', 
        'tipe_izin', 
        'tanggal', 
        'alasan', 
        'bukti', 
        'status'
    ];

    // Relasi balik ke tabel users (buat ngenalin siapa yang ngajuin izin)
    public function user() {
        return $this->belongsTo(User::class);
    }
}