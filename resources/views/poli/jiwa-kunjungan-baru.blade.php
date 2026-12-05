@extends('layouts.app')

@section('title', 'Kunjungan Poli Jiwa - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-brain"></i>
@endsection
@section('header-title', 'Poli Jiwa')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/general-consent.css') }}">
    <link rel="stylesheet" href="{{ asset('css/jiwa-kunjungan-baru.css') }}?v={{ @filemtime(public_path('css/jiwa-kunjungan-baru.css')) }}">

    <style>
        /* ===== Kode ICD: pencarian dari database (sama seperti Poli Syaraf / Obgyn) ===== */
        .kb-search-box { position: relative; flex: 1; min-width: 0; }
        .kb-search-box .kb-icd-input { width: 100%; box-sizing: border-box; }
        .kb-centang { cursor: pointer; }

        .kb-dropdown {
            position: fixed; z-index: 5000; display: none; max-height: 260px; overflow-y: auto;
            background: #fff; border: 1px solid #d6d6d6; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,.15);
        }
        .kb-dropdown-item { padding: 8px 12px; font-size: 12px; line-height: 1.4; cursor: pointer; border-bottom: 1px solid #f0f0f0; }
        .kb-dropdown-item:last-child { border-bottom: 0; }
        .kb-dropdown-item:hover { background: #fdf1f2; }
        .kb-dropdown-item.kb-dropdown-empty { color: #777; cursor: default; }
        .kb-dropdown-item.kb-dropdown-empty:hover { background: #fff; }

        .kb-diagnosa-list { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
        .kb-diagnosa-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 10px; border: 1px solid #e5e5e5; border-radius: 6px; background: #fff; font-size: 12px; }
        .kb-badge-utama { margin-left: 8px; padding: 2px 8px; border-radius: 10px; background: #fdf1f2; color: #c8102e; font-size: 10px; font-weight: 600; }
        .kb-aksi-hapus { border: 0; background: transparent; color: #c8102e; cursor: pointer; }

        .kb-btn:disabled { opacity: .6; cursor: not-allowed; }

        /* ===== Tombol Cetak (kiri) dan Rujuk + Simpan (kanan) di bawah Resep Obat ===== */
        .kb-plan-aksi { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: 10px; }
        .kb-plan-kanan { display: flex; align-items: center; gap: 10px; }

        /* ===== Tab terkunci & General Consent ===== */
        .kb-tab.terkunci { opacity: .5; cursor: not-allowed; }

        /* ===== Tab Radiologi: hanya untuk dilihat (tampilan sama dengan Poli Obgyn / Syaraf) ===== */
        .rd-card { background: #fff; border: 1px solid #e5e5e5; border-radius: 10px; padding: 18px 20px; }
        .rd-title { margin-bottom: 4px; font-size: 15px; font-weight: 700; color: #c8102e; }
        .rd-note { margin-bottom: 14px; font-size: 12px; color: #777; }
        .rd-sub { margin: 18px 0 8px; font-size: 13px; font-weight: 700; color: #222; }
        .rd-sub-first { margin-top: 0; }
        .rd-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px 20px; }
        .rd-item { display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: default; }
        .rd-item input[type=checkbox] { width: 16px; height: 16px; margin: 0; accent-color: #c8102e; opacity: 1; cursor: default; }
        .rd-lainnya input[type=text] { flex: 1; min-width: 0; padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; background: #f7f7f7; color: #333; font: inherit; font-size: 13px; }
        .rd-upload { padding: 22px; border: 1px solid #ccc; border-radius: 8px; text-align: center; color: #777; font-size: 13px; }
        .rd-scan-img { display: block; max-width: 100%; max-height: 320px; margin: 0 auto 10px; border-radius: 6px; }
        .rd-scan-link { color: #c8102e; font-weight: 600; text-decoration: none; }
        .rd-scan-link:hover { text-decoration: underline; }
        .rd-hasil { display: block; width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #ccc; border-radius: 8px; background: #f7f7f7; color: #333; font: inherit; font-size: 13px; resize: vertical; cursor: default; }
        @media (max-width: 700px) { .rd-grid { grid-template-columns: 1fr; } }

        /* ===== Form Rujukan (tampilan sama dengan Poli Obgyn / Syaraf) ===== */
        #view-rujukan { display: none; }
        body.mode-rujukan #view-rujukan { display: block; }
        body.mode-rujukan .kb-wrap > :not(#view-rujukan) { display: none !important; }

        .rj-box { margin-bottom: 14px; overflow: hidden; background: #fff; border: 1px solid #e5e5e5; border-radius: 10px; }
        .rj-back { padding: 10px 14px; border-bottom: 1px solid #eee; }
        .rj-back button { border: 0; background: transparent; color: #c8102e; font-size: 18px; cursor: pointer; }
        .rj-title { padding: 10px 16px; background: #c8102e; color: #fff; font-size: 13px; font-weight: 700; }
        .rj-body { padding: 16px; }
        .rj-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 24px; }
        .rj-grid-mt { margin-top: 18px; }
        .rj-field { display: grid; grid-template-columns: 130px 1fr; align-items: center; gap: 8px; font-size: 13px; }
        .rj-field.rj-top { align-items: start; }
        .rj-mb { margin-bottom: 12px; }
        .rj-field label { font-weight: 600; }
        .rj-field input, .rj-field select, .rj-field textarea { width: 100%; box-sizing: border-box; padding: 7px 10px; border: 1px solid #ccc; border-radius: 6px; background: #fff; font: inherit; font-size: 13px; }
        .rj-field input[readonly] { background: #f4f4f4; }
        .rj-field textarea { min-height: 110px; resize: vertical; }
        .rj-cek-title { margin-bottom: 8px; font-size: 13px; font-weight: 700; }
        .rj-cek-item { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; font-size: 13px; }
        .rj-cek-item input[type=checkbox] { width: 16px; height: 16px; margin: 0; accent-color: #c8102e; }
        .rj-cek-item input[type=text] { flex: 1; min-width: 0; max-width: 240px; padding: 5px 8px; border: 1px solid #ccc; border-radius: 6px; font: inherit; font-size: 12px; }
        .rj-actions { display: flex; justify-content: flex-end; }
        .rj-kirim { padding: 10px 26px; border: 0; border-radius: 6px; background: #c8102e; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .rj-kirim:disabled { opacity: .6; cursor: not-allowed; }
        @media (max-width: 800px) { .rj-grid, .rj-field { grid-template-columns: 1fr; } }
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

        // ===== RESUME MEDIS SEMENTARA (disimpan di session, belum database) =====
        $poliKey    = 'jiwa';
        $kunciSesi  = $noRm . '_' . ($id_pendaftaran ?? 'baru');
        $resumeSesi = session("resume_medis.$poliKey.$kunciSesi");
        $urlSimpanResume = route('poli.resume-sementara.store', $poliKey);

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

        // Isian P (urutan sama dengan Poli Syaraf; Resep Obat ditaruh paling bawah)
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
    @endphp

    <div class="kb-wrap">

        @if (session('sukses'))
            <div class="kb-alert">{{ session('sukses') }}</div>
        @endif

        {{-- ===== DATA PASIEN ===== --}}
        <div class="kb-card">
            <div class="kb-card-title">
                <span>Data Pasien</span>
                @if ($noRm && $rute('poli.jiwa.riwayat', $noRm))
                    <a href="{{ route('poli.jiwa.riwayat', $noRm) }}" class="kb-kembali">&larr; Riwayat Kunjungan</a>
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

                {{-- P (urutan & label disamakan dengan Poli Syaraf) --}}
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
                                <button type="button" class="kb-btn" onclick="cetakResep()">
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
                window.GC_URL_SIMPAN     = @json($rute('poli.jiwa.general-consent.simpan'));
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

        {{-- ===== TAB RESUME MEDIS (satu file untuk semua poli) ===== --}}
        @include('partials.resume-medis', [
            'urlSimpanResume'   => $urlSimpanResume,
            'resumeTersimpan'   => $resumeSesi,
            'bolehResume'       => $bolehResume,
            'bolehSimpanResume' => $bolehSimpanResume,
        ])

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
                            <input type="text" id="rjPoliAsal" value="Poli Jiwa" readonly>
                        </div>
                        <div class="rj-field">
                            <label for="rjTujuan">Tujuan</label>
                            <select id="rjTujuan">
                                <option value="">-- Pilih Poli --</option>
                                <option value="obgyn">Poli Obgyn</option>
                                <option value="saraf">Poli Syaraf</option>
                                <option value="jantung">Poli Jantung</option>
                                <option value="radiologi">Radiologi</option>
                            </select>
                        </div>
                        <div class="rj-field">
                            <label for="rjDokter">Dokter Pengirim</label>
                            <input type="text" id="rjDokter" value="{{ $dokterPengirim ?? (auth()->user()->name ?? 'Dokter Poli Jiwa') }}" readonly>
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

        const URL_SIMPAN_TTV      = @json($rute('poli.jiwa.ttv.store'));
        const URL_SIMPAN_ASSESMEN = @json($rute('poli.jiwa.assesmen.store'));
        const URL_UPDATE_STATUS   = @json($rute('poli.jiwa.status-periksa', ['id' => '__ID__']) ?? url('/poli/jiwa/status-periksa/__ID__'));
        const URL_SETELAH_SIMPAN  = @json($rute('poli.jiwa') ?? ($noRm ? $rute('poli.jiwa.riwayat', $noRm) : null));

        const URL_KIRIM_RUJUKAN   = @json($rute('poli.jiwa.rujukan'));

        const BOLEH_TTV = @json($bisaTtv);
        const BOLEH_SO  = @json($bisaSO);
        const BOLEH_AP  = @json($bisaAP);
        const BOLEH_ICD = @json($bisaIcd);

        // General Consent: Resume Medis terkunci sampai consent kunjungan ini tersimpan
        let SUDAH_CONSENT = @json($sudahConsent);

        // Dipanggil formulir General Consent setelah berhasil tersimpan di server
        window.gcSetelahSimpan = function () {
            SUDAH_CONSENT = true;
            window.GC_SUDAH_ADA = true;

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

                document.querySelectorAll('.kb-tab').forEach(function (t) { t.classList.remove('aktif'); });
                document.querySelectorAll('.kb-pane').forEach(function (p) { p.classList.remove('aktif'); });
                tab.classList.add('aktif');
                document.getElementById('tab-' + tab.dataset.tab).classList.add('aktif');

                if (tab.dataset.tab === 'resume' && window.RM) RM.isiOtomatis();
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
                alert('Route penyimpanan Poli Jiwa belum dibuat (poli.jiwa.ttv.store / poli.jiwa.assesmen.store).');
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
                console.error('Gagal menyimpan kunjungan Jiwa:', error);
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
            if (!URL_KIRIM_RUJUKAN) return alert('Route rujukan Poli Jiwa (poli.jiwa.rujukan) belum dibuat.');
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
                console.error('Gagal mengirim rujukan Jiwa:', error);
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

@endsection