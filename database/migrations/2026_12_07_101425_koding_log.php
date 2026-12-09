<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('koding_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pendaftaran');
            $table->string('poli', 20);
            $table->string('dikoding_oleh');
            $table->timestamp('dikoding_pada');
            $table->unique(['id_pendaftaran', 'poli']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('koding_log');
    }
};