@extends('layouts.app')

@section('title', 'Radiologi - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-radiation"></i>
@endsection
@section('header-title', 'Radiologi')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/radiologi.css') }}?v={{ @filemtime(public_path('css/radiologi.css')) }}">
    <style>
        /* Penanda status layanan di kolom Aksi */
        .aksi-wrap { display: flex; align-items: center; justify-content: center; gap: 10px; }
        .status-layanan {
            display: inline-block; width: 22px; height: 22px; flex: 0 0 22px;
            border-radius: 50%; background: #d0d0d0;   /* abu-abu = belum dilayani */
        }
        .status-layanan.sudah { background: #22a83a; } /* hijau = sudah dilayani */

        /* Kolom NIK: dilebarkan agar NIK tampil satu baris, tidak melewati garis */
        .table-pendaftaran th:nth-child(4),
        .table-pendaftaran td.td-nik {
            width: 165px;
            min-width: 165px;
            padding-left: 8px;
            padding-right: 8px;
        }
        .table-pendaftaran td.td-nik {
            white-space: nowrap;
            letter-spacing: .2px;
        }

        /* Notifikasi pasien masuk */
        .panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .btn-notif {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
            border: 1px solid #c8161d; border-radius: 6px; background: #fff; color: #c8161d;
            font-family: inherit; font-size: 12px; font-weight: 600; cursor: pointer;
        }
        .btn-notif:hover { background: #fdecec; }
        .btn-notif.mati { border-color: #aaa; color: #777; }

        .row-baru td { background: #fff6cc !important; animation: kedipBaru 1s ease-in-out 5; }
        @keyframes kedipBaru { 0%, 100% { opacity: 1; } 50% { opacity: .45; } }

        .notif-banner {
            position: fixed; top: 80px; right: 20px; z-index: 10001; max-width: 340px;
            padding: 14px 18px; border-radius: 8px; background: #c8161d; color: #fff;
            font-size: 13px; line-height: 1.4; cursor: pointer;
            box-shadow: 0 6px 24px rgba(0, 0, 0, .3); animation: masukBanner .3s ease-out;
        }
        .notif-banner strong { display: block; margin-bottom: 2px; font-size: 14px; }
        .notif-banner small { display: block; margin-top: 4px; opacity: .85; }
        @keyframes masukBanner { from { transform: translateX(30px); opacity: 0; } to { transform: none; opacity: 1; } }
        /* Rapikan tabel: selalu pas selebar layar, teks panjang turun baris */
        .table-pendaftaran { width: 100% !important; min-width: 0 !important; table-layout: fixed !important; border-collapse: collapse; }
        .table-pendaftaran th,
        .table-pendaftaran td {
            padding: 10px 6px !important; vertical-align: middle; font-size: 13px;
            white-space: normal !important; overflow-wrap: anywhere;
            height: auto !important; min-width: 0 !important; max-width: none !important;
        }
        .table-pendaftaran th:nth-child(1) { width: 4% !important; }
        .table-pendaftaran th:nth-child(2) { width: 8% !important; }
        .table-pendaftaran th:nth-child(3) { width: 13% !important; }
        .table-pendaftaran th:nth-child(4) { width: 16% !important; }
        .table-pendaftaran th:nth-child(5) { width: 10% !important; }
        .table-pendaftaran th:nth-child(6) { width: 10% !important; }
        .table-pendaftaran th:nth-child(7) { width: 18% !important; }
        .table-pendaftaran th:nth-child(8) { width: 10% !important; }
        .table-pendaftaran th:nth-child(9) { width: 11% !important; }
        .aksi-wrap { flex-wrap: wrap; gap: 6px; }
    </style>
@endsection

@section('content')

    @php
        // Tanggal "hari ini" selalu memakai WIB
        $hariIni = now('Asia/Jakarta')->toDateString();

        // ===== DATA DUMMY (dipakai bila controller belum mengirim $pasien) =====
        if (!isset($pasien)) {
            $mundur = fn ($hari) => now('Asia/Jakarta')->subDays($hari)->toDateString();

            $pasien = collect([
                ['no_rm' => 'T123456', 'nama_pasien' => 'Tohir Maulana',    'nik' => '3521124508900001', 'tgl_lahir' => '1997-09-11', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Jl. Diponegoro',     'tgl_kunjungan' => $mundur(0), 'asal' => 'Poli Jantung'],
                ['no_rm' => 'F123456', 'nama_pasien' => 'Fikral Ardi',      'nik' => '3521011205980002', 'tgl_lahir' => '1999-10-12', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Paron Gelung',       'tgl_kunjungan' => $mundur(0), 'asal' => 'Poli Syaraf'],
                ['no_rm' => 'M123456', 'nama_pasien' => 'Muhammad Ibnu',    'nik' => '3521242410000003', 'tgl_lahir' => '2000-03-02', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Jl. Letjen Soetoyo', 'tgl_kunjungan' => $mundur(0), 'asal' => 'Poli Jiwa'],
                ['no_rm' => 'T123457', 'nama_pasien' => 'Tatik Ayu Kumala', 'nik' => '521070701870004',  'tgl_lahir' => '1999-02-12', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Ahmad yani',     'tgl_kunjungan' => $mundur(1), 'asal' => 'Poli Obgyn'],
                ['no_rm' => 'A123456', 'nama_pasien' => 'Anggi Puji',       'nik' => '3521191908950005', 'tgl_lahir' => '2008-10-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Trunojoyo',      'tgl_kunjungan' => $mundur(1), 'asal' => 'Poli Syaraf'],
                ['no_rm' => 'S123456', 'nama_pasien' => 'Sutemi',           'nik' => '521003238923456',  'tgl_lahir' => '2011-11-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Tawun',              'tgl_kunjungan' => $mundur(2), 'asal' => 'Poli Jantung'],
            ])->map(function ($p, $i) use ($hariIni) {
                $diff = \Carbon\Carbon::parse($p['tgl_lahir'])->diff(now('Asia/Jakarta'));

                $dokterAsal = [
                    'Mandiri'      => '-',
                    'Poli Jantung' => 'dr. Bagus Fitriadi, Sp.JP',
                    'Poli Jiwa'    => 'dr. Devi Anggraeni P, Sp.KJ',
                    'Poli Syaraf'  => 'dr. Ratna Wijayanti, Sp.S',
                    'Poli Obgyn'   => 'dr. Aditya Iqbal M, Sp.OG',
                ];

                $buatHasil = function ($tgl, $asal, $urut, $ceklist, $jenis, $diagnosis, $interpretasi) use ($dokterAsal, $p) {
                    return [
                        'nomor_permintaan' => 'RAD-' . str_replace('-', '', $tgl) . '-' . str_pad($urut, 3, '0', STR_PAD_LEFT),
                        'tanggal'          => $tgl,
                        'jam'              => '09:30',
                        'dokter_pengirim'  => $dokterAsal[$asal] ?? '-',
                        'prioritas'        => 'Non-Cito',
                        'diagnosis_masuk'  => $diagnosis,
                        'status_alergi'    => 'Tidak',
                        'ceklist'          => $ceklist,
                        'jenis'            => $jenis,
                        'scan'             => [['nama' => 'Hasil ' . $ceklist[0] . ' ' . $p['nama_pasien'], 'url' => null, 'tipe' => 'image']],
                        'interpretasi'     => $interpretasi,
                    ];
                };

                // Kunjungan terbaru: hari ini => menunggu (form), sebelumnya => sudah ada hasil
                $terbaru = $p['tgl_kunjungan'] === $hariIni
                    ? ['tgl' => $p['tgl_kunjungan'], 'asal' => $p['asal']]
                    : ['tgl' => $p['tgl_kunjungan'], 'asal' => $p['asal'], 'hasil' => $buatHasil($p['tgl_kunjungan'], $p['asal'], $i + 1, ['Rontgen'], ['Ekstremitas atas'], 'Fraktur', 'Tampak diskontinuitas korteks os radius distal. Kesan: fraktur radius distal.')];

                $contoh = [
                    [14, 'Mandiri',      ['Foto Thoraks'], ['Badan'],   'Batuk kronis',  'Cor dan pulmo dalam batas normal. Tidak tampak infiltrat maupun efusi pleura.'],
                    [26, 'Poli Syaraf',  ['CT Scan'],      ['Cranium'], 'Cedera kepala', 'Tidak tampak perdarahan intrakranial. Struktur midline di tengah.'],
                    [46, 'Poli Obgyn',   ['USG Abdomen'],  ['Badan'],   'Nyeri perut',   'Uterus antefleksi dengan ukuran normal. Tidak tampak massa.'],
                    [90, 'Poli Jiwa',    ['MRI'],          ['Cranium'], 'Sakit kepala',  'Parenkim otak dalam batas normal.'],
                    [123, 'Poli Jantung', ['Foto Thoraks'], ['Badan'],  'Nyeri dada',    'Kardiomegali ringan. Paru tidak tampak infiltrat.'],
                ];

                $riwayat = [$terbaru];
                foreach ($contoh as $k => $c) {
                    if ($c[1] === 'Poli Obgyn' && $p['jenis_kelamin'] !== 'Perempuan') continue;

                    $tgl = \Carbon\Carbon::parse($p['tgl_kunjungan'])->subDays($c[0])->toDateString();
                    $riwayat[] = ['tgl' => $tgl, 'asal' => $c[1], 'hasil' => $buatHasil($tgl, $c[1], $k + 1, $c[2], $c[3], $c[4], $c[5])];
                }

                unset($p['asal']);

                return (object) array_merge([
                    'tempat_lahir'     => 'Ngawi',
                    'umur'             => $diff->y . ' tahun',
                    'agama'            => 'Islam',
                    'pendidikan'       => 'S1',
                    'pekerjaan'        => 'Pegawai Swasta/Wirausaha',
                    'no_hp'            => '08812673' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'suku'             => 'Jawa',
                    'bangsa'           => 'Indonesia',
                    'bahasa'           => 'Indonesia',
                    'kelurahan'        => 'Ngawi',
                    'kecamatan'        => 'Ngawi',
                    'kabupaten'        => 'Ngawi',
                    'provinsi'         => 'Jawa Timur',
                    'kode_pos'         => '63211',
                    'poli'             => 'Radiologi',
                    'dokter'           => 'Dr. Spesialis Radiologi',
                    'pembayaran'       => 'BPJS',
                    'pj_nama'          => 'Luvita Dewi',
                    'pj_hubungan'      => 'Istri',
                    'pj_jenis_kelamin' => 'Perempuan',
                    'pj_no_hp'         => '0810930226321',
                    'riwayat'          => $riwayat,
                ], $p);
            });
        }

        // Filter periode: default hari ini
        $dari   = request('dari') ?: (request('sampai') ? '' : $hariIni);
        $sampai = request('sampai') ?: (request('dari') ? '' : $hariIni);
    @endphp

    {{-- ===== TAMPILAN 1: DAFTAR PASIEN ===== --}}
    <div id="viewDaftar">
    <div class="panel">

        <div class="panel-head">
            <a href="#" class="master-data-title">Daftar Pasien</a>
            <button type="button" class="btn-notif" id="btnNotif" title="Aktifkan / matikan notifikasi pasien masuk"></button>
        </div>

        <form method="GET" action="{{ route('radiologi.index') }}" class="filter-row">
            <div class="filter-item">
                <label>Periode</label>
                <input type="date" name="dari" id="tanggalDariRadiologi" value="{{ $dari }}">
                <span>s.d</span>
                <input type="date" name="sampai" id="tanggalSampaiRadiologi" value="{{ $sampai }}">
            </div>

            <div class="filter-item filter-keyword">
                <label for="inputKeyword">Keyword</label>
                <input type="text" id="inputKeyword" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nama, NIK, atau No. RM" autocomplete="off">
            </div>
        </form>

        <div style="width: 100%; overflow-x: auto;">
            <table class="table-pendaftaran">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No. RM</th>
                        <th>Nama Pasien</th>
                        <th>NIK</th>
                        <th>Tgl. Lahir</th>
                        <th>Jenis Kelamin</th>
                        <th>Alamat</th>
                        <th>Tgl. Kunjungan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pasien as $item)
                        {{-- Baris disembunyikan dulu; JavaScript menampilkan yang sesuai filter --}}
                        <tr class="row-pasien" style="display:none"
                            data-pasien="{{ json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                            <td class="td-no"></td>
                            <td>{{ $item->no_rm }}</td>
                            <td>{{ $item->nama_pasien }}</td>
                            {{-- NIK disamarkan: 4 digit awal tampil, sisanya X (sama seperti Pendaftaran) --}}
                            <td class="td-nik">{{ \App\Helpers\Mask::nik($item->nik, 4, 'X') }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->tgl_lahir)->format('d-m-Y') }}</td>
                            <td>{{ $item->jenis_kelamin ?? '-' }}</td>
                            <td>{{ $item->alamat }}</td>
                            <td>{{ !empty($item->tgl_kunjungan) ? \Carbon\Carbon::parse($item->tgl_kunjungan)->format('d-m-Y') : '-' }}</td>
                            <td class="aksi-cell">
                                <div class="aksi-wrap">
                                    <button type="button" class="btn-aksi" title="Lihat Detail" onclick="bukaDetailPasien(this, event)">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </button>
                                    {{-- Penanda status layanan: hijau = sudah dilayani, abu-abu = belum --}}
                                    <span class="status-layanan" title="Belum dilayani"></span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    <tr id="rowKosong" style="display:none">
                        <td colspan="9" class="td-kosong" id="teksKosong"></td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>
    </div>

    {{-- ===== TAMPILAN 2: RIWAYAT KUNJUNGAN + FORM RADIOLOGI ===== --}}
    @include('radiologi.riwayat-kunjungan')

    {{-- ===== TAMPILAN 3: HASIL RADIOLOGI (baca-saja) ===== --}}
    @include('radiologi.hasil')

    {{-- ===== MODAL DATA PASIEN (ikon mata) ===== --}}
    <div class="modal-overlay" id="pasienModal">
        <div class="modal-box">

            <div class="modal-header">
                <h3>Data Pasien</h3>
                <button type="button" class="modal-close" onclick="closePasienModal()">&times;</button>
            </div>

            <div class="modal-section-title">Identitas Pasien</div>

            <div class="modal-grid">
                <div class="modal-row"><span class="modal-label">No. Rekam Medis</span><span>:</span><span id="m-no-rm"></span></div>
                <div class="modal-row"><span class="modal-label">No. HP</span><span>:</span><span id="m-hp"></span></div>
                <div class="modal-row"><span class="modal-label">Nama Lengkap</span><span>:</span><span id="m-nama"></span></div>
                <div class="modal-row"><span class="modal-label">Suku</span><span>:</span><span id="m-suku"></span></div>
                <div class="modal-row"><span class="modal-label">NIK</span><span>:</span><span id="m-nik"></span></div>
                <div class="modal-row"><span class="modal-label">Bangsa</span><span>:</span><span id="m-bangsa"></span></div>
                <div class="modal-row"><span class="modal-label">Tempat/Tgl Lahir</span><span>:</span><span id="m-ttl"></span></div>
                <div class="modal-row"><span class="modal-label">Bahasa</span><span>:</span><span id="m-bahasa"></span></div>
                <div class="modal-row"><span class="modal-label">Umur</span><span>:</span><span id="m-umur"></span></div>
                <div class="modal-row"><span class="modal-label">Alamat</span><span>:</span><span id="m-alamat"></span></div>
                <div class="modal-row"><span class="modal-label">Jenis Kelamin</span><span>:</span><span id="m-jk"></span></div>
                <div class="modal-row"><span class="modal-label">Kelurahan</span><span>:</span><span id="m-kelurahan"></span></div>
                <div class="modal-row"><span class="modal-label">Agama</span><span>:</span><span id="m-agama"></span></div>
                <div class="modal-row"><span class="modal-label">Kecamatan</span><span>:</span><span id="m-kecamatan"></span></div>
                <div class="modal-row"><span class="modal-label">Pendidikan</span><span>:</span><span id="m-pendidikan"></span></div>
                <div class="modal-row"><span class="modal-label">Kota/Kabupaten</span><span>:</span><span id="m-kabupaten"></span></div>
                <div class="modal-row"><span class="modal-label">Pekerjaan</span><span>:</span><span id="m-pekerjaan"></span></div>
                <div class="modal-row"><span class="modal-label">Kode Pos</span><span>:</span><span id="m-kodepos"></span></div>
                <div class="modal-row"><span class="modal-label">Poli</span><span>:</span><span id="m-poli"></span></div>
                <div class="modal-row"><span class="modal-label">Provinsi</span><span>:</span><span id="m-provinsi"></span></div>
                <div class="modal-row"><span class="modal-label">Pembayaran</span><span>:</span><span id="m-pembayaran"></span></div>
                <div class="modal-row"><span class="modal-label">Dokter</span><span>:</span><span id="m-dokter"></span></div>
            </div>

            <div class="modal-section-title">Penanggung Jawab</div>

            <div class="modal-grid">
                <div class="modal-row"><span class="modal-label">Nama</span><span>:</span><span id="m-pj-nama"></span></div>
                <div class="modal-row"><span class="modal-label">Hubungan</span><span>:</span><span id="m-pj-hubungan"></span></div>
                <div class="modal-row"><span class="modal-label">Jenis Kelamin</span><span>:</span><span id="m-pj-jk"></span></div>
                <div class="modal-row"><span class="modal-label">No HP</span><span>:</span><span id="m-pj-hp"></span></div>
            </div>

        </div>
    </div>

@endsection

@section('extra-js')
<script>
window.RADIOLOGI_URL_SIMPAN = @json(\Illuminate\Support\Facades\Route::has('radiologi.store') ? route('radiologi.store') : null);
window.RADIOLOGI_CSRF = @json(csrf_token());
window.RADIOLOGI_HARI_INI = @json(now('Asia/Jakarta')->toDateString());
// Diisi saat baris riwayat diklik: kunjungan radiologi yang sedang diisi
window.RADIOLOGI_ID_PENDAFTARAN = null;
</script>
<script>
(function () {
    const HARI_INI = window.RADIOLOGI_HARI_INI;

    // ---------- Helper ----------
    const kosong = (v) => v === null || v === undefined || v === '';
    const val = (v) => kosong(v) ? '-' : v;
    const tglSaja = (v) => String(v || '').substring(0, 10);

    // "2000-03-02" => "02-03-2000"
    function formatTanggal(tanggal) {
        if (kosong(tanggal)) return '-';
        const bagian = tglSaja(tanggal).split('-');
        if (bagian.length !== 3) return tanggal;
        return bagian[2] + '-' + bagian[1] + '-' + bagian[0];
    }

    function bacaPasien(row) {
        try {
            return JSON.parse(row.getAttribute('data-pasien'));
        } catch (error) {
            console.error('Data pasien tidak valid:', error);
            return null;
        }
    }

    // ---------- Filter daftar: periode + keyword (default hari ini) ----------
    const dari = document.getElementById('tanggalDariRadiologi');
    const sampai = document.getElementById('tanggalSampaiRadiologi');
    const inputKeyword = document.getElementById('inputKeyword');

    // Tanggal kunjungan pasien: tgl_kunjungan + semua tanggal di riwayat
    function daftarTanggal(d) {
        const riwayat = Array.isArray(d.riwayat) ? d.riwayat : [];
        return [d.tgl_kunjungan].concat(riwayat.map(function (r) { return r.tgl; }))
            .map(tglSaja).filter(Boolean);
    }

    function saring() {
        let awal = dari.value;
        let akhir = sampai.value;
        if (!awal && !akhir) awal = akhir = HARI_INI;

        const keyword = inputKeyword.value.trim().toLowerCase();
        let nomor = 0;

        document.querySelectorAll('.row-pasien').forEach(function (row) {
            const d = bacaPasien(row) || {};
            const cocokTanggal = daftarTanggal(d).some(function (t) {
                return (!awal || t >= awal) && (!akhir || t <= akhir);
            });
            const gabungan = ((d.nama_pasien || '') + ' ' + (d.nik || '') + ' ' + (d.no_rm || '')).toLowerCase();
            const tampil = cocokTanggal && gabungan.includes(keyword);

            row.style.display = tampil ? '' : 'none';
            if (tampil) {
                row.querySelector('.td-no').textContent = ++nomor;

                // Kolom Tgl. Kunjungan = kunjungan terbaru di dalam periode
                const dalamPeriode = daftarTanggal(d).filter(function (t) {
                    return (!awal || t >= awal) && (!akhir || t <= akhir);
                }).sort();
                const tglTerakhir = dalamPeriode[dalamPeriode.length - 1];
                row.cells[7].textContent = formatTanggal(tglTerakhir);

                // Status layanan: hijau bila kunjungan terbaru pada periode ini sudah ada hasilnya
                const kunjungan = (Array.isArray(d.riwayat) ? d.riwayat : []).find(function (r) {
                    return tglSaja(r.tgl) === tglTerakhir;
                });
                const sudahDilayani = !!(kunjungan && kunjungan.hasil);
                const titik = row.querySelector('.status-layanan');
                if (titik) {
                    titik.classList.toggle('sudah', sudahDilayani);
                    titik.title = sudahDilayani ? 'Sudah dilayani' : 'Belum dilayani';
                }
            }
        });

        document.getElementById('rowKosong').style.display = nomor ? 'none' : '';
        document.getElementById('teksKosong').textContent =
            (awal === HARI_INI && akhir === HARI_INI && !keyword)
                ? 'Belum ada pasien radiologi hari ini.'
                : 'Data pasien tidak ditemukan pada periode ini.';
    }

    dari.addEventListener('change', function () {
        if (dari.value && sampai.value && sampai.value < dari.value) sampai.value = dari.value;
        saring();
    });
    sampai.addEventListener('change', function () {
        if (dari.value && sampai.value && dari.value > sampai.value) dari.value = sampai.value;
        saring();
    });
    inputKeyword.addEventListener('input', saring);
    document.querySelector('.filter-row').addEventListener('submit', function (e) { e.preventDefault(); });
    saring();

    // ---------- Modal Data Pasien ----------
    function isiDetail(d) {
        const peta = {
            'm-no-rm': d.no_rm, 'm-hp': d.no_hp, 'm-nama': d.nama_pasien, 'm-suku': d.suku,
            'm-nik': d.nik, 'm-bangsa': d.bangsa,
            'm-ttl': val(d.tempat_lahir) + ' / ' + formatTanggal(d.tgl_lahir),
            'm-bahasa': d.bahasa, 'm-umur': d.umur, 'm-alamat': d.alamat, 'm-jk': d.jenis_kelamin,
            'm-kelurahan': d.kelurahan, 'm-agama': d.agama, 'm-kecamatan': d.kecamatan,
            'm-pendidikan': d.pendidikan, 'm-kabupaten': d.kabupaten, 'm-pekerjaan': d.pekerjaan,
            'm-provinsi': d.provinsi, 'm-kodepos': d.kode_pos, 'm-pembayaran': d.pembayaran,
            'm-poli': d.poli, 'm-dokter': d.dokter, 'm-pj-nama': d.pj_nama,
            'm-pj-hubungan': d.pj_hubungan, 'm-pj-jk': d.pj_jenis_kelamin, 'm-pj-hp': d.pj_no_hp
        };
        Object.keys(peta).forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.textContent = val(peta[id]);
        });
    }

    window.closePasienModal = function () {
        document.getElementById('pasienModal').classList.remove('show');
    };

    window.bukaDetailPasien = function (button, event) {
        if (event) event.stopPropagation();
        const row = button.closest('.row-pasien');
        const data = row ? bacaPasien(row) : null;
        if (!data) return;
        isiDetail(data);
        document.getElementById('pasienModal').classList.add('show');
    };

    // ---------- Navigasi: Daftar -> Riwayat -> Form / Hasil ----------
    const views = {
        daftar: document.getElementById('viewDaftar'),
        riwayat: document.getElementById('viewRiwayat'),
        form: document.getElementById('viewForm'),
        hasil: document.getElementById('viewHasil')
    };

    // Pasien yang sedang dibuka di Riwayat Kunjungan: { row, data }
    let pasienAktif = null;

    function tampilkan(nama) {
        Object.keys(views).forEach(function (k) {
            if (views[k]) views[k].style.display = k === nama ? '' : 'none';
        });
        window.scrollTo(0, 0);
    }

    function buka(nama) {
        tampilkan(nama);
        history.pushState({ tampil: nama }, '', '#' + nama);
    }

    // Data Pasien di Riwayat (rk-*), Form (r-*), dan Hasil (hs-*)
    function isiDataPasien(d) {
        const nilai = {
            'no-rm':  val(d.no_rm),
            'ttl':    val(d.tempat_lahir) + ', ' + formatTanggal(d.tgl_lahir),
            'tempat': val(d.tempat_lahir),
            'tgl':    formatTanggal(d.tgl_lahir),
            'nama':   val(d.nama_pasien),
            'umur':   val(d.umur),
            'jk':     val(d.jenis_kelamin),
            'hp':     val(d.no_hp)
        };

        Object.keys(nilai).forEach(function (kunci) {
            ['rk-', 'r-', 'hs-'].forEach(function (awalan) {
                const el = document.getElementById(awalan + kunci);
                if (el) el.value = nilai[kunci];
            });
        });

        isiRiwayat(d.riwayat);
    }

    // Form HANYA untuk kunjungan hari ini yang belum ada hasilnya
    function perluForm(r) {
        return !r.hasil && tglSaja(r.tgl) === HARI_INI;
    }

    function isiRiwayat(daftar) {
        const tbody = document.getElementById('rkBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!Array.isArray(daftar) || daftar.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="rk-kosong">Belum ada riwayat kunjungan.</td></tr>';
            return;
        }

        daftar.forEach(function (r, i) {
            const tr = document.createElement('tr');
            tr.className = 'rk-row';
            tr.title = perluForm(r) ? 'Klik untuk mengisi Form Radiologi' : 'Klik untuk melihat hasil radiologi';

            [i + 1, formatTanggal(r.tgl), val(r.asal)].forEach(function (teks, k) {
                const td = document.createElement('td');
                if (k === 0) {
                    td.textContent = teks;
                } else {
                    const a = document.createElement('a');
                    a.href = '#';
                    a.className = 'rk-link';
                    a.textContent = teks;
                    a.addEventListener('click', function (e) { e.preventDefault(); });
                    td.appendChild(a);
                }
                tr.appendChild(td);
            });

            tr.addEventListener('click', function () { bukaDariRiwayat(r); });
            tbody.appendChild(tr);
        });
    }

    function bukaDariRiwayat(r) {
        if (perluForm(r)) {
            // Kunjungan radiologi yang sedang diisi (dikirim ke server saat Simpan)
            window.RADIOLOGI_ID_PENDAFTARAN = r.id_pendaftaran || null;

            if (typeof window.rfReset === 'function') window.rfReset();
            // Ceklist, dokter pengirim, dan nomor permintaan dari rujukan
            if (typeof window.rfIsi === 'function') window.rfIsi(r);
            buka('form');
        } else {
            window.hsRender(r);
            buka('hasil');
        }
    }

    // Dipanggil form setelah hasil berhasil tersimpan:
    // riwayat diperbarui, lalu Hasil Radiologi langsung tampil (walau masih di hari yang sama).
    window.rkSetelahSimpan = function (baris) {
        if (pasienAktif) {
            const d = pasienAktif.data;
            d.riwayat = (d.riwayat || []).map(function (r) {
                return String(r.id_pendaftaran) === String(baris.id_pendaftaran) ? baris : r;
            });
            pasienAktif.row.setAttribute('data-pasien', JSON.stringify(d));
            isiRiwayat(d.riwayat);
            saring(); // perbarui bulatan status layanan di daftar pasien
        }

        window.hsRender(baris);
        tampilkan('hasil');
        history.replaceState({ tampil: 'hasil' }, '', '#hasil');
    };

    function kembali(asal, tujuan) {
        if (history.state && asal.indexOf(history.state.tampil) !== -1) {
            history.back();
        } else {
            tampilkan(tujuan);
        }
    }

    window.addEventListener('popstate', function (event) {
        tampilkan((event.state && event.state.tampil) || 'daftar');
    });

    // Bila di-refresh saat di tampilan dalam, kembali ke daftar
    if (['#riwayat', '#form', '#hasil'].indexOf(location.hash) !== -1) {
        history.replaceState(null, '', location.pathname + location.search);
    }

    document.getElementById('rkBtnKembali')?.addEventListener('click', function () { kembali(['riwayat'], 'daftar'); });
    document.getElementById('rfBtnKembali')?.addEventListener('click', function () { kembali(['form'], 'riwayat'); });
    document.getElementById('hsBtnKembali')?.addEventListener('click', function () { kembali(['hasil'], 'riwayat'); });

    // Hanya satu panah: panah kembali di luar Riwayat / Form / Hasil (dari file lain) disembunyikan
    (function rapikanPanah() {
        const wadah = views.daftar.parentElement || document.body;
        wadah.querySelectorAll('.rp-back, .fa-arrow-left').forEach(function (el) {
            const tombol = el.closest('.rp-back, button, a') || el;
            const dipakai = [views.riwayat, views.form, views.hasil].some(function (v) {
                return v && v.contains(tombol);
            });
            if (!dipakai) tombol.style.setProperty('display', 'none', 'important');
        });
    })();

    // Klik baris pasien (delegasi, supaya baris baru dari notifikasi juga berfungsi)
    document.querySelector('.table-pendaftaran tbody').addEventListener('click', function (event) {
        const row = event.target.closest('.row-pasien');
        if (!row || event.target.closest('.aksi-cell')) return;
        const data = bacaPasien(row);
        if (!data) return;
        row.classList.remove('row-baru');
        pasienAktif = { row: row, data: data };
        isiDataPasien(data);
        buka('riwayat');
    });

    // ---------- Notifikasi pasien masuk ----------
    // Halaman ini dicek ulang ke server tiap beberapa detik. Bila ada pasien baru:
    // bunyi chime, banner muncul, judul tab berubah "(n) ...", dan baris baru disorot.
    const INTERVAL_CEK = 15000; // 15 detik
    const tbodyDaftar = document.querySelector('.table-pendaftaran tbody');
    const btnNotif = document.getElementById('btnNotif');
    const judulAsli = document.title;
    const dikenal = new Set();
    let notifAktif = true;
    let jumlahBaru = 0;
    let audioCtx = null;
    let bannerEl = null;

    try { notifAktif = localStorage.getItem('radiologiNotif') !== 'off'; } catch (e) {}

    function kunciPasien(d) {
        return [d.id_pendaftaran || '', d.no_rm || '', tglSaja(d.tgl_kunjungan)].join('|');
    }

    // Pasien yang sudah ada saat halaman dibuka tidak dianggap "baru"
    document.querySelectorAll('.row-pasien').forEach(function (row) {
        const d = bacaPasien(row);
        if (d) dikenal.add(kunciPasien(d));
    });

    // Browser hanya mengizinkan suara setelah pengguna berinteraksi dengan halaman
    let suaraTertunda = false; // suara yang belum sempat bunyi karena browser belum mengizinkan

    function mainkanTertunda() {
        if (suaraTertunda && audioCtx && audioCtx.state === 'running') {
            suaraTertunda = false;
            bunyi();
        }
    }

    function siapkanAudio() {
        try {
            if (!audioCtx) {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (AC) audioCtx = new AC();
            }
            if (audioCtx && audioCtx.state === 'suspended') {
                audioCtx.resume().then(mainkanTertunda);
            } else {
                mainkanTertunda();
            }
        } catch (e) {}
    }
    ['click', 'keydown', 'touchstart'].forEach(function (ev) {
        document.addEventListener(ev, siapkanAudio, { passive: true });
    });

    // Nada "ding-dong" dibuat langsung oleh browser (tanpa file suara)
    function bunyi() {
        if (!audioCtx || audioCtx.state !== 'running') return false;
        let t = audioCtx.currentTime;
        [880, 1175, 880, 1175].forEach(function (frek) {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.value = frek;
            gain.gain.setValueAtTime(0.0001, t);
            gain.gain.exponentialRampToValueAtTime(0.35, t + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.28);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start(t);
            osc.stop(t + 0.3);
            t += 0.32;
        });
        return true;
    }

    function tampilBtnNotif() {
        btnNotif.classList.toggle('mati', !notifAktif);
        btnNotif.innerHTML = notifAktif
            ? '<i class="fa-solid fa-bell"></i> Notifikasi: Aktif'
            : '<i class="fa-solid fa-bell-slash"></i> Notifikasi: Mati';
    }

    function resetPenanda() {
        jumlahBaru = 0;
        document.title = judulAsli;
        if (bannerEl) { bannerEl.remove(); bannerEl = null; }
    }

    function umumkan(daftar, judul) {
        judul = judul || 'Pasien baru masuk';
        jumlahBaru += daftar.length;
        const suaraBunyi = bunyi();
        if (!suaraBunyi) suaraTertunda = true;
        if (document.hidden) document.title = '(' + jumlahBaru + ') ' + judul + ' - ' + judulAsli;

        const nama = daftar.map(function (d) { return d.nama_pasien; }).join(', ');
        if (bannerEl) bannerEl.remove();
        bannerEl = document.createElement('div');
        bannerEl.className = 'notif-banner';
        bannerEl.innerHTML = '<strong>' + judul + ' (' + jumlahBaru + ')</strong><span></span>'
            + (suaraBunyi ? '' : '<small>Klik di halaman ini sekali, suara notifikasi akan langsung berbunyi.</small>');
        bannerEl.querySelector('span').textContent = nama;
        bannerEl.addEventListener('click', function () {
            resetPenanda();
            tampilkan('daftar');
        });
        document.body.appendChild(bannerEl);

        // Notifikasi sistem (muncul walau tab sedang tidak dibuka)
        if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
            try { new Notification('Pasien baru - Radiologi', { body: nama }); } catch (e) {}
        }
    }

    async function cekPasienBaru() {
        if (!notifAktif) return;
        try {
            const res = await fetch(location.pathname + location.search, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                cache: 'no-store',
                credentials: 'same-origin'
            });
            if (!res.ok) return;

            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
            const baru = [];
            let ditambah = 0;

            doc.querySelectorAll('.row-pasien').forEach(function (row) {
                const d = bacaPasien(row);
                if (!d) return;
                const kunci = kunciPasien(d);
                if (dikenal.has(kunci)) return;
                dikenal.add(kunci);

                // Pasien yang sama (No. RM sama) dengan kunjungan baru: baris lamanya diganti
                let dipakaiLama = false;
                document.querySelectorAll('.row-pasien').forEach(function (lama) {
                    const dl = bacaPasien(lama);
                    if (!dl || dl.no_rm !== d.no_rm) return;
                    if (pasienAktif && pasienAktif.row === lama) {
                        // Sedang dibuka petugas: jangan dibuang, cukup perbarui datanya
                        lama.setAttribute('data-pasien', row.getAttribute('data-pasien'));
                        lama.classList.add('row-baru');
                        pasienAktif.data = d;
                        dipakaiLama = true;
                    } else {
                        lama.remove();
                    }
                });

                if (!dipakaiLama) {
                    const salin = document.importNode(row, true);
                    salin.classList.add('row-baru');
                    tbodyDaftar.insertBefore(salin, document.getElementById('rowKosong'));
                }
                ditambah++;

                const r0 = Array.isArray(d.riwayat) ? d.riwayat[0] : null;
                if (r0 && (r0.menunggu || (!r0.hasil && tglSaja(r0.tgl) === HARI_INI))) baru.push(d);
            });

            console.debug('[notif] dicek:', new Date().toLocaleTimeString(),
                '| baris baru:', ditambah, '| pasien menunggu baru:', baru.length);

            if (ditambah) saring();
            if (baru.length) umumkan(baru);
        } catch (e) {
            console.warn('Gagal memeriksa pasien baru:', e);
        }
    }

    btnNotif.addEventListener('click', function () {
        siapkanAudio();
        notifAktif = !notifAktif;
        try { localStorage.setItem('radiologiNotif', notifAktif ? 'on' : 'off'); } catch (e) {}
        tampilBtnNotif();
        if (notifAktif) {
            bunyi(); // contoh suara
            if ('Notification' in window && Notification.permission === 'default') {
                Notification.requestPermission();
            }
        }
    });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { document.title = judulAsli; jumlahBaru = 0; }
    });

    // Untuk uji coba: ketik tesNotifikasi() di Console browser (F12) setelah klik halaman sekali
    window.tesNotifikasi = function () {
        siapkanAudio();
        umumkan([{ nama_pasien: 'Pasien Uji Coba' }]);
    };

    tampilBtnNotif();
    setInterval(cekPasienBaru, INTERVAL_CEK);

    // Saat halaman dibuka: ingatkan bila masih ada pasien yang menunggu pemeriksaan hari ini
    (function ingatkanMenunggu() {
        if (!notifAktif) return;
        const menunggu = [];
        document.querySelectorAll('.row-pasien').forEach(function (row) {
            const d = bacaPasien(row);
            const r0 = d && Array.isArray(d.riwayat) ? d.riwayat[0] : null;
            if (r0 && (r0.menunggu || (!r0.hasil && tglSaja(r0.tgl) === HARI_INI))) menunggu.push(d);
        });
        if (menunggu.length) umumkan(menunggu, 'Pasien menunggu radiologi');
    })();

    document.getElementById('pasienModal')?.addEventListener('click', function (event) {
        if (event.target === this) window.closePasienModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') window.closePasienModal();
    });
})();
</script>
@endsection