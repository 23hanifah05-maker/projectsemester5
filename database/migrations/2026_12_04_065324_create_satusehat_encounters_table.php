<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satusehat_encounters', function (Blueprint $table) {
            $table->id();

            $table->integer('id_pendaftaran')->unique();

            $table->string('ihs_number')->nullable()->unique();

            $table->enum('status', [
                'belum_dikirim',
                'berhasil',
                'gagal'
            ])->default('belum_dikirim');

            $table->timestamps();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftaran')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satusehat_encounters');
    }
};