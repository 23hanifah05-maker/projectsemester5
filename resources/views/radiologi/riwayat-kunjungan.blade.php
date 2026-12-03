@extends('layouts.app')

@section('title', 'Radiologi - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-radiation"></i>
@endsection
@section('header-title', 'Radiologi')

@section('extra-css')
    {{-- Pakai CSS yang sama dengan halaman lain --}}
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/radiologi.css') }}?v={{ @filemtime(public_path('css/radiologi.css')) }}">
@endsection

@section('content')

    @php
        // ===== DATA DUMMY =====
        // Dipakai hanya bila controller belum mengirim data pasien.
        // Hapus blok ini bila data asli dari database sudah dikirim controller.
        if (!isset($pasien) || count($pasien) === 0) {
            $pasien = collect([
                ['no_rm' => 'T123456', 'nama_pasien' => 'TOHIR MAULANA',    'nik' => '3521124508900001', 'tgl_lahir' => '1997-09-11', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Diponegoro',     'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'F123456', 'nama_pasien' => 'FIKRAL ARDI',      'nik' => '3521011205980002', 'tgl_lahir' => '1999-10-12', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Paron Gelung',      'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'M123456', 'nama_pasien' => 'MUHAMMAD IBNU',    'nik' => '3521242410000003', 'tgl_lahir' => '2000-03-02', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Letjen Soetoyo', 'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'T123457', 'nama_pasien' => 'TATIK AYU KUMALA', 'nik' => '521070701870004',  'tgl_lahir' => '1999-02-12', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Jl. Ahmad yani',    'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'A123456', 'nama_pasien' => 'ANGGI PUJI',       'nik' => '3521191908950005', 'tgl_lahir' => '2008-10-11', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Jl. Trunojoyo',     'tgl_kunjungan' => '2026-12-02'],
                ['no_rm' => 'S123456', 'nama_pasien' => 'SUTEMI',           'nik' => '521003238923456',  'tgl_lahir' => '2011-11-11', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Tawun',             'tgl_kunjungan' => '2026-12-02'],
            ])->map(function ($p, $i) {
                $lahir = \Carbon\Carbon::parse($p['tgl_lahir']);
                $diff  = $lahir->diff(now());

                return (object) array_merge([
                    'tempat_lahir' => 'NGAWI',
                    'umur'         => $diff->y . ' Th ' . $diff->m . ' Bl ' . $diff->d . ' Hr',
                    'agama'        => 'ISLAM',
                    'pendidikan'   => 'S1',
                    'pekerjaan'    => 'SWASTA',
                    'no_hp'        => '08812673' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'suku'         => 'JAWA',
                    'bangsa'       => 'INDONESIA',
                    'bahasa'       => 'INDONESIA',
                    'kelurahan'    => 'NGAWI',
                    'kecamatan'    => 'NGAWI',
                    'kabupaten'    => 'NGAWI',
                    'provinsi'     => 'JAWA TIMUR',
                    'kode_pos'     => '63211',
                    'pembayaran'   => 'BPJS',
                    'pj_nama'      => 'LUVITA DEWI',
                    'pj_hubungan'  => 'ISTRI',
                    'pj_jenis_kelamin' => 'PEREMPUAN',
                    'pj_no_hp'     => '0810930226321',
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
                    {{-- Klik baris => Data Pasien + Form Radiologi --}}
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
                                {{-- Hanya ikon mata => modal Data Pasien (detail) --}}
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

    {{-- ===== TAMPILAN 2: DATA PASIEN + FORM RADIOLOGI (file terpisah) ===== --}}
    @include('radiologi.riwayat-kunjungan')

    {{-- MODAL DATA PASIEN (muncul saat ikon mata diklik) --}}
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
// Batas tanggal: "sampai" tidak boleh lebih kecil dari "dari"
(function () {
    const dari = document.getElementById('tanggalDariRadiologi');
    const sampai = document.getElementById('tanggalSampaiRadiologi');
    if (!dari || !sampai) return;

    function aturBatasTanggal() {
        if (dari.value) {
            sampai.min = dari.value;
            if (sampai.value && sampai.value < dari.value) sampai.value = dari.value;
        } else {
            sampai.removeAttribute('min');
        }
    }

    aturBatasTanggal();
    dari.addEventListener('change', aturBatasTanggal);
})();

// ---------- Helper format ----------
function formatTanggal(tanggal) {
    if (!tanggal) return '-';
    return tanggal; // tampil apa adanya (YYYY-MM-DD) sesuai desain
}

// "29 Th 2 Bl 23 Hr" => "29"
function formatUmur(umur) {
    if (umur === null || umur === undefined || umur === '') return '-';
    const tahun = parseInt(umur, 10);
    return isNaN(tahun) ? umur : String(tahun);
}

// ---------- Modal Data Pasien (klik ikon mata) ----------
function isiDetail(data) {
    const set = (id, nilai) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = (nilai === null || nilai === undefined || nilai === '') ? '-' : nilai;
    };

    set('m-no-rm', data.no_rm);
    set('m-hp', data.no_hp);
    set('m-nama', data.nama_pasien);
    set('m-suku', data.suku);
    set('m-nik', data.nik);
    set('m-bangsa', data.bangsa);
    set('m-ttl', (data.tempat_lahir ?? '-') + '/ ' + formatTanggal(data.tgl_lahir));
    set('m-bahasa', data.bahasa);
    set('m-umur', data.umur);
    set('m-alamat', data.alamat);
    set('m-jk', data.jenis_kelamin);
    set('m-kelurahan', data.kelurahan);
    set('m-agama', data.agama);
    set('m-kecamatan', data.kecamatan);
    set('m-pendidikan', data.pendidikan);
    set('m-kabupaten', data.kabupaten);
    set('m-pekerjaan', data.pekerjaan);
    set('m-provinsi', data.provinsi);
    set('m-kodepos', data.kode_pos);
    set('m-pembayaran', data.pembayaran);
    set('m-pj-nama', data.pj_nama);
    set('m-pj-hubungan', data.pj_hubungan);
    set('m-pj-jk', data.pj_jenis_kelamin);
    set('m-pj-hp', data.pj_no_hp);
}

function bukaDataPasien(row) {
    try {
        isiDetail(JSON.parse(row.getAttribute('data-pasien')));
    } catch (error) {
        console.error('Data pasien tidak valid:', error);
        return;
    }
    document.getElementById('pasienModal').classList.add('show');
}

function closePasienModal() {
    document.getElementById('pasienModal').classList.remove('show');
}

function bukaDetailPasien(button, event) {
    if (event) event.stopPropagation();
    const row = button.closest('.row-pasien');
    if (row) bukaDataPasien(row);
}

// ---------- Klik baris => Data Pasien + Form Radiologi ----------
function isiDataPasienForm(data) {
    const val = (v) => (v === null || v === undefined || v === '') ? '-' : v;
    const set = (id, nilai) => {
        const el = document.getElementById(id);
        if (el) el.value = nilai;
    };

    set('r-no-rm', val(data.no_rm));
    set('r-nama',  val(data.nama_pasien));
    set('r-jk',    val(data.jenis_kelamin));
    // Contoh tampilan desain: NGAWI/1997-09-11
    set('r-ttl',   val(data.tempat_lahir) + '/' + val(data.tgl_lahir));
    set('r-umur',  formatUmur(data.umur));
    set('r-hp',    val(data.no_hp));
}

function tampilkanDaftar() {
    document.getElementById('viewRiwayat').style.display = 'none';
    document.getElementById('viewDaftar').style.display = '';
}

function bukaRiwayat(row) {
    let data;
    try {
        data = JSON.parse(row.getAttribute('data-pasien'));
    } catch (error) {
        console.error('Data pasien tidak valid:', error);
        return;
    }
    isiDataPasienForm(data);
    if (typeof window.rfReset === 'function') window.rfReset(); // form kosong, mulai dari langkah 1

    document.getElementById('viewDaftar').style.display = 'none';
    document.getElementById('viewRiwayat').style.display = '';
    window.scrollTo(0, 0);
    // Supaya tombol Back browser juga kembali ke daftar
    history.pushState({ riwayat: true }, '', '#riwayat');
}

// Tombol panah kiri
function kembaliKeDaftar() {
    if (history.state && history.state.riwayat) {
        history.back(); // memicu popstate => tampilkanDaftar()
    } else {
        tampilkanDaftar();
    }
}

window.addEventListener('popstate', tampilkanDaftar);

// Bila halaman di-refresh saat di #riwayat, kembali ke daftar
if (location.hash === '#riwayat') {
    history.replaceState(null, '', location.pathname + location.search);
}

document.getElementById('rfBtnKembali')?.addEventListener('click', kembaliKeDaftar);

// ---------- Sisakan hanya 1 tombol panah kembali (#rfBtnKembali) ----------
// Tombol "Kembali" di Step 2 (ikon fa-arrow-left-long) tidak ikut terhapus.
function hapusTombolKembaliDobel() {
    document.querySelectorAll('.rp-back, button:has(> .fa-arrow-left), a:has(> .fa-arrow-left)').forEach(function (el) {
        if (el.id !== 'rfBtnKembali') el.remove();
    });
}
hapusTombolKembaliDobel();
// Jaga-jaga bila tombol dobel dibuat belakangan oleh script lain
document.addEventListener('DOMContentLoaded', hapusTombolKembaliDobel);
window.addEventListener('load', hapusTombolKembaliDobel);

document.querySelectorAll('.row-pasien').forEach(function (row) {
    row.addEventListener('click', function (event) {
        if (event.target.closest('.aksi-cell')) return;
        bukaRiwayat(row);
    });
});

document.getElementById('pasienModal')?.addEventListener('click', function (event) {
    if (event.target === this) closePasienModal();
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closePasienModal();
});

// Pencarian keyword di sisi klien
document.getElementById('inputKeyword')?.addEventListener('input', function () {
    const keyword = this.value.trim().toLowerCase();
    document.querySelectorAll('.row-pasien').forEach(function (row) {
        const data = JSON.parse(row.getAttribute('data-pasien'));
        const gabungan = ((data.nama_pasien || '') + ' ' + (data.nik || '') + ' ' + (data.no_rm || '')).toLowerCase();
        row.style.display = gabungan.includes(keyword) ? '' : 'none';
    });
});

document.querySelector('.filter-row')?.addEventListener('submit', e => e.preventDefault());
</script>
@endsection