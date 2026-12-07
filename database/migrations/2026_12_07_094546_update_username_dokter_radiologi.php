<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('user')
            ->where('id_user', 11)
            ->update([
                'username' => 'dr. Ichwanul Aminin',
            ]);
    }

    public function down(): void
    {
        DB::table('user')
            ->where('id_user', 11)
            ->update([
                'username' => 'dr. Ichwanul Aminin, Sp.Rad',
            ]);
    }
};
