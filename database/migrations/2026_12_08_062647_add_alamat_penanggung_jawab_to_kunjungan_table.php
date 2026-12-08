<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien', function (Blueprint $table) {
            $kolom = [
                'pj_alamat'    => fn () => $table->text('pj_alamat')->nullable(),
                'pj_rt'        => fn () => $table->string('pj_rt', 5)->nullable(),
                'pj_rw'        => fn () => $table->string('pj_rw', 5)->nullable(),
                'pj_provinsi'  => fn () => $table->string('pj_provinsi', 100)->nullable(),
                'pj_kabupaten' => fn () => $table->string('pj_kabupaten', 100)->nullable(),
                'pj_kecamatan' => fn () => $table->string('pj_kecamatan', 100)->nullable(),
                'pj_kelurahan' => fn () => $table->string('pj_kelurahan', 100)->nullable(),
                'pj_kode_pos'  => fn () => $table->string('pj_kode_pos', 10)->nullable(),
                'pj_negara'    => fn () => $table->string('pj_negara', 100)->nullable()->default('Indonesia'),
            ];

            foreach ($kolom as $nama => $buat) {
                if (! Schema::hasColumn('pasien', $nama)) {
                    $buat();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('pasien', function (Blueprint $table) {
            foreach (['pj_rt', 'pj_rw', 'pj_provinsi', 'pj_kabupaten', 'pj_kecamatan', 'pj_kelurahan', 'pj_kode_pos', 'pj_negara'] as $nama) {
                if (Schema::hasColumn('pasien', $nama)) {
                    $table->dropColumn($nama);
                }
            }
        });
    }
};