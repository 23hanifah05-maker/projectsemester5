<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            $table->text('pj_alamat')->nullable();
            $table->string('pj_rt', 5)->nullable();
            $table->string('pj_rw', 5)->nullable();
            $table->string('pj_provinsi', 100)->nullable();
            $table->string('pj_kabupaten', 100)->nullable();
            $table->string('pj_kecamatan', 100)->nullable();
            $table->string('pj_kelurahan', 100)->nullable();
            $table->string('pj_kode_pos', 10)->nullable();
            $table->string('pj_negara', 100)->nullable()->default('Indonesia');
        });
    }

    public function down(): void
    {
        Schema::table('kunjungan', function (Blueprint $table) {
            $table->dropColumn([
                'pj_alamat', 'pj_rt', 'pj_rw', 'pj_provinsi', 'pj_kabupaten',
                'pj_kecamatan', 'pj_kelurahan', 'pj_kode_pos', 'pj_negara',
            ]);
        });
    }
};