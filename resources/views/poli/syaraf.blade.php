@extends('layouts.app')

@section('title', ($poli->nama_poli ?? 'Poli Syaraf') . ' - Klinik Utama Merah Putih')

@section('header-icon')
    <i class="fa-solid fa-stethoscope"></i>
@endsection

@section('header-title', $poli->nama_poli ?? 'Poli Saraf')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/syaraf.css') }}?v={{ @filemtime(public_path('css/syaraf.css')) }}">

    <style>
        /* =====================================================
           STATUS PASIEN: 2 BULATAN
           Kuning = selesai koding (kode ICD sudah disimpan)
           Hijau  = selesai pelayanan (SOAP / Assessment sudah disimpan)
           Abu-abu = belum
           ===================================================== */
        .status-dots {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-left: 10px;
            vertical-align: middle;
        }

        .status-dot {
            display: inline-block;
            flex: 0 0 auto;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #d9d9d9;
            border: 1px solid #c4c4c4;
            box-sizing: border-box;
            transition: background .15s, border-color .15s, box-shadow .15s;
        }

        .status-dot.koding.on {
            background: #f5b700;
            border-color: #d99f00;
            box-shadow: 0 0 0 2px rgba(245, 183, 0, .25);
        }

        .status-dot.assesment.on {
            background: #28a745;
            border-color: #1e8e3a;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, .25);
        }

        /* =====================================================
           TABEL DAFTAR PASIEN
           NIK satu baris, ALAMAT yang boleh turun ke bawah
           (!important dipakai untuk menimpa table-layout: fixed
            dari pendaftaran.css / syaraf.css)
           ===================================================== */

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .table-wrap table.table-pendaftaran {
            width: 100% !important;
            table-layout: auto !important;   /* lebar kolom mengikuti isi */
        }

        /* Kolom yang TIDAK boleh turun baris */
        .table-wrap table.table-pendaftaran th.col-nik,
        .table-wrap table.table-pendaftaran td.col-nik,
        .table-wrap table.table-pendaftaran td.col-nowrap,
        .table-wrap table.table-pendaftaran td:nth-child(1),
        .table-wrap table.table-pendaftaran td:nth-child(2),
        .table-wrap table.table-pendaftaran td.aksi-cell {
            white-space: nowrap !important;
            width: auto !important;
        }

        /* Kolom No tidak perlu lebar */
        .table-wrap table.table-pendaftaran th:nth-child(1),
        .table-wrap table.table-pendaftaran td:nth-child(1) {
            width: 1% !important;
        }

        /* ALAMAT: rata kiri, panjang -> turun ke bawah */
        .table-wrap table.table-pendaftaran td.col-alamat {
            text-align: left !important;
            white-space: normal !important;
            word-break: break-word;
            width: 150px !important;
            min-width: 120px;
            line-height: 1.35;
        }

        /* ---------- Tampilan baris & sel (disamakan dengan Master Data) ---------- */
        .table-wrap table.table-pendaftaran {
            border-collapse: collapse;
        }

        .table-wrap table.table-pendaftaran th,
        .table-wrap table.table-pendaftaran td {
            padding: 8px 6px;
            vertical-align: middle;
            text-align: center;
            font-size: 12.5px;
            border: 1px solid #ececec;
        }

        .table-wrap table.table-pendaftaran th {
            white-space: nowrap;
            line-height: 1.2;
            font-size: 12.5px;
            word-break: normal !important;
            overflow-wrap: normal !important;
        }

        /* Header yang dua baris (Jenis Kelamin, Tgl. Kunjungan) boleh turun */
        .table-wrap table.table-pendaftaran th:nth-child(6),
        .table-wrap table.table-pendaftaran th:nth-child(8) {
            white-space: normal;
        }

        .table-wrap table.table-pendaftaran tbody tr:nth-child(even) { background: #fafafa; }
        .table-wrap table.table-pendaftaran tbody tr:nth-child(odd)  { background: #fff; }
        .table-wrap table.table-pendaftaran tbody tr.row-pasien:hover {
            background: #fff4f4;
            cursor: pointer;
        }

        /* Kolom Aksi: tombol & bulatan status sejajar tengah */
        .table-wrap table.table-pendaftaran td.aksi-cell .aksi-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .table-wrap table.table-pendaftaran .status-dots { margin-left: 0; gap: 5px; }
        .table-wrap table.table-pendaftaran .status-dot { width: 16px; height: 16px; }
        .table-wrap table.table-pendaftaran .btn-aksi { transform: scale(.85); }

        /* Nama pasien & pembayaran tidak perlu turun baris */
        .table-wrap table.table-pendaftaran td:nth-child(3),
        .table-wrap table.table-pendaftaran td:nth-child(9) { white-space: nowrap; }

        /* ---------- Kolom Aksi: hanya selebar isinya ---------- */
        .table-wrap table.table-pendaftaran th:nth-child(10),
        .table-wrap table.table-pendaftaran td.aksi-cell {
            width: 1% !important;
            padding-left: 8px;
            padding-right: 8px;
        }

        /* Sisa ruang tabel diberikan ke Alamat, bukan ke Aksi */
        .table-wrap table.table-pendaftaran th:nth-child(7),
        .table-wrap table.table-pendaftaran td.col-alamat {
            width: 28% !important;
        }

        /* Hindari scroll samping yang tidak perlu */
        .table-wrap table.table-pendaftaran { min-width: 0 !important; }
    </style>
@endsection

@section('content')

    {{-- DATA DUMMY PASIEN POLI SYARAF (hanya dipakai bila controller tidak mengirim $pasien) --}}
    @php
        $pasien = $pasien ?? [
            (object) [
                'no_rm' => 'RM-0001',
                'nama_pasien' => 'Budi Santoso',
                'nik' => '3515010101800001',
                'tgl_lahir' => '1980-01-01',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Merdeka No. 10',
                'no_hp' => '081234567890',
                'tempat_lahir' => 'Sidoarjo',
                'suku' => 'Jawa',
                'bangsa' => 'Indonesia',
                'bahasa' => 'Indonesia',
                'umur' => '46 Tahun',
                'kelurahan' => 'Sidokare',
                'agama' => 'Islam',
                'kecamatan' => 'Sidoarjo',
                'pendidikan' => 'SMA',
                'kabupaten' => 'Sidoarjo',
                'pekerjaan' => 'Wiraswasta',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61215',
                'pembayaran' => 'Umum',
                'poli' => 'Poli Syaraf',
                'dokter' => '',
                'status' => 'Sudah Terdaftar',
                'status_periksa' => 'periksa',
                'status_koding' => false,
                'pj_nama' => 'Siti Aminah',
                'pj_hubungan' => 'Istri',
                'pj_jenis_kelamin' => 'Perempuan',
                'pj_no_hp' => '081298765432',
            ],
            (object) [
                'no_rm' => 'RM-0003',
                'nama_pasien' => 'Andi Pratama',
                'nik' => '3515031503900003',
                'tgl_lahir' => '1990-03-15',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Kartini No. 8',
                'no_hp' => '082112223333',
                'tempat_lahir' => 'Malang',
                'suku' => 'Jawa',
                'bangsa' => 'Indonesia',
                'bahasa' => 'Indonesia',
                'umur' => '36 Tahun',
                'kelurahan' => 'Pucang',
                'agama' => 'Islam',
                'kecamatan' => 'Sidoarjo',
                'pendidikan' => 'D3',
                'kabupaten' => 'Sidoarjo',
                'pekerjaan' => 'Karyawan',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61219',
                'pembayaran' => 'Umum',
                'poli' => 'Poli Syaraf',
                'dokter' => '',
                'status' => 'Sudah Terdaftar',
                'status_periksa' => 'periksa',
                'status_koding' => false,
                'pj_nama' => 'Dewi Lestari',
                'pj_hubungan' => 'Istri',
                'pj_jenis_kelamin' => 'Perempuan',
                'pj_no_hp' => '082233445566',
            ],
            (object) [
                'no_rm' => 'RM-0005',
                'nama_pasien' => 'Rudi Hartono',
                'nik' => '3515051206750005',
                'tgl_lahir' => '1975-06-12',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Gajah Mada No. 21',
                'no_hp' => '081377889900',
                'tempat_lahir' => 'Mojokerto',
                'suku' => 'Jawa',
                'bangsa' => 'Indonesia',
                'bahasa' => 'Indonesia',
                'umur' => '51 Tahun',
                'kelurahan' => 'Taman',
                'agama' => 'Islam',
                'kecamatan' => 'Taman',
                'pendidikan' => 'SMA',
                'kabupaten' => 'Sidoarjo',
                'pekerjaan' => 'Pedagang',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61257',
                'pembayaran' => 'Umum',
                'poli' => 'Poli Syaraf',
                'dokter' => '',
                'status' => 'Sudah Terdaftar',
                'status_periksa' => 'periksa',
                'status_koding' => false,
                'pj_nama' => 'Lina Marlina',
                'pj_hubungan' => 'Istri',
                'pj_jenis_kelamin' => 'Perempuan',
                'pj_no_hp' => '081366778899',
            ],
            (object) [
                'no_rm' => 'RM-0007',
                'nama_pasien' => 'Fajar Ramadhan',
                'nik' => '3515071801980007',
                'tgl_lahir' => '1998-01-18',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Sunan Ampel No. 7',
                'no_hp' => '083811223344',
                'tempat_lahir' => 'Sidoarjo',
                'suku' => 'Jawa',
                'bangsa' => 'Indonesia',
                'bahasa' => 'Indonesia',
                'umur' => '28 Tahun',
                'kelurahan' => 'Waru',
                'agama' => 'Islam',
                'kecamatan' => 'Waru',
                'pendidikan' => 'S1',
                'kabupaten' => 'Sidoarjo',
                'pekerjaan' => 'Teknisi',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61256',
                'pembayaran' => 'BPJS',
                'poli' => 'Poli Syaraf',
                'dokter' => '',
                'status' => 'Sudah Terdaftar',
                'status_periksa' => 'periksa',
                'status_koding' => false,
                'pj_nama' => 'Nur Aisyah',
                'pj_hubungan' => 'Ibu',
                'pj_jenis_kelamin' => 'Perempuan',
                'pj_no_hp' => '083855667788',
            ],
            (object) [
                'no_rm' => 'RM-0009',
                'nama_pasien' => 'Agus Setiawan',
                'nik' => '3515092206700009',
                'tgl_lahir' => '1970-06-22',
                'jenis_kelamin' => 'Laki-laki',
                'alamat' => 'Jl. Diponegoro No. 44',
                'no_hp' => '081245678901',
                'tempat_lahir' => 'Surabaya',
                'suku' => 'Jawa',
                'bangsa' => 'Indonesia',
                'bahasa' => 'Indonesia',
                'umur' => '56 Tahun',
                'kelurahan' => 'Porong',
                'agama' => 'Islam',
                'kecamatan' => 'Porong',
                'pendidikan' => 'SMA',
                'kabupaten' => 'Sidoarjo',
                'pekerjaan' => 'Pensiunan',
                'provinsi' => 'Jawa Timur',
                'kode_pos' => '61274',
                'pembayaran' => 'BPJS',
                'poli' => 'Poli Syaraf',
                'dokter' => '',
                'status' => 'Sudah Terdaftar',
                'status_periksa' => 'periksa',
                'status_koding' => false,
                'pj_nama' => 'Sri Wahyuni',
                'pj_hubungan' => 'Istri',
                'pj_jenis_kelamin' => 'Perempuan',
                'pj_no_hp' => '081298112233',
            ],
        ];

        // ---------- PERIODE ----------
        // Bawaan: hari ini. Controller memakai nilai yang sama (dari & sampai).
        $hariIni = now()->toDateString();
        $dari    = request('dari') ?: $hariIni;
        $sampai  = request('sampai') ?: $dari;

        // Bila terbalik, tukar agar rentang selalu valid
        if ($sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }
    @endphp

    <div class="panel">
        <div class="panel-head">
            <a href="#" class="master-data-title">Daftar Pasien</a>
        </div>

        {{-- Filter dikirim ke server (GET) supaya data periode lama diambil dari database --}}
        <form method="GET" action="{{ route('poli.syaraf') }}" class="filter-row" id="formFilterSyaraf">
            <div class="filter-item">
                <label>Periode</label>

                <input
                    type="date"
                    name="dari"
                    id="tanggalDari"
                    value="{{ $dari }}"
                >

                <span>s.d</span>

                <input
                    type="date"
                    name="sampai"
                    id="tanggalSampai"
                    value="{{ $sampai }}"
                    min="{{ $dari }}"
                >
            </div>

            <div class="filter-item filter-keyword">
                <label for="inputKeyword">Keyword</label>
                <input
                    type="text"
                    id="inputKeyword"
                    name="keyword"
                    value="{{ request('keyword') }}"
                    placeholder="Cari nama, NIK, atau No. RM"
                >
            </div>
        </form>

        <script>
            (function () {
                const form = document.getElementById('formFilterSyaraf');
                const dari = document.getElementById('tanggalDari');
                const sampai = document.getElementById('tanggalSampai');

                // Tanggal awal berubah: sesuaikan batas, lalu muat ulang data
                dari.addEventListener('change', function () {
                    if (!dari.value) return;

                    sampai.min = dari.value;

                    // Tanggal akhir tidak boleh lebih awal dari tanggal awal
                    if (!sampai.value || sampai.value < dari.value) {
                        sampai.value = dari.value;
                    }

                    form.submit();
                });

                // Tanggal akhir berubah: muat ulang data
                sampai.addEventListener('change', function () {
                    if (!sampai.value) return;

                    if (dari.value && sampai.value < dari.value) {
                        dari.value = sampai.value;
                    }

                    form.submit();
                });
            })();
        </script>

        <div class="table-wrap">
        <table class="table-pendaftaran">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th class="col-nik">NIK</th>
                    <th>Tgl. Lahir</th>
                    <th>Jenis Kelamin</th>
                    <th>Alamat</th>
                    <th>Tgl. Kunjungan</th>
                    <th>Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse (($pasien ?? []) as $index => $item)
                    <tr
                        class="row-pasien"
                        data-pasien='@json($item)'
                        title="Klik dua kali untuk melihat detail"
                    >
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->no_rm }}</td>
                        <td>{{ $item->nama_pasien }}</td>
                        {{-- NIK disamarkan: 4 digit awal tampil, sisanya X --}}
                        <td class="col-nik">{{ \App\Helpers\Mask::nik($item->nik, 4, 'X') }}</td>
                        <td class="col-nowrap">
                            {{ $item->tgl_lahir ? \Carbon\Carbon::parse($item->tgl_lahir)->format('d-m-Y') : '-' }}
                        </td>
                        <td class="col-nowrap">{{ $item->jenis_kelamin }}</td>
                        <td class="col-alamat">{{ $item->alamat }}</td>
                        <td class="col-nowrap">{{ !empty($item->tgl_registrasi) ? \Carbon\Carbon::parse($item->tgl_registrasi)->format('d-m-Y') : '-' }}</td>
                        <td>{{ $item->pembayaran }}</td>
                        <td class="aksi-cell">
                            <div class="aksi-wrap">
                                <button
                                    type="button"
                                    class="btn-aksi"
                                    title="Lihat Detail"
                                    onclick="event.stopPropagation(); bukaDetail(this)"
                                >
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>

                                @php
                                    $sudahKoding = in_array($item->status_koding ?? false, [true, 1, '1', 'selesai'], true);
                                    $sudahAssesment = strtolower((string) ($item->status_periksa ?? 'periksa')) === 'selesai';
                                @endphp

                                <span class="status-dots">
                                    <span class="status-dot koding {{ $sudahKoding ? 'on' : '' }}"
                                          title="{{ $sudahKoding ? 'Selesai koding' : 'Belum dikoding' }}"></span>
                                    <span class="status-dot assesment {{ $sudahAssesment ? 'on' : '' }}"
                                          title="{{ $sudahAssesment ? 'Selesai pelayanan (SOAP/Assessment disimpan)' : 'SOAP/Assessment belum disimpan' }}"></span>
                                </span>
                            </div>
                        </td>
                    </tr>
                @empty
                    @for ($i = 0; $i < 6; $i++)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td></td>
                            <td></td>
                            <td class="col-nik"></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="aksi-cell">
                                <div class="aksi-wrap">
                                    <span class="btn-aksi">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </span>
                                </div>
                            </td>
                        </tr>
                    @endfor
                @endforelse
            </tbody>
        </table>
        </div>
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
                <div class="modal-row"><span class="modal-label">Kode Pos</span><span>:</span><span id="m-kodepos"></span></div>
                <div class="modal-row"><span class="modal-label">Pembayaran</span><span>:</span><span id="m-pembayaran"></span></div>
                <div class="modal-row"><span class="modal-label">Poli</span><span>:</span><span id="m-poli"></span></div>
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

    {{-- MODAL TAMBAH KUNJUNGAN --}}
    <div class="custom-modal-overlay" id="kunjunganModal">
        <div class="custom-modal-box">
            <div class="custom-modal-header">
                <h3>Tambah Kunjungan</h3>
                <button type="button" class="custom-modal-close" onclick="tutupKunjungan()">&times;</button>
            </div>

            <div class="custom-modal-body">
                <div class="form-group">
                    <label>No. Rekam Medis</label>
                    <input type="text" id="kunjunganRm" readonly>
                </div>

                <div class="form-group">
                    <label>Nama Pasien</label>
                    <input type="text" id="kunjunganNama" readonly>
                </div>

                <div class="form-group">
                    <label>Tanggal Kunjungan</label>
                    <input type="date" id="kunjunganTanggal">
                </div>

                <div class="form-group">
                    <label>Poli</label>
                    <select id="kunjunganPoli">
                        <option value="">-- Pilih Poli --</option>
                        <option value="Poli Umum">Poli Umum</option>
                        <option value="Poli Syaraf">Poli Syaraf</option>
                        <option value="Poli Obgyn">Poli Obgyn</option>
                        <option value="Poli Anak">Poli Anak</option>
                        <option value="Poli Gigi">Poli Gigi</option>
                        <option value="Poli Mata">Poli Mata</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Keluhan</label>
                    <textarea id="kunjunganKeluhan" placeholder="Masukkan keluhan pasien..."></textarea>
                </div>
            </div>

            <div class="custom-modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="tutupKunjungan()">Batal</button>
                <button type="button" class="btn-modal btn-modal-primary" onclick="simpanKunjungan()">Simpan Kunjungan</button>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT PASIEN --}}
    <div class="custom-modal-overlay" id="editModal">
        <div class="custom-modal-box">
            <div class="custom-modal-header">
                <h3>Edit Data Pasien</h3>
                <button type="button" class="custom-modal-close" onclick="tutupEdit()">&times;</button>
            </div>

            <div class="custom-modal-body">
                <input type="hidden" id="editRow">

                <div class="form-group">
                    <label>No. Rekam Medis</label>
                    <input type="text" id="editRm" readonly class="input-readonly-abu">
                </div>

                <div class="form-group">
                    <label>Nama Pasien</label>
                    <input type="text" id="editNama" readonly class="input-locked input-readonly-abu">
                </div>

                <div class="form-group">
                    <label>NIK</label>
                    <input type="text" id="editNik" inputmode="numeric" readonly class="input-locked input-readonly-abu">
                </div>

                <div class="form-group">
                    <label>No. HP</label>
                    <input
                        type="text"
                        id="editHp"
                        inputmode="numeric"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                    >
                </div>

                <div class="form-group">
                    <label>Alamat</label>
                    <textarea id="editAlamat"></textarea>
                </div>
            </div>

            <div class="custom-modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" onclick="tutupEdit()">Batal</button>
                <button type="button" class="btn-modal btn-modal-primary" onclick="simpanEdit()">Simpan Perubahan</button>
            </div>
        </div>
    </div>

@endsection

@section('extra-js')
<script>
const KUNCI_STATUS_PERIKSA = 'syaraf_status_periksa';
const KUNCI_WAKTU_SELESAI = 'syaraf_waktu_selesai';

function bacaStatusPeriksa() {
    try {
        return JSON.parse(localStorage.getItem(KUNCI_STATUS_PERIKSA)) || {};
    } catch (e) {
        return {};
    }
}

function bacaWaktuSelesai() {
    try {
        return JSON.parse(localStorage.getItem(KUNCI_WAKTU_SELESAI)) || {};
    } catch (e) {
        return {};
    }
}

// Nilai dari database dianggap "aktif" bila true / 1 / '1' / 'selesai'
function statusAktif(nilai) {
    return nilai === true || nilai === 1 || nilai === '1' || nilai === 'selesai';
}

// Menyesuaikan 2 bulatan status tiap baris:
// - kuning = selesai koding   (data.status_koding)
// - hijau  = selesai pelayanan, SOAP/Assessment disimpan (data.status_periksa = 'selesai')
function terapkanStatusPeriksa() {
    const waktu = bacaWaktuSelesai();
    const rows = Array.from(document.querySelectorAll('.row-pasien'));

    if (rows.length === 0) return;

    rows.forEach(function (row, i) {
        if (row.dataset.urutAwal === undefined) {
            row.dataset.urutAwal = i;
        }

        let data;

        try {
            data = JSON.parse(row.getAttribute('data-pasien'));
        } catch (e) {
            return;
        }

        const kunci = String(data.no_rm || '').trim().toUpperCase();

        // Status dari database menjadi sumber utama.
        const selesaiAssesment =
            String(data.status_periksa || 'periksa').toLowerCase() === 'selesai';
        const selesaiKoding = statusAktif(data.status_koding);

        row.dataset.statusPeriksa = selesaiAssesment ? 'selesai' : 'periksa';
        row.dataset.statusKoding = selesaiKoding ? 'selesai' : 'belum';
        row.dataset.waktuSelesai = waktu[kunci] || 0;

        const dotKoding = row.querySelector('.status-dot.koding');
        const dotAssesment = row.querySelector('.status-dot.assesment');

        if (dotKoding) {
            dotKoding.classList.toggle('on', selesaiKoding);
            dotKoding.title = selesaiKoding
                ? 'Selesai koding'
                : 'Belum dikoding';
        }

        if (dotAssesment) {
            dotAssesment.classList.toggle('on', selesaiAssesment);
            dotAssesment.title = selesaiAssesment
                ? 'Selesai pelayanan (SOAP/Assessment disimpan)'
                : 'SOAP/Assessment belum disimpan';
        }
    });

    perbaruiNomor();
}

function ambilDataBaris(button) {
    const row = button.closest('.row-pasien');

    if (!row) return null;

    try {
        return {
            row: row,
            data: JSON.parse(row.getAttribute('data-pasien'))
        };
    } catch (error) {
        console.error(error);
        return null;
    }
}

function formatTanggal(tanggal) {
    if (!tanggal) return '-';

    const d = new Date(tanggal);

    if (isNaN(d.getTime())) return tanggal;

    return d.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

function isiDetail(data) {
    document.getElementById('m-no-rm').textContent = data.no_rm ?? '-';
    document.getElementById('m-hp').textContent = data.no_hp ?? '-';
    document.getElementById('m-nama').textContent = data.nama_pasien ?? '-';
    document.getElementById('m-suku').textContent = data.suku ?? '-';
    document.getElementById('m-nik').textContent = data.nik ?? '-';
    document.getElementById('m-bangsa').textContent = data.bangsa ?? '-';
    document.getElementById('m-ttl').textContent =
        (data.tempat_lahir ?? '-') + ' / ' + formatTanggal(data.tgl_lahir);
    document.getElementById('m-bahasa').textContent = data.bahasa ?? '-';
    document.getElementById('m-umur').textContent = data.umur ?? '-';
    document.getElementById('m-alamat').textContent = data.alamat ?? '-';
    document.getElementById('m-jk').textContent = data.jenis_kelamin ?? '-';
    document.getElementById('m-kelurahan').textContent = data.kelurahan ?? '-';
    document.getElementById('m-agama').textContent = data.agama ?? '-';
    document.getElementById('m-kecamatan').textContent = data.kecamatan ?? '-';
    document.getElementById('m-pendidikan').textContent = data.pendidikan ?? '-';
    document.getElementById('m-kabupaten').textContent = data.kabupaten ?? '-';
    document.getElementById('m-pekerjaan').textContent = data.pekerjaan ?? '-';
    document.getElementById('m-provinsi').textContent = data.provinsi ?? '-';
    document.getElementById('m-kodepos').textContent = data.kode_pos ?? '-';
    document.getElementById('m-pembayaran').textContent = data.pembayaran ?? '-';
    document.getElementById('m-poli').textContent = data.poli ?? '-';
    document.getElementById('m-dokter').textContent =
        data.dokter && data.dokter.length > 0 ? data.dokter : '-';
    document.getElementById('m-pj-nama').textContent = data.pj_nama ?? '-';
    document.getElementById('m-pj-hubungan').textContent = data.pj_hubungan ?? '-';
    document.getElementById('m-pj-jk').textContent = data.pj_jenis_kelamin ?? '-';
    document.getElementById('m-pj-hp').textContent = data.pj_no_hp ?? '-';
}

function bukaDetail(button) {
    const hasil = ambilDataBaris(button);

    if (!hasil) return;

    isiDetail(hasil.data);
    document.getElementById('pasienModal').classList.add('show');
}

function closePasienModal() {
    document.getElementById('pasienModal').classList.remove('show');
}

function bukaKunjungan(button) {
    const hasil = ambilDataBaris(button);

    if (!hasil) return;

    const data = hasil.data;

    document.getElementById('kunjunganRm').value = data.no_rm ?? '';
    document.getElementById('kunjunganNama').value = data.nama_pasien ?? '';

    const today = new Date();
    const tanggal = today.getFullYear() + '-' +
        String(today.getMonth() + 1).padStart(2, '0') + '-' +
        String(today.getDate()).padStart(2, '0');

    document.getElementById('kunjunganTanggal').value = tanggal;
    document.getElementById('kunjunganPoli').value = data.poli ?? '';
    document.getElementById('kunjunganKeluhan').value = '';

    document.getElementById('kunjunganModal').classList.add('show');
}

function tutupKunjungan() {
    document.getElementById('kunjunganModal').classList.remove('show');
}

function simpanKunjungan() {
    const rm = document.getElementById('kunjunganRm').value;
    const nama = document.getElementById('kunjunganNama').value;
    const tanggal = document.getElementById('kunjunganTanggal').value;
    const poli = document.getElementById('kunjunganPoli').value;
    const keluhan = document.getElementById('kunjunganKeluhan').value;

    if (!tanggal) {
        alert('Tanggal kunjungan wajib diisi.');
        return;
    }

    if (!poli) {
        alert('Silakan pilih poli.');
        return;
    }

    alert(
        'Kunjungan berhasil dibuat.\n\n' +
        'No. RM : ' + rm + '\n' +
        'Nama   : ' + nama + '\n' +
        'Tanggal: ' + formatTanggal(tanggal) + '\n' +
        'Poli   : ' + poli + '\n' +
        'Keluhan: ' + (keluhan || '-')
    );

    tutupKunjungan();
}

function bukaEdit(button) {
    const hasil = ambilDataBaris(button);

    if (!hasil) return;

    const data = hasil.data;
    const row = hasil.row;

    document.getElementById('editRow').value =
        Array.from(document.querySelectorAll('.row-pasien')).indexOf(row);
    document.getElementById('editRm').value = data.no_rm ?? '';
    document.getElementById('editNama').value = data.nama_pasien ?? '';
    document.getElementById('editNik').value = data.nik ?? '';
    document.getElementById('editHp').value = data.no_hp ?? '';
    document.getElementById('editAlamat').value = data.alamat ?? '';

    document.getElementById('editModal').classList.add('show');
}

function tutupEdit() {
    document.getElementById('editModal').classList.remove('show');
}

function simpanEdit() {
    const index = parseInt(document.getElementById('editRow').value, 10);
    const rows = document.querySelectorAll('.row-pasien');
    const row = rows[index];

    if (!row) {
        alert('Data pasien tidak ditemukan.');
        return;
    }

    const data = JSON.parse(row.getAttribute('data-pasien'));

    data.no_hp = document.getElementById('editHp').value;
    data.alamat = document.getElementById('editAlamat').value;

    row.setAttribute('data-pasien', JSON.stringify(data));

    const kolom = row.querySelectorAll('td');
    kolom[6].textContent = data.alamat;

    alert('Data pasien berhasil diperbarui.');
    tutupEdit();
}

function hapusPasien(button) {
    const hasil = ambilDataBaris(button);

    if (!hasil) return;

    const data = hasil.data;
    const row = hasil.row;

    const yakin = confirm(
        'Apakah kamu yakin ingin menghapus data pasien ini?\n\n' +
        'No. RM : ' + data.no_rm + '\n' +
        'Nama   : ' + data.nama_pasien
    );

    if (!yakin) return;

    row.remove();
    perbaruiNomor();
    alert('Data pasien berhasil dihapus.');
}

function perbaruiNomor() {
    document.querySelectorAll('.row-pasien').forEach(function (row, index) {
        row.querySelector('td:first-child').textContent = index + 1;
    });
}

document.addEventListener('DOMContentLoaded', function () {
    terapkanStatusPeriksa();

    document.querySelectorAll('.row-pasien').forEach(function (row) {
        row.addEventListener('click', function () {
            const data = JSON.parse(this.getAttribute('data-pasien'));
            window.location.href =
                '/poli/syaraf/detail/' + encodeURIComponent(data.no_rm);
        });
    });

    document.getElementById('pasienModal')?.addEventListener('click', function (event) {
        if (event.target === this) closePasienModal();
    });

    document.getElementById('kunjunganModal')?.addEventListener('click', function (event) {
        if (event.target === this) tutupKunjungan();
    });

    document.getElementById('editModal')?.addEventListener('click', function (event) {
        if (event.target === this) tutupEdit();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closePasienModal();
            tutupKunjungan();
            tutupEdit();
        }
    });
});

window.addEventListener('pageshow', terapkanStatusPeriksa);

// Keyword: menyaring baris yang sedang tampil (hasil periode dari server) secara langsung.
// Menekan Enter juga mengirim form, sehingga pencarian ikut berjalan di server.
document.getElementById('inputKeyword')?.addEventListener('input', function () {
    const keyword = this.value.trim().toLowerCase();

    document.querySelectorAll('.row-pasien').forEach(function (row) {
        const data = JSON.parse(row.getAttribute('data-pasien'));
        const gabungan = (
            (data.nama_pasien || '') + ' ' +
            (data.nik || '') + ' ' +
            (data.no_rm || '')
        ).toLowerCase();

        row.style.display = gabungan.includes(keyword) ? '' : 'none';
    });
});
</script>
@endsection