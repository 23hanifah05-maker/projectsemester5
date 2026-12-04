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
@endsection

@section('content')

    @php
        // ===== DATA DUMMY (dipakai bila controller belum mengirim $pasien) =====
        if (!isset($pasien) || count($pasien) === 0) {
            $pasien = collect([
                ['no_rm' => 'T123456', 'nama_pasien' => 'TOHIR MAULANA',    'nik' => '3521124508900001', 'tgl_lahir' => '1997-09-11', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Diponegoro',     'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'F123456', 'nama_pasien' => 'FIKRAL ARDI',      'nik' => '3521011205980002', 'tgl_lahir' => '1999-10-12', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Paron Gelung',      'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'M123456', 'nama_pasien' => 'MUHAMMAD IBNU',    'nik' => '3521242410000003', 'tgl_lahir' => '2000-03-02', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Letjen Soetoyo', 'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'T123457', 'nama_pasien' => 'TATIK AYU KUMALA', 'nik' => '521070701870004',  'tgl_lahir' => '1999-02-12', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Ahmad yani',    'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'A123456', 'nama_pasien' => 'ANGGI PUJI',       'nik' => '3521191908950005', 'tgl_lahir' => '2008-10-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Trunojoyo',     'tgl_kunjungan' => '2026-12-02'],
                ['no_rm' => 'S123456', 'nama_pasien' => 'SUTEMI',           'nik' => '521003238923456',  'tgl_lahir' => '2011-11-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Tawun',             'tgl_kunjungan' => '2026-12-02'],
            ])->map(function ($p, $i) {
                $diff = \Carbon\Carbon::parse($p['tgl_lahir'])->diff(now());

                return (object) array_merge([
                    'tempat_lahir'     => 'NGAWI',
                    'umur'             => $diff->y . ' Th ' . $diff->m . ' Bl ' . $diff->d . ' Hr',
                    'agama'            => 'ISLAM',
                    'pendidikan'       => 'S1',
                    'pekerjaan'        => 'SWASTA',
                    'no_hp'            => '08812673' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'suku'             => 'JAWA',
                    'bangsa'           => 'INDONESIA',
                    'bahasa'           => 'INDONESIA',
                    'kelurahan'        => 'NGAWI',
                    'kecamatan'        => 'NGAWI',
                    'kabupaten'        => 'NGAWI',
                    'provinsi'         => 'JAWA TIMUR',
                    'kode_pos'         => '63211',
                    'pembayaran'       => 'BPJS',
                    'pj_nama'          => 'LUVITA DEWI',
                    'pj_hubungan'      => 'ISTRI',
                    'pj_jenis_kelamin' => 'PEREMPUAN',
                    'pj_no_hp'         => '0810930226321',
                ], $p);
            });
        }
    @endphp

    {{-- ===== TAMPILAN 1: DAFTAR PASIEN ===== --}}
    <div id="viewDaftar">
    <div class="panel">

        <div class="panel-head">
            <a href="#" class="master-data-title">Daftar Pasien</a>
        </div>

        <form method="GET" action="{{ route('radiologi.index') }}" class="filter-row">
            <div class="filter-item">
                <label>Periode</label>
                <input type="date" name="dari" id="tanggalDariRadiologi" value="{{ request('dari') }}">
                <span>s.d</span>
                <input type="date" name="sampai" id="tanggalSampaiRadiologi" value="{{ request('sampai') }}">
            </div>

            <div class="filter-item filter-keyword">
                <label for="inputKeyword">Keyword</label>
                <input type="text" id="inputKeyword" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nama, NIK, atau No. RM">
            </div>
        </form>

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
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pasien as $index => $item)
                    <tr class="row-pasien" data-pasien='@json($item)'>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->no_rm }}</td>
                        <td>{{ $item->nama_pasien }}</td>
                        <td>{{ $item->nik }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->tgl_lahir)->format('d-m-Y') }}</td>
                        <td>{{ $item->jenis_kelamin ?? '-' }}</td>
                        <td>{{ $item->alamat }}</td>
                        <td>{{ !empty($item->tgl_kunjungan) ? \Carbon\Carbon::parse($item->tgl_kunjungan)->format('d-m-Y') : '-' }}</td>
                        <td>{{ $item->pembayaran ?? '-' }}</td>
                        <td class="aksi-cell">
                            <div class="aksi-wrap">
                                <button type="button" class="btn-aksi" title="Lihat Detail" onclick="bukaDetailPasien(this, event)">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    @for ($i = 0; $i < 6; $i++)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                            <td class="aksi-cell"></td>
                        </tr>
                    @endfor
                @endforelse
            </tbody>
        </table>

    </div>
    </div>

    {{-- ===== TAMPILAN 2: FORM RADIOLOGI (file terpisah, tanpa @extends/@include di dalamnya) ===== --}}
    @include('radiologi.riwayat-kunjungan')

    {{-- ===== MODAL DATA PASIEN (ikon mata) ===== --}}
    <div class="dp-overlay" id="pasienModal">
        <div class="dp-box">
            <div class="dp-header">
                <h3>Data Pasien</h3>
                <button type="button" class="dp-close" onclick="closePasienModal()">&times;</button>
            </div>

            <div class="dp-section">
                <div class="dp-section-title">Identitas Pasien</div>
                <div class="dp-grid">
                    <div class="dp-row"><span class="dp-label">No. Rekam Medis</span><span>:</span><span id="m-no-rm"></span></div>
                    <div class="dp-row"><span class="dp-label">No. HP</span><span>:</span><span id="m-hp"></span></div>
                    <div class="dp-row"><span class="dp-label">Nama Lengkap</span><span>:</span><span id="m-nama"></span></div>
                    <div class="dp-row"><span class="dp-label">Suku</span><span>:</span><span id="m-suku"></span></div>
                    <div class="dp-row"><span class="dp-label">NIK</span><span>:</span><span id="m-nik"></span></div>
                    <div class="dp-row"><span class="dp-label">Bangsa</span><span>:</span><span id="m-bangsa"></span></div>
                    <div class="dp-row"><span class="dp-label">Tempat/Tgl Lahir</span><span>:</span><span id="m-ttl"></span></div>
                    <div class="dp-row"><span class="dp-label">Bahasa</span><span>:</span><span id="m-bahasa"></span></div>
                    <div class="dp-row"><span class="dp-label">Umur</span><span>:</span><span id="m-umur"></span></div>
                    <div class="dp-row"><span class="dp-label">Alamat</span><span>:</span><span id="m-alamat"></span></div>
                    <div class="dp-row"><span class="dp-label">Jenis Kelamin</span><span>:</span><span id="m-jk"></span></div>
                    <div class="dp-row"><span class="dp-label">Kelurahan</span><span>:</span><span id="m-kelurahan"></span></div>
                    <div class="dp-row"><span class="dp-label">Agama</span><span>:</span><span id="m-agama"></span></div>
                    <div class="dp-row"><span class="dp-label">Kecamatan</span><span>:</span><span id="m-kecamatan"></span></div>
                    <div class="dp-row"><span class="dp-label">Pendidikan</span><span>:</span><span id="m-pendidikan"></span></div>
                    <div class="dp-row"><span class="dp-label">Kota/Kabupaten</span><span>:</span><span id="m-kabupaten"></span></div>
                    <div class="dp-row"><span class="dp-label">Pekerjaan</span><span>:</span><span id="m-pekerjaan"></span></div>
                    <div class="dp-row"><span class="dp-label">Provinsi</span><span>:</span><span id="m-provinsi"></span></div>
                    <div class="dp-row"></div>
                    <div class="dp-row"><span class="dp-label">Kode Pos</span><span>:</span><span id="m-kodepos"></span></div>
                    <div class="dp-row"></div>
                    <div class="dp-row"><span class="dp-label">Pembayaran</span><span>:</span><span id="m-pembayaran"></span></div>
                </div>
            </div>

            <div class="dp-section">
                <div class="dp-section-title">Penanggung Jawab</div>
                <div class="dp-grid">
                    <div class="dp-row"><span class="dp-label">Nama</span><span>:</span><span id="m-pj-nama"></span></div>
                    <div class="dp-row"><span class="dp-label">Hubungan</span><span>:</span><span id="m-pj-hubungan"></span></div>
                    <div class="dp-row"><span class="dp-label">Jenis Kelamin</span><span>:</span><span id="m-pj-jk"></span></div>
                    <div class="dp-row"><span class="dp-label">No. HP</span><span>:</span><span id="m-pj-hp"></span></div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('extra-js')
<script>
(function () {
    // ---------- Batas tanggal: "sampai" tidak boleh lebih kecil dari "dari" ----------
    const dari = document.getElementById('tanggalDariRadiologi');
    const sampai = document.getElementById('tanggalSampaiRadiologi');
    if (dari && sampai) {
        const atur = function () {
            if (dari.value) {
                sampai.min = dari.value;
                if (sampai.value && sampai.value < dari.value) sampai.value = dari.value;
            } else {
                sampai.removeAttribute('min');
            }
        };
        atur();
        dari.addEventListener('change', atur);
    }

    // ---------- Helper ----------
    const kosong = (v) => v === null || v === undefined || v === '';
    const val = (v) => kosong(v) ? '-' : v;

    // "29 Th 2 Bl 23 Hr" => "29"
    function formatUmur(umur) {
        if (kosong(umur)) return '-';
        const tahun = parseInt(umur, 10);
        return isNaN(tahun) ? umur : String(tahun);
    }

    function bacaPasien(row) {
        try {
            return JSON.parse(row.getAttribute('data-pasien'));
        } catch (error) {
            console.error('Data pasien tidak valid:', error);
            return null;
        }
    }

    // ---------- Modal Data Pasien ----------
    function isiDetail(d) {
        const set = (id, nilai) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val(nilai);
        };

        set('m-no-rm', d.no_rm);
        set('m-hp', d.no_hp);
        set('m-nama', d.nama_pasien);
        set('m-suku', d.suku);
        set('m-nik', d.nik);
        set('m-bangsa', d.bangsa);
        set('m-ttl', val(d.tempat_lahir) + '/ ' + val(d.tgl_lahir));
        set('m-bahasa', d.bahasa);
        set('m-umur', d.umur);
        set('m-alamat', d.alamat);
        set('m-jk', d.jenis_kelamin);
        set('m-kelurahan', d.kelurahan);
        set('m-agama', d.agama);
        set('m-kecamatan', d.kecamatan);
        set('m-pendidikan', d.pendidikan);
        set('m-kabupaten', d.kabupaten);
        set('m-pekerjaan', d.pekerjaan);
        set('m-provinsi', d.provinsi);
        set('m-kodepos', d.kode_pos);
        set('m-pembayaran', d.pembayaran);
        set('m-pj-nama', d.pj_nama);
        set('m-pj-hubungan', d.pj_hubungan);
        set('m-pj-jk', d.pj_jenis_kelamin);
        set('m-pj-hp', d.pj_no_hp);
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

    // ---------- Klik baris => Data Pasien + Form Radiologi ----------
    function isiDataPasienForm(d) {
        const set = (id, nilai) => {
            const el = document.getElementById(id);
            if (el) el.value = nilai;
        };

        set('r-no-rm', val(d.no_rm));
        set('r-nama',  val(d.nama_pasien));
        set('r-jk',    val(d.jenis_kelamin));
        set('r-ttl',   val(d.tempat_lahir) + '/' + val(d.tgl_lahir));
        set('r-umur',  formatUmur(d.umur));
        set('r-hp',    val(d.no_hp));
    }

    function tampilkanDaftar() {
        const riwayat = document.getElementById('viewRiwayat');
        if (riwayat) riwayat.style.display = 'none';
        document.getElementById('viewDaftar').style.display = '';
    }

    function bukaRiwayat(row) {
        const data = bacaPasien(row);
        const riwayat = document.getElementById('viewRiwayat');
        if (!data || !riwayat) return;

        isiDataPasienForm(data);
        if (typeof window.rfReset === 'function') window.rfReset();

        document.getElementById('viewDaftar').style.display = 'none';
        riwayat.style.display = '';
        window.scrollTo(0, 0);
        history.pushState({ riwayat: true }, '', '#riwayat');
    }

    function kembaliKeDaftar() {
        if (history.state && history.state.riwayat) {
            history.back(); // memicu popstate => tampilkanDaftar()
        } else {
            tampilkanDaftar();
        }
    }

    window.addEventListener('popstate', tampilkanDaftar);

    // Bila di-refresh saat di #riwayat, kembali ke daftar
    if (location.hash === '#riwayat') {
        history.replaceState(null, '', location.pathname + location.search);
    }

    document.getElementById('rfBtnKembali')?.addEventListener('click', kembaliKeDaftar);

    document.querySelectorAll('.row-pasien').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('.aksi-cell')) return;
            bukaRiwayat(row);
        });
    });

    document.getElementById('pasienModal')?.addEventListener('click', function (event) {
        if (event.target === this) window.closePasienModal();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') window.closePasienModal();
    });

    // ---------- Pencarian keyword (sisi klien) ----------
    document.getElementById('inputKeyword')?.addEventListener('input', function () {
        const keyword = this.value.trim().toLowerCase();
        document.querySelectorAll('.row-pasien').forEach(function (row) {
            const d = bacaPasien(row) || {};
            const gabungan = ((d.nama_pasien || '') + ' ' + (d.nik || '') + ' ' + (d.no_rm || '')).toLowerCase();
            row.style.display = gabungan.includes(keyword) ? '' : 'none';
        });
    });

    document.querySelector('.filter-row')?.addEventListener('submit', function (e) { e.preventDefault(); });
})();
</script>
@endsection