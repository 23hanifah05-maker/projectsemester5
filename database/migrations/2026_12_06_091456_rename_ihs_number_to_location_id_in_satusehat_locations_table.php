<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('satusehat_locations', function (Blueprint $table) {
            $table->renameColumn('ihs_number', 'location_id');
        });
    }

    public function down(): void
    {
        Schema::table('satusehat_locations', function (Blueprint $table) {
            $table->renameColumn('location_id', 'ihs_number');
        });
    }
};