<?php

namespace App\Http\Controllers;

use App\Helpers\Audit;
use App\Helpers\Mask;
use App\Models\Assesmen;
use App\Models\Pendaftaran;
use App\Models\Poli;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RadiologiController extends Controller
{
    private const PETA_JENIS_KELAMIN = [
        0 => 'Tidak diketahui',
        1 => 'Laki-laki',
        2 => 'Perempuan',
        3 => 'Tidak dapat ditentukan',
        4 => 'Tidak dikonfirmasi',
    ];

    private const PETA_AGAMA = [
        1 => 'Islam', 2 => 'Kristen', 3 => 'Katolik',
        4 => 'Hindu', 5 => 'Buddha', 6 => 'Konghucu',
    ];

    private const PETA_PENDIDIKAN = [
        0 => 'Tidak diketahui', 1 => 'Tidak sekolah', 2 => 'SD', 3 => 'SMP',
        4 => 'SMA', 5 => 'D1/D2', 6 => 'D3', 7 => 'S1', 8 => 'S2/S3',
    ];

    private const PETA_PEKERJAAN = [
        0 => 'Tidak diketahui', 1 => 'Tidak bekerja', 2 => 'PNS',
        3 => 'TNI/Polri', 4 => 'Swasta', 5 => 'Lainnya',
    ];

    private function jenisKelamin($kode): string
    {
        if ($kode === null || $kode === '') {
            return '-';
        }

        return is_numeric($kode) ? (self::PETA_JENIS_KELAMIN[(int) $kode] ?? '-') : (string) $kode;
    }

    private function tanggal(?string $nilai): ?Carbon
    {
        if (!$nilai) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Daftar pasien Radiologi = semua pasien yang DIRUJUK ke Radiologi
     * dari Poli Saraf, Obgyn, Jantung, dan Jiwa.
     *
     * Setiap rujukan membuat baris baru di tabel `pendaftaran` dengan poli Radiologi,
     * dan pemeriksaan yang diminta tersimpan di tabel `radiologi`.
     */
    public function index(Request $request)
    {
        $poliRadiologi = Poli::where('slug', 'radiologi')->firstOrFail();

        $query = Pendaftaran::with('pasien')
            ->where('id_poli', $poliRadiologi->id_poli);

        $dari = $this->tanggal($request->input('dari'));
        $sampai = $this->tanggal($request->input('sampai'));

        if ($dari || $sampai) {
            $dari = $dari ?? $sampai->copy();
            $sampai = $sampai ?? $dari->copy();

            if ($sampai->lt($dari)) {
                [$dari, $sampai] = [$sampai, $dari];
            }

            $query->whereBetween('tgl_registrasi', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()]);
        }

        $keyword = trim((string) $request->input('keyword', ''));
        if ($keyword !== '') {
            $query->whereHas('pasien', function ($q) use ($keyword) {
                $q->where('nama_pasien', 'like', "%{$keyword}%")
                    ->orWhere('nik', 'like', "%{$keyword}%")
                    ->orWhere('no_rm', 'like', "%{$keyword}%");
            });
        }

        // Satu baris per pasien (kunjungan radiologi terbaru di atas)
        $kunjunganTerbaru = $query
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->get()
            ->filter(fn ($item) => $item->pasien !== null)
            ->unique('no_rm')
            ->values();

        $pasien = $kunjunganTerbaru->map(function ($item) use ($poliRadiologi) {
            $p = $item->pasien;

            // Riwayat kunjungan RADIOLOGI pasien ini, lengkap dengan asal rujukan & hasil
            $riwayat = Pendaftaran::where('no_rm', $item->no_rm)
                ->where('id_poli', $poliRadiologi->id_poli)
                ->orderByDesc('tgl_registrasi')
                ->orderByDesc('id_pendaftaran')
                ->get()
                ->map(fn ($r) => $this->barisRiwayat($r, $poliRadiologi))
                ->values()
                ->all();

            $terbaru = $riwayat[0] ?? [];

            return (object) [
                // Kunjungan radiologi terbaru
                'id_pendaftaran' => $item->id_pendaftaran,
                // Tanggal saja (Y-m-d, zona waktu aplikasi) agar tidak bergeser ke UTC di JavaScript
                'tgl_kunjungan' => Carbon::parse($item->tgl_registrasi)->toDateString(),
                'status_periksa' => $item->status_periksa,
                'poli_asal' => $terbaru['asal'] ?? 'Mandiri',
                'dokter_pengirim' => $terbaru['dokter_pengirim'] ?? '-',
                'jenis_periksa' => implode(', ', $terbaru['ceklist'] ?? []),

                // Identitas pasien
                'no_rm' => $p->no_rm,
                'nama_pasien' => $p->nama_pasien,
                'nik' => Mask::nik($p->nik, 4, 'X'),
                'tgl_lahir' => $p->tgl_lahir,
                'tempat_lahir' => $p->tempat_lahir,
                'umur' => $p->tgl_lahir ? Carbon::parse($p->tgl_lahir)->age . ' tahun' : '-',
                'jenis_kelamin' => $this->jenisKelamin($p->jenis_kelamin),
                'alamat' => $p->alamat,
                'no_hp' => $p->no_hp,
                'suku' => $p->suku,
                'bangsa' => $p->bangsa,
                'bahasa' => $p->bahasa,
                'agama' => self::PETA_AGAMA[(int) $p->agama] ?? '-',
                'pendidikan' => self::PETA_PENDIDIKAN[(int) $p->pendidikan] ?? '-',
                'pekerjaan' => self::PETA_PEKERJAAN[(int) $p->pekerjaan] ?? '-',
                'kelurahan' => $p->kelurahan,
                'kecamatan' => $p->kecamatan,
                'kabupaten' => $p->kabupaten,
                'provinsi' => $p->provinsi,
                'kode_pos' => $p->kode_pos,
                'poli' => $poliRadiologi->nama_poli,
                'dokter' => $item->dpjp ?: ($poliRadiologi->nama_dokter ?? '-'),
                'pembayaran' => $item->jenis_pembayaran,
                'pj_nama' => $p->pj_nama,
                'pj_hubungan' => $p->pj_hubungan,
                'pj_jenis_kelamin' => $this->jenisKelamin($p->pj_jenis_kelamin),
                'pj_no_hp' => $p->pj_no_hp,
                'riwayat' => $riwayat,
            ];
        })->values();

        return view('radiologi.index', compact('pasien'));
    }

    /**
     * Satu baris Riwayat Kunjungan radiologi.
     *
     *   - belum ada hasil + kunjungan HARI INI + belum selesai  => 'menunggu' (klik membuka Form Radiologi)
     *   - selain itu (sudah ada hasil, atau hari sebelumnya)    => 'hasil'    (klik membuka Hasil Radiologi)
     *
     * Begitu hasil disimpan, baris otomatis berubah menjadi 'hasil'
     * walaupun masih di hari yang sama.
     */
    private function barisRiwayat(Pendaftaran $r, Poli $poliRadiologi): array
    {
        $waktu = Carbon::parse($r->tgl_registrasi);

        // Data dari tabel radiologi (permintaan + hasil)
        $data = DB::table('radiologi')
            ->where('id_pendaftaran', $r->id_pendaftaran)
            ->orderByDesc('id_radiologi')
            ->first();

        // Asal rujukan dicatat eksplisit saat rujukan dibuat (kolom id_pendaftaran_asal).
        // Kosong => pasien datang MANDIRI: tidak ada isian otomatis, hasil hanya di menu Radiologi.
        $asal = null;
        if ($data && !empty($data->id_pendaftaran_asal)) {
            $asal = Pendaftaran::with('poli')
                ->where('id_pendaftaran', $data->id_pendaftaran_asal)
                ->first();
        }

        $rujukan = $asal !== null;
        $namaAsal = $rujukan && $asal->poli ? 'Poli ' . $asal->poli->nama_poli : 'Mandiri';

        // Sebelum ada hasil: dokter = DPJP poli perujuk. Sesudahnya: yang tersimpan.
        $sudahAdaInterpretasi = trim((string) ($data->hasil_pemeriksaan ?? '')) !== '';
        $dpjpAsal = $rujukan ? trim((string) $asal->dpjp) : '';

        $dokterPengirim = (!$sudahAdaInterpretasi && $dpjpAsal !== '')
            ? $dpjpAsal
            : (($data->dokter_pengirim ?? '') ?: ($dpjpAsal ?: '-'));

        // Diagnosis & status alergi: pakai yang tersimpan; bila rujukan dan belum ada,
        // ambil dari asesmen kunjungan poli yang merujuk (Dx utama / Riwayat alergi).
        $diagnosis = !empty($data->diagnosis_masuk) ? $data->diagnosis_masuk : null;
        $alergi = !empty($data->status_alergi) ? $data->status_alergi : null;

        if ($rujukan && (!$diagnosis || !$alergi)) {
            $asesmenAsal = Assesmen::where('id_pendaftaran', $asal->id_pendaftaran)->first();

            if (!$diagnosis) {
                $dx = trim((string) ($asesmenAsal->dx_utama ?? ''));
                if ($dx === '' && $asesmenAsal) {
                    $dx = DB::table('detail_diagnosis')
                        ->join('kode_diagnosis', 'detail_diagnosis.id_kode10', '=', 'kode_diagnosis.id_icd10')
                        ->where('detail_diagnosis.id_assesmen', $asesmenAsal->id_assesmen)
                        ->get(['kode_diagnosis.icd_10', 'kode_diagnosis.diagnosa'])
                        ->map(fn ($d) => $d->icd_10 . ' - ' . $d->diagnosa)
                        ->implode('; ');
                }
                $diagnosis = $dx !== '' ? mb_substr($dx, 0, 255) : null;
            }
            if (!$alergi) {
                $alergi = $this->statusAlergiDariTeks($asesmenAsal->riwayat_alergi ?? null);
            }
        }

        $ceklist = $this->pecah($data->jenis_periksa ?? '');
        $jenis = $this->pecah($data->jenis_pemeriksaan ?? '');

        $interpretasi = trim((string) ($data->hasil_pemeriksaan ?? ''));

        // Scan: tabel radiologi_scan (banyak file). File lama (blob di kolom file_scan) tetap didukung.
        $scan = [];
        if ($data) {
            $scan = DB::table('radiologi_scan')
                ->where('id_radiologi', $data->id_radiologi)
                ->orderBy('id_scan')
                ->get(['id_scan', 'nama', 'mime'])
                ->map(fn ($s) => [
                    'nama' => $s->nama,
                    'url' => route('radiologi.scan', $s->id_scan),
                    'tipe' => $s->mime === 'application/pdf' ? 'pdf' : 'image',
                ])
                ->all();

            if (empty($scan) && !empty($data->file_scan)) {
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data->file_scan) ?: 'application/octet-stream';
                $scan[] = [
                    'nama' => 'Scan ' . ($ceklist[0] ?? 'Radiologi'),
                    'url' => 'data:' . $mime . ';base64,' . base64_encode($data->file_scan),
                    'tipe' => $mime === 'application/pdf' ? 'pdf' : 'image',
                ];
            }
        }

        $nomor = $data->nomor_permintaan
            ?? ('RAD-' . $waktu->format('Ymd') . '-' . str_pad((string) ($data->id_radiologi ?? $r->id_pendaftaran), 3, '0', STR_PAD_LEFT));

        $baris = [
            'id_pendaftaran' => $r->id_pendaftaran,
            'tgl' => $waktu->toDateString(),
            'asal' => $namaAsal,
            'dokter_pengirim' => $dokterPengirim,
            'ceklist' => $ceklist,
            'nomor_permintaan' => $nomor,
            // Hanya terisi bila berasal dari rujukan poli (form terisi otomatis)
            'rujukan' => $rujukan,
            'diagnosis_masuk' => $rujukan ? $diagnosis : null,
            'status_alergi' => $rujukan ? $alergi : null,
        ];

        $belumAdaHasil = $interpretasi === '' && empty($scan);
        $hariIni = $waktu->isToday();
        $sudahSelesai = ($r->status_periksa ?? 'periksa') === 'selesai';

        if ($belumAdaHasil && $hariIni && !$sudahSelesai) {
            $baris['menunggu'] = true;
            return $baris;
        }

        $waktuMinta = !empty($data->waktu_permintaan) ? Carbon::parse($data->waktu_permintaan) : $waktu;

        $baris['hasil'] = [
            'nomor_permintaan' => $nomor,
            'tanggal' => $waktuMinta->toDateString(),
            'jam' => $waktuMinta->format('H:i'),
            'dokter_pengirim' => $dokterPengirim,
            'prioritas' => $data->prioritas ?? null,
            'diagnosis_masuk' => $diagnosis,
            'status_alergi' => $alergi,
            'ceklist' => $ceklist,
            'jenis' => $jenis,
            'scan' => $scan,
            'interpretasi' => $interpretasi,
        ];

        return $baris;
    }

    /**
     * Riwayat alergi (teks bebas dari asesmen) => 'Ya' / 'Tidak'.
     * Kosong => null (tidak diasumsikan; petugas memilih sendiri).
     */
    private function statusAlergiDariTeks($teks): ?string
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return null;
        }

        return preg_match('/^(tidak|tdk|tanpa|nihil|none|-)/i', $teks) ? 'Tidak' : 'Ya';
    }

    private function pecah($teks): array
    {
        return collect(explode(',', (string) $teks))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Simpan form radiologi (permintaan + hasil) ke database.
     *
     * - Baris di tabel `radiologi` sudah dibuat saat rujukan; di sini baris itu DIISI
     *   (atau dibuat bila pasien datang mandiri).
     * - Semua file scan disimpan di `radiologi_scan`; file pertama juga di
     *   `radiologi.file_scan` agar tab Radiologi di Poli tetap bisa menampilkannya.
     * - Status kunjungan radiologi menjadi 'selesai'.
     * - Respons membawa `baris` terbaru, sehingga halaman langsung menampilkan Hasil.
     *
     * Bila gagal, penyebab asli selalu dicatat di storage/logs/laravel.log.
     * Saat APP_DEBUG=true, pesan penyebab juga ditampilkan di layar supaya mudah dilacak.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_pendaftaran'   => ['nullable', 'integer', 'exists:pendaftaran,id_pendaftaran'],
            'no_rm'            => ['required', 'string', 'max:50'],
            'ceklist'          => ['required', 'array', 'min:1'],
            'ceklist.*'        => ['string', 'max:100'],
            'jenis'            => ['required', 'array', 'min:1'],
            'jenis.*'          => ['string', 'max:100'],
            'nomor_permintaan' => ['required', 'string', 'max:50'],
            'tanggal'          => ['required', 'date'],
            'jam'              => ['required', 'date_format:H:i'],
            'dokter_pengirim'  => ['required', 'string', 'max:100'],
            'diagnosis_masuk'  => ['required', 'string', 'max:255'],
            'prioritas'        => ['required', 'in:Cito,Non-Cito'],
            'status_alergi'    => ['required', 'in:Ya,Tidak'],
            'interpretasi'     => ['required', 'string', 'max:5000'],
            'scan'             => ['required', 'array', 'min:1', 'max:20'],
            'scan.*'           => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'], // 10 MB
            'nama'             => ['nullable', 'array'],
            'nama.*'           => ['nullable', 'string', 'max:150'],
        ]);

        $poliRadiologi = Poli::where('slug', 'radiologi')->firstOrFail();

        // Bila halaman tidak mengirim id kunjungan, pakai kunjungan radiologi pasien ini
        // yang HARI INI dan belum selesai (pasien mandiri maupun rujukan).
        $idPendaftaran = $data['id_pendaftaran'] ?? null;

        if (!$idPendaftaran) {
            $idPendaftaran = Pendaftaran::where('no_rm', $data['no_rm'])
                ->where('id_poli', $poliRadiologi->id_poli)
                ->whereDate('tgl_registrasi', today())
                ->where(function ($q) {
                    $q->whereNull('status_periksa')->orWhere('status_periksa', '!=', 'selesai');
                })
                ->orderByDesc('id_pendaftaran')
                ->value('id_pendaftaran');
        }

        $pendaftaran = $idPendaftaran
            ? Pendaftaran::where('id_pendaftaran', $idPendaftaran)
                ->where('no_rm', $data['no_rm'])
                ->where('id_poli', $poliRadiologi->id_poli)
                ->first()
            : null;

        if (!$pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Kunjungan radiologi tidak sesuai dengan pasien.',
            ], 422);
        }

        $ada = DB::table('radiologi')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->orderByDesc('id_radiologi')
            ->first();

        $sudahAdaHasil = $ada && (
            trim((string) $ada->hasil_pemeriksaan) !== ''
            || !empty($ada->file_scan)
            || DB::table('radiologi_scan')->where('id_radiologi', $ada->id_radiologi)->exists()
        );

        if ($sudahAdaHasil) {
            return response()->json([
                'success' => false,
                'message' => 'Hasil radiologi untuk kunjungan ini sudah tersimpan.',
            ], 422);
        }

        // Ceklist "Lainnya: xxx" disimpan sebagai "xxx", sama seperti format rujukan dari poli.
        $ceklist = collect($data['ceklist'])
            ->map(fn ($v) => trim(preg_replace('/^Lainnya:\s*/i', '', $v)))
            ->filter()
            ->values()
            ->all();

        $files = array_values($request->file('scan', []));

        // ---------- 1. Simpan ke database ----------
        try {
            DB::transaction(function () use ($data, $ceklist, $files, $pendaftaran, $ada) {
                $nilai = [
                    'jenis_periksa'     => Str::limit(implode(', ', $ceklist), 255, ''),
                    'jenis_pemeriksaan' => Str::limit(implode(', ', $data['jenis']), 255, ''),
                    'file_scan'         => file_get_contents($files[0]->getRealPath()),
                    'hasil_pemeriksaan' => $data['interpretasi'],
                    'nomor_permintaan'  => $data['nomor_permintaan'],
                    'waktu_permintaan'  => $data['tanggal'] . ' ' . $data['jam'] . ':00',
                    'dokter_pengirim'   => $data['dokter_pengirim'],
                    'prioritas'         => $data['prioritas'],
                    'diagnosis_masuk'   => $data['diagnosis_masuk'],
                    'status_alergi'     => $data['status_alergi'],
                ];

                if ($ada) {
                    DB::table('radiologi')->where('id_radiologi', $ada->id_radiologi)->update($nilai);
                    $idRadiologi = $ada->id_radiologi;
                    DB::table('radiologi_scan')->where('id_radiologi', $idRadiologi)->delete();
                } else {
                    // Pasien datang mandiri (tanpa rujukan): baris dibuat di sini.
                    $idRadiologi = DB::table('radiologi')->insertGetId(
                        ['id_pendaftaran' => $pendaftaran->id_pendaftaran] + $nilai
                    );
                }

                foreach ($files as $i => $file) {
                    DB::table('radiologi_scan')->insert([
                        'id_radiologi' => $idRadiologi,
                        'nama'         => $data['nama'][$i] ?? $file->getClientOriginalName(),
                        'mime'         => $file->getMimeType() ?: 'application/octet-stream',
                        'file'         => file_get_contents($file->getRealPath()),
                    ]);
                }

                $pendaftaran->status_periksa = 'selesai';
                $pendaftaran->save();
            });
        } catch (\Throwable $e) {
            // Penyebab asli tercatat di storage/logs/laravel.log
            report($e);

            $pesan = 'Hasil radiologi gagal disimpan. Periksa storage/logs/laravel.log.';

            if (config('app.debug')) {
                $pesan = 'Gagal menyimpan: ' . Str::limit($e->getMessage(), 300);
            }

            return response()->json([
                'success' => false,
                'message' => $pesan,
            ], 500);
        }

        // ---------- 2. Data sudah tersimpan; langkah di bawah tidak boleh membuat "gagal" ----------
        try {
            Audit::catat('Menyimpan hasil radiologi', 'Radiologi', $pendaftaran->no_rm);
        } catch (\Throwable $e) {
            report($e);
        }

        $baris = null;
        try {
            $baris = $this->barisRiwayat($pendaftaran->fresh(), $poliRadiologi);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Hasil radiologi berhasil disimpan.',
            'baris'   => $baris,
        ]);
    }

    /**
     * Menampilkan satu file scan (gambar / PDF) dari database.
     */
    public function scan($id)
    {
        $baris = DB::table('radiologi_scan')->where('id_scan', $id)->first();
        abort_if(!$baris, 404);

        $nama = Str::ascii($baris->nama) ?: 'scan';

        return response($baris->file, 200, [
            'Content-Type'        => $baris->mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($nama) . '"',
            'Cache-Control'       => 'private, max-age=3600',
        ]);
    }
}