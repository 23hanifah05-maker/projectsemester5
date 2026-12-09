<?php

namespace App\Console\Commands;

use App\Services\SatuSehatService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Simpan di: app/Console/Commands/CariIhsPasien.php
 *
 * Contoh:
 *   php artisan satusehat:cari-ihs-pasien                 (hanya tampilkan hasil)
 *   php artisan satusehat:cari-ihs-pasien --nik=9271060312000001
 *   php artisan satusehat:cari-ihs-pasien --simpan        (simpan ke pasien.ihs_number)
 *   php artisan satusehat:cari-ihs-pasien --simpan --semua (termasuk yang sudah punya IHS)
 */
class CariIhsPasien extends Command
{
    protected $signature = 'satusehat:cari-ihs-pasien
                            {--nik= : Cari satu NIK saja}
                            {--simpan : Simpan IHS yang ditemukan ke tabel pasien}
                            {--semua : Sertakan pasien yang sudah punya IHS Number}';

    protected $description = 'Cari IHS Number pasien dari SATUSEHAT berdasarkan NIK';

    public function handle(SatuSehatService $satusehat): int
    {
        $query = DB::table('pasien')->select('no_rm', 'nama_pasien', 'nik', 'ihs_number');

        if ($nik = $this->option('nik')) {
            $query->where('nik', $nik);
        } elseif (! $this->option('semua')) {
            $query->whereNull('ihs_number');
        }

        $pasiens = $query->orderBy('no_rm')->get();

        if ($pasiens->isEmpty()) {
            $this->warn('Tidak ada pasien yang cocok.');
            return self::SUCCESS;
        }

        $rows = [];

        foreach ($pasiens as $p) {
            try {
                $ihs = $satusehat->cariIhsPasien($p->nik);
            } catch (\Throwable $e) {
                $this->error('Gagal menghubungi SATUSEHAT: ' . $e->getMessage());
                return self::FAILURE;
            }

            $status = $ihs ? 'ditemukan' : 'tidak ditemukan / gagal';

            if ($ihs && ! preg_match('/^P\d{11}$/', $ihs)) {
                // Format tidak lazim (mis. UUID): jangan disimpan, cukup ditampilkan.
                $status = 'format IHS tidak lazim, tidak disimpan';
            } elseif ($ihs && $this->option('simpan')) {
                DB::table('pasien')->where('no_rm', $p->no_rm)->update(['ihs_number' => $ihs]);
                $status .= ' (disimpan)';
            }

            $rows[] = [$p->no_rm, $p->nama_pasien, $p->nik, $ihs ?? '-', $status];
        }

        $this->table(['no_rm', 'nama lokal', 'NIK', 'IHS Number', 'status'], $rows);

        if (! $this->option('simpan')) {
            $this->line('Belum disimpan. Tambahkan --simpan untuk menyimpan ke tabel pasien.');
        }

        return self::SUCCESS;
    }
}