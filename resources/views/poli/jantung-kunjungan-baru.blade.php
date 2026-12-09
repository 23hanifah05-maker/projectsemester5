@extends('layouts.app')

@section('title', 'Kunjungan Poli Jantung - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-stethoscope"></i>
@endsection
@section('header-title', 'Poli Jantung')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/general-consent.css') }}">
    <link rel="stylesheet" href="{{ asset('css/jantung-kunjungan-baru.css') }}?v={{ @filemtime(public_path('css/jantung-kunjungan-baru.css')) }}">

    <style>
        /* =========================================================
           RESUME MEDIS (tampilan sama dengan Poli Syaraf / Obgyn)
           ========================================================= */
        .rm-wrap {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .rm-input {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font: inherit;
            font-size: 12px;
            background: #fff;
        }

        textarea.rm-input {
            resize: vertical;
        }

        .rm-top {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            align-items: stretch;
        }

        .rm-top-col {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rm-line {
            display: grid;
            grid-template-columns: 95px 1fr;
            align-items: center;
            gap: 8px;
        }

        .rm-line.rm-start {
            align-items: start;
        }

        .rm-line > label {
            font-size: 12px;
            font-weight: 600;
            text-align: right;
        }

        .rm-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .rm-pj {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
            gap: 8px;
            padding: 10px 12px;
            background: #fff1f1;
            border: 1px solid #f3c1c4;
            border-radius: 4px;
        }

        .rm-pj-judul {
            font-size: 12px;
            font-weight: 700;
            color: #b81d24;
        }

        .rm-pj-grid {
            display: grid;
            grid-template-columns: auto 1fr auto 1fr;
            gap: 8px 10px;
            align-items: center;
            font-size: 12px;
        }

        .rm-bar {
            padding: 8px;
            background: #b81d24;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            border-radius: 4px;
        }

        .rm-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            align-items: stretch;
        }

        .rm-col {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .rm-blok {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rm-blok.rm-grow {
            flex: 1;
        }

        .rm-blok.rm-grow textarea {
            flex: 1;
            min-height: 56px;
        }

        .rm-lbl {
            font-size: 12px;
            font-weight: 700;
        }

        .rm-cek {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 12px;
        }

        .rm-cek label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 400;
        }

        .rm-footer {
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
            gap: 14px;
            padding-top: 12px;
            border-top: 1px solid #ddd;
        }

        .rm-waktu label {
            display: block;
            margin-bottom: 2px;
            font-size: 11px;
        }

        .rm-btns {
            display: flex;
            gap: 8px;
        }

        /* ===== Tanda tangan DPJP (sama dengan Poli Syaraf) ===== */
        .rm-ttd {
            display: flex;
            flex: 0 0 auto;
            flex-direction: column;
            align-items: center;
            width: 220px;
            max-width: 100%;
            min-width: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .rm-ttd .rm-ttd-label {
            display: block;
            margin: 0 0 6px;
            text-align: center;
            font-size: 11px;
            line-height: 1.3;
            font-weight: 600;
            color: #222;
        }

        .rm-ttd .rm-ttd-area {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 220px;
            max-width: 100%;
            height: 110px;
            padding: 0;
            box-sizing: border-box;
            overflow: hidden;
            border: 1px solid #d6d6d6;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
        }

        .rm-ttd .rm-ttd-preview {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #fff;
            pointer-events: none;
        }

        .rm-ttd .rm-ttd-preview[hidden] {
            display: none !important;
        }

        /* Nama terang dokter di bawah kotak tanda tangan DPJP */
        .rm-ttd .rm-ttd-nama {
            width: 100%;
            margin: 6px 0 0;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
            color: #222;
        }

        .rm-ttd .rm-ttd-nama[data-ada=""] {
            font-weight: 400;
            font-style: italic;
            color: #999;
        }

        .rm-ttd .rm-ttd-hapus {
            display: inline-block;
            margin: 4px 0 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: #c8102e;
            font-family: inherit;
            font-size: 11px;
            line-height: 1.3;
            text-decoration: underline;
            cursor: pointer;
        }

        .rm-ttd .rm-ttd-area:focus-visible,
        .rm-ttd .rm-ttd-hapus:focus-visible {
            outline: 2px solid #c8102e;
            outline-offset: 2px;
        }

        /* ===== Popup tanda tangan DPJP ===== */
        .rm-ttd-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(0, 0, 0, .45);
            backdrop-filter: blur(3px);
        }

        .rm-ttd-modal-overlay.aktif {
            display: flex;
        }

        .rm-ttd-modal {
            width: 100%;
            max-width: 600px;
            overflow: hidden;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, .3);
            font-family: 'Poppins', 'Segoe UI', Arial, sans-serif;
        }

        .rm-ttd-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 17px 22px;
            color: #fff;
            background: #c8102e;
        }

        .rm-ttd-modal-head span {
            font-size: 17px;
            font-weight: 600;
        }

        .rm-ttd-modal-close {
            padding: 0;
            border: 0;
            color: #fff;
            background: transparent;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
        }

        .rm-ttd-modal-body {
            padding: 22px;
        }

        .rm-ttd-modal-body p {
            margin: 0 0 12px;
            color: #666;
            font-size: 13px;
        }

        .rm-ttd-canvas-wrap {
            width: 100%;
            height: 260px;
            overflow: hidden;
            border: 1px solid #d6d6d6;
            border-radius: 8px;
            background: #fff;
        }

        #rmTtdModal .rm-ttd-canvas {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
            border-radius: 0;
            background: #fff;
            touch-action: none;
            cursor: crosshair;
        }

        .rm-ttd-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }

        .rm-ttd-modal-actions button {
            min-width: 0;
            padding: 10px 22px;
            border: 0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .rm-ttd-btn-hapus {
            color: #c8102e;
            background: #fbe9e9;
        }

        .rm-ttd-btn-batal {
            color: #444;
            background: #e9e9e9;
        }

        .rm-ttd-btn-simpan {
            color: #fff;
            background: #c8102e;
        }

        .rm-ttd-btn-simpan:hover {
            background: #a50d26;
        }

        @media (max-width: 600px) {
            .rm-ttd-modal { max-width: 100%; }
            .rm-ttd-modal-body { padding: 15px; }
            .rm-ttd-canvas-wrap { height: 220px; }
            .rm-ttd-modal-actions { flex-wrap: wrap; gap: 8px; }
            .rm-ttd-modal-actions button { padding: 10px 16px; }
        }

        @media (max-width: 900px) {
            .rm-top,
            .rm-cols {
                grid-template-columns: 1fr;
            }

            .rm-footer {
                flex-wrap: wrap;
            }
        }
    </style>
@endsection

@section('content')

    @php
        // =========================================================
        // DATA DARI CONTROLLER
        //   $pasien, $id_pendaftaran, $ttv, $assesmen, $radiologi,
        //   $diagnosisTersimpan, $tindakanTersimpan, $generalConsent
        // (variabel yang tidak dikirim dianggap kosong)
        // =========================================================
        $pasien             = $pasien ?? null;
        $ttv                = $ttv ?? null;
        $assesmen           = $assesmen ?? null;
        $radiologi          = $radiologi ?? null;
        $id_pendaftaran     = $id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null);

        $noRm       = data_get($pasien, 'no_rm', $no_rm ?? null);
        $namaPasien = data_get($pasien, 'nama_pasien') ?? data_get($pasien, 'nama') ?? '-';
        $tglLahir   = data_get($pasien, 'tgl_lahir');

        $jenisKelamin = match ((string) data_get($pasien, 'jenis_kelamin', '')) {
            '0' => 'Tidak diketahui',
            '1' => 'Laki-laki',
            '2' => 'Perempuan',
            '3' => 'Tidak dapat ditentukan',
            '4' => 'Tidak dikonfirmasi',
            ''  => '-',
            default => (string) data_get($pasien, 'jenis_kelamin'),
        };

        $tglLahirTampil = $tglLahir ? \Carbon\Carbon::parse($tglLahir)->format('d-m-Y') : '-';
        $umurTampil     = $tglLahir ? \Carbon\Carbon::parse($tglLahir)->age . ' Tahun' : '-';

        // URL route (null bila route belum dibuat, supaya halaman tidak error)
        $rute = fn ($nama, $param = []) => \Illuminate\Support\Facades\Route::has($nama) ? route($nama, $param) : null;

        // ===== GENERAL CONSENT (Resume Medis terkunci sampai terisi) =====
        $generalConsent = $generalConsent ?? (
            ($id_pendaftaran && class_exists(\App\Models\GeneralConsent::class))
                ? \App\Models\GeneralConsent::where('id_pendaftaran', $id_pendaftaran)->first()
                : null
        );
        $sudahConsent = !empty($generalConsent);

        $gcData = [
            'norm' => $noRm ?? '',
            'nama' => $namaPasien === '-' ? '' : $namaPasien,
            'ttl'  => (data_get($pasien, 'tempat_lahir') ?? '-') . ', ' . $tglLahirTampil,
            'umur' => $umurTampil,
            'jk'   => $jenisKelamin,
            'hp'   => data_get($pasien, 'no_hp') ?? '-',
        ];

        // ===== RESUME MEDIS (database, lewat ResumeMedisController) =====
        $poliKey    = 'jantung';
        $resumeSesi = \App\Http\Controllers\ResumeMedisController::ambil($id_pendaftaran);

        // Cari nama route simpan resume yang ada di routes/web.php
        $urlSimpanResume = null;
        foreach (['poli.resume.store', 'poli.resume-medis.store', 'resume-medis.store'] as $namaRute) {
            if (\Illuminate\Support\Facades\Route::has($namaRute)) {
                $urlSimpanResume = route($namaRute, $poliKey);
                break;
            }
        }
        $urlSimpanResume = $urlSimpanResume ?? url('/poli/resume-medis/' . $poliKey);

        // ===== HAK AKSES =====
        $role = strtolower(auth()->user()->role ?? 'admin');
        $bisaTtv    = in_array($role, ['admin', 'perawat']);
        $bisaSO     = in_array($role, ['admin', 'dokter', 'perawat']);
        $bisaAP     = in_array($role, ['admin', 'dokter']);
        $bisaIcd    = in_array($role, ['admin', 'pmik']);
        $bisaRujuk  = in_array($role, ['admin', 'dokter']);
        $bisaSimpan = in_array($role, ['admin', 'dokter', 'perawat', 'pmik']);

        $bolehResume       = in_array($role, ['admin', 'dokter']);
        $bolehSimpanResume = in_array($role, ['admin', 'dokter', 'pmik']);

        $ro = fn ($boleh) => $boleh ? '' : 'readonly';

        // ===== TTV: id input -> kolom database =====
        $nilaiTtv = [
            'ttv_td'   => $ttv->tekanan_darah ?? '',
            'ttv_hr'   => $ttv->heart_rate ?? '',
            'ttv_spo2' => $ttv->spo2 ?? '',
            'ttv_suhu' => $ttv->suhu ?? '',
            'ttv_rr'   => $ttv->respiratory_rate ?? '',
        ];

        // ===== SOAP: id isian -> kolom database (sama dengan Obgyn / Syaraf) =====
        $kolomDb = [
            's_keluhan_utama'      => 'keluhan_utama',
            's_riwayat_sekarang'   => 'riwayat_penyakit_sekarang',
            's_riwayat_dahulu'     => 'riwayat_penyakit_dahulu',
            's_riwayat_keluarga'   => 'riwayat_penyakit_keluarga',
            's_riwayat_pengobatan' => 'riwayat_pengobatan',
            's_riwayat_sosial'     => 'riwayat_sosial',
            's_riwayat_operasi'    => 'riwayat_operasi',
            's_riwayat_alergi'     => 'riwayat_alergi',
            's_riwayat_imunisasi'  => 'riwayat_imunisasi',
            'o_tanda_vital'        => null, // diisi dari TTV, tidak disimpan sebagai kolom SOAP
            'o_fisik_lain'         => 'pemeriksaan_fisik_lainnya',
            'a_dx_utama'           => 'dx_utama',
            'a_dx_sekunder'        => 'dx_sekunder',
            'p_tindakan_medis'     => 'tindakan_medis',
            'p_konseling_edukasi'  => 'konseling_edukasi',
            'p_rencana_lanjut'     => 'rencana_tindak_lanjut',
            'p_diet'               => 'diet',
            'p_resep_obat'         => 'resep_obat',
        ];

        $isiSoap = function ($id) use ($kolomDb, $assesmen) {
            $kolom = $kolomDb[$id] ?? null;
            return old($id, $kolom ? (data_get($assesmen, $kolom) ?? '') : '');
        };

        // ===== DAFTAR ISIAN SOAP =====
        $soap = [
            'S' => [
                's_keluhan_utama'       => 'Keluhan utama',
                's_riwayat_sekarang'    => 'Riwayat penyakit sekarang',
                's_riwayat_dahulu'      => 'Riwayat penyakit dahulu',
                's_riwayat_keluarga'    => 'Riwayat penyakit keluarga',
                's_riwayat_pengobatan'  => 'Riwayat pengobatan',
                's_riwayat_sosial'      => 'Riwayat sosial',
                's_riwayat_operasi'     => 'Riwayat operasi',
                's_riwayat_alergi'      => 'Riwayat alergi',
                's_riwayat_imunisasi'   => 'Riwayat imunisasi',
            ],
            'O' => [
                'o_tanda_vital'  => 'Pemeriksaan tanda vital',
                'o_fisik_lain'   => 'Pemeriksaan fisik lainnya',
            ],
            'A' => [
                'a_dx_utama'     => 'Dx utama',
                'a_dx_sekunder'  => 'Dx Sekunder',
            ],
        ];
        $boleh = ['S' => $bisaSO, 'O' => $bisaSO, 'A' => $bisaAP];

        // Isian P (Resep Obat ditaruh paling bawah)
        $nonFarmakologis = [
            'p_tindakan_medis'    => 'Tindakan Medis',
            'p_konseling_edukasi' => 'Konseling Edukasi',
            'p_rencana_lanjut'    => 'Rencana Tindak Lanjut',
            'p_diet'              => 'Diet',
        ];

        // ===== KODE ICD TERSIMPAN =====
        // Mendukung format Obgyn (id_kode10 / tanda) dan Syaraf (id / simbol).
        $diagnosisJson = collect($diagnosisTersimpan ?? [])->map(fn ($i) => [
            'id'     => data_get($i, 'id_kode10') ?? data_get($i, 'id'),
            'kode'   => data_get($i, 'kode'),
            'nama'   => data_get($i, 'nama'),
            'simbol' => data_get($i, 'simbol') ?? data_get($i, 'tanda') ?? data_get($i, 'pivot.simbol') ?? '',
        ])->values()->all();

        $tindakanJson = collect($tindakanTersimpan ?? [])->map(fn ($i) => [
            'id'   => data_get($i, 'id_kode9') ?? data_get($i, 'id'),
            'kode' => data_get($i, 'kode'),
            'nama' => data_get($i, 'nama'),
        ])->values()->all();

        // ===== RADIOLOGI (hanya dilihat) =====
        $radiologiOptions = ['Foto Thoraks', 'MRI', 'USG Abdomen', 'Rontgen', 'CT Scan'];
        $radPemeriksaan = (array) data_get($radiologi, 'pemeriksaan', []);
        $radLainnya     = trim((string) data_get($radiologi, 'lainnya', ''));
        $radFile        = data_get($radiologi, 'file_scan');
        $radHasil       = (string) data_get($radiologi, 'hasil', '');
        $radDiubah       = data_get($radiologi, 'diubah'); // waktu diubah oleh Radiologi (null bila belum)

        // Ringkasan radiologi untuk kolom Pemeriksaan Penunjang di Resume Medis (sama dengan Obgyn)
        $radRingkas = collect($radPemeriksaan)
            ->when($radLainnya !== '', fn ($c) => $c->push($radLainnya))
            ->implode(', ');

        $penunjangDefault = trim(
            ($radRingkas !== '' ? 'Radiologi: ' . $radRingkas : '') .
            ($radHasil !== '' ? "\nHasil: " . $radHasil : '')
        );

        // ===== IDENTITAS OTOMATIS RESUME (alamat, pembayaran, penanggung jawab) =====
        // Data pendaftaran diambil dari database lewat $id_pendaftaran.
        $rowPendaftaran = $pendaftaran ?? $kunjungan ?? $dataKunjungan ?? null;

        if (!$rowPendaftaran && !empty($id_pendaftaran)) {
            $tabelDaftar = 'pendaftaran'; // ubah kalau nama tabel pendaftaranmu berbeda
            if (\Illuminate\Support\Facades\Schema::hasTable($tabelDaftar)) {
                $kolomKunci = \Illuminate\Support\Facades\Schema::hasColumn($tabelDaftar, 'id_pendaftaran') ? 'id_pendaftaran' : 'id';
                $rowPendaftaran = \Illuminate\Support\Facades\DB::table($tabelDaftar)->where($kolomKunci, $id_pendaftaran)->first();
            }
        }

        $sumberIdentitas = array_map(function ($o) {
            return is_array($o) ? $o : (method_exists($o, 'toArray') ? $o->toArray() : (array) $o);
        }, array_filter([$rowPendaftaran, $pasien]));

        $ambilIdentitas = function (array $kolom) use ($sumberIdentitas) {
            foreach ($sumberIdentitas as $row) {
                foreach ($kolom as $k) {
                    $v = $row[$k] ?? null;
                    if (is_scalar($v) && trim((string) $v) !== '') {
                        return trim((string) $v);
                    }
                }
            }
            return '';
        };

        $kolomIdentitas = [
            'alamat'        => ['alamat', 'alamat_lengkap', 'alamat_pasien'],
            'kelurahan'     => ['kelurahan', 'desa', 'kel', 'kelurahan_desa'],
            'kecamatan'     => ['kecamatan', 'kec'],
            'kota'          => ['kota', 'kabupaten', 'kota_kabupaten', 'kab_kota', 'kabupaten_kota'],
            'provinsi'      => ['provinsi', 'prov'],
            'kode_pos'      => ['kode_pos', 'kodepos', 'kd_pos'],
            'pembayaran'    => ['pembayaran', 'jenis_pembayaran', 'cara_bayar', 'jenis_bayar', 'penjamin', 'jaminan', 'jenis_pasien', 'tipe_pasien', 'cara_pembayaran', 'metode_pembayaran'],
            'tgl_kunjungan' => ['tgl_registrasi', 'tgl_kunjungan', 'tanggal_kunjungan', 'tgl_daftar', 'tanggal_daftar', 'tgl_pendaftaran', 'tanggal_pendaftaran', 'tgl_periksa', 'tanggal', 'created_at'],
            'pj_nama'       => ['pj_nama', 'nama_pj', 'penanggung_jawab', 'nama_penanggung_jawab', 'penanggungjawab', 'nama_penanggungjawab', 'pj', 'nama_wali', 'nama_keluarga'],
            'pj_hubungan'   => ['pj_hubungan', 'hubungan_pj', 'hub_pj', 'hubungan_penanggung_jawab', 'hubungan_penanggungjawab', 'hubungan_keluarga', 'hubungan'],
            'pj_jk'         => ['pj_jk', 'jk_pj', 'pj_jenis_kelamin', 'jenis_kelamin_pj'],
            'pj_hp'         => ['pj_hp', 'hp_pj', 'no_hp_pj', 'pj_no_hp', 'no_hp_penanggung_jawab', 'hp_penanggung_jawab', 'telp_pj', 'no_telp_pj', 'telp_penanggung_jawab', 'no_telp_penanggung_jawab'],
        ];

        $identitas = [];
        foreach ($kolomIdentitas as $kunci => $kolom) {
            $identitas[$kunci] = $ambilIdentitas($kolom);
        }

        $identitas['kode_pos'] = substr(preg_replace('/\D/', '', $identitas['kode_pos']), 0, 5);

        // Ubah tanggal/waktu apa pun menjadi format kolom datetime-local (tanggal + jam)
        $keDateTime = function ($nilai) {
            if (!is_scalar($nilai) || trim((string) $nilai) === '') {
                return '';
            }
            try {
                return \Carbon\Carbon::parse($nilai)->format('Y-m-d\TH:i');
            } catch (\Throwable $e) {
                return '';
            }
        };

        // Tanggal & jam masuk dari data pendaftaran (cadangan; yang utama dari General Consent, lihat di bawah).
        // Harus ada jamnya, bukan 00:00.
        $identitas['tgl_kunjungan'] = (function () use ($sumberIdentitas, $kolomIdentitas, $keDateTime) {
            $adaJam = fn ($v) => is_scalar($v)
                && preg_match('/\d{1,2}:\d{2}/', (string) $v)
                && !preg_match('/\b00:00(:00)?(\.\d+)?\b/', (string) $v);

            $kolomJam = ['jam_daftar', 'jam_kunjungan', 'jam_pendaftaran', 'waktu_daftar', 'waktu_kunjungan', 'jam', 'waktu'];

            // 1) nilai yang sudah memuat tanggal + jam sungguhan
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    if ($adaJam($row[$k] ?? null)) {
                        return $keDateTime($row[$k]);
                    }
                }
            }

            // 2) kolom tanggal + kolom jam terpisah
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    $tgl = $row[$k] ?? null;
                    if (!is_scalar($tgl) || trim((string) $tgl) === '') continue;
                    foreach ($kolomJam as $kj) {
                        $jam = $row[$kj] ?? null;
                        if (is_scalar($jam) && preg_match('/^\d{1,2}:\d{2}/', trim((string) $jam))) {
                            return $keDateTime(\Carbon\Carbon::parse($tgl)->format('Y-m-d') . ' ' . trim((string) $jam));
                        }
                    }
                }
            }

            // 3) hanya tanggal
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    $tgl = $row[$k] ?? null;
                    if (is_scalar($tgl) && trim((string) $tgl) !== '') return $keDateTime($tgl);
                }
            }

            return '';
        })();

        // ---------- Tgl./Jam Masuk dan Keluar (rawat jalan) ----------
        // Masuk  = tanggal + jam General Consent yang diisi saat pasien mendaftar.
        //          Cadangan: data resume tersimpan (bukan 00:00), lalu data pendaftaran.
        // Keluar = saat pasien selesai dilayani; terisi otomatis oleh JavaScript bila belum pernah tersimpan.
        $masukTersimpan = $keDateTime(data_get($resumeSesi, 'tgl_kunjungan'));
        if (str_ends_with($masukTersimpan, 'T00:00')) {
            $masukTersimpan = '';
        }

        $masukConsent = '';
        if (!empty($generalConsent)) {
            try {
                $tglGc = $generalConsent->tanggal ?? null;
                $jamGc = trim((string) ($generalConsent->jam ?? ''));

                if ($tglGc instanceof \DateTimeInterface) {
                    $tglGc = $tglGc->format('Y-m-d');
                } elseif (is_scalar($tglGc) && trim((string) $tglGc) !== '') {
                    $tglGc = \Carbon\Carbon::parse((string) $tglGc)->format('Y-m-d');
                } else {
                    $tglGc = null;
                }

                if ($tglGc) {
                    $masukConsent = $keDateTime($tglGc . ' ' . ($jamGc !== '' ? $jamGc : '00:00'));
                }
            } catch (\Throwable $e) {
                $masukConsent = '';
            }

            // Cadangan: waktu consent dibuat
            if ($masukConsent === '') {
                $masukConsent = $keDateTime($generalConsent->created_at ?? null);
            }
        }

        $nilaiMasuk = $masukConsent
            ?: ($masukTersimpan
                ?: $identitas['tgl_kunjungan']);

        $nilaiKeluar = $keDateTime(data_get($resumeSesi, 'tgl_keluar'));
        if (str_ends_with($nilaiKeluar, 'T00:00')) {
            $nilaiKeluar = '';
        }

        // ---------- Nama terang DPJP = dokter yang dipilih di PENDAFTARAN kunjungan ini ----------
        // Bukan user yang sedang login. Urutan sumber:
        // 1) $namaDokter dari controller, 2) kolom nama dokter di tabel pendaftaran,
        // 3) relasi dokter di model pendaftaran, 4) pencarian lewat id dokter di pendaftaran.
        $namaDpjp = trim((string) ($namaDokter ?? ''));

        if ($namaDpjp === '') {
            $namaDpjp = $ambilIdentitas([
                'nama_dokter', 'dokter_pemeriksa', 'nama_dpjp', 'dpjp',
                'dokter_tujuan', 'dokter_poli', 'dokter_penanggung_jawab', 'dokter',
            ]);
        }

        if ($namaDpjp === '') {
            foreach (['dokter.nama_dokter', 'dokter.nama', 'dokter.name', 'user_dokter.nama', 'user_dokter.name'] as $jalur) {
                $v = data_get($rowPendaftaran, $jalur);
                if (is_scalar($v) && trim((string) $v) !== '') {
                    $namaDpjp = trim((string) $v);
                    break;
                }
            }
        }

        // Kolom dokter ternyata berisi id (angka) -> cari namanya di tabel dokter / users
        $idDokter = $namaDpjp !== '' && ctype_digit($namaDpjp)
            ? $namaDpjp
            : ($namaDpjp === '' ? $ambilIdentitas(['id_dokter', 'dokter_id', 'id_user_dokter', 'id_dpjp']) : '');

        if ($idDokter !== '') {
            $namaDpjp = '';
            foreach (['dokter', 'dokters', 'users'] as $tabelDokter) {
                if (!\Illuminate\Support\Facades\Schema::hasTable($tabelDokter)) continue;

                $kunci = collect(['id_dokter', 'id', 'id_user'])
                    ->first(fn ($k) => \Illuminate\Support\Facades\Schema::hasColumn($tabelDokter, $k));
                $kolomNama = collect(['nama_dokter', 'nama', 'name'])
                    ->first(fn ($k) => \Illuminate\Support\Facades\Schema::hasColumn($tabelDokter, $k));

                if (!$kunci || !$kolomNama) continue;

                $hasilNama = \Illuminate\Support\Facades\DB::table($tabelDokter)->where($kunci, $idDokter)->value($kolomNama);
                if (is_scalar($hasilNama) && trim((string) $hasilNama) !== '') {
                    $namaDpjp = trim((string) $hasilNama);
                    break;
                }
            }
        }

        // Nama dokter poli (cadangan bila dokter di pendaftaran tidak terbaca). Isi bila sudah pasti, mis. 'dr. Nama, Sp.XX'
        $namaDokterPoli = '';
        if ($namaDpjp === '' && $namaDokterPoli !== '') {
            $namaDpjp = $namaDokterPoli;
        }

        // ---------- Penanggung jawab: sumber berurutan (sama seperti Poli Syaraf) ----------
        // 1) $penanggungJawab dari controller, 2) resume tersimpan, 3) tabel pendaftaran / pasien
        $pj = $penanggungJawab ?? null;

        $normalJk = function ($v) {
            $v = strtolower(trim((string) $v));
            return in_array($v, ['l', 'laki-laki', 'laki laki', 'laki', 'pria', 'male', 'm', '1'], true) ? 'Laki-laki'
                : (in_array($v, ['p', 'perempuan', 'wanita', 'female', 'f', '2'], true) ? 'Perempuan' : '');
        };

        $pjNama     = data_get($pj, 'nama')     ?: data_get($resumeSesi, 'pj_nama')     ?: $identitas['pj_nama'];
        $pjHubungan = data_get($pj, 'hubungan') ?: data_get($resumeSesi, 'pj_hubungan') ?: $identitas['pj_hubungan'];
        $pjHp       = data_get($pj, 'no_hp')    ?: data_get($resumeSesi, 'pj_hp')       ?: $identitas['pj_hp'];
        $pjJk       = $normalJk(
            data_get($pj, 'jenis_kelamin') ?: data_get($resumeSesi, 'pj_jk') ?: $identitas['pj_jk']
        );

        // ===== ISIAN RESUME (sama dengan Obgyn / Syaraf) =====
        // [id, label, placeholder]
        // "Assesmen" terisi otomatis dari SOAP bagian S (Subjective)
        $rmKiri = [
            ['rmKeluhan', 'Assesmen', 'Terisi otomatis dari SOAP bagian S...'],
            ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk', ''],
            ['rmFisik', 'Pemeriksaan Fisik (Objektif)', ''],
            ['rmPenunjang', 'Pemeriksaan Penunjang (Radiologi/Lab)', ''],
            ['rmDxUtama', 'Diagnosa Utama / Akhir', ''],
            ['rmDxSekunder', 'Diagnosa Sekunder', ''],
        ];

        // "Instruksi atau Rencana Tindak Lanjut" terisi otomatis dari SOAP bagian P (kolom Rencana Tindak Lanjut)
        $rmKanan = [
            ['rmTindakan', 'Tindakan Sesuai ICD-9-CM', ''],
            ['rmTerapi', 'Terapi Obat yang Diberikan', ''],
            ['rmInstruksi', 'Instruksi atau Rencana Tindak Lanjut', 'Terisi otomatis dari SOAP bagian P (Rencana Tindak Lanjut)...'],
        ];

        $rmEdukasi = [
            'Proses Penyakit, Diagnosis, Rencana Asuhan',
            'Obat',
            'Rehabilitasi Medis',
            'Manajemen Nyeri',
            'Gizi',
            'Cuci Tangan',
            'Penggunaan Alat Medis',
        ];

        // [id, label, placeholder, pilihan]
        // Klinik hanya melayani rawat jalan, jadi pilihan "Meninggal" tidak disediakan.
        // Pilihan pertama ("Pilih ...") hanya petunjuk: disabled, tidak bisa dipilih kembali.
        $rmSelect = [
            ['rmPrognosis', 'Prognosis', 'Pilih prognosis',
                ['Ad bonam', 'Dubia ad bonam', 'Dubia ad malam', 'Ad malam']],
            ['rmKondisiKeluar', 'Kondisi Saat Meninggalkan Klinik', 'Pilih kondisi',
                ['Sembuh', 'Membaik', 'Belum sembuh']],
            ['rmCaraKeluar', 'Cara Keluar', 'Pilih cara keluar',
                ['Atas persetujuan dokter', 'Dirujuk', 'Atas permintaan sendiri', 'Pulang paksa']],
        ];
    @endphp

    <div class="kb-wrap">

        @if (session('sukses'))
            <div class="kb-alert">{{ session('sukses') }}</div>
        @endif

        {{-- ===== DATA PASIEN ===== --}}
        <div class="kb-card">
            <div class="kb-card-title">
                <span>Data Pasien</span>
                @if ($noRm && $rute('poli.jantung.riwayat', $noRm))
                    <a href="{{ route('poli.jantung.riwayat', $noRm) }}" class="kb-kembali">&larr; Riwayat Kunjungan</a>
                @endif
            </div>

            @if ($pasien)
                <div class="kb-pasien-grid">
                    <div>
                        <div class="kb-field"><label>No RM</label><input type="text" value="{{ $noRm }}" readonly></div>
                        <div class="kb-field" style="margin-top:6px"><label>Nama</label><input type="text" value="{{ $namaPasien }}" readonly></div>
                        <div class="kb-field" style="margin-top:6px"><label>Jenis Kelamin</label><input type="text" value="{{ $jenisKelamin }}" readonly></div>
                    </div>
                    <div>
                        <div class="kb-field"><label>Tempat, Tgl Lahir</label><input type="text" value="{{ (data_get($pasien, 'tempat_lahir') ?? '-') . ', ' . $tglLahirTampil }}" readonly></div>
                        <div class="kb-field" style="margin-top:6px"><label>Umur</label><input type="text" value="{{ $umurTampil }}" readonly></div>
                        <div class="kb-field" style="margin-top:6px"><label>No Hp</label><input type="text" value="{{ data_get($pasien, 'no_hp') ?? '-' }}" readonly></div>
                    </div>
                </div>
            @else
                <div class="kb-kosong">Data pasien tidak ditemukan.</div>
            @endif
        </div>

        {{-- ===== TAB ===== --}}
        <div class="kb-tabs" role="tablist">
            <button type="button" class="kb-tab aktif" data-tab="assesmen" role="tab"><i class="fa-solid fa-file-pen"></i> Assesment</button>
            <button type="button" class="kb-tab" data-tab="radiologi" role="tab"><i class="fa-solid fa-x-ray"></i> Radiologi</button>
            <button type="button" class="kb-tab" data-tab="consent" id="tabConsentBtn" role="tab"><i class="fa-solid fa-file-signature"></i> <span id="tabConsentLabel">{{ $sudahConsent ? '✔ ' : '' }}General Consent</span></button>
            <button type="button" class="kb-tab {{ $sudahConsent ? '' : 'terkunci' }}" data-tab="resume" id="tabResumeBtn" role="tab"><i class="fa-solid fa-file-lines"></i> Resume Medis</button>
        </div>

        {{-- Simpan dan Rujuk dikirim lewat JavaScript (JSON), sama seperti Obgyn / Syaraf --}}
        <div class="kb-form" id="formAssesmen">

            {{-- ===== TAB ASSESMEN ===== --}}
            <div class="kb-pane aktif" id="tab-assesmen">

                {{-- TTV --}}
                <div class="kb-ttv">
                    <div class="kb-ttv-item"><label for="ttv_td">TD</label><input type="text" id="ttv_td" name="ttv_td" data-tekanan-darah inputmode="text" autocomplete="off" placeholder="mis. 120/80" {{ $ro($bisaTtv) }} value="{{ old('ttv_td', $nilaiTtv['ttv_td']) }}"><small>mmHg</small></div>
                    <div class="kb-ttv-item"><label for="ttv_hr">HR</label><input type="text" id="ttv_hr" name="ttv_hr" {{ $ro($bisaTtv) }} value="{{ old('ttv_hr', $nilaiTtv['ttv_hr']) }}"><small>x/menit</small></div>
                    <div class="kb-ttv-item"><label for="ttv_spo2">SpO2</label><input type="text" id="ttv_spo2" name="ttv_spo2" {{ $ro($bisaTtv) }} value="{{ old('ttv_spo2', $nilaiTtv['ttv_spo2']) }}"><small>%</small></div>

                    <div class="kb-ttv-item"><label for="ttv_suhu">Suhu</label><input type="text" id="ttv_suhu" name="ttv_suhu" {{ $ro($bisaTtv) }} value="{{ old('ttv_suhu', $nilaiTtv['ttv_suhu']) }}"><small>C</small></div>
                    <div class="kb-ttv-item"><label for="ttv_rr">RR</label><input type="text" id="ttv_rr" name="ttv_rr" {{ $ro($bisaTtv) }} value="{{ old('ttv_rr', $nilaiTtv['ttv_rr']) }}"><small>x/menit</small></div>
                    <div class="kb-ttv-item"><label for="ttv_lainnya">Lainnya</label><input type="text" id="ttv_lainnya" name="ttv_lainnya" {{ $ro($bisaTtv) }} value="{{ old('ttv_lainnya') }}"></div>

                    <div class="kb-ttv-cek"><input type="checkbox" id="chkVital" title="Centang untuk memasukkan TTV ke Objective" onchange="toggleVitalKeObjektif(this)"></div>
                </div>

                <h3 class="kb-judul-soap">SOAP</h3>

                {{-- S, O, A --}}
                @foreach ($soap as $huruf => $items)
                    <div class="kb-soap" data-soap="{{ $huruf }}">
                        <div class="kb-badge">{{ $huruf }}</div>
                        <div class="kb-soap-card">
                            @foreach ($items as $nama => $label)
                                <div class="kb-row">
                                    <label for="{{ $nama }}">{{ $loop->iteration }}. {{ $label }}</label>
                                    <textarea class="kb-input" rows="1" id="{{ $nama }}" name="{{ $nama }}"
                                              @if ($kolomDb[$nama]) data-kolom="{{ $kolomDb[$nama] }}" @endif
                                              {{ $ro($boleh[$huruf]) }}>{{ $isiSoap($nama) }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- P --}}
                <div class="kb-soap" data-soap="P">
                    <div class="kb-badge">P</div>
                    <div class="kb-soap-card">
                        @foreach ($nonFarmakologis as $nama => $label)
                            <div class="kb-row">
                                <label for="{{ $nama }}">{{ $label }}</label>
                                <textarea class="kb-input" rows="2" id="{{ $nama }}" name="{{ $nama }}" data-kolom="{{ $kolomDb[$nama] }}" placeholder="{{ ucfirst(strtolower($label)) }}..." {{ $ro($bisaAP) }}>{{ $isiSoap($nama) }}</textarea>
                            </div>
                        @endforeach

                        <div class="kb-row">
                            <label for="p_resep_obat">Resep Obat</label>
                            <textarea class="kb-input" rows="3" id="p_resep_obat" name="p_resep_obat" data-kolom="resep_obat" placeholder="Resep obat..." {{ $ro($bisaAP) }}>{{ $isiSoap('p_resep_obat') }}</textarea>
                        </div>

                        {{-- Cetak (kiri) | Rujuk + Simpan (kanan), tepat di bawah Resep Obat --}}
                        <div class="kb-row">
                            <label>&nbsp;</label>
                            <div class="kb-plan-aksi">
                                <button type="button" class="kb-btn kb-btn-netral" onclick="cetakResep()">
                                    <i class="fa-solid fa-print"></i> Cetak
                                </button>

                                <div class="kb-plan-kanan">
                                    @if ($bisaRujuk)
                                        <button type="button" class="kb-btn" onclick="rujukPasien()">
                                            <i class="fa-solid fa-right-from-bracket"></i> Rujuk
                                        </button>
                                    @endif
                                    @if ($bisaSimpan)
                                        <button type="button" class="kb-btn simpan" onclick="simpanKunjunganBaru()">
                                            <i class="fa-solid fa-floppy-disk"></i> Simpan
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kode ICD --}}
                <div class="kb-icd">
                    <h3 class="kb-judul-soap" style="margin-top:4px">Kode ICD</h3>
                    <div class="kb-icd-grid">
                        <div>
                            <div class="kb-icd-label">Penyakit</div>
                            <div class="kb-icd-baris" {!! $bisaIcd ? '' : 'style="display:none"' !!}>
                                <div class="kb-search-box">
                                    <input type="text" class="kb-icd-input" id="cariPenyakit" placeholder="Cari kode / nama penyakit ..." autocomplete="off"
                                           oninput="cariItem('penyakit')" onfocus="cariItem('penyakit')"
                                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); tambahDiagnosa('penyakit'); }">
                                    <div class="kb-dropdown" id="dropdownPenyakit"></div>
                                </div>
                                <div class="kb-simbol">
                                    <button type="button" data-simbol="†" title="Dagger" onclick="ubahSimbol(this)">&dagger;</button>
                                    <button type="button" data-simbol="*" title="Asterisk" onclick="ubahSimbol(this)">&lowast;</button>
                                </div>
                                <i class="fa-solid fa-check kb-centang" id="checkPenyakit" title="Tambahkan penyakit ke daftar" onclick="tambahDiagnosa('penyakit')"></i>
                            </div>
                            <div class="kb-diagnosa-list" id="listPenyakit"></div>
                        </div>

                        <div>
                            <div class="kb-icd-label">Tindakan</div>
                            <div class="kb-icd-baris" {!! $bisaIcd ? '' : 'style="display:none"' !!}>
                                <div class="kb-search-box">
                                    <input type="text" class="kb-icd-input" id="cariTindakan" placeholder="Cari kode / nama tindakan ..." autocomplete="off"
                                           oninput="cariItem('tindakan')" onfocus="cariItem('tindakan')"
                                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); tambahDiagnosa('tindakan'); }">
                                    <div class="kb-dropdown" id="dropdownTindakan"></div>
                                </div>
                                <i class="fa-solid fa-check kb-centang" id="checkTindakan" title="Tambahkan tindakan ke daftar" onclick="tambahDiagnosa('tindakan')"></i>
                            </div>
                            <div class="kb-diagnosa-list" id="listTindakan"></div>
                        </div>
                    </div>
                </div>

                                @include('partials.info-koding', [
                    'poli' => 'jantung',
                    'idPendaftaran' => $id_pendaftaran,
                ])
                
                {{-- Bawah: hanya Simpan (Rujuk sudah pindah ke bawah SOAP) --}}
                <div class="kb-aksi">
                    @if ($bisaSimpan)
                        <button type="button" class="kb-btn simpan" onclick="simpanKunjunganBaru()"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                    @endif
                </div>
            </div>

            {{-- ===== TAB RADIOLOGI (hanya untuk dilihat, sama dengan Obgyn / Syaraf) ===== --}}
            <div class="kb-pane" id="tab-radiologi">
                <div class="rd-card">
                    <div class="rd-title">Form Pemeriksaan</div>
                    @if ($radDiubah)
                        <div class="notif-rad-diubah" style="margin-bottom:12px;padding:10px 14px;border-radius:6px;background:#fff3cd;border:1px solid #f0c36d;color:#7a5200;font-size:13px">
                            Hasil radiologi ini diperbarui oleh Radiologi pada {{ $radDiubah }}.
                        </div>
                    @endif
                    <div class="rd-note">Halaman ini hanya untuk melihat hasil radiologi.</div>
                    <div class="rd-sub rd-sub-first">Ceklist Periksa Radiologi</div>

                    <div class="rd-grid">
                        @foreach ($radiologiOptions as $opt)
                            <label class="rd-item">
                                <input type="checkbox" disabled {{ in_array($opt, $radPemeriksaan) ? 'checked' : '' }}> {{ $opt }}
                            </label>
                        @endforeach
                        <label class="rd-item rd-lainnya">
                            <input type="checkbox" disabled {{ $radLainnya !== '' ? 'checked' : '' }}> Lainnya
                            <input type="text" value="{{ $radLainnya }}" placeholder="-" readonly disabled>
                        </label>
                    </div>

                    <div class="rd-sub">Scan Hasil</div>
                    <div class="rd-upload">
                        @if ($radFile)
                            @php
                                $radDataUrl = str_starts_with($radFile, 'data:');
                                $radGambar  = preg_match('/^data:image\/|\.(jpe?g|png)$/i', $radFile);
                                $radPdf     = preg_match('/^data:application\/pdf|\.pdf$/i', $radFile);
                            @endphp
                            @if ($radGambar)
                                <img src="{{ $radFile }}" alt="Scan hasil radiologi" class="rd-scan-img">
                            @elseif ($radPdf)
                                <embed src="{{ $radFile }}" type="application/pdf" style="width:100%;height:420px;margin-bottom:10px;border-radius:6px">
                            @endif
                            <a href="{{ $radFile }}" class="rd-scan-link"
                               @if ($radDataUrl) download="scan-radiologi-{{ $noRm }}{{ $radPdf ? '.pdf' : '.png' }}" @else target="_blank" rel="noopener" @endif>
                                <i class="fa-solid fa-download"></i> {{ $radDataUrl ? 'Unduh scan hasil' : 'Buka scan hasil' }}
                            </a>
                        @else
                            Belum ada scan hasil.
                        @endif
                    </div>

                    <div class="rd-sub">Hasil Pemeriksaan Radiologi</div>
                    <textarea class="rd-hasil" rows="5" readonly placeholder="Belum ada hasil pemeriksaan radiologi.">{{ $radHasil }}</textarea>
                </div>
            </div>
        </div>

        {{-- ===== TAB GENERAL CONSENT (formulir langsung tampil, sama dengan Obgyn / Syaraf) ===== --}}
        <div class="kb-pane" id="tab-consent">
            <script>
                window.GC_URL_SIMPAN     = @json($rute('poli.jantung.general-consent.simpan'));
                window.GC_CSRF           = @json(csrf_token());
                window.GC_ID_PENDAFTARAN = @json($id_pendaftaran);
                window.GC_DATA_PASIEN    = @json($gcData);
                window.GC_SUDAH_ADA      = @json($sudahConsent);
            </script>

            <p id="gcStatusTeks" style="margin:0 0 10px;font-size:12px;">
                @if ($sudahConsent)
                    <span style="color:#198754;font-weight:600;">✔ Sudah diisi</span>
                    @if (!empty($generalConsent->tanggal))
                        pada {{ $generalConsent->tanggal }} pukul {{ $generalConsent->jam ?? '-' }}
                        oleh {{ $generalConsent->nama_penandatangan ?? '-' }}.
                    @else
                        pada kunjungan ini.
                    @endif
                @endif
            </p>

            @include('pendaftaran.partials.general-consent', ['inline' => true])
        </div>

        {{-- ===== TAB RESUME MEDIS (tampilan & pola fungsi sama dengan Poli Obgyn) ===== --}}
        <div class="kb-pane" id="tab-resume">
            <div class="rm-wrap">

                {{-- ALAMAT, KUNJUNGAN, PENANGGUNG JAWAB --}}
                <div class="rm-top">
                    <div class="rm-top-col">
                        <div class="rm-line rm-start">
                            <label for="rmAlamat">Alamat</label>
                            <textarea id="rmAlamat" class="rm-input" rows="2">{{ $identitas['alamat'] }}</textarea>
                        </div>

                        <div class="rm-line">
                            <span></span>
                            <div class="rm-split">
                                <input type="text" id="rmKelurahan" class="rm-input" placeholder="Kelurahan / Desa" value="{{ $identitas['kelurahan'] }}">
                                <input type="text" id="rmKecamatan" class="rm-input" placeholder="Kecamatan" value="{{ $identitas['kecamatan'] }}">
                            </div>
                        </div>

                        <div class="rm-line">
                            <span></span>
                            <div class="rm-split">
                                <input type="text" id="rmKota" class="rm-input" placeholder="Kota / Kabupaten" value="{{ $identitas['kota'] }}">
                                <input type="text" id="rmProvinsi" class="rm-input" placeholder="Provinsi" value="{{ $identitas['provinsi'] }}">
                            </div>
                        </div>

                        <div class="rm-line">
                            <label for="rmKodePos">Kode Pos</label>
                            <input type="text" id="rmKodePos" class="rm-input" inputmode="numeric" maxlength="5" value="{{ $identitas['kode_pos'] }}">
                        </div>

                        <div class="rm-line">
                            <label for="rmPembayaran">Pembayaran</label>
                            <input type="text" id="rmPembayaran" class="rm-input" placeholder="mis. BPJS / Umum" value="{{ $identitas['pembayaran'] }}">
                        </div>
                    </div>

                    <div class="rm-top-col">
                        <div class="rm-line rm-tgl">
                            <label for="rmTglKunjungan">Tgl. / Jam Masuk</label>
                            <input type="datetime-local" id="rmTglKunjungan" class="rm-input" title="Waktu pasien mendaftar" value="{{ $nilaiMasuk }}">
                        </div>

                        <div class="rm-line rm-tgl">
                            <label for="rmTglKeluar">Tgl. / Jam Keluar</label>
                            <input type="datetime-local" id="rmTglKeluar" class="rm-input" title="Waktu pasien selesai dilayani" value="{{ $nilaiKeluar }}">
                        </div>

                        <div class="rm-pj">
                            <div class="rm-pj-judul">Penanggung Jawab</div>

                            <div class="rm-pj-grid">
                                <label for="rmPjNama">Nama</label>
                                <input type="text" id="rmPjNama" class="rm-input" value="{{ $pjNama }}">

                                <label for="rmPjHubungan">Hubungan</label>
                                <input type="text" id="rmPjHubungan" class="rm-input" value="{{ $pjHubungan }}">

                                <label for="rmPjJk">Jenis Kelamin</label>
                                <select id="rmPjJk" class="rm-input">
                                    <option value=""></option>
                                    <option value="Laki-laki" {{ $pjJk === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="Perempuan" {{ $pjJk === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                                </select>

                                <label for="rmPjHp">No. HP</label>
                                <input type="text" id="rmPjHp" class="rm-input" inputmode="tel" value="{{ $pjHp }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- RINGKASAN KLINIS & PENATALAKSANAAN --}}
                <div class="rm-bar">Ringkasan Klinis &amp; Penatalaksanaan</div>

                <div class="rm-cols">
                    {{-- KOLOM KIRI --}}
                    <div class="rm-col">
                        @foreach ($rmKiri as [$id, $label, $placeholder])
                            <div class="rm-blok rm-grow">
                                <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                                <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}">{{ $id === 'rmPenunjang' ? $penunjangDefault : '' }}</textarea>
                            </div>
                        @endforeach
                    </div>

                    {{-- KOLOM KANAN --}}
                    <div class="rm-col">
                        @foreach ($rmKanan as [$id, $label, $placeholder])
                            <div class="rm-blok rm-grow">
                                <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                                <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}"></textarea>
                            </div>
                        @endforeach

                        <div class="rm-blok">
                            <div class="rm-lbl">Edukasi</div>

                            <div class="rm-cek">
                                @foreach ($rmEdukasi as $opt)
                                    <label>
                                        <input type="checkbox" name="rm_edukasi[]" value="{{ $opt }}">
                                        {{ $opt }}
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @foreach ($rmSelect as [$id, $label, $placeholder, $opsi])
                            <div class="rm-blok">
                                <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                                <select id="{{ $id }}" class="rm-input">
                                    <option value="" disabled selected>{{ $placeholder }}</option>
                                    @foreach ($opsi as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- TANDA TANGAN DPJP, TANGGAL, JAM, TOMBOL --}}
                <div class="rm-footer">
                    <div class="rm-ttd">
                        <div class="rm-ttd-label">Tanda tangan DPJP</div>
                        <div class="rm-ttd-area" role="button" tabindex="0"
                             onclick="bukaModalTtdDpjp()"
                             onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaModalTtdDpjp(); }"
                             aria-label="Klik untuk membubuhkan tanda tangan DPJP">
                            <img id="ttdDpjpPreview" class="rm-ttd-preview" alt="Pratinjau tanda tangan DPJP" hidden>
                        </div>
                        <div class="rm-ttd-nama" id="rmTtdNama" data-ada="{{ $namaDpjp !== '' ? '1' : '' }}">{{ $namaDpjp !== '' ? $namaDpjp : '(Nama dokter belum diatur)' }}</div>
                        <button type="button" class="rm-ttd-hapus" onclick="hapusTtdDpjpTersimpan()">Hapus tanda tangan</button>
                    </div>

                    <div class="rm-waktu">
                        <label for="rmTglTtd">Tanggal</label>
                        <input type="date" id="rmTglTtd" class="rm-input">
                    </div>

                    <div class="rm-waktu">
                        <label for="rmJamTtd">Jam</label>
                        <input type="time" id="rmJamTtd" class="rm-input">
                    </div>

                    <div class="rm-btns">
                        @if ($bolehSimpanResume)
                            <button type="button" class="kb-btn simpan" id="btnSimpanResume" onclick="simpanResumeMedis()">
                                <i class="fa-solid fa-floppy-disk"></i> Simpan
                            </button>
                        @endif

                        <button type="button" class="kb-btn simpan" onclick="cetakResumeMedis()">
                            <i class="fa-solid fa-print"></i> Cetak
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== POPUP TANDA TANGAN DPJP ===== --}}
        <div class="rm-ttd-modal-overlay" id="rmTtdModal" role="dialog" aria-modal="true" aria-labelledby="rmTtdModalJudul">
            <div class="rm-ttd-modal">
                <div class="rm-ttd-modal-head">
                    <span id="rmTtdModalJudul">Tanda Tangan DPJP</span>
                    <button type="button" class="rm-ttd-modal-close" onclick="tutupModalTtdDpjp()" aria-label="Tutup">&times;</button>
                </div>
                <div class="rm-ttd-modal-body">
                    <p>Silakan bubuhkan tanda tangan pada area di bawah ini.</p>
                    <div class="rm-ttd-canvas-wrap">
                        <canvas id="ttdDpjp" class="rm-ttd-canvas" width="560" height="260"></canvas>
                    </div>
                    <div class="rm-ttd-modal-actions">
                        <button type="button" class="rm-ttd-btn-hapus" onclick="hapusTtdDpjp()">Hapus</button>
                        <button type="button" class="rm-ttd-btn-batal" onclick="tutupModalTtdDpjp()">Batal</button>
                        <button type="button" class="rm-ttd-btn-simpan" onclick="simpanTtdDpjp()">Simpan</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== FORM RUJUKAN (muncul saat tombol Rujuk diklik, sama dengan Obgyn / Syaraf) ===== --}}
        @if ($bisaRujuk)
        <div id="view-rujukan">
            <div class="rj-box">
                <div class="rj-back">
                    <button type="button" onclick="tutupRujukan()" aria-label="Kembali"><i class="fa-solid fa-arrow-left"></i></button>
                </div>
                <div class="rj-body">
                    <div class="rj-grid">
                        <div class="rj-field">
                            <label>Poli Asal</label>
                            <input type="text" id="rjPoliAsal" value="Poli Jantung" readonly>
                        </div>
                        <div class="rj-field">
                            <label for="rjTujuan">Tujuan</label>
                            <select id="rjTujuan">
                                <option value="">-- Pilih Poli --</option>
                                <option value="obgyn">Poli Obgyn</option>
                                <option value="saraf">Poli Syaraf</option>
                                <option value="jiwa">Poli Jiwa</option>
                                <option value="radiologi">Radiologi</option>
                            </select>
                        </div>
                        <div class="rj-field">
                            <label for="rjDokter">Dokter Pengirim</label>
                            <input type="text" id="rjDokter" value="{{ $dokterPengirim ?? (auth()->user()->name ?? 'Dokter Poli Jantung') }}" readonly>
                        </div>
                        <div class="rj-field">
                            <label for="rjTanggal">Tanggal Rujuk</label>
                            <input type="date" id="rjTanggal">
                        </div>
                    </div>
                </div>
            </div>

            <div class="rj-box">
                <div class="rj-title">Data Pasien</div>
                <div class="rj-body">
                    <div class="rj-grid">
                        <div class="rj-field"><label>No RM</label><input type="text" value="{{ $noRm ?? '-' }}" readonly></div>
                        <div class="rj-field"><label>Tempat, Tgl Lahir</label><input type="text" value="{{ (data_get($pasien, 'tempat_lahir') ?? '-') . ', ' . $tglLahirTampil }}" readonly></div>
                        <div class="rj-field"><label>Nama</label><input type="text" value="{{ $namaPasien }}" readonly></div>
                        <div class="rj-field"><label>Umur</label><input type="text" value="{{ $umurTampil }}" readonly></div>
                        <div class="rj-field"><label>Jenis Kelamin</label><input type="text" value="{{ $jenisKelamin }}" readonly></div>
                        <div class="rj-field"><label>No Hp</label><input type="text" value="{{ data_get($pasien, 'no_hp') ?? '-' }}" readonly></div>
                    </div>

                    <div class="rj-grid rj-grid-mt">
                        <div>
                            <div class="rj-field rj-mb">
                                <label for="rjDiagnosa">Diagnosa</label>
                                <input type="text" id="rjDiagnosa" autocomplete="off" readonly>
                            </div>
                            <div class="rj-field rj-top">
                                <label for="rjAlasan">Alasan Rujuk</label>
                                <textarea id="rjAlasan"></textarea>
                            </div>
                        </div>

                        <div>
                            <div class="rj-cek-title">Checklist Periksa Radiologi</div>
                            @foreach (['Foto Thoraks', 'USG Abdomen', 'CT Scan', 'MRI', 'Rontgen'] as $opt)
                                <label class="rj-cek-item">
                                    <input type="checkbox" name="rujuk_radiologi[]" value="{{ $opt }}"> {{ $opt }}
                                </label>
                            @endforeach
                            <label class="rj-cek-item">
                                <input type="checkbox" id="rjCekLainnya" name="rujuk_radiologi[]" value="Lainnya"> Lainnya
                                <input type="text" id="rjLainnya" placeholder="(tuliskan)" autocomplete="off">
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rj-actions">
                <button type="button" class="rj-kirim" onclick="kirimRujukan()">KIRIM RUJUKAN</button>
            </div>
        </div>
        @endif
    </div>

    <script>
        // =========================================================
        // KONFIGURASI
        // =========================================================
        const NO_RM_PASIEN   = @json($noRm);
        const NAMA_PASIEN    = @json($namaPasien);
        const ID_PENDAFTARAN = @json($id_pendaftaran);
        const CSRF_TOKEN     = @json(csrf_token());

        const URL_SIMPAN_TTV      = @json($rute('poli.jantung.ttv.store'));
        const URL_SIMPAN_ASSESMEN = @json($rute('poli.jantung.assesmen.store'));
        const URL_UPDATE_STATUS   = @json($rute('poli.jantung.status-periksa', ['id' => '__ID__']) ?? url('/poli/jantung/status-periksa/__ID__'));
        const URL_SETELAH_SIMPAN  = @json($rute('poli.jantung') ?? ($noRm ? $rute('poli.jantung.riwayat', $noRm) : null));

        const URL_KIRIM_RUJUKAN   = @json($rute('poli.jantung.rujukan'));

        const BOLEH_TTV = @json($bisaTtv);
        const BOLEH_SO  = @json($bisaSO);
        const BOLEH_AP  = @json($bisaAP);
        const BOLEH_ICD = @json($bisaIcd);

        // Resume Medis
        const BOLEH_RESUME       = @json($bolehResume);
        const URL_SIMPAN_RESUME  = @json($urlSimpanResume);
        const RESUME_TERSIMPAN   = @json($resumeSesi);
        const NAMA_DPJP          = @json($namaDpjp);

        // General Consent: Resume Medis terkunci sampai consent kunjungan ini tersimpan
        let SUDAH_CONSENT = @json($sudahConsent);

        // Dipanggil formulir General Consent setelah berhasil tersimpan di server
        window.gcSetelahSimpan = function () {
            SUDAH_CONSENT = true;
            window.GC_SUDAH_ADA = true;

            // Tgl./Jam Masuk Resume Medis = saat General Consent baru saja disimpan
            const masuk = document.getElementById('rmTglKunjungan');
            if (masuk) masuk.value = formatDateTimeLokal(new Date());

            document.getElementById('tabResumeBtn')?.classList.remove('terkunci');

            const label = document.getElementById('tabConsentLabel');
            if (label) label.textContent = '✔ General Consent';

            const status = document.getElementById('gcStatusTeks');
            if (status) status.innerHTML = '<span style="color:#198754;font-weight:600;">✔ Sudah diisi</span> pada kunjungan ini.';

            // Consent tersimpan: Resume Medis langsung terbuka
            document.getElementById('tabResumeBtn')?.click();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        // ----- Pindah tab -----
        document.querySelectorAll('.kb-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                if (tab.dataset.tab === 'resume' && !SUDAH_CONSENT) {
                    alert('Isi General Consent terlebih dahulu sebelum membuka Resume Medis.');
                    return;
                }

                // Segarkan isi resume setiap kali tabnya dibuka (sama dengan Obgyn)
                if (tab.dataset.tab === 'resume') isiResumeOtomatis();

                document.querySelectorAll('.kb-tab').forEach(function (t) { t.classList.remove('aktif'); });
                document.querySelectorAll('.kb-pane').forEach(function (p) { p.classList.remove('aktif'); });
                tab.classList.add('aktif');
                document.getElementById('tab-' + tab.dataset.tab).classList.add('aktif');
            });
        });

        // ----- Textarea otomatis membesar -----
        function sesuaikanTinggi(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight + 2, 200) + 'px';
            el.style.overflowY = el.scrollHeight > 200 ? 'auto' : 'hidden';
        }
        document.querySelectorAll('textarea.kb-input').forEach(function (el) {
            sesuaikanTinggi(el);
            el.addEventListener('input', function () { sesuaikanTinggi(el); });
        });

        // ----- Tekanan darah: hanya angka dan satu garis miring (mis. 120/80) -----
        function bersihkanTekananDarah(teks) {
            const bersih = teks.replace(/[^0-9\/]/g, '').replace(/^\/+/, '');
            const [sistol, ...sisa] = bersih.split('/');
            const hasil = sistol.slice(0, 3);
            return sisa.length ? hasil + '/' + sisa.join('').slice(0, 3) : hasil;
        }

        document.addEventListener('input', function (e) {
            const el = e.target;
            if (!el.matches('[data-tekanan-darah]')) return;

            const asli = el.value;
            const hasil = bersihkanTekananDarah(asli);
            if (hasil === asli) return;

            const kursor = bersihkanTekananDarah(asli.slice(0, el.selectionStart)).length;
            el.value = hasil;
            el.setSelectionRange(kursor, kursor);
        }, true);

        // =========================================================
        // TTV -> Objective (Pemeriksaan tanda vital)
        // =========================================================
        const TTV_LABEL = [
            ['ttv_td', 'TD', 'mmHg'],
            ['ttv_hr', 'HR', 'x/menit'],
            ['ttv_spo2', 'SpO2', '%'],
            ['ttv_suhu', 'Suhu', '°C'],
            ['ttv_rr', 'RR', 'x/menit'],
            ['ttv_lainnya', 'Lainnya', '']
        ];

        function teksVital() {
            return TTV_LABEL.map(function ([id, label, unit]) {
                const v = (document.getElementById(id)?.value ?? '').trim();
                return v ? label + ': ' + v + (unit ? ' ' + unit : '') : '';
            }).filter(Boolean).join(', ');
        }

        function isiKolomVital(teks) {
            const kolom = document.getElementById('o_tanda_vital');
            if (!kolom) return;
            kolom.value = teks;
            sesuaikanTinggi(kolom);
        }

        function toggleVitalKeObjektif(cb) {
            if (!cb.checked) { isiKolomVital(''); return; }

            const teks = teksVital();
            if (!teks) {
                alert('Isi minimal satu tanda vital terlebih dahulu.');
                cb.checked = false;
                return;
            }
            isiKolomVital(teks);
        }

        // Selama dicentang, teks di Objective ikut berubah saat TTV diubah
        document.addEventListener('input', function (e) {
            if (!e.target.id || !e.target.id.startsWith('ttv_')) return;
            const cb = document.getElementById('chkVital');
            if (cb && cb.checked) isiKolomVital(teksVital());
        });

        // TTV yang sudah tersimpan langsung tampil di Objective saat halaman dibuka
        (function () {
            const teks = teksVital();
            const kolom = document.getElementById('o_tanda_vital');
            if (teks && kolom && kolom.value.trim() === '') {
                isiKolomVital(teks);
                const cb = document.getElementById('chkVital');
                if (cb) cb.checked = true;
            }
        })();

        // =========================================================
        // KODE ICD DARI DATABASE
        // =========================================================
        const URL_CARI = "{{ url('/cari-kode') }}";

        const konfig = {
            penyakit: { input: 'cariPenyakit', dropdown: 'dropdownPenyakit', icon: 'checkPenyakit', list: 'listPenyakit', name: 'penyakit_id[]' },
            tindakan: { input: 'cariTindakan', dropdown: 'dropdownTindakan', icon: 'checkTindakan', list: 'listTindakan', name: 'tindakan_id[]' },
        };
        const pilihan = { penyakit: null, tindakan: null };
        const diagnosaTerpilih = {
            penyakit: @json($diagnosisJson),   // [{id, kode, nama, simbol}]
            tindakan: @json($tindakanJson)     // [{id, kode, nama}]
        };
        const timerCari = {}, urutanCari = { penyakit: 0, tindakan: 0 };

        if (!BOLEH_ICD) {
            const css = document.createElement('style');
            css.textContent = '.kb-aksi-hapus{display:none !important;}';
            document.head.appendChild(css);
        }

        function sembunyiDropdown() {
            ['dropdownPenyakit', 'dropdownTindakan'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
        }
        function posisiDropdown(dd) {
            const input = dd.closest('.kb-search-box')?.querySelector('input');
            if (!input) return;
            const r = input.getBoundingClientRect();
            dd.style.left = r.left + 'px';
            dd.style.top = (r.bottom + 2) + 'px';
            dd.style.width = r.width + 'px';
        }
        window.addEventListener('scroll', function (e) {
            if (e.target.closest && e.target.closest('.kb-dropdown')) return;
            sembunyiDropdown();
        }, true);
        window.addEventListener('resize', sembunyiDropdown);
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.kb-search-box')) sembunyiDropdown();
        });

        function simbolTerpilih() {
            return document.querySelector('.kb-simbol button.aktif')?.dataset.simbol || '';
        }
        function resetSimbol() {
            document.querySelectorAll('.kb-simbol button').forEach(b => b.classList.remove('aktif'));
        }
        function teksInputPenyakit(item) { return item.kode + simbolTerpilih() + ' — ' + item.nama; }
        function ubahSimbol(btn) {
            const aktifkan = !btn.classList.contains('aktif');
            resetSimbol();
            if (aktifkan) btn.classList.add('aktif');
            if (pilihan.penyakit) document.getElementById('cariPenyakit').value = teksInputPenyakit(pilihan.penyakit);
            document.getElementById('cariPenyakit')?.focus();
        }

        function updateCentang(jenis) {
            document.getElementById(konfig[jenis].icon)?.classList.toggle('tampil', pilihan[jenis] !== null);
        }
        function teksTerpilih(jenis) {
            const item = pilihan[jenis];
            if (!item) return null;
            return jenis === 'penyakit' ? teksInputPenyakit(item) : item.kode + ' — ' + item.nama;
        }

        function cariItem(jenis) {
            const k = konfig[jenis];
            const input = document.getElementById(k.input);
            const dropdown = document.getElementById(k.dropdown);
            if (!input || !dropdown) return;

            const keyword = input.value.trim();
            if (pilihan[jenis] && input.value === teksTerpilih(jenis)) return;

            pilihan[jenis] = null;
            updateCentang(jenis);
            clearTimeout(timerCari[jenis]);

            if (keyword.length < 2) {
                tampilPesan(dropdown, keyword === '' ? null : 'Ketik minimal 2 karakter');
                return;
            }

            timerCari[jenis] = setTimeout(async function () {
                const nomor = ++urutanCari[jenis];
                try {
                    const res = await fetch(URL_CARI + '/' + jenis + '?q=' + encodeURIComponent(keyword), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (nomor !== urutanCari[jenis]) return;
                    renderDropdown(jenis, data);
                } catch (e) {
                    console.error('Pencarian kode ICD gagal:', e);
                    if (nomor !== urutanCari[jenis]) return;
                    tampilPesan(dropdown, 'Gagal memuat data (' + (e.message || 'error') + ')');
                }
            }, 250);
        }

        function tampilPesan(dropdown, teks) {
            dropdown.innerHTML = '';
            if (teks === null) { dropdown.style.display = 'none'; return; }
            const div = document.createElement('div');
            div.className = 'kb-dropdown-item kb-dropdown-empty';
            div.textContent = teks;
            dropdown.appendChild(div);
            dropdown.style.display = 'block';
            posisiDropdown(dropdown);
        }

        function renderDropdown(jenis, data) {
            const dropdown = document.getElementById(konfig[jenis].dropdown);
            if (!Array.isArray(data) || !data.length) { tampilPesan(dropdown, 'Tidak ditemukan'); return; }

            dropdown.innerHTML = '';
            data.forEach(function (item) {
                const div = document.createElement('div');
                div.className = 'kb-dropdown-item';
                const kode = document.createElement('b');
                kode.textContent = item.kode ?? '';
                div.appendChild(kode);
                div.appendChild(document.createTextNode(' — ' + (item.nama ?? '')));
                div.addEventListener('mousedown', function (e) { e.preventDefault(); pilihItem(jenis, item); });
                dropdown.appendChild(div);
            });
            dropdown.style.display = 'block';
            posisiDropdown(dropdown);
        }

        function pilihItem(jenis, item) {
            const k = konfig[jenis];
            pilihan[jenis] = item;
            document.getElementById(k.input).value = jenis === 'penyakit'
                ? teksInputPenyakit(item) : item.kode + ' — ' + item.nama;
            document.getElementById(k.dropdown).style.display = 'none';
            updateCentang(jenis);
        }

        function tambahDiagnosa(jenis) {
            const k = konfig[jenis];
            const item = pilihan[jenis];

            if (!item) { alert('Pilih ' + jenis + ' dari daftar yang muncul terlebih dahulu.'); return; }

            if (diagnosaTerpilih[jenis].some(d => String(d.id) === String(item.id))) {
                alert('Item ini sudah ada di daftar.');
            } else {
                diagnosaTerpilih[jenis].push(jenis === 'penyakit'
                    ? Object.assign({}, item, { simbol: simbolTerpilih() }) : item);
            }

            pilihan[jenis] = null;
            document.getElementById(k.input).value = '';
            document.getElementById(k.dropdown).style.display = 'none';
            if (jenis === 'penyakit') resetSimbol();
            updateCentang(jenis);
            renderDiagnosa(jenis);
        }

        function hapusDiagnosa(jenis, id) {
            diagnosaTerpilih[jenis] = diagnosaTerpilih[jenis].filter(d => String(d.id) !== String(id));
            renderDiagnosa(jenis);
        }

        function renderDiagnosa(jenis) {
            const k = konfig[jenis];
            const list = document.getElementById(k.list);
            if (!list) return;
            list.innerHTML = '';

            diagnosaTerpilih[jenis].forEach(function (item, index) {
                const baris = document.createElement('div');
                baris.className = 'kb-diagnosa-item';

                const teks = document.createElement('span');
                const kode = document.createElement('b');
                kode.textContent = (item.kode ?? '') + (item.simbol || '');
                teks.appendChild(kode);
                teks.appendChild(document.createTextNode(' — ' + (item.nama ?? '')));

                if (jenis === 'penyakit') {
                    const badge = document.createElement('span');
                    badge.className = 'kb-badge-utama';
                    badge.textContent = index === 0 ? 'Diagnosa Utama' : 'Diagnosa Sekunder';
                    teks.appendChild(badge);
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kb-aksi-hapus';
                btn.title = 'Hapus';
                btn.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
                btn.onclick = function () { hapusDiagnosa(jenis, item.id); };

                baris.appendChild(teks);
                baris.appendChild(btn);
                list.appendChild(baris);
            });
        }

        renderDiagnosa('penyakit');
        renderDiagnosa('tindakan');

        // =========================================================
        // RESUME MEDIS (pola sama dengan Poli Obgyn)
        // =========================================================

        // ----- Tgl./Jam Keluar = saat pasien selesai dilayani -----
        // Format kolom datetime-local: YYYY-MM-DDTHH:mm
        function formatDateTimeLokal(d) {
            const dua = n => String(n).padStart(2, '0');
            return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()) +
                   'T' + dua(d.getHours()) + ':' + dua(d.getMinutes());
        }

        // Selama belum pernah tersimpan dan belum diubah manual, waktu keluar selalu mengikuti
        // waktu sekarang (setiap tab Resume dibuka dan saat Simpan ditekan).
        function perbaruiWaktuKeluar() {
            const el = document.getElementById('rmTglKeluar');
            if (!el) return;

            if (el.value === '' || el.dataset.otomatis === '1') {
                el.value = formatDateTimeLokal(new Date());
                el.dataset.otomatis = '1';
            }
        }

        document.getElementById('rmTglKeluar')?.addEventListener('input', function () {
            // Diubah manual oleh petugas: tidak ditimpa lagi
            this.dataset.otomatis = '';
        });

        // Kolom yang diisi otomatis dari SOAP / Kode ICD. Selama belum diketik
        // manual, isinya ikut diperbarui setiap tab Resume Medis dibuka;
        // setelah diketik, tidak ditimpa lagi.
        //   Assesmen                          <- SOAP bagian S
        //   Pemeriksaan Fisik                 <- SOAP bagian O
        //   Terapi Obat                       <- SOAP bagian P, hanya kolom Resep Obat
        //   Instruksi / Rencana Tindak Lanjut <- SOAP bagian P, hanya kolom Rencana Tindak Lanjut
        //   Dx Utama/Sekunder                 <- SOAP bagian A; bila sudah dikode PMIK, kodenya ditambahkan
        const FIELD_RESUME_OTOMATIS = [
            'rmKeluhan', 'rmFisik', 'rmTerapi', 'rmInstruksi',
            'rmDxUtama', 'rmDxSekunder', 'rmTindakan'
        ];

        FIELD_RESUME_OTOMATIS.forEach(function (id) {
            document.getElementById(id)?.addEventListener('input', function () {
                this.dataset.otomatis = '';
            });
        });

        // id elemen => nama kolom data resume (disimpan lewat ResumeMedisController)
        // Tgl./Jam Masuk dan Keluar tidak ada di sini: nilainya dihitung server (blok @php di atas).
        const PETA_RESUME = {
            rmAlamat: 'alamat',
            rmKelurahan: 'kelurahan',
            rmKecamatan: 'kecamatan',
            rmKota: 'kota',
            rmProvinsi: 'provinsi',
            rmKodePos: 'kode_pos',
            rmPembayaran: 'pembayaran',
            rmPjNama: 'pj_nama',
            rmPjHubungan: 'pj_hubungan',
            rmPjJk: 'pj_jk',
            rmPjHp: 'pj_hp',
            rmKeluhan: 'keluhan',
            rmKesadaran: 'kesadaran',
            rmFisik: 'fisik',
            rmPenunjang: 'penunjang',
            rmDxUtama: 'dx_utama',
            rmDxSekunder: 'dx_sekunder',
            rmTindakan: 'tindakan',
            rmTerapi: 'terapi',
            rmInstruksi: 'instruksi',
            rmPrognosis: 'prognosis',
            rmKondisiKeluar: 'kondisi_keluar',
            rmCaraKeluar: 'cara_keluar',
            rmTglTtd: 'tanggal_ttd',
            rmJamTtd: 'jam_ttd'
        };

        // Status tanda tangan DPJP (popup, sama dengan Poli Syaraf)
        let ttdDpjpTerisi = false;
        let ttdDpjpData = null;
        let ttdDpjpGambar = false;
        let ttdDpjpDihapus = false;

        // Menampilkan nama terang DPJP; nama kosong tidak menimpa nama yang sudah ada
        function setNamaDpjp(nama) {
            const el = document.getElementById('rmTtdNama');
            nama = (nama || '').trim();
            if (!el || !nama) return;

            el.textContent = nama;
            el.dataset.ada = '1';
        }

        function namaDpjpSaatIni() {
            const el = document.getElementById('rmTtdNama');
            return el && el.dataset.ada === '1' ? el.textContent.trim() : '';
        }

        // Pastikan nama terang tampil sejak halaman dibuka
        setNamaDpjp(NAMA_DPJP);

        // Gabungan isi satu bagian SOAP ("Label: isi" per baris), seperti kolom SOAP di Obgyn
        function dariSoap(huruf) {
            return Array.from(document.querySelectorAll('[data-soap="' + huruf + '"] .kb-row'))
                .map(function (row) {
                    const isi = (row.querySelector('textarea')?.value ?? '').trim();
                    if (!isi) return '';

                    const label = (row.querySelector('label')?.textContent ?? '')
                        .replace(/^\s*\d+\.\s*/, '').trim();

                    return label ? label + ': ' + isi : isi;
                })
                .filter(Boolean)
                .join('\n');
        }

        const dariId = id => (document.getElementById(id)?.value ?? '').trim();

        // Kode penyakit disertai tanda † / * bila ada, mis. "A18.0† — Tuberkulosis ..."
        function teksKodeIcd(item) {
            return (item.kode ?? '') + (item.simbol || '') + ' — ' + (item.nama ?? '');
        }

        // Diagnosa dari bagian A; bila sudah dikode, kodenya ditambahkan di belakangnya
        function gabungDx(teksA, daftarKode) {
            const kode = daftarKode.map(teksKodeIcd).join('; ');
            if (kode === '') return teksA;
            return teksA !== '' ? teksA + ' (' + kode + ')' : kode;
        }

        function isiResumeOtomatis() {
            // Waktu keluar mengikuti saat pasien selesai dilayani
            perbaruiWaktuKeluar();

            const isi = function (id, nilai) {
                const el = document.getElementById(id);
                if (!el) return;

                if (el.value.trim() === '' || el.dataset.otomatis === '1') {
                    el.value = nilai;
                    el.dataset.otomatis = nilai ? '1' : '';
                }
            };

            const penyakit = diagnosaTerpilih.penyakit;
            const tindakan = diagnosaTerpilih.tindakan;

            isi('rmKeluhan', dariSoap('S'));
            isi('rmFisik', dariSoap('O'));
            // Terapi Obat: hanya kolom "Resep Obat" di bagian P
            isi('rmTerapi', dariId('p_resep_obat'));
            // Instruksi / Rencana Tindak Lanjut: hanya kolom "Rencana Tindak Lanjut" di bagian P
            isi('rmInstruksi', dariId('p_rencana_lanjut'));
            isi('rmDxUtama', gabungDx(dariId('a_dx_utama'), penyakit.slice(0, 1)));
            isi('rmDxSekunder', gabungDx(dariId('a_dx_sekunder'), penyakit.slice(1)));
            isi('rmTindakan', tindakan.map(teksKodeIcd).join('\n'));
        }

        function kumpulkanResume() {
            isiResumeOtomatis();

            const n = id => (document.getElementById(id)?.value ?? '').trim();

            const edukasi = Array.from(
                document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]:checked')
            ).map(c => c.value);

            return {
                id_pendaftaran: Number(ID_PENDAFTARAN),
                alamat: n('rmAlamat'),
                kelurahan: n('rmKelurahan'),
                kecamatan: n('rmKecamatan'),
                kota: n('rmKota'),
                provinsi: n('rmProvinsi'),
                kode_pos: n('rmKodePos'),
                pembayaran: n('rmPembayaran'),
                tgl_kunjungan: n('rmTglKunjungan') || null,
                tgl_keluar: n('rmTglKeluar') || null,
                pj_nama: n('rmPjNama'),
                pj_hubungan: n('rmPjHubungan'),
                pj_jk: n('rmPjJk'),
                pj_hp: n('rmPjHp'),
                keluhan: n('rmKeluhan'),
                kesadaran: n('rmKesadaran'),
                fisik: n('rmFisik'),
                penunjang: n('rmPenunjang'),
                dx_utama: n('rmDxUtama'),
                dx_sekunder: n('rmDxSekunder'),
                tindakan: n('rmTindakan'),
                terapi: n('rmTerapi'),
                instruksi: n('rmInstruksi'),
                edukasi: edukasi,
                prognosis: n('rmPrognosis'),
                kondisi_keluar: n('rmKondisiKeluar'),
                cara_keluar: n('rmCaraKeluar'),
                snomed: {},
                tanggal_ttd: n('rmTglTtd') || null,
                jam_ttd: n('rmJamTtd') || null,
                ttd_dpjp: ttdDpjpTerisi ? ttdDpjpData : null,
                // Nama terang = dokter penanggung jawab (DPJP) yang dipilih di pendaftaran kunjungan ini
                nama_dpjp: namaDpjpSaatIni() || NAMA_DPJP || null
            };
        }

        // Semua bagian Resume Medis wajib terisi sebelum boleh disimpan.
        // Bila ada bagian yang memang boleh kosong, hapus barisnya dari daftar ini.
        const RESUME_WAJIB = [
            ['rmAlamat', 'Alamat'],
            ['rmKelurahan', 'Kelurahan / Desa'],
            ['rmKecamatan', 'Kecamatan'],
            ['rmKota', 'Kota / Kabupaten'],
            ['rmProvinsi', 'Provinsi'],
            ['rmKodePos', 'Kode Pos'],
            ['rmPembayaran', 'Pembayaran'],
            ['rmTglKunjungan', 'Tgl. / Jam Masuk'],
            ['rmTglKeluar', 'Tgl. / Jam Keluar'],
            ['rmPjNama', 'Penanggung Jawab: Nama'],
            ['rmPjHubungan', 'Penanggung Jawab: Hubungan'],
            ['rmPjJk', 'Penanggung Jawab: Jenis Kelamin'],
            ['rmPjHp', 'Penanggung Jawab: No. HP'],
            ['rmKeluhan', 'Assesmen'],
            ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk'],
            ['rmFisik', 'Pemeriksaan Fisik (Objektif)'],
            ['rmPenunjang', 'Pemeriksaan Penunjang'],
            ['rmDxUtama', 'Diagnosa Utama / Akhir'],
            ['rmDxSekunder', 'Diagnosa Sekunder'],
            ['rmTindakan', 'Tindakan Sesuai ICD-9-CM'],
            ['rmTerapi', 'Terapi Obat yang Diberikan'],
            ['rmInstruksi', 'Instruksi atau Rencana Tindak Lanjut'],
            ['rmPrognosis', 'Prognosis'],
            ['rmKondisiKeluar', 'Kondisi Saat Meninggalkan Klinik'],
            ['rmCaraKeluar', 'Cara Keluar'],
            ['rmTglTtd', 'Tanggal (tanda tangan)'],
            ['rmJamTtd', 'Jam (tanda tangan)']
        ];

        function periksaResumeLengkap() {
            isiResumeOtomatis();

            const kosong = [];
            let pertama = null;

            RESUME_WAJIB.forEach(function ([id, label]) {
                const el = document.getElementById(id);
                if (!el) return;

                const belum = el.value.trim() === '';
                el.style.borderColor = belum ? '#c8102e' : '';

                if (belum) {
                    kosong.push(label);
                    if (!pertama) pertama = el;
                }
            });

            if (!document.querySelector('#tab-resume input[name="rm_edukasi[]"]:checked')) {
                kosong.push('Edukasi (pilih minimal satu)');
            }

            if (!ttdDpjpTerisi) kosong.push('Tanda tangan DPJP');
            if (!(namaDpjpSaatIni() || NAMA_DPJP)) kosong.push('Nama dokter DPJP (belum terbaca dari pendaftaran)');

            if (kosong.length) {
                alert('Resume Medis belum dapat disimpan. Lengkapi bagian berikut:\n- ' + kosong.join('\n- '));
                if (pertama) pertama.focus();
                return false;
            }

            return true;
        }

        // Garis merah hilang begitu bagian yang kosong diisi
        document.querySelectorAll('#tab-resume .rm-input').forEach(function (el) {
            ['input', 'change'].forEach(function (ev) {
                el.addEventListener(ev, function () { el.style.borderColor = ''; });
            });
        });

        async function simpanResumeMedis() {
            if (!NO_RM_PASIEN || !ID_PENDAFTARAN) {
                alert('Data pasien atau kunjungan tidak ditemukan.');
                return;
            }
            if (!URL_SIMPAN_RESUME) {
                alert('URL simpan resume belum diatur untuk poli ini.');
                return;
            }

            if (!periksaResumeLengkap()) return;

            const tombol = document.getElementById('btnSimpanResume');
            if (tombol) {
                tombol.disabled = true;
                tombol.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
            }

            try {
                const res = await fetch(URL_SIMPAN_RESUME, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    },
                    body: JSON.stringify(kumpulkanResume())
                });
                const hasil = await res.json().catch(() => ({}));

                if (res.ok) {
                    // Nama terang tetap dokter penanggung jawab pendaftaran; pakai nama server hanya bila belum ada
                    if (hasil.ttd_nama && !namaDpjpSaatIni()) setNamaDpjp(hasil.ttd_nama);
                    alert(hasil.message || hasil.pesan || 'Resume medis berhasil disimpan.');
                } else if (res.status === 422 && hasil.errors) {
                    alert('Periksa isian:\n- ' + Object.values(hasil.errors).flat().join('\n- '));
                } else if (res.status === 419) {
                    alert('Sesi habis. Muat ulang halaman lalu coba lagi.');
                } else if (res.status === 401) {
                    alert('Anda belum login / sesi login habis.');
                } else if (res.status === 403) {
                    alert('Anda tidak berhak menyimpan Resume Medis.');
                } else {
                    alert(hasil.message || 'Gagal menyimpan resume medis.');
                }
            } catch (e) {
                console.error('Gagal menyimpan resume Jantung:', e);
                alert('Tidak dapat terhubung ke server.');
            } finally {
                if (tombol) {
                    tombol.disabled = false;
                    tombol.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan';
                }
            }
        }

        // Cetak: membuka jendela cetak berisi isi resume + TTD + nama terang
        function cetakResumeMedis() {
            const d = kumpulkanResume();
            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
            const teks = s => (s ? esc(s).replace(/\n/g, '<br>') : '-');
            const tgl = function (s) {
                if (!s) return '-';
                const p = String(s).split('-');
                return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : esc(s);
            };
            // Tanggal + jam dari nilai datetime-local (YYYY-MM-DDTHH:mm)
            const tglJam = function (s) {
                if (!s) return '-';
                const bagian = String(s).split('T');
                return bagian[1] ? tgl(bagian[0]) + ' ' + esc(bagian[1]) : tgl(bagian[0]);
            };

            const alamatLengkap = [d.alamat, d.kelurahan, d.kecamatan, d.kota, d.provinsi, d.kode_pos]
                .filter(Boolean).join(', ');

            const baris = (label, isi) => '<tr><td class="l">' + label + '</td><td>' + isi + '</td></tr>';

            const ttdGambar = d.ttd_dpjp
                ? '<img src="' + d.ttd_dpjp + '" style="height:90px">'
                : '<div style="height:90px"></div>';
            const namaTerang = namaDpjpSaatIni()
                ? esc(namaDpjpSaatIni())
                : '..............................';

            const html =
                '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Resume Medis</title>' +
                '<style>' +
                'body{font-family:Arial,sans-serif;font-size:12px;color:#000;margin:24px}' +
                'h2{text-align:center;margin:0 0 4px;font-size:16px}' +
                'h3{background:#b81d24;color:#fff;text-align:center;margin:14px 0 8px;padding:6px;font-size:13px;-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
                'table{width:100%;border-collapse:collapse}' +
                'td{border:1px solid #999;padding:6px 8px;vertical-align:top}' +
                'td.l{width:30%;font-weight:bold;background:#f5f5f5}' +
                '.ttd{width:260px;margin-left:auto;margin-top:22px;text-align:center}' +
                '.ttd .nm{display:inline-block;min-width:180px;border-bottom:1px solid #000;font-weight:bold;padding-bottom:1px}' +
                '</style></head><body>' +
                '<h2>RESUME MEDIS - POLI JANTUNG</h2>' +
                '<table>' +
                baris('No. RM', esc(NO_RM_PASIEN || '-')) +
                baris('Nama', esc(NAMA_PASIEN || '-')) +
                baris('Alamat', teks(alamatLengkap)) +
                baris('Pembayaran', teks(d.pembayaran)) +
                baris('Tgl. / Jam Masuk', tglJam(d.tgl_kunjungan)) +
                baris('Tgl. / Jam Keluar', tglJam(d.tgl_keluar)) +
                baris('Penanggung Jawab',
                    teks([d.pj_nama, d.pj_hubungan && '(' + d.pj_hubungan + ')', d.pj_jk, d.pj_hp].filter(Boolean).join(' - '))) +
                '</table>' +
                '<h3>Ringkasan Klinis &amp; Penatalaksanaan</h3>' +
                '<table>' +
                baris('Assesmen', teks(d.keluhan)) +
                baris('Tingkat Kesadaran Pasien Masuk', teks(d.kesadaran)) +
                baris('Pemeriksaan Fisik (Objektif)', teks(d.fisik)) +
                baris('Pemeriksaan Penunjang', teks(d.penunjang)) +
                baris('Diagnosa Utama / Akhir', teks(d.dx_utama)) +
                baris('Diagnosa Sekunder', teks(d.dx_sekunder)) +
                baris('Tindakan (ICD-9-CM)', teks(d.tindakan)) +
                baris('Terapi Obat yang Diberikan', teks(d.terapi)) +
                baris('Instruksi / Rencana Tindak Lanjut', teks(d.instruksi)) +
                baris('Edukasi', d.edukasi.length ? d.edukasi.map(esc).join('<br>') : '-') +
                baris('Prognosis', teks(d.prognosis)) +
                baris('Kondisi Saat Meninggalkan Klinik', teks(d.kondisi_keluar)) +
                baris('Cara Keluar', teks(d.cara_keluar)) +
                '</table>' +
                '<div class="ttd">' +
                '<div>' + tgl(d.tanggal_ttd) + ' ' + esc(d.jam_ttd || '') + '</div>' +
                '<div>Dokter Penanggung Jawab Pelayanan (DPJP)</div>' +
                ttdGambar +
                '<div><span class="nm">' + namaTerang + '</span></div>' +
                '</div>' +
                '</body></html>';

            const w = window.open('', '_blank', 'width=900,height=700');
            if (!w) {
                alert('Pop-up diblokir browser. Izinkan pop-up untuk mencetak.');
                return;
            }
            w.document.open();
            w.document.write(html);
            w.document.close();
            w.focus();
            // beri waktu gambar TTD termuat sebelum dialog cetak
            setTimeout(function () { w.print(); }, 400);
        }

        // ----- Tanda tangan DPJP: popup canvas (sama dengan Poli Syaraf) -----
        (function () {
            const canvas = document.getElementById('ttdDpjp');
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            let menggambar = false;

            ctx.lineWidth = 2;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#000';

            function posisi(e) {
                const r = canvas.getBoundingClientRect();
                return {
                    x: (e.clientX - r.left) * (canvas.width / r.width),
                    y: (e.clientY - r.top) * (canvas.height / r.height)
                };
            }

            canvas.addEventListener('pointerdown', function (e) {
                menggambar = true;
                ttdDpjpGambar = true;
                canvas.setPointerCapture(e.pointerId);

                const p = posisi(e);
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(p.x + 0.1, p.y + 0.1);
                ctx.stroke();
            });

            canvas.addEventListener('pointermove', function (e) {
                if (!menggambar) return;
                const p = posisi(e);
                ctx.lineTo(p.x, p.y);
                ctx.stroke();
            });

            ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) {
                canvas.addEventListener(ev, function () { menggambar = false; });
            });
        })();

        function bukaModalTtdDpjp() {
            const modal = document.getElementById('rmTtdModal');
            const canvas = document.getElementById('ttdDpjp');
            if (!modal || !canvas) return;

            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Muat tanda tangan terakhir ke kanvas agar dapat dilanjutkan atau diperbaiki.
            if (ttdDpjpData) {
                const gambar = new Image();
                gambar.onload = function () {
                    ctx.clearRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(gambar, 0, 0, canvas.width, canvas.height);
                };
                gambar.src = ttdDpjpData;
            }

            ttdDpjpGambar = false;
            ttdDpjpDihapus = false;
            modal.classList.add('aktif');
            document.body.style.overflow = 'hidden';
        }

        function tutupModalTtdDpjp() {
            const modal = document.getElementById('rmTtdModal');
            if (!modal) return;
            modal.classList.remove('aktif');
            document.body.style.overflow = '';
        }

        function simpanTtdDpjp() {
            const canvas = document.getElementById('ttdDpjp');
            if (!canvas) return;

            if (!ttdDpjpGambar && !ttdDpjpData && !ttdDpjpDihapus) {
                alert('Silakan bubuhkan tanda tangan terlebih dahulu.');
                return;
            }

            if (ttdDpjpDihapus) {
                ttdDpjpData = null;
            } else if (ttdDpjpGambar) {
                ttdDpjpData = canvas.toDataURL('image/png');
            }

            ttdDpjpTerisi = !!ttdDpjpData;

            // Nama terang = dokter penanggung jawab (DPJP) pendaftaran
            setNamaDpjp(NAMA_DPJP);

            perbaruiPratinjauTtdDpjp();
            tutupModalTtdDpjp();
        }

        function perbaruiPratinjauTtdDpjp() {
            const preview = document.getElementById('ttdDpjpPreview');
            if (!preview) return;

            if (ttdDpjpData) {
                preview.src = ttdDpjpData;
                preview.hidden = false;
            } else {
                preview.removeAttribute('src');
                preview.hidden = true;
            }
        }

        function hapusTtdDpjpTersimpan() {
            ttdDpjpData = null;
            ttdDpjpTerisi = false;
            ttdDpjpGambar = false;
            ttdDpjpDihapus = true;

            const canvas = document.getElementById('ttdDpjp');
            if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            perbaruiPratinjauTtdDpjp();
        }

        function hapusTtdDpjp() {
            const canvas = document.getElementById('ttdDpjp');
            if (!canvas) return;

            canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            ttdDpjpGambar = false;
            ttdDpjpDihapus = true;
        }

        // Tutup popup bila area gelap di luar kotak diklik, atau tombol Esc ditekan.
        document.getElementById('rmTtdModal')?.addEventListener('click', function (e) {
            if (e.target === this) tutupModalTtdDpjp();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') tutupModalTtdDpjp();
        });

        // Muat resume yang sudah tersimpan di database
        // Tgl./Jam Masuk dan Keluar dihitung server (lihat blok @php), jadi dilewati di sini.
        (function () {
            const r = RESUME_TERSIMPAN;
            if (!r) return;

            // Nama DPJP tersimpan dipakai hanya bila dokter pendaftaran tidak ditemukan
            if (r.ttd_nama && !namaDpjpSaatIni()) setNamaDpjp(r.ttd_nama);

            // Data lama menyimpan keluhan di kolom "asesmen"
            const sumber = Object.assign({}, r, { keluhan: r.keluhan ?? r.asesmen ?? null });

            Object.keys(PETA_RESUME).forEach(function (id) {
                const el = document.getElementById(id);
                const v = sumber[PETA_RESUME[id]];

                if (el && v !== null && v !== undefined && v !== '') {
                    el.value = v;
                    el.dataset.otomatis = '';
                }
            });

            (r.edukasi || []).forEach(function (val) {
                document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]').forEach(function (c) {
                    if (c.value === val) c.checked = true;
                });
            });

            if (r.ttd_dpjp) {
                ttdDpjpData = r.ttd_dpjp;
                ttdDpjpTerisi = true;
                perbaruiPratinjauTtdDpjp();
            }
        })();

        // Tanggal dan jam tanda tangan terisi sekarang; Tgl./Jam Keluar diisi perbaruiWaktuKeluar()
        (function () {
            const d = new Date();
            const dua = n => String(n).padStart(2, '0');
            const hariIni = d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate());

            const tglTtd = document.getElementById('rmTglTtd');
            if (tglTtd && !tglTtd.value) tglTtd.value = hariIni;

            const jam = document.getElementById('rmJamTtd');
            if (jam && !jam.value) jam.value = dua(d.getHours()) + ':' + dua(d.getMinutes());

            perbaruiWaktuKeluar();
        })();

        // Resume medis: hanya dokter / admin yang mengedit (sama dengan Obgyn / Syaraf)
        if (!BOLEH_RESUME) {
            document.querySelectorAll('#tab-resume input, #tab-resume textarea, #tab-resume select')
                .forEach(el => { el.disabled = true; });
            document.querySelectorAll('#tab-resume .rm-ttd-area').forEach(el => { el.style.pointerEvents = 'none'; });
            document.querySelectorAll('#tab-resume .rm-ttd-hapus').forEach(el => { el.style.display = 'none'; });
        }

        isiResumeOtomatis();

        // =========================================================
        // SIMPAN KE DATABASE: TTV -> SOAP + ICD -> status selesai
        // (payload sama dengan Poli Syaraf)
        // =========================================================
        async function kirimJson(url, method, body, pesanGagal) {
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: body ? JSON.stringify(body) : undefined
            });

            const teks = await response.text();
            let hasil;
            try {
                hasil = JSON.parse(teks);
            } catch (e) {
                console.error('Respons bukan JSON:', response.status, teks);
                throw new Error('Server tidak mengirim respons JSON (status ' + response.status + '). Periksa route dan log Laravel.');
            }

            if (!response.ok || hasil.success === false) {
                const daftarError = Object.values(hasil.errors || {}).flat();
                throw new Error(daftarError.join('\n') || hasil.message || pesanGagal);
            }
            return hasil;
        }

        function nilai(id) {
            const v = (document.getElementById(id)?.value ?? '').trim();
            return v === '' ? null : v;
        }

        async function simpanKunjunganBaru() {
            if (!NO_RM_PASIEN) { alert('Data pasien tidak ditemukan.'); return; }
            if (!ID_PENDAFTARAN) { alert('ID pendaftaran tidak ditemukan. Periksa data pendaftaran pada controller.'); return; }
            if (!URL_SIMPAN_ASSESMEN || (BOLEH_TTV && !URL_SIMPAN_TTV)) {
                alert('Route penyimpanan Poli Jantung belum dibuat (poli.jantung.ttv.store / poli.jantung.assesmen.store).');
                return;
            }

            // Semua tombol Simpan (di bawah SOAP dan di bawah Kode ICD) ikut dinonaktifkan
            const tombol = document.querySelectorAll('[onclick="simpanKunjunganBaru()"]');
            tombol.forEach(function (b) {
                b.disabled = true;
                b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
            });

            try {
                // 1. TTV (perawat / admin)
                if (BOLEH_TTV) {
                    await kirimJson(URL_SIMPAN_TTV, 'POST', {
                        id_pendaftaran: Number(ID_PENDAFTARAN),
                        tekanan_darah: nilai('ttv_td'),
                        heart_rate: nilai('ttv_hr'),
                        spo2: nilai('ttv_spo2'),
                        suhu: nilai('ttv_suhu'),
                        respiratory_rate: nilai('ttv_rr')
                    }, 'Gagal menyimpan TTV.');
                }

                // 2. SOAP (sesuai hak akses) + kode ICD
                const payload = { id_pendaftaran: Number(ID_PENDAFTARAN) };

                document.querySelectorAll('[data-soap] textarea[data-kolom]').forEach(function (el) {
                    const bagian = el.closest('[data-soap]').dataset.soap;
                    const bolehEdit = (bagian === 'S' || bagian === 'O') ? BOLEH_SO : BOLEH_AP;
                    if (bolehEdit) payload[el.dataset.kolom] = el.value.trim();
                });

                if (BOLEH_ICD) {
                    payload.penyakit_id = diagnosaTerpilih.penyakit.map(i => Number(i.id));
                    payload.tindakan_id = diagnosaTerpilih.tindakan.map(i => Number(i.id));
                    payload.penyakit_simbol = {};
                    diagnosaTerpilih.penyakit.forEach(function (i) {
                        payload.penyakit_simbol[i.id] = i.simbol || '';
                    });
                }

                await kirimJson(URL_SIMPAN_ASSESMEN, 'POST', payload, 'Gagal menyimpan asesmen.');

                // 3. Status kunjungan selesai (dokter / admin)
                if (BOLEH_AP && URL_UPDATE_STATUS) {
                    await kirimJson(
                        URL_UPDATE_STATUS.replace('__ID__', encodeURIComponent(ID_PENDAFTARAN)),
                        'PATCH',
                        { status_periksa: 'selesai' },
                        'Gagal memperbarui status pemeriksaan.'
                    );
                }

                alert(BOLEH_AP
                    ? 'Data berhasil disimpan. Status pasien berubah menjadi Selesai.'
                    : 'Data berhasil disimpan.');

                if (URL_SETELAH_SIMPAN) window.location.href = URL_SETELAH_SIMPAN;

            } catch (error) {
                console.error('Gagal menyimpan kunjungan Jantung:', error);
                alert('Data belum berhasil disimpan:\n' + error.message);
            } finally {
                tombol.forEach(function (b) {
                    b.disabled = false;
                    b.innerHTML = '<i class="fa-solid fa-floppy-disk"></i> Simpan';
                });
            }
        }

        // =========================================================
        // RUJUKAN (sama dengan Poli Obgyn / Syaraf)
        // =========================================================
        function hariIni() {
            const d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }

        function rujukPasien() {
            if (!NO_RM_PASIEN) { alert('Data pasien tidak ditemukan.'); return; }

            const tgl = document.getElementById('rjTanggal');
            if (!tgl) return;
            if (!tgl.value) tgl.value = hariIni();

            // Diagnosa otomatis: kode ICD penyakit, atau isi Dx utama di SOAP bagian A
            let teksDx = diagnosaTerpilih.penyakit
                .map(i => (i.kode ?? '') + (i.simbol || '') + ' — ' + (i.nama ?? ''))
                .join('; ');

            if (!teksDx) teksDx = (document.getElementById('a_dx_utama')?.value ?? '').trim();

            document.getElementById('rjDiagnosa').value = teksDx;

            document.body.classList.add('mode-rujukan');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function tutupRujukan() {
            document.body.classList.remove('mode-rujukan');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        (function () {
            const cek = document.getElementById('rjCekLainnya');
            const teks = document.getElementById('rjLainnya');
            if (!cek || !teks) return;

            cek.addEventListener('change', function () {
                if (this.checked) teks.focus(); else teks.value = '';
            });
            teks.addEventListener('input', function () {
                cek.checked = this.value.trim() !== '';
            });
        })();

        async function kirimRujukan() {
            const tujuan   = document.getElementById('rjTujuan')?.value ?? '';
            const alasan   = (document.getElementById('rjAlasan')?.value ?? '').trim();
            const diagnosa = (document.getElementById('rjDiagnosa')?.value ?? '').trim();
            const tanggal  = document.getElementById('rjTanggal')?.value ?? '';
            const dokter   = (document.getElementById('rjDokter')?.value ?? '').trim();

            if (!NO_RM_PASIEN) return alert('Data pasien tidak ditemukan.');
            if (!URL_KIRIM_RUJUKAN) return alert('Route rujukan Poli Jantung (poli.jantung.rujukan) belum dibuat.');
            if (!tujuan) return alert('Pilih poli tujuan rujukan terlebih dahulu.');
            if (!diagnosa) return alert('Isi diagnosis pasien terlebih dahulu (Kode ICD penyakit atau Dx utama).');
            if (!alasan) return alert('Isi alasan rujuk terlebih dahulu.');
            if (!tanggal) return alert('Pilih tanggal rujukan terlebih dahulu.');

            const radiologi = Array.from(document.querySelectorAll('#view-rujukan input[name="rujuk_radiologi[]"]:checked'))
                .filter(cb => cb.id !== 'rjCekLainnya')
                .map(cb => cb.value);

            const cekLainnya = document.getElementById('rjCekLainnya');
            const radiologiLainnya = cekLainnya?.checked ? (document.getElementById('rjLainnya')?.value ?? '').trim() : '';

            if (cekLainnya?.checked && !radiologiLainnya) return alert('Tuliskan jenis pemeriksaan radiologi lainnya.');

            const tombol = document.querySelector('.rj-kirim');
            if (!tombol || tombol.disabled) return;
            tombol.disabled = true;
            tombol.textContent = 'Memproses...';

            try {
                const hasil = await kirimJson(URL_KIRIM_RUJUKAN, 'POST', {
                    no_rm: NO_RM_PASIEN,
                    id_pendaftaran: ID_PENDAFTARAN,
                    tujuan: tujuan,
                    alasan: alasan,
                    diagnosa: diagnosa,
                    dokter_pengirim: dokter,
                    tanggal_rujuk: tanggal,
                    pemeriksaan_radiologi: radiologi,
                    radiologi_lainnya: radiologiLainnya
                }, 'Rujukan gagal diproses.');

                // Sama dengan Poli Syaraf: tetap di halaman ini, kembali ke tab Assesment
                alert(hasil.message || 'Rujukan berhasil dikirim.');

                document.getElementById('rjTujuan').value = '';
                document.getElementById('rjAlasan').value = '';
                document.querySelectorAll('#view-rujukan input[name="rujuk_radiologi[]"]')
                    .forEach(cb => cb.checked = false);
                const rjLain = document.getElementById('rjLainnya');
                if (rjLain) rjLain.value = '';

                tutupRujukan();
                document.querySelector('.kb-tab[data-tab="assesmen"]')?.click();

            } catch (error) {
                console.error('Gagal mengirim rujukan Jantung:', error);
                alert('Rujukan gagal dikirim: ' + error.message);
            } finally {
                tombol.disabled = false;
                tombol.textContent = 'KIRIM RUJUKAN';
            }
        }

        // ----- Cetak resep obat -----
        function cetakResep() {
            var isi = document.getElementById('p_resep_obat').value || '-';
            var w = window.open('', '_blank', 'width=600,height=700');
            w.document.write('<html><head><title>Resep Obat</title></head><body style="font-family:sans-serif">'
                + '<h3>Resep Obat</h3><p><b>No. RM:</b> <span id="rm"></span><br><b>Nama:</b> <span id="nm"></span></p>'
                + '<pre style="white-space:pre-wrap;font-family:inherit"></pre></body></html>');
            w.document.getElementById('rm').textContent = NO_RM_PASIEN ?? '-';
            w.document.getElementById('nm').textContent = NAMA_PASIEN ?? '-';
            w.document.querySelector('pre').textContent = isi;
            w.document.close();
            w.focus();
            w.print();
        }
    </script>


@include('poli.notif-radiologi')
@endsection