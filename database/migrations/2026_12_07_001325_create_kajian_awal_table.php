<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kajian_awal', function (Blueprint $table) {
            $table->id();
            $table->string('no_rm');
            $table->unsignedBigInteger('kunjungan_id');
            $table->string('poli')->default('syaraf');

            // Tanda vital & antropometri
            $table->string('td')->nullable();
            $table->unsignedSmallInteger('hr')->nullable();
            $table->unsignedTinyInteger('spo2')->nullable();
            $table->decimal('suhu', 4, 1)->nullable();
            $table->unsignedSmallInteger('rr')->nullable();
            $table->decimal('bb', 5, 1)->nullable();
            $table->decimal('tb', 5, 1)->nullable();
            $table->decimal('imt', 5, 2)->nullable();
            $table->boolean('simpan_ttv')->default(false);

            // GCS
            $table->string('gcs_eye')->nullable();
            $table->string('gcs_verbal')->nullable();
            $table->string('gcs_motorik')->nullable();

            // Kesadaran & lainnya
            $table->string('kesadaran')->nullable();
            $table->string('rehabilitasi')->nullable();
            $table->string('rehabilitasi_lainnya')->nullable();
            $table->text('keluhan_utama')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kajian_awal');
    }
};