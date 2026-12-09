<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokters', function (Blueprint $table) {
            $table->id();
            $table->string('nama');                       // nama dokter di sistem lokal
            $table->string('poli');                       // slug poli: jantung, jiwa, syaraf, obgyn, radiologi
            $table->string('nik', 16)->nullable()->unique(); // NIK (sandbox = NIK dokter uji)
            $table->string('ihs_number', 32)->nullable(); // diisi dari API SATUSEHAT lewat tombol "Cari IHS"
            $table->string('ihs_nama')->nullable();       // nama yang dikembalikan SATUSEHAT (untuk verifikasi)
            $table->string('keterangan')->nullable();     // mis. "Data uji sandbox: dr. Olivia Kirana, Sp.OG"
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokters');
    }
};
