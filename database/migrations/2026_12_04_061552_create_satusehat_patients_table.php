<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satusehat_patients', function (Blueprint $table) {
            $table->id();

            $table->string('no_rm', 20)->collation('utf8mb4_general_ci')->unique();

            $table->string('ihs_number')->nullable()->unique();

            $table->enum('status', [
                'belum_dipetakan',
                'sudah_dipetakan'
            ])->default('belum_dipetakan');

            $table->timestamps();

            $table->foreign('no_rm')
                ->references('no_rm')
                ->on('pasien')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satusehat_patients');
    }
};