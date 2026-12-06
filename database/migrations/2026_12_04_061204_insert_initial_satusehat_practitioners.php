<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $dokters = DB::table('user')
            ->where('role', 'dokter')
            ->get(['id_user']);

        foreach ($dokters as $dokter) {
            DB::table('satusehat_practitioners')
                ->insertOrIgnore([
                    'id_user' => $dokter->id_user,
                    'ihs_number' => null,
                    'status' => 'belum_dipetakan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        $dokterIds = DB::table('user')
            ->where('role', 'dokter')
            ->pluck('id_user');

        DB::table('satusehat_practitioners')
            ->whereIn('id_user', $dokterIds)
            ->whereNull('ihs_number')
            ->where('status', 'belum_dipetakan')
            ->delete();
    }
};
