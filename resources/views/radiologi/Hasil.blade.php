<style>
    /* ----- Hasil Radiologi ----- */
    #viewHasil .hs-ttl { display: flex; flex: 1 1 auto; min-width: 0; gap: 6px; }
    #viewHasil .hs-ttl #hs-tempat { flex: 0 0 35%; }
    #viewHasil .hs-wrap { padding: 12px; border: 1px solid #ddd; border-radius: 6px; background: #fff; }
    #viewHasil .hs-wrap .rf-box { margin-bottom: 10px; }
    #viewHasil .hs-wrap .rf-box:last-child { margin-bottom: 0; }
    #viewHasil .hs-ringkas { display: grid; grid-template-columns: 1fr 1fr; gap: 0 40px; padding: 10px 14px; }
    #viewHasil .hs-baris { display: grid; grid-template-columns: 130px 14px 1fr; padding: 4px 0; font-size: 12px; color: #222; }
    #viewHasil .hs-isi { padding: 10px 12px; }
    #viewHasil .hs-thumbs { padding: 0; }
    #viewHasil .hs-thumb { cursor: pointer; }
    #viewHasil .hs-thumb-bawah { display: flex; align-items: center; gap: 6px; margin-top: 4px; }
    #viewHasil .hs-thumb-bawah .hs-thumb-nama { flex: 1 1 auto; min-width: 0; margin: 0; }
    #viewHasil .hs-mata { border: 1px solid #ddd; border-radius: 3px; background: #fff; color: #555; font-size: 11px; cursor: pointer; }
    #viewHasil .hs-interpretasi { background: #e6e3e3; border: 0; }
    #viewHasil .hs-aksi { display: flex; justify-content: flex-end; margin-top: 10px; }

    /* ----- Pratinjau scan ----- */
    #hsPratinjau .hs-pv-box { width: 100%; max-width: 760px; overflow: hidden; background: #fff; border-radius: 12px; }
    #hsPratinjau .hs-pv-isi { padding: 14px; text-align: center; font-size: 13px; color: #555; }
    #hsPratinjau img { max-width: 100%; max-height: 70vh; }
    #hsPratinjau iframe { width: 100%; height: 70vh; border: 0; }

    @media (max-width: 768px) {
        #viewHasil .hs-ringkas { grid-template-columns: 1fr; }
    }
</style>

<div id="viewHasil" style="display:none">

    <button type="button" class="rp-back" id="hsBtnKembali" title="Kembali ke riwayat kunjungan">
        <i class="fa-solid fa-arrow-left"></i>
    </button>

    <div class="rf-box">
        <div class="rf-box-title">Data Pasien</div>
        <div class="rf-pasien">
            <div class="rf-field"><label for="hs-no-rm">No RM</label><input type="text" id="hs-no-rm" readonly></div>
            <div class="rf-field">
                <label for="hs-tempat">Tempat, Tgl Lahir</label>
                <div class="hs-ttl"><input type="text" id="hs-tempat" readonly><input type="text" id="hs-tgl" readonly></div>
            </div>
            <div class="rf-field"><label for="hs-nama">Nama</label><input type="text" id="hs-nama" readonly></div>
            <div class="rf-field"><label for="hs-umur">Umur</label><input type="text" id="hs-umur" readonly></div>
            <div class="rf-field"><label for="hs-jk">Jenis Kelamin</label><input type="text" id="hs-jk" readonly></div>
            <div class="rf-field"><label for="hs-hp">No Hp</label><input type="text" id="hs-hp" readonly></div>
        </div>
    </div>

    <div class="hs-wrap">
        <div class="hs-kosong" id="hsKosong" style="display:none">
            Belum ada hasil radiologi untuk kunjungan ini.
        </div>

        <div id="hsIsi">
            <div class="rf-box">
                <div class="rf-box-title">Ringkasan Pemeriksaan</div>
                <div class="hs-ringkas">
                    <div>
                        <div class="hs-baris"><span>Pemeriksaan</span><span>:</span><span id="hsCeklist"></span></div>
                        <div class="hs-baris"><span>Nomor Permintaan</span><span>:</span><span id="hsNomor"></span></div>
                        <div class="hs-baris"><span>Waktu Pemeriksaan</span><span>:</span><span id="hsWaktu"></span></div>
                    </div>
                    <div>
                        <div class="hs-baris"><span>Dokter Pengirim</span><span>:</span><span id="hsDokter"></span></div>
                        <div class="hs-baris"><span>Prioritas</span><span>:</span><span id="hsPrioritas"></span></div>
                        <div class="hs-baris"><span>Diagnosis Masuk</span><span>:</span><span id="hsDiagnosis"></span></div>
                    </div>
                </div>
            </div>

            <div class="rf-box">
                <div class="rf-box-title">Hasil Scan</div>
                <div class="hs-isi"><div class="hs-thumbs" id="hsScan"></div></div>
            </div>

            <div class="rf-box">
                <div class="rf-box-title">Interpretasi</div>
                <div class="hs-isi"><div class="hs-interpretasi" id="hsInterpretasi"></div></div>
            </div>

            <div class="hs-aksi">
                <button type="button" class="rf-btn rf-btn-primary" id="hsBtnEdit">
                    <i class="fa-solid fa-pen"></i> Edit Hasil
                </button>
            </div>
        </div>
    </div>
</div>

<div class="dp-overlay" id="hsPratinjau">
    <div class="hs-pv-box">
        <div class="dp-header">
            <h3 id="hsPvJudul">Hasil Scan</h3>
            <button type="button" class="dp-close" id="hsPvTutup">&times;</button>
        </div>
        <div class="hs-pv-isi" id="hsPvIsi"></div>
    </div>
</div>

<script>
(function () {
    const $ = (id) => document.getElementById(id);
    const val = (v) => (v === null || v === undefined || v === '') ? '-' : v;
    const formatTanggal = function (t) {
        const b = String(t || '').substring(0, 10).split('-');
        return b.length === 3 ? b[2] + '-' + b[1] + '-' + b[0] : '-';
    };

    const modal = $('hsPratinjau');
    const tutup = function () { modal.classList.remove('show'); $('hsPvIsi').innerHTML = ''; };

    function pratinjau(s) {
        $('hsPvJudul').textContent = val(s.nama);
        const isi = $('hsPvIsi');
        isi.innerHTML = '';
        if (s.url) {
            const el = document.createElement(s.tipe === 'pdf' ? 'iframe' : 'img');
            el.src = s.url;
            isi.appendChild(el);
        } else {
            isi.textContent = 'File scan belum tersedia.';
        }
        modal.classList.add('show');
    }

    $('hsPvTutup').addEventListener('click', tutup);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutup(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); });

    // r = satu baris riwayat: { tgl, asal, hasil: {...} }
    window.hsRender = function (r) {
        const h = r.hasil;
        $('hsKosong').style.display = h ? 'none' : '';
        $('hsIsi').style.display = h ? '' : 'none';
        if (!h) return;

        // Tombol Edit hanya untuk hasil yang sudah terisi
        const terisi = h.interpretasi || (h.scan || []).length;
        $('hsBtnEdit').style.display = (r.id_pendaftaran && terisi) ? '' : 'none';
        $('hsBtnEdit').onclick = function () { window.rfEdit(r); };

        $('hsCeklist').textContent = val((h.ceklist || []).join(', '));
        $('hsNomor').textContent = val(h.nomor_permintaan);
        $('hsWaktu').textContent = formatTanggal(h.tanggal || r.tgl) + (h.jam ? '   ' + h.jam : '');
        $('hsDokter').textContent = val(h.dokter_pengirim);
        $('hsPrioritas').textContent = val(h.prioritas);
        $('hsDiagnosis').textContent = val(h.diagnosis_masuk);
        $('hsInterpretasi').textContent = val(h.interpretasi);

        const wadah = $('hsScan');
        wadah.innerHTML = '';
        const scan = Array.isArray(h.scan) ? h.scan : [];
        if (!scan.length) {
            wadah.textContent = 'Tidak ada file scan.';
            return;
        }

        scan.forEach(function (s) {
            const item = document.createElement('div');
            item.className = 'hs-thumb';
            item.innerHTML = '<div class="hs-thumb-img"></div>'
                + '<div class="hs-thumb-bawah"><span class="hs-thumb-nama"></span>'
                + '<button type="button" class="hs-mata" title="Lihat"><i class="fa-solid fa-eye"></i></button></div>';

            const kotak = item.querySelector('.hs-thumb-img');
            if (s.url && s.tipe !== 'pdf') {
                const img = document.createElement('img');
                img.src = s.url;
                img.alt = val(s.nama);
                kotak.appendChild(img);
            } else {
                kotak.innerHTML = '<i class="fa-solid ' + (s.tipe === 'pdf' ? 'fa-file-pdf' : 'fa-image') + '"></i>';
            }

            const nama = item.querySelector('.hs-thumb-nama');
            nama.textContent = nama.title = val(s.nama);
            item.addEventListener('click', function () { pratinjau(s); });
            wadah.appendChild(item);
        });
    };
})();
</script>

<script>
// Fitur Edit Hasil Radiologi (hanya dipakai di menu Radiologi)
(function () {
    const $ = (id) => document.getElementById(id);
    const renderAsli = window.hsRender;
    const resetAsli = window.rfReset;
    let urlAsli = null;
    let sesi = 0;

    // Setiap form direset, kembali ke mode simpan biasa
    window.rfReset = function () {
        sesi++;
        if (urlAsli !== null) window.RADIOLOGI_URL_SIMPAN = urlAsli;
        resetAsli();
        $('rfBtnSimpan').textContent = 'Simpan';
    };

    // Tampilkan tombol Edit setelah hasil dirender
    window.hsRender = function (r) {
        renderAsli(r);

        let btn = $('hsBtnEdit');
        if (!btn) {
            const wadah = document.createElement('div');
            wadah.style.cssText = 'display:flex;justify-content:flex-end;margin-top:10px';
            wadah.innerHTML = '<button type="button" class="rf-btn rf-btn-primary" id="hsBtnEdit">Edit Hasil</button>';
            $('hsIsi').appendChild(wadah);
            btn = $('hsBtnEdit');
        }

        const h = r.hasil;
        const terisi = h && (h.interpretasi || (h.scan || []).length);
        btn.style.display = (r.id_pendaftaran && terisi) ? '' : 'none';
        btn.onclick = function () { bukaEdit(r); };
    };

    async function bukaEdit(r) {
        const h = r.hasil;
        window.rfReset();
        const sesiIni = sesi;

        window.RADIOLOGI_ID_PENDAFTARAN = r.id_pendaftaran;
        urlAsli = window.RADIOLOGI_URL_SIMPAN;
        window.RADIOLOGI_URL_SIMPAN = urlAsli ? urlAsli + '?edit=1' : null;

        // Isi form dengan data lama
        window.rfIsi(Object.assign({}, h, { rujukan: true }));
        const centang = function (nama, nilai) {
            const el = document.querySelector('#rfStep1 input[name="' + nama + '"][value="' + nilai + '"]');
            if (el) el.checked = true;
        };
        (h.jenis || []).forEach(function (v) { centang('jenis', v); });
        centang('rfPrioritas', h.prioritas);
        $('rfDokter').value = h.dokter_pengirim || '-';
        $('rfDiagnosis').value = h.diagnosis_masuk || '';
        $('rfTanggal').value = h.tanggal || '';
        $('rfJam').value = h.jam || '';
        $('rfInterpretasi').value = h.interpretasi || '';

        $('viewHasil').style.display = 'none';
        $('viewForm').style.display = '';
        history.replaceState({ tampil: 'form' }, '', '#form');
        window.scrollTo(0, 0);

        // Muat scan lama ke daftar file (bisa dihapus atau ditambah)
        const simpan = $('rfBtnSimpan');
        simpan.disabled = true;
        simpan.textContent = 'Memuat scan...';
        try {
            for (const s of (h.scan || [])) {
                if (!s.url) continue;
                const res = await fetch(s.url, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('Scan gagal dimuat');
                const blob = await res.blob();
                if (sesiIni !== sesi) return;

                const dt = new DataTransfer();
                dt.items.add(new File([blob], s.nama, { type: blob.type }));
                $('rfDrop').dispatchEvent(new DragEvent('drop', { dataTransfer: dt, cancelable: true }));
            }
        } catch (e) {
            alert('Scan lama gagal dimuat. Unggah ulang semua file scan sebelum menyimpan.');
        }
        if (sesiIni !== sesi) return;
        simpan.disabled = false;
        simpan.textContent = 'Simpan Perubahan';
    }
})();
</script>