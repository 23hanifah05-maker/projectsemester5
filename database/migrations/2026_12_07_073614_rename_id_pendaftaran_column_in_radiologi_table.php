<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Salin data dari kolom lama ke kolom yang benar.
        DB::statement("
            UPDATE radiologi
            SET id_pendaftaran = `id_pendaftaran (f)`
            WHERE id_pendaftaran IS NULL
            OR id_pendaftaran = 0
        ");

        // Hapus kolom lama setelah data berhasil dipindahkan.
        Schema::table('radiologi', function (Blueprint $table) {
            $table->dropColumn('id_pendaftaran (f)');
        });
    }

    public function down(): void
    {
        Schema::table('radiologi', function (Blueprint $table) {
            $table->integer('id_pendaftaran (f)')->nullable();
        });

        DB::statement("
            UPDATE radiologi
            SET `id_pendaftaran (f)` = id_pendaftaran
        ");
    }
};
