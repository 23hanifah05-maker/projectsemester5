@extends('layouts.app')

@section('title', 'Kunjungan Poli Jantung - Klinik Utama Merah Putih')
@section('header-title', 'Poli Jantung')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/jantung-riwayat.css') }}?v={{ @filemtime(public_path('css/jantung-riwayat.css')) }}">
@endsection

@section('content')

    @php
        // Data dari controller: $pasien dan $riwayat (data dummy sudah dihapus)
        $riwayat    = $riwayat ?? collect();
        $noRmAktif  = data_get($pasien, 'no_rm', $no_rm ?? null);
        $tglLahirPs = data_get($pasien, 'tgl_lahir');

        $umurPasien = $umur ?? ($tglLahirPs ? \Carbon\Carbon::parse($tglLahirPs)->age . ' tahun' : '-');

        $jkMentah = data_get($pasien, 'jenis_kelamin');
        $jenisKelaminPasien = $jenisKelamin
            ?? (is_numeric($jkMentah)
                ? match ((string) $jkMentah) {
                    '1' => 'Laki-laki',
                    '2' => 'Perempuan',
                    default => '-',
                }
                : ($jkMentah ?: '-'));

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

        $opsiRadiologi = ['Foto Thoraks', 'MRI', 'USG Abdomen', 'Rontgen', 'CT Scan'];
        $modalRadiologi = [];   // data modal hasil radiologi per baris
    @endphp

    <div class="obr-card">

        {{-- DATA PASIEN --}}
        <div class="obr-datapasien-box">
            <div class="obr-section-title">Data Pasien</div>

            <div class="obr-fields">

                <div class="obr-field">
                    <span class="obr-label">No RM</span>
                    <span class="obr-value">{{ $noRmAktif }}</span>
                </div>

                <div class="obr-field">
                    <span class="obr-label">Tempat, Tgl Lahir</span>
                    <span class="obr-value">
                        {{ data_get($pasien, 'tempat_lahir') ?? '-' }},
                        {{ $tglLahirPs ? \Carbon\Carbon::parse($tglLahirPs)->format('d-m-Y') : '-' }}
                    </span>
                </div>

                <div class="obr-field">
                    <span class="obr-label">Nama</span>
                    <span class="obr-value">{{ data_get($pasien, 'nama_pasien') ?? data_get($pasien, 'nama') ?? '-' }}</span>
                </div>

                <div class="obr-field">
                    <span class="obr-label">Umur</span>
                    <span class="obr-value">{{ $umurPasien }}</span>
                </div>

                <div class="obr-field">
                    <span class="obr-label">Jenis Kelamin</span>
                    <span class="obr-value">{{ $jenisKelaminPasien }}</span>
                </div>

                <div class="obr-field">
                    <span class="obr-label">No Hp</span>
                    <span class="obr-value">{{ data_get($pasien, 'no_hp') ?? '-' }}</span>
                </div>

            </div>
        </div>

        {{-- RIWAYAT KUNJUNGAN --}}
        <div class="obr-riwayat-box">
            <div class="obr-riwayat-title">Riwayat Kunjungan</div>

            <table class="obr-table">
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
                            $tanggalKunjungan = $tglItem ? \Carbon\Carbon::parse($tglItem) : null;
                            $tglTampil = $tanggalKunjungan ? $tanggalKunjungan->format('d-m-Y') : '-';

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
                                    <a href="#" class="obr-link" data-rad="{{ $i }}">{{ $tglTampil }}</a>
                                @elseif ($urlDetail)
                                    <a href="{{ $urlDetail }}" class="obr-link">{{ $tglTampil }}</a>
                                @else
                                    {{ $tglTampil }}
                                @endif
                            </td>

                            <td>
                                @if ($adalahRadiologi)
                                    <a href="#" class="obr-link" data-rad="{{ $i }}">{{ $namaPoli }}</a>
                                @elseif ($urlDetail)
                                    <a href="{{ $urlDetail }}" class="obr-link">{{ $namaPoli }}</a>
                                @else
                                    {{ $namaPoli }}
                                @endif
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="3" class="obr-kosong">Belum ada riwayat kunjungan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- JENDELA HASIL RADIOLOGI (hanya untuk dilihat) --}}
        @foreach ($modalRadiologi as $i => $m)
            @php
                $adaFile   = !empty($m['file']);
                $fileData  = $adaFile && str_starts_with($m['file'], 'data:');
                $fileGbr   = $adaFile && preg_match('/^data:image\/|\.(jpe?g|png)$/i', $m['file']);
                $filePdf   = $adaFile && preg_match('/^data:application\/pdf|\.pdf$/i', $m['file']);
                $adaIsi    = !empty($m['pemeriksaan']) || $m['lainnya'] !== '' || $adaFile || trim($m['hasil']) !== '';
            @endphp

            <div class="obr-modal" id="radModal{{ $i }}" aria-hidden="true" data-id-radiologi="{{ $m['id_radiologi'] ?? '' }}">
                <div class="obr-modal-box" role="dialog" aria-modal="true" aria-label="Hasil Radiologi">
                    <div class="obr-modal-head">
                        <span>Hasil Radiologi &mdash; {{ $m['tanggal'] }}</span>
                        <button type="button" class="obr-modal-x" data-tutup aria-label="Tutup">&times;</button>
                    </div>

                    <div class="obr-modal-body">
                        @if (!empty($m['diubah']))
                            <div class="notif-rad-diubah" style="margin-bottom:12px;padding:10px 14px;border-radius:6px;background:#fff3cd;border:1px solid #f0c36d;color:#7a5200;font-size:13px">
                                Hasil radiologi ini diperbarui oleh Radiologi pada {{ $m['diubah'] }}.
                            </div>
                        @endif

                        @unless ($adaIsi)
                            <div class="obr-rd-kosong">Hasil radiologi belum tersedia.</div>
                        @endunless

                        <div class="obr-rd-sub">Pemeriksaan Radiologi</div>
                        <div class="obr-rd-grid">
                            @foreach ($opsiRadiologi as $opt)
                                <label class="obr-rd-item">
                                    <input type="checkbox" disabled {{ in_array($opt, $m['pemeriksaan']) ? 'checked' : '' }}> {{ $opt }}
                                </label>
                            @endforeach
                            <label class="obr-rd-item">
                                <input type="checkbox" disabled {{ $m['lainnya'] !== '' ? 'checked' : '' }}> Lainnya
                                <input type="text" value="{{ $m['lainnya'] }}" placeholder="-" readonly disabled>
                            </label>
                        </div>

                        <div class="obr-rd-sub">Scan Hasil</div>
                        <div class="obr-rd-upload">
                            @if ($adaFile)
                                @if ($fileGbr)
                                    <img src="{{ $m['file'] }}" alt="Scan hasil radiologi" class="obr-rd-img">
                                @elseif ($filePdf)
                                    <embed src="{{ $m['file'] }}" type="application/pdf" class="obr-rd-pdf">
                                @endif
                                <a href="{{ $m['file'] }}" class="obr-link"
                                   @if ($fileData) download="scan-radiologi-{{ $noRmAktif }}{{ $filePdf ? '.pdf' : '.png' }}" @else target="_blank" rel="noopener" @endif>
                                    {{ $fileData ? 'Unduh scan hasil' : 'Buka scan hasil' }}
                                </a>
                            @else
                                Belum ada scan hasil.
                            @endif
                        </div>

                        <div class="obr-rd-sub">Hasil Pemeriksaan Radiologi</div>
                        <textarea class="obr-rd-hasil" rows="5" readonly placeholder="Belum ada hasil pemeriksaan radiologi.">{{ $m['hasil'] }}</textarea>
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
                document.body.classList.add('obr-kunci');
            }
            function tutup() {
                document.querySelectorAll('.obr-modal.tampil').forEach(function (m) {
                    m.classList.remove('tampil');
                    m.setAttribute('aria-hidden', 'true');
                });
                document.body.classList.remove('obr-kunci');
            }

            document.querySelectorAll('[data-rad]').forEach(function (a) {
                a.addEventListener('click', function (e) { e.preventDefault(); buka(a.dataset.rad); });
            });
            document.querySelectorAll('[data-tutup]').forEach(function (b) {
                b.addEventListener('click', tutup);
            });
            document.querySelectorAll('.obr-modal').forEach(function (m) {
                m.addEventListener('mousedown', function (e) { if (e.target === m) tutup(); });
            });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });
        })();
    </script>

    @include('poli.notif-radiologi')

@endsection