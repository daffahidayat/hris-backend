<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('slip_gajis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('periode'); // Contoh: "05-2026"
            $table->integer('gaji_pokok');
            $table->integer('tunjangan_lembur')->default(0);
            $table->integer('potongan')->default(0);
            $table->integer('total_terima');
            $table->string('status')->default('TERBIT');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('slip_gajis');
    }
};