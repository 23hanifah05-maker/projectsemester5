{{--
    =====================================================================
    RESUME MEDIS - SATU FILE UNTUK SEMUA POLI (Obgyn, Syaraf, Jantung, Jiwa)
    Lokasi: resources/views/partials/resume-medis.blade.php
    CSS   : ditanam langsung di file ini (blok <style> di bawah), tidak perlu file CSS terpisah

    Cara pakai di view poli (di dalam .kb-wrap, sesudah </form> asesmen):

        @include('partials.resume-medis', [
            'urlSimpanResume'   => route('poli.resume.store', 'jantung'),
            'resumeTersimpan'   => \App\Http\Controllers\ResumeMedisController::ambil($id_pendaftaran),
            'bolehResume'       => $bolehResume,
            'bolehSimpanResume' => $bolehSimpanResume,
            // OPSIONAL: timpa identitas otomatis (alamat, kota, pj_nama, dst)
            // 'identitasResume' => ['pembayaran' => $pendaftaran->jenis_bayar],
            // OPSIONAL: kalau id/selector form di poli berbeda, timpa di sini
            // 'sumberResume'   => ['kesadaran' => ['#kajian_kesadaran']],
        ])

    Butuh juga: $pasien (no_rm, alamat) dan $id_pendaftaran dari view induk.

    SUMBER ISIAN OTOMATIS
      - Asesmen          : SOAP bagian "A"  ([data-soap="A"])
      - Tingkat kesadaran: form Kajian Awal (kolom tingkat kesadaran)
      - Dx utama/sekunder: form Asesmen
      - Tindakan         : form Asesmen (ICD-9-CM)
      - Terapi           : HANYA resep obat (tindakan tidak ikut)
                           'terapi' => [selector]  : isi diambil apa adanya
                           'resep'  => [baris...]  : dibaca per baris obat (tabel)
    Semua selector ada di $sumberDefault di bawah, tinggal sesuaikan dengan
    id/name field asli di form kamu.

    HOOK untuk halaman poli (opsional):
        RM.sebelumIsi = function () {...};   // dipanggil sebelum isian otomatis
        RM.sesudahIsi = function () {...};   // dipanggil sesudahnya
    Dipanggil setiap RM.isiOtomatis() jalan: buka tab, Simpan, dan Cetak.
    =====================================================================
--}}
@php
    $bolehResume       = $bolehResume ?? true;
    $bolehSimpanResume = $bolehSimpanResume ?? true;
    $resumeTersimpan   = $resumeTersimpan ?? null;

    // Nama terang DPJP = user yang sedang login
    $userLogin = auth()->user();
    $namaDpjp  = $userLogin->nama ?? $userLogin->name ?? '';

    // ---------- Identitas otomatis dari data pasien & pendaftaran ----------
    // Sumber: $pasien dan $pendaftaran (atau $kunjungan / $dataKunjungan) dari view induk.
    // Tiap isian mencoba beberapa kemungkinan nama kolom; yang pertama terisi dipakai.
    // Kalau nama kolom di databasemu beda, tambah di daftar KOLOM_IDENTITAS di bawah,
    // atau timpa langsung lewat parameter 'identitasResume' => ['kota' => '...'].
    // Data PENDAFTARAN diambil langsung dari database lewat $id_pendaftaran,
    // jadi tidak tergantung variabel yang dikirim PoliController.
    $rowPendaftaran = $pendaftaran ?? $kunjungan ?? $dataKunjungan ?? null;

    if (!$rowPendaftaran && !empty($id_pendaftaran)) {
        $tabelDaftar = 'pendaftaran'; // ubah kalau nama tabel pendaftaranmu berbeda
        if (\Illuminate\Support\Facades\Schema::hasTable($tabelDaftar)) {
            $kolomKunci = \Illuminate\Support\Facades\Schema::hasColumn($tabelDaftar, 'id_pendaftaran') ? 'id_pendaftaran' : 'id';
            $rowPendaftaran = \Illuminate\Support\Facades\DB::table($tabelDaftar)->where($kolomKunci, $id_pendaftaran)->first();
        }
    }

    // Urutan: pendaftaran dulu, baru pasien (kalau kolom sama ada di keduanya)
    $sumberIdentitas = array_filter([
        $rowPendaftaran,
        $pasien ?? null,
    ]);
    $sumberIdentitas = array_map(function ($o) {
        return is_array($o) ? $o : (method_exists($o, 'toArray') ? $o->toArray() : (array) $o);
    }, $sumberIdentitas);

    $ambilIdentitas = function (array $kolom) use ($sumberIdentitas) {
        foreach ($sumberIdentitas as $row) {
            foreach ($kolom as $k) {
                $v = $row[$k] ?? null;
                if (is_scalar($v) && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }
        }
        return '';
    };

    $KOLOM_IDENTITAS = [
        'alamat'        => ['alamat', 'alamat_lengkap', 'alamat_pasien'],
        'kelurahan'     => ['kelurahan', 'desa', 'kel', 'kelurahan_desa'],
        'kecamatan'     => ['kecamatan', 'kec'],
        'kota'          => ['kota', 'kabupaten', 'kota_kabupaten', 'kab_kota', 'kabupaten_kota'],
        'provinsi'      => ['provinsi', 'prov'],
        'kode_pos'      => ['kode_pos', 'kodepos', 'kd_pos'],
        'pembayaran'    => ['pembayaran', 'jenis_pembayaran', 'cara_bayar', 'jenis_bayar', 'penjamin', 'jaminan', 'jenis_pasien', 'tipe_pasien', 'cara_pembayaran', 'metode_pembayaran'],
        'tgl_kunjungan' => ['tgl_kunjungan', 'tanggal_kunjungan', 'tgl_daftar', 'tanggal_daftar', 'tgl_pendaftaran', 'tanggal_pendaftaran', 'tgl_periksa', 'tanggal', 'created_at'],
        'pj_nama'       => ['pj_nama', 'nama_pj', 'penanggung_jawab', 'nama_penanggung_jawab', 'penanggungjawab', 'nama_penanggungjawab', 'pj', 'nama_wali', 'nama_keluarga'],
        'pj_hubungan'   => ['pj_hubungan', 'hubungan_pj', 'hub_pj', 'hubungan_penanggung_jawab', 'hubungan_penanggungjawab', 'hubungan_keluarga', 'hubungan'],
        'pj_jk'         => ['pj_jk', 'jk_pj', 'pj_jenis_kelamin', 'jenis_kelamin_pj'],
        'pj_hp'         => ['pj_hp', 'hp_pj', 'no_hp_pj', 'pj_no_hp', 'no_hp_penanggung_jawab', 'hp_penanggung_jawab', 'telp_pj', 'no_telp_pj', 'telp_penanggung_jawab', 'no_telp_penanggung_jawab'],
    ];

    $identitas = [];
    foreach ($KOLOM_IDENTITAS as $kunci => $kolom) {
        $identitas[$kunci] = $ambilIdentitas($kolom);
    }

    // Rapikan format
    $identitas['kode_pos'] = substr(preg_replace('/\D/', '', $identitas['kode_pos']), 0, 5);

    $jk = strtolower($identitas['pj_jk']);
    $identitas['pj_jk'] = in_array($jk, ['l', 'laki-laki', 'laki laki', 'laki', 'pria', 'male', 'm'], true) ? 'Laki-laki'
        : (in_array($jk, ['p', 'perempuan', 'wanita', 'female', 'f'], true) ? 'Perempuan' : '');

    try {
        $identitas['tgl_kunjungan'] = $identitas['tgl_kunjungan'] !== ''
            ? \Carbon\Carbon::parse($identitas['tgl_kunjungan'])->format('Y-m-d') : '';
    } catch (\Throwable $e) {
        $identitas['tgl_kunjungan'] = '';
    }

    // Timpa manual dari view poli (opsional)
    foreach (($identitasResume ?? []) as $k => $v) {
        if (array_key_exists($k, $identitas) && $v !== null && $v !== '') {
            $identitas[$k] = $v;
        }
    }

    // Selector sumber data dari form lain di halaman poli.
    // Pakai CSS selector; kalau ada beberapa kemungkinan, urutannya = prioritas.
    $sumberDefault = [
        // Asesmen: gabungan baris SOAP huruf A
        'asesmen_soap' => 'A',

        // Tingkat kesadaran dari form KAJIAN AWAL (bisa input/select/radio)
        'kesadaran' => [
            '[name="kajian_tingkat_kesadaran"]',
            '#kajian_tingkat_kesadaran',
            '[name="tingkat_kesadaran"]',
            '#tingkat_kesadaran',
        ],

        // Diagnosa & tindakan dari form ASESMEN
        'dx_utama'    => ['#icd_penyakit', '#a_dx_utama'],
        'dx_sekunder' => ['#a_dx_sekunder'],
        'tindakan'    => ['#icd_tindakan'],

        // Terapi = resep obat saja.
        // Cara 1 (disarankan kalau resep satu kolom teks): 'terapi' => ['#p_resep_obat']
        //   -> isi diambil apa adanya. Kosong di sini = pakai cara 2.
        // Cara 2: 'resep' = pembaca tabel obat. 'baris' = selector tiap baris obat,
        //   lalu selector kolom di dalam baris tsb.
        'terapi' => null,
        'resep' => [
            'baris'  => '.resep-row, [data-resep] tr, #tabelResep tbody tr',
            'nama'   => '[name*="nama_obat"], [name*="obat"], [data-resep-nama]',
            'jumlah' => '[name*="jumlah"], [data-resep-jumlah]',
            'aturan' => '[name*="aturan"], [name*="signa"], [name*="dosis"], [data-resep-aturan]',
        ],
    ];
    $sumber = array_replace($sumberDefault, $sumberResume ?? []);

    // [id, label, placeholder]
    $rmKiri = [
        ['rmAsesmen', 'Asesmen', 'Terisi otomatis dari asesmen (SOAP - A), bisa diubah...'],
        ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk', 'Terisi otomatis dari Kajian Awal'],
        ['rmFisik', 'Pemeriksaan Fisik (Objektif)', ''],
        ['rmPenunjang', 'Pemeriksaan Penunjang (Radiologi/Lab)', ''],
        ['rmDxUtama', 'Diagnosa Utama / Akhir', 'Terisi otomatis dari form Asesmen'],
        ['rmDxSekunder', 'Diagnosa Sekunder', 'Terisi otomatis dari form Asesmen'],
    ];

    $rmKanan = [
        ['rmTindakan', 'Tindakan Sesuai ICD-9-CM', 'Terisi otomatis dari form Asesmen'],
        ['rmTerapi', 'Terapi Obat yang Diberikan', 'Terisi otomatis dari resep obat (tindakan tidak termasuk)'],
        ['rmInstruksi', 'Instruksi atau Rencana Tindak Lanjut', ''],
    ];

    $rmEdukasi = [
        'Proses Penyakit, Diagnosis, Rencana Asuhan',
        'Obat',
        'Rehabilitasi Medis',
        'Manajemen Nyeri',
        'Gizi',
        'Cuci Tangan',
        'Penggunaan Alat Medis',
    ];

    // [id, label, placeholder, pilihan]
    $rmSelect = [
        ['rmPrognosis', 'Prognosis', 'Pilih prognosis',
            ['Ad bonam', 'Dubia ad bonam', 'Dubia ad malam', 'Ad malam']],
        ['rmKondisiKeluar', 'Kondisi Saat Meninggalkan Klinik', 'Pilih kondisi',
            ['Sembuh', 'Membaik', 'Belum sembuh', 'Meninggal']],
        ['rmCaraKeluar', 'Cara Keluar', 'Pilih cara keluar',
            ['Atas persetujuan dokter', 'Dirujuk', 'Atas permintaan sendiri', 'Pulang paksa', 'Meninggal']],
    ];
@endphp

@once
<style>
/* =========================================================
   RESUME MEDIS - SATU CSS UNTUK SEMUA POLI
   (Obgyn, Syaraf, Jantung, Jiwa)
   Lokasi: public/css/resume-medis.css
   Tampilan disamakan dengan Obgyn / Syaraf.
   Semua selector di-scope ke #tab-resume supaya tidak bentrok
   dengan CSS halaman poli.
   ========================================================= */

/* Bingkai sudah disediakan .kb-pane / .ob-tab-content, jadi .rm-wrap polos */
#tab-resume .rm-wrap {
    display: flex;
    flex-direction: column;
    gap: 14px;
    padding: 0;
    border: 0;
    background: transparent;
    font-size: 12px;
    color: #333;
}

#tab-resume .rm-wrap *,
#tab-resume .rm-wrap *::before,
#tab-resume .rm-wrap *::after { box-sizing: border-box; }

/* ---------- Input umum ---------- */
#tab-resume .rm-input {
    display: block;
    width: 100%;
    padding: 7px 10px;
    border: 1px solid #ccc;
    border-radius: 4px;
    background: #fff;
    font: inherit;
    font-size: 12px;
    color: #333;
}
#tab-resume textarea.rm-input { resize: vertical; min-height: 56px; line-height: 1.45; }
#tab-resume .rm-input:focus {
    outline: none;
    border-color: #b81d24;
    box-shadow: 0 0 0 3px rgba(184, 29, 36, .12);
}
#tab-resume .rm-input:disabled,
#tab-resume .rm-input[readonly] { background: #f5f5f5; color: #666; cursor: not-allowed; }

/* ---------- Bagian atas: alamat & penanggung jawab ---------- */
#tab-resume .rm-top {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    align-items: stretch;
}
#tab-resume .rm-top-col { display: flex; flex-direction: column; gap: 8px; min-width: 0; }

#tab-resume .rm-line {
    display: grid;
    grid-template-columns: 95px minmax(0, 1fr);
    align-items: center;
    gap: 8px;
}
#tab-resume .rm-line.rm-start { align-items: start; }
#tab-resume .rm-line.rm-start > label { padding-top: 7px; }
#tab-resume .rm-line > label { margin: 0; font-size: 12px; font-weight: 600; text-align: right; }

#tab-resume .rm-split { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }

#tab-resume .rm-pj {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-around;
    gap: 8px;
    padding: 10px 12px;
    background: #fff1f1;
    border: 1px solid #f3c1c4;
    border-radius: 4px;
}
#tab-resume .rm-pj-judul { font-size: 12px; font-weight: 700; color: #b81d24; }
#tab-resume .rm-pj-grid {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto minmax(0, 1fr);
    gap: 8px 10px;
    align-items: center;
    font-size: 12px;
}
#tab-resume .rm-pj-grid > label { margin: 0; font-weight: 600; }

/* ---------- Judul bar ---------- */
#tab-resume .rm-bar {
    padding: 8px;
    background: #b81d24;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    border-radius: 4px;
}

/* ---------- Dua kolom ringkasan klinis ---------- */
#tab-resume .rm-cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    align-items: stretch;
}
#tab-resume .rm-col { display: flex; flex-direction: column; gap: 12px; min-width: 0; }
#tab-resume .rm-blok { display: flex; flex-direction: column; gap: 6px; }
#tab-resume .rm-blok.rm-grow { flex: 1; }
#tab-resume .rm-blok.rm-grow textarea { flex: 1; min-height: 56px; }
#tab-resume .rm-lbl { display: block; margin: 0; font-size: 12px; font-weight: 700; color: #333; }

/* ---------- Edukasi ---------- */
#tab-resume .rm-cek { display: flex; flex-direction: column; gap: 4px; font-size: 12px; }
#tab-resume .rm-cek label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-weight: 400;
    cursor: pointer;
}
#tab-resume .rm-cek input[type=checkbox] { margin: 0; accent-color: #b81d24; }

/* ---------- SNOMED CT (opsional) ---------- */
#tab-resume .rm-snomed {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 10px;
    background: #fff1f1;
    border: 1px solid #f3c1c4;
    border-radius: 4px;
}
#tab-resume .rm-snomed-isi { flex: 1; min-width: 0; }
#tab-resume .rm-snomed-judul { font-size: 11px; font-weight: 700; color: #b81d24; }
#tab-resume .rm-snomed-kosong { font-size: 11px; color: #b98a8d; }
#tab-resume .rm-snomed-daftar { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 2px; }
#tab-resume .rm-snomed-chip {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 1px 8px;
    background: #fff;
    border: 1px solid #b81d24;
    border-radius: 10px;
    font-size: 11px;
}
#tab-resume .rm-snomed-chip button {
    padding: 0;
    border: 0;
    background: none;
    color: #b81d24;
    font-size: 13px;
    line-height: 1;
    cursor: pointer;
}
#tab-resume .rm-snomed-btn {
    padding: 3px 8px;
    border: 1px solid #b81d24;
    border-radius: 4px;
    background: #fff;
    color: #b81d24;
    font-size: 11px;
    white-space: nowrap;
    cursor: pointer;
}

/* ---------- Footer: TTD, nama terang, tanggal, jam, tombol ---------- */
#tab-resume .rm-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: flex-end;
    gap: 14px;
    padding-top: 12px;
    border-top: 1px solid #ddd;
}
#tab-resume .rm-ttd-label { margin-bottom: 4px; font-size: 11px; }
#tab-resume .rm-ttd-canvas {
    display: block;
    width: 200px;
    max-width: 100%;
    height: 90px;
    background: #fff;
    border: 1px solid #999;
    border-radius: 4px;
    touch-action: none;
    cursor: crosshair;
}
#tab-resume .rm-ttd-nama {
    width: 200px;
    max-width: 100%;
    margin-top: 4px;
    font-size: 12px;
    font-weight: 700;
    text-align: center;
    color: #222;
}
#tab-resume .rm-ttd-nama span {
    display: inline-block;
    min-width: 120px;
    padding: 0 6px 1px;
    border-bottom: 1px solid #555;
}
#tab-resume .rm-ttd-nama small {
    display: block;
    margin-top: 2px;
    font-size: 10px;
    font-weight: 400;
    color: #777;
}

#tab-resume .ob-ttd-hapus {
    display: inline-block;
    margin-top: 4px;
    font-size: 12px;
    color: #b81d24;
    text-decoration: underline;
}

#tab-resume .rm-waktu { min-width: 130px; }
#tab-resume .rm-waktu label { display: block; margin: 0 0 2px; font-size: 11px; font-weight: 400; }

#tab-resume .rm-btns { display: flex; gap: 8px; }

/* ---------- Responsif ---------- */
@media (max-width: 900px) {
    #tab-resume .rm-top,
    #tab-resume .rm-cols { grid-template-columns: 1fr; }
    #tab-resume .rm-footer { justify-content: flex-start; }
}
@media (max-width: 560px) {
    #tab-resume .rm-line { grid-template-columns: 1fr; gap: 4px; }
    #tab-resume .rm-line > label { text-align: left; padding-top: 0; }
    #tab-resume .rm-line > span:empty { display: none; }
    #tab-resume .rm-split { grid-template-columns: 1fr; }
    #tab-resume .rm-pj-grid { grid-template-columns: auto minmax(0, 1fr); }
    #tab-resume .rm-btns { width: 100%; }
}

</style>
@endonce

@if (config('app.debug'))
@php
    $diagKolom = $rowPendaftaran
        ? implode(', ', array_keys(is_object($rowPendaftaran) && method_exists($rowPendaftaran, 'toArray') ? $rowPendaftaran->toArray() : (array) $rowPendaftaran))
        : '(data pendaftaran TIDAK ditemukan, id_pendaftaran=' . ($id_pendaftaran ?? 'kosong') . ')';
@endphp
<!-- DIAGNOSA RESUME (hanya tampil saat APP_DEBUG=true)
     kolom pendaftaran terbaca : {{ str_replace('--', '- -', $diagKolom) }}
     hasil identitas           : {{ str_replace('--', '- -', json_encode($identitas)) }}
-->
@endif

{{-- Di luar <form> asesmen supaya isiannya tidak ikut terkirim saat Simpan asesmen. --}}
<div class="kb-pane" id="tab-resume">
    <div class="rm-wrap">

        {{-- ALAMAT, KUNJUNGAN, PENANGGUNG JAWAB --}}
        <div class="rm-top">
            <div class="rm-top-col">
                <div class="rm-line rm-start">
                    <label for="rmAlamat">Alamat</label>
                    <textarea id="rmAlamat" class="rm-input" rows="2">{{ $identitas['alamat'] }}</textarea>
                </div>

                <div class="rm-line">
                    <span></span>
                    <div class="rm-split">
                        <input type="text" id="rmKelurahan" class="rm-input" placeholder="Kelurahan / Desa" value="{{ $identitas['kelurahan'] }}">
                        <input type="text" id="rmKecamatan" class="rm-input" placeholder="Kecamatan" value="{{ $identitas['kecamatan'] }}">
                    </div>
                </div>

                <div class="rm-line">
                    <span></span>
                    <div class="rm-split">
                        <input type="text" id="rmKota" class="rm-input" placeholder="Kota / Kabupaten" value="{{ $identitas['kota'] }}">
                        <input type="text" id="rmProvinsi" class="rm-input" placeholder="Provinsi" value="{{ $identitas['provinsi'] }}">
                    </div>
                </div>

                <div class="rm-line">
                    <label for="rmKodePos">Kode Pos</label>
                    <input type="text" id="rmKodePos" class="rm-input" inputmode="numeric" maxlength="5" value="{{ $identitas['kode_pos'] }}">
                </div>

                <div class="rm-line">
                    <label for="rmPembayaran">Pembayaran</label>
                    <input type="text" id="rmPembayaran" class="rm-input" placeholder="mis. BPJS / Umum" value="{{ $identitas['pembayaran'] }}">
                </div>
            </div>

            <div class="rm-top-col">
                <div class="rm-line">
                    <label for="rmTglKunjungan">Tgl. Kunjungan</label>
                    <input type="date" id="rmTglKunjungan" class="rm-input" value="{{ $identitas['tgl_kunjungan'] }}">
                </div>

                <div class="rm-line">
                    <label for="rmTglKeluar">Tgl. Keluar</label>
                    <input type="date" id="rmTglKeluar" class="rm-input">
                </div>

                <div class="rm-pj">
                    <div class="rm-pj-judul">Penanggung Jawab</div>

                    <div class="rm-pj-grid">
                        <label for="rmPjNama">Nama</label>
                        <input type="text" id="rmPjNama" class="rm-input" value="{{ $identitas['pj_nama'] }}">

                        <label for="rmPjHubungan">Hubungan</label>
                        <input type="text" id="rmPjHubungan" class="rm-input" value="{{ $identitas['pj_hubungan'] }}">

                        <label for="rmPjJk">Jenis Kelamin</label>
                        <select id="rmPjJk" class="rm-input">
                            <option value=""></option>
                            <option value="Laki-laki" {{ $identitas['pj_jk'] === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="Perempuan" {{ $identitas['pj_jk'] === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                        </select>

                        <label for="rmPjHp">No. HP</label>
                        <input type="text" id="rmPjHp" class="rm-input" inputmode="tel" value="{{ $identitas['pj_hp'] }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- RINGKASAN KLINIS & PENATALAKSANAAN --}}
        <div class="rm-bar">Ringkasan Klinis &amp; Penatalaksanaan</div>

        <div class="rm-cols">
            <div class="rm-col">
                @foreach ($rmKiri as [$id, $label, $placeholder])
                    <div class="rm-blok rm-grow">
                        <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                        <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}"></textarea>
                    </div>
                @endforeach
            </div>

            <div class="rm-col">
                @foreach ($rmKanan as [$id, $label, $placeholder])
                    <div class="rm-blok rm-grow">
                        <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                        <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}"></textarea>
                    </div>
                @endforeach

                <div class="rm-blok">
                    <div class="rm-lbl">Edukasi</div>
                    <div class="rm-cek">
                        @foreach ($rmEdukasi as $opt)
                            <label>
                                <input type="checkbox" name="rm_edukasi[]" value="{{ $opt }}">
                                {{ $opt }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @foreach ($rmSelect as [$id, $label, $placeholder, $opsi])
                    <div class="rm-blok">
                        <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                        <select id="{{ $id }}" class="rm-input">
                            <option value="">{{ $placeholder }}</option>
                            @foreach ($opsi as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- TANDA TANGAN DPJP + NAMA TERANG, TANGGAL, JAM, TOMBOL --}}
        <div class="rm-footer">
            <div>
                <div class="rm-ttd-label">Tanda tangan DPJP</div>
                <canvas id="rmTtdDpjp" class="rm-ttd-canvas" width="320" height="140"></canvas>
                <div class="rm-ttd-nama">
                    (<span id="rmTtdNama">{{ $namaDpjp }}</span>)
                    <small>Nama terang DPJP</small>
                </div>
                <a href="#" class="ob-ttd-hapus rm-ttd-hapus" onclick="RM.hapusTtd(); return false;">Hapus</a>
            </div>

            <div class="rm-waktu">
                <label for="rmTglTtd">Tanggal</label>
                <input type="date" id="rmTglTtd" class="rm-input">
            </div>

            <div class="rm-waktu">
                <label for="rmJamTtd">Jam</label>
                <input type="time" id="rmJamTtd" class="rm-input">
            </div>

            <div class="rm-btns">
                @if ($bolehSimpanResume)
                    <button type="button" class="kb-btn simpan" onclick="RM.simpan()">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>
                @endif
                <button type="button" class="kb-btn simpan" onclick="RM.cetak()">
                    <i class="fa-solid fa-print"></i> Cetak
                </button>
            </div>
        </div>
    </div>
</div>

<script>
/* Semua fungsi resume dibungkus di objek RM supaya tidak bentrok
   dengan fungsi lain di halaman poli (mis. tanda tangan Obgyn). */
window.RM = (function () {
    // Objek publik RM. Halaman poli boleh mengisi RM.sebelumIsi / RM.sesudahIsi (hook).
    const api = {};

    const CFG = {
        noRm: @json($pasien->no_rm ?? null),
        idPendaftaran: @json($id_pendaftaran ?? null),
        urlSimpan: @json($urlSimpanResume ?? null),
        csrf: @json(csrf_token()),
        boleh: @json((bool) $bolehResume),
        tersimpan: @json($resumeTersimpan),
        namaLogin: @json($namaDpjp),
        sumber: @json($sumber)
    };

    // id elemen di halaman => nama kolom data resume (SAMA untuk semua poli)
    const PETA = {
        rmAlamat: 'alamat',
        rmKelurahan: 'kelurahan',
        rmKecamatan: 'kecamatan',
        rmKota: 'kota',
        rmProvinsi: 'provinsi',
        rmKodePos: 'kode_pos',
        rmPembayaran: 'pembayaran',
        rmTglKunjungan: 'tgl_kunjungan',
        rmTglKeluar: 'tgl_keluar',
        rmPjNama: 'pj_nama',
        rmPjHubungan: 'pj_hubungan',
        rmPjJk: 'pj_jk',
        rmPjHp: 'pj_hp',
        rmAsesmen: 'asesmen',
        rmKesadaran: 'kesadaran',
        rmFisik: 'fisik',
        rmPenunjang: 'penunjang',
        rmDxUtama: 'dx_utama',
        rmDxSekunder: 'dx_sekunder',
        rmTindakan: 'tindakan',
        rmTerapi: 'terapi',
        rmInstruksi: 'instruksi',
        rmPrognosis: 'prognosis',
        rmKondisiKeluar: 'kondisi_keluar',
        rmCaraKeluar: 'cara_keluar',
        rmTglTtd: 'tanggal_ttd',
        rmJamTtd: 'jam_ttd'
    };

    const $ = id => document.getElementById(id);
    const nilai = id => ($(id)?.value ?? '').trim();
    const luarResume = el => !el.closest('#tab-resume');
    let ttdTerisi = false;

    // ---------- Pembaca nilai dari form lain ----------
    function teksElemen(el) {
        if (!el) return '';
        if (el.type === 'radio' || el.type === 'checkbox') return el.checked ? el.value : '';
        if (el.tagName === 'SELECT') return (el.selectedOptions[0]?.textContent || el.value || '').trim();
        if ('value' in el && el.tagName !== 'LI') return (el.value || '').trim();
        return (el.textContent || '').trim();
    }

    // Cari nilai pertama yang terisi dari daftar selector (radio/checkbox digabung)
    function baca(daftar) {
        const list = Array.isArray(daftar) ? daftar : [daftar];
        for (const sel of list) {
            let els;
            try { els = Array.from(document.querySelectorAll(sel)).filter(luarResume); }
            catch (e) { continue; }
            const hasil = els.map(teksElemen).filter(Boolean);
            if (hasil.length) return hasil.join(', ');
        }
        return '';
    }

    function gabungSoapHuruf(huruf) {
        return Array.from(document.querySelectorAll('[data-soap="' + huruf + '"] .kb-row'))
            .map(function (row) {
                // HANYA isinya; label baris (mis. "Tindakan Medis", "Keluhan Utama") tidak ikut
                return (row.querySelector('textarea')?.value || '').trim();
            })
            .filter(Boolean)
            .join('\n');
    }

    // Terapi (cara 2) = resep obat per baris tabel (tindakan TIDAK ikut)
    function bacaResep() {
        const c = CFG.sumber.resep || {};
        if (!c.baris) return '';
        let baris;
        try { baris = Array.from(document.querySelectorAll(c.baris)).filter(luarResume); }
        catch (e) { return ''; }

        const di = (row, sel) => {
            if (!sel) return '';
            try { return teksElemen(row.querySelector(sel)); } catch (e) { return ''; }
        };

        return baris.map(function (row) {
            const nama = di(row, c.nama);
            if (!nama) return '';
            const jumlah = di(row, c.jumlah);
            const aturan = di(row, c.aturan);
            return nama + (jumlah ? ' - ' + jumlah : '') + (aturan ? ' (' + aturan + ')' : '');
        }).filter(Boolean).map((t, i) => (i + 1) + '. ' + t).join('\n');
    }

    // ---------- Isi otomatis ----------
    const FIELD_OTOMATIS = ['rmAsesmen', 'rmKesadaran', 'rmTerapi', 'rmDxUtama', 'rmDxSekunder', 'rmTindakan'];
    FIELD_OTOMATIS.forEach(function (id) {
        $(id)?.addEventListener('input', function () { this.dataset.otomatis = ''; });
    });

    // Hanya menimpa kolom yang masih kosong / yang isinya dari otomatis sebelumnya,
    // jadi ketikan manual dokter tidak hilang.
    function isiOtomatis() {
        if (api.sebelumIsi) api.sebelumIsi();   // hook halaman poli (sinkron sumber)

        const S = CFG.sumber;
        const isi = function (id, teks) {
            const el = $(id);
            if (!el) return;
            if (el.value.trim() === '' || el.dataset.otomatis === '1') {
                el.value = teks || '';
                el.dataset.otomatis = teks ? '1' : '';
            }
        };
        isi('rmAsesmen', gabungSoapHuruf(S.asesmen_soap || 'A'));
        isi('rmKesadaran', baca(S.kesadaran));
        isi('rmDxUtama', baca(S.dx_utama));
        isi('rmDxSekunder', baca(S.dx_sekunder));
        isi('rmTindakan', baca(S.tindakan));
        // Terapi: kalau halaman memberi selector 'terapi' pakai isinya apa adanya,
        // kalau tidak pakai pembaca baris resep (tabel obat)
        isi('rmTerapi', S.terapi ? baca(S.terapi) : bacaResep());

        if (api.sesudahIsi) api.sesudahIsi();   // hook halaman poli (Fisik, Penunjang)
    }

    // ---------- Kumpulkan & simpan ----------
    function kumpulkan() {
        isiOtomatis();

        const data = { id_pendaftaran: CFG.idPendaftaran, no_rm: CFG.noRm };

        Object.keys(PETA).forEach(function (id) {
            const v = nilai(id);
            data[PETA[id]] = v === '' ? null : v;
        });

        data.edukasi = Array.from(
            document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]:checked')
        ).map(c => c.value);

        data.ttd_dpjp = ttdTerisi ? $('rmTtdDpjp').toDataURL('image/png') : null;
        // Nama terang final ditentukan server dari user login (tidak bisa dipalsukan)
        return data;
    }

    async function simpan() {
        if (!CFG.urlSimpan) {
            alert('URL simpan resume belum diatur untuk poli ini.');
            return;
        }

        try {
            const res = await fetch(CFG.urlSimpan, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CFG.csrf
                },
                body: JSON.stringify(kumpulkan())
            });
            const hasil = await res.json().catch(() => ({}));

            if (res.ok) {
                if (hasil.ttd_nama) $('rmTtdNama').textContent = hasil.ttd_nama;
                alert(hasil.pesan || 'Resume medis tersimpan.');
            } else if (res.status === 422 && hasil.errors) {
                alert('Periksa isian:\n- ' + Object.values(hasil.errors).flat().join('\n- '));
            } else if (res.status === 419) {
                alert('Sesi habis. Muat ulang halaman lalu coba lagi.');
            } else if (res.status === 401) {
                alert('Anda belum login / sesi login habis.');
            } else {
                alert(hasil.message || 'Gagal menyimpan resume medis.');
            }
        } catch (e) {
            alert('Tidak dapat terhubung ke server.');
        }
    }

    // ---------- Cetak (membuka jendela cetak berisi isi resume + TTD + nama terang) ----------
    function cetak() {
        const d = kumpulkan();
        const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
        const teks = s => (s ? esc(s).replace(/\n/g, '<br>') : '-');
        const tgl = function (s) {
            if (!s) return '-';
            const p = String(s).split('-');
            return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : esc(s);
        };

        const alamatLengkap = [d.alamat, d.kelurahan, d.kecamatan, d.kota, d.provinsi, d.kode_pos]
            .filter(Boolean).join(', ');

        const baris = function (label, isi) {
            return '<tr><td class="l">' + label + '</td><td>' + isi + '</td></tr>';
        };

        const ttdGambar = d.ttd_dpjp
            ? '<img src="' + d.ttd_dpjp + '" style="height:90px">'
            : '<div style="height:90px"></div>';
        const namaTerang = ttdTerisi ? esc($('rmTtdNama').textContent) : '..............................';

        const html =
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Resume Medis</title>' +
            '<style>' +
            'body{font-family:Arial,sans-serif;font-size:12px;color:#000;margin:24px}' +
            'h2{text-align:center;margin:0 0 4px;font-size:16px}' +
            'h3{background:#b81d24;color:#fff;text-align:center;margin:14px 0 8px;padding:6px;font-size:13px;-webkit-print-color-adjust:exact;print-color-adjust:exact}' +
            'table{width:100%;border-collapse:collapse}' +
            'td{border:1px solid #999;padding:6px 8px;vertical-align:top}' +
            'td.l{width:30%;font-weight:bold;background:#f5f5f5}' +
            '.ttd{width:260px;margin-left:auto;margin-top:22px;text-align:center}' +
            '.ttd .nm{display:inline-block;min-width:180px;border-bottom:1px solid #000;font-weight:bold;padding-bottom:1px}' +
            '</style></head><body>' +
            '<h2>RESUME MEDIS</h2>' +
            '<table>' +
            baris('No. RM', esc(CFG.noRm || '-')) +
            baris('Alamat', teks(alamatLengkap)) +
            baris('Pembayaran', teks(d.pembayaran)) +
            baris('Tgl. Kunjungan', tgl(d.tgl_kunjungan)) +
            baris('Tgl. Keluar', tgl(d.tgl_keluar)) +
            baris('Penanggung Jawab',
                teks([d.pj_nama, d.pj_hubungan && '(' + d.pj_hubungan + ')', d.pj_jk, d.pj_hp].filter(Boolean).join(' - '))) +
            '</table>' +
            '<h3>Ringkasan Klinis &amp; Penatalaksanaan</h3>' +
            '<table>' +
            baris('Asesmen', teks(d.asesmen)) +
            baris('Tingkat Kesadaran Pasien Masuk', teks(d.kesadaran)) +
            baris('Pemeriksaan Fisik (Objektif)', teks(d.fisik)) +
            baris('Pemeriksaan Penunjang', teks(d.penunjang)) +
            baris('Diagnosa Utama / Akhir', teks(d.dx_utama)) +
            baris('Diagnosa Sekunder', teks(d.dx_sekunder)) +
            baris('Tindakan (ICD-9-CM)', teks(d.tindakan)) +
            baris('Terapi Obat yang Diberikan', teks(d.terapi)) +
            baris('Instruksi / Rencana Tindak Lanjut', teks(d.instruksi)) +
            baris('Edukasi', d.edukasi.length ? d.edukasi.map(esc).join('<br>') : '-') +
            baris('Prognosis', teks(d.prognosis)) +
            baris('Kondisi Saat Meninggalkan Klinik', teks(d.kondisi_keluar)) +
            baris('Cara Keluar', teks(d.cara_keluar)) +
            '</table>' +
            '<div class="ttd">' +
            '<div>' + tgl(d.tanggal_ttd) + ' ' + esc(d.jam_ttd || '') + '</div>' +
            '<div>Dokter Penanggung Jawab Pelayanan (DPJP)</div>' +
            ttdGambar +
            '<div><span class="nm">' + namaTerang + '</span></div>' +
            '</div>' +
            '</body></html>';

        const w = window.open('', '_blank', 'width=900,height=700');
        if (!w) {
            alert('Pop-up diblokir browser. Izinkan pop-up untuk mencetak.');
            return;
        }
        w.document.open();
        w.document.write(html);
        w.document.close();
        w.focus();
        // beri waktu gambar TTD termuat sebelum dialog cetak
        setTimeout(function () { w.print(); }, 400);
    }

    // ---------- Tanda tangan DPJP ----------
    const canvas = $('rmTtdDpjp');
    const ctx = canvas.getContext('2d');

    (function () {
        let gambar = false;
        ctx.lineWidth = 2.5;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#000';

        function posisi(e) {
            const r = canvas.getBoundingClientRect();
            return {
                x: (e.clientX - r.left) * (canvas.width / r.width),
                y: (e.clientY - r.top) * (canvas.height / r.height)
            };
        }

        canvas.addEventListener('pointerdown', function (e) {
            gambar = true;
            ttdTerisi = true;
            // Yang menandatangani = user yang sedang login
            $('rmTtdNama').textContent = CFG.namaLogin;
            canvas.setPointerCapture(e.pointerId);
            const p = posisi(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(p.x + 0.1, p.y + 0.1);
            ctx.stroke();
        });
        canvas.addEventListener('pointermove', function (e) {
            if (!gambar) return;
            const p = posisi(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        });
        ['pointerup', 'pointercancel'].forEach(function (ev) {
            canvas.addEventListener(ev, function () { gambar = false; });
        });
    })();

    function hapusTtd() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ttdTerisi = false;
        $('rmTtdNama').textContent = CFG.namaLogin;
    }

    // ---------- Muat data tersimpan ----------
    function muat() {
        const r = CFG.tersimpan;
        if (!r) return;

        Object.keys(PETA).forEach(function (id) {
            const el = $(id);
            const v = r[PETA[id]];
            if (el && v !== null && v !== undefined) {
                el.value = v;
                el.dataset.otomatis = '';
            }
        });

        (r.edukasi || []).forEach(function (val) {
            document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]').forEach(function (c) {
                if (c.value === val) c.checked = true;
            });
        });

        if (r.ttd_dpjp) {
            const img = new Image();
            img.onload = function () {
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                ttdTerisi = true;
            };
            img.src = r.ttd_dpjp;
            // Tampilkan nama penanda tangan yang tersimpan
            if (r.ttd_nama) $('rmTtdNama').textContent = r.ttd_nama;
        }
    }

    // ---------- Jalankan saat halaman dibuka ----------
    muat();

    (function () {
        const d = new Date();
        const dua = n => String(n).padStart(2, '0');
        const hariIni = d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate());
        ['rmTglKunjungan', 'rmTglKeluar', 'rmTglTtd'].forEach(function (id) {
            const el = $(id);
            if (el && !el.value) el.value = hariIni;
        });
        const jam = $('rmJamTtd');
        if (jam && !jam.value) jam.value = dua(d.getHours()) + ':' + dua(d.getMinutes());
    })();

    // Isi otomatis saat halaman siap & setiap tab Resume dibuka
    // (supaya data asesmen/kajian awal/resep terbaru ikut terbawa)
    isiOtomatis();
    const pane = $('tab-resume');
    new MutationObserver(function () {
        if (pane.offsetParent !== null) isiOtomatis();
    }).observe(pane, { attributes: true, attributeFilter: ['class', 'style', 'hidden'] });

    if (!CFG.boleh) {
        document.querySelectorAll('#tab-resume input, #tab-resume textarea, #tab-resume select')
            .forEach(el => { el.disabled = true; });
        canvas.style.pointerEvents = 'none';
        document.querySelectorAll('#tab-resume .rm-ttd-hapus').forEach(el => { el.style.display = 'none'; });
    }

    // Yang boleh dipanggil dari luar (api juga membawa hook sebelumIsi / sesudahIsi)
    return Object.assign(api, { isiOtomatis, hapusTtd, simpan, cetak, kumpulkan });
})();
</script>