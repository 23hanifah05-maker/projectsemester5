<?php

namespace App\Http\Controllers;

use App\Services\SatuSehatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Simpan di: app/Http/Controllers/SatuSehatDokterController.php
 *
 * Tabel yang dipakai:
 *  - satusehat_practitioners (id, id_user, nik, ihs_number, satusehat_nama, status)
 *  - satusehat_logs          (resource_type, local_id, ihs_id, status, http_status, message, response)
 */
class SatuSehatDokterController extends Controller
{
    // Sesuaikan dengan nilai yang sudah dipakai di tabel kamu
    private const STATUS_DIPETAKAN = 'sudah_dipetakan';   // pasangan dari 'belum_dipetakan' (dipakai SatuSehatLogController dan blade)
    private const LOG_BERHASIL     = 'berhasil';
    private const LOG_GAGAL        = 'gagal';

    /** $id = id baris di tabel satusehat_practitioners */
    public function cariIhs(SatuSehatService $satusehat, int $id): RedirectResponse
    {
        $row = DB::table('satusehat_practitioners')->where('id', $id)->first();
        abort_if(!$row, 404);

        if (empty($row->nik)) {
            return back()->with('error', 'NIK dokter belum diisi, jadi IHS Number tidak bisa dicari.');
        }

        try {
            $res = $satusehat->cariPractitionerByNik($row->nik);
        } catch (Throwable $e) {
            $this->catatLog($row->id_user, null, self::LOG_GAGAL, null,
                'Gagal terhubung ke SATUSEHAT: ' . $e->getMessage(), null);

            return back()->with('error', 'Tidak dapat terhubung ke SATUSEHAT: ' . $e->getMessage());
        }

        $practitioner = $res->json('entry.0.resource');

        if (!$res->successful() || empty($practitioner['id'])) {
            $pesan = $res->successful()
                ? 'NIK tidak ditemukan di SATUSEHAT. Pastikan memakai NIK data uji sandbox.'
                : 'SATUSEHAT menolak permintaan (HTTP ' . $res->status() . ').';

            $this->catatLog($row->id_user, null, self::LOG_GAGAL, $res->status(), $pesan, $res->body());

            return back()->with('error', $pesan);
        }

        $nama = $this->ambilNama($practitioner);

        DB::table('satusehat_practitioners')->where('id', $id)->update([
            'ihs_number'     => $practitioner['id'],
            'satusehat_nama' => $nama,
            'status'         => self::STATUS_DIPETAKAN,
            'updated_at'     => now(),
        ]);

        $this->catatLog($row->id_user, $practitioner['id'], self::LOG_BERHASIL, $res->status(),
            'Cari IHS Practitioner berdasarkan NIK berhasil', $res->body());

        return back()->with('success', "IHS Number berhasil didapat: {$practitioner['id']} ({$nama}).");
    }

    /** Nama practitioner dari balasan FHIR: name[0].text, kalau kosong gabungkan given + family. */
    private function ambilNama(array $practitioner): ?string
    {
        $name = $practitioner['name'][0] ?? null;

        if (!$name) {
            return null;
        }

        if (!empty($name['text'])) {
            return $name['text'];
        }

        $gabungan = trim(implode(' ', $name['given'] ?? []) . ' ' . ($name['family'] ?? ''));

        return $gabungan !== '' ? $gabungan : null;
    }

    /** Catat ke satusehat_logs (muncul di Riwayat Integrasi). Tidak boleh menggagalkan proses utama. */
    private function catatLog(int $idUser, ?string $ihsId, string $status, ?int $httpStatus, string $pesan, ?string $response): void
    {
        try {
            DB::table('satusehat_logs')->insert([
                'resource_type' => 'Practitioner',
                'local_id'      => $idUser,
                'ihs_id'        => $ihsId,
                'status'        => $status,
                'http_status'   => $httpStatus,
                'message'       => mb_substr($pesan, 0, 500),
                'response'      => $response,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat satusehat_logs: ' . $e->getMessage());
        }
    }
}