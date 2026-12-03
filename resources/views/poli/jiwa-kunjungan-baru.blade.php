@extends('layouts.app')

@section('title', 'Kunjungan Poli Jiwa - Klinik Utama Merah Putih')
@section('header-icon')
    <i class="fa-solid fa-brain"></i>
@endsection
@section('header-title', 'Poli Jiwa')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/jiwa-kunjungan-baru.css') }}?v={{ @filemtime(public_path('css/jiwa-kunjungan-baru.css')) }}">

    <style>
        /* ===== Kode ICD: pencarian dari database (sama seperti Poli Syaraf / Obgyn) ===== */
        .kb-search-box { position: relative; flex: 1; min-width: 0; }
        .kb-search-box .kb-icd-input { width: 100%; box-sizing: border-box; }
        .kb-centang { cursor: pointer; }

        .kb-dropdown {
            position: fixed; z-index: 5000; display: none; max-height: 260px; overflow-y: auto;
            background: #fff; border: 1px solid #d6d6d6; border-radius: 6px; box-shadow: 0 6px 18px rgba(0,0,0,.15);
        }
        .kb-dropdown-item { padding: 8px 12px; font-size: 12px; line-height: 1.4; cursor: pointer; border-bottom: 1px solid #f0f0f0; }
        .kb-dropdown-item:last-child { border-bottom: 0; }
        .kb-dropdown-item:hover { background: #fdf1f2; }
        .kb-dropdown-item.kb-dropdown-empty { color: #777; cursor: default; }
        .kb-dropdown-item.kb-dropdown-empty:hover { background: #fff; }

        .kb-diagnosa-list { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
        .kb-diagnosa-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 10px; border: 1px solid #e5e5e5; border-radius: 6px; background: #fff; font-size: 12px; }
        .kb-badge-utama { margin-left: 8px; padding: 2px 8px; border-radius: 10px; background: #fdf1f2; color: #c8102e; font-size: 10px; font-weight: 600; }
        .kb-aksi-hapus { border: 0; background: transparent; color: #c8102e; cursor: pointer; }
    </style>
@endsection

@section('content')

    @php
        // ===== DATA DUMMY =====
        // Dipakai bila controller belum mengirim $pasien.
        // Hapus blok ini bila data asli dari database sudah dikirim controller.
        if (!isset($pasien)) {
            $dummy = [
                'E000041' => ['Sri Wahyuni',    'Perempuan', '1985-03-18', '081345670001'],
                'E000042' => ['Agus Setiawan',  'Laki-laki', '1992-08-09', '081345670002'],
                'E000043' => ['Dewi Anggraini', 'Perempuan', '1998-01-27', '081345670003'],
                'E000044' => ['Rudi Hermawan',  'Laki-laki', '1979-10-30', '081345670004'],
                'E000045' => ['Nur Aini',       'Perempuan', '2001-05-14', '081345670005'],
                'E000046' => ['Fajar Nugroho',  'Laki-laki', '1988-12-02', '081345670006'],
            ];
            $d = $dummy[$no_rm] ?? $dummy['E' . $no_rm] ?? null;

            $pasien = (object) [
                'no_rm'         => $no_rm,
                'nama'          => $d[0] ?? '-',
                'jenis_kelamin' => $d[1] ?? '-',
                'tempat_lahir'  => 'Ngawi',
                'tgl_lahir'     => $d[2] ?? null,
                'no_hp'         => $d[3] ?? '-',
                'alamat'        => 'Jl. Contoh No. 1, Ngawi',
            ];
        }

        $id_pendaftaran = $id_pendaftaran ?? null;

        // ===== RESUME MEDIS SEMENTARA (disimpan di session, belum database) =====
        $poliKey    = 'jiwa';
        $kunciSesi  = $pasien->no_rm . '_' . ($id_pendaftaran ?? 'baru');
        $resumeSesi = session("resume_medis.$poliKey.$kunciSesi");
        $urlSimpanResume = route('poli.resume-sementara.store', $poliKey);

        $tglLahirTampil = !empty($pasien->tgl_lahir)
            ? \Carbon\Carbon::parse($pasien->tgl_lahir)->format('d-m-Y') : '-';
        $umurTampil = !empty($pasien->tgl_lahir)
            ? \Carbon\Carbon::parse($pasien->tgl_lahir)->age : '-';

        // ===== HAK AKSES (sesuaikan nama kolom role di tabel users) =====
        $role = strtolower(auth()->user()->role ?? 'admin');
        $bisaTtv = in_array($role, ['admin', 'perawat']);
        $bisaSO  = in_array($role, ['admin', 'dokter', 'perawat']);
        $bisaAP  = in_array($role, ['admin', 'dokter']);
        $bisaIcd = in_array($role, ['admin', 'pmik']);
        $bisaRujuk = in_array($role, ['admin', 'dokter']);

        // Resume Medis (sama seperti Poli Obgyn)
        $bolehResume       = in_array($role, ['admin', 'dokter']);          // edit resume
        $bolehSimpanResume = in_array($role, ['admin', 'dokter', 'pmik']);

        $ro = fn ($boleh) => $boleh ? '' : 'readonly';

        // ===== DAFTAR ISIAN SOAP =====
        $soap = [
            'S' => [
                's_keluhan_utama'       => 'Keluhan utama',
                's_riwayat_sekarang'    => 'Riwayat penyakit sekarang',
                's_riwayat_dahulu'      => 'Riwayat penyakit dahulu',
                's_riwayat_keluarga'    => 'Riwayat penyakit keluarga',
                's_riwayat_pengobatan'  => 'Riwayat pengobatan',
                's_riwayat_sosial'      => 'Riwayat sosial',
                's_riwayat_operasi'     => 'Riwayat operasi',
                's_riwayat_alergi'      => 'Riwayat alergi',
                's_riwayat_imunisasi'   => 'Riwayat imunisasi',
            ],
            'O' => [
                'o_tanda_vital'  => 'Pemeriksaan tanda vital',
                'o_fisik_lain'   => 'Pemeriksaan fisik lainnya',
            ],
            'A' => [
                'a_dx_utama'     => 'Dx utama',
                'a_dx_sekunder'  => 'Dx Sekunder',
            ],
        ];
        $boleh = ['S' => $bisaSO, 'O' => $bisaSO, 'A' => $bisaAP];

        // Isian P (urutan sama dengan Poli Syaraf; Resep Obat ditaruh paling bawah)
        $nonFarmakologis = [
            'p_tindakan_medis'    => 'Tindakan Medis',
            'p_konseling_edukasi' => 'Konseling Edukasi',
            'p_rencana_lanjut'    => 'Rencana Tindak Lanjut',
            'p_diet'              => 'Diet',
        ];
    @endphp

    <div class="kb-wrap">

        @if (session('sukses'))
            <div class="kb-alert">{{ session('sukses') }}</div>
        @endif

        {{-- ===== DATA PASIEN (tetap di atas, tidak ikut scroll) ===== --}}
        <div class="kb-card">
            <div class="kb-card-title">
                <span>Data Pasien</span>
                <a href="{{ route('poli.jiwa.riwayat', $pasien->no_rm) }}" class="kb-kembali">&larr; Riwayat Kunjungan</a>
            </div>

            <div class="kb-pasien-grid">
                <div>
                    <div class="kb-field"><label>No RM</label><input type="text" value="{{ $pasien->no_rm }}" readonly></div>
                    <div class="kb-field" style="margin-top:6px"><label>Nama</label><input type="text" value="{{ $pasien->nama }}" readonly></div>
                    <div class="kb-field" style="margin-top:6px"><label>Jenis Kelamin</label><input type="text" value="{{ $pasien->jenis_kelamin }}" readonly></div>
                </div>
                <div>
                    <div class="kb-field"><label>Tempat, Tgl Lahir</label><input type="text" value="{{ ($pasien->tempat_lahir ?? '-') . '/' . $tglLahirTampil }}" readonly></div>
                    <div class="kb-field" style="margin-top:6px"><label>Umur</label><input type="text" value="{{ $umurTampil }}" readonly></div>
                    <div class="kb-field" style="margin-top:6px"><label>No Hp</label><input type="text" value="{{ $pasien->no_hp }}" readonly></div>
                </div>
            </div>
        </div>

        {{-- ===== TAB ===== --}}
        <div class="kb-tabs" role="tablist">
            <button type="button" class="kb-tab aktif" data-tab="assesmen" role="tab"><i class="fa-solid fa-file-pen"></i> Assesment</button>
            <button type="button" class="kb-tab" data-tab="radiologi" role="tab"><i class="fa-solid fa-x-ray"></i> Radiologi</button>
            <button type="button" class="kb-tab" data-tab="resume" role="tab"><i class="fa-solid fa-file-lines"></i> Resume Medis</button>
        </div>

        <form method="POST" action="{{ route('poli.jiwa.assesmen.store') }}" class="kb-form" id="formAssesmen">
            @csrf
            <input type="hidden" name="no_rm" value="{{ $pasien->no_rm }}">
            <input type="hidden" name="id_pendaftaran" value="{{ $id_pendaftaran }}">

            {{-- ===== TAB ASSESMEN (area scroll) ===== --}}
            <div class="kb-pane aktif" id="tab-assesmen">

                {{-- TTV --}}
                <div class="kb-ttv">
                    <div class="kb-ttv-item"><label for="ttv_td">TD</label><input type="text" id="ttv_td" name="ttv_td" {{ $ro($bisaTtv) }} value="{{ old('ttv_td') }}"><small>mmHg</small></div>
                    <div class="kb-ttv-item"><label for="ttv_hr">HR</label><input type="text" id="ttv_hr" name="ttv_hr" {{ $ro($bisaTtv) }} value="{{ old('ttv_hr') }}"><small>x/menit</small></div>
                    <div class="kb-ttv-item"><label for="ttv_spo2">SpO2</label><input type="text" id="ttv_spo2" name="ttv_spo2" {{ $ro($bisaTtv) }} value="{{ old('ttv_spo2') }}"><small>%</small></div>

                    <div class="kb-ttv-item"><label for="ttv_suhu">Suhu</label><input type="text" id="ttv_suhu" name="ttv_suhu" {{ $ro($bisaTtv) }} value="{{ old('ttv_suhu') }}"><small>C</small></div>
                    <div class="kb-ttv-item"><label for="ttv_rr">RR</label><input type="text" id="ttv_rr" name="ttv_rr" {{ $ro($bisaTtv) }} value="{{ old('ttv_rr') }}"><small>x/menit</small></div>
                    <div class="kb-ttv-item"><label for="ttv_lainnya">Lainnya</label><input type="text" id="ttv_lainnya" name="ttv_lainnya" {{ $ro($bisaTtv) }} value="{{ old('ttv_lainnya') }}"></div>

                    <div class="kb-ttv-cek"><input type="checkbox" name="ttv_selesai" value="1" title="Centang bila TTV selesai" {{ $bisaTtv ? '' : 'disabled' }}></div>
                </div>

                <h3 class="kb-judul-soap">SOAP</h3>

                {{-- S, O, A --}}
                @foreach ($soap as $huruf => $items)
                    <div class="kb-soap" data-soap="{{ $huruf }}">
                        <div class="kb-badge">{{ $huruf }}</div>
                        <div class="kb-soap-card">
                            @foreach ($items as $nama => $label)
                                <div class="kb-row">
                                    <label for="{{ $nama }}">{{ $loop->iteration }}. {{ $label }}</label>
                                    <textarea class="kb-input" rows="1" id="{{ $nama }}" name="{{ $nama }}" {{ $ro($boleh[$huruf]) }}>{{ old($nama) }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                {{-- P (urutan & label disamakan dengan Poli Syaraf) --}}
                <div class="kb-soap" data-soap="P">
                    <div class="kb-badge">P</div>
                    <div class="kb-soap-card">
                        @foreach ($nonFarmakologis as $nama => $label)
                            <div class="kb-row">
                                <label for="{{ $nama }}">{{ $label }}</label>
                                <textarea class="kb-input" rows="2" id="{{ $nama }}" name="{{ $nama }}" placeholder="{{ ucfirst(strtolower($label)) }}..." {{ $ro($bisaAP) }}>{{ old($nama) }}</textarea>
                            </div>
                        @endforeach

                        <div class="kb-row">
                            <label for="p_resep_obat">Resep Obat</label>
                            <div>
                                <textarea class="kb-input" rows="3" id="p_resep_obat" name="p_resep_obat" placeholder="Resep obat..." {{ $ro($bisaAP) }}>{{ old('p_resep_obat') }}</textarea>
                                <button type="button" onclick="cetakResep()"
                                        style="margin-top:10px;display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border:1px solid #ccc;border-radius:6px;background:#f2f2f2;color:#222;font:inherit;font-size:14px;cursor:pointer">
                                    <i class="fa-solid fa-print"></i> Cetak
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kode ICD (pencarian dari database kode_diagnosis & kode_tindakan) --}}
                <div class="kb-icd">
                    <h3 class="kb-judul-soap" style="margin-top:4px">Kode ICD</h3>
                    <div class="kb-icd-grid">
                        <div>
                            <div class="kb-icd-label">Penyakit</div>
                            <div class="kb-icd-baris" {!! $bisaIcd ? '' : 'style="display:none"' !!}>
                                <div class="kb-search-box">
                                    <input type="text" class="kb-icd-input" id="cariPenyakit" placeholder="Cari kode / nama penyakit ..." autocomplete="off"
                                           oninput="cariItem('penyakit')" onfocus="cariItem('penyakit')"
                                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); tambahDiagnosa('penyakit'); }">
                                    <div class="kb-dropdown" id="dropdownPenyakit"></div>
                                </div>
                                <div class="kb-simbol">
                                    <button type="button" data-simbol="†" title="Dagger" onclick="ubahSimbol(this)">&dagger;</button>
                                    <button type="button" data-simbol="*" title="Asterisk" onclick="ubahSimbol(this)">&lowast;</button>
                                </div>
                                <i class="fa-solid fa-check kb-centang" id="checkPenyakit" title="Tambahkan penyakit ke daftar" onclick="tambahDiagnosa('penyakit')"></i>
                            </div>
                            <div class="kb-diagnosa-list" id="listPenyakit"></div>
                        </div>

                        <div>
                            <div class="kb-icd-label">Tindakan</div>
                            <div class="kb-icd-baris" {!! $bisaIcd ? '' : 'style="display:none"' !!}>
                                <div class="kb-search-box">
                                    <input type="text" class="kb-icd-input" id="cariTindakan" placeholder="Cari kode / nama tindakan ..." autocomplete="off"
                                           oninput="cariItem('tindakan')" onfocus="cariItem('tindakan')"
                                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); tambahDiagnosa('tindakan'); }">
                                    <div class="kb-dropdown" id="dropdownTindakan"></div>
                                </div>
                                <i class="fa-solid fa-check kb-centang" id="checkTindakan" title="Tambahkan tindakan ke daftar" onclick="tambahDiagnosa('tindakan')"></i>
                            </div>
                            <div class="kb-diagnosa-list" id="listTindakan"></div>
                        </div>
                    </div>
                </div>

                <div class="kb-aksi">
                    <button type="submit" class="kb-btn simpan"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                    @if ($bisaRujuk)
                        <button type="submit" class="kb-btn" formaction="{{ route('poli.jiwa.rujukan') }}"
                                onclick="return confirm('Kirim rujukan untuk pasien ini?')">Rujuk</button>
                    @endif
                </div>
            </div>

            {{-- ===== TAB RADIOLOGI ===== --}}
            <div class="kb-pane" id="tab-radiologi">
                <div class="kb-kosong">Belum ada hasil radiologi untuk kunjungan ini.</div>
            </div>
        </form>

        {{-- ===== TAB RESUME MEDIS (satu file untuk semua poli) ===== --}}
        @include('partials.resume-medis', [
            'urlSimpanResume'   => $urlSimpanResume,
            'resumeTersimpan'   => $resumeSesi,
            'bolehResume'       => $bolehResume,
            'bolehSimpanResume' => $bolehSimpanResume,
        ])
    </div>

    <script>
        // ----- Pindah tab -----
        document.querySelectorAll('.kb-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('.kb-tab').forEach(function (t) { t.classList.remove('aktif'); });
                document.querySelectorAll('.kb-pane').forEach(function (p) { p.classList.remove('aktif'); });
                tab.classList.add('aktif');
                document.getElementById('tab-' + tab.dataset.tab).classList.add('aktif');

                // Segarkan isi resume dari SOAP / kode ICD setiap kali tabnya dibuka
                if (tab.dataset.tab === 'resume' && window.RM) RM.isiOtomatis();
            });
        });

        // ----- Textarea otomatis membesar -----
        function sesuaikanTinggi(el) {
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight + 2, 200) + 'px';
            el.style.overflowY = el.scrollHeight > 200 ? 'auto' : 'hidden';
        }
        document.querySelectorAll('textarea.kb-input').forEach(function (el) {
            sesuaikanTinggi(el);
            el.addEventListener('input', function () { sesuaikanTinggi(el); });
        });

        // ===== Kode ICD dari database (sama seperti Poli Syaraf / Obgyn) =====
        const BOLEH_ICD = @json($bisaIcd);
        const URL_CARI  = "{{ url('/cari-kode') }}";

        const konfig = {
            penyakit: { input: 'cariPenyakit', dropdown: 'dropdownPenyakit', icon: 'checkPenyakit', list: 'listPenyakit', name: 'penyakit_id[]' },
            tindakan: { input: 'cariTindakan', dropdown: 'dropdownTindakan', icon: 'checkTindakan', list: 'listTindakan', name: 'tindakan_id[]' },
        };
        const pilihan = { penyakit: null, tindakan: null };
        const diagnosaTerpilih = {
            penyakit: @json($diagnosisTersimpan ?? []),   // [{id, kode, nama, simbol}]
            tindakan: @json($tindakanTersimpan ?? [])     // [{id, kode, nama}]
        };
        const timerCari = {}, urutanCari = { penyakit: 0, tindakan: 0 };

        if (!BOLEH_ICD) {
            const css = document.createElement('style');
            css.textContent = '.kb-aksi-hapus{display:none !important;}';
            document.head.appendChild(css);
        }

        function sembunyiDropdown() {
            ['dropdownPenyakit', 'dropdownTindakan'].forEach(function (id) {
                const el = document.getElementById(id);
                if (el) el.style.display = 'none';
            });
        }
        function posisiDropdown(dd) {
            const input = dd.closest('.kb-search-box')?.querySelector('input');
            if (!input) return;
            const r = input.getBoundingClientRect();
            dd.style.left = r.left + 'px';
            dd.style.top = (r.bottom + 2) + 'px';
            dd.style.width = r.width + 'px';
        }
        window.addEventListener('scroll', function (e) {
            if (e.target.closest && e.target.closest('.kb-dropdown')) return;
            sembunyiDropdown();
        }, true);
        window.addEventListener('resize', sembunyiDropdown);
        document.addEventListener('click', function (e) {
            if (!e.target.closest('.kb-search-box')) sembunyiDropdown();
        });

        // Simbol dagger / asterisk (hanya satu yang aktif)
        function simbolTerpilih() {
            return document.querySelector('.kb-simbol button.aktif')?.dataset.simbol || '';
        }
        function resetSimbol() {
            document.querySelectorAll('.kb-simbol button').forEach(b => b.classList.remove('aktif'));
        }
        function teksInputPenyakit(item) { return item.kode + simbolTerpilih() + ' — ' + item.nama; }
        function ubahSimbol(btn) {
            const aktifkan = !btn.classList.contains('aktif');
            resetSimbol();
            if (aktifkan) btn.classList.add('aktif');
            if (pilihan.penyakit) document.getElementById('cariPenyakit').value = teksInputPenyakit(pilihan.penyakit);
            document.getElementById('cariPenyakit')?.focus();
        }

        function updateCentang(jenis) {
            document.getElementById(konfig[jenis].icon)?.classList.toggle('tampil', pilihan[jenis] !== null);
        }
        function teksTerpilih(jenis) {
            const item = pilihan[jenis];
            if (!item) return null;
            return jenis === 'penyakit' ? teksInputPenyakit(item) : item.kode + ' — ' + item.nama;
        }

        function cariItem(jenis) {
            const k = konfig[jenis];
            const input = document.getElementById(k.input);
            const dropdown = document.getElementById(k.dropdown);
            if (!input || !dropdown) return;

            const keyword = input.value.trim();
            if (pilihan[jenis] && input.value === teksTerpilih(jenis)) return;

            pilihan[jenis] = null;
            updateCentang(jenis);
            clearTimeout(timerCari[jenis]);

            if (keyword.length < 2) {
                tampilPesan(dropdown, keyword === '' ? null : 'Ketik minimal 2 karakter');
                return;
            }

            timerCari[jenis] = setTimeout(async function () {
                const nomor = ++urutanCari[jenis];
                try {
                    const res = await fetch(URL_CARI + '/' + jenis + '?q=' + encodeURIComponent(keyword), {
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    const data = await res.json();
                    if (nomor !== urutanCari[jenis]) return;
                    renderDropdown(jenis, data);
                } catch (e) {
                    console.error('Pencarian kode ICD gagal:', e);
                    if (nomor !== urutanCari[jenis]) return;
                    tampilPesan(dropdown, 'Gagal memuat data (' + (e.message || 'error') + ')');
                }
            }, 250);
        }

        function tampilPesan(dropdown, teks) {
            dropdown.innerHTML = '';
            if (teks === null) { dropdown.style.display = 'none'; return; }
            const div = document.createElement('div');
            div.className = 'kb-dropdown-item kb-dropdown-empty';
            div.textContent = teks;
            dropdown.appendChild(div);
            dropdown.style.display = 'block';
            posisiDropdown(dropdown);
        }

        function renderDropdown(jenis, data) {
            const dropdown = document.getElementById(konfig[jenis].dropdown);
            if (!Array.isArray(data) || !data.length) { tampilPesan(dropdown, 'Tidak ditemukan'); return; }

            dropdown.innerHTML = '';
            data.forEach(function (item) {
                const div = document.createElement('div');
                div.className = 'kb-dropdown-item';
                const kode = document.createElement('b');
                kode.textContent = item.kode ?? '';
                div.appendChild(kode);
                div.appendChild(document.createTextNode(' — ' + (item.nama ?? '')));
                div.addEventListener('mousedown', function (e) { e.preventDefault(); pilihItem(jenis, item); });
                dropdown.appendChild(div);
            });
            dropdown.style.display = 'block';
            posisiDropdown(dropdown);
        }

        function pilihItem(jenis, item) {
            const k = konfig[jenis];
            pilihan[jenis] = item;
            document.getElementById(k.input).value = jenis === 'penyakit'
                ? teksInputPenyakit(item) : item.kode + ' — ' + item.nama;
            document.getElementById(k.dropdown).style.display = 'none';
            updateCentang(jenis);
        }

        function tambahDiagnosa(jenis) {
            const k = konfig[jenis];
            const item = pilihan[jenis];

            if (!item) { alert('Pilih ' + jenis + ' dari daftar yang muncul terlebih dahulu.'); return; }

            if (diagnosaTerpilih[jenis].some(d => String(d.id) === String(item.id))) {
                alert('Item ini sudah ada di daftar.');
            } else {
                diagnosaTerpilih[jenis].push(jenis === 'penyakit'
                    ? Object.assign({}, item, { simbol: simbolTerpilih() }) : item);
            }

            pilihan[jenis] = null;
            document.getElementById(k.input).value = '';
            document.getElementById(k.dropdown).style.display = 'none';
            if (jenis === 'penyakit') resetSimbol();
            updateCentang(jenis);
            renderDiagnosa(jenis);
        }

        function hapusDiagnosa(jenis, id) {
            diagnosaTerpilih[jenis] = diagnosaTerpilih[jenis].filter(d => String(d.id) !== String(id));
            renderDiagnosa(jenis);
        }

        // Hidden input ikut terkirim saat form Simpan di-submit
        function renderDiagnosa(jenis) {
            const k = konfig[jenis];
            const list = document.getElementById(k.list);
            if (!list) return;
            list.innerHTML = '';

            diagnosaTerpilih[jenis].forEach(function (item, index) {
                const baris = document.createElement('div');
                baris.className = 'kb-diagnosa-item';

                const teks = document.createElement('span');
                const kode = document.createElement('b');
                kode.textContent = item.kode + (item.simbol || '');
                teks.appendChild(kode);
                teks.appendChild(document.createTextNode(' — ' + item.nama));

                if (jenis === 'penyakit') {
                    const badge = document.createElement('span');
                    badge.className = 'kb-badge-utama';
                    badge.textContent = index === 0 ? 'Diagnosa Utama' : 'Diagnosa Sekunder';
                    teks.appendChild(badge);
                }

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = k.name;
                hidden.value = item.id;
                baris.appendChild(hidden);

                if (jenis === 'penyakit') {
                    const hs = document.createElement('input');
                    hs.type = 'hidden';
                    hs.name = 'penyakit_simbol[' + item.id + ']';
                    hs.value = item.simbol || '';
                    baris.appendChild(hs);
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kb-aksi-hapus';
                btn.title = 'Hapus';
                btn.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
                btn.onclick = function () { hapusDiagnosa(jenis, item.id); };

                baris.insertBefore(teks, baris.firstChild);
                baris.appendChild(btn);
                list.appendChild(baris);
            });
        }

        renderDiagnosa('penyakit');
        renderDiagnosa('tindakan');

        // ----- Cetak resep obat -----
        function cetakResep() {
            var isi = document.getElementById('p_resep_obat').value || '-';
            var w = window.open('', '_blank', 'width=600,height=700');
            w.document.write('<html><head><title>Resep Obat</title></head><body style="font-family:sans-serif">'
                + '<h3>Resep Obat</h3><p><b>No. RM:</b> {{ $pasien->no_rm }}<br><b>Nama:</b> {{ $pasien->nama }}</p>'
                + '<pre style="white-space:pre-wrap;font-family:inherit"></pre></body></html>');
            w.document.querySelector('pre').textContent = isi;
            w.document.close();
            w.focus();
            w.print();
        }
    </script>

@endsection