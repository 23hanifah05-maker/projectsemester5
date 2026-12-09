<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        
        if (!Schema::hasColumn('user', 'id_poli')) {
    Schema::table('user', function (Blueprint $table) {
        $table->unsignedBigInteger('id_poli')->nullable()->after('role');
    });
}

        // Hubungkan setiap akun dokter dengan poli masing-masing
        DB::table('user')->where('id_user', 7)->update(['id_poli' => 1]);
        DB::table('user')->where('id_user', 8)->update(['id_poli' => 2]);
        DB::table('user')->where('id_user', 9)->update(['id_poli' => 3]);
        DB::table('user')->where('id_user', 10)->update(['id_poli' => 4]);
        DB::table('user')->where('id_user', 11)->update(['id_poli' => 5]);
    }

    public function down(): void
    {
        Schema::table('user', function (Blueprint $table) {
            $table->dropColumn('id_poli');
        });
    }
};
