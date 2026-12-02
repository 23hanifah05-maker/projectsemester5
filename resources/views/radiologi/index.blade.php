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
                ['no_rm' => 'T123456', 'nama_pasien' => 'TOHIR MAULANA',    'nik' => '3521124508900001', 'tgl_lahir' => '1997-09-11', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Diponegoro',     'status' => 'Diperiksa'],
                ['no_rm' => 'F123456', 'nama_pasien' => 'FIKRAL ARDI',      'nik' => '3521011205980002', 'tgl_lahir' => '1999-10-12', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Paron Gelung',      'status' => 'Selesai'],
                ['no_rm' => 'M123456', 'nama_pasien' => 'MUHAMMAD IBNU',    'nik' => '3521242410000003', 'tgl_lahir' => '2000-03-02', 'jenis_kelamin' => 'Laki-Laki', 'alamat' => 'Jl. Letjen Soetoyo', 'status' => 'Selesai'],
                ['no_rm' => 'T123457', 'nama_pasien' => 'TATIK AYU KUMALA', 'nik' => '521070701870004',  'tgl_lahir' => '1999-02-12', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Jl. Ahmad yani',    'status' => 'Selesai'],
                ['no_rm' => 'A123456', 'nama_pasien' => 'ANGGI PUJI',       'nik' => '3521191908950005', 'tgl_lahir' => '2008-10-11', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Jl. Trunojoyo',     'status' => 'Selesai'],
                ['no_rm' => 'S123456', 'nama_pasien' => 'SUTEMI',           'nik' => '521003238923456',  'tgl_lahir' => '2011-11-11', 'jenis_kelamin' => 'Perempuan',  'alamat' => 'Tawun',             'status' => 'Selesai'],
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
                    <th>Status</th>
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
                        <td>{{ $item->status ?? '-' }}</td>
                        <td class="aksi-cell">
                            <div class="aksi-wrap">
                                {{-- Detail --}}
                                <button type="button" class="btn-aksi" title="Lihat Detail" onclick="bukaDetail(this)">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                                {{-- Tambah pemeriksaan --}}
                                <button type="button" class="btn-aksi" title="Tambah Pemeriksaan">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                                {{-- Edit --}}
                                <button type="button" class="btn-aksi" title="Edit">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                {{-- Hapus --}}
                                <button type="button" class="btn-aksi" title="Hapus">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    @for ($i = 0; $i < 6; $i++)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                            <td class="aksi-cell"></td>
                        </tr>
                    @endfor
                @endforelse
            </tbody>
        </table>

    </div>

    {{-- MODAL DETAIL PASIEN --}}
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
                <div class="modal-row"><span class="modal-label">Provinsi</span><span>:</span><span id="m-provinsi"></span></div>
                <div class="modal-row"></div>
                <div class="modal-row"><span class="modal-label">Kode Pos</span><span>:</span><span id="m-kodepos"></span></div>
                <div class="modal-row"></div>
                <div class="modal-row"><span class="modal-label">Pembayaran</span><span>:</span><span id="m-pembayaran"></span></div>
            </div>

            <div class="modal-section-title">Penanggung Jawab</div>
            <div class="modal-grid">
                <div class="modal-row"><span class="modal-label">Nama</span><span>:</span><span id="m-pj-nama"></span></div>
                <div class="modal-row"><span class="modal-label">Hubungan</span><span>:</span><span id="m-pj-hubungan"></span></div>
                <div class="modal-row"><span class="modal-label">Jenis Kelamin</span><span>:</span><span id="m-pj-jk"></span></div>
                <div class="modal-row"><span class="modal-label">No. HP</span><span>:</span><span id="m-pj-hp"></span></div>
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

// ---------- Modal detail pasien ----------
function formatTanggal(tanggal) {
    if (!tanggal) return '-';
    return tanggal; // tampil apa adanya (YYYY-MM-DD) sesuai desain
}

function isiDetail(data) {
    const set = (id, nilai) => {
        document.getElementById(id).textContent =
            (nilai === null || nilai === undefined || nilai === '') ? '-' : nilai;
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

function bukaDetail(button) {
    const row = button.closest('.row-pasien');
    if (!row) return;
    try {
        isiDetail(JSON.parse(row.getAttribute('data-pasien')));
    } catch (error) {
        return;
    }
    document.getElementById('pasienModal').classList.add('show');
}

function closePasienModal() {
    document.getElementById('pasienModal').classList.remove('show');
}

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