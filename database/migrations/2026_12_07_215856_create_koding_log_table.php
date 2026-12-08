<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('koding_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pendaftaran');
            $table->string('poli', 50);
            $table->string('dikoding_oleh', 100)->nullable();
            $table->dateTime('dikoding_pada')->nullable();
            $table->timestamps();

            $table->unique(['id_pendaftaran', 'poli']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('koding_log');
    }
};