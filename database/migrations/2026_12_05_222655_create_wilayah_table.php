<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWilayahTable extends Migration
{
    public function up()
    {
        Schema::create('wilayah', function (Blueprint $table) {
            $table->string('id', 10)->primary();
            $table->string('parent_id', 10)->nullable();
            $table->string('nama', 100);
            $table->unsignedTinyInteger('tingkat'); // 1 provinsi, 2 kabupaten, 3 kecamatan, 4 kelurahan
            $table->index(['tingkat', 'parent_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('wilayah');
    }
}