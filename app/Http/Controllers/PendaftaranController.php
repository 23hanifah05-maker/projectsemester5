<?php

namespace App\Http\Controllers;

use App\Helpers\Audit;
use App\Models\Pasien;
use App\Models\Poli;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PendaftaranController extends Controller
{
    /**
     * Menampilkan master data pasien dari database.
     */
    public function index(Request $request)
    {
        $keyword = trim($request->input('keyword', ''));
        $dari = $request->input('dari');
        $sampai = $request->input('sampai');

        // Mengambil ID pendaftaran terakhir untuk setiap pasien.
        $pendaftaranTerakhir = DB::table('pendaftaran')
            ->select(
                'no_rm',
                DB::raw('MAX(id_pendaftaran) as id_pendaftaran')
            )
            ->groupBy('no_rm');

        $query = Pasien::query()
            ->leftJoinSub(
                $pendaftaranTerakhir,
                'pt',
                function ($join) {
                    $join->on(
                        'pasien.no_rm',
                        '=',
                        'pt.no_rm'
                    );
                }
            )
            ->leftJoin(
                'pendaftaran as p',
                'p.id_pendaftaran',
                '=',
                'pt.id_pendaftaran'
            )
            ->leftJoin(
                'poli as po',
                'po.id_poli',
                '=',
                'p.id_poli'
            )
            ->select(
                'pasien.*',
                'p.tgl_registrasi',
                'p.jenis_pembayaran as pembayaran',
                'p.nomor_bpjs',
                'p.dpjp as dokter',
                'po.nama_poli as nama_poli'
            );

        // Filter tanggal berdasarkan tanggal registrasi.
        if ($dari) {
            $query->whereDate(
                'p.tgl_registrasi',
                '>=',
                $dari
            );
        }

        if ($sampai) {
            $query->whereDate(
                'p.tgl_registrasi',
                '<=',
                $sampai
            );
        }

        // Pencarian berdasarkan nama, nomor RM, NIK, atau HP.
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where(
                    'pasien.nama_pasien',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.no_rm',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.nik',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.no_hp',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.alamat',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.kelurahan',
                    'like',
                    "%{$keyword}%"
                )
                ->orWhere(
                    'pasien.kecamatan',
                    'like',
                    "%{$keyword}%"
                );
            });
        }

        $dataPasien = $query
            ->orderByDesc('p.tgl_registrasi')
            ->orderByDesc('pasien.no_rm')
            ->get();

        return view('pendaftaran.index', compact(
            'dataPasien',
            'keyword',
            'dari',
            'sampai'
        ));
    }

    /**
     * Menampilkan formulir pendaftaran.
     */
    public function create()
    {
        $noRmBaru = $this->generateNoRm();
        $poli = Poli::all();

        return view('pendaftaran.create', compact(
            'noRmBaru',
            'poli'
        ));
    }

    /**
     * Mengecek apakah NIK sudah terdaftar (dipakai notifikasi di form).
     */
    public function cekNik(Request $request)
    {
        $request->validate(['nik' => 'required|digits:16']);

        $pasien = Pasien::where('nik', $request->input('nik'))->first();

        return response()->json([
            'terdaftar' => $pasien !== null,
            'no_rm' => $pasien?->no_rm,
            'nama_pasien' => $pasien?->nama_pasien,
        ]);
    }

    /**
     * Menyimpan data pasien, pendaftaran, dan General Consent.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'no_rm' => [
                'required',
                'digits:6',
                'unique:pasien,no_rm',
            ],

            'nama_pasien' => 'required|string|max:100',
            'nik' => 'required|digits:16|unique:pasien,nik',
            'tempat_lahir' => 'required|string|max:50',
            'tgl_lahir' => 'required|date',

            'jenis_kelamin' => 'required|integer|between:0,4',
            'agama' => 'required|integer|between:1,8',
            'pendidikan' => 'required|integer|between:0,8',
            'pekerjaan' => 'required|integer|between:0,5',

            'no_hp' => 'required|string|max:13',
            'suku' => 'required|string|max:30',
            'bangsa' => 'required|string|max:30',
            'bahasa' => 'required|string|max:30',

            'alamat' => 'required|string',
            'kelurahan' => 'required|string|max:255',
            'kecamatan' => 'required|string',
            'kabupaten' => 'required|string',
            'provinsi' => 'required|string|max:100',
            'kode_pos' => 'required|digits_between:1,10',
            'negara' => 'required|string|max:100',

            'pj_nama' => 'required|string|max:100',
            'pj_hubungan' => 'required|string|max:20',
            'pj_jenis_kelamin' => 'required|integer|between:0,4',
            'pj_no_hp' => 'required|string|max:13',
            'pj_alamat' => 'required|string',

            'poli' => 'required|string|exists:poli,slug',
            'dokter' => 'required|string|max:100',

            'pembayaran' => [
                'required',
                Rule::in(['umum', 'asuransi', 'bpjs']),
            ],
            'nomor_bpjs' => [
                'nullable',
                'required_if:pembayaran,bpjs',
                'string',
                'digits_between:1,13',
            ],

            'general_consent' => 'required|in:1',

            'gc_hak_kewajiban' => 'required|in:setuju,tidak_setuju',
            'gc_persetujuan_pelayanan' => 'required|in:setuju,tidak_setuju',
            'gc_pelepasan_informasi' => 'required|in:setuju,tidak_setuju',
            'gc_pengajuan_keluhan' => 'required|in:setuju,tidak_setuju',
            'gc_informasi_rawat_jalan' => 'required|in:setuju,tidak_setuju',
            'gc_kewajiban_pembayaran' => 'required|in:setuju,tidak_setuju',
            'gc_pernyataan_persetujuan' => 'required|in:setuju,tidak_setuju',

            'gc_konfirmasi' => 'required|in:1',
            'gc_anggota_keluarga' => 'nullable|json',

            'gc_ttd_pemberi' => 'required|string',
            'gc_nama_pemberi' => 'required|string|max:100',
            'gc_ttd_pasien' => 'required|string',
            'gc_nama_penandatangan' => 'required|string|max:100',

            'gc_tanggal' => 'nullable|string|max:20',
            'gc_jam' => 'nullable|string|max:20',

        ], [
            'nik.unique' => 'NIK sudah terdaftar. Gunakan menu tambah kunjungan di data pasien.',
            'general_consent.in' => 'General Consent belum disetujui.',
            'gc_konfirmasi.in' => 'Konfirmasi General Consent belum dicentang.',
        ]);

        $dataPoli = Poli::where(
            'slug',
            $validated['poli']
        )->firstOrFail();

        $jenisPembayaran = match ($validated['pembayaran']) {
            'umum' => 'umum',
            'asuransi' => 'asuransi swasta',
            'bpjs' => 'BPJS',
        };

        $nomorBpjs = $validated['pembayaran'] === 'bpjs'
            ? $validated['nomor_bpjs']
            : null;

        $noHp = $this->normalisasiNomorHp(
            $validated['no_hp']
        );

        $pjNoHp = $this->normalisasiNomorHp(
            $validated['pj_no_hp']
        );

        if (strlen($noHp) > 13 || strlen($pjNoHp) > 13) {
            return back()
                ->withErrors([
                    'no_hp' => 'Nomor HP maksimal 13 karakter, termasuk +62.',
                ])
                ->withInput();
        }

        $idPendaftaran = DB::transaction(function () use (
            $validated,
            $dataPoli,
            $jenisPembayaran,
            $nomorBpjs,
            $noHp,
            $pjNoHp
        ) {
            Pasien::create([
                'no_rm' => $validated['no_rm'],
                'nik' => $validated['nik'],
                'nama_pasien' => $validated['nama_pasien'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tgl_lahir' => $validated['tgl_lahir'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'agama' => $validated['agama'],
                'pendidikan' => $validated['pendidikan'],
                'pekerjaan' => $validated['pekerjaan'],
                'no_hp' => $noHp,
                'suku' => $validated['suku'],
                'bangsa' => $validated['bangsa'],
                'bahasa' => $validated['bahasa'],
                'alamat' => $validated['alamat'],
                'kelurahan' => $validated['kelurahan'],
                'kabupaten' => $validated['kabupaten'],
                'provinsi' => $validated['provinsi'],
                'kecamatan' => $validated['kecamatan'],
                'kode_pos' => $validated['kode_pos'],
                'negara' => $validated['negara'],
                'pj_nama' => $validated['pj_nama'],
                'pj_hubungan' => $validated['pj_hubungan'],
                'pj_jenis_kelamin' => $validated['pj_jenis_kelamin'],
                'pj_no_hp' => $pjNoHp,
                'pj_alamat' => $validated['pj_alamat'],
            ]);

            $pendaftaran = Pendaftaran::create([
                'tgl_registrasi' => now(),
                'no_rm' => $validated['no_rm'],
                'id_poli' => $dataPoli->id_poli,
                'dpjp' => $validated['dokter'],
                'jenis_pembayaran' => $jenisPembayaran,
                'nomor_bpjs' => $nomorBpjs,
            ]);

            return $pendaftaran->id_pendaftaran;
        });

        $this->simpanGeneralConsent(
            $validated,
            $idPendaftaran
        );

        Audit::catat(
            'Menambah data pasien baru: ' . $validated['nama_pasien'],
            'Pendaftaran',
            $validated['no_rm']
        );

        return redirect()
            ->route('pendaftaran.index')
            ->with(
                'success',
                'Data pasien dan pendaftaran berhasil disimpan.'
            );
    }

    /**
     * Menyimpan kunjungan baru untuk pasien yang sudah terdaftar.
     */
    public function storeKunjungan(Request $request, $no_rm)
    {
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        // Form modal mengirim "no_bpjs"; samakan dengan nama yang dibaca validasi
        if (!$request->filled('nomor_bpjs') && $request->filled('no_bpjs')) {
            $request->merge(['nomor_bpjs' => $request->input('no_bpjs')]);
        }

        $validated = $request->validate([
            'poli' => 'required|string|exists:poli,slug',
            'dokter' => 'required|string|max:100',

            'pembayaran' => [
                'required',
                Rule::in(['umum', 'asuransi', 'bpjs']),
            ],
            'nomor_bpjs' => [
                'nullable',
                'required_if:pembayaran,bpjs',
                'string',
                'digits_between:1,13',
            ],

            'pj_nama' => 'required|string|max:100',
            'pj_hubungan' => 'required|string|max:20',
            'pj_jenis_kelamin' => 'required|integer|between:0,4',
            'pj_no_hp' => 'required|string|max:13',
            'pj_alamat' => 'nullable|string|max:500',

            'general_consent' => 'required|in:1',

            'gc_hak_kewajiban' => 'required|in:setuju,tidak_setuju',
            'gc_persetujuan_pelayanan' => 'required|in:setuju,tidak_setuju',
            'gc_pelepasan_informasi' => 'required|in:setuju,tidak_setuju',
            'gc_pengajuan_keluhan' => 'required|in:setuju,tidak_setuju',
            'gc_informasi_rawat_jalan' => 'required|in:setuju,tidak_setuju',
            'gc_kewajiban_pembayaran' => 'required|in:setuju,tidak_setuju',
            'gc_pernyataan_persetujuan' => 'required|in:setuju,tidak_setuju',

            'gc_konfirmasi' => 'required|in:1',
            'gc_anggota_keluarga' => 'nullable|json',

            'gc_ttd_pemberi' => 'required|string',
            'gc_nama_pemberi' => 'required|string|max:100',
            'gc_ttd_pasien' => 'required|string',
            'gc_nama_penandatangan' => 'required|string|max:100',

            'gc_tanggal' => 'nullable|string|max:20',
            'gc_jam' => 'nullable|string|max:20',

        ], [
            'general_consent.in' => 'General Consent belum disetujui.',
            'gc_konfirmasi.in' => 'Konfirmasi General Consent belum dicentang.',
        ]);

        $dataPoli = Poli::where(
            'slug',
            $validated['poli']
        )->firstOrFail();

        $jenisPembayaran = match ($validated['pembayaran']) {
            'umum' => 'umum',
            'asuransi' => 'asuransi swasta',
            'bpjs' => 'BPJS',
        };

        $nomorBpjs = $validated['pembayaran'] === 'bpjs'
            ? $validated['nomor_bpjs']
            : null;

        $pjNoHp = $this->normalisasiNomorHp(
            $validated['pj_no_hp']
        );

        if (strlen($pjNoHp) > 13) {
            return back()
                ->withErrors([
                    'pj_no_hp' => 'Nomor HP maksimal 13 karakter, termasuk +62.',
                ])
                ->withInput();
        }

        $idPendaftaran = DB::transaction(function () use (
            $pasien,
            $validated,
            $dataPoli,
            $jenisPembayaran,
            $nomorBpjs,
            $pjNoHp
        ) {
            $dataPj = [
                'pj_nama' => $validated['pj_nama'],
                'pj_hubungan' => $validated['pj_hubungan'],
                'pj_jenis_kelamin' => $validated['pj_jenis_kelamin'],
                'pj_no_hp' => $pjNoHp,
            ];

            // Alamat hanya diubah kalau form mengirimnya
            if (!empty($validated['pj_alamat'])) {
                $dataPj['pj_alamat'] = $validated['pj_alamat'];
            }

            Pasien::where('no_rm', $pasien->no_rm)->update($dataPj);

            $pendaftaran = Pendaftaran::create([
                'tgl_registrasi' => now(),
                'no_rm' => $pasien->no_rm,
                'id_poli' => $dataPoli->id_poli,
                'dpjp' => $validated['dokter'],
                'jenis_pembayaran' => $jenisPembayaran,
                'nomor_bpjs' => $nomorBpjs,
            ]);

            return $pendaftaran->id_pendaftaran;
        });

        $validated['no_rm'] = $pasien->no_rm;

        $this->simpanGeneralConsent(
            $validated,
            $idPendaftaran
        );

        Audit::catat(
            'Menambah kunjungan baru ke ' . $dataPoli->nama_poli,
            'Pendaftaran',
            $pasien->no_rm
        );

        return redirect()
            ->route('pendaftaran.index')
            ->with('success', 'Kunjungan baru berhasil disimpan.');
    }

    /**
     * Mengambil seluruh riwayat kunjungan (semua poli) milik satu pasien.
     * Dipakai modal "Riwayat Kunjungan Pasien" di master data.
     */
    public function riwayatKunjungan($no_rm)
    {
        Pasien::where('no_rm', $no_rm)->firstOrFail();

        $data = DB::table('pendaftaran as p')
            ->leftJoin('poli as po', 'po.id_poli', '=', 'p.id_poli')
            ->where('p.no_rm', $no_rm)
            ->orderByDesc('p.id_pendaftaran')
            ->select(
                'p.id_pendaftaran',
                'p.tgl_registrasi',
                'p.dpjp',
                'p.jenis_pembayaran',
                'p.nomor_bpjs',
                'po.slug as poli_slug',
                'po.nama_poli'
            )
            ->get();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * Mengubah satu kunjungan (poli, dokter, pembayaran, no. BPJS).
     */
    public function updateKunjungan(Request $request, $id)
    {
        $kunjungan = Pendaftaran::where('id_pendaftaran', $id)->firstOrFail();

        $validated = $request->validate([
            'poli' => 'required|string|exists:poli,slug',
            'dokter' => 'required|string|max:100',

            'pembayaran' => [
                'required',
                Rule::in(['umum', 'asuransi', 'bpjs']),
            ],
            'nomor_bpjs' => [
                'nullable',
                'required_if:pembayaran,bpjs',
                'string',
                'digits_between:1,13',
            ],
        ]);

        $dataPoli = Poli::where('slug', $validated['poli'])->firstOrFail();

        $jenisPembayaran = match ($validated['pembayaran']) {
            'umum' => 'umum',
            'asuransi' => 'asuransi swasta',
            'bpjs' => 'BPJS',
        };

        $kunjungan->update([
            'id_poli' => $dataPoli->id_poli,
            'dpjp' => $validated['dokter'],
            'jenis_pembayaran' => $jenisPembayaran,
            'nomor_bpjs' => $validated['pembayaran'] === 'bpjs'
                ? $validated['nomor_bpjs']
                : null,
        ]);

        Audit::catat(
            'Mengubah kunjungan #' . $id . ' menjadi ' . $dataPoli->nama_poli
                . ' (' . $jenisPembayaran . ')',
            'Pendaftaran',
            $kunjungan->no_rm
        );

        return response()->json([
            'success' => true,
            'message' => 'Kunjungan berhasil diperbarui.',
        ]);
    }

    /**
     * Menghapus satu kunjungan (mis. pasien tidak jadi berobat).
     * Data pasien dan kunjungan lain tidak ikut terhapus.
     */
    public function destroyKunjungan($id)
    {
        $kunjungan = Pendaftaran::where('id_pendaftaran', $id)->firstOrFail();
        $noRm = $kunjungan->no_rm;

        try {
            DB::transaction(function () use ($id, $kunjungan) {
                // Hapus semua baris di tabel yang ber-FK ke pendaftaran(id_pendaftaran)
                $relasi = DB::table('information_schema.KEY_COLUMN_USAGE')
                    ->where('TABLE_SCHEMA', DB::getDatabaseName())
                    ->where('REFERENCED_TABLE_NAME', 'pendaftaran')
                    ->where('REFERENCED_COLUMN_NAME', 'id_pendaftaran')
                    ->select('TABLE_NAME', 'COLUMN_NAME')
                    ->get();

                foreach ($relasi as $rel) {
                    DB::table($rel->TABLE_NAME)
                        ->where($rel->COLUMN_NAME, $id)
                        ->delete();
                }

                $kunjungan->delete();
            });

            // Hapus file General Consent milik kunjungan ini saja
            $folder = 'general_consent/' . $noRm;

            Storage::disk('public')->delete([
                $folder . '/ttd_pemberi_' . $id . '.png',
                $folder . '/ttd_pasien_' . $id . '.png',
                $folder . '/data_' . $id . '.json',
            ]);

            Audit::catat(
                'Menghapus kunjungan #' . $id,
                'Pendaftaran',
                $noRm
            );

            return response()->json([
                'success' => true,
                'message' => 'Kunjungan berhasil dihapus.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kunjungan: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Membuat nomor rekam medis baru.
     */
    private function generateNoRm()
    {
        $angkaTerbesar = Pasien::pluck('no_rm')
            ->map(fn ($noRm) => (int) preg_replace('/\D/', '', (string) $noRm))
            ->max() ?? 0;

        $angkaBerikutnya = $angkaTerbesar + 1;

        do {
            $noRm = str_pad(
                $angkaBerikutnya,
                6,
                '0',
                STR_PAD_LEFT
            );

            $angkaBerikutnya++;
        } while (Pasien::where('no_rm', $noRm)->exists());

        return $noRm;
    }

    /**
     * Menyimpan General Consent ke database dan file storage.
     */
    private function simpanGeneralConsent(
        array $validated,
        int $idPendaftaran
    ): void {
        $folder = 'general_consent/' . $validated['no_rm'];

        // Nama file dibuat unik berdasarkan ID pendaftaran.
        $pathTtdPemberi = $folder . '/ttd_pemberi_' . $idPendaftaran . '.png';
        $pathTtdPasien = $folder . '/ttd_pasien_' . $idPendaftaran . '.png';

        // Simpan tanda tangan sebagai PNG.
        $this->simpanGambarBase64(
            $validated['gc_ttd_pemberi'],
            $pathTtdPemberi
        );

        $this->simpanGambarBase64(
            $validated['gc_ttd_pasien'],
            $pathTtdPasien
        );

        // Ambil data anggota keluarga.
        $anggota = json_decode(
            $validated['gc_anggota_keluarga'] ?? '[]',
            true
        );

        $anggota = is_array($anggota)
            ? array_values(array_filter(array_map(
                fn ($n) => is_string($n) ? trim($n) : '',
                $anggota
            )))
            : [];

        // Simpan data General Consent ke database.
        DB::table('general_consent')->insert([
            'id_pendaftaran' => $idPendaftaran,

            'hak_kewajiban' => $validated['gc_hak_kewajiban'],
            'persetujuan_pelayanan' => $validated['gc_persetujuan_pelayanan'],
            'pelepasan_informasi' => $validated['gc_pelepasan_informasi'],
            'pengajuan_keluhan' => $validated['gc_pengajuan_keluhan'],
            'informasi_rawat_jalan' => $validated['gc_informasi_rawat_jalan'],
            'kewajiban_pembayaran' => $validated['gc_kewajiban_pembayaran'],
            'pernyataan_persetujuan' => $validated['gc_pernyataan_persetujuan'],

            'konfirmasi' => $validated['gc_konfirmasi'],

            'anggota_keluarga' => json_encode(
                $anggota,
                JSON_UNESCAPED_UNICODE
            ),

            'ttd_pemberi' => $pathTtdPemberi,
            'nama_pemberi' => $validated['gc_nama_pemberi'],

            'ttd_pasien' => $pathTtdPasien,
            'nama_penandatangan' => $validated['gc_nama_penandatangan'],

            'tanggal' => $validated['gc_tanggal'] ?? now()->format('d/m/Y'),
            'jam' => $validated['gc_jam'] ?? now()->format('H.i'),
        ]);

        // Tetap menyimpan file JSON seperti mekanisme sebelumnya.
        Storage::disk('public')->put(
            $folder . '/data_' . $idPendaftaran . '.json',
            json_encode([
                'no_rm' => $validated['no_rm'],
                'id_pendaftaran' => $idPendaftaran,
                'nama_pemberi' => $validated['gc_nama_pemberi'],
                'nama_penandatangan' => $validated['gc_nama_penandatangan'],
                'anggota_keluarga' => $anggota,
                'disetujui_pada' => now()->toDateTimeString(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * Menyimpan gambar tanda tangan Base64 sebagai file PNG.
     */
    private function simpanGambarBase64(?string $data, string $path): void
    {
        $awalan = 'data:image/png;base64,';

        if (!$data || !str_starts_with($data, $awalan)) {
            return;
        }

        $biner = base64_decode(
            substr($data, strlen($awalan)),
            true
        );

        if ($biner === false) {
            return;
        }

        Storage::disk('public')->put($path, $biner);
    }

    /**
     * Menormalisasi nomor HP.
     */
    private function normalisasiNomorHp($nomor)
    {
        $nomor = trim($nomor);

        if (str_starts_with($nomor, '+62')) {
            return '+62' . preg_replace(
                '/\D/',
                '',
                substr($nomor, 3)
            );
        }

        if (str_starts_with($nomor, '62')) {
            return '+62' . preg_replace(
                '/\D/',
                '',
                substr($nomor, 2)
            );
        }

        if (str_starts_with($nomor, '0')) {
            return '+62' . preg_replace(
                '/\D/',
                '',
                substr($nomor, 1)
            );
        }

        return '+62' . preg_replace('/\D/', '', $nomor);
    }

    public function show($id)
    {
        return redirect()->route('pendaftaran.index');
    }

    public function edit($id)
    {
        return redirect()->route('pendaftaran.index');
    }

    public function update(Request $request, $id)
    {
        $pasien = Pasien::where('no_rm', $id)->firstOrFail();

        $validated = $request->validate([
            'nama_pasien' => 'required|string|max:100',

            'nik' => [
                'required',
                'string',
                'size:16',
                Rule::unique('pasien', 'nik')->ignore($pasien->no_rm, 'no_rm'),
            ],

            'tempat_lahir' => 'required|string|max:50',
            'tgl_lahir' => 'required|date',
            'jenis_kelamin' => 'required|integer|between:0,4',
            'agama' => 'required|integer|between:1,8',
            'pendidikan' => 'required|integer|between:0,8',
            'pekerjaan' => 'required|integer|between:0,5',
            'no_hp' => 'required|string|max:13',
            'suku' => 'required|string|max:30',
            'bangsa' => 'required|string|max:30',
            'bahasa' => 'required|string|max:30',
            'alamat' => 'required|string',
            'kelurahan' => 'required|string|max:255',
            'kecamatan' => 'required|string',
            'kabupaten' => 'required|string',
            'provinsi' => 'required|string|max:100',
            'kode_pos' => 'required|digits_between:1,10',
        ], [
            'nik.unique' => 'NIK sudah dipakai pasien lain.',
        ]);

        $noHp = $this->normalisasiNomorHp(
            $validated['no_hp']
        );

        if (strlen($noHp) > 13) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor HP maksimal 13 karakter, termasuk +62.',
            ], 422);
        }

        $validated['no_hp'] = $noHp;

        $lama = collect($pasien->getRawOriginal())
            ->only(array_keys($validated))
            ->all();

        $pasien->update($validated);

        Audit::catatPerubahan(
            'Pendaftaran',
            $pasien->no_rm,
            $lama,
            $validated,
            [
                'nama_pasien' => 'nama pasien',
                'nik' => 'NIK',
                'tempat_lahir' => 'tempat lahir',
                'tgl_lahir' => 'tanggal lahir',
                'jenis_kelamin' => 'jenis kelamin',
                'agama' => 'agama',
                'pendidikan' => 'pendidikan',
                'pekerjaan' => 'pekerjaan',
                'no_hp' => 'no HP',
                'suku' => 'suku',
                'bangsa' => 'bangsa',
                'bahasa' => 'bahasa',
                'alamat' => 'alamat',
                'kelurahan' => 'kelurahan',
                'kecamatan' => 'kecamatan',
                'kabupaten' => 'kabupaten',
                'provinsi' => 'provinsi',
                'kode_pos' => 'kode pos',
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diperbarui.',
        ]);
    }

    /**
     * Menghapus data pasien beserta seluruh relasi pendaftaran dan pemeriksaan medis.
     */
    public function destroy($id)
    {
        $pasien = Pasien::where('no_rm', $id)->firstOrFail();
        $namaPasien = $pasien->nama_pasien;
        $noRm = $pasien->no_rm;

        try {
            DB::transaction(function () use ($noRm, $pasien) {
                $databaseName = DB::getDatabaseName();

                // 1. Ambil semua id_pendaftaran milik pasien ini
                $idPendaftaranList = Pendaftaran::where('no_rm', $noRm)
                    ->pluck('id_pendaftaran');

                // 2. Hapus otomatis semua baris pada tabel yang memiliki foreign key ke pendaftaran(id_pendaftaran)
                if ($idPendaftaranList->isNotEmpty()) {
                    $relasiPendaftaran = DB::table('information_schema.KEY_COLUMN_USAGE')
                        ->where('TABLE_SCHEMA', $databaseName)
                        ->where('REFERENCED_TABLE_NAME', 'pendaftaran')
                        ->where('REFERENCED_COLUMN_NAME', 'id_pendaftaran')
                        ->select('TABLE_NAME', 'COLUMN_NAME')
                        ->get();

                    foreach ($relasiPendaftaran as $rel) {
                        DB::table($rel->TABLE_NAME)
                            ->whereIn($rel->COLUMN_NAME, $idPendaftaranList)
                            ->delete();
                    }
                }

                // 3. Hapus otomatis semua baris pada tabel yang memiliki foreign key ke pasien(no_rm)
                $relasiPasien = DB::table('information_schema.KEY_COLUMN_USAGE')
                    ->where('TABLE_SCHEMA', $databaseName)
                    ->where('REFERENCED_TABLE_NAME', 'pasien')
                    ->where('REFERENCED_COLUMN_NAME', 'no_rm')
                    ->select('TABLE_NAME', 'COLUMN_NAME')
                    ->get();

                foreach ($relasiPasien as $rel) {
                    if ($rel->TABLE_NAME !== 'pendaftaran') {
                        DB::table($rel->TABLE_NAME)
                            ->where($rel->COLUMN_NAME, $noRm)
                            ->delete();
                    }
                }

                // 4. Hapus riwayat pendaftaran pasien
                Pendaftaran::where('no_rm', $noRm)->delete();

                // 5. Hapus master data pasien
                $pasien->delete();
            });

            // 6. Hapus folder file tanda tangan & JSON General Consent di storage
            Storage::disk('public')->deleteDirectory('general_consent/' . $noRm);

            // 7. Catat ke Audit Trail
            Audit::catat(
                'Menghapus data pasien: ' . $namaPasien,
                'Pendaftaran',
                $noRm
            );

            return response()->json([
                'success' => true,
                'message' => 'Data pasien dan seluruh riwayatnya berhasil dihapus dari database.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data pasien: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function tambah($id)
    {
        return redirect()->route('pendaftaran.index');
    }
}