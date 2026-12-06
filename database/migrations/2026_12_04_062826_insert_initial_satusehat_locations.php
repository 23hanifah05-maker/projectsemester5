<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $polis = DB::table('poli')->get(['id_poli']);

        foreach ($polis as $poli) {
            DB::table('satusehat_locations')->insertOrIgnore([
                'id_poli' => $poli->id_poli,
                'ihs_number' => null,
                'status' => 'belum_dipetakan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak menghapus data pemetaan Location saat rollback.
    }
};