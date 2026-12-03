{{--
    =====================================================================
    RESUME MEDIS - SATU FILE UNTUK SEMUA POLI (Obgyn, Syaraf, Jantung, Jiwa)
    Lokasi: resources/views/partials/resume-medis.blade.php

    Yang berbeda per poli HANYA penyimpanannya (URL simpan + data awal).

    Cara pakai di view poli (di dalam .kb-wrap, sesudah </form> asesmen):

        @include('partials.resume-medis', [
            'urlSimpanResume'   => route('...'),   // ke mana data dikirim
            'resumeTersimpan'   => $resumeSesi,    // array data lama / null
            'bolehResume'       => $bolehResume,       // boleh edit isian
            'bolehSimpanResume' => $bolehSimpanResume, // tombol Simpan tampil
        ])

    Butuh juga: $pasien (no_rm, alamat) dan $id_pendaftaran dari view induk,
    CSS sudah ada di dalam file ini (tidak perlu file CSS terpisah).

    Data yang dikirim ke server (JSON) selalu berformat sama, lihat PETA di bawah.
    =====================================================================
--}}
@php
    $bolehResume       = $bolehResume ?? true;
    $bolehSimpanResume = $bolehSimpanResume ?? true;
    $resumeTersimpan   = $resumeTersimpan ?? null;

    // [id, label, placeholder]
    $rmKiri = [
        ['rmKeluhan', 'Keluhan Saat Masuk', 'Tuliskan keluhan saat masuk...'],
        ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk', ''],
        ['rmFisik', 'Pemeriksaan Fisik (Objektif)', ''],
        ['rmPenunjang', 'Pemeriksaan Penunjang (Radiologi/Lab)', ''],
        ['rmDxUtama', 'Diagnosa Utama / Akhir', ''],
        ['rmDxSekunder', 'Diagnosa Sekunder', ''],
    ];

    $rmKanan = [
        ['rmTindakan', 'Tindakan Sesuai ICD-9-CM', ''],
        ['rmTerapi', 'Terapi Obat yang Diberikan', ''],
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
   RESUME MEDIS - Poli Jantung & Poli Jiwa
   Lokasi: public/css/resume-medis-poli.css
   ========================================================= */

#tab-resume .rm-wrap {
    background: #fff;
    border: 1px solid #e6e6e6;
    border-radius: 10px;
    padding: 20px 22px;
    font-size: 14px;
    color: #333;
}

#tab-resume .rm-wrap *,
#tab-resume .rm-wrap *::before,
#tab-resume .rm-wrap *::after { box-sizing: border-box; }

/* ---------- Input umum ---------- */
#tab-resume .rm-input {
    display: block;
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #d5d5d5;
    border-radius: 6px;
    font: inherit;
    font-size: 13px;
    color: #333;
    background: #fff;
    transition: border-color .15s, box-shadow .15s;
}
#tab-resume textarea.rm-input { resize: vertical; min-height: 70px; line-height: 1.45; }
#tab-resume .rm-input:focus {
    outline: none;
    border-color: #c62828;
    box-shadow: 0 0 0 3px rgba(198, 40, 40, .12);
}
#tab-resume .rm-input:disabled,
#tab-resume .rm-input[readonly] { background: #f5f5f5; color: #666; }

/* ---------- Bagian atas: alamat & penanggung jawab ---------- */
#tab-resume .rm-top {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 28px;
    margin-bottom: 22px;
}
#tab-resume .rm-top-col { display: flex; flex-direction: column; gap: 10px; min-width: 0; }

#tab-resume .rm-line {
    display: grid;
    grid-template-columns: 120px 1fr;
    align-items: center;
    gap: 12px;
}
#tab-resume .rm-line.rm-start { align-items: start; }
#tab-resume .rm-line.rm-start > label { padding-top: 8px; }
#tab-resume .rm-line > label { font-weight: 600; font-size: 13px; margin: 0; }

#tab-resume .rm-split { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }

#tab-resume .rm-pj {
    border: 1px solid #eee;
    border-radius: 8px;
    padding: 12px 14px 14px;
    background: #fcfcfc;
    margin-top: 4px;
}
#tab-resume .rm-pj-judul {
    font-weight: 700;
    font-size: 13px;
    color: #b71c1c;
    margin-bottom: 10px;
}
#tab-resume .rm-pj-grid {
    display: grid;
    grid-template-columns: 108px 1fr;
    align-items: center;
    gap: 8px 12px;
}
#tab-resume .rm-pj-grid > label { font-weight: 600; font-size: 13px; margin: 0; }

/* ---------- Judul bar ---------- */
#tab-resume .rm-bar {
    background: #c62828;
    color: #fff;
    font-weight: 700;
    font-size: 15px;
    text-align: center;
    padding: 11px 14px;
    border-radius: 8px;
    margin-bottom: 18px;
}

/* ---------- Dua kolom ringkasan klinis ---------- */
#tab-resume .rm-cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    align-items: start;
}
#tab-resume .rm-col { display: flex; flex-direction: column; gap: 16px; min-width: 0; }

#tab-resume .rm-blok { padding: 0; }
#tab-resume .rm-lbl {
    display: block;
    font-weight: 600;
    font-size: 13px;
    margin: 0 0 6px;
    color: #333;
}

/* ---------- Edukasi ---------- */
#tab-resume .rm-cek { display: flex; flex-direction: column; gap: 6px; }
#tab-resume .rm-cek label {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 13px;
    margin: 0;
    cursor: pointer;
}
#tab-resume .rm-cek input[type=checkbox] { margin-top: 3px; accent-color: #c62828; }

/* ---------- Footer: TTD, tanggal, jam, tombol ---------- */
#tab-resume .rm-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    gap: 20px;
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid #eee;
}
#tab-resume .rm-ttd-label { font-weight: 600; font-size: 13px; margin-bottom: 6px; }
#tab-resume .rm-ttd-canvas {
    display: block;
    width: 320px;
    max-width: 100%;
    height: 140px;
    border: 1px dashed #bbb;
    border-radius: 8px;
    background: #fff;
    touch-action: none;
    cursor: crosshair;
}
#tab-resume .ob-ttd-hapus {
    display: inline-block;
    margin-top: 4px;
    font-size: 12px;
    color: #c62828;
    text-decoration: none;
}
#tab-resume .ob-ttd-hapus:hover { text-decoration: underline; }

#tab-resume .rm-waktu { display: flex; flex-direction: column; gap: 6px; min-width: 150px; }
#tab-resume .rm-waktu label { font-weight: 600; font-size: 13px; margin: 0; }

#tab-resume .rm-btns { display: flex; gap: 10px; margin-left: auto; }

/* ---------- Responsif ---------- */
@media (max-width: 900px) {
    #tab-resume .rm-top,
    #tab-resume .rm-cols { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    #tab-resume .rm-wrap { padding: 14px; }
    #tab-resume .rm-line,
    #tab-resume .rm-pj-grid { grid-template-columns: 1fr; gap: 4px; }
    #tab-resume .rm-line > span:empty { display: none; }
    #tab-resume .rm-split { grid-template-columns: 1fr; }
    #tab-resume .rm-btns { margin-left: 0; width: 100%; }
}
</style>
@endonce

{{-- Di luar <form> asesmen supaya isiannya tidak ikut terkirim saat Simpan asesmen. --}}
<div class="kb-pane" id="tab-resume">
    <div class="rm-wrap">

        {{-- ALAMAT, KUNJUNGAN, PENANGGUNG JAWAB --}}
        <div class="rm-top">
            <div class="rm-top-col">
                <div class="rm-line rm-start">
                    <label for="rmAlamat">Alamat</label>
                    <textarea id="rmAlamat" class="rm-input" rows="2">{{ $pasien->alamat ?? '' }}</textarea>
                </div>

                <div class="rm-line">
                    <span></span>
                    <div class="rm-split">
                        <input type="text" id="rmKelurahan" class="rm-input" placeholder="Kelurahan / Desa">
                        <input type="text" id="rmKecamatan" class="rm-input" placeholder="Kecamatan">
                    </div>
                </div>

                <div class="rm-line">
                    <span></span>
                    <div class="rm-split">
                        <input type="text" id="rmKota" class="rm-input" placeholder="Kota / Kabupaten">
                        <input type="text" id="rmProvinsi" class="rm-input" placeholder="Provinsi">
                    </div>
                </div>

                <div class="rm-line">
                    <label for="rmKodePos">Kode Pos</label>
                    <input type="text" id="rmKodePos" class="rm-input" inputmode="numeric" maxlength="5">
                </div>

                <div class="rm-line">
                    <label for="rmPembayaran">Pembayaran</label>
                    <input type="text" id="rmPembayaran" class="rm-input" placeholder="mis. BPJS / Umum">
                </div>
            </div>

            <div class="rm-top-col">
                <div class="rm-line">
                    <label for="rmTglKunjungan">Tgl. Kunjungan</label>
                    <input type="date" id="rmTglKunjungan" class="rm-input">
                </div>

                <div class="rm-line">
                    <label for="rmTglKeluar">Tgl. Keluar</label>
                    <input type="date" id="rmTglKeluar" class="rm-input">
                </div>

                <div class="rm-pj">
                    <div class="rm-pj-judul">Penanggung Jawab</div>

                    <div class="rm-pj-grid">
                        <label for="rmPjNama">Nama</label>
                        <input type="text" id="rmPjNama" class="rm-input">

                        <label for="rmPjHubungan">Hubungan</label>
                        <input type="text" id="rmPjHubungan" class="rm-input">

                        <label for="rmPjJk">Jenis Kelamin</label>
                        <select id="rmPjJk" class="rm-input">
                            <option value=""></option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>

                        <label for="rmPjHp">No. HP</label>
                        <input type="text" id="rmPjHp" class="rm-input" inputmode="tel">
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

        {{-- TANDA TANGAN DPJP, TANGGAL, JAM, TOMBOL --}}
        <div class="rm-footer">
            <div>
                <div class="rm-ttd-label">Tanda tangan DPJP</div>
                <canvas id="rmTtdDpjp" class="rm-ttd-canvas" width="320" height="140"></canvas>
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
    const CFG = {
        noRm: @json($pasien->no_rm ?? null),
        idPendaftaran: @json($id_pendaftaran ?? null),
        urlSimpan: @json($urlSimpanResume ?? null),
        csrf: @json(csrf_token()),
        boleh: @json((bool) $bolehResume),
        tersimpan: @json($resumeTersimpan)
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
        rmTglKunjungan: 'tanggal_kunjungan',
        rmTglKeluar: 'tanggal_keluar',
        rmPjNama: 'pj_nama',
        rmPjHubungan: 'pj_hubungan',
        rmPjJk: 'pj_jenis_kelamin',
        rmPjHp: 'pj_no_hp',
        rmKeluhan: 'keluhan',
        rmKesadaran: 'kesadaran',
        rmFisik: 'pemeriksaan_fisik',
        rmPenunjang: 'penunjang',
        rmDxUtama: 'diagnosa_utama',
        rmDxSekunder: 'diagnosa_sekunder',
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
    let ttdTerisi = false;

    // ---------- Isi otomatis dari SOAP / kode ICD (jika ada di halaman) ----------
    const FIELD_OTOMATIS = ['rmKeluhan', 'rmFisik', 'rmTerapi', 'rmDxUtama', 'rmDxSekunder', 'rmTindakan'];
    FIELD_OTOMATIS.forEach(function (id) {
        $(id)?.addEventListener('input', function () { this.dataset.otomatis = ''; });
    });

    function gabungSoapHuruf(huruf) {
        return Array.from(document.querySelectorAll('[data-soap="' + huruf + '"] .kb-row'))
            .map(function (row) {
                const label = (row.querySelector('label')?.textContent || '').replace(/^\s*\d+\.\s*/, '').trim();
                const isi = (row.querySelector('textarea')?.value || '').trim();
                return isi ? label + ': ' + isi : '';
            })
            .filter(Boolean)
            .join('\n');
    }

    function isiOtomatis() {
        const isi = function (id, teks) {
            const el = $(id);
            if (!el) return;
            if (el.value.trim() === '' || el.dataset.otomatis === '1') {
                el.value = teks;
                el.dataset.otomatis = teks ? '1' : '';
            }
        };
        isi('rmKeluhan', gabungSoapHuruf('S'));
        isi('rmFisik', gabungSoapHuruf('O'));
        isi('rmTerapi', gabungSoapHuruf('P'));
        isi('rmDxUtama', nilai('icd_penyakit') || nilai('a_dx_utama'));
        isi('rmDxSekunder', nilai('a_dx_sekunder'));
        isi('rmTindakan', nilai('icd_tindakan'));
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
                alert(hasil.pesan || 'Resume medis tersimpan.');
            } else if (res.status === 422 && hasil.errors) {
                alert('Periksa isian:\n- ' + Object.values(hasil.errors).flat().join('\n- '));
            } else if (res.status === 419) {
                alert('Sesi habis. Muat ulang halaman lalu coba lagi.');
            } else {
                alert(hasil.message || 'Gagal menyimpan resume medis.');
            }
        } catch (e) {
            alert('Tidak dapat terhubung ke server.');
        }
    }

    function cetak() {
        alert('Cetak Resume Medis belum dihubungkan. Tampilan dulu, cetak menyusul.');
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

    if (!CFG.boleh) {
        document.querySelectorAll('#tab-resume input, #tab-resume textarea, #tab-resume select')
            .forEach(el => { el.disabled = true; });
        canvas.style.pointerEvents = 'none';
        document.querySelectorAll('#tab-resume .rm-ttd-hapus').forEach(el => { el.style.display = 'none'; });
    }

    // Yang boleh dipanggil dari luar
    return { isiOtomatis, hapusTtd, simpan, cetak, kumpulkan };
})();
</script>