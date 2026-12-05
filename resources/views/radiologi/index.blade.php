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
                ['no_rm' => 'T123456', 'nama_pasien' => 'Tohir Maulana',    'nik' => '3521124508900001', 'tgl_lahir' => '1997-09-11', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Jl. Diponegoro',     'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'F123456', 'nama_pasien' => 'Fikral Ardi',      'nik' => '3521011205980002', 'tgl_lahir' => '1999-10-12', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Paron Gelung',      'tgl_kunjungan' => '2026-12-04'],
                ['no_rm' => 'M123456', 'nama_pasien' => 'Muhammad Ibnu',    'nik' => '3521242410000003', 'tgl_lahir' => '2000-03-02', 'jenis_kelamin' => 'Laki-laki', 'alamat' => 'Jl. Letjen Soetoyo', 'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'T123457', 'nama_pasien' => 'Tatik Ayu Kumala', 'nik' => '521070701870004',  'tgl_lahir' => '1999-02-12', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Ahmad yani',    'tgl_kunjungan' => '2026-12-03'],
                ['no_rm' => 'A123456', 'nama_pasien' => 'Anggi Puji',       'nik' => '3521191908950005', 'tgl_lahir' => '2008-10-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Jl. Trunojoyo',     'tgl_kunjungan' => '2026-12-02'],
                ['no_rm' => 'S123456', 'nama_pasien' => 'Sutemi',           'nik' => '521003238923456',  'tgl_lahir' => '2011-11-11', 'jenis_kelamin' => 'Perempuan', 'alamat' => 'Tawun',             'tgl_kunjungan' => '2026-12-02'],
            ])->map(function ($p, $i) {
                $diff = \Carbon\Carbon::parse($p['tgl_lahir'])->diff(now());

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
                    'riwayat'          => [
                        ['tgl' => '2026-12-04', 'poli' => 'Radiologi'],
                        ['tgl' => '2026-11-20', 'poli' => 'Saraf'],
                        ['tgl' => '2026-11-19', 'poli' => 'Obgyn'],
                        ['tgl' => '2026-11-08', 'poli' => 'Jantung'],
                        ['tgl' => '2026-11-05', 'poli' => 'Jiwa'],
                        ['tgl' => '2026-11-03', 'poli' => 'Saraf'],
                    ],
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
                        <th>Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pasien as $index => $item)
                        <tr class="row-pasien"
                            data-pasien="{{ json_encode($item, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}">
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $item->no_rm }}</td>
                            <td>{{ $item->nama_pasien }}</td>
                            {{-- NIK disamarkan: 4 digit awal tampil, sisanya X (sama seperti Pendaftaran) --}}
                            <td>{{ \App\Helpers\Mask::nik($item->nik, 4, 'X') }}</td>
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
                        <tr>
                            <td colspan="10" class="td-kosong">Data pasien tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    </div>
    </div>

    {{-- ===== TAMPILAN 2: FORM RADIOLOGI (file terpisah, tanpa @extends/@include di dalamnya) ===== --}}
    @include('radiologi.riwayat-kunjungan')

    {{-- ===== MODAL DATA PASIEN (ikon mata) - memakai class yang sama dengan Pendaftaran ===== --}}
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
</script>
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

    // "2000-03-02" => "02-03-2000" (sama seperti Pendaftaran)
    function formatTanggal(tanggal) {
        if (kosong(tanggal)) return '-';
        const bagian = String(tanggal).substring(0, 10).split('-');
        if (bagian.length !== 3) return tanggal;
        return bagian[2] + '-' + bagian[1] + '-' + bagian[0];
    }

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
        set('m-ttl', val(d.tempat_lahir) + ' / ' + formatTanggal(d.tgl_lahir));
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
        set('m-poli', d.poli);
        set('m-dokter', d.dokter);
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

    // ---------- Navigasi 3 tampilan: Daftar -> Riwayat Kunjungan -> Form Radiologi ----------
    const viewDaftar = document.getElementById('viewDaftar');
    const viewRiwayat = document.getElementById('viewRiwayat');
    const viewForm = document.getElementById('viewForm');

    function tampilkan(nama) {
        if (viewDaftar) viewDaftar.style.display = nama === 'daftar' ? '' : 'none';
        if (viewRiwayat) viewRiwayat.style.display = nama === 'riwayat' ? '' : 'none';
        if (viewForm) viewForm.style.display = nama === 'form' ? '' : 'none';
        window.scrollTo(0, 0);
    }

    // Isi Data Pasien di halaman Riwayat (rk-*) dan di Form Radiologi (r-*)
    function isiDataPasien(d) {
        const nilai = {
            'no-rm': val(d.no_rm),
            'ttl':   val(d.tempat_lahir) + ', ' + formatTanggal(d.tgl_lahir),
            'nama':  val(d.nama_pasien),
            'umur':  val(d.umur),
            'jk':    val(d.jenis_kelamin),
            'hp':    val(d.no_hp)
        };

        Object.keys(nilai).forEach(function (kunci) {
            ['rk-', 'r-'].forEach(function (awalan) {
                const el = document.getElementById(awalan + kunci);
                if (el) el.value = nilai[kunci];
            });
        });

        isiRiwayat(d.riwayat);
    }

    // Tabel Riwayat Kunjungan: setiap baris (tanggal / poli) bisa diklik => Form Radiologi
    function isiRiwayat(daftar) {
        const tbody = document.getElementById('rkBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!Array.isArray(daftar) || daftar.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'rk-kosong';
            td.textContent = 'Belum ada riwayat kunjungan.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        const buatLink = function (teks) {
            const a = document.createElement('a');
            a.href = '#form';
            a.className = 'rk-link';
            a.textContent = teks;
            a.addEventListener('click', function (e) { e.preventDefault(); });
            return a;
        };

        daftar.forEach(function (r, i) {
            const tr = document.createElement('tr');
            tr.className = 'rk-row';
            tr.title = 'Klik untuk membuka Form Radiologi';

            const tdNo = document.createElement('td');
            tdNo.textContent = i + 1;

            const tdTgl = document.createElement('td');
            tdTgl.appendChild(buatLink(formatTanggal(r.tgl)));

            const tdPoli = document.createElement('td');
            tdPoli.appendChild(buatLink(val(r.poli)));

            tr.appendChild(tdNo);
            tr.appendChild(tdTgl);
            tr.appendChild(tdPoli);
            tr.addEventListener('click', function () { bukaForm(r); });
            tbody.appendChild(tr);
        });
    }

    function bukaRiwayat(row) {
        const data = bacaPasien(row);
        if (!data || !viewRiwayat) return;

        isiDataPasien(data);
        tampilkan('riwayat');
        history.pushState({ tampil: 'riwayat' }, '', '#riwayat');
    }

    function bukaForm() {
        if (!viewForm) return;
        if (typeof window.rfReset === 'function') window.rfReset();
        tampilkan('form');
        history.pushState({ tampil: 'form' }, '', '#form');
    }

    function kembaliKeDaftar() {
        if (history.state && history.state.tampil === 'riwayat') {
            history.back();
        } else {
            tampilkan('daftar');
        }
    }

    function kembaliKeRiwayat() {
        if (history.state && history.state.tampil === 'form') {
            history.back();
        } else {
            tampilkan('riwayat');
        }
    }

    window.addEventListener('popstate', function (event) {
        tampilkan((event.state && event.state.tampil) || 'daftar');
    });

    // Bila di-refresh saat di #riwayat / #form, kembali ke daftar
    if (location.hash === '#riwayat' || location.hash === '#form') {
        history.replaceState(null, '', location.pathname + location.search);
    }

    document.getElementById('rkBtnKembali')?.addEventListener('click', kembaliKeDaftar);
    document.getElementById('rfBtnKembali')?.addEventListener('click', kembaliKeRiwayat);

    // Panah kembali di luar halaman riwayat / form (duplikat dari file lain) disembunyikan
    (function rapikanPanah() {
        const wadah = (viewDaftar && viewDaftar.parentElement) || document.body;
        const kandidat = new Set();

        wadah.querySelectorAll('.rp-back').forEach(function (el) { kandidat.add(el); });
        wadah.querySelectorAll('.fa-arrow-left').forEach(function (ikon) {
            const tombol = ikon.closest('button, a');
            if (tombol) kandidat.add(tombol);
        });

        kandidat.forEach(function (el) {
            const dipakai = (viewRiwayat && viewRiwayat.contains(el)) || (viewForm && viewForm.contains(el));
            if (!dipakai) el.style.setProperty('display', 'none', 'important');
        });
    })();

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