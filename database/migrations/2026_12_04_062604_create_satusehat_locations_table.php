<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satusehat_locations', function (Blueprint $table) {
            $table->id();

            $table->integer('id_poli')->unique();

            $table->string('ihs_number')->nullable()->unique();

            $table->enum('status', [
                'belum_dipetakan',
                'sudah_dipetakan'
            ])->default('belum_dipetakan');

            $table->timestamps();

            $table->foreign('id_poli')
                ->references('id_poli')
                ->on('poli')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satusehat_locations');
    }
};