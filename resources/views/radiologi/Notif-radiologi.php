{{-- Notifikasi "hasil radiologi diperbarui" di halaman Poli (hanya info, tanpa edit).
     Sumber data: kolom radiologi.diubah_pada (diisi RadiologiController@store saat Radiologi mengedit hasil).

     Tampil di:
     1) Kotak merah di kanan atas halaman poli (belum dibaca)
     2) POP-UP saat baris Radiologi di halaman Riwayat Kunjungan diklik
     3) POP-UP saat tab/tombol "Radiologi" di halaman Kunjungan diklik
     4) Kotak kuning di dalam jendela Hasil Radiologi (halaman riwayat)
     5) Lencana "Diperbarui" pada baris riwayat / tab Radiologi --}}
@php
    $notifRad = collect();
    $idDibuka = null;

    if (request()->is('poli/*')) {
        $slug = request()->segment(2) === 'syaraf' ? 'saraf' : request()->segment(2);
        $idPoli = \App\Models\Poli::where('slug', $slug)->value('id_poli');

        $segmen = request()->segments();
        // Di halaman riwayat/kunjungan, hanya pasien yang sedang dibuka
        $noRm = \App\Models\Pasien::whereIn('no_rm', $segmen)->value('no_rm');

        // Kunjungan poli yang sedang dibuka (segmen angka tepat setelah no_rm)
        if ($noRm) {
            $pos = array_search($noRm, $segmen, true);
            if ($pos !== false && isset($segmen[$pos + 1]) && ctype_digit($segmen[$pos + 1])) {
                $idDibuka = (int) $segmen[$pos + 1];
            }
        }

        if ($idPoli) {
            $notifRad = \Illuminate\Support\Facades\DB::table('radiologi')
                ->join('pendaftaran as asal', 'asal.id_pendaftaran', '=', 'radiologi.id_pendaftaran_asal')
                ->join('pendaftaran as rad', 'rad.id_pendaftaran', '=', 'radiologi.id_pendaftaran')
                ->join('pasien', 'pasien.no_rm', '=', 'asal.no_rm')
                ->whereNotNull('radiologi.diubah_pada')
                ->where('radiologi.diubah_pada', '>=', now()->subDays(7))
                ->when($noRm, fn ($q) => $q->where('asal.no_rm', $noRm), fn ($q) => $q->where('asal.id_poli', $idPoli))
                ->get([
                    'radiologi.id_radiologi', 'radiologi.diubah_pada', 'radiologi.jenis_periksa',
                    'pasien.no_rm', 'pasien.nama_pasien',
                    'asal.id_poli', 'asal.id_pendaftaran as id_asal',
                    'asal.tgl_registrasi as tgl_asal', 'rad.tgl_registrasi as tgl_rad',
                ])
                ->map(function ($r) use ($idPoli) {
                    $waktu = \Carbon\Carbon::parse($r->diubah_pada);

                    return [
                        'id'       => $r->id_radiologi,
                        'idAsal'   => (int) $r->id_asal,
                        'kunci'    => $r->id_radiologi . '-' . $waktu->timestamp,
                        'waktu'    => $waktu->timestamp,
                        'tanggal'  => $waktu->format('d-m-Y'),
                        'jam'      => $waktu->format('d-m-Y H:i'),
                        'tglRad'   => \Carbon\Carbon::parse($r->tgl_rad)->toDateString(),
                        'tglAsal'  => \Carbon\Carbon::parse($r->tgl_asal)->toDateString(),
                        'periksa'  => (string) $r->jenis_periksa,
                        'nama'     => $r->nama_pasien,
                        'noRm'     => $r->no_rm,
                        'poli'     => (int) $r->id_poli === (int) $idPoli,
                        'teks'     => $r->nama_pasien . ' (' . $r->no_rm . '), kunjungan '
                            . \Carbon\Carbon::parse($r->tgl_asal)->format('d-m-Y'),
                    ];
                })
                ->sortByDesc('waktu')
                ->values();
        }
    }
@endphp

@if ($notifRad->isNotEmpty())
<script>
(function () {
    // Aman bila file ini ter-include lebih dari sekali
    if (window.__notifRadAktif) return;
    window.__notifRadAktif = true;

    const data = @json($notifRad);
    const idDibuka = @json($idDibuka);

    // ---------- Util tanggal ----------
    // "2026-12-09" => beberapa format yang mungkin dipakai di halaman riwayat
    function variasiTanggal(iso) {
        const b = String(iso || '').substring(0, 10).split('-');
        if (b.length !== 3) return [];
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const bulanPanjang = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const bulanEn = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const bulanEnPanjang = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const m = parseInt(b[1], 10) - 1;
        const h = parseInt(b[2], 10);
        const hh = b[2];
        return [
            b[2] + '-' + b[1] + '-' + b[0],
            b[2] + '/' + b[1] + '/' + b[0],
            b[0] + '-' + b[1] + '-' + b[2],
            h + ' ' + bulan[m] + ' ' + b[0],
            hh + ' ' + bulan[m] + ' ' + b[0],
            h + ' ' + bulanPanjang[m] + ' ' + b[0],
            hh + ' ' + bulanPanjang[m] + ' ' + b[0],
            h + ' ' + bulanEn[m] + ' ' + b[0],
            h + ' ' + bulanEnPanjang[m] + ' ' + b[0]
        ];
    }
    function mengandungTanggal(teks, iso) {
        return variasiTanggal(iso).some(function (v) { return teks.indexOf(v) !== -1; });
    }

    // ---------- Pop-up notifikasi ----------
    function popup(daftar) {
        if (!daftar.length) return;
        const lama = document.getElementById('notifRadPopup');
        if (lama) lama.remove();

        const lapisan = document.createElement('div');
        lapisan.id = 'notifRadPopup';
        lapisan.style.cssText = 'position:fixed;inset:0;z-index:10050;display:flex;align-items:center;'
            + 'justify-content:center;background:rgba(0,0,0,.45);padding:16px';

        const kotak = document.createElement('div');
        kotak.style.cssText = 'width:100%;max-width:420px;background:#fff;border-radius:10px;overflow:hidden;'
            + 'box-shadow:0 12px 40px rgba(0,0,0,.35);font-family:inherit';

        const kepala = document.createElement('div');
        kepala.style.cssText = 'padding:12px 18px;background:#c8161d;color:#fff;font-size:15px;font-weight:600';
        kepala.textContent = 'Hasil radiologi diperbarui';
        kotak.appendChild(kepala);

        const isi = document.createElement('div');
        isi.style.cssText = 'padding:16px 18px;font-size:13px;line-height:1.6;color:#222;max-height:50vh;overflow:auto';
        daftar.forEach(function (d) {
            const blok = document.createElement('div');
            blok.style.cssText = 'margin-bottom:12px;padding:10px 12px;border-radius:6px;background:#fff3cd;'
                + 'border:1px solid #f0c36d;color:#7a5200';
            const satu = document.createElement('div');
            satu.textContent = 'Diubah oleh Radiologi pada tanggal ' + d.tanggal + ', pukul ' + d.jam.split(' ')[1] + '.';
            satu.style.fontWeight = '600';
            blok.appendChild(satu);
            const dua = document.createElement('div');
            dua.textContent = 'Pemeriksaan: ' + (d.periksa || '-') + ' | Kunjungan radiologi: '
                + variasiTanggal(d.tglRad)[0];
            blok.appendChild(dua);
            isi.appendChild(blok);
        });
        const catatan = document.createElement('div');
        catatan.style.cssText = 'font-size:12px;color:#666';
        catatan.textContent = 'Silakan periksa kembali hasil radiologi yang ditampilkan.';
        isi.appendChild(catatan);
        kotak.appendChild(isi);

        const aksi = document.createElement('div');
        aksi.style.cssText = 'padding:10px 18px 16px;text-align:right';
        const tutup = document.createElement('button');
        tutup.type = 'button';
        tutup.textContent = 'Mengerti';
        tutup.style.cssText = 'padding:6px 18px;border:0;border-radius:4px;background:#c8161d;color:#fff;'
            + 'font-family:inherit;font-size:13px;cursor:pointer';
        aksi.appendChild(tutup);
        kotak.appendChild(aksi);

        lapisan.appendChild(kotak);
        document.body.appendChild(lapisan);

        const selesai = function () { lapisan.remove(); document.removeEventListener('keydown', esc); };
        const esc = function (e) { if (e.key === 'Escape') selesai(); };
        tutup.addEventListener('click', selesai);
        lapisan.addEventListener('click', function (e) { if (e.target === lapisan) selesai(); });
        document.addEventListener('keydown', esc);
    }

    // ---------- Pengenalan elemen ----------
    const SELEKTOR_BARIS = 'tr, li, .riwayat-item, .rp-item, .rk-row';
    // Tab Radiologi di halaman kunjungan (kelas .kb-tab dipakai semua halaman kunjungan poli).
    // Sengaja TIDAK memakai a / li / button umum agar menu sidebar "Radiologi" tidak ikut terdeteksi.
    const SELEKTOR_TAB = '.kb-tab, [role="tab"], .tab, .tab-btn, .tab-button, .tabs button, .tabs a';
    const DI_LUAR_TAB = '#notifRadPopup, #notifRadBox, table, aside, nav, .sidebar, #sidebar';

    function barisRadiologi(el) {
        const baris = el.closest(SELEKTOR_BARIS);
        if (!baris || baris.closest('#notifRadPopup')) return [];
        const teks = baris.textContent || '';
        if (!/radiologi/i.test(teks)) return [];
        return data.filter(function (d) { return mengandungTanggal(teks, d.tglRad); });
    }

    function tabRadiologi(el) {
        const tab = el.closest(SELEKTOR_TAB);
        if (!tab || tab.closest(DI_LUAR_TAB)) return null;
        const teks = (tab.textContent || '').replace(/\s+/g, ' ').trim();
        if (teks.length > 30 || !/radiologi/i.test(teks)) return null;
        return tab;
    }

    function dataKunjungan() {
        return idDibuka ? data.filter(function (d) { return d.idAsal === idDibuka; }) : data;
    }

    // ---------- Klik: riwayat poli & tab Radiologi (satu pendengar untuk semua) ----------
    document.addEventListener('click', function (e) {
        const el = e.target;
        if (!(el instanceof Element) || el.closest('#notifRadPopup, #notifRadBox')) return;

        let cocok = [];
        if (tabRadiologi(el)) cocok = dataKunjungan();
        if (!cocok.length) cocok = barisRadiologi(el);
        if (!cocok.length) return;

        // Sedikit jeda supaya pop-up tampil di atas jendela hasil yang baru terbuka
        setTimeout(function () { popup(cocok); }, 150);
    });

    // ---------- Kotak kuning ----------
    function kotakKuning(jam) {
        const kotak = document.createElement('div');
        kotak.className = 'notif-rad-diubah';
        kotak.style.cssText = 'margin-bottom:12px;padding:10px 14px;border-radius:6px;background:#fff3cd;'
            + 'border:1px solid #f0c36d;color:#7a5200;font-size:13px';
        kotak.textContent = 'Hasil radiologi ini diperbarui oleh Radiologi pada ' + jam + '.';
        return kotak;
    }

    function cariUntukModal(modal) {
        const id = modal.dataset.idRadiologi;
        if (id) return data.filter(function (d) { return String(d.id) === String(id); });
        const judul = modal.querySelector('[class$="-modal-head"] span');
        if (!judul) return [];
        return data.filter(function (d) { return mengandungTanggal(judul.textContent, d.tglRad); });
    }

    function tempelKuning() {
        // Jendela hasil di halaman riwayat
        document.querySelectorAll('.obr-modal, .kj-modal').forEach(function (modal) {
            const isi = modal.querySelector('[class$="-modal-body"]');
            if (!isi || isi.querySelector('.notif-rad-diubah')) return;
            const cocok = cariUntukModal(modal);
            if (!cocok.length) return;
            isi.insertBefore(kotakKuning(cocok[0].jam), isi.firstChild);
        });

        // Tab Radiologi di halaman kunjungan
        const rd = document.querySelector('#tab-radiologi .rd-card');
        if (rd && !rd.querySelector('.notif-rad-diubah')) {
            const cocok = dataKunjungan();
            if (cocok.length) rd.insertBefore(kotakKuning(cocok[0].jam), rd.firstChild);
        }
    }

    // ---------- Lencana "Diperbarui" ----------
    function buatLencana(judul) {
        const l = document.createElement('span');
        l.className = 'notif-rad-lencana';
        l.textContent = 'Diperbarui';
        l.title = judul;
        l.style.cssText = 'margin-left:6px;padding:1px 6px;border-radius:10px;background:#c8161d;'
            + 'color:#fff;font-size:10px;font-weight:600;vertical-align:middle;white-space:nowrap';
        return l;
    }

    function tempelLencana() {
        // Baris Radiologi di halaman riwayat
        document.querySelectorAll(SELEKTOR_BARIS).forEach(function (baris) {
            if (baris.dataset.notifRad || baris.closest('.obr-modal, .kj-modal, aside, nav, .sidebar, #sidebar')) return;
            const cocok = barisRadiologi(baris);
            if (!cocok.length) return;
            const sel = Array.from(baris.querySelectorAll('td, a, span')).find(function (x) {
                return /radiologi/i.test(x.textContent) && x.children.length === 0;
            });
            if (!sel) return;
            baris.dataset.notifRad = '1';
            sel.appendChild(buatLencana('Diubah ' + cocok[0].jam));
        });

        // Tab/tombol Radiologi di halaman kunjungan
        document.querySelectorAll(SELEKTOR_TAB).forEach(function (el) {
            if (el.dataset.notifRad) return;
            const tab = tabRadiologi(el);
            if (!tab || tab !== el) return;
            const cocok = dataKunjungan();
            if (!cocok.length) return;
            el.dataset.notifRad = '1';
            el.appendChild(buatLencana('Diubah ' + cocok[0].jam));
        });
    }

    function tempel() { tempelKuning(); tempelLencana(); }
    tempel();
    let jadwal = null;
    new MutationObserver(function () {
        clearTimeout(jadwal);
        jadwal = setTimeout(tempel, 80);
    }).observe(document.body, { childList: true, subtree: true });

    // ---------- Kotak merah di kanan atas ----------
    let dibaca = [];
    try { dibaca = JSON.parse(localStorage.getItem('notifRadDibaca')) || []; } catch (e) {}

    const baru = data.filter(function (d) { return d.poli && !dibaca.includes(d.kunci); });
    if (!baru.length) return;

    const box = document.createElement('div');
    box.id = 'notifRadBox';
    box.style.cssText = 'position:fixed;top:80px;right:20px;z-index:10001;max-width:340px;max-height:60vh;overflow:auto;'
        + 'padding:14px 18px;border-radius:8px;background:#c8161d;color:#fff;font-size:13px;line-height:1.5;'
        + 'box-shadow:0 6px 24px rgba(0,0,0,.3)';

    const judulBox = document.createElement('strong');
    judulBox.textContent = 'Hasil radiologi diperbarui (' + baru.length + ')';
    box.appendChild(judulBox);

    baru.forEach(function (d) {
        const baris = document.createElement('div');
        baris.textContent = d.teks + ' - diubah ' + d.jam;
        box.appendChild(baris);
    });

    const tutup = document.createElement('button');
    tutup.type = 'button';
    tutup.textContent = 'Sudah dibaca';
    tutup.style.cssText = 'margin-top:8px;padding:4px 10px;border:0;border-radius:4px;background:#fff;color:#c8161d;cursor:pointer';
    tutup.onclick = function () {
        try {
            localStorage.setItem('notifRadDibaca', JSON.stringify(dibaca.concat(baru.map(function (d) { return d.kunci; }))));
        } catch (e) {}
        box.remove();
    };
    box.appendChild(tutup);
    document.body.appendChild(box);
})();
</script>
@endif