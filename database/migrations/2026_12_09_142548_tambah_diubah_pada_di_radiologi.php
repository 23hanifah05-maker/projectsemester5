<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('radiologi', 'diubah_pada')) {
            Schema::table('radiologi', function (Blueprint $table) {
                $table->timestamp('diubah_pada')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('radiologi', 'diubah_pada')) {
            Schema::table('radiologi', function (Blueprint $table) {
                $table->dropColumn('diubah_pada');
            });
        }
    }
};