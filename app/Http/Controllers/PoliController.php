<?php

namespace App\Http\Controllers;

use App\Helpers\Audit;
use App\Helpers\Mask;
use App\Models\Poli;
use App\Models\Pasien;
use App\Models\Pendaftaran;
use App\Models\Ttv;
use App\Models\Assesmen;
use App\Models\InformedConsent;
use App\Models\KajianAwal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PoliController extends Controller
{
    private function formatJenisKelamin($kode)
    {
        $petaJenisKelamin = [
            0 => 'Tidak diketahui',
            1 => 'Laki-laki',
            2 => 'Perempuan',
            3 => 'Tidak dapat ditentukan',
            4 => 'Tidak dikonfirmasi',
        ];

        if ($kode === null || $kode === '') {
            return '-';
        }

        if (!is_numeric($kode)) {
            return $kode;
        }

        return $petaJenisKelamin[(int) $kode] ?? '-';
    }

    /**
     * Membaca periode (dari, sampai) dan keyword dari request.
     *
     * - Bawaan: hari ini.
     * - Bila hanya "dari" diisi, "sampai" ikut sama (satu hari).
     * - Bila terbalik, otomatis ditukar.
     * - Tanggal tidak valid dianggap kosong (jatuh ke hari ini).
     *
     * Mengembalikan [awal rentang (00:00:00), akhir rentang (23:59:59), keyword].
     */
    private function ambilPeriode(Request $request): array
    {
        $baca = function ($nilai) {
            if (!$nilai) {
                return null;
            }

            try {
                return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
            } catch (\Throwable $e) {
                return null;
            }
        };

        $dari = $baca($request->input('dari')) ?? today();
        $sampai = $baca($request->input('sampai')) ?? $dari->copy();

        if ($sampai->lt($dari)) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $keyword = trim((string) $request->input('keyword', ''));

        return [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay(), $keyword];
    }

    /**
     * Satu baris per pasien PER HARI KUNJUNGAN.
     * Status memakai status asli kunjungan.
     */
    private function satuBarisPerPasien($pendaftaran)
    {
        return $pendaftaran
            ->filter(function ($item) {
                return $item->pasien !== null;
            })
            ->groupBy(function ($item) {
                return $item->no_rm . '|' . Carbon::parse($item->tgl_registrasi)->toDateString();
            })
            ->map(function ($kunjungan) {
                $urut = $kunjungan->sortBy([
                    ['tgl_registrasi', 'desc'],
                    ['id_pendaftaran', 'desc'],
                ]);

                $terbaru = $urut->first();

                // Ada kunjungan di hari itu yang belum selesai diperiksa?
                $menunggu = $urut->first(function ($k) {
                    return ($k->status_periksa ?? 'periksa') !== 'selesai';
                });

                $dipakai = clone ($menunggu ?? $terbaru);

                $dipakai->setAttribute(
                    'status_periksa',
                    $menunggu ? 'periksa' : 'selesai'
                );

                return $dipakai;
            })
            ->sort(function ($a, $b) {
                // 1) yang belum selesai di atas
                $statusA = $a->status_periksa === 'selesai' ? 1 : 0;
                $statusB = $b->status_periksa === 'selesai' ? 1 : 0;

                if ($statusA !== $statusB) {
                    return $statusA <=> $statusB;
                }

                // 2) tanggal terbaru di atas (untuk periode lebih dari satu hari)
                $tglA = Carbon::parse($a->tgl_registrasi)->toDateString();
                $tglB = Carbon::parse($b->tgl_registrasi)->toDateString();

                if ($tglA !== $tglB) {
                    return $tglB <=> $tglA;
                }

                // 3) dalam hari yang sama: urutan antrean (yang datang lebih dulu di atas)
                $waktuA = Carbon::parse($a->tgl_registrasi)->timestamp;
                $waktuB = Carbon::parse($b->tgl_registrasi)->timestamp;

                if ($waktuA !== $waktuB) {
                    return $waktuA <=> $waktuB;
                }

                return $a->id_pendaftaran <=> $b->id_pendaftaran;
            })
            ->values();
    }

    // Halaman /poli diarahkan ke poli milik dokter yang login,
    // role lain diarahkan ke Poli Syaraf
    public function index()
    {
        $rute = [
            'saraf'   => 'poli.syaraf',
            'obgyn'   => 'poli.obgyn',
            'jantung' => 'poli.jantung',
            'jiwa'    => 'poli.jiwa',
        ];

        $idPoli = auth()->user()->id_poli;

        $slug = $idPoli
            ? DB::table('poli')->where('id_poli', $idPoli)->value('slug')
            : null;

        return redirect()->route($rute[$slug] ?? 'poli.syaraf');
    }

    public function saraf(Request $request)
    {
        $poli = Poli::where('slug', 'saraf')->firstOrFail();

        // Daftar pasien mengikuti periode (dari - sampai) yang dipilih.
        // Bawaan tetap hari ini.
        [$dari, $sampai, $keyword] = $this->ambilPeriode($request);

        $query = Pendaftaran::with(['pasien', 'poli'])
            ->where('id_poli', $poli->id_poli)
            ->whereBetween('tgl_registrasi', [$dari, $sampai]);

        if ($keyword !== '') {
            $query->whereHas('pasien', function ($q) use ($keyword) {
                $q->where('nama_pasien', 'like', "%{$keyword}%")
                    ->orWhere('nik', 'like', "%{$keyword}%")
                    ->orWhere('no_rm', 'like', "%{$keyword}%");
            });
        }

        $pendaftaran = $query
            ->orderBy('tgl_registrasi', 'asc')
            ->orderBy('id_pendaftaran', 'asc')
            ->get();

        $pasien = $this->satuBarisPerPasien($pendaftaran)
            ->map(function ($item) {
                $p = $item->pasien;

                // Periksa apakah diagnosis atau tindakan ICD sudah tersimpan
                $assesmen = Assesmen::where(
                    'id_pendaftaran',
                    $item->id_pendaftaran
                )->first();

                $sudahKoding = false;

                if ($assesmen) {
                    $adaDiagnosis = DB::table('detail_diagnosis')
                        ->where('id_assesmen', $assesmen->id_assesmen)
                        ->exists();

                    $adaTindakan = DB::table('detail_tindakan')
                        ->where('id_assesmen', $assesmen->id_assesmen)
                        ->exists();

                    $sudahKoding = $adaDiagnosis || $adaTindakan;
                }

                $petaAgama = [
                    1 => 'Islam',
                    2 => 'Kristen',
                    3 => 'Katolik',
                    4 => 'Hindu',
                    5 => 'Buddha',
                    6 => 'Konghucu',
                ];

                $petaPendidikan = [
                    0 => 'Tidak diketahui',
                    1 => 'Tidak sekolah',
                    2 => 'SD',
                    3 => 'SMP',
                    4 => 'SMA',
                    5 => 'D1/D2',
                    6 => 'D3',
                    7 => 'S1',
                    8 => 'S2/S3',
                ];

                $petaPekerjaan = [
                    0 => 'Tidak diketahui',
                    1 => 'Tidak bekerja',
                    2 => 'PNS',
                    3 => 'TNI/Polri',
                    4 => 'Swasta',
                    5 => 'Lainnya',
                ];

                return (object) [
                    'id_pendaftaran' => $item->id_pendaftaran,
                    'tgl_registrasi' => $item->tgl_registrasi,
                    'no_rm' => $p->no_rm,
                    'nama_pasien' => $p->nama_pasien,
                    // NIK disamarkan di daftar Poli (4 digit awal saja)
                    'nik' => Mask::nik($p->nik),
                    'tgl_lahir' => $p->tgl_lahir,
                    'tempat_lahir' => $p->tempat_lahir,
                    'jenis_kelamin' => $this->formatJenisKelamin($p->jenis_kelamin),
                    'alamat' => $p->alamat,
                    'no_hp' => $p->no_hp,
                    'suku' => $p->suku,
                    'bangsa' => $p->bangsa,
                    'bahasa' => $p->bahasa,
                    'umur' => $p->tgl_lahir ? Carbon::parse($p->tgl_lahir)->age . ' Tahun' : '-',
                    'kelurahan' => $p->kelurahan,
                    'agama' => $petaAgama[(int) $p->agama] ?? '-',
                    'kecamatan' => $p->kecamatan,
                    'pendidikan' => $petaPendidikan[(int) $p->pendidikan] ?? '-',
                    'kabupaten' => $p->kabupaten,
                    'pekerjaan' => $petaPekerjaan[(int) $p->pekerjaan] ?? '-',
                    'provinsi' => $p->provinsi,
                    'kode_pos' => $p->kode_pos,
                    'pembayaran' => $item->jenis_pembayaran,
                    'poli' => $item->poli->nama_poli ?? 'Poli Saraf',
                    'dokter' => $item->dpjp ?? '',
                    'pj_nama' => $p->pj_nama,
                    'pj_hubungan' => $p->pj_hubungan,
                    'pj_jenis_kelamin' => $this->formatJenisKelamin($p->pj_jenis_kelamin),
                    'pj_no_hp' => $p->pj_no_hp,

                    // Status koding ICD
                    'status_koding' => $sudahKoding,

                    // Status penyelesaian SOAP
                    'status_periksa' => $item->status_periksa,
                ];
            })
            ->values();

        return view('poli.syaraf', compact('poli', 'pasien'));
    }

    public function riwayatSaraf($no_rm)
    {
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        // Semua kunjungan pasien, termasuk rujukan ke Radiologi / poli lain
        $riwayat = Pendaftaran::with('poli')
            ->where('no_rm', $no_rm)
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->get();

        // Hasil radiologi ikut dilampirkan supaya baris Radiologi bisa diklik
        $riwayat = $this->lampirkanHasilRadiologi($riwayat);

        $jenisKelamin = $this->formatJenisKelamin($pasien->jenis_kelamin);
        $pasien->jenis_kelamin = $jenisKelamin;

        return view('poli.syaraf-riwayat', [
            'pasien' => $pasien,
            'riwayat' => $riwayat,
            'jenisKelamin' => $jenisKelamin,
        ]);
    }

    public function kunjunganSaraf($no_rm)
    {
        $poli = Poli::where('slug', 'saraf')->firstOrFail();

        $pendaftaran = Pendaftaran::where('no_rm', $no_rm)
            ->where('id_poli', $poli->id_poli)
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->firstOrFail();

        return $this->tampilkanKunjunganSaraf($pendaftaran);
    }

    public function kunjunganSarafDetail($no_rm, $id_pendaftaran)
    {
        $poli = Poli::where('slug', 'saraf')->firstOrFail();

        $pendaftaran = Pendaftaran::where('id_pendaftaran', $id_pendaftaran)
            ->where('no_rm', $no_rm)
            ->where('id_poli', $poli->id_poli)
            ->firstOrFail();

        return $this->tampilkanKunjunganSaraf($pendaftaran);
    }

    private function tampilkanKunjunganSaraf(Pendaftaran $pendaftaran)
    {
        $pasien = Pasien::where('no_rm', $pendaftaran->no_rm)->firstOrFail();
        $ttv = Ttv::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $assesmen = Assesmen::where('id_pendaftaran', $pendaftaran->id_pendaftaran)->first();
        $generalConsent = DB::table('general_consent')
            ->where('id_pendaftaran', $pendaftaran->id_pendaftaran)
            ->first();
        $generalConsent = $this->siapkanGeneralConsentUntukTampilan($generalConsent);

        $diagnosisTersimpan = [];
        $tindakanTersimpan = [];

        if ($assesmen) {
            $diagnosisTersimpan = DB::table('detail_diagnosis')
                ->join('kode_diagnosis', 'detail_diagnosis.id_kode10', '=', 'kode_diagnosis.id_icd10')
                ->where('detail_diagnosis.id_assesmen', $assesmen->id_assesmen)
                ->select([
                    'kode_diagnosis.id_icd10 as id',
                    'kode_diagnosis.icd_10 as kode',
                    'kode_diagnosis.diagnosa as nama',
                ])
                ->get()
                ->map(fn ($item) => ['id' => $item->id, 'kode' => $item->kode, 'nama' => $item->nama])
                ->values()
                ->all();

            $tindakanTersimpan = DB::table('detail_tindakan')
                ->join('kode_tindakan', 'detail_tindakan.id_kode9', '=', 'kode_tindakan.id_icd9')
                ->where('detail_tindakan.id_assesmen', $assesmen->id_assesmen)
                ->select([
                    'kode_tindakan.id_icd9 as id',
                    'kode_tindakan.icd_9 as kode',
                    'kode_tindakan.tindakan as nama',
                ])
                ->get()
                ->map(fn ($item) => ['id' => $item->id, 'kode' => $item->kode, 'nama' => $item->nama])
                ->values()
                ->all();
        }

        $jenisKelamin = $this->formatJenisKelamin($pasien->jenis_kelamin);
        $pjJenisKelamin = $this->formatJenisKelamin($pasien->pj_jenis_kelamin);
        $umur = $pasien->tgl_lahir ? Carbon::parse($pasien->tgl_lahir)->age . ' Tahun' : '-';

        $pasien->umur = $umur;
        $pasien->jenis_kelamin = $jenisKelamin;
        $pasien->pj_jenis_kelamin = $pjJenisKelamin;

        return view('poli.syaraf-kunjungan-baru', [
            'no_rm' => $pasien->no_rm,
            'pasien' => $pasien,
            'semuaPasien' => collect([$pasien]),
            'pendaftaran' => $pendaftaran,
            'id_pendaftaran' => $pendaftaran->id_pendaftaran,
            'ttv' => $ttv,
            'assesmen' => $assesmen,
            'diagnosisTersimpan' => $diagnosisTersimpan,
            'tindakanTersimpan' => $tindakanTersimpan,
            'generalConsent' => $generalConsent,
            // Kajian Awal (GCS, Kesadaran, Rehabilitasi, Keluhan Utama)
            'kajianAwal' => KajianAwal::where('kunjungan_id', $pendaftaran->id_pendaftaran)->first(),
            // Hasil radiologi dari rujukan poli ini (tab Radiologi)
            'radiologi' => $this->radiologiKunjungan($pendaftaran),
            'jenisKelamin' => $jenisKelamin,
            'pjJenisKelamin' => $pjJenisKelamin,
        ]);
    }

    public function obgyn(Request $request)
    {
        $poli = Poli::where('slug', 'obgyn')->firstOrFail();

        // Daftar pasien mengikuti periode (dari - sampai) yang dipilih.
        // Bawaan tetap hari ini.
        [$dari, $sampai, $keyword] = $this->ambilPeriode($request);

        $query = Pendaftaran::with(['pasien', 'poli'])
            ->where('id_poli', $poli->id_poli)
            ->whereBetween('tgl_registrasi', [$dari, $sampai]);

        if ($keyword !== '') {
            $query->whereHas('pasien', function ($q) use ($keyword) {
                $q->where('nama_pasien', 'like', "%{$keyword}%")
                    ->orWhere('nik', 'like', "%{$keyword}%")
                    ->orWhere('no_rm', 'like', "%{$keyword}%");
            });
        }

        $pendaftaran = $query
            ->orderBy('tgl_registrasi', 'asc')
            ->orderBy('id_pendaftaran', 'asc')
            ->get();

        $pasien = $this->satuBarisPerPasien($pendaftaran)
            ->map(function ($item) {
                $data = clone $item->pasien;
                $data->id_pendaftaran = $item->id_pendaftaran;
                $data->tgl_registrasi = $item->tgl_registrasi;
                $data->pembayaran = $item->jenis_pembayaran;
                $data->jenis_pembayaran = $item->jenis_pembayaran;
                $data->poli = $item->poli->nama_poli ?? '-';
                $data->dokter = $item->dpjp ?? '-';
                $data->status_periksa = $item->status_periksa;
                $data->jenis_kelamin_label = $this->formatJenisKelamin($data->jenis_kelamin);
                $data->umur = $data->tgl_lahir ? Carbon::parse($data->tgl_lahir)->age . ' tahun' : '-';

                // NIK disamarkan di daftar Poli (4 digit awal saja).
                // Hanya untuk tampilan: objek ini tidak pernah disimpan ke database.
                $data->nik = Mask::nik($data->nik);

                return $data;
            })
            ->values();

        return view('poli.obgyn', compact('poli', 'pasien'));
    }

    public function riwayatObgyn($no_rm)
    {
        $poli = Poli::where('slug', 'obgyn')->firstOrFail();
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        $riwayat = Pendaftaran::with('poli')
            ->where('no_rm', $no_rm)
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->get();

        // Hasil radiologi ikut dilampirkan supaya baris Radiologi bisa diklik
        $riwayat = $this->lampirkanHasilRadiologi($riwayat);

        $jenisKelamin = $this->formatJenisKelamin($pasien->jenis_kelamin);
        $umur = $pasien->tgl_lahir ? Carbon::parse($pasien->tgl_lahir)->age . ' tahun' : '-';

        return view('poli.obgyn-riwayat', compact('poli', 'pasien', 'riwayat', 'no_rm', 'jenisKelamin', 'umur'));
    }

    public function kunjunganObgyn($no_rm, $id_pendaftaran = null)
    {
        $poli = Poli::where('slug', 'obgyn')->firstOrFail();
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        $query = Pendaftaran::where('no_rm', $no_rm)->where('id_poli', $poli->id_poli);

        if ($id_pendaftaran !== null) {
            $query->where('id_pendaftaran', $id_pendaftaran);
        }

        $pendaftaran = $query->orderByDesc('id_pendaftaran')->firstOrFail();
        $id_pendaftaran = $pendaftaran->id_pendaftaran;

        $ttv = Ttv::where('id_pendaftaran', $id_pendaftaran)->first();
        $assesmen = Assesmen::where('id_pendaftaran', $id_pendaftaran)->first();

        $diagnosisTersimpan = collect();
        $tindakanTersimpan = collect();

        if ($assesmen) {
            $diagnosisTersimpan = DB::table('detail_diagnosis')
                ->join('kode_diagnosis', 'detail_diagnosis.id_kode10', '=', 'kode_diagnosis.id_icd10')
                ->where('detail_diagnosis.id_assesmen', $assesmen->id_assesmen)
                ->select('detail_diagnosis.*', 'kode_diagnosis.icd_10 as kode', 'kode_diagnosis.diagnosa as nama')
                ->get();

            $tindakanTersimpan = DB::table('detail_tindakan')
                ->join('kode_tindakan', 'detail_tindakan.id_kode9', '=', 'kode_tindakan.id_icd9')
                ->where('detail_tindakan.id_assesmen', $assesmen->id_assesmen)
                ->select('detail_tindakan.*', 'kode_tindakan.icd_9 as kode', 'kode_tindakan.tindakan as nama')
                ->get();
        }

        $semuaPasienObgyn = Pasien::whereIn(
            'no_rm',
            Pendaftaran::where('id_poli', $poli->id_poli)->select('no_rm')->distinct()
        )->get();

        // Hasil radiologi dari rujukan poli ini (tab Radiologi)
        $radiologi = $this->radiologiKunjungan($pendaftaran);
        $informedConsent = InformedConsent::where('id_kunjungan', $id_pendaftaran)->first();
        $bolehInformed = $tindakanTersimpan->contains(fn ($t) => str_starts_with($t->kode, '69.7'));

        // General Consent kunjungan ini (null bila belum diisi).
        // Dipakai untuk membuka kunci tab Resume Medis.
        $generalConsent = DB::table('general_consent')
            ->where('id_pendaftaran', $id_pendaftaran)
            ->first();
        $generalConsent = $this->siapkanGeneralConsentUntukTampilan($generalConsent);

        return view('poli.obgyn-kunjungan-baru', compact(
            'poli', 'pasien', 'pendaftaran', 'no_rm', 'id_pendaftaran',
            'ttv', 'assesmen', 'diagnosisTersimpan', 'tindakanTersimpan',
            'semuaPasienObgyn', 'radiologi', 'informedConsent', 'bolehInformed',
            'generalConsent'
        ));
    }

    // =====================================================================
    // POLI JANTUNG & POLI JIWA  (DATABASE, sama seperti Poli Obgyn / Saraf)
    // =====================================================================

    /**
     * Daftar pasien per poli dari database, mengikuti periode (dari - sampai)
     * dan keyword. Bawaan: hari ini.
     */
    private function daftarPasienPoli(Request $request, string $slug, string $view, string $namaDefault)
    {
        $poli = Poli::where('slug', $slug)->firstOrFail();

        [$dari, $sampai, $keyword] = $this->ambilPeriode($request);

        $query = Pendaftaran::with(['pasien', 'poli'])
            ->where('id_poli', $poli->id_poli)
            ->whereBetween('tgl_registrasi', [$dari, $sampai]);

        if ($keyword !== '') {
            $query->whereHas('pasien', function ($q) use ($keyword) {
                $q->where('nama_pasien', 'like', "%{$keyword}%")
                    ->orWhere('nik', 'like', "%{$keyword}%")
                    ->orWhere('no_rm', 'like', "%{$keyword}%");
            });
        }

        $pendaftaran = $query
            ->orderBy('tgl_registrasi', 'asc')
            ->orderBy('id_pendaftaran', 'asc')
            ->get();

        $petaAgama = [
            1 => 'Islam', 2 => 'Kristen', 3 => 'Katolik',
            4 => 'Hindu', 5 => 'Buddha', 6 => 'Konghucu',
        ];

        $petaPendidikan = [
            0 => 'Tidak diketahui', 1 => 'Tidak sekolah', 2 => 'SD', 3 => 'SMP',
            4 => 'SMA', 5 => 'D1/D2', 6 => 'D3', 7 => 'S1', 8 => 'S2/S3',
        ];

        $petaPekerjaan = [
            0 => 'Tidak diketahui', 1 => 'Tidak bekerja', 2 => 'PNS',
            3 => 'TNI/Polri', 4 => 'Swasta', 5 => 'Lainnya',
        ];

        $pasien = $this->satuBarisPerPasien($pendaftaran)
            ->map(function ($item) use ($petaAgama, $petaPendidikan, $petaPekerjaan, $namaDefault) {
                $p = $item->pasien;

                // Status koding: ada diagnosis / tindakan ICD yang tersimpan?
                $sudahKoding = false;
                $assesmen = Assesmen::where('id_pendaftaran', $item->id_pendaftaran)->first();

                if ($assesmen) {
                    $sudahKoding =
                        DB::table('detail_diagnosis')->where('id_assesmen', $assesmen->id_assesmen)->exists()
                        || DB::table('detail_tindakan')->where('id_assesmen', $assesmen->id_assesmen)->exists();
                }

                return (object) [
                    'id_pendaftaran' => $item->id_pendaftaran,
                    'tgl_registrasi' => $item->tgl_registrasi,
                    'no_rm' => $p->no_rm,
                    'nama_pasien' => $p->nama_pasien,
                    // NIK disamarkan di daftar Poli (hanya tampilan)
                    'nik' => Mask::nik($p->nik),
                    'tgl_lahir' => $p->tgl_lahir,
                    'tempat_lahir' => $p->tempat_lahir,
                    'jenis_kelamin' => $this->formatJenisKelamin($p->jenis_kelamin),
                    'alamat' => $p->alamat,
                    'no_hp' => $p->no_hp,
                    'suku' => $p->suku,
                    'bangsa' => $p->bangsa,
                    'bahasa' => $p->bahasa,
                    'umur' => $p->tgl_lahir ? Carbon::parse($p->tgl_lahir)->age . ' Tahun' : '-',
                    'kelurahan' => $p->kelurahan,
                    'agama' => $petaAgama[(int) $p->agama] ?? '-',
                    'kecamatan' => $p->kecamatan,
                    'pendidikan' => $petaPendidikan[(int) $p->pendidikan] ?? '-',
                    'kabupaten' => $p->kabupaten,
                    'pekerjaan' => $petaPekerjaan[(int) $p->pekerjaan] ?? '-',
                    'provinsi' => $p->provinsi,
                    'kode_pos' => $p->kode_pos,
                    'pembayaran' => $item->jenis_pembayaran,
                    'poli' => $item->poli->nama_poli ?? $namaDefault,
                    'dokter' => $item->dpjp ?? '',
                    'pj_nama' => $p->pj_nama,
                    'pj_hubungan' => $p->pj_hubungan,
                    'pj_jenis_kelamin' => $this->formatJenisKelamin($p->pj_jenis_kelamin),
                    'pj_no_hp' => $p->pj_no_hp,
                    'status_koding' => $sudahKoding,
                    'status_periksa' => $item->status_periksa,
                ];
            })
            ->values();

        return view($view, compact('poli', 'pasien'));
    }

    /**
     * Riwayat kunjungan satu pasien (klik baris di daftar pasien).
     * Variabel sama seperti riwayatObgyn().
     */
    private function riwayatPoli(string $slug, string $view, $no_rm)
    {
        $poli = Poli::where('slug', $slug)->firstOrFail();
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        $riwayat = Pendaftaran::with('poli')
            ->where('no_rm', $no_rm)
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->get();

        // Hasil radiologi ikut dilampirkan supaya baris Radiologi bisa diklik
        $riwayat = $this->lampirkanHasilRadiologi($riwayat);

        $jenisKelamin = $this->formatJenisKelamin($pasien->jenis_kelamin);
        $umur = $pasien->tgl_lahir ? Carbon::parse($pasien->tgl_lahir)->age . ' tahun' : '-';

        return view($view, compact('poli', 'pasien', 'riwayat', 'no_rm', 'jenisKelamin', 'umur'));
    }

    /**
     * Halaman kunjungan (assesmen) satu pasien dari database.
     * Variabel mengikuti Poli Saraf & Obgyn. Daftar ICD dikirim sebagai objek
     * yang bisa dibaca $d->kode maupun $d['kode'].
     */
    private function kunjunganPoli(string $slug, string $view, $no_rm, $id_pendaftaran = null)
    {
        $poli = Poli::where('slug', $slug)->firstOrFail();
        $pasien = Pasien::where('no_rm', $no_rm)->firstOrFail();

        $query = Pendaftaran::where('no_rm', $no_rm)->where('id_poli', $poli->id_poli);

        if ($id_pendaftaran !== null) {
            $query->where('id_pendaftaran', $id_pendaftaran);
        }

        $pendaftaran = $query
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->firstOrFail();

        $id_pendaftaran = $pendaftaran->id_pendaftaran;

        $ttv = Ttv::where('id_pendaftaran', $id_pendaftaran)->first();
        $assesmen = Assesmen::where('id_pendaftaran', $id_pendaftaran)->first();

        $diagnosisTersimpan = collect();
        $tindakanTersimpan = collect();

        if ($assesmen) {
            $diagnosisTersimpan = DB::table('detail_diagnosis')
                ->join('kode_diagnosis', 'detail_diagnosis.id_kode10', '=', 'kode_diagnosis.id_icd10')
                ->where('detail_diagnosis.id_assesmen', $assesmen->id_assesmen)
                ->select([
                    'kode_diagnosis.id_icd10 as id',
                    'kode_diagnosis.icd_10 as kode',
                    'kode_diagnosis.diagnosa as nama',
                ])
                ->get()
                ->map(fn ($d) => new \ArrayObject(
                    ['id' => $d->id, 'kode' => $d->kode, 'nama' => $d->nama],
                    \ArrayObject::ARRAY_AS_PROPS
                ))
                ->values();

            $tindakanTersimpan = DB::table('detail_tindakan')
                ->join('kode_tindakan', 'detail_tindakan.id_kode9', '=', 'kode_tindakan.id_icd9')
                ->where('detail_tindakan.id_assesmen', $assesmen->id_assesmen)
                ->select([
                    'kode_tindakan.id_icd9 as id',
                    'kode_tindakan.icd_9 as kode',
                    'kode_tindakan.tindakan as nama',
                ])
                ->get()
                ->map(fn ($d) => new \ArrayObject(
                    ['id' => $d->id, 'kode' => $d->kode, 'nama' => $d->nama],
                    \ArrayObject::ARRAY_AS_PROPS
                ))
                ->values();
        }

        $generalConsent = DB::table('general_consent')
            ->where('id_pendaftaran', $id_pendaftaran)
            ->first();
        $generalConsent = $this->siapkanGeneralConsentUntukTampilan($generalConsent);

        $jenisKelamin = $this->formatJenisKelamin($pasien->jenis_kelamin);
        $pjJenisKelamin = $this->formatJenisKelamin($pasien->pj_jenis_kelamin);
        $umur = $pasien->tgl_lahir ? Carbon::parse($pasien->tgl_lahir)->age . ' Tahun' : '-';

        // Hanya untuk tampilan (tidak disimpan ke database)
        $pasien->umur = $umur;
        $pasien->nama = $pasien->nama_pasien;
        $pasien->jenis_kelamin = $jenisKelamin;
        $pasien->pj_jenis_kelamin = $pjJenisKelamin;

        return view($view, [
            'poli' => $poli,
            'no_rm' => $pasien->no_rm,
            'pasien' => $pasien,
            'semuaPasien' => collect([$pasien]),
            'pendaftaran' => $pendaftaran,
            'id_pendaftaran' => $id_pendaftaran,
            'ttv' => $ttv,
            'assesmen' => $assesmen,
            'diagnosisTersimpan' => $diagnosisTersimpan,
            'tindakanTersimpan' => $tindakanTersimpan,
            'generalConsent' => $generalConsent,
            'radiologi' => $this->radiologiKunjungan($pendaftaran),
            'informedConsent' => null,
            'bolehInformed' => false,
            'jenisKelamin' => $jenisKelamin,
            'pjJenisKelamin' => $pjJenisKelamin,
            'umur' => $umur,
        ]);
    }

    /**
     * Mengubah satu baris tabel `radiologi` menjadi array yang dibaca
     * tab Radiologi (halaman kunjungan) DAN jendela hasil di halaman Riwayat.
     *
     * Format: ['pemeriksaan' => [...], 'lainnya' => '', 'file_scan' => data URL|null, 'hasil' => '']
     */
    private function formatHasilRadiologi($baris): ?array
    {
        if (!$baris) {
            return null;
        }

        $pilihan = ['Foto Thoraks', 'MRI', 'USG Abdomen', 'Rontgen', 'CT Scan'];
        $jenis = collect(explode(',', (string) $baris->jenis_periksa))
            ->map(fn ($v) => trim($v))
            ->filter();

        // File scan (blob) -> data URL supaya bisa ditampilkan / diunduh di halaman.
        // Berisi file scan PERTAMA; semua file scan ada di tabel radiologi_scan.
        $fileScan = null;
        if (!empty($baris->file_scan)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($baris->file_scan) ?: 'application/octet-stream';
            $fileScan = 'data:' . $mime . ';base64,' . base64_encode($baris->file_scan);
        }

        // Waktu hasil diubah oleh Radiologi (null bila belum pernah / sudah lewat masa notifikasi)
        $diubah = null;
        if (!empty($baris->diubah_pada)) {
            $waktu = Carbon::parse($baris->diubah_pada);
            if ($waktu->gte(now()->subDays(RadiologiController::NOTIF_HARI))) {
                $diubah = $waktu->format('d-m-Y H:i');
            }
        }

        return [
            'id_radiologi' => $baris->id_radiologi ?? null,
            'diubah' => $diubah,
            'pemeriksaan' => $jenis->filter(fn ($v) => in_array($v, $pilihan, true))->values()->all(),
            'lainnya' => $jenis->reject(fn ($v) => in_array($v, $pilihan, true))->implode(', '),
            'file_scan' => $fileScan,
            'hasil' => (string) ($baris->hasil_pemeriksaan ?? ''),
        ];
    }

    /**
     * Hasil radiologi untuk satu kunjungan poli (dari tabel `radiologi`).
     *
     * Dipakai tab Radiologi di keempat poli (Saraf, Obgyn, Jantung, Jiwa).
     *
     * Pencarian memakai id_pendaftaran_asal (kunjungan poli yang merujuk),
     * BUKAN id_pendaftaran (itu kunjungan baru di poli Radiologi).
     *
     * Bila satu kunjungan dirujuk ke Radiologi lebih dari sekali, baris yang
     * sudah ada hasilnya diutamakan; selebihnya yang terbaru.
     *
     * Pasien radiologi yang datang MANDIRI (id_pendaftaran_asal kosong)
     * tidak muncul di poli mana pun, hanya di menu Radiologi.
     */
    private function radiologiKunjungan(Pendaftaran $pendaftaran): ?array
    {
        $baris = DB::table('radiologi')
            ->where('id_pendaftaran_asal', $pendaftaran->id_pendaftaran)
            ->orderByRaw("CASE WHEN hasil_pemeriksaan IS NOT NULL AND hasil_pemeriksaan <> '' THEN 0 ELSE 1 END")
            ->orderByDesc('id_radiologi')
            ->first();

        return $this->formatHasilRadiologi($baris);
    }

    /**
     * Halaman Riwayat Kunjungan (Saraf, Obgyn, Jantung, Jiwa):
     * baris kunjungan RADIOLOGI diberi atribut `hasil_radiologi`
     * supaya hasilnya bisa dibuka lewat jendela di halaman riwayat itu sendiri
     * (tidak pindah ke halaman Radiologi, hak akses tetap aman).
     *
     * Kunjungan radiologi MANDIRI (tanpa id_pendaftaran_asal) tidak dilampiri hasil,
     * sama seperti aturan tab Radiologi.
     */
    private function lampirkanHasilRadiologi($riwayat)
    {
        $idPoliRadiologi = Poli::where('slug', 'radiologi')->value('id_poli');

        if (!$idPoliRadiologi) {
            return $riwayat;
        }

        foreach ($riwayat as $item) {
            if ((int) $item->id_poli !== (int) $idPoliRadiologi) {
                continue;
            }

            $baris = DB::table('radiologi')
                ->where('id_pendaftaran', $item->id_pendaftaran)
                ->whereNotNull('id_pendaftaran_asal')
                ->orderByDesc('id_radiologi')
                ->first();

            $item->setAttribute('hasil_radiologi', $this->formatHasilRadiologi($baris));
        }

        return $riwayat;
    }

    /**
     * Daftar pemeriksaan radiologi dari form rujukan (checklist + "Lainnya").
     * Dipakai rujukan dari keempat poli: Saraf, Obgyn, Jantung, Jiwa.
     */
    private function jenisRadiologiDariRequest(Request $request)
    {
        $request->validate([
            'pemeriksaan_radiologi' => 'nullable|array',
            'pemeriksaan_radiologi.*' => 'string|max:50',
            'radiologi_lainnya' => 'nullable|string|max:100',
        ]);

        $jenis = collect((array) $request->input('pemeriksaan_radiologi', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->values();

        $lainnya = trim((string) $request->input('radiologi_lainnya', ''));
        if ($lainnya !== '') {
            $jenis->push($lainnya);
        }

        return $jenis;
    }

    /**
     * Rujukan ke Radiologi: simpan permintaan pemeriksaan ke tabel radiologi.
     *
     * Dicatat otomatis dari poli perujuk (supaya Form Radiologi terisi sendiri):
     * kunjungan asal, nomor permintaan, waktu, dokter pengirim, diagnosis masuk.
     * Status alergi dibaca dari Riwayat alergi di asesmen poli perujuk (bila ada).
     *
     * file_scan & hasil_pemeriksaan diisi nanti oleh petugas di menu Radiologi.
     */
    private function simpanPermintaanRadiologi(
        Pendaftaran $pendaftaranRadiologi,
        $jenisRadiologi,
        Pendaftaran $pendaftaranAsal,
        Request $request
    ): void {
        $asesmenAsal = Assesmen::where('id_pendaftaran', $pendaftaranAsal->id_pendaftaran)->first();

        // Diagnosis: dari form rujukan; bila kosong, Dx utama; bila masih kosong, kode ICD-10
        $diagnosis = trim((string) $request->input('diagnosa', ''));
        if ($diagnosis === '') {
            $diagnosis = trim((string) ($asesmenAsal->dx_utama ?? ''));
        }
        if ($diagnosis === '' && $asesmenAsal) {
            $diagnosis = DB::table('detail_diagnosis')
                ->join('kode_diagnosis', 'detail_diagnosis.id_kode10', '=', 'kode_diagnosis.id_icd10')
                ->where('detail_diagnosis.id_assesmen', $asesmenAsal->id_assesmen)
                ->get(['kode_diagnosis.icd_10', 'kode_diagnosis.diagnosa'])
                ->map(fn ($d) => $d->icd_10 . ' - ' . $d->diagnosa)
                ->implode('; ');
        }

        // Dokter pengirim: DPJP kunjungan poli perujuk (bukan nama akun yang login)
        $dokter = trim((string) $pendaftaranAsal->dpjp);
        if ($dokter === '') {
            $dokter = (string) (Poli::where('id_poli', $pendaftaranAsal->id_poli)->value('nama_dokter') ?? '');
        }

        $idRadiologi = DB::table('radiologi')->insertGetId([
            'id_pendaftaran' => $pendaftaranRadiologi->id_pendaftaran,
            'id_pendaftaran_asal' => $pendaftaranAsal->id_pendaftaran,
            'jenis_periksa' => collect($jenisRadiologi)->implode(', '),
            'file_scan' => '',
            'hasil_pemeriksaan' => '',
            'waktu_permintaan' => now(),
            'dokter_pengirim' => mb_substr($dokter, 0, 100),
            'diagnosis_masuk' => $diagnosis !== '' ? mb_substr($diagnosis, 0, 255) : null,
            'status_alergi' => $this->statusAlergiDariTeks($asesmenAsal->riwayat_alergi ?? null),
        ], 'id_radiologi');

        DB::table('radiologi')
            ->where('id_radiologi', $idRadiologi)
            ->update([
                'nomor_permintaan' => 'RAD-' . now()->format('Ymd') . '-' . str_pad((string) $idRadiologi, 3, '0', STR_PAD_LEFT),
            ]);
    }

    /** Kunjungan poli asal: yang sedang dibuka (id_pendaftaran), bila tidak dikirim pakai yang terbaru. */
    private function kunjunganAsal(Request $request, string $noRm, $idPoli): Pendaftaran
    {
        $query = Pendaftaran::where('no_rm', $noRm)->where('id_poli', $idPoli);

        if ($request->filled('id_pendaftaran')) {
            $query->where('id_pendaftaran', (int) $request->input('id_pendaftaran'));
        }

        return $query->orderByDesc('id_pendaftaran')->firstOrFail();
    }

    /**
     * Alasan rujukan ditolak, atau null bila boleh.
     *
     * Radiologi: satu pasien boleh dirujuk dari beberapa poli di hari yang sama;
     * yang ditolak hanya rujukan ganda dari kunjungan yang sama selama hasilnya belum ada.
     */
    private function alasanTolakRujukan(Pendaftaran $asal, Poli $tujuan): ?string
    {
        if ($tujuan->slug === 'radiologi') {
            $menunggu = DB::table('radiologi')
                ->where('id_pendaftaran_asal', $asal->id_pendaftaran)
                ->where('hasil_pemeriksaan', '')
                ->exists();

            return $menunggu
                ? 'Pasien sudah dirujuk ke Radiologi dari kunjungan ini dan masih menunggu hasil.'
                : null;
        }

        $terdaftar = Pendaftaran::where('no_rm', $asal->no_rm)
            ->where('id_poli', $tujuan->id_poli)
            ->whereDate('tgl_registrasi', today())
            ->exists();

        return $terdaftar ? 'Pasien sudah terdaftar di poli tujuan hari ini.' : null;
    }

    /**
     * Riwayat alergi (teks bebas dari asesmen) => 'Ya' / 'Tidak'.
     * Kosong => null (tidak diasumsikan; petugas radiologi memilih sendiri).
     */
    private function statusAlergiDariTeks($teks): ?string
    {
        $teks = trim((string) $teks);

        if ($teks === '') {
            return null;
        }

        return preg_match('/^(tidak|tdk|tanpa|nihil|none|-)/i', $teks) ? 'Tidak' : 'Ya';
    }

    /** Menandai kunjungan poli ini selesai diperiksa (sama seperti Obgyn). */
    private function ubahStatusPeriksaPoli(Request $request, string $slug, string $namaPoli, $id)
    {
        $status = $request->input('status_periksa', 'selesai');

        if (!in_array($status, ['periksa', 'selesai'], true)) {
            return response()->json(['success' => false, 'message' => 'Status tidak valid.'], 422);
        }

        $poli = Poli::where('slug', $slug)->firstOrFail();
        $pendaftaran = Pendaftaran::where('id_pendaftaran', $id)
            ->where('id_poli', $poli->id_poli)
            ->firstOrFail();

        $statusLama = $pendaftaran->status_periksa ?? 'periksa';
        $pendaftaran->status_periksa = $status;
        $pendaftaran->save();

        Audit::catat(
            "Mengubah status pemeriksaan: '{$statusLama}' menjadi '{$status}'",
            $namaPoli,
            $pendaftaran->no_rm
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pemeriksaan berhasil diperbarui.',
            'status_periksa' => $pendaftaran->status_periksa,
        ]);
    }

    // ---------- Poli Jantung ----------

    public function jantung(Request $request)
    {
        return $this->daftarPasienPoli($request, 'jantung', 'poli.jantung', 'Poli Jantung');
    }

    public function riwayatJantung($no_rm)
    {
        return $this->riwayatPoli('jantung', 'poli.jantung-riwayat', $no_rm);
    }

    public function kunjunganJantung($no_rm, $id_pendaftaran = null)
    {
        return $this->kunjunganPoli('jantung', 'poli.jantung-kunjungan-baru', $no_rm, $id_pendaftaran);
    }

    public function updateStatusPeriksaJantung(Request $request, $id)
    {
        return $this->ubahStatusPeriksaPoli($request, 'jantung', 'Poli Jantung', $id);
    }

    // ---------- Poli Jiwa ----------

    public function jiwa(Request $request)
    {
        return $this->daftarPasienPoli($request, 'jiwa', 'poli.jiwa', 'Poli Jiwa');
    }

    public function riwayatJiwa($no_rm)
    {
        return $this->riwayatPoli('jiwa', 'poli.jiwa-riwayat', $no_rm);
    }

    public function kunjunganJiwa($no_rm, $id_pendaftaran = null)
    {
        return $this->kunjunganPoli('jiwa', 'poli.jiwa-kunjungan-baru', $no_rm, $id_pendaftaran);
    }

    public function updateStatusPeriksaJiwa(Request $request, $id)
    {
        return $this->ubahStatusPeriksaPoli($request, 'jiwa', 'Poli Jiwa', $id);
    }

    /**
     * Rujukan dari halaman kunjungan Jantung & Jiwa (database).
     * Poli asal diambil dari alamat: /poli/jantung/rujukan atau /poli/jiwa/rujukan.
     */
    public function kirimRujukanKunjungan(Request $request)
    {
        $slugAsal = $request->segment(2); // jantung | jiwa

        if (!in_array($slugAsal, ['jantung', 'jiwa'], true)) {
            return response()->json(['success' => false, 'message' => 'Poli asal tidak dikenal.'], 422);
        }

        $validated = $request->validate([
            'no_rm' => 'required|string|exists:pasien,no_rm',
            'tujuan' => 'required|string|in:saraf,obgyn,jantung,jiwa,radiologi',
        ]);

        $jenisRadiologi = $this->jenisRadiologiDariRequest($request);

        if ($validated['tujuan'] === 'radiologi' && $jenisRadiologi->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Centang minimal satu pemeriksaan radiologi.'], 422);
        }

        if ($validated['tujuan'] === $slugAsal) {
            return response()->json(['success' => false, 'message' => 'Poli tujuan tidak boleh sama dengan poli asal.'], 422);
        }

        $noRm = $validated['no_rm'];
        $poliAsal = Poli::where('slug', $slugAsal)->firstOrFail();
        $pendaftaranAsal = $this->kunjunganAsal($request, $noRm, $poliAsal->id_poli);
        $poliTujuan = Poli::where('slug', $validated['tujuan'])->firstOrFail();

        if ($alasanTolak = $this->alasanTolakRujukan($pendaftaranAsal, $poliTujuan)) {
            return response()->json(['success' => false, 'message' => $alasanTolak], 422);
        }

        DB::transaction(function () use ($pendaftaranAsal, $poliTujuan, $jenisRadiologi, $request) {
            $baru = Pendaftaran::create([
                'tgl_registrasi' => now(),
                'no_rm' => $pendaftaranAsal->no_rm,
                'id_poli' => $poliTujuan->id_poli,
                'dpjp' => $poliTujuan->nama_dokter ?? '',
                'jenis_pembayaran' => $pendaftaranAsal->jenis_pembayaran,
                'status_periksa' => 'periksa',
            ]);

            if ($poliTujuan->slug === 'radiologi') {
                $this->simpanPermintaanRadiologi($baru, $jenisRadiologi, $pendaftaranAsal, $request);
            }
        });

        Audit::catat(
            'Merujuk pasien dari ' . $poliAsal->nama_poli . ' ke ' . $poliTujuan->nama_poli,
            $poliAsal->nama_poli,
            $noRm
        );

        // Tetap di halaman poli asal (hak akses poli/radiologi berbeda)
        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil didaftarkan ke ' . $poliTujuan->nama_poli . '.',
            'redirect' => route('poli.' . $slugAsal),
        ]);
    }

    // =====================================================================

    public function updateStatusPeriksa(Request $request, $id)
    {
        $request->validate(['status_periksa' => 'required|in:periksa,selesai']);

        $poli = Poli::where('slug', 'saraf')->firstOrFail();
        $pendaftaran = Pendaftaran::where('id_pendaftaran', $id)->where('id_poli', $poli->id_poli)->firstOrFail();

        $statusLama = $pendaftaran->status_periksa ?? 'periksa';
        $pendaftaran->status_periksa = $request->status_periksa;
        $pendaftaran->save();

        Audit::catat(
            "Mengubah status pemeriksaan: '{$statusLama}' menjadi '{$pendaftaran->status_periksa}'",
            'Poli Syaraf',
            $pendaftaran->no_rm
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pemeriksaan berhasil diperbarui.',
            'status_periksa' => $pendaftaran->status_periksa,
        ]);
    }

    public function updateStatusPeriksaObgyn($id)
    {
        $poli = Poli::where('slug', 'obgyn')->firstOrFail();
        $pendaftaran = Pendaftaran::where('id_pendaftaran', $id)->where('id_poli', $poli->id_poli)->firstOrFail();

        $statusLama = $pendaftaran->status_periksa ?? 'periksa';
        $pendaftaran->status_periksa = 'selesai';
        $pendaftaran->save();

        Audit::catat(
            "Mengubah status pemeriksaan: '{$statusLama}' menjadi 'selesai'",
            'Poli Obgyn',
            $pendaftaran->no_rm
        );

        return response()->json([
            'success' => true,
            'message' => 'Status pemeriksaan berhasil diperbarui.',
            'status_periksa' => $pendaftaran->status_periksa,
        ]);
    }

    public function simpanInformedConsent(Request $request)
    {
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'no_rm' => 'required|string|exists:pasien,no_rm',
            'id_kunjungan' => 'required|integer|exists:pendaftaran,id_pendaftaran',
            'keputusan' => 'required|in:setuju,menolak',
            'checklist' => 'nullable|array',
            'checklist.*' => 'string',
            'isi_pertimbangan' => 'nullable|string',
            'isi_lain' => 'nullable|string',
            'nama_dokter' => 'required|string|max:100',
            'nama_penandatangan' => 'required|string|max:100',
            'nama_saksi' => 'nullable|string|max:100',
            'tanggal' => 'required|date',
            'pukul' => 'required|date_format:H:i',
            'ttd_dokter' => 'required|string',
            'ttd_pasien' => 'required|string',
            'ttd_saksi' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data Informed Consent belum lengkap atau tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        try {
            $poliObgyn = Poli::where('slug', 'obgyn')->first();
            if (!$poliObgyn) {
                return response()->json(['success' => false, 'message' => 'Data Poli Obgyn tidak ditemukan.'], 422);
            }

            $pendaftaran = Pendaftaran::where('id_pendaftaran', $data['id_kunjungan'])
                ->where('no_rm', $data['no_rm'])
                ->where('id_poli', $poliObgyn->id_poli)
                ->first();

            if (!$pendaftaran) {
                return response()->json(['success' => false, 'message' => 'Kunjungan tidak sesuai atau bukan Poli Obgyn.'], 422);
            }

            $isiBebas = [
                'pertimbangan' => $data['isi_pertimbangan'] ?? '',
                'lain' => $data['isi_lain'] ?? '',
            ];

            $informedConsent = InformedConsent::updateOrCreate(
                ['id_kunjungan' => $data['id_kunjungan']],
                [
                    'no_rm' => $data['no_rm'],
                    'keputusan' => $data['keputusan'],
                    'checklist' => json_encode($data['checklist'] ?? [], JSON_UNESCAPED_UNICODE),
                    'isi_bebas' => json_encode($isiBebas, JSON_UNESCAPED_UNICODE),
                    'nama_dokter' => $data['nama_dokter'],
                    'nama_penandatangan' => $data['nama_penandatangan'],
                    'nama_pasien' => $data['nama_penandatangan'],
                    'nama_saksi' => $data['nama_saksi'] ?? null,
                    'tanggal' => $data['tanggal'],
                    'tanggal_tindakan' => $data['tanggal'],
                    'pukul' => $data['pukul'],
                    'ttd_dokter' => $data['ttd_dokter'],
                    'ttd_pasien' => $data['ttd_pasien'],
                    'ttd_saksi' => $data['ttd_saksi'] ?? null,
                ]
            );

            Audit::catat(
                ($informedConsent->wasRecentlyCreated ? 'Menyimpan' : 'Memperbarui') . ' Informed Consent KB IUD (keputusan: ' . $data['keputusan'] . ')',
                'Poli Obgyn',
                $data['no_rm']
            );

            return response()->json([
                'success' => true,
                'message' => 'Informed Consent berhasil disimpan.',
                'keputusan' => $data['keputusan'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Informed Consent gagal disimpan.',
            ], 500);
        }
    }

    public function simpanGeneralConsent(Request $request)
    {
        $data = $request->validate([
            'no_rm'                    => 'required|string|exists:pasien,no_rm',
            'id_pendaftaran'           => 'required|integer|exists:pendaftaran,id_pendaftaran',
            'gc_hak_kewajiban'         => 'required|in:setuju,tidak_setuju',
            'gc_persetujuan_pelayanan' => 'required|in:setuju,tidak_setuju',
            'gc_pelepasan_informasi'   => 'required|in:setuju,tidak_setuju',
            'gc_pengajuan_keluhan'     => 'required|in:setuju,tidak_setuju',
            'gc_informasi_rawat_jalan' => 'required|in:setuju,tidak_setuju',
            'gc_kewajiban_pembayaran'  => 'required|in:setuju,tidak_setuju',
            'gc_pernyataan_persetujuan'=> 'required|in:setuju,tidak_setuju',
            'gc_konfirmasi'            => 'required|in:1',
            'gc_anggota_keluarga'      => 'nullable|json',
            'gc_ttd_pemberi'           => 'required|string',
            'gc_nama_pemberi'          => 'required|string|max:100',
            'gc_ttd_pasien'            => 'required|string',
            'gc_nama_penandatangan'    => 'required|string|max:100',
            'gc_tanggal'               => 'required|string|max:20',
            'gc_jam'                   => 'required|string|max:10',
        ]);

        $pendaftaran = Pendaftaran::where('id_pendaftaran', $data['id_pendaftaran'])
            ->where('no_rm', $data['no_rm'])
            ->first();

        if (!$pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Kunjungan tidak sesuai dengan pasien.',
            ], 422);
        }

        try {
            $tanggal = Carbon::createFromFormat('d/m/Y', $data['gc_tanggal'])->format('d/m/Y');
        } catch (\Throwable $e) {
            $tanggal = $data['gc_tanggal'];
        }

        $jam = str_replace(':', '.', $data['gc_jam']);
        $jam = substr($jam, 0, 5);

        $folder = 'general_consent/' . $data['no_rm'];
        $pathTtdPemberi = $folder . '/ttd_pemberi_' . $data['id_pendaftaran'] . '.png';
        $pathTtdPasien = $folder . '/ttd_pasien_' . $data['id_pendaftaran'] . '.png';

        try {
            $this->simpanTandaTanganGeneralConsent($data['gc_ttd_pemberi'], $pathTtdPemberi);
            $this->simpanTandaTanganGeneralConsent($data['gc_ttd_pasien'], $pathTtdPasien);

            $anggota = json_decode($data['gc_anggota_keluarga'] ?? '[]', true);
            $anggota = is_array($anggota)
                ? array_values(array_filter(array_map(
                    fn ($nama) => is_string($nama) ? trim($nama) : '',
                    $anggota
                )))
                : [];

            DB::table('general_consent')->updateOrInsert(
                ['id_pendaftaran' => $data['id_pendaftaran']],
                [
                    // Simpan nilai radio sesuai pilihan, bukan mengubah semuanya menjadi 1.
                    'hak_kewajiban'          => $data['gc_hak_kewajiban'],
                    'persetujuan_pelayanan'  => $data['gc_persetujuan_pelayanan'],
                    'pelepasan_informasi'    => $data['gc_pelepasan_informasi'],
                    'pengajuan_keluhan'      => $data['gc_pengajuan_keluhan'],
                    'informasi_rawat_jalan'  => $data['gc_informasi_rawat_jalan'],
                    'kewajiban_pembayaran'   => $data['gc_kewajiban_pembayaran'],
                    'pernyataan_persetujuan' => $data['gc_pernyataan_persetujuan'],
                    'konfirmasi'             => 1,
                    'anggota_keluarga'       => json_encode($anggota, JSON_UNESCAPED_UNICODE),
                    'ttd_pemberi'            => $pathTtdPemberi,
                    'nama_pemberi'           => $data['gc_nama_pemberi'],
                    'ttd_pasien'             => $pathTtdPasien,
                    'nama_penandatangan'     => $data['gc_nama_penandatangan'],
                    'tanggal'                => $tanggal,
                    'jam'                    => $jam,
                ]
            );

            Audit::catat('Menyimpan General Consent', 'Poli', $data['no_rm']);

            return response()->json([
                'success' => true,
                'message' => 'General Consent berhasil disimpan.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'General Consent gagal disimpan.',
            ], 500);
        }
    }

    /** Mengubah path tanda tangan dari storage menjadi data URL untuk ditampilkan di canvas. */
    private function siapkanGeneralConsentUntukTampilan($generalConsent)
    {
        if (!$generalConsent) {
            return null;
        }

        foreach (['ttd_pemberi', 'ttd_pasien'] as $kolom) {
            $path = $generalConsent->{$kolom} ?? null;
            if ($path && Storage::disk('public')->exists($path)) {
                $isi = Storage::disk('public')->get($path);
                $generalConsent->{$kolom} = 'data:image/png;base64,' . base64_encode($isi);
            }
        }

        return $generalConsent;
    }

    /** Menyimpan tanda tangan canvas ke storage dengan format yang sama seperti pendaftaran awal. */
    private function simpanTandaTanganGeneralConsent(string $dataUrl, string $path): void
    {
        $prefix = 'data:image/png;base64,';
        if (!str_starts_with($dataUrl, $prefix)) {
            throw new \InvalidArgumentException('Format tanda tangan tidak valid.');
        }

        $binary = base64_decode(substr($dataUrl, strlen($prefix)), true);
        if ($binary === false) {
            throw new \InvalidArgumentException('Data tanda tangan tidak valid.');
        }

        Storage::disk('public')->put($path, $binary);
    }

    public function kirimRujukan(Request $request)
    {
        $validated = $request->validate([
            'no_rm' => 'required|string|exists:pasien,no_rm',
            'tujuan' => 'required|string|in:obgyn,jantung,jiwa,radiologi',
        ]);

        $jenisRadiologi = $this->jenisRadiologiDariRequest($request);

        if ($validated['tujuan'] === 'radiologi' && $jenisRadiologi->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Centang minimal satu pemeriksaan radiologi.'], 422);
        }

        $noRm = $validated['no_rm'];
        $poliAsal = Poli::where('slug', 'saraf')->firstOrFail();
        $pendaftaranAsal = $this->kunjunganAsal($request, $noRm, $poliAsal->id_poli);
        $poliTujuan = Poli::where('slug', $validated['tujuan'])->firstOrFail();

        if ($alasanTolak = $this->alasanTolakRujukan($pendaftaranAsal, $poliTujuan)) {
            return response()->json(['success' => false, 'message' => $alasanTolak], 422);
        }

        DB::transaction(function () use ($pendaftaranAsal, $poliTujuan, $jenisRadiologi, $request) {
            $baru = Pendaftaran::create([
                'tgl_registrasi' => now(),
                'no_rm' => $pendaftaranAsal->no_rm,
                'id_poli' => $poliTujuan->id_poli,
                'dpjp' => $poliTujuan->nama_dokter ?? '',
                'jenis_pembayaran' => $pendaftaranAsal->jenis_pembayaran,
                'status_periksa' => 'periksa',
            ]);

            if ($poliTujuan->slug === 'radiologi') {
                $this->simpanPermintaanRadiologi($baru, $jenisRadiologi, $pendaftaranAsal, $request);
            }
        });

        Audit::catat(
            'Merujuk pasien dari Poli Saraf ke Poli ' . $poliTujuan->nama_poli,
            'Poli Syaraf',
            $noRm
        );

        // Tetap di halaman poli asal (hak akses poli/radiologi berbeda)
        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil didaftarkan ke Poli ' . $poliTujuan->nama_poli . '.',
            'redirect' => route('poli.syaraf'),
        ]);
    }

    public function kirimRujukanObgyn(Request $request)
    {
        $validated = $request->validate([
            'no_rm' => 'required|string|exists:pasien,no_rm',
            'tujuan' => 'required|string|in:saraf,jantung,jiwa,radiologi',
        ]);

        $jenisRadiologi = $this->jenisRadiologiDariRequest($request);

        if ($validated['tujuan'] === 'radiologi' && $jenisRadiologi->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Centang minimal satu pemeriksaan radiologi.'], 422);
        }

        $noRm = $validated['no_rm'];
        $poliAsal = Poli::where('slug', 'obgyn')->firstOrFail();
        $pendaftaranAsal = $this->kunjunganAsal($request, $noRm, $poliAsal->id_poli);
        $poliTujuan = Poli::where('slug', $validated['tujuan'])->firstOrFail();

        if ($alasanTolak = $this->alasanTolakRujukan($pendaftaranAsal, $poliTujuan)) {
            return response()->json(['success' => false, 'message' => $alasanTolak], 422);
        }

        DB::transaction(function () use ($pendaftaranAsal, $poliTujuan, $jenisRadiologi, $request) {
            $baru = Pendaftaran::create([
                'tgl_registrasi' => now(),
                'no_rm' => $pendaftaranAsal->no_rm,
                'id_poli' => $poliTujuan->id_poli,
                'dpjp' => $poliTujuan->nama_dokter ?? '',
                'jenis_pembayaran' => $pendaftaranAsal->jenis_pembayaran,
                'status_periksa' => 'periksa',
            ]);

            if ($poliTujuan->slug === 'radiologi') {
                $this->simpanPermintaanRadiologi($baru, $jenisRadiologi, $pendaftaranAsal, $request);
            }
        });

        Audit::catat(
            'Merujuk pasien dari Poli Obgyn ke Poli ' . $poliTujuan->nama_poli,
            'Poli Obgyn',
            $noRm
        );

        // Tetap di halaman poli asal (hak akses poli/radiologi berbeda)
        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil didaftarkan ke Poli ' . $poliTujuan->nama_poli . '.',
            'redirect' => route('poli.obgyn'),
        ]);
    }
}