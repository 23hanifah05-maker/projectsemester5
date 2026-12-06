<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pendaftaran = DB::table('pendaftaran')
            ->get(['id_pendaftaran']);

        foreach ($pendaftaran as $item) {
            DB::table('satusehat_encounters')->insertOrIgnore([
                'id_pendaftaran' => $item->id_pendaftaran,
                'ihs_number' => null,
                'status' => 'belum_dikirim',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak menghapus data pemetaan Encounter saat rollback.
    }
};
