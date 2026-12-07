<?php

namespace Database\Seeders;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class DokterSeeder extends Seeder
{
    public function run(): void
    {
        // kolom penghubung akun dokter dengan poli miliknya
        if (!Schema::hasColumn('user', 'id_poli')) {
            Schema::table('user', function (Blueprint $table) {
                $table->unsignedInteger('id_poli')->nullable()->after('role');
            });
        }

        $dokter = [
            ['id_user' => 7,  'username' => 'dr. Ratna Wijayanti',     'password' => 'Ratna@719204', 'slug' => 'saraf'],
            ['id_user' => 8,  'username' => 'dr. Aditya Iqbal M',      'password' => 'Aditya@58213', 'slug' => 'obgyn'],
            ['id_user' => 9,  'username' => 'dr. Bagus Fitriadi',      'password' => 'Bagus@402917', 'slug' => 'jantung'],
            ['id_user' => 10, 'username' => 'dr. Devi Anggraeni P',    'password' => 'Devi@9371024', 'slug' => 'jiwa'],
            ['id_user' => 11, 'username' => 'Dr. Spesialis Radiologi', 'password' => 'Radio@264819', 'slug' => 'radiologi'],
        ];

        foreach ($dokter as $d) {
            $idPoli = DB::table('poli')->where('slug', $d['slug'])->value('id_poli');

            DB::table('user')->updateOrInsert(
                ['id_user' => $d['id_user']],
                [
                    'username' => $d['username'],
                    'password' => Hash::make($d['password']),
                    'role'     => 'dokter',
                    'id_poli'  => $idPoli,
                ]
            );
        }
    }
}