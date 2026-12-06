<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WilayahSeeder extends Seeder
{
    private const API = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    // Kode provinsi yang diimpor. Isi null untuk seluruh Indonesia.
    private const PROVINSI = ['35'];

    public function run(): void
    {
        $res = Http::withoutVerifying()->get(self::API . '/provinces.json');

        if (!$res->ok()) {
            throw new \RuntimeException('Gagal mengambil data provinsi.');
        }

        $provinsi = $res->json();

        if (self::PROVINSI) {
            $provinsi = array_values(array_filter(
                $provinsi,
                fn ($p) => in_array($p['id'], self::PROVINSI)
            ));
        }

        $this->simpan(array_map(fn ($p) => [
            'id' => $p['id'],
            'parent_id' => null,
            'nama' => $p['name'],
            'tingkat' => 1,
        ], $provinsi));

        $induk = array_column($provinsi, 'id');

        $tingkat = [
            2 => 'regencies',
            3 => 'districts',
            4 => 'villages',
        ];

        foreach ($tingkat as $level => $path) {
            $idBaru = [];

            foreach (array_chunk($induk, 20) as $chunk) {
                $responses = Http::pool(fn ($pool) => array_map(
                    fn ($id) => $pool->as($id)->withoutVerifying()->get(self::API . "/{$path}/{$id}.json"),
                    $chunk
                ));

                $rows = [];

                foreach ($chunk as $id) {
                    $r = $responses[$id] ?? null;

                    if (!($r instanceof Response) || !$r->ok()) {
                        throw new \RuntimeException("Gagal mengambil {$path}/{$id}. Jalankan ulang seeder.");
                    }

                    foreach ($r->json() as $row) {
                        $rows[] = [
                            'id' => $row['id'],
                            'parent_id' => $id,
                            'nama' => $row['name'],
                            'tingkat' => $level,
                        ];
                        $idBaru[] = $row['id'];
                    }
                }

                $this->simpan($rows);
            }

            $induk = $idBaru;
        }
    }

    private function simpan(array $rows): void
    {
        foreach (array_chunk($rows, 500) as $bagian) {
            DB::table('wilayah')->upsert(
                $bagian,
                ['id'],
                ['parent_id', 'nama', 'tingkat']
            );
        }
    }
}