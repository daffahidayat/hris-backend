<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    use HasFactory;

    // Gua set nama tabelnya spesifik biar Laravel ga bingung
    protected $table = 'absensis'; // atau 'absens' / 'absen', sesuaikan sama nama tabel di phpMyAdmin lu ya!
    
    protected $fillable = [
        'user_id', 
        'status', 
        'foto_selfie', 
        'latitude', 
        'longitude',
        'menit_terlambat' // <-- Pastiin kolom yang dipake buat K-Means ada di sini
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }
}