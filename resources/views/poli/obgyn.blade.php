@extends('layouts.app')

@section('title', 'Poli Obgyn - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-stethoscope"></i>
@endsection
@section('header-title', 'Poli Obgyn')

@section('extra-css')
    {{-- Pakai CSS yang sama dengan halaman Pendaftaran karena struktur tabel & modalnya sama --}}
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    {{-- Layout tabel sama seperti Jantung --}}
    <link rel="stylesheet" href="{{ asset('css/obgyn.css') }}?v={{ @filemtime(public_path('css/obgyn.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/poli-jantung.css') }}?v={{ @filemtime(public_path('css/poli-jantung.css')) }}">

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

        /* Angka & tanggal jangan terpotong di tengah (menetralkan "anywhere" dari poli-jantung.css) */
        .table-pendaftaran th,
        .table-pendaftaran td {
            overflow-wrap: normal;
            word-break: normal;
        }

        /* Kolom No, No. RM, NIK, Tgl. Lahir, Tgl. Kunjungan: satu baris */
        .table-pendaftaran th:nth-child(1),
        .table-pendaftaran td:nth-child(1),
        .table-pendaftaran th:nth-child(2),
        .table-pendaftaran td:nth-child(2),
        .table-pendaftaran td:nth-child(4),
        .table-pendaftaran td:nth-child(5),
        .table-pendaftaran td:nth-child(8) {
            white-space: nowrap;
        }

        /* Teks panjang (Nama, Jenis Kelamin, Alamat, Pembayaran) boleh turun baris,
           supaya tabel muat tanpa geser layar */
        .table-pendaftaran td:nth-child(3),
        .table-pendaftaran td:nth-child(6),
        .table-pendaftaran td:nth-child(7),
        .table-pendaftaran td:nth-child(9) {
            white-space: normal;
            overflow-wrap: break-word;
        }
    </style>
@endsection

@section('content')

    {{-- =====================================================
         DAFTAR PASIEN POLI OBGYN

         Status tiap pasien ditampilkan dengan 2 bulatan:
         - Kuning : selesai koding (data $item->status_koding)
         - Hijau  : selesai pelayanan, SOAP/Assessment sudah
                    disimpan (data $item->status_periksa = 'selesai')
    ===================================================== --}}

    @php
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
        <form method="GET" action="{{ route('poli.obgyn') }}" class="filter-row" id="formFilterObgyn">
            {{-- Filter Periode --}}
            <div class="filter-item">
                <label>Periode</label>

                <input
                    type="date"
                    name="dari"
                    id="tanggalDariObgyn"
                    value="{{ $dari }}"
                >

                <span>s.d</span>

                <input
                    type="date"
                    name="sampai"
                    id="tanggalSampaiObgyn"
                    value="{{ $sampai }}"
                    min="{{ $dari }}"
                >
            </div>

            {{-- Filter Keyword --}}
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
                const form = document.getElementById('formFilterObgyn');
                const dari = document.getElementById('tanggalDariObgyn');
                const sampai = document.getElementById('tanggalSampaiObgyn');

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
                @forelse (($pasien ?? []) as $index => $item)
                    <tr class="row-pasien" data-pasien='@json($item)'
                        data-url="{{ route('poli.obgyn.kunjungan', $item->no_rm) }}"
                        title="Klik untuk melihat riwayat kunjungan">
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->no_rm }}</td>
                        <td>{{ $item->nama_pasien }}</td>

                        {{-- NIK disamarkan: 4 digit awal tampil, sisanya X --}}
                        <td>{{ \App\Helpers\Mask::nik($item->nik, 4, 'X') }}</td>
                        <td>{{ \Carbon\Carbon::parse($item->tgl_lahir)->format('d-m-Y') }}</td>
                        <td>{{ $item->jenis_kelamin_label ?? '-' }}</td>
                        <td>{{ $item->alamat }}</td>
                        <td>{{ !empty($item->tgl_registrasi) ? \Carbon\Carbon::parse($item->tgl_registrasi)->format('d-m-Y') : '-' }}</td>
                        <td>{{ $item->pembayaran }}</td>
                        <td class="aksi-cell">
                            <div class="aksi-wrap">
                                <button type="button" class="btn-aksi" title="Lihat Detail"
                                        onclick="event.stopPropagation(); bukaDetail(this)">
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
                    {{-- Baris kosong sebagai placeholder, selama belum ada data --}}
                    @for ($i = 0; $i < 6; $i++)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td></td>
                            <td></td>
                            <td></td>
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


    {{-- =====================================================
         MODAL DETAIL PASIEN
    ===================================================== --}}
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


    {{-- =====================================================
         MODAL TAMBAH KUNJUNGAN
    ===================================================== --}}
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


    {{-- =====================================================
         MODAL EDIT
         Nama Pasien dan NIK dibuat READONLY (terkunci).
         Hanya Alamat dan No. HP yang bisa diubah.
    ===================================================== --}}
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
                    <input type="text" id="editNama" readonly class="input-locked input-readonly-abu"
                           title="Nama tidak dapat diubah dari sini">
                </div>

                <div class="form-group">
                    <label>NIK</label>
                    <input type="text" id="editNik" inputmode="numeric" readonly class="input-locked input-readonly-abu"
                           title="NIK tidak dapat diubah dari sini">
                </div>

                <div class="form-group">
                    <label>No. HP</label>
                    <input type="text" id="editHp" inputmode="numeric"
                           oninput="this.value = this.value.replace(/[^0-9]/g, '')">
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


{{-- =====================================================
     JAVASCRIPT
===================================================== --}}
@section('extra-js')
<script>

// Kunci penyimpanan status periksa (sama dengan halaman Kunjungan & Pendaftaran)
const KUNCI_STATUS_PERIKSA = 'obgyn_status_periksa';

function bacaStatusPeriksa() {
    try {
        return JSON.parse(localStorage.getItem(KUNCI_STATUS_PERIKSA)) || {};
    } catch (e) {
        return {};
    }
}

// Waktu selesai pemeriksaan per pasien (timestamp), diisi saat Simpan di halaman kunjungan
const KUNCI_WAKTU_SELESAI = 'obgyn_waktu_selesai';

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

// Menyesuaikan 2 bulatan status tiap baris, lalu mengurutkan baris:
// - 🟡 kuning = selesai koding   (data.status_koding)
// - 🟢 hijau  = selesai pelayanan, SOAP/Assessment disimpan (data.status_periksa = 'selesai')
// Pasien yang SOAP-nya belum disimpan ada di atas, yang sudah disimpan di bawah.
function terapkanStatusPeriksa() {
    const rows = Array.from(
        document.querySelectorAll('.row-pasien')
    );

    if (rows.length === 0) return;

    rows.forEach(function (row, index) {
        // Simpan urutan awal dari data yang diterima Laravel.
        if (row.dataset.urutAwal === undefined) {
            row.dataset.urutAwal = index;
        }

        let data;

        try {
            data = JSON.parse(row.getAttribute('data-pasien'));
        } catch (error) {
            console.error('Data pasien tidak valid:', error);
            return;
        }

        const selesaiAssesment =
            String(data.status_periksa || 'periksa').toLowerCase() === 'selesai';
        const selesaiKoding = statusAktif(data.status_koding);

        row.dataset.statusPeriksa = selesaiAssesment ? 'selesai' : 'periksa';
        row.dataset.statusKoding = selesaiKoding ? 'selesai' : 'belum';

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

    // Urutkan pasien yang SOAP-nya belum disimpan di atas,
    // lalu pasien yang sudah selesai di bagian bawah.
    rows.sort(function (a, b) {
        const statusA = a.dataset.statusPeriksa;
        const statusB = b.dataset.statusPeriksa;

        if (statusA !== statusB) {
            return statusA === 'periksa' ? -1 : 1;
        }

        // Dalam kelompok yang sama, pertahankan urutan
        // yang dikirim oleh Laravel.
        return Number(a.dataset.urutAwal) -
            Number(b.dataset.urutAwal);
    });

    const tbody = rows[0].parentNode;

    rows.forEach(function (row) {
        tbody.appendChild(row);
    });

    perbaruiNomor();
}


function ambilDataBaris(button) {
    const row = button.closest('.row-pasien');
    if (!row) return null;
    try {
        return { row: row, data: JSON.parse(row.getAttribute('data-pasien')) };
    } catch (error) {
        console.error(error);
        return null;
    }
}

function formatTanggal(tanggal) {
    if (!tanggal) return '-';
    const d = new Date(tanggal);
    if (isNaN(d.getTime())) return tanggal;
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function isiDetail(data) {
    document.getElementById('m-no-rm').textContent = data.no_rm ?? '-';
    document.getElementById('m-hp').textContent = data.no_hp ?? '-';
    document.getElementById('m-nama').textContent = data.nama_pasien ?? '-';
    document.getElementById('m-suku').textContent = data.suku ?? '-';
    document.getElementById('m-nik').textContent = data.nik ?? '-';
    document.getElementById('m-bangsa').textContent = data.bangsa ?? '-';
    document.getElementById('m-ttl').textContent = (data.tempat_lahir ?? '-') + ' / ' + formatTanggal(data.tgl_lahir);
    document.getElementById('m-bahasa').textContent = data.bahasa ?? '-';
    document.getElementById('m-umur').textContent = data.umur ?? '-';
    document.getElementById('m-alamat').textContent = data.alamat ?? '-';
    document.getElementById('m-jk').textContent = data.jenis_kelamin_label ?? '-';
    document.getElementById('m-kelurahan').textContent = data.kelurahan ?? '-';
    document.getElementById('m-agama').textContent = data.agama_label ?? '-';
    document.getElementById('m-kecamatan').textContent = data.kecamatan ?? '-';
    document.getElementById('m-pendidikan').textContent = data.pendidikan_label ?? '-';
    document.getElementById('m-kabupaten').textContent = data.kabupaten ?? '-';
    document.getElementById('m-pekerjaan').textContent = data.pekerjaan_label ?? '-';
    document.getElementById('m-provinsi').textContent = data.provinsi ?? '-';
    document.getElementById('m-kodepos').textContent = data.kode_pos ?? '-';
    document.getElementById('m-pembayaran').textContent = data.pembayaran ?? '-';
    document.getElementById('m-poli').textContent = data.poli ?? '-';
    document.getElementById('m-dokter').textContent = (data.dokter && data.dokter.length > 0) ? data.dokter : '-';
    document.getElementById('m-pj-nama').textContent = data.pj_nama ?? '-';
    document.getElementById('m-pj-hubungan').textContent = data.pj_hubungan ?? '-';
    document.getElementById('m-pj-jk').textContent = data.pj_jenis_kelamin_label ?? '-';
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
    const tanggal = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');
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

    if (!tanggal) { alert('Tanggal kunjungan wajib diisi.'); return; }
    if (!poli) { alert('Silakan pilih poli.'); return; }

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

    document.getElementById('editRow').value = Array.from(document.querySelectorAll('.row-pasien')).indexOf(row);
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
    const index = parseInt(document.getElementById('editRow').value);
    const rows = document.querySelectorAll('.row-pasien');
    const row = rows[index];

    if (!row) { alert('Data pasien tidak ditemukan.'); return; }

    const data = JSON.parse(row.getAttribute('data-pasien'));

    // Hanya Alamat & No. HP yang boleh diubah. Nama & NIK sengaja tidak disentuh.
    data.no_hp = document.getElementById('editHp').value;
    data.alamat = document.getElementById('editAlamat').value;

    row.setAttribute('data-pasien', JSON.stringify(data));

    const kolom = row.querySelectorAll('td');
    kolom[6].textContent = data.alamat; // kolom Alamat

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
    // Sesuaikan 2 bulatan status (kuning/hijau) dengan status terakhir
    terapkanStatusPeriksa();

    document.querySelectorAll('.row-pasien').forEach(function (row) {
        row.addEventListener('click', function (event) {
            // Klik tombol mata (Lihat Detail) tetap membuka modal, bukan pindah halaman
            if (event.target.closest('button')) return;
            window.location.href = this.dataset.url;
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

// Kalau halaman dibuka lewat tombol Back (dari cache), status tetap diperbarui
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

// CATATAN: listener submit yang memanggil preventDefault() sudah DIHAPUS.
// Itulah penyebab filter Periode tidak pernah memuat data dari database.

</script>
@endsection