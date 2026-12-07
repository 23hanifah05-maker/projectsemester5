<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Resume Medis semua poli (Obgyn, Syaraf, Jantung, Jiwa) -> tabel `resume_medis`.
 * 1 id_pendaftaran = 1 resume, jadi simpan ulang = update.
 * Tanpa Model & tanpa file migration: semua di sini.
 *
 * Hak akses ada di routes: dokter & pmik (+ admin) simpan, perawat hanya lihat.
 * Muat data lama di view poli:
 *     \App\Http\Controllers\ResumeMedisController::ambil($id_pendaftaran)
 */
class ResumeMedisController extends Controller
{
    private const TABEL = 'resume_medis';
    private const POLI  = ['obgyn', 'syaraf', 'jantung', 'jiwa'];

    /** Resume satu kunjungan sebagai array untuk view ($resumeTersimpan), atau null. */
    public static function ambil($idPendaftaran): ?array
    {
        if (!$idPendaftaran) {
            return null;
        }

        $r = DB::table(self::TABEL)->where('id_pendaftaran', $idPendaftaran)->first();
        if (!$r) {
            return null;
        }

        $a = (array) $r;
        $a['edukasi'] = json_decode($a['edukasi'] ?? '[]', true) ?: [];
        $a['snomed']  = json_decode($a['snomed'] ?? '[]', true) ?: [];
        $a['jam_ttd'] = !empty($a['jam_ttd']) ? substr($a['jam_ttd'], 0, 5) : null; // input time: HH:MM
        $a['asesmen'] = $a['keluhan'] ?? null; // nama lama, supaya view lama tetap terbaca

        return $a;
    }

    public function store(Request $request, string $poli)
    {
        abort_unless(in_array($poli, self::POLI, true), 404);

        // Poli Syaraf mengirim {id_pendaftaran, data:{...}}; ratakan supaya sama dengan poli lain.
        if (is_array($request->input('data'))) {
            $request->merge($request->input('data') + ['id_pendaftaran' => $request->input('id_pendaftaran')]);
        }
        // Nama lama 'asesmen' = kolom 'keluhan'
        if (!$request->has('keluhan') && $request->has('asesmen')) {
            $request->merge(['keluhan' => $request->input('asesmen')]);
        }

        $data = $request->validate([
            'id_pendaftaran' => 'required|integer|min:1',
            'alamat'         => 'nullable|string',
            'kelurahan'      => 'nullable|string|max:100',
            'kecamatan'      => 'nullable|string|max:100',
            'kota'           => 'nullable|string|max:100',
            'provinsi'       => 'nullable|string|max:100',
            'kode_pos'       => 'nullable|digits:5',
            'pembayaran'     => 'nullable|string|max:50',
            'tgl_kunjungan'  => 'nullable|date',
            'tgl_keluar'     => 'nullable|date|after_or_equal:tgl_kunjungan',
            'pj_nama'        => 'nullable|string|max:100',
            'pj_hubungan'    => 'nullable|string|max:50',
            'pj_jk'          => 'nullable|in:Laki-laki,Perempuan',
            'pj_hp'          => 'nullable|string|max:20',
            'keluhan'        => 'nullable|string',
            'kesadaran'      => 'nullable|string',
            'fisik'          => 'nullable|string',
            'penunjang'      => 'nullable|string',
            'dx_utama'       => 'nullable|string',
            'dx_sekunder'    => 'nullable|string',
            'tindakan'       => 'nullable|string',
            'terapi'         => 'nullable|string',
            'instruksi'      => 'nullable|string',
            'edukasi'        => 'nullable|array',
            'edukasi.*'      => 'string|max:100',
            'prognosis'      => 'nullable|string|max:50',
            'kondisi_keluar' => 'nullable|string|max:50',
            'cara_keluar'    => 'nullable|string|max:50',
            'snomed'         => 'nullable|array',
            'tanggal_ttd'    => 'nullable|date',
            'jam_ttd'        => 'nullable|date_format:H:i',
            'ttd_dpjp'       => ['nullable', 'string', 'max:300000', 'starts_with:data:image/png;base64,'],
        ], [
            'id_pendaftaran.required'   => 'Data kunjungan (id pendaftaran) tidak ditemukan.',
            'kode_pos.digits'           => 'Kode pos harus 5 angka.',
            'tgl_keluar.after_or_equal' => 'Tanggal keluar tidak boleh sebelum tanggal kunjungan.',
            'jam_ttd.date_format'       => 'Format jam TTD harus JJ:MM.',
        ]);

        $user   = auth()->user();
        $idUser = $user ? $user->getKey() : null;
        $id   = $data['id_pendaftaran'];
        $lama = DB::table(self::TABEL)->where('id_pendaftaran', $id)->first();

        // Nama terang (poin 8) diisi SERVER dari user login, bukan dari browser.
        // Kalau tanda tangan tidak berubah, penanda tangan lama dipertahankan.
        if (empty($data['ttd_dpjp'])) {
            $data['ttd_nama'] = $data['ttd_user_id'] = null;
        } elseif ($lama && $lama->ttd_dpjp === $data['ttd_dpjp'] && $lama->ttd_nama) {
            $data['ttd_nama']    = $lama->ttd_nama;
            $data['ttd_user_id'] = $lama->ttd_user_id;
        } else {
            $data['ttd_nama']    = $user->nama ?? $user->name ?? $user->username ?? '';
            $data['ttd_user_id'] = $idUser;
        }

        // edukasi & snomed disimpan sebagai JSON
        foreach (['edukasi', 'snomed'] as $k) {
            if (array_key_exists($k, $data)) {
                $data[$k] = json_encode($data[$k] ?? [], JSON_UNESCAPED_UNICODE);
            }
        }

        unset($data['id_pendaftaran']);
        $data['diubah_oleh'] = $idUser;
        $data['updated_at']  = now();

        if ($lama) {
            DB::table(self::TABEL)->where('id_pendaftaran', $id)->update($data);
        } else {
            DB::table(self::TABEL)->insert($data + [
                'id_pendaftaran' => $id,
                'dibuat_oleh'    => $idUser,
                'created_at'     => now(),
            ]);
        }

        return response()->json([
            'success'  => true,
            'message'  => 'Resume medis berhasil disimpan.',
            'pesan'    => 'Resume medis berhasil disimpan.',
            'ttd_nama' => $data['ttd_nama'],
        ]);
    }
}