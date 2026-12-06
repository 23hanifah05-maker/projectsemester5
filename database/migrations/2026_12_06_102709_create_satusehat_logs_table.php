<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satusehat_logs', function (Blueprint $table) {
            $table->id();
            $table->string('resource_type', 50);
            $table->string('local_id')->nullable();
            $table->string('ihs_id')->nullable();
            $table->string('status', 30);
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->text('message')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satusehat_logs');
    }
};
