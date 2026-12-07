<style>
    /* ----- Form Radiologi: Data Pasien ----- */
    #viewForm .rf-field label { flex: 0 0 140px; }
    #viewForm .rf-field input { background: #fff; }

    /* ----- Nomor permintaan otomatis (terkunci) ----- */
    #viewForm .rf-item input[readonly] { background: #f5f5f5; color: #555; cursor: not-allowed; }

    /* ----- Validasi ----- */
    #viewForm .rf-error-box { outline: 1px solid #e00000; outline-offset: 4px; border-radius: 4px; }
    #viewForm .rf-msg-error { margin: 6px 0 0; font-size: 11px; color: #e00000; }

    /* ----- Daftar file (thumbnail) ----- */
    #viewForm .rf-drop.ada-file { text-align: left; cursor: default; padding: 20px 22px; }
    #viewForm .rf-drop.ada-file:hover { border-color: #bbb; background: transparent; }
    #viewForm .rf-thumbs { display: flex; flex-wrap: wrap; gap: 18px; }
    #viewForm .rf-thumb { position: relative; width: 106px; }
    #viewForm .rf-thumb-img {
        display: flex; align-items: center; justify-content: center;
        width: 106px; height: 103px; overflow: hidden;
        background: #f1f1f1; border: 1px solid #ddd; border-radius: 2px;
    }
    #viewForm .rf-thumb-img img { width: 100%; height: 100%; object-fit: cover; }
    #viewForm .rf-thumb-img i { font-size: 38px; color: #b81d24; }
    #viewForm .rf-thumb-nama {
        display: block; margin-top: 6px; overflow: hidden;
        font-size: 13px; color: #3d6db5; text-decoration: none;
        white-space: nowrap; text-overflow: ellipsis;
    }
    #viewForm .rf-thumb-nama:hover { text-decoration: underline; }
    #viewForm .rf-thumb-hapus {
        position: absolute; top: 3px; right: 3px; width: 20px; height: 20px;
        border: 0; border-radius: 50%; background: rgba(0, 0, 0, .6);
        color: #fff; font-size: 14px; line-height: 1; cursor: pointer;
    }
    #viewForm .rf-thumb-hapus:hover { background: #e00000; }

    /* ----- Modal Unggah (disamakan dengan desain Radiologi 6) ----- */
    .rf-um-box {
        width: 100%; max-width: 560px; overflow: hidden;
        background: #fff; border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, .25);
    }
    .rf-um-box .dp-header { padding: 10px 16px; border-radius: 12px 12px 0 0; background: #b81d24; }
    .rf-um-box .dp-header h3 { font-size: 15px; font-weight: 600; }
    .rf-um-box .dp-close { font-size: 26px; }
    .rf-um-body { padding: 18px 18px 22px; min-height: 250px; display: flex; flex-direction: column; }
    .rf-um-body label.rf-um-label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 400; color: #111; }
    .rf-um-pilih { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; }
    .rf-um-pill {
        padding: 5px 34px; border: 0; border-radius: 999px;
        background: #d9d4d4; color: #111; font-family: inherit; font-size: 13px; font-weight: 500; cursor: pointer;
    }
    .rf-um-pill:hover { background: #cbc5c5; }
    .rf-um-namafile { font-size: 13px; color: #222; word-break: break-all; }
    .rf-um-body input[type="text"] {
        width: 100%; height: 32px; padding: 0 10px; box-sizing: border-box;
        border: 1px solid #ccc; border-radius: 4px; font-family: inherit; font-size: 13px; outline: none;
    }
    .rf-um-body input[type="text"]:focus { border-color: #e00000; }
    .rf-um-aksi { margin-top: auto; text-align: center; padding-top: 20px; }
    .rf-um-upload {
        padding: 6px 12px; border: 0; border-radius: 3px; background: #e00000;
        color: #fff; font-family: inherit; font-size: 13px; font-weight: 500; cursor: pointer;
    }
    .rf-um-upload:hover { background: #b81d24; }

    /* ----- Toast & tombol nonaktif ----- */
    .rf-toast {
        position: fixed; left: 50%; bottom: 28px; z-index: 10000;
        transform: translateX(-50%); padding: 10px 20px; border-radius: 6px;
        background: #222; color: #fff; font-size: 13px; box-shadow: 0 4px 16px rgba(0, 0, 0, .3);
    }
    .rf-toast.sukses { background: #1f8a3b; }
    .rf-toast.gagal { background: #b81d24; }
    #viewForm .rf-btn:disabled { opacity: .6; cursor: not-allowed; }

    @media (max-width: 768px) {
        .rf-um-body { padding: 20px; }
    }
</style>

<div id="viewRiwayat" style="display:none">

    <button type="button" class="rp-back" id="rkBtnKembali" title="Kembali ke daftar pasien">
        <i class="fa-solid fa-arrow-left"></i>
    </button>

    <div class="panel">

        <div class="rk-box">
            <div class="rk-title">Data Pasien</div>
            <div class="rk-pasien">
                <div class="rk-field"><label for="rk-no-rm">No RM</label><input type="text" id="rk-no-rm" readonly></div>
                <div class="rk-field"><label for="rk-ttl">Tempat, Tgl Lahir</label><input type="text" id="rk-ttl" readonly></div>
                <div class="rk-field"><label for="rk-nama">Nama</label><input type="text" id="rk-nama" readonly></div>
                <div class="rk-field"><label for="rk-umur">Umur</label><input type="text" id="rk-umur" readonly></div>
                <div class="rk-field"><label for="rk-jk">Jenis Kelamin</label><input type="text" id="rk-jk" readonly></div>
                <div class="rk-field"><label for="rk-hp">No Hp</label><input type="text" id="rk-hp" readonly></div>
            </div>
        </div>

        <div class="rk-box">
            <div class="rk-title">Riwayat Kunjungan</div>
            <div class="rk-body">
                <table class="rk-table">
                    <thead>
                        <tr>
                            <th class="rk-col-no">No</th>
                            <th class="rk-col-tgl">Tgl. Kunjungan</th>
                            <th>Asal Rujukan</th>
                        </tr>
                    </thead>
                    <tbody id="rkBody"></tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<div id="viewForm" style="display:none">

    <button type="button" class="rp-back" id="rfBtnKembali" title="Kembali ke riwayat kunjungan">
        <i class="fa-solid fa-arrow-left"></i>
    </button>

    <div class="rf-box">
        <div class="rf-box-title">Data Pasien</div>
        <div class="rf-pasien">
            <div class="rf-field"><label for="r-no-rm">No RM</label><input type="text" id="r-no-rm" readonly></div>
            <div class="rf-field"><label for="r-ttl">Tempat, Tgl Lahir</label><input type="text" id="r-ttl" readonly></div>
            <div class="rf-field"><label for="r-nama">Nama</label><input type="text" id="r-nama" readonly></div>
            <div class="rf-field"><label for="r-umur">Umur</label><input type="text" id="r-umur" readonly></div>
            <div class="rf-field"><label for="r-jk">Jenis Kelamin</label><input type="text" id="r-jk" readonly></div>
            <div class="rf-field"><label for="r-hp">No Hp</label><input type="text" id="r-hp" readonly></div>
        </div>
    </div>

    <div class="rf-box">
        <div class="rf-box-title">Form Radiologi</div>

        <div class="rf-stepper" id="rfStepper" data-step="1">
            <button type="button" class="rf-step" data-goto="1">
                <span class="rf-step-num">1</span>
                <span class="rf-step-text">Permintaan Pemeriksaan</span>
            </button>
            <div class="rf-step-line"></div>
            <button type="button" class="rf-step" data-goto="2">
                <span class="rf-step-num">2</span>
                <span class="rf-step-text">Hasil Pemeriksaan</span>
            </button>
        </div>

        <div class="rf-inner" id="rfStep1">

            <div class="rf-group-title">Ceklist Periksa Radiologi<span class="rf-req">*</span></div>
            <div id="rfGrupCeklist">
                <div class="rf-checks">
                    <label class="rf-check"><input type="checkbox" name="ceklist" value="Foto Thoraks"> Foto Thoraks</label>
                    <label class="rf-check"><input type="checkbox" name="ceklist" value="MRI"> MRI</label>
                    <label class="rf-check"><input type="checkbox" name="ceklist" value="USG Abdomen"> USG Abdomen</label>
                    <label class="rf-check"><input type="checkbox" name="ceklist" value="Rontgen"> Rontgen</label>
                    <label class="rf-check"><input type="checkbox" name="ceklist" value="CT Scan"> CT Scan</label>
                    <label class="rf-check rf-check-lainnya">
                        <input type="checkbox" id="rfLainnyaCek"> Lainnya
                        <input type="text" id="rfLainnyaTeks" placeholder="(tuliskan)" disabled>
                    </label>
                </div>
            </div>

            <div class="rf-group-title">Jenis Pemeriksaan<span class="rf-req">*</span></div>
            <div id="rfGrupJenis">
                <div class="rf-checks">
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Cranium"> Cranium</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Ekstremitas atas"> Ekstremitas atas</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Gigi geligi"> Gigi geligi</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Ekstremitas bawah"> Ekstremitas bawah</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Vertebra"> Vertebra</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Kontras saluran cerna"> Kontras saluran cerna</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Badan"> Badan</label>
                    <label class="rf-check"><input type="checkbox" name="jenis" value="Kontras saluran kencing"> Kontras saluran kencing</label>
                </div>
            </div>

            <div class="rf-cols">
                <div>
                    <div class="rf-item">
                        <label for="rfNomor">Nomor Permintaan<span class="rf-req">*</span></label>
                        <input type="text" id="rfNomor" autocomplete="off">
                    </div>
                    <div class="rf-item">
                        <label for="rfTanggal">Waktu Permintaan<span class="rf-req">*</span></label>
                        <div class="rf-pair">
                            <input type="date" id="rfTanggal">
                            <input type="time" id="rfJam">
                        </div>
                    </div>
                    <div class="rf-item">
                        <label for="rfDokter">Dokter Pengirim<span class="rf-req">*</span></label>
                        <input type="text" id="rfDokter" autocomplete="off">
                    </div>
                </div>

                <div>
                    <div class="rf-item">
                        <label>Prioritas Pemeriksaan<span class="rf-req">*</span></label>
                        <div class="rf-radios" id="rfGrupPrioritas">
                            <label class="rf-radio"><input type="radio" name="rfPrioritas" value="Cito"> Cito</label>
                            <label class="rf-radio"><input type="radio" name="rfPrioritas" value="Non-Cito"> Non-Cito</label>
                        </div>
                    </div>
                    <div class="rf-item">
                        <label for="rfDiagnosis">Diagnosis Masuk<span class="rf-req">*</span></label>
                        <input type="text" id="rfDiagnosis" placeholder="Tuliskan diagnosis..." autocomplete="off">
                    </div>
                    <div class="rf-item">
                        <label>Status Alergi<span class="rf-req">*</span></label>
                        <div class="rf-radios" id="rfGrupAlergi">
                            <label class="rf-check"><input type="checkbox" name="rfAlergi" value="Ya"> Ya</label>
                            <label class="rf-check"><input type="checkbox" name="rfAlergi" value="Tidak"> Tidak</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rf-actions">
                <button type="button" class="rf-btn rf-btn-primary" id="rfBtnLanjut">
                    Lanjut <i class="fa-solid fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <div class="rf-inner" id="rfStep2" style="display:none">

            <div class="rf-group-title">Scan Hasil<span class="rf-req">*</span></div>
            <div class="rf-upload">
                <div class="rf-upload-bar">
                    <div class="rf-upload-tools">
                        <button type="button" class="rf-tool" id="rfToolTambah" title="Unggah file"><i class="fa-solid fa-circle-plus"></i></button>
                        <button type="button" class="rf-tool" id="rfToolFolder" title="Pilih beberapa file sekaligus"><i class="fa-solid fa-folder-plus"></i></button>
                    </div>
                    <div class="rf-upload-info">Maximum file size: 10 MB, maximum number of files: 20</div>
                </div>

                <div class="rf-drop" id="rfDrop">
                    <div id="rfDropKosong">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <p>Klik untuk mengunggah gambar</p>
                    </div>
                    <div class="rf-thumbs" id="rfThumbs"></div>
                </div>
                <input type="file" id="rfFileBanyak" accept="image/*,.pdf" multiple hidden>
            </div>

            <div class="rf-group-title" style="margin-top:18px">Interpretasi Radiologi<span class="rf-req">*</span></div>
            <textarea class="rf-textarea" id="rfInterpretasi" placeholder="Masukkan hasil pemeriksaan radiologi di sini"></textarea>

            <div class="rf-actions rf-actions-between">
                <button type="button" class="rf-btn rf-btn-ghost" id="rfBtnSebelumnya">Sebelumnya</button>
                <button type="button" class="rf-btn rf-btn-primary" id="rfBtnSimpan">Simpan</button>
            </div>
        </div>
    </div>
</div>

<div class="dp-overlay" id="rfUnggahModal">
    <div class="rf-um-box">
        <div class="dp-header">
            <h3>Unggah</h3>
            <button type="button" class="dp-close" id="rfUmTutup">&times;</button>
        </div>
        <div class="rf-um-body">
            <label class="rf-um-label">Attachment</label>
            <div class="rf-um-pilih">
                <button type="button" class="rf-um-pill" id="rfUmPilih">Pilih File</button>
                <span class="rf-um-namafile" id="rfUmNamaFile"></span>
                <input type="file" id="rfUmFile" accept="image/*,.pdf" hidden>
            </div>

            <label class="rf-um-label" for="rfUmSimpanSebagai">Save as</label>
            <input type="text" id="rfUmSimpanSebagai" autocomplete="off">

            <div class="rf-um-aksi">
                <button type="button" class="rf-um-upload" id="rfUmUpload">Upload this file</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const $ = (id) => document.getElementById(id);

    const MAKS_UKURAN = 10 * 1024 * 1024; // 10 MB
    const MAKS_FILE = 20;
    // Diisi dari index (window.RADIOLOGI_URL_SIMPAN / RADIOLOGI_CSRF). Kosong => mode demo.
    const ambilUrlSimpan = function () { return window.RADIOLOGI_URL_SIMPAN || null; };
    const ambilCsrf = function () { return window.RADIOLOGI_CSRF || ''; };

    const stepper = $('rfStepper');
    const step1 = $('rfStep1');
    const step2 = $('rfStep2');
    const lainnyaCek = $('rfLainnyaCek');
    const lainnyaTeks = $('rfLainnyaTeks');
    const drop = $('rfDrop');
    const thumbs = $('rfThumbs');
    const dropKosong = $('rfDropKosong');
    const modal = $('rfUnggahModal');

    let berkas = []; // { file, nama, url, gambar }

    // Pasien mandiri: Dokter Pengirim & Diagnosis Masuk tidak wajib (otomatis "-")
    let pasienMandiri = false;
    function aturWajibMandiri(mandiri) {
        pasienMandiri = mandiri;
        ['rfDokter', 'rfDiagnosis'].forEach(function (id) {
            const bintang = document.querySelector('label[for="' + id + '"] .rf-req');
            if (bintang) bintang.style.display = mandiri ? 'none' : '';
        });
    }

    // ---------- Util ----------
    function toast(pesan, jenis) {
        const el = document.createElement('div');
        el.className = 'rf-toast ' + (jenis || '');
        el.textContent = pesan;
        document.body.appendChild(el);
        setTimeout(function () { el.remove(); }, 3200);
    }

    function pad(n) { return String(n).padStart(2, '0'); }

    function tandaiError(elId, aktif) {
        $(elId).classList.toggle('rf-error-box', aktif);
    }

    function nilaiDicentang(name) {
        return Array.from(step1.querySelectorAll('input[name="' + name + '"]:checked')).map(function (el) { return el.value; });
    }

    // ---------- Nomor permintaan otomatis (pasien mandiri) ----------
    // Format: RAD-YYYYMMDD-001, lanjut dari nomor tertinggi hari ini.
    // Nomor yang sudah dikeluarkan diingat per kunjungan, jadi tidak ganti-ganti
    // saat form yang sama dibuka ulang, dan tidak kembar antar pasien.
    const nomorDikeluarkan = {};

    function nomorBerikutnya(kunci) {
        if (nomorDikeluarkan[kunci]) return nomorDikeluarkan[kunci];

        const awalan = 'RAD-' + String(window.RADIOLOGI_HARI_INI || '').replace(/-/g, '') + '-';
        let maks = 0;
        const terpakai = {}; // semua nomor yang sudah ada (mandiri maupun rujukan, format apa pun)

        function cek(no) {
            no = String(no || '');
            if (!no) return;
            terpakai[no] = true;
            if (no.indexOf(awalan) !== 0) return;
            const n = parseInt(no.slice(awalan.length), 10);
            if (n > maks) maks = n;
        }

        document.querySelectorAll('.row-pasien').forEach(function (row) {
            let d;
            try { d = JSON.parse(row.getAttribute('data-pasien')); } catch (e) { return; }
            (d.riwayat || []).forEach(function (r) {
                cek(r.nomor_permintaan);
                if (r.hasil) cek(r.hasil.nomor_permintaan);
            });
        });
        Object.keys(nomorDikeluarkan).forEach(function (k) { cek(nomorDikeluarkan[k]); });

        // Naikkan terus sampai benar-benar belum dipakai nomor mana pun (termasuk nomor rujukan)
        let baru;
        do {
            maks++;
            baru = awalan + String(maks).padStart(3, '0');
        } while (terpakai[baru]);

        nomorDikeluarkan[kunci] = baru;
        return baru;
    }

    // ---------- Stepper ----------
    function keLangkah(n) {
        stepper.dataset.step = String(n);
        step1.style.display = n === 1 ? '' : 'none';
        step2.style.display = n === 2 ? '' : 'none';
    }

    // ---------- Validasi langkah 1 ----------
    function validasiLangkah1() {
        const lainnyaAda = lainnyaCek.checked && lainnyaTeks.value.trim() !== '';
        const okCeklist = nilaiDicentang('ceklist').length > 0 || lainnyaAda;
        const okJenis = nilaiDicentang('jenis').length > 0;

        tandaiError('rfGrupCeklist', !okCeklist);
        tandaiError('rfGrupJenis', !okJenis);

        if (lainnyaCek.checked && !lainnyaAda && nilaiDicentang('ceklist').length === 0) {
            toast('Tuliskan pemeriksaan pada kolom "Lainnya".', 'gagal');
            lainnyaTeks.focus();
            return false;
        }
        if (!okCeklist || !okJenis) {
            toast('Lengkapi Ceklist Periksa Radiologi dan Jenis Pemeriksaan.', 'gagal');
            return false;
        }

        // Pasien mandiri: Dokter Pengirim & Diagnosis Masuk yang kosong diisi "-"
        if (pasienMandiri) {
            if ($('rfDokter').value.trim() === '') $('rfDokter').value = '-';
            if ($('rfDiagnosis').value.trim() === '') $('rfDiagnosis').value = '-';
        }

        // Isian permintaan wajib diisi (kecuali Dokter Pengirim & Diagnosis Masuk untuk pasien mandiri)
        const wajib = [
            ['rfNomor', 'Nomor Permintaan', $('rfNomor').value.trim() !== ''],
            ['rfTanggal', 'Tanggal Permintaan', $('rfTanggal').value !== ''],
            ['rfJam', 'Jam Permintaan', $('rfJam').value !== ''],
            ['rfDokter', 'Dokter Pengirim', pasienMandiri || $('rfDokter').value.trim() !== ''],
            ['rfGrupPrioritas', 'Prioritas Pemeriksaan', !!step1.querySelector('input[name="rfPrioritas"]:checked')],
            ['rfDiagnosis', 'Diagnosis Masuk', pasienMandiri || $('rfDiagnosis').value.trim() !== ''],
            ['rfGrupAlergi', 'Status Alergi', !!step1.querySelector('input[name="rfAlergi"]:checked')]
        ];

        const kurang = [];
        wajib.forEach(function (w) {
            tandaiError(w[0], !w[2]);
            if (!w[2]) kurang.push(w[1]);
        });

        if (kurang.length) {
            toast('Lengkapi: ' + kurang.join(', ') + '.', 'gagal');
            return false;
        }
        return true;
    }

    // ---------- Daftar file ----------
    function gambarFile() {
        thumbs.innerHTML = '';
        berkas.forEach(function (b, i) {
            const item = document.createElement('div');
            item.className = 'rf-thumb';

            const kotak = document.createElement('div');
            kotak.className = 'rf-thumb-img';
            if (b.gambar) {
                const img = document.createElement('img');
                img.src = b.url;
                img.alt = b.nama;
                kotak.appendChild(img);
            } else {
                kotak.innerHTML = '<i class="fa-solid fa-file-pdf"></i>';
            }

            const nama = document.createElement('a');
            nama.className = 'rf-thumb-nama';
            nama.href = b.url;
            nama.target = '_blank';
            nama.rel = 'noopener';
            nama.title = b.nama;
            nama.textContent = b.nama;

            const hapus = document.createElement('button');
            hapus.type = 'button';
            hapus.className = 'rf-thumb-hapus';
            hapus.title = 'Hapus';
            hapus.innerHTML = '&times;';
            hapus.addEventListener('click', function (e) {
                e.stopPropagation();
                URL.revokeObjectURL(b.url);
                berkas.splice(i, 1);
                gambarFile();
            });

            item.appendChild(kotak);
            item.appendChild(nama);
            item.appendChild(hapus);
            thumbs.appendChild(item);
        });

        const ada = berkas.length > 0;
        drop.classList.toggle('ada-file', ada);
        dropKosong.style.display = ada ? 'none' : '';
    }

    function kosongkanFile() {
        berkas.forEach(function (b) { URL.revokeObjectURL(b.url); });
        berkas = [];
        gambarFile();
    }

    // Mengembalikan true bila file berhasil ditambahkan
    function tambahFile(file, namaTampil) {
        const gambar = file.type.indexOf('image/') === 0;
        const pdf = file.type === 'application/pdf';
        if (!gambar && !pdf) {
            toast('"' + file.name + '" bukan gambar/PDF.', 'gagal');
            return false;
        }
        if (file.size > MAKS_UKURAN) {
            toast('"' + file.name + '" melebihi 10 MB.', 'gagal');
            return false;
        }
        if (berkas.length >= MAKS_FILE) {
            toast('Maksimal ' + MAKS_FILE + ' file.', 'gagal');
            return false;
        }
        berkas.push({
            file: file,
            nama: (namaTampil && namaTampil.trim()) ? namaTampil.trim() : file.name,
            url: URL.createObjectURL(file),
            gambar: gambar
        });
        gambarFile();
        tandaiError('rfDrop', false);
        return true;
    }

    // ---------- Modal Unggah ----------
    function bukaModal() {
        $('rfUmFile').value = '';
        $('rfUmNamaFile').textContent = '';
        $('rfUmSimpanSebagai').value = '';
        modal.classList.add('show');
    }
    function tutupModal() { modal.classList.remove('show'); }

    $('rfUmPilih').addEventListener('click', function () { $('rfUmFile').click(); });

    $('rfUmFile').addEventListener('change', function () {
        const f = this.files[0];
        $('rfUmNamaFile').textContent = f ? f.name : '';
        if (f && !$('rfUmSimpanSebagai').value) {
            $('rfUmSimpanSebagai').value = f.name.replace(/\.[^.]+$/, '');
        }
    });

    $('rfUmUpload').addEventListener('click', function () {
        const f = $('rfUmFile').files[0];
        if (!f) { toast('Pilih file terlebih dahulu.', 'gagal'); return; }
        if (tambahFile(f, $('rfUmSimpanSebagai').value)) tutupModal();
    });

    $('rfUmTutup').addEventListener('click', tutupModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) tutupModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupModal(); });

    // ---------- Tombol & dropzone ----------
    $('rfToolTambah').addEventListener('click', bukaModal);
    $('rfToolFolder').addEventListener('click', function () { $('rfFileBanyak').click(); });

    $('rfFileBanyak').addEventListener('change', function () {
        Array.from(this.files).forEach(function (f) { tambahFile(f); });
        this.value = '';
    });

    drop.addEventListener('click', function () {
        if (berkas.length === 0) bukaModal();
    });

    ['dragenter', 'dragover'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('drag'); });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
        drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('drag'); });
    });
    drop.addEventListener('drop', function (e) {
        Array.from(e.dataTransfer.files).forEach(function (f) { tambahFile(f); });
    });

    // ---------- Isian langkah 1 ----------
    lainnyaCek.addEventListener('change', function () {
        lainnyaTeks.disabled = !lainnyaCek.checked;
        if (lainnyaCek.checked) lainnyaTeks.focus(); else lainnyaTeks.value = '';
    });

    // Status Alergi: hanya boleh satu pilihan (Ya / Tidak)
    step1.querySelectorAll('input[name="rfAlergi"]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (cb.checked) {
                step1.querySelectorAll('input[name="rfAlergi"]').forEach(function (lain) {
                    if (lain !== cb) lain.checked = false;
                });
            }
        });
    });

    // Hilangkan tanda error begitu pengguna memilih
    step1.querySelectorAll('input[name="ceklist"], #rfLainnyaCek').forEach(function (el) {
        el.addEventListener('change', function () { tandaiError('rfGrupCeklist', false); });
    });
    step1.querySelectorAll('input[name="jenis"]').forEach(function (el) {
        el.addEventListener('change', function () { tandaiError('rfGrupJenis', false); });
    });
    ['rfNomor', 'rfTanggal', 'rfJam', 'rfDokter', 'rfDiagnosis'].forEach(function (id) {
        $(id).addEventListener('input', function () { tandaiError(id, false); });
    });
    step1.querySelectorAll('input[name="rfPrioritas"]').forEach(function (el) {
        el.addEventListener('change', function () { tandaiError('rfGrupPrioritas', false); });
    });
    step1.querySelectorAll('input[name="rfAlergi"]').forEach(function (el) {
        el.addEventListener('change', function () { tandaiError('rfGrupAlergi', false); });
    });
    $('rfInterpretasi').addEventListener('input', function () { tandaiError('rfInterpretasi', false); });

    // ---------- Navigasi ----------
    stepper.querySelectorAll('[data-goto]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const tujuan = parseInt(btn.dataset.goto, 10);
            if (tujuan === 2 && !validasiLangkah1()) return;
            keLangkah(tujuan);
        });
    });
    $('rfBtnLanjut').addEventListener('click', function () {
        if (validasiLangkah1()) keLangkah(2);
    });
    $('rfBtnSebelumnya').addEventListener('click', function () { keLangkah(1); });

    // ---------- Reset (dipanggil index saat salah satu riwayat diklik) ----------
    window.rfReset = function () {
        keLangkah(1);
        kosongkanFile();
        tutupModal();

        step1.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(function (el) { el.checked = false; });
        lainnyaTeks.disabled = true;
        lainnyaTeks.value = '';
        ['rfGrupCeklist', 'rfGrupJenis', 'rfNomor', 'rfTanggal', 'rfJam', 'rfDokter',
         'rfGrupPrioritas', 'rfDiagnosis', 'rfGrupAlergi', 'rfDrop', 'rfInterpretasi'
        ].forEach(function (id) { tandaiError(id, false); });

        const sekarang = new Date();
        aturWajibMandiri(false);
        $('rfNomor').value = '';
        $('rfNomor').readOnly = false;
        $('rfTanggal').value = sekarang.getFullYear() + '-' + pad(sekarang.getMonth() + 1) + '-' + pad(sekarang.getDate());
        $('rfJam').value = pad(sekarang.getHours()) + ':' + pad(sekarang.getMinutes());
        $('rfDokter').value = '';
        $('rfDiagnosis').value = '';
        $('rfInterpretasi').value = '';
        $('rfBtnSimpan').disabled = false;
    };

    // ---------- Isi otomatis (dipanggil index setelah rfReset) ----------
    // Pasien MANDIRI (tanpa rujukan): Nomor Permintaan dibuat otomatis berurutan
    //   (RAD-YYYYMMDD-001, -002, ...), isian lain dibiarkan kosong (diisi petugas).
    // Pasien RUJUKAN poli: ceklist, dokter pengirim, nomor permintaan,
    //   diagnosis masuk, dan status alergi terisi sendiri dari rujukan.
    window.rfIsi = function (r) {
        if (!r) return;

        // ----- Pasien mandiri -----
        if (!r.rujukan) {
            aturWajibMandiri(true);
            const kunci = $('r-no-rm').value + '|' + (r.id_pendaftaran || r.tgl);
            // Bila server mengirim nomor_permintaan, nomor dari server yang dipakai
            $('rfNomor').value = r.nomor_permintaan || nomorBerikutnya(kunci);
            $('rfNomor').readOnly = true;
            // Tidak ada dokter pengirim / diagnosis dari rujukan => "-" (boleh diubah)
            $('rfDokter').value = '-';
            $('rfDiagnosis').value = '-';
            return;
        }

        // ----- Pasien rujukan: nomor dari rujukan, terkunci -----
        aturWajibMandiri(false);
        const kunciRujukan = $('r-no-rm').value + '|' + (r.id_pendaftaran || r.tgl);
        $('rfNomor').value = r.nomor_permintaan || nomorBerikutnya(kunciRujukan);
        $('rfNomor').readOnly = true;

        const pilihan = Array.from(step1.querySelectorAll('input[name="ceklist"]'));
        const lainnya = [];

        (r.ceklist || []).forEach(function (v) {
            const cb = pilihan.find(function (c) { return c.value === v; });
            if (cb) cb.checked = true; else lainnya.push(v);
        });

        if (lainnya.length) {
            lainnyaCek.checked = true;
            lainnyaTeks.disabled = false;
            lainnyaTeks.value = lainnya.join(', ');
        }

        if (r.dokter_pengirim && r.dokter_pengirim !== '-') $('rfDokter').value = r.dokter_pengirim;
        if (r.diagnosis_masuk) $('rfDiagnosis').value = r.diagnosis_masuk;

        if (r.status_alergi) {
            const cb = step1.querySelector('input[name="rfAlergi"][value="' + r.status_alergi + '"]');
            if (cb) cb.checked = true;
        }
    };

    // ---------- Simpan ----------
    $('rfBtnSimpan').addEventListener('click', async function () {
        if (!validasiLangkah1()) { keLangkah(1); return; }

        // Hasil wajib lengkap: scan hasil DAN interpretasi
        const adaScan = berkas.length > 0;
        const adaInterpretasi = $('rfInterpretasi').value.trim() !== '';
        tandaiError('rfDrop', !adaScan);
        tandaiError('rfInterpretasi', !adaInterpretasi);

        if (!adaScan || !adaInterpretasi) {
            const kurang = [];
            if (!adaScan) kurang.push('Scan Hasil');
            if (!adaInterpretasi) kurang.push('Interpretasi Radiologi');
            toast('Hasil belum lengkap: ' + kurang.join(' dan ') + ' wajib diisi.', 'gagal');
            return;
        }

        const ceklist = nilaiDicentang('ceklist');
        if (lainnyaCek.checked && lainnyaTeks.value.trim() !== '') {
            ceklist.push('Lainnya: ' + lainnyaTeks.value.trim());
        }

        const fd = new FormData();
        fd.append('no_rm', $('r-no-rm').value);
        fd.append('id_pendaftaran', window.RADIOLOGI_ID_PENDAFTARAN || '');
        ceklist.forEach(function (v) { fd.append('ceklist[]', v); });
        nilaiDicentang('jenis').forEach(function (v) { fd.append('jenis[]', v); });
        fd.append('nomor_permintaan', $('rfNomor').value.trim());
        fd.append('tanggal', $('rfTanggal').value);
        fd.append('jam', $('rfJam').value);
        fd.append('dokter_pengirim', $('rfDokter').value.trim());
        fd.append('diagnosis_masuk', $('rfDiagnosis').value.trim());
        const prioritas = step1.querySelector('input[name="rfPrioritas"]:checked');
        fd.append('prioritas', prioritas ? prioritas.value : '');
        const alergi = step1.querySelector('input[name="rfAlergi"]:checked');
        fd.append('status_alergi', alergi ? alergi.value : '');
        fd.append('interpretasi', $('rfInterpretasi').value.trim());
        berkas.forEach(function (b) {
            fd.append('scan[]', b.file);
            fd.append('nama[]', b.nama);
        });

        const URL_SIMPAN = ambilUrlSimpan();

        // Mode demo: route simpan belum dibuat
        if (!URL_SIMPAN) {
            console.log('Data radiologi (demo):', Object.fromEntries(
                Array.from(fd.entries()).map(function (p) { return [p[0], p[1] instanceof File ? p[1].name : p[1]]; })
            ));
            toast('Tersimpan (mode demo, route radiologi.store belum dibuat).', 'sukses');
            $('rfBtnKembali').click();
            return;
        }

        this.disabled = true;
        try {
            const res = await fetch(URL_SIMPAN, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': ambilCsrf(), 'Accept': 'application/json' },
                body: fd
            });
            const json = await res.json().catch(function () { return {}; });

            if (!res.ok) {
                let pesan = json.errors ? Object.values(json.errors)[0][0] : json.message;
                if (!pesan) {
                    pesan = res.status === 413 ? 'File terlalu besar untuk server.'
                          : res.status === 419 ? 'Sesi habis, muat ulang halaman.'
                          : res.status === 403 ? 'Anda tidak punya hak akses.'
                          : 'Gagal menyimpan (kode ' + res.status + ').';
                }
                throw new Error(pesan);
            }

            toast(json.message || 'Hasil radiologi tersimpan.', 'sukses');

            // Hasil langsung ditampilkan (walaupun masih di hari yang sama)
            if (json.baris && typeof window.rkSetelahSimpan === 'function') {
                window.rkSetelahSimpan(json.baris);
            } else {
                $('rfBtnKembali').click();
            }
        } catch (err) {
            toast(err.message || 'Gagal menyimpan.', 'gagal');
            this.disabled = false;
        }
    });
})();
</script>