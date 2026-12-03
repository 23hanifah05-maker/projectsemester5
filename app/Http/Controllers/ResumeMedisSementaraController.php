<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/**
 * Resume Medis SEMENTARA untuk Poli Jantung & Poli Jiwa.
 * Data disimpan di SESSION (belum ke database), jadi hilang
 * saat logout / session habis.
 *
 * Nanti kalau tabel sudah siap, cukup ganti isi store()
 * dengan simpan ke model (seperti Poli Syaraf). View tidak perlu diubah.
 */
class ResumeMedisSementaraController extends Controller
{
    private const POLI = ['jantung', 'jiwa'];

    public function store(Request $request, string $poli)
    {
        abort_unless(in_array($poli, self::POLI, true), 404);

        $data = $request->validate([
            'no_rm'             => 'required|string|max:20',
            'id_pendaftaran'    => 'nullable',
            'alamat'            => 'nullable|string',
            'kelurahan'         => 'nullable|string|max:100',
            'kecamatan'         => 'nullable|string|max:100',
            'kota'              => 'nullable|string|max:100',
            'provinsi'          => 'nullable|string|max:100',
            'kode_pos'          => 'nullable|digits:5',
            'pembayaran'        => 'nullable|string|max:50',
            'tanggal_kunjungan' => 'nullable|date',
            'tanggal_keluar'    => 'nullable|date|after_or_equal:tanggal_kunjungan',
            'pj_nama'           => 'nullable|string|max:100',
            'pj_hubungan'       => 'nullable|string|max:50',
            'pj_jenis_kelamin'  => 'nullable|in:Laki-laki,Perempuan',
            'pj_no_hp'          => 'nullable|string|max:20',
            'keluhan'           => 'nullable|string',
            'kesadaran'         => 'nullable|string',
            'pemeriksaan_fisik' => 'nullable|string',
            'penunjang'         => 'nullable|string',
            'diagnosa_utama'    => 'nullable|string',
            'diagnosa_sekunder' => 'nullable|string',
            'tindakan'          => 'nullable|string',
            'terapi'            => 'nullable|string',
            'instruksi'         => 'nullable|string',
            'edukasi'           => 'nullable|array',
            'edukasi.*'         => 'string|max:100',
            'prognosis'         => 'nullable|string|max:50',
            'kondisi_keluar'    => 'nullable|string|max:50',
            'cara_keluar'       => 'nullable|string|max:50',
            'snomed'            => 'nullable|array',
            'snomed.*'          => 'array',
            'snomed.*.*'        => 'string|max:50',
            'tanggal_ttd'       => 'nullable|date',
            'jam_ttd'           => 'nullable|date_format:H:i',
            'ttd_dpjp'          => ['nullable', 'string', 'max:300000', 'starts_with:data:image/png;base64,'],
        ], [
            'kode_pos.digits'               => 'Kode pos harus 5 angka.',
            'tanggal_keluar.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal kunjungan.',
            'jam_ttd.date_format'           => 'Format jam TTD harus JJ:MM.',
        ]);

        $kunci = $data['no_rm'] . '_' . ($data['id_pendaftaran'] ?? 'baru');
        $data['disimpan_pada'] = now()->toDateTimeString();

        session()->put("resume_medis.$poli.$kunci", $data);

        return response()->json([
            'pesan' => 'Resume medis tersimpan sementara (belum ke database).',
        ]);
    }
}