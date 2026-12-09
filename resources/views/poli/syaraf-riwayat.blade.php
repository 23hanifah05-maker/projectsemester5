@extends('layouts.app')

@section('title', 'Kunjungan Poli Syaraf - Klinik Utama Merah Putih')
@section('header-icon')
@section('header-title', 'Poli Saraf')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/syaraf-riwayat.css') }}?v={{ @filemtime(public_path('css/syaraf-riwayat.css')) }}">
@endsection

@section('content')

    @php
        $riwayat   = $riwayat ?? collect();
        $noRmAktif = data_get($pasien, 'no_rm', $no_rm ?? null);

        // slug poli -> nama route halaman detail kunjungan
        $routeDetail = [
            'obgyn'   => 'poli.obgyn.kunjungan.detail',
            'saraf'   => 'poli.syaraf.kunjungan.detail',
            'jantung' => 'poli.jantung.kunjungan.detail',
            'jiwa'    => 'poli.jiwa.kunjungan.detail',
        ];

        // Ambil data hasil radiologi dari satu baris riwayat.
        // Controller sebaiknya memuat relasi: ->with('poli', 'radiologi')
        $ambilRadiologi = function ($item) {
            $rad = data_get($item, 'radiologi') ?? data_get($item, 'hasil_radiologi') ?? $item;

            $pem = data_get($rad, 'pemeriksaan', []);
            if (is_string($pem)) {
                $dec = json_decode($pem, true);
                $pem = is_array($dec) ? $dec : array_filter(array_map('trim', explode(',', $pem)));
            }

            return [
                'pemeriksaan' => (array) $pem,
                'lainnya'     => trim((string) data_get($rad, 'lainnya', '')),
                'file'        => data_get($rad, 'file_scan'),
                'hasil'       => (string) data_get($rad, 'hasil', ''),
                'id_radiologi' => data_get($rad, 'id_radiologi'),
                'diubah'       => data_get($rad, 'diubah'),
            ];
        };

        $opsiRadiologi  = ['Foto Thoraks', 'MRI', 'USG Abdomen', 'Rontgen', 'CT Scan'];
        $modalRadiologi = [];   // data modal hasil radiologi per baris
    @endphp

    <div class="kj-card">

        {{-- DATA PASIEN --}}
        <div class="kj-datapasien-box">
            <div class="kj-section-title">Data Pasien</div>

            @if ($pasien)
                <div class="kj-fields">

                    <div class="kj-field">
                        <span class="kj-label">No RM</span>
                        <span class="kj-value">{{ $pasien->no_rm ?? '-' }}</span>
                    </div>

                    <div class="kj-field">
                        <span class="kj-label">Tempat, Tgl Lahir</span>
                        <span class="kj-value">
                            {{ $pasien->tempat_lahir ?? '-' }},
                            {{ $pasien->tgl_lahir
                                ? \Carbon\Carbon::parse($pasien->tgl_lahir)->format('d-m-Y')
                                : '-' }}
                        </span>
                    </div>

                    <div class="kj-field">
                        <span class="kj-label">Nama</span>
                        <span class="kj-value">{{ $pasien->nama_pasien ?? '-' }}</span>
                    </div>

                    <div class="kj-field">
                        <span class="kj-label">Umur</span>
                        <span class="kj-value">
                            {{ $pasien->tgl_lahir
                                ? \Carbon\Carbon::parse($pasien->tgl_lahir)->age . ' Tahun'
                                : '-' }}
                        </span>
                    </div>

                    <div class="kj-field">
                        <span class="kj-label">Jenis Kelamin</span>
                        <span class="kj-value">{{ $jenisKelamin ?? ($pasien->jenis_kelamin ?? '-') }}</span>
                    </div>

                    <div class="kj-field">
                        <span class="kj-label">No HP</span>
                        <span class="kj-value">{{ $pasien->no_hp ?? '-' }}</span>
                    </div>

                </div>
            @else
                <p class="kj-kosong">Data pasien tidak ditemukan.</p>
            @endif
        </div>

        {{-- RIWAYAT KUNJUNGAN --}}
        <div class="kj-riwayat-box">
            <div class="kj-riwayat-title">Riwayat Kunjungan</div>

            <table class="kj-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tgl. Kunjungan</th>
                        <th>Riwayat Kunjungan</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($riwayat as $i => $item)

                        @php
                            $tglItem = $item->tgl_registrasi ?? $item->tanggal ?? null;
                            $tglTampil = $tglItem ? \Carbon\Carbon::parse($tglItem)->format('d-m-Y') : '-';

                            $poliItem = $item->poli ?? null;
                            $namaPoli = is_object($poliItem)
                                ? ($poliItem->nama_poli ?? 'Poli tidak diketahui')
                                : ((string) $poliItem ?: 'Poli tidak diketahui');

                            // slug: dari data poli bila ada, kalau tidak dari nama poli
                            $slugPoli = is_object($poliItem) && !empty($poliItem->slug)
                                ? $poliItem->slug
                                : strtolower(trim(preg_replace('/^poli\s+/i', '', $namaPoli)));
                            if ($slugPoli === 'syaraf') $slugPoli = 'saraf';

                            $adalahRadiologi = str_contains(strtolower($slugPoli . ' ' . $namaPoli), 'radiologi');

                            $urlDetail = null;
                            if (!$adalahRadiologi) {
                                $namaRoute = $routeDetail[$slugPoli] ?? null;
                                $urlDetail = ($namaRoute && \Illuminate\Support\Facades\Route::has($namaRoute))
                                    ? route($namaRoute, [
                                        'no_rm' => $noRmAktif,
                                        'id_pendaftaran' => $item->id_pendaftaran ?? ($i + 1),
                                    ])
                                    : null;
                            } else {
                                // Radiologi: hasil dibuka lewat jendela di halaman ini (tidak pindah halaman)
                                $modalRadiologi[$i] = $ambilRadiologi($item) + ['tanggal' => $tglTampil];
                            }
                        @endphp

                        <tr>
                            <td>{{ $i + 1 }}</td>

                            <td>
                                @if ($adalahRadiologi)
                                    <a href="#" class="kj-link" data-rad="{{ $i }}">{{ $tglTampil }}</a>
                                @elseif ($urlDetail)
                                    <a href="{{ $urlDetail }}" class="kj-link">{{ $tglTampil }}</a>
                                @else
                                    {{ $tglTampil }}
                                @endif
                            </td>

                            <td>
                                @if ($adalahRadiologi)
                                    <a href="#" class="kj-link" data-rad="{{ $i }}">{{ $namaPoli }}</a>
                                @elseif ($urlDetail)
                                    <a href="{{ $urlDetail }}" class="kj-link">{{ $namaPoli }}</a>
                                @else
                                    {{ $namaPoli }}
                                @endif
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="3" class="kj-kosong">Belum ada riwayat kunjungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- JENDELA HASIL RADIOLOGI (hanya untuk dilihat) --}}
        @foreach ($modalRadiologi as $i => $m)
            @php
                $adaFile  = !empty($m['file']);
                $fileData = $adaFile && str_starts_with($m['file'], 'data:');
                $fileGbr  = $adaFile && preg_match('/^data:image\/|\.(jpe?g|png)$/i', $m['file']);
                $filePdf  = $adaFile && preg_match('/^data:application\/pdf|\.pdf$/i', $m['file']);
                $adaIsi   = !empty($m['pemeriksaan']) || $m['lainnya'] !== '' || $adaFile || trim($m['hasil']) !== '';
            @endphp

            <div class="kj-modal" id="radModal{{ $i }}" aria-hidden="true" data-id-radiologi="{{ $m['id_radiologi'] ?? '' }}">
                <div class="kj-modal-box" role="dialog" aria-modal="true" aria-label="Hasil Radiologi">
                    <div class="kj-modal-head">
                        <span>Hasil Radiologi &mdash; {{ $m['tanggal'] }}</span>
                        <button type="button" class="kj-modal-x" data-tutup aria-label="Tutup">&times;</button>
                    </div>

                    <div class="kj-modal-body">
                        @if (!empty($m['diubah']))
                            <div class="notif-rad-diubah" style="margin-bottom:12px;padding:10px 14px;border-radius:6px;background:#fff3cd;border:1px solid #f0c36d;color:#7a5200;font-size:13px">
                                Hasil radiologi ini diperbarui oleh Radiologi pada {{ $m['diubah'] }}.
                            </div>
                        @endif

                        @unless ($adaIsi)
                            <div class="kj-rd-kosong">Hasil radiologi belum tersedia.</div>
                        @endunless

                        <div class="kj-rd-sub">Pemeriksaan Radiologi</div>
                        <div class="kj-rd-grid">
                            @foreach ($opsiRadiologi as $opt)
                                <label class="kj-rd-item">
                                    <input type="checkbox" disabled {{ in_array($opt, $m['pemeriksaan']) ? 'checked' : '' }}> {{ $opt }}
                                </label>
                            @endforeach
                            <label class="kj-rd-item">
                                <input type="checkbox" disabled {{ $m['lainnya'] !== '' ? 'checked' : '' }}> Lainnya
                                <input type="text" value="{{ $m['lainnya'] }}" placeholder="-" readonly disabled>
                            </label>
                        </div>

                        <div class="kj-rd-sub">Scan Hasil</div>
                        <div class="kj-rd-upload">
                            @if ($adaFile)
                                @if ($fileGbr)
                                    <img src="{{ $m['file'] }}" alt="Scan hasil radiologi" class="kj-rd-img">
                                @elseif ($filePdf)
                                    <embed src="{{ $m['file'] }}" type="application/pdf" class="kj-rd-pdf">
                                @endif
                                <a href="{{ $m['file'] }}" class="kj-link"
                                   @if ($fileData) download="scan-radiologi-{{ $noRmAktif }}{{ $filePdf ? '.pdf' : '.png' }}" @else target="_blank" rel="noopener" @endif>
                                    {{ $fileData ? 'Unduh scan hasil' : 'Buka scan hasil' }}
                                </a>
                            @else
                                Belum ada scan hasil.
                            @endif
                        </div>

                        <div class="kj-rd-sub">Hasil Pemeriksaan Radiologi</div>
                        <textarea class="kj-rd-hasil" rows="5" readonly placeholder="Belum ada hasil pemeriksaan radiologi.">{{ $m['hasil'] }}</textarea>
                    </div>
                </div>
            </div>
        @endforeach

    </div>

    <script>
        (function () {
            function buka(id) {
                var m = document.getElementById('radModal' + id);
                if (!m) return;
                m.classList.add('tampil');
                m.setAttribute('aria-hidden', 'false');
                document.body.classList.add('kj-kunci');
            }
            function tutup() {
                document.querySelectorAll('.kj-modal.tampil').forEach(function (m) {
                    m.classList.remove('tampil');
                    m.setAttribute('aria-hidden', 'true');
                });
                document.body.classList.remove('kj-kunci');
            }

            document.querySelectorAll('[data-rad]').forEach(function (a) {
                a.addEventListener('click', function (e) { e.preventDefault(); buka(a.dataset.rad); });
            });
            document.querySelectorAll('[data-tutup]').forEach(function (b) {
                b.addEventListener('click', tutup);
            });
            document.querySelectorAll('.kj-modal').forEach(function (m) {
                m.addEventListener('mousedown', function (e) { if (e.target === m) tutup(); });
            });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
        })();
    </script>

    @include('poli.notif-radiologi')

@endsection