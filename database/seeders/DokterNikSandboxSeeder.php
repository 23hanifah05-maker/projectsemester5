<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Simpan di: database/seeders/DokterNikSandboxSeeder.php
 * Jalankan : php artisan db:seed --class=DokterNikSandboxSeeder
 *
 * Mengisi NIK data uji dari dokumentasi sandbox SATUSEHAT (Practitioner) ke dokter lokal.
 * Hanya NIK yang diisi. IHS Number didapat dari API lewat tombol "Cari IHS".
 * Ini data uji, BUKAN NIK asli dokter.
 */
class DokterNikSandboxSeeder extends Seeder
{
    public function run(): void
    {
        // Cari kolom nama dokter yang dipakai tabel dokter
        $kolomNama = collect(['nama_dokter', 'nama', 'name'])
            ->first(fn ($k) => Schema::hasColumn('dokter', $k));

        if (!$kolomNama) {
            $this->command->error('Kolom nama dokter tidak ditemukan (dicari: nama_dokter, nama, name). Sesuaikan seeder ini.');
            return;
        }

        // potongan nama dokter lokal => NIK data uji sandbox
        $peta = [
            'Ratna'        => '3519111703800007', // dr. Alicia Chrissy, Sp.N.
            'Aditya Iqbal' => '3217040109800006', // dr. Olivia Kirana, Sp.OG
            'Bagus'        => '3171071609900003', // dr. Syarifuddin, Sp.Pd.
            'Devi'         => '3322071302900002', // dr. Yoga Yandika, Sp.A
            'Ichwanul'     => '7209061211900001', // dr. Alexander
        ];

        foreach ($peta as $potonganNama => $nik) {
            $jumlah = DB::table('dokter')
                ->where($kolomNama, 'like', "%{$potonganNama}%")
                ->update(['nik' => $nik]);

            $this->command->info("{$potonganNama}: {$jumlah} baris diperbarui");
        }
    }
}
