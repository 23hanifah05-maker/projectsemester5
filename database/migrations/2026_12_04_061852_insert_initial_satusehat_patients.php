<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $pasien = DB::table('pasien')->get(['no_rm']);

        foreach ($pasien as $item) {
            DB::table('satusehat_patients')->insertOrIgnore([
                'no_rm' => $item->no_rm,
                'ihs_number' => null,
                'status' => 'belum_dipetakan',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Tidak menghapus data pemetaan pasien saat rollback.
    }
};