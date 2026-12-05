<?php

namespace App\Http\Controllers;

use App\Helpers\Mask;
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
     *
     * Filter periode (dari - sampai) opsional; bila kosong, semua rujukan tampil
     * (terbaru di atas).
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
                'tgl_kunjungan' => $item->tgl_registrasi,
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
     * Satu baris Riwayat Kunjungan radiologi, format sesuai view radiologi:
     *   tgl, asal ("Poli Saraf" / "Poli Obgyn" / "Poli Jantung" / "Poli Jiwa" / "Mandiri"),
     *   hasil (bila sudah ada hasil)  -> klik membuka Hasil Radiologi
     *   menunggu (bila belum ada hasil) -> klik membuka Form Radiologi
     */
    private function barisRiwayat(Pendaftaran $r, Poli $poliRadiologi): array
    {
        $waktu = Carbon::parse($r->tgl_registrasi);

        // Asal rujukan = kunjungan poli lain pada HARI YANG SAMA, sebelum pendaftaran radiologi ini.
        // Tidak ada => pasien datang langsung dari Pendaftaran (Mandiri).
        $asal = Pendaftaran::with('poli')
            ->where('no_rm', $r->no_rm)
            ->where('id_poli', '!=', $poliRadiologi->id_poli)
            ->whereDate('tgl_registrasi', $waktu->toDateString())
            ->where('tgl_registrasi', '<=', $r->tgl_registrasi)
            ->orderByDesc('tgl_registrasi')
            ->orderByDesc('id_pendaftaran')
            ->first();

        $namaAsal = $asal && $asal->poli ? 'Poli ' . $asal->poli->nama_poli : 'Mandiri';
        $dokterPengirim = $asal->dpjp ?? '-';

        // Data dari tabel radiologi (permintaan + hasil)
        $data = DB::table('radiologi')
            ->where('id_pendaftaran (f)', $r->id_pendaftaran)
            ->orderByDesc('id_radiologi')
            ->first();

        $ceklist = collect(explode(',', (string) ($data->jenis_periksa ?? '')))
            ->map(fn ($v) => trim($v))
            ->filter()
            ->values()
            ->all();

        $interpretasi = trim((string) ($data->hasil_pemeriksaan ?? ''));
        $adaScan = !empty($data->file_scan);

        $baris = [
            'id_pendaftaran' => $r->id_pendaftaran,
            'tgl' => $waktu->toDateString(),
            'asal' => $namaAsal,
            'dokter_pengirim' => $dokterPengirim,
            'ceklist' => $ceklist,
        ];

        // Form Radiologi HANYA untuk kunjungan HARI INI yang belum ada hasil
        // dan belum ditandai selesai. Kunjungan hari sebelumnya selalu tampil
        // sebagai Hasil Radiologi (baca-saja), walaupun hasilnya belum lengkap.
        $belumAdaHasil = $interpretasi === '' && !$adaScan;
        $hariIni = $waktu->isToday();
        $sudahSelesai = ($r->status_periksa ?? 'periksa') === 'selesai';

        if ($belumAdaHasil && $hariIni && !$sudahSelesai) {
            $baris['menunggu'] = true;
            return $baris;
        }

        $scan = [];
        if ($adaScan) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data->file_scan) ?: 'application/octet-stream';
            $scan[] = [
                'nama' => 'Scan ' . ($ceklist[0] ?? 'Radiologi'),
                'url' => 'data:' . $mime . ';base64,' . base64_encode($data->file_scan),
                'tipe' => $mime === 'application/pdf' ? 'pdf' : 'image',
            ];
        }

        $baris['hasil'] = [
            'nomor_permintaan' => 'RAD-' . $waktu->format('Ymd') . '-' . str_pad((string) ($data->id_radiologi ?? $r->id_pendaftaran), 3, '0', STR_PAD_LEFT),
            'tanggal' => $waktu->toDateString(),
            'jam' => $waktu->format('H:i'),
            'dokter_pengirim' => $dokterPengirim,
            'prioritas' => null,
            'diagnosis_masuk' => null,
            'status_alergi' => null,
            'ceklist' => $ceklist,
            'jenis' => [],
            'scan' => $scan,
            'interpretasi' => $interpretasi,
        ];

        return $baris;
    }

    /**
     * Simpan form radiologi (permintaan + hasil).
     * Saat ini: validasi + simpan file scan ke storage.
     * TODO: simpan juga ke tabel database radiologi (buat migration + model).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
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

        $tersimpan = [];
        foreach ($request->file('scan', []) as $i => $file) {
            $folder = 'radiologi/' . Str::slug($data['no_rm']);
            $path   = $file->store($folder, 'public');

            $tersimpan[] = [
                'nama' => $data['nama'][$i] ?? $file->getClientOriginalName(),
                'path' => $path,
            ];
        }

        // TODO: simpan $data + $tersimpan ke database di sini.

        return response()->json([
            'message' => 'Data radiologi tersimpan.',
            'files'   => $tersimpan,
        ]);
    }
}