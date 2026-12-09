<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan di: database/migrations/2026_12_09_160000_add_nik_to_satusehat_practitioners_table.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('satusehat_practitioners', function (Blueprint $table) {
            if (!Schema::hasColumn('satusehat_practitioners', 'nik')) {
                $table->string('nik', 16)->nullable()->unique()->after('id_user');
            }
            if (!Schema::hasColumn('satusehat_practitioners', 'satusehat_nama')) {
                // nama practitioner di SATUSEHAT, untuk kolom Keterangan
                $table->string('satusehat_nama')->nullable()->after('ihs_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('satusehat_practitioners', function (Blueprint $table) {
            if (Schema::hasColumn('satusehat_practitioners', 'nik')) {
                $table->dropUnique(['nik']);
            }

            $kolom = array_filter(
                ['nik', 'satusehat_nama'],
                fn ($k) => Schema::hasColumn('satusehat_practitioners', $k)
            );

            if ($kolom) {
                $table->dropColumn(array_values($kolom));
            }
        });
    }
};