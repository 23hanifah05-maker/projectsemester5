<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('radiologi', function (Blueprint $table) {
            if (!Schema::hasColumn('radiologi', 'id_pendaftaran')) {
                $table->unsignedInteger('id_pendaftaran')->nullable()->after('id_radiologi');
            }

            if (!Schema::hasColumn('radiologi', 'id_pendaftaran_asal')) {
                $table->unsignedInteger('id_pendaftaran_asal')->nullable()->after('id_pendaftaran');
            }
        });
    }

    public function down(): void
    {
        Schema::table('radiologi', function (Blueprint $table) {
            foreach (['id_pendaftaran_asal', 'id_pendaftaran'] as $kolom) {
                if (Schema::hasColumn('radiologi', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};