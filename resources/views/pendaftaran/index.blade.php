@extends('layouts.app')

@section('title', 'Pendaftaran - Klinik Utama Merah Putih')
@section('header-title', 'Pendaftaran')

@section('header-icon')
    
@endsection

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-input.css') }}">
    <link rel="stylesheet" href="{{ asset('css/general-consent.css') }}">
@endsection

@section('content')

<div class="panel">

    @if (session('success'))
        <div class="form-alert" style="background:#eafaf1;border-color:#a9dfbf;color:#1e8449;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="form-alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- HEADER MASTER DATA --}}
    <div class="panel-head">
        <a href="{{ route('pendaftaran.index') }}" class="master-data-title">
            Master Data
        </a>

        <a href="{{ route('pendaftaran.create') }}" class="btn-input">
            + Input
        </a>
    </div>

    {{-- FILTER DATA --}}
    <form
        method="GET"
        action="{{ route('pendaftaran.index') }}"
        class="filter-row"
        id="filterForm"
    >
        <div class="filter-item">
            <label>Periode</label>

            <input
                type="date"
                name="dari"
                id="filterDari"
                value="{{ $dari ?? request('dari') }}"
            >

            <span>s.d</span>

            <input
                type="date"
                name="sampai"
                id="filterSampai"
                value="{{ $sampai ?? request('sampai') }}"
            >
        </div>

        <div class="filter-item filter-keyword">
            <label>Keyword</label>

            <input
                type="text"
                name="keyword"
                id="keywordInput"
                value="{{ $keyword ?? request('keyword') }}"
                placeholder="Cari nama, NIK, No. RM, No. HP, atau alamat"
                autocomplete="off"
            >
        </div>
    </form>

    {{-- TABEL MASTER DATA PASIEN --}}
    <div class="table-wrap">
        <table class="table-pendaftaran table-master">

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
                @forelse ($dataPasien as $index => $item)

                    @php
                        $petaJenisKelamin = [
                            0 => 'Tidak diketahui',
                            1 => 'Laki-laki',
                            2 => 'Perempuan',
                            3 => 'Tidak dapat ditentukan',
                            4 => 'Tidak mengisi',
                        ];

                        $petaAgama = [
                            1 => 'Islam',
                            2 => 'Protestan',
                            3 => 'Katolik',
                            4 => 'Hindu',
                            5 => 'Buddha',
                            6 => 'Khonghucu',
                            7 => 'Penghayat',
                            8 => 'Lain-lain',
                        ];

                        $petaPendidikan = [
                            0 => 'Tidak sekolah',
                            1 => 'SD',
                            2 => 'SLTP sederajat',
                            3 => 'SLTA sederajat',
                            4 => 'D1-D3 sederajat',
                            5 => 'D4',
                            6 => 'S1',
                            7 => 'S2',
                            8 => 'S3',
                        ];

                        $petaPekerjaan = [
                            0 => 'Tidak bekerja',
                            1 => 'PNS',
                            2 => 'TNI/POLRI',
                            3 => 'BUMN',
                            4 => 'Pegawai Swasta/Wirausaha',
                            5 => 'Lain-lain',
                        ];

                        $jk = $petaJenisKelamin[(int) $item->jenis_kelamin]
                            ?? 'Tidak diketahui';

                        $agama = $petaAgama[(int) $item->agama] ?? '-';

                        $pendidikan = $petaPendidikan[(int) $item->pendidikan]
                            ?? '-';

                        $pekerjaan = $petaPekerjaan[(int) $item->pekerjaan]
                            ?? '-';

                        $umur = $item->tgl_lahir
                            ? \Carbon\Carbon::parse($item->tgl_lahir)->age . ' tahun'
                            : '-';

                        $dataDetail = [
                            'no_rm' => $item->no_rm ?? '',
                            'nama_pasien' => $item->nama_pasien ?? '',
                            'nik' => $item->nik ?? '',
                            'tgl_lahir' => $item->tgl_lahir ?? '',
                            'jenis_kelamin' => $jk,
                            'agama' => $agama,
                            'pendidikan' => $pendidikan,
                            'pekerjaan' => $pekerjaan,
                            'umur' => $umur,
                            'alamat' => $item->alamat ?? '',
                            'no_hp' => $item->no_hp ?? '',
                            'tempat_lahir' => $item->tempat_lahir ?? '',
                            'suku' => $item->suku ?? '',
                            'bangsa' => $item->bangsa ?? '',
                            'bahasa' => $item->bahasa ?? '',
                            'kelurahan' => $item->kelurahan ?? '',
                            'kecamatan' => $item->kecamatan ?? '',
                            'kabupaten' => $item->kabupaten ?? '',
                            'provinsi' => $item->provinsi ?? '',
                            'kode_pos' => $item->kode_pos ?? '',
                            'pembayaran' => match (strtolower($item->pembayaran ?? '')) {
                                'umum' => 'Umum',
                                'asuransi swasta' => 'Asuransi swasta',
                                'bpjs' => 'BPJS',
                                default => $item->pembayaran ?? '',
                            },
                            'no_bpjs' => $item->no_bpjs ?? '',
                            'poli' => $item->nama_poli ?? '',
                            'dokter' => $item->dokter ?? '',
                            'pj_nama' => $item->pj_nama ?? '',
                            'pj_hubungan' => $item->pj_hubungan ?? '',
                            'pj_jenis_kelamin' =>
                                $petaJenisKelamin[(int) $item->pj_jenis_kelamin] ?? '-',
                            'pj_no_hp' => $item->pj_no_hp ?? '',
                        ];
                    @endphp

                    <tr
                        class="row-pasien"
                        data-pasien="{{ json_encode($dataDetail, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
                        title="Klik untuk melihat riwayat kunjungan"
                    >
                        <td>{{ $index + 1 }}</td>

                        <td>{{ $item->no_rm ?? '-' }}</td>

                        <td>{{ $item->nama_pasien ?? '-' }}</td>

                        {{-- NIK disamarkan: 4 digit awal tampil, sisanya X --}}
                        <td>{{ \App\Helpers\Mask::nik($item->nik, 4, 'X') }}</td>

                        <td>
                            @if (!empty($item->tgl_lahir))
                                {{ \Carbon\Carbon::parse($item->tgl_lahir)->format('d-m-Y') }}
                            @else
                                -
                            @endif
                        </td>

                        <td>{{ $jk }}</td>

                        <td>{{ $item->alamat ?? '-' }}</td>

                        <td>
                            @if (!empty($item->tgl_registrasi))
                                {{ \Carbon\Carbon::parse($item->tgl_registrasi)->format('d-m-Y') }}
                            @else
                                -
                            @endif
                        </td>

                        <td class="aksi-cell">

                            <button
                                type="button"
                                class="btn-aksi"
                                title="Lihat Detail"
                                onclick="bukaDetail(this)"
                            >
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>

                            <button
                                type="button"
                                class="btn-aksi"
                                title="Tambah Kunjungan"
                                onclick="bukaKunjungan(this)"
                            >
                                +
                            </button>

                            <button
                                type="button"
                                class="btn-aksi"
                                title="Edit Data"
                                onclick="bukaEdit(this)"
                            >
                                ✎
                            </button>

                            <button
                                type="button"
                                class="btn-aksi"
                                title="Hapus Data"
                                onclick="hapusPasien(this)"
                            >
                                🗑
                            </button>

                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="9" class="td-kosong">
                            Data pasien tidak ditemukan.
                        </td>
                    </tr>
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

            <button
                type="button"
                class="modal-close"
                onclick="closePasienModal()"
            >
                &times;
            </button>
        </div>

        <div class="modal-section-title">Identitas Pasien</div>

        {{-- Grid 2 kolom terisi selang-seling: kiri, kanan, kiri, kanan.
             Kolom kanan: Kelurahan, Kecamatan, Kota/Kabupaten, Kode Pos, Provinsi, Dokter --}}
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

{{-- MODAL RIWAYAT KUNJUNGAN --}}
<div class="custom-modal-overlay" id="riwayatModal">
    <div class="custom-modal-box modal-kunjungan">

        <div class="custom-modal-header">
            <h3>Riwayat Kunjungan Pasien</h3>
            <button type="button" class="custom-modal-close" onclick="tutupRiwayat()">&times;</button>
        </div>

        <div class="custom-modal-body">
            <div><b>No. RM</b> : <span id="rw-norm"></span></div>
            <div style="margin-bottom:10px;"><b>Nama</b> : <span id="rw-nama"></span></div>

            <div class="table-wrap">
                <table class="table-pendaftaran table-riwayat">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tgl. Registrasi</th>
                            <th>Poli</th>
                            <th>Dokter</th>
                            <th>Pembayaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rw-body"></tbody>
                </table>
            </div>

            {{-- Panel edit kunjungan --}}
            <div class="box" id="rw-edit-box" style="display:none; margin-top:14px;">
                <div class="box-title">Edit Kunjungan</div>
                <input type="hidden" id="rw-edit-id">

                <div class="row">
                    <label for="rw-edit-poli">Poli</label>
                    <select id="rw-edit-poli">
                        <option value="">-- Pilih Poli --</option>
                        <option value="saraf">Poli Saraf</option>
                        <option value="obgyn">Poli Obgyn</option>
                        <option value="jantung">Poli Jantung</option>
                        <option value="jiwa">Poli Jiwa</option>
                        <option value="radiologi">Radiologi</option>
                    </select>
                </div>

                <div class="row">
                    <label for="rw-edit-dokter">Dokter</label>
                    <input type="text" id="rw-edit-dokter" readonly class="input-terkunci">
                </div>

                <div class="row">
                    <label for="rw-edit-bayar">Pembayaran</label>
                    <select id="rw-edit-bayar">
                        <option value="bpjs">BPJS</option>
                        <option value="umum">Umum</option>
                        <option value="asuransi">Asuransi swasta</option>
                    </select>
                </div>

                <div class="row" id="rw-row-bpjs" style="display:none;">
                    <label for="rw-edit-bpjs">No. BPJS</label>
                    <input type="text" id="rw-edit-bpjs" inputmode="numeric" maxlength="13"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn-modal btn-modal-secondary" onclick="batalEditRiwayat()">Batal</button>
                    <button type="button" class="btn-modal btn-modal-primary" id="rw-simpan" onclick="simpanEditRiwayat()">Simpan</button>
                </div>
            </div>
        </div>

        <div class="custom-modal-footer">
            <button type="button" class="btn-modal btn-modal-secondary" onclick="tutupRiwayat()">Tutup</button>
        </div>

    </div>
</div>

{{-- MODAL TAMBAH KUNJUNGAN --}}
<div class="custom-modal-overlay" id="kunjunganModal">
    <div class="custom-modal-box modal-kunjungan">

        <div class="custom-modal-header">
            <h3>Tambah Kunjungan</h3>
            <button type="button" class="custom-modal-close" onclick="tutupKunjungan()">&times;</button>
        </div>

        <form method="POST" action="" id="formKunjungan" autocomplete="off"
              onsubmit="return validasiKunjungan(this)">
            @csrf

            {{-- DATA GENERAL CONSENT (diisi dari modal General Consent) --}}
            <input type="hidden" name="general_consent" value="0">

            {{-- Pernyataan General Consent --}}
            <input type="hidden" name="gc_hak_kewajiban" value="">
            <input type="hidden" name="gc_persetujuan_pelayanan" value="">
            <input type="hidden" name="gc_pelepasan_informasi" value="">
            <input type="hidden" name="gc_pengajuan_keluhan" value="">
            <input type="hidden" name="gc_informasi_rawat_jalan" value="">
            <input type="hidden" name="gc_kewajiban_pembayaran" value="">
            <input type="hidden" name="gc_pernyataan_persetujuan" value="">

            {{-- Konfirmasi pemahaman --}}
            <input type="hidden" name="gc_konfirmasi" value="0">

            {{-- Anggota keluarga dan tanda tangan --}}
            <input type="hidden" name="gc_anggota_keluarga" value="">
            <input type="hidden" name="gc_ttd_pemberi" value="">
            <input type="hidden" name="gc_nama_pemberi" value="">
            <input type="hidden" name="gc_ttd_pasien" value="">
            <input type="hidden" name="gc_nama_penandatangan" value="">

            {{-- Tanggal dan jam persetujuan --}}
            <input type="hidden" name="gc_tanggal" value="">
            <input type="hidden" name="gc_jam" value="">

            <div class="custom-modal-body">

                {{-- INPUT DATA --}}
                <div class="title-underline">Input Data</div>
                <div class="box">
                    <div class="top-grid">
                        <div class="field">
                            <label>Tgl Registrasi</label>
                            <input type="text" id="kj-tgl" readonly>
                        </div>

                        <div class="field">
                            <label for="kj-poli">Poli</label>
                            <select name="poli" id="kj-poli" required>
                                <option value="">-- Pilih Poli --</option>
                                <option value="saraf">Poli Saraf</option>
                                <option value="obgyn">Poli Obgyn</option>
                                <option value="jantung">Poli Jantung</option>
                                <option value="jiwa">Poli Jiwa</option>
                                <option value="radiologi">Radiologi</option>
                            </select>
                        </div>

                        <div class="field">
                            <label>No RM</label>
                            <input type="text" id="kj-no-rm" readonly>
                        </div>

                        <div class="field">
                            <label for="kj-dokter">Dokter</label>
                            <input type="text" name="dokter" id="kj-dokter" readonly required>
                        </div>
                    </div>
                </div>

                {{-- IDENTITAS PASIEN (terisi otomatis, terkunci) --}}
                <div class="box">
                    <div class="box-title">Identitas Pasien</div>
                    <div class="cols">
                        <div class="col-left">
                            <div class="row"><label>No. Rekam Medis</label><input type="text" id="kj-rm2" readonly></div>
                            <div class="row"><label>Nama Lengkap</label><input type="text" id="kj-nama" readonly></div>
                            <div class="row"><label>NIK</label><input type="text" id="kj-nik" readonly></div>
                            <div class="row"><label>Tempat/Tgl Lahir</label><input type="text" id="kj-ttl" readonly></div>
                            <div class="row"><label>Umur</label><input type="text" id="kj-umur" readonly></div>
                            <div class="row"><label>Jenis Kelamin</label><input type="text" id="kj-jk" readonly></div>
                            <div class="row"><label>Agama</label><input type="text" id="kj-agama" readonly></div>
                            <div class="row"><label>Pendidikan</label><input type="text" id="kj-pendidikan" readonly></div>
                            <div class="row"><label>Pekerjaan</label><input type="text" id="kj-pekerjaan" readonly></div>
                        </div>

                        <div class="col-right">
                            <div class="row"><label>No HP</label><input type="text" id="kj-hp" readonly></div>
                            <div class="row">
                                <label>Suku</label>
                                <div class="pair-suku">
                                    <input type="text" id="kj-suku" readonly>
                                    <label>Bangsa</label>
                                    <input type="text" id="kj-bangsa" readonly>
                                </div>
                            </div>
                            <div class="row"><label>Bahasa</label><input type="text" id="kj-bahasa" readonly></div>
                            <div class="row top"><label>Alamat Lengkap</label><textarea id="kj-alamat" readonly></textarea></div>

                            {{-- RT/RW pasien (dipisah dari alamat gabungan di database) --}}
                            <div class="row">
                                <label>RT</label>
                                <div class="pair-suku">
                                    <input type="text" id="kj-rt" placeholder="RT" readonly>
                                    <label>RW</label>
                                    <input type="text" id="kj-rw" placeholder="RW" readonly>
                                </div>
                            </div>

                            <div class="row">
                                <label></label>
                                <div class="split-2">
                                    <input type="text" id="kj-kelurahan" readonly>
                                    <input type="text" id="kj-kecamatan" readonly>
                                </div>
                            </div>
                            <div class="row">
                                <label></label>
                                <div class="split-2">
                                    <input type="text" id="kj-kabupaten" readonly>
                                    <input type="text" id="kj-provinsi" readonly>
                                </div>
                            </div>
                            <div class="row"><label>Kode Pos</label><input type="text" id="kj-kodepos" readonly></div>
                            <div class="row">
                                <label for="kj-pembayaran">Pembayaran</label>
                                <select name="pembayaran" id="kj-pembayaran" required>
                                    <option value="">-- Pilih Pembayaran --</option>
                                    <option value="bpjs">BPJS</option>
                                    <option value="umum">Umum</option>
                                    <option value="asuransi">Asuransi swasta</option>
                                </select>
                            </div>

                            {{-- No. BPJS: hanya tampil jika pembayaran = BPJS --}}
                            <div class="row" id="kj-row-no-bpjs" style="display:none;">
                                <label for="kj-no-bpjs">No. BPJS</label>
                                <input type="text" name="nomor_bpjs" id="kj-no-bpjs"
                                       inputmode="numeric" maxlength="13"
                                       oninput="formatBpjsKj(this)">
                                <small class="err" id="kjNoBpjsError"></small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PENANGGUNG JAWAB (sama seperti form Input Pasien Baru) --}}
                <div class="box">
                    <div class="box-title">Penanggung Jawab</div>
                    <div class="cols">

                        <div class="col-left">
                            <div class="row">
                                <label for="kj-pj-nama">Nama</label>
                                <input type="text" name="pj_nama" id="kj-pj-nama"
                                       placeholder="Nama penanggung jawab" maxlength="100" required>
                            </div>

                            <div class="row">
                                <label for="kj-pj-jk">Jenis Kelamin</label>
                                <select name="pj_jenis_kelamin" id="kj-pj-jk" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="0">Tidak diketahui</option>
                                    <option value="1">Laki-laki</option>
                                    <option value="2">Perempuan</option>
                                    <option value="3">Tidak dapat ditentukan</option>
                                    <option value="4">Tidak mengisi</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-hubungan">Hubungan</label>
                                <select name="pj_hubungan" id="kj-pj-hubungan" required>
                                    <option value="">-- Pilih Hubungan --</option>
                                    <option value="ayah">Ayah</option>
                                    <option value="ibu">Ibu</option>
                                    <option value="suami">Suami</option>
                                    <option value="istri">Istri</option>
                                    <option value="anak">Anak</option>
                                    <option value="saudara">Saudara</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-hp">No HP</label>
                                <input type="text" name="pj_no_hp" id="kj-pj-hp" value="+62"
                                       inputmode="numeric" maxlength="15" required
                                       oninput="formatHpKj(this)">
                            </div>

                            {{-- Alamat PJ disimpan dalam satu kolom teks "pj_alamat" (digabung saat submit) --}}
                            <input type="hidden" name="pj_alamat" id="kj-pj-alamat" value="">

                            <div class="row">
                                <label></label>
                                <label style="display:flex;align-items:center;gap:8px;font-weight:normal;cursor:pointer;">
                                    <input type="checkbox" id="kj-pj-alamat-sama"
                                           style="width:auto;height:auto;">
                                    Sama dengan alamat pasien
                                </label>
                            </div>

                            <div class="row top">
                                <label for="kj-pj-alamat-detail">Alamat Lengkap</label>
                                <textarea name="pj_alamat_detail" id="kj-pj-alamat-detail"
                                          placeholder="Nama jalan, dusun, nomor rumah"
                                          required></textarea>
                            </div>
                        </div>

                        <div class="col-right">
                            <div class="row">
                                <label for="kj-pj-rt">RT</label>
                                <div class="pair-suku">
                                    <input type="text" name="pj_rt" id="kj-pj-rt"
                                           placeholder="RT" maxlength="3" inputmode="numeric"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                                    <label for="kj-pj-rw">RW</label>
                                    <input type="text" name="pj_rw" id="kj-pj-rw"
                                           placeholder="RW" maxlength="3" inputmode="numeric"
                                           oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                                </div>
                            </div>

                            <div class="row">
                                <label for="kj-pj-provinsi">Provinsi</label>
                                <select name="pj_provinsi" id="kj-pj-provinsi" required>
                                    <option value="">-- Pilih Provinsi --</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-kabupaten">Kabupaten/Kota</label>
                                <select name="pj_kabupaten" id="kj-pj-kabupaten" required>
                                    <option value="">-- Pilih Provinsi dahulu --</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-kecamatan">Kecamatan</label>
                                <select name="pj_kecamatan" id="kj-pj-kecamatan" required>
                                    <option value="">-- Pilih Kabupaten/Kota dahulu --</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-kelurahan">Kelurahan/Desa</label>
                                <select name="pj_kelurahan" id="kj-pj-kelurahan" required>
                                    <option value="">-- Pilih Kecamatan dahulu --</option>
                                </select>
                            </div>

                            <div class="row">
                                <label for="kj-pj-kode-pos">Kode Pos</label>
                                <input type="text" name="pj_kode_pos" id="kj-pj-kode-pos"
                                       placeholder="Kode pos" inputmode="numeric" maxlength="5"
                                       pattern="[0-9]{5}" required
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 5)">
                                <small class="err" id="kjPjKodePosError"></small>
                            </div>

                            <div class="row">
                                <label for="kj-pj-negara">Negara</label>
                                <input type="text" name="pj_negara" id="kj-pj-negara"
                                       value="Indonesia" placeholder="Negara" maxlength="100" required>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

            <div class="custom-modal-footer">
                <button type="button" class="btn-modal btn-modal-secondary" id="btnConsent"
                        style="margin-right:auto;"
                        onclick="bukaConsentDariKunjungan()">General Consent</button>
                <button type="button" class="btn-modal btn-modal-secondary" onclick="tutupKunjungan()">Batal</button>
                <button type="submit" class="btn-modal btn-modal-primary">Simpan Kunjungan</button>
            </div>
        </form>

    </div>
</div>

{{-- MODAL EDIT --}}
<div class="custom-modal-overlay" id="editModal">
    <div class="custom-modal-box modal-kunjungan">

        <div class="custom-modal-header">
            <h3>Edit Data Pasien</h3>

            <button type="button" class="custom-modal-close" onclick="tutupEdit()">&times;</button>
        </div>

        <div class="custom-modal-body">
            <input type="hidden" id="editRow">

            <div class="box">
                <div class="box-title">Identitas Pasien</div>
                <div class="cols">
                    <div class="col-left">
                        <div class="row"><label>No. Rekam Medis</label><input type="text" id="editRm" readonly class="input-terkunci"></div>
                        <div class="row"><label>Nama Lengkap</label><input type="text" id="editNama" maxlength="100"></div>
                        <div class="row"><label>NIK</label><input type="text" id="editNik" inputmode="numeric" maxlength="16" minlength="16" placeholder="16 digit NIK"
                             oninput="this.value = this.value.replace(/[^0-9]/g, '')"></div>
                        <div class="row">
                            <label>Tempat/Tgl Lahir</label>
                            <div class="split-2">
                                <input type="text" id="editTempatLahir" maxlength="50" placeholder="Tempat lahir">
                                <input type="date" id="editTglLahir" onchange="hitungUmurEdit()">
                            </div>
                        </div>
                        <div class="row"><label>Umur</label><input type="text" id="editUmur" readonly class="input-terkunci"></div>
                        <div class="row">
                            <label>Jenis Kelamin</label>
                            <select id="editJk">
                                <option value="0">Tidak diketahui</option>
                                <option value="1">Laki-laki</option>
                                <option value="2">Perempuan</option>
                                <option value="3">Tidak dapat ditentukan</option>
                                <option value="4">Tidak mengisi</option>
                            </select>
                        </div>
                        <div class="row">
                            <label>Agama</label>
                            <select id="editAgama">
                                <option value="1">Islam</option>
                                <option value="2">Protestan</option>
                                <option value="3">Katolik</option>
                                <option value="4">Hindu</option>
                                <option value="5">Buddha</option>
                                <option value="6">Khonghucu</option>
                                <option value="7">Penghayat</option>
                                <option value="8">Lain-lain</option>
                            </select>
                        </div>
                        <div class="row">
                            <label>Pendidikan</label>
                            <select id="editPendidikan">
                                <option value="0">Tidak sekolah</option>
                                <option value="1">SD</option>
                                <option value="2">SLTP sederajat</option>
                                <option value="3">SLTA sederajat</option>
                                <option value="4">D1-D3 sederajat</option>
                                <option value="5">D4</option>
                                <option value="6">S1</option>
                                <option value="7">S2</option>
                                <option value="8">S3</option>
                            </select>
                        </div>
                        <div class="row">
                            <label>Pekerjaan</label>
                            <select id="editPekerjaan">
                                <option value="0">Tidak bekerja</option>
                                <option value="1">PNS</option>
                                <option value="2">TNI/POLRI</option>
                                <option value="3">BUMN</option>
                                <option value="4">Pegawai Swasta/Wirausaha</option>
                                <option value="5">Lain-lain</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-right">
                        <div class="row">
                            <label>No HP</label>
                            <input type="text" id="editHp" inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9+]/g, '')">
                        </div>
                        <div class="row">
                            <label>Suku</label>
                            <div class="pair-suku">
                                <input type="text" id="editSuku">
                                <label>Bangsa</label>
                                <input type="text" id="editBangsa">
                            </div>
                        </div>
                        <div class="row"><label>Bahasa</label><input type="text" id="editBahasa"></div>
                        <div class="row top">
                            <label>Alamat Lengkap</label>
                            <textarea id="editAlamat" placeholder="Nama jalan, dusun, nomor rumah"></textarea>
                        </div>

                        {{-- RT/RW pasien (dipisah dari alamat gabungan, digabung lagi saat simpan) --}}
                        <div class="row">
                            <label>RT</label>
                            <div class="pair-suku">
                                <input type="text" id="editRt" placeholder="RT" maxlength="3" inputmode="numeric"
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                                <label>RW</label>
                                <input type="text" id="editRw" placeholder="RW" maxlength="3" inputmode="numeric"
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                            </div>
                        </div>

                        {{-- WILAYAH: urutan Provinsi, Kabupaten, Kecamatan, Kelurahan --}}
                        <div class="row">
                            <label></label>
                            <div class="split-2">
                                <select id="editProvinsi">
                                    <option value="">Provinsi</option>
                                </select>
                                <select id="editKabupaten">
                                    <option value="">Kabupaten/Kota</option>
                                </select>
                            </div>
                        </div>
                        <div class="row">
                            <label></label>
                            <div class="split-2">
                                <select id="editKecamatan">
                                    <option value="">Kecamatan</option>
                                </select>
                                <select id="editKelurahan">
                                    <option value="">Kelurahan</option>
                                </select>
                            </div>
                        </div>

                        <div class="row"><label>Kode Pos</label><input type="text" id="editKodePos" inputmode="numeric"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="custom-modal-footer">
            <button type="button" class="btn-modal btn-modal-secondary" onclick="tutupEdit()">
                Batal
            </button>

            <button type="button" class="btn-modal btn-modal-primary" onclick="simpanEdit()">
                Simpan Perubahan
            </button>
        </div>

    </div>
</div>

{{-- Modal General Consent --}}
@include('pendaftaran.partials.general-consent')

@endsection

@section('extra-js')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('filterForm');
    const keyword = document.getElementById('keywordInput');
    const dari = document.getElementById('filterDari');
    const sampai = document.getElementById('filterSampai');

    if (!form) return;

    // Keyword baru dicari saat menekan Enter (bukan otomatis saat berhenti mengetik)
    if (keyword) {
        keyword.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                form.requestSubmit();
            }
        });
    }

    // Batasi kalender: tanggal akhir tidak boleh sebelum tanggal awal
    function aturBatasPeriode() {
        if (sampai) sampai.min = dari && dari.value ? dari.value : '';
        if (dari) dari.max = sampai && sampai.value ? sampai.value : '';
    }

    // Peringatan jika rentang tidak relevan (mis. 10 s.d 9)
    function periodeValid(inputBerubah) {
        if (dari && sampai && dari.value && sampai.value && dari.value > sampai.value) {
            alert(
                'Rentang periode tidak valid.\n' +
                'Tanggal awal tidak boleh lebih besar dari tanggal akhir.'
            );
            inputBerubah.value = '';
            aturBatasPeriode();
            inputBerubah.focus();
            return false;
        }
        return true;
    }

    aturBatasPeriode();

    if (dari) {
        dari.addEventListener('change', function () {
            if (!periodeValid(dari)) return;
            aturBatasPeriode();
            form.requestSubmit();
        });
    }

    if (sampai) {
        sampai.addEventListener('change', function () {
            if (!periodeValid(sampai)) return;
            aturBatasPeriode();
            form.requestSubmit();
        });
    }
});


function ambilDataBaris(button) {
    const row = button.closest('.row-pasien');

    if (!row) return null;

    try {
        return {
            row: row,
            data: JSON.parse(row.getAttribute('data-pasien'))
        };
    } catch (error) {
        console.error('Gagal membaca data pasien:', error);
        alert('Data pasien gagal dibaca.');
        return null;
    }
}

function formatTanggal(tanggal) {
    if (!tanggal) return '-';

    const bagian = String(tanggal).substring(0, 10).split('-');

    if (bagian.length !== 3) return tanggal;

    return `${bagian[2]}-${bagian[1]}-${bagian[0]}`;
}

function isiDetail(data) {
    const peta = {
        'm-no-rm': data.no_rm,
        'm-hp': data.no_hp,
        'm-nama': data.nama_pasien,
        'm-suku': data.suku,
        'm-nik': data.nik,
        'm-bangsa': data.bangsa,
        'm-bahasa': data.bahasa,
        'm-umur': data.umur,
        'm-alamat': data.alamat,
        'm-jk': data.jenis_kelamin,
        'm-kelurahan': data.kelurahan,
        'm-agama': data.agama,
        'm-kecamatan': data.kecamatan,
        'm-pendidikan': data.pendidikan,
        'm-kabupaten': data.kabupaten,
        'm-pekerjaan': data.pekerjaan,
        'm-provinsi': data.provinsi,
        'm-kodepos': data.kode_pos,
        'm-pembayaran': data.pembayaran,
        'm-poli': data.poli,
        'm-dokter': data.dokter,
        'm-pj-nama': data.pj_nama,
        'm-pj-hubungan': data.pj_hubungan,
        'm-pj-jk': data.pj_jenis_kelamin,
        'm-pj-hp': data.pj_no_hp
    };

    Object.entries(peta).forEach(([id, nilai]) => {
        const elemen = document.getElementById(id);
        if (elemen) elemen.textContent = nilai || '-';
    });

    const ttl = document.getElementById('m-ttl');

    if (ttl) {
        ttl.textContent =
            `${data.tempat_lahir || '-'} / ${formatTanggal(data.tgl_lahir)}`;
    }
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

/* ===== RIWAYAT KUNJUNGAN (klik baris pasien) ===== */
let riwayatNoRm = '';
let riwayatBerubah = false;
let riwayatData = [];

const headerJson = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    'X-CSRF-TOKEN': "{{ csrf_token() }}"
};

const urlRiwayat = noRm =>
    "{{ url('pendaftaran') }}/" + encodeURIComponent(noRm) + "/kunjungan";

const urlKunjunganId = id =>
    "{{ url('pendaftaran/kunjungan') }}/" + id;

const esc = t => String(t ?? '-').replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
}[c]));

function labelBayar(b) {
    b = String(b || '').toLowerCase();
    return b === 'bpjs' ? 'BPJS'
        : b === 'umum' ? 'Umum'
        : b.includes('asuransi') ? 'Asuransi swasta'
        : (b || '-');
}

function bukaRiwayat(row) {
    let d;

    try {
        d = JSON.parse(row.getAttribute('data-pasien'));
    } catch (e) {
        alert('Data pasien gagal dibaca.');
        return;
    }

    riwayatNoRm = d.no_rm;
    riwayatBerubah = false;

    document.getElementById('rw-norm').textContent = d.no_rm || '-';
    document.getElementById('rw-nama').textContent = d.nama_pasien || '-';

    batalEditRiwayat();
    document.getElementById('riwayatModal').classList.add('show');
    muatRiwayat();
}

async function muatRiwayat() {
    const body = document.getElementById('rw-body');
    body.innerHTML = '<tr><td colspan="6" class="td-kosong">Memuat...</td></tr>';

    try {
        const res = await fetch(urlRiwayat(riwayatNoRm), { headers: headerJson });
        const json = await res.json();

        if (!res.ok || !json.success) {
            throw new Error(json.message || 'HTTP ' + res.status);
        }

        riwayatData = json.data;

        if (!riwayatData.length) {
            body.innerHTML =
                '<tr><td colspan="6" class="td-kosong">Belum ada riwayat kunjungan.</td></tr>';
            return;
        }

        body.innerHTML = riwayatData.map((k, i) => `
            <tr>
                <td>${i + 1}</td>
                <td>${formatTanggal(k.tgl_registrasi)}</td>
                <td>${esc(k.nama_poli)}</td>
                <td>${esc(k.dpjp)}</td>
                <td>${esc(labelBayar(k.jenis_pembayaran))}${k.nomor_bpjs ? ' (' + esc(k.nomor_bpjs) + ')' : ''}</td>
                <td class="aksi-cell">
                    <button type="button" class="btn-aksi" title="Edit Kunjungan"
                            onclick="editRiwayat(${k.id_pendaftaran})">✎</button>
                    <button type="button" class="btn-aksi" title="Hapus Kunjungan"
                            onclick="hapusRiwayat(${k.id_pendaftaran})">🗑</button>
                </td>
            </tr>`).join('');
    } catch (err) {
        body.innerHTML =
            `<tr><td colspan="6" class="td-kosong">Riwayat kunjungan gagal dimuat: ${esc(err.message)}</td></tr>`;
    }
}

function editRiwayat(id) {
    const k = riwayatData.find(x => x.id_pendaftaran == id);
    if (!k) return;

    document.getElementById('rw-edit-id').value = id;
    document.getElementById('rw-edit-poli').value = k.poli_slug || '';
    document.getElementById('rw-edit-dokter').value = k.dpjp || '';

    const b = String(k.jenis_pembayaran || '').toLowerCase();
    document.getElementById('rw-edit-bayar').value =
        b === 'bpjs' ? 'bpjs' : b === 'umum' ? 'umum' : 'asuransi';

    document.getElementById('rw-edit-bpjs').value = k.nomor_bpjs || '';
    aturBpjsRiwayat();

    document.getElementById('rw-edit-box').style.display = '';
}

function batalEditRiwayat() {
    document.getElementById('rw-edit-box').style.display = 'none';
}

function aturBpjsRiwayat() {
    const bpjs = document.getElementById('rw-edit-bayar').value === 'bpjs';
    document.getElementById('rw-row-bpjs').style.display = bpjs ? '' : 'none';

    if (!bpjs) document.getElementById('rw-edit-bpjs').value = '';
}

async function simpanEditRiwayat() {
    const id = document.getElementById('rw-edit-id').value;
    const poli = document.getElementById('rw-edit-poli').value;
    const bayar = document.getElementById('rw-edit-bayar').value;
    const bpjs = document.getElementById('rw-edit-bpjs').value.trim();

    if (!poli) {
        alert('Pilih poli terlebih dahulu.');
        return;
    }

    if (bayar === 'bpjs' && !/^\d{13}$/.test(bpjs)) {
        alert('Nomor BPJS harus 13 digit angka.');
        return;
    }

    const tombol = document.getElementById('rw-simpan');
    tombol.disabled = true;

    try {
        const res = await fetch(urlKunjunganId(id), {
            method: 'PUT',
            headers: headerJson,
            body: JSON.stringify({
                poli: poli,
                dokter: document.getElementById('rw-edit-dokter').value,
                pembayaran: bayar,
                nomor_bpjs: bayar === 'bpjs' ? bpjs : null
            })
        });

        const json = await res.json();

        if (!res.ok || !json.success) {
            const pesan = Object.values(json.errors || {}).flat().join('\n');
            throw new Error(pesan || json.message || 'Gagal menyimpan.');
        }

        riwayatBerubah = true;
        batalEditRiwayat();
        await muatRiwayat();
    } catch (err) {
        alert('Perubahan belum tersimpan: ' + err.message);
    } finally {
        tombol.disabled = false;
    }
}

async function hapusRiwayat(id) {
    if (!confirm('Hapus kunjungan ini? Data pemeriksaan pada kunjungan ini juga ikut terhapus.')) {
        return;
    }

    try {
        const res = await fetch(urlKunjunganId(id), {
            method: 'DELETE',
            headers: headerJson
        });

        const json = await res.json();

        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal menghapus kunjungan.');
        }

        riwayatBerubah = true;
        batalEditRiwayat();
        await muatRiwayat();
    } catch (err) {
        alert(err.message);
    }
}

function tutupRiwayat() {
    document.getElementById('riwayatModal').classList.remove('show');

    // Segarkan tabel utama bila ada perubahan
    if (riwayatBerubah) window.location.reload();
}

/* ===== TAMBAH KUNJUNGAN ===== */
const dokterPerPoliKj = {
    saraf: 'dr. Ratna Wijayanti, Sp.S',
    obgyn: 'dr. Aditya Iqbal M, Sp.OG',
    jantung: 'dr. Bagus Fitriadi, Sp.JP',
    jiwa: 'dr. Devi Anggraeni P, Sp.KJ',
    radiologi: 'dr. Ichwanul Aminin, Sp.Rad'
};

document.addEventListener('DOMContentLoaded', function () {
    const poli = document.getElementById('kj-poli');
    if (poli) {
        poli.addEventListener('change', function () {
            document.getElementById('kj-dokter').value = dokterPerPoliKj[poli.value] || '';
        });
    }

    // Tampilkan/sembunyikan No. BPJS saat metode pembayaran diganti
    const bayar = document.getElementById('kj-pembayaran');
    if (bayar) bayar.addEventListener('change', aturNoBpjsKj);

    // Modal riwayat: poli -> dokter otomatis, pembayaran -> No. BPJS
    const rwPoli = document.getElementById('rw-edit-poli');
    if (rwPoli) {
        rwPoli.addEventListener('change', function () {
            document.getElementById('rw-edit-dokter').value =
                dokterPerPoliKj[rwPoli.value] || '';
        });
    }

    const rwBayar = document.getElementById('rw-edit-bayar');
    if (rwBayar) rwBayar.addEventListener('change', aturBpjsRiwayat);

    // Placeholder abu-abu pada select di modal kunjungan (sama seperti form input)
    document.querySelectorAll('#kunjunganModal .box select').forEach(function (sel) {
        const tandai = () => sel.classList.toggle('kosong', sel.value === '');
        sel.addEventListener('change', tandai);
        tandai();
    });
});

function formatHpKj(input) {
    let sisa = input.value.startsWith('+62') ? input.value.slice(3) : input.value;
    let digit = sisa.replace(/[^0-9]/g, '').replace(/^0+/, '');
    if (digit.startsWith('62')) digit = digit.slice(2);
    input.value = '+62' + digit.slice(0, 10);
}

// Tampilkan No. BPJS hanya jika pembayaran = BPJS
function aturNoBpjsKj() {
    const sel = document.getElementById('kj-pembayaran');
    const baris = document.getElementById('kj-row-no-bpjs');
    const input = document.getElementById('kj-no-bpjs');
    const error = document.getElementById('kjNoBpjsError');

    if (!sel || !baris || !input) return;

    const tampil = sel.value === 'bpjs';
    baris.style.display = tampil ? '' : 'none';
    input.required = tampil;

    if (!tampil) {
        input.value = '';
        input.style.borderColor = '';
        if (error) error.style.display = 'none';
    }
}

// No. BPJS: hanya angka, maksimal 13 digit
function formatBpjsKj(input) {
    const error = document.getElementById('kjNoBpjsError');
    const adaNonAngka = /[^0-9]/.test(input.value);

    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 13);

    const kurang = input.value.length > 0 && input.value.length < 13;

    if (adaNonAngka || kurang) {
        if (error) {
            error.textContent = 'Nomor BPJS harus 13 digit angka.';
            error.style.display = 'block';
        }
        input.style.borderColor = 'red';
    } else {
        if (error) error.style.display = 'none';
        input.style.borderColor = '';
    }
}

// Kosongkan hasil General Consent sebelumnya pada form kunjungan
function resetConsentKj() {
    const form = document.getElementById('formKunjungan');
    if (!form) return;

    form.elements['general_consent'].value = '0';

    form.querySelectorAll('input[name^="gc_"]').forEach(function (input) {
        input.value = '';
    });

    const btn = document.getElementById('btnConsent');
    if (btn) {
        btn.textContent = 'General Consent';
        btn.classList.remove('sudah');
    }
}

// Buka modal General Consent dengan data pasien dari modal kunjungan
function bukaConsentDariKunjungan() {
    if (typeof window.bukaConsent !== 'function') {
        alert('Fungsi bukaConsent belum ditemukan. Periksa JavaScript di file partial general-consent.blade.php.');
        return;
    }

    const nilai = id => (document.getElementById(id)?.value ?? '').trim();

    window.bukaConsent({
        norm: nilai('kj-no-rm'),
        nama: nilai('kj-nama'),
        ttl: nilai('kj-ttl'),
        umur: nilai('kj-umur'),
        jk: nilai('kj-jk'),
        hp: nilai('kj-hp')
    });
}

// Gabungkan alamat lengkap, RT, RW, wilayah, kode pos, dan negara penanggung jawab
// menjadi satu teks untuk kolom "pj_alamat" (urutan sama dengan form Input Pasien Baru)
function gabungAlamatPjKj() {
    const nilai = id => (document.getElementById(id)?.value || '').trim();

    const bagian = [nilai('kj-pj-alamat-detail')];
    if (nilai('kj-pj-rt')) bagian.push('RT ' + nilai('kj-pj-rt'));
    if (nilai('kj-pj-rw')) bagian.push('RW ' + nilai('kj-pj-rw'));

    return bagian.concat([
        nilai('kj-pj-kelurahan'),
        nilai('kj-pj-kecamatan'),
        nilai('kj-pj-kabupaten'),
        nilai('kj-pj-provinsi'),
        nilai('kj-pj-kode-pos'),
        nilai('kj-pj-negara')
    ]).filter(Boolean).join(', ');
}

// Alamat pasien di database tersimpan gabungan: "Jl. Mawar 1, RT 02, RW 05".
// Fungsi ini memecahnya kembali menjadi alamat lengkap, RT, dan RW.
function pisahAlamat(alamat) {
    const teks = String(alamat || '');

    const rt = teks.match(/\bRT\s*\.?\s*(\d+)/i);
    const rw = teks.match(/\bRW\s*\.?\s*(\d+)/i);

    const detail = teks
        .replace(/,?\s*\bRT\s*\.?\s*\d+/gi, '')
        .replace(/,?\s*\bRW\s*\.?\s*\d+/gi, '')
        .replace(/^[\s,]+|[\s,]+$/g, '')
        .trim();

    return {
        detail: detail,
        rt: rt ? rt[1] : '',
        rw: rw ? rw[1] : ''
    };
}

// Gabungkan alamat lengkap + RT + RW pasien menjadi satu teks (format sama dengan form Input)
function gabungAlamatPasien(detail, rt, rw) {
    const bagian = [String(detail || '').trim()];
    if (String(rt || '').trim()) bagian.push('RT ' + String(rt).trim());
    if (String(rw || '').trim()) bagian.push('RW ' + String(rw).trim());

    return bagian.filter(Boolean).join(', ');
}

// Wajib mengisi General Consent sebelum kunjungan disimpan
function validasiKunjungan(form) {
    // No. BPJS wajib 13 digit kalau pembayaran = BPJS
    if (form.elements['pembayaran'].value === 'bpjs' &&
        !/^\d{13}$/.test(form.elements['nomor_bpjs'].value)) {
        alert('Nomor BPJS harus 13 digit angka.');
        document.getElementById('kj-no-bpjs').focus();
        return false;
    }

    if (form.elements['general_consent'].value !== '1') {
        alert('General Consent belum disetujui. Lengkapi General Consent terlebih dahulu.');
        bukaConsentDariKunjungan();
        return false;
    }

    // Gabungkan alamat penanggung jawab ke field yang dikirim ke server
    document.getElementById('kj-pj-alamat').value = gabungAlamatPjKj();

    simpanStatusKunjungan(form);
    return true;
}

function bukaKunjungan(button) {
    const hasil = ambilDataBaris(button);
    if (!hasil) return;

    const d = hasil.data;
    const now = new Date();
    const tgl = [
        String(now.getDate()).padStart(2, '0'),
        String(now.getMonth() + 1).padStart(2, '0'),
        now.getFullYear()
    ].join('-');

    // Pisahkan alamat gabungan menjadi alamat lengkap + RT + RW
    const alamatPisah = pisahAlamat(d.alamat);

    const peta = {
        'kj-tgl': tgl,
        'kj-no-rm': d.no_rm,
        'kj-rm2': d.no_rm,
        'kj-nama': d.nama_pasien,
        'kj-nik': d.nik,
        'kj-ttl': `${d.tempat_lahir || '-'}, ${formatTanggal(d.tgl_lahir)}`,
        'kj-umur': d.umur,
        'kj-jk': d.jenis_kelamin,
        'kj-agama': d.agama,
        'kj-pendidikan': d.pendidikan,
        'kj-pekerjaan': d.pekerjaan,
        'kj-hp': d.no_hp,
        'kj-suku': d.suku,
        'kj-bangsa': d.bangsa,
        'kj-bahasa': d.bahasa,
        'kj-alamat': alamatPisah.detail,
        'kj-rt': alamatPisah.rt,
        'kj-rw': alamatPisah.rw,
        'kj-kelurahan': d.kelurahan,
        'kj-kecamatan': d.kecamatan,
        'kj-kabupaten': d.kabupaten,
        'kj-provinsi': d.provinsi,
        'kj-kodepos': d.kode_pos
    };

    Object.entries(peta).forEach(([id, nilai]) => {
        const el = document.getElementById(id);
        if (el) el.value = nilai || '';
    });

    // Pembayaran terakhir pasien dijadikan nilai awal (masih bisa diubah)
    const bayar = String(d.pembayaran || '').toLowerCase();
    document.getElementById('kj-pembayaran').value =
        bayar === 'bpjs' ? 'bpjs' :
        bayar === 'umum' ? 'umum' :
        bayar.includes('asuransi') ? 'asuransi' : '';

    // No. BPJS terakhir pasien jadi nilai awal (kalau ada), lalu atur tampilannya
    document.getElementById('kj-no-bpjs').value = d.no_bpjs || '';
    aturNoBpjsKj();

    // Poli dan dokter dikosongkan
    ['kj-poli', 'kj-dokter'].forEach(id => document.getElementById(id).value = '');

    // Penanggung jawab dikosongkan (nilai awal wilayah: Jawa Timur, Kabupaten Ngawi)
    if (typeof window.resetPjKj === 'function') window.resetPjKj();

    // Perbarui warna placeholder semua select di modal
    document.querySelectorAll('#kunjunganModal .box select').forEach(function (sel) {
        sel.classList.toggle('kosong', sel.value === '');
    });

    // General Consent harus diisi ulang untuk setiap kunjungan
    resetConsentKj();

    document.getElementById('formKunjungan').action =
        "{{ url('pendaftaran') }}/" + encodeURIComponent(d.no_rm) + "/kunjungan";

    document.getElementById('kunjunganModal').classList.add('show');
}

function tutupKunjungan() {
    document.getElementById('kunjunganModal').classList.remove('show');
}

// Status "periksa" di browser, sama seperti saat pendaftaran baru
function simpanStatusKunjungan(form) {
    const awalan = {
        obgyn: 'obgyn', saraf: 'syaraf', jantung: 'jantung', jiwa: 'jiwa', radiologi: 'radiologi'
    }[form.elements['poli'].value];

    const noRm = (document.getElementById('kj-no-rm').value || '').trim().toUpperCase();
    if (!awalan || !noRm) return;

    try {
        const status = JSON.parse(localStorage.getItem(awalan + '_status_periksa')) || {};
        status[noRm] = 'periksa';
        localStorage.setItem(awalan + '_status_periksa', JSON.stringify(status));

        const waktu = JSON.parse(localStorage.getItem(awalan + '_waktu_selesai')) || {};
        delete waktu[noRm];
        localStorage.setItem(awalan + '_waktu_selesai', JSON.stringify(waktu));
    } catch (err) {
        console.error(err);
    }
}

// Pilih <option> berdasarkan teks (data di tabel disimpan sebagai teks, mis. "Perempuan")
function pilihOpsiByTeks(idSelect, teks) {
    const sel = document.getElementById(idSelect);
    if (!sel) return;

    const opsi = Array.from(sel.options).find(
        o => o.text.trim().toLowerCase() === String(teks || '').trim().toLowerCase()
    );

    sel.value = opsi ? opsi.value : sel.options[0].value;
}

function hitungUmurEdit() {
    const tgl = document.getElementById('editTglLahir').value;
    const out = document.getElementById('editUmur');

    if (!tgl) {
        out.value = '-';
        return;
    }

    const lahir = new Date(tgl + 'T00:00:00');
    const now = new Date();
    let umur = now.getFullYear() - lahir.getFullYear();
    const belumUlangTahun =
        now.getMonth() < lahir.getMonth() ||
        (now.getMonth() === lahir.getMonth() && now.getDate() < lahir.getDate());

    if (belumUlangTahun) umur--;

    out.value = umur >= 0 ? umur + ' tahun' : '-';
}

function bukaEdit(button) {
    const hasil = ambilDataBaris(button);
    if (!hasil) return;

    const d = hasil.data;

    document.getElementById('editRow').value =
        Array.from(document.querySelectorAll('.row-pasien')).indexOf(hasil.row);

    // Pisahkan alamat gabungan menjadi alamat lengkap + RT + RW
    const alamatPisah = pisahAlamat(d.alamat);

    // Kolom wilayah (provinsi, kabupaten, kecamatan, kelurahan) diisi
    // terpisah oleh isiWilayahEdit() karena berupa dropdown berjenjang.
    const peta = {
        'editRm': d.no_rm,
        'editNama': d.nama_pasien,
        'editNik': d.nik,
        'editTempatLahir': d.tempat_lahir,
        'editTglLahir': String(d.tgl_lahir || '').substring(0, 10),
        'editHp': d.no_hp,
        'editSuku': d.suku,
        'editBangsa': d.bangsa,
        'editBahasa': d.bahasa,
        'editAlamat': alamatPisah.detail,
        'editRt': alamatPisah.rt,
        'editRw': alamatPisah.rw,
        'editKodePos': d.kode_pos
    };

    Object.entries(peta).forEach(([id, nilai]) => {
        const el = document.getElementById(id);
        if (el) el.value = nilai || '';
    });

    pilihOpsiByTeks('editJk', d.jenis_kelamin);
    pilihOpsiByTeks('editAgama', d.agama);
    pilihOpsiByTeks('editPendidikan', d.pendidikan);
    pilihOpsiByTeks('editPekerjaan', d.pekerjaan);

    hitungUmurEdit();

    if (typeof window.isiWilayahEdit === 'function') {
        window.isiWilayahEdit(d);
    }

    document.getElementById('editModal').classList.add('show');
}

function tutupEdit() {
    document.getElementById('editModal').classList.remove('show');
}

async function simpanEdit() {
    const noRm = document.getElementById('editRm').value.trim();

    if (!noRm) {
        alert('No. Rekam Medis tidak ditemukan.');
        return;
    }

    const nilai = id => (document.getElementById(id)?.value ?? '').trim();

    // NIK wajib lengkap 16 digit angka
    if (!/^\d{16}$/.test(nilai('editNik'))) {
        alert('NIK harus terdiri dari 16 digit angka.');
        document.getElementById('editNik').focus();
        return;
    }

    const payload = {
        nama_pasien: nilai('editNama'),
        nik: nilai('editNik'),
        tempat_lahir: nilai('editTempatLahir'),
        tgl_lahir: nilai('editTglLahir'),
        jenis_kelamin: nilai('editJk'),
        agama: nilai('editAgama'),
        pendidikan: nilai('editPendidikan'),
        pekerjaan: nilai('editPekerjaan'),
        no_hp: nilai('editHp'),
        suku: nilai('editSuku'),
        bangsa: nilai('editBangsa'),
        bahasa: nilai('editBahasa'),
        // Alamat lengkap + RT + RW digabung jadi satu teks (sama seperti saat pendaftaran)
        alamat: gabungAlamatPasien(nilai('editAlamat'), nilai('editRt'), nilai('editRw')),
        kelurahan: nilai('editKelurahan'),
        kecamatan: nilai('editKecamatan'),
        kabupaten: nilai('editKabupaten'),
        provinsi: nilai('editProvinsi'),
        kode_pos: nilai('editKodePos')
    };

    const tombol = document.querySelector('#editModal .btn-modal-primary');
    const teksAwal = tombol.textContent;
    tombol.disabled = true;
    tombol.textContent = 'Menyimpan...';

    try {
        const response = await fetch(
            "{{ url('pendaftaran') }}/" + encodeURIComponent(noRm),
            {
                method: 'PUT',
                headers: headerJson,
                body: JSON.stringify(payload)
            }
        );

        const teks = await response.text();
        let hasil;

        try {
            hasil = JSON.parse(teks);
        } catch (e) {
            console.error('Respons bukan JSON:', response.status, teks);
            throw new Error('Server tidak mengirim respons JSON (status ' + response.status + ').');
        }

        if (!response.ok || !hasil.success) {
            const pesanValidasi = Object.values(hasil.errors || {}).flat().join('\n');
            throw new Error(pesanValidasi || hasil.message || 'Gagal menyimpan perubahan.');
        }

        alert(hasil.message || 'Data pasien berhasil diperbarui.');
        window.location.reload();

    } catch (error) {
        console.error('Gagal menyimpan edit pasien:', error);
        alert('Perubahan belum tersimpan: ' + error.message);
    } finally {
        tombol.disabled = false;
        tombol.textContent = teksAwal;
    }
}

async function hapusPasien(button) {
    const hasil = ambilDataBaris(button);
    if (!hasil) return;

    const d = hasil.data || {};
    const noRm = String(d.no_rm || '').trim();
    const namaPasien = String(d.nama_pasien || noRm).trim();

    if (!noRm) {
        alert('Nomor RM pasien tidak ditemukan.');
        return;
    }

    if (!confirm(`Yakin ingin menghapus data pasien ${namaPasien} (No. RM: ${noRm}) secara permanen?`)) {
        return;
    }

    try {
        const response = await fetch(
            "{{ url('pendaftaran') }}/" + encodeURIComponent(noRm),
            {
                method: 'DELETE',
                headers: headerJson
            }
        );

        const teks = await response.text();
        let data;

        try {
            data = JSON.parse(teks);
        } catch (e) {
            console.error('Respons bukan JSON:', response.status, teks);
            throw new Error('Server tidak mengirim respons JSON (status ' + response.status + ').');
        }

        if (response.ok && data.success) {
            alert(data.message || 'Data pasien berhasil dihapus.');
            window.location.reload();
        } else {
            alert(data.message || 'Gagal menghapus data pasien.');
        }
    } catch (error) {
        console.error('Gagal menghapus pasien:', error);
        alert('Terjadi kesalahan saat mencoba menghapus data pasien: ' + error.message);
    }
}

// Klik baris pasien (di luar kolom aksi) -> tampilkan riwayat kunjungan
document.addEventListener('click', function (event) {
    const row = event.target.closest('.row-pasien');
    if (!row || event.target.closest('.aksi-cell')) return;

    bukaRiwayat(row);
});

document.addEventListener('click', function(event) {
    if (event.target === document.getElementById('pasienModal')) {
        closePasienModal();
    }

    if (event.target === document.getElementById('riwayatModal')) {
        tutupRiwayat();
    }

    if (event.target === document.getElementById('kunjunganModal')) {
        tutupKunjungan();
    }

    if (event.target === document.getElementById('editModal')) {
        tutupEdit();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closePasienModal();
        tutupRiwayat();
        tutupKunjungan();
        tutupEdit();
    }
});
</script>

<script>
/* =========================================================
   DROPDOWN WILAYAH BERJENJANG UNTUK MODAL EDIT (langsung dari API)
   ========================================================= */
(function () {
    const API = 'https://api.kodewilayah.web.id';
    const urutan = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];
    const idElemen = {
        provinsi: 'editProvinsi',
        kabupaten: 'editKabupaten',
        kecamatan: 'editKecamatan',
        kelurahan: 'editKelurahan',
    };
    const endpoint = {
        provinsi: () => `${API}/provinces`,
        kabupaten: id => `${API}/regencies/${id}`,
        kecamatan: id => `${API}/districts/${id}`,
        kelurahan: id => `${API}/villages/${id}`,
    };
    const label = {
        provinsi: 'Provinsi',
        kabupaten: 'Kabupaten/Kota',
        kecamatan: 'Kecamatan',
        kelurahan: 'Kelurahan',
    };
    const cache = new Map();

    const el = nama => document.getElementById(idElemen[nama]);
    const idDari = s => s.selectedOptions[0]?.dataset.id || null;
    const tandai = s => s.classList.toggle('kosong', s.value === '');

    // Samakan penulisan, mis. "KABUPATEN NGAWI" dan "Ngawi"
    const polos = t => String(t || '').trim().toLowerCase();
    const tanpaKab = t => polos(t).replace(/^kabupaten\s+/, '');

    async function ambil(url) {
        if (cache.has(url)) return cache.get(url);

        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const json = await res.json();
        const data = json.success ? json.data : [];
        cache.set(url, data);
        return data;
    }

    async function muat(nama, parentId, terpilih = null) {
        const s = el(nama);

        s.innerHTML = `<option value="">${label[nama]}</option>`;

        if (nama === 'provinsi' || parentId) {
            try {
                const data = await ambil(endpoint[nama](parentId));

                data.forEach(d => {
                    const opt = new Option(d.name, d.name);
                    opt.dataset.id = String(d.code);
                    s.add(opt);
                });
            } catch (err) {
                console.error('Gagal memuat data wilayah:', err);
            }
        }

        if (terpilih) {
            const opsi = Array.from(s.options);
            const cocok =
                opsi.find(o => polos(o.value) === polos(terpilih)) ||
                opsi.find(o => o.value && tanpaKab(o.value) === tanpaKab(terpilih));

            if (cocok) {
                cocok.selected = true;
            } else {
                // Nilai lama yang tidak ada di daftar tetap dipertahankan
                const lama = new Option(terpilih, terpilih);
                s.add(lama);
                lama.selected = true;
            }
        }

        tandai(s);
    }

    function kosongkanSetelah(nama) {
        urutan.slice(urutan.indexOf(nama) + 1).forEach(n => muat(n, null));
    }

    // Dipanggil dari bukaEdit(): isi keempat dropdown sesuai data pasien
    window.isiWilayahEdit = async function (d) {
        const terpilih = {
            provinsi: d.provinsi,
            kabupaten: d.kabupaten,
            kecamatan: d.kecamatan,
            kelurahan: d.kelurahan,
        };

        let id = null;
        for (const n of urutan) {
            await muat(n, id, terpilih[n]);
            id = idDari(el(n));
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        urutan.slice(0, 3).forEach((nama, i) => {
            el(nama).addEventListener('change', async () => {
                kosongkanSetelah(nama);
                await muat(urutan[i + 1], idDari(el(nama)));
            });
        });
    });
})();
</script>

<script>
/* =========================================================
   PENANGGUNG JAWAB DI MODAL TAMBAH KUNJUNGAN
   Wilayah berjenjang + kode pos otomatis + centang
   "Sama dengan alamat pasien" (sama seperti form Input Pasien Baru).
   Prefix id elemen: "kj-pj-"
   ========================================================= */
(function () {
    const API = 'https://api.kodewilayah.web.id';
    const KODEPOS_HOSTS = [
        'https://kodepos.vercel.app',
        'https://kodepos.onrender.com',
    ];
    const urutan = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'];
    const endpoint = {
        provinsi: () => `${API}/provinces`,
        kabupaten: id => `${API}/regencies/${id}`,
        kecamatan: id => `${API}/districts/${id}`,
        kelurahan: id => `${API}/villages/${id}`,
    };
    const label = {
        provinsi: '-- Pilih Provinsi --',
        kabupaten: '-- Pilih Kabupaten/Kota --',
        kecamatan: '-- Pilih Kecamatan --',
        kelurahan: '-- Pilih Kelurahan/Desa --',
    };
    const labelDahulu = {
        kabupaten: '-- Pilih Provinsi dahulu --',
        kecamatan: '-- Pilih Kabupaten/Kota dahulu --',
        kelurahan: '-- Pilih Kecamatan dahulu --',
    };
    const NILAI_AWAL = { provinsi: 'JAWA TIMUR', kabupaten: 'KABUPATEN NGAWI' };

    const sel = {
        provinsi: document.getElementById('kj-pj-provinsi'),
        kabupaten: document.getElementById('kj-pj-kabupaten'),
        kecamatan: document.getElementById('kj-pj-kecamatan'),
        kelurahan: document.getElementById('kj-pj-kelurahan'),
    };
    const kodePos = document.getElementById('kj-pj-kode-pos');
    const pesanKodePos = document.getElementById('kjPjKodePosError');
    const cek = document.getElementById('kj-pj-alamat-sama');

    if (!sel.provinsi || !kodePos || !cek) return;

    const cache = new Map();
    const berjalan = new Map();
    const cacheKodePos = new Map();

    const idDari = s => s.selectedOptions[0]?.dataset.id || null;
    const tandai = s => s.classList.toggle('kosong', s.value === '');
    const polos = t => String(t || '').trim().toLowerCase();
    const buangAwalan = t => polos(t)
        .replace(/^(kabupaten|kab\.?|kota administrasi|kota adm\.?|kota|kecamatan|kec\.?|kelurahan|kel\.?|desa)\s+/, '')
        .replace(/[^a-z0-9 ]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    async function ambil(url) {
        if (cache.has(url)) return cache.get(url);
        if (berjalan.has(url)) return berjalan.get(url);

        const tugas = (async () => {
            let galat = null;

            for (let percobaan = 0; percobaan < 3; percobaan++) {
                try {
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('HTTP ' + res.status);

                    const json = await res.json();
                    const data = json.success && Array.isArray(json.data) ? json.data : [];
                    if (!data.length) throw new Error('Data wilayah kosong');

                    cache.set(url, data);
                    return data;
                } catch (err) {
                    galat = err;
                    await new Promise(r => setTimeout(r, 400 * (percobaan + 1)));
                }
            }

            throw galat;
        })();

        berjalan.set(url, tugas);
        try {
            return await tugas;
        } finally {
            berjalan.delete(url);
        }
    }

    async function cariDiLayanan(q) {
        if (cacheKodePos.has(q)) return cacheKodePos.get(q);

        const coba = async host => {
            const ctl = new AbortController();
            const timer = setTimeout(() => ctl.abort(), 8000);

            try {
                const res = await fetch(
                    `${host}/search/?q=${encodeURIComponent(q)}`,
                    { headers: { 'Accept': 'application/json' }, signal: ctl.signal }
                );
                if (!res.ok) throw new Error('HTTP ' + res.status);

                const json = await res.json();
                if (!Array.isArray(json.data)) throw new Error('Format data tidak dikenal');
                return json.data;
            } catch (err) {
                const pesan = err.name === 'AbortError' ? 'waktu habis' : err.message;
                console.warn('Layanan kode pos gagal (' + host + '): ' + pesan);
                throw new Error(pesan);
            } finally {
                clearTimeout(timer);
            }
        };

        try {
            const data = await Promise.any(KODEPOS_HOSTS.map(coba));
            cacheKodePos.set(q, data);
            return data;
        } catch (agg) {
            const rincian = (agg.errors || []).map(e => e.message).join(' / ');
            throw new Error(rincian || 'Layanan kode pos tidak terjangkau');
        }
    }

    function pilihTerbaik(hasil, desa, kec, kab, prov) {
        const sama = (a, b) => buangAwalan(a) === buangAwalan(b);

        const kandidat = hasil.filter(h => sama(h.village, desa));
        if (!kandidat.length) return null;

        return (
            kandidat.find(h => sama(h.district, kec) && sama(h.regency, kab)) ||
            kandidat.find(h => sama(h.district, kec) && polos(h.province) === polos(prov)) ||
            kandidat.find(h => sama(h.regency, kab)) ||
            kandidat.find(h => polos(h.province) === polos(prov)) ||
            null
        );
    }

    let tokenKodePos = 0;
    let tokenSet = 0;

    function tampilPesan(teks) {
        if (!pesanKodePos) return;
        pesanKodePos.textContent = teks;
        pesanKodePos.style.display = teks ? 'block' : 'none';
    }

    async function muat(nama, parentId, terpilih = null) {
        const s = sel[nama];
        const menunggu = nama !== 'provinsi' && !parentId;

        s.innerHTML = `<option value="">${menunggu ? labelDahulu[nama] : label[nama]}</option>`;
        tandai(s);

        if (menunggu) return;

        try {
            const data = await ambil(endpoint[nama](parentId));

            data.forEach(d => {
                const opt = new Option(d.name, d.name);
                opt.dataset.id = String(d.code);
                s.add(opt);
            });

            if (terpilih) {
                const opsi = Array.from(s.options);
                const cocok =
                    opsi.find(o => polos(o.value) === polos(terpilih)) ||
                    opsi.find(o => o.value && buangAwalan(o.value) === buangAwalan(terpilih));

                if (cocok) cocok.selected = true;
            }

            tandai(s);
        } catch (err) {
            console.error('Gagal memuat data wilayah:', err);
        }
    }

    async function isiKodePos() {
        const token = ++tokenKodePos;
        const kel = sel.kelurahan.value;

        tampilPesan('');

        if (!kel) {
            kodePos.value = '';
            return;
        }

        kodePos.placeholder = 'Mencari kode pos...';

        try {
            const hasil = await cariDiLayanan(buangAwalan(kel));
            if (token !== tokenKodePos) return;

            const cocok = pilihTerbaik(
                hasil,
                kel,
                sel.kecamatan.value,
                sel.kabupaten.value,
                sel.provinsi.value
            );

            if (cocok && cocok.code) {
                kodePos.value = String(cocok.code).padStart(5, '0');
                kodePos.style.borderColor = '';
            } else {
                kodePos.value = '';
                tampilPesan('Kode pos untuk "' + kel + '" tidak ditemukan, isi manual.');
            }
        } catch (err) {
            if (token !== tokenKodePos) return;
            console.error('Gagal mencari kode pos:', err);
            kodePos.value = '';
            tampilPesan('Layanan kode pos tidak terjangkau (' + err.message + '), isi manual.');
        } finally {
            if (token === tokenKodePos) kodePos.placeholder = 'Kode pos';
        }
    }

    function kosongkanSetelah(nama) {
        urutan.slice(urutan.indexOf(nama) + 1).forEach(n => muat(n, null));
    }

    urutan.slice(0, 3).forEach((nama, i) => {
        sel[nama].addEventListener('change', async () => {
            tokenKodePos++;
            kodePos.value = '';
            tampilPesan('');
            kosongkanSetelah(nama);
            await muat(urutan[i + 1], idDari(sel[nama]));
        });
    });

    sel.kelurahan.addEventListener('change', isiKodePos);

    // Isi seluruh dropdown dari nilai yang diberikan
    async function setNilai(v) {
        const saya = ++tokenSet;
        tokenKodePos++;
        tampilPesan('');

        let id = null;
        for (const n of urutan) {
            await muat(n, id, v[n]);
            if (saya !== tokenSet) return;
            id = idDari(sel[n]);
        }

        kodePos.value = v.kode_pos || '';
        kodePos.style.borderColor = '';
    }

    /* ---------- Centang "Sama dengan alamat pasien" ---------- */
    const kolomPj = [
        'kj-pj-alamat-detail', 'kj-pj-rt', 'kj-pj-rw', 'kj-pj-negara', 'kj-pj-kode-pos',
        'kj-pj-provinsi', 'kj-pj-kabupaten', 'kj-pj-kecamatan', 'kj-pj-kelurahan'
    ];

    function kunciPj(kunci) {
        kolomPj.forEach(function (id) {
            const el = document.getElementById(id);
            if (!el) return;

            if (el.tagName === 'SELECT') {
                // select tidak punya readOnly; matikan klik agar nilainya tetap terkirim
                el.style.pointerEvents = kunci ? 'none' : '';
                el.tabIndex = kunci ? -1 : 0;
            } else {
                el.readOnly = kunci;
            }
            el.style.backgroundColor = kunci ? '#f3f4f6' : '';
        });
    }

    // Salin alamat pasien (alamat lengkap, RT, RW, wilayah, kode pos) ke penanggung jawab
    function salinDariPasien() {
        const nilai = id => (document.getElementById(id)?.value || '').trim();

        document.getElementById('kj-pj-alamat-detail').value = nilai('kj-alamat');
        document.getElementById('kj-pj-rt').value = nilai('kj-rt');
        document.getElementById('kj-pj-rw').value = nilai('kj-rw');
        document.getElementById('kj-pj-negara').value = 'Indonesia';

        setNilai({
            provinsi: nilai('kj-provinsi'),
            kabupaten: nilai('kj-kabupaten'),
            kecamatan: nilai('kj-kecamatan'),
            kelurahan: nilai('kj-kelurahan'),
            kode_pos: nilai('kj-kodepos'),
        });
    }

    cek.addEventListener('change', function () {
        kunciPj(cek.checked);
        if (cek.checked) salinDariPasien();
    });

    // Dipanggil dari bukaKunjungan(): kosongkan seluruh bagian Penanggung Jawab
    window.resetPjKj = function () {
        tokenKodePos++;
        tokenSet++;
        tampilPesan('');

        cek.checked = false;
        kunciPj(false);

        ['kj-pj-nama', 'kj-pj-alamat-detail', 'kj-pj-rt', 'kj-pj-rw', 'kj-pj-alamat']
            .forEach(id => { const e = document.getElementById(id); if (e) e.value = ''; });

        ['kj-pj-jk', 'kj-pj-hubungan']
            .forEach(id => { const e = document.getElementById(id); if (e) e.value = ''; });

        document.getElementById('kj-pj-hp').value = '+62';
        document.getElementById('kj-pj-negara').value = 'Indonesia';

        // Nilai awal wilayah: Jawa Timur, Kabupaten Ngawi
        setNilai({
            provinsi: NILAI_AWAL.provinsi,
            kabupaten: NILAI_AWAL.kabupaten,
            kecamatan: '',
            kelurahan: '',
            kode_pos: '',
        });
    };

    // Muat daftar provinsi lebih awal agar saat modal dibuka sudah siap
    window.resetPjKj();
})();
</script>
@endsection