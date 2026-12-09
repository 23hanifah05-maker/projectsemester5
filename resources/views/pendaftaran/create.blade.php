@extends('layouts.app')

@section('title', 'Input Data Pendaftaran - Klinik Utama Merah Putih')
@section('header-icon')
@section('header-title', 'Pendaftaran')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-input.css') }}">
    <link rel="stylesheet" href="{{ asset('css/general-consent.css') }}">
@endsection

@section('content')
<div class="panel">

    @if ($errors->any())
        <div class="form-alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $noRmOtomatis = $noRmBaru ?? old('no_rm', '000001');
        $tglOtomatis = date('Y-m-d');
    @endphp

    <form method="POST"
          action="{{ route('pendaftaran.store') }}"
          id="formPendaftaran"
          autocomplete="off">
        @csrf

        <div class="title-underline">Input Data</div>

        <div class="box">
            <div class="top-grid">
                <div class="field">
                    <label for="tgl_registrasi_tampil">Tgl Registrasi</label>
                    <input type="text" id="tgl_registrasi_tampil"
                           value="{{ date('d-m-Y') }}" readonly>
                    <input type="hidden" name="tgl_registrasi"
                           value="{{ $tglOtomatis }}">
                </div>

                <div class="field">
                    <label for="poli">Poli</label>
                    <select name="poli" id="poli" required>
                        <option value="">-- Pilih Poli --</option>
                        <option value="saraf" {{ old('poli') == 'saraf' ? 'selected' : '' }}>Poli Saraf</option>
                        <option value="obgyn" {{ old('poli') == 'obgyn' ? 'selected' : '' }}>Poli Obgyn</option>
                        <option value="jantung" {{ old('poli') == 'jantung' ? 'selected' : '' }}>Poli Jantung</option>
                        <option value="jiwa" {{ old('poli') == 'jiwa' ? 'selected' : '' }}>Poli Jiwa</option>
                        <option value="radiologi" {{ old('poli') == 'radiologi' ? 'selected' : '' }}>Radiologi</option>
                    </select>
                </div>

                <div class="field">
                    <label for="no_rm">No RM</label>
                    <input type="text" name="no_rm" id="no_rm"
                           value="{{ $noRmOtomatis }}"
                           maxlength="6" pattern="[0-9]{6}"
                           inputmode="numeric" readonly>
                </div>

                <div class="field">
                    <label for="dokter">Dokter</label>
                    <input type="text" name="dokter" id="dokter"
                           value="{{ old('dokter') }}"
                           readonly required>
                </div>
            </div>
        </div>

        <div class="box">
            <div class="box-title">Identitas Pasien</div>

            <div class="cols">
                <div class="col-left">

                    <div class="row">
                        <label for="no_rekam_medis">No. Rekam Medis</label>
                        <input type="text" name="no_rekam_medis"
                               id="no_rekam_medis"
                               value="{{ $noRmOtomatis }}"
                               maxlength="6" pattern="[0-9]{6}"
                               inputmode="numeric" readonly>
                    </div>

                    <div class="row">
                        <label for="nama_pasien">Nama Lengkap</label>
                        <input type="text" name="nama_pasien"
                               id="nama_pasien"
                               value="{{ old('nama_pasien') }}"
                               placeholder="Masukkan nama"
                               maxlength="100" required>
                    </div>

                    <div class="row">
                        <label for="nik">NIK</label>
                        <input type="text" name="nik" id="nik"
                               value="{{ old('nik') }}"
                               placeholder="16 digit NIK"
                               inputmode="numeric" maxlength="16"
                               minlength="16" pattern="[0-9]{16}" required
                               title="NIK harus 16 angka"
                               oninput="batasiAngka(this,16,'nikError','NIK harus 16 digit angka.',true)">
                        <small class="err" id="nikError"></small>
                        <small id="nikDobel" role="alert"
                               style="display:none;grid-column:2;color:#b91c1c;background:#fee2e2;border:1px solid #fca5a5;border-radius:6px;padding:6px 10px;margin-top:4px;"></small>
                    </div>

                    <div class="row">
                        <label>Tempat/Tgl Lahir</label>
                        <div class="split-2">
                            <input type="text" name="tempat_lahir"
                                   value="{{ old('tempat_lahir') }}"
                                   placeholder="Tempat lahir"
                                   maxlength="50" required>
                            <input type="date" name="tgl_lahir" id="tgl_lahir"
                                   value="{{ old('tgl_lahir') }}" required>
                        </div>
                    </div>

                    <div class="row">
                        <label>Umur</label>
                        <div class="umur-group">
                            <input type="number" name="umur_tahun" id="umur_tahun"
                                   value="{{ old('umur_tahun') }}"
                                   placeholder="Tahun" min="0" readonly>
                            <input type="number" name="umur_bulan" id="umur_bulan"
                                   value="{{ old('umur_bulan') }}"
                                   placeholder="Bulan" min="0" max="11" readonly>
                            <input type="number" name="umur_hari" id="umur_hari"
                                   value="{{ old('umur_hari') }}"
                                   placeholder="Hari" min="0" max="30" readonly>
                        </div>
                    </div>

                    <div class="row">
                        <label for="jenis_kelamin">Jenis Kelamin</label>
                        <select name="jenis_kelamin" id="jenis_kelamin" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="0" {{ old('jenis_kelamin') === '0' ? 'selected' : '' }}>Tidak diketahui</option>
                            <option value="1" {{ old('jenis_kelamin') === '1' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="2" {{ old('jenis_kelamin') === '2' ? 'selected' : '' }}>Perempuan</option>
                            <option value="3" {{ old('jenis_kelamin') === '3' ? 'selected' : '' }}>Tidak dapat ditentukan</option>
                            <option value="4" {{ old('jenis_kelamin') === '4' ? 'selected' : '' }}>Tidak mengisi</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="agama">Agama</label>
                        <select name="agama" id="agama" required>
                            <option value="">-- Pilih Agama --</option>
                            <option value="1" {{ old('agama') === '1' ? 'selected' : '' }}>Islam</option>
                            <option value="2" {{ old('agama') === '2' ? 'selected' : '' }}>Kristen (Protestan)</option>
                            <option value="3" {{ old('agama') === '3' ? 'selected' : '' }}>Katolik</option>
                            <option value="4" {{ old('agama') === '4' ? 'selected' : '' }}>Hindu</option>
                            <option value="5" {{ old('agama') === '5' ? 'selected' : '' }}>Buddha</option>
                            <option value="6" {{ old('agama') === '6' ? 'selected' : '' }}>Konghucu</option>
                            <option value="7" {{ old('agama') === '7' ? 'selected' : '' }}>Penghayat</option>
                            <option value="8" {{ old('agama') === '8' ? 'selected' : '' }}>Lain-lain</option>
                        </select>
                        <input type="text" name="agama_lainnya" id="agama_lainnya"
                               value="{{ old('agama_lainnya') }}"
                               placeholder="Tuliskan agama"
                               maxlength="100"
                               @if (old('agama') !== '8') style="display:none;" @endif>
                    </div>

                    <div class="row">
                        <label for="pendidikan">Pendidikan</label>
                        <select name="pendidikan" id="pendidikan" required>
                            <option value="">-- Pilih Pendidikan --</option>
                            <option value="0" {{ old('pendidikan') === '0' ? 'selected' : '' }}>Tidak sekolah</option>
                            <option value="1" {{ old('pendidikan') === '1' ? 'selected' : '' }}>SD</option>
                            <option value="2" {{ old('pendidikan') === '2' ? 'selected' : '' }}>SLTP sederajat</option>
                            <option value="3" {{ old('pendidikan') === '3' ? 'selected' : '' }}>SLTA sederajat</option>
                            <option value="4" {{ old('pendidikan') === '4' ? 'selected' : '' }}>D1-D3 sederajat</option>
                            <option value="5" {{ old('pendidikan') === '5' ? 'selected' : '' }}>D4</option>
                            <option value="6" {{ old('pendidikan') === '6' ? 'selected' : '' }}>S1</option>
                            <option value="7" {{ old('pendidikan') === '7' ? 'selected' : '' }}>S2</option>
                            <option value="8" {{ old('pendidikan') === '8' ? 'selected' : '' }}>S3</option>
                        </select>
                    </div>

                    <div class="row pekerjaan-row">
                        <label for="pekerjaan">Pekerjaan</label>
                        <select name="pekerjaan" id="pekerjaan" required>
                            <option value="">-- Pilih Pekerjaan --</option>
                            <option value="0" {{ old('pekerjaan') === '0' ? 'selected' : '' }}>Tidak bekerja</option>
                            <option value="1" {{ old('pekerjaan') === '1' ? 'selected' : '' }}>PNS</option>
                            <option value="2" {{ old('pekerjaan') === '2' ? 'selected' : '' }}>TNI/POLRI</option>
                            <option value="3" {{ old('pekerjaan') === '3' ? 'selected' : '' }}>BUMN</option>
                            <option value="4" {{ old('pekerjaan') === '4' ? 'selected' : '' }}>Pegawai Swasta/Wirausaha</option>
                            <option value="5" {{ old('pekerjaan') === '5' ? 'selected' : '' }}>Lain-lain</option>
                        </select>
                        <input type="text" name="pekerjaan_lainnya"
                               id="pekerjaan_lainnya"
                               value="{{ old('pekerjaan_lainnya') }}"
                               placeholder="Tuliskan pekerjaan"
                               maxlength="100"
                               @if (old('pekerjaan') !== '5') style="display:none;" @endif>
                    </div>

                    <div class="row">
                        <label for="no_hp">No HP</label>
                        <input type="text" name="no_hp" id="no_hp"
                               value="{{ old('no_hp', '+62') }}"
                               inputmode="numeric" maxlength="15" required
                               oninput="formatHp(this,'noHpError')">
                        <small class="err" id="noHpError"></small>
                    </div>

                    <div class="row">
                        <label>Suku</label>
                        <div class="pair-suku">
                            <input type="text" name="suku" id="suku"
                                   value="{{ old('suku') }}"
                                   placeholder="Suku" maxlength="30" required
                                   oninput="cekHurufSaja(this,'sukuError')">
                            <label for="bangsa">Bangsa</label>
                            <input type="text" name="bangsa" id="bangsa"
                                   value="{{ old('bangsa', 'Indonesia') }}"
                                   maxlength="30" required>
                        </div>
                        <small class="err" id="sukuError"></small>
                    </div>

                    <div class="row">
                        <label for="bahasa">Bahasa</label>
                        <select name="bahasa" id="bahasa" required>
                            <option value="">-- Pilih Bahasa --</option>
                            <option value="indonesia" {{ old('bahasa', 'indonesia') == 'indonesia' ? 'selected' : '' }}>Indonesia</option>
                            <option value="jawa" {{ old('bahasa') == 'jawa' ? 'selected' : '' }}>Jawa</option>
                            <option value="lainnya" {{ old('bahasa') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>
                </div>

                <div class="col-right">

                    {{-- ALAMAT: urutan Alamat Lengkap, RT/RW, Provinsi, Kabupaten/Kota,
                         Kecamatan, Kelurahan/Desa, Kode Pos, Negara.
                         Field "alamat" digabung dari alamat lengkap + RT + RW saat disimpan. --}}
                    <input type="hidden" name="alamat" id="alamat" value="{{ old('alamat') }}">

                    <div class="row top">
                        <label for="alamat_detail">Alamat Lengkap</label>
                        <textarea name="alamat_detail" id="alamat_detail"
                                  placeholder="Nama jalan, dusun, nomor rumah"
                                  required>{{ old('alamat_detail') }}</textarea>
                    </div>

                    <div class="row">
                        <label for="rt">RT</label>
                        <div class="pair-suku">
                            <input type="text" name="rt" id="rt"
                                   value="{{ old('rt') }}"
                                   placeholder="RT" maxlength="3"
                                   inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                            <label for="rw">RW</label>
                            <input type="text" name="rw" id="rw"
                                   value="{{ old('rw') }}"
                                   placeholder="RW" maxlength="3"
                                   inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                        </div>
                    </div>

                    <div class="row">
                        <label for="provinsi">Provinsi</label>
                        <select name="provinsi" id="provinsi"
                                data-terpilih="{{ old('provinsi', 'JAWA TIMUR') }}" required>
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="kabupaten">Kabupaten/Kota</label>
                        <select name="kabupaten" id="kabupaten"
                                data-terpilih="{{ old('kabupaten', 'KABUPATEN NGAWI') }}" required>
                            <option value="">-- Pilih Provinsi dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="kecamatan">Kecamatan</label>
                        <select name="kecamatan" id="kecamatan"
                                data-terpilih="{{ old('kecamatan') }}" required>
                            <option value="">-- Pilih Kabupaten/Kota dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="kelurahan">Kelurahan/Desa</label>
                        <select name="kelurahan" id="kelurahan"
                                data-terpilih="{{ old('kelurahan') }}" required>
                            <option value="">-- Pilih Kecamatan dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="kode_pos">Kode Pos</label>
                        <input type="text" name="kode_pos" id="kode_pos"
                               value="{{ old('kode_pos') }}"
                               placeholder="Kode pos"
                               inputmode="numeric" maxlength="5"
                               pattern="[0-9]{5}" required
                               oninput="batasiAngka(this,5,'kodePosError','Kode pos harus 5 digit angka.')">
                        <small class="err" id="kodePosError"></small>
                    </div>

                    <div class="row">
                        <label for="negara">Negara</label>
                        <input type="text" name="negara" id="negara"
                               value="{{ old('negara', 'Indonesia') }}"
                               placeholder="Negara" maxlength="100" required>
                    </div>

                    <div class="row">
                        <label for="pembayaran">Pembayaran</label>
                        <select name="pembayaran" id="pembayaran" required>
                            <option value="">-- Pilih Pembayaran --</option>
                            <option value="bpjs" {{ old('pembayaran') == 'bpjs' ? 'selected' : '' }}>BPJS</option>
                            <option value="umum" {{ old('pembayaran') == 'umum' ? 'selected' : '' }}>Umum</option>
                            <option value="asuransi" {{ old('pembayaran') == 'asuransi' ? 'selected' : '' }}>Asuransi swasta</option>
                        </select>
                    </div>

                    {{-- No. BPJS: hanya tampil jika pembayaran = BPJS --}}
                    <div class="row" id="row_no_bpjs"
                         @if (old('pembayaran') !== 'bpjs') style="display:none;" @endif>
                        <label for="no_bpjs">No. BPJS</label>
                        <input type="text"
                               name="nomor_bpjs"
                               id="no_bpjs"
                               value="{{ old('nomor_bpjs') }}"
                               inputmode="numeric"
                               maxlength="13"
                               oninput="batasiAngka(this, 13, 'noBpjsError', 'Nomor BPJS hanya boleh angka, maksimal 13 digit.')">
                        <small class="err" id="noBpjsError"></small>
                    </div>
                </div>
            </div>
        </div>

        <div class="box">
            <div class="box-title">Penanggung Jawab</div>
            <div class="cols">

                <div class="col-left">
                    <div class="row">
                        <label for="pj_nama">Nama</label>
                        <input type="text" name="pj_nama" id="pj_nama"
                               value="{{ old('pj_nama') }}"
                               placeholder="Nama penanggung jawab"
                               maxlength="100" required>
                    </div>

                    <div class="row">
                        <label for="pj_jenis_kelamin">Jenis Kelamin</label>
                        <select name="pj_jenis_kelamin" id="pj_jenis_kelamin" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="0" {{ old('pj_jenis_kelamin') === '0' ? 'selected' : '' }}>Tidak diketahui</option>
                            <option value="1" {{ old('pj_jenis_kelamin') === '1' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="2" {{ old('pj_jenis_kelamin') === '2' ? 'selected' : '' }}>Perempuan</option>
                            <option value="3" {{ old('pj_jenis_kelamin') === '3' ? 'selected' : '' }}>Tidak dapat ditentukan</option>
                            <option value="4" {{ old('pj_jenis_kelamin') === '4' ? 'selected' : '' }}>Tidak mengisi</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_hubungan">Hubungan</label>
                        <select name="pj_hubungan" id="pj_hubungan" required>
                            <option value="">-- Pilih Hubungan --</option>
                            <option value="ayah" {{ old('pj_hubungan') == 'ayah' ? 'selected' : '' }}>Ayah</option>
                            <option value="ibu" {{ old('pj_hubungan') == 'ibu' ? 'selected' : '' }}>Ibu</option>
                            <option value="suami" {{ old('pj_hubungan') == 'suami' ? 'selected' : '' }}>Suami</option>
                            <option value="istri" {{ old('pj_hubungan') == 'istri' ? 'selected' : '' }}>Istri</option>
                            <option value="anak" {{ old('pj_hubungan') == 'anak' ? 'selected' : '' }}>Anak</option>
                            <option value="saudara" {{ old('pj_hubungan') == 'saudara' ? 'selected' : '' }}>Saudara</option>
                            <option value="lainnya" {{ old('pj_hubungan') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_no_hp">No HP</label>
                        <input type="text" name="pj_no_hp" id="pj_no_hp"
                               value="{{ old('pj_no_hp', '+62') }}"
                               inputmode="numeric" maxlength="15" required
                               oninput="formatHp(this,'pjNoHpError')">
                        <small class="err" id="pjNoHpError"></small>
                    </div>

                    {{-- Alamat PJ disimpan dalam satu kolom teks "pj_alamat" (digabung saat submit).
                         Urutan sama dengan alamat pasien. --}}
                    <input type="hidden" name="pj_alamat" id="pj_alamat" value="{{ old('pj_alamat') }}">

                    <div class="row">
                        <label></label>
                        <label style="display:flex;align-items:center;gap:8px;font-weight:normal;cursor:pointer;">
                            <input type="checkbox" id="pj_alamat_sama"
                                   style="width:auto;height:auto;">
                            Sama dengan alamat pasien
                        </label>
                    </div>

                    <div class="row top">
                        <label for="pj_alamat_detail">Alamat Lengkap</label>
                        <textarea name="pj_alamat_detail" id="pj_alamat_detail"
                                  placeholder="Nama jalan, dusun, nomor rumah"
                                  required>{{ old('pj_alamat_detail') }}</textarea>
                    </div>
                </div>

                <div class="col-right">

                    <div class="row">
                        <label for="pj_rt">RT</label>
                        <div class="pair-suku">
                            <input type="text" name="pj_rt" id="pj_rt"
                                   value="{{ old('pj_rt') }}"
                                   placeholder="RT" maxlength="3"
                                   inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                            <label for="pj_rw">RW</label>
                            <input type="text" name="pj_rw" id="pj_rw"
                                   value="{{ old('pj_rw') }}"
                                   placeholder="RW" maxlength="3"
                                   inputmode="numeric"
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)">
                        </div>
                    </div>

                    <div class="row">
                        <label for="pj_provinsi">Provinsi</label>
                        <select name="pj_provinsi" id="pj_provinsi"
                                data-terpilih="{{ old('pj_provinsi', 'JAWA TIMUR') }}" required>
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_kabupaten">Kabupaten/Kota</label>
                        <select name="pj_kabupaten" id="pj_kabupaten"
                                data-terpilih="{{ old('pj_kabupaten', 'KABUPATEN NGAWI') }}" required>
                            <option value="">-- Pilih Provinsi dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_kecamatan">Kecamatan</label>
                        <select name="pj_kecamatan" id="pj_kecamatan"
                                data-terpilih="{{ old('pj_kecamatan') }}" required>
                            <option value="">-- Pilih Kabupaten/Kota dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_kelurahan">Kelurahan/Desa</label>
                        <select name="pj_kelurahan" id="pj_kelurahan"
                                data-terpilih="{{ old('pj_kelurahan') }}" required>
                            <option value="">-- Pilih Kecamatan dahulu --</option>
                        </select>
                    </div>

                    <div class="row">
                        <label for="pj_kode_pos">Kode Pos</label>
                        <input type="text" name="pj_kode_pos" id="pj_kode_pos"
                               value="{{ old('pj_kode_pos') }}"
                               placeholder="Kode pos"
                               inputmode="numeric" maxlength="5"
                               pattern="[0-9]{5}" required
                               oninput="batasiAngka(this,5,'pjKodePosError','Kode pos harus 5 digit angka.')">
                        <small class="err" id="pjKodePosError"></small>
                    </div>

                    <div class="row">
                        <label for="pj_negara">Negara</label>
                        <input type="text" name="pj_negara" id="pj_negara"
                               value="{{ old('pj_negara', 'Indonesia') }}"
                               placeholder="Negara" maxlength="100" required>
                    </div>
                </div>
            </div>
        </div>

        {{-- TOMBOL DAN DATA GENERAL CONSENT --}}
        <div class="form-actions">
            <button type="button"
                    class="btn-consent"
                    id="btnConsent"
                    onclick="bukaConsentDariPendaftaran()">
                General Consent
            </button>

            <input type="hidden" name="general_consent" id="general_consent" value="0">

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

            <div class="form-actions-right">
                <button type="submit" class="btn-simpan">Simpan</button>
                <button type="reset" class="btn-reset">↺ Reset</button>
            </div>
        </div>
    </form>
</div>

{{-- Modal General Consent --}}
@include('pendaftaran.partials.general-consent')

<script>
/* =========================================================
   UTILITAS INPUT PENDAFTARAN
   ========================================================= */

function batasiAngka(input, maks, errorId, pesan, wajibPenuh = false) {
    const error = document.getElementById(errorId);
    const adaNonAngka = /[^0-9]/.test(input.value);

    input.value = input.value.replace(/[^0-9]/g, '').slice(0, maks);

    const kurang = wajibPenuh &&
        input.value.length > 0 &&
        input.value.length < maks;

    if (adaNonAngka || kurang) {
        if (error) {
            error.textContent = pesan;
            error.style.display = 'block';
        }
        input.style.borderColor = 'red';
    } else {
        if (error) error.style.display = 'none';
        input.style.borderColor = '';
    }
}

function formatHp(input, errorId) {
    const error = document.getElementById(errorId);
    let sisa = input.value.startsWith('+62')
        ? input.value.slice(3)
        : input.value;

    const adaNonAngka = /[^0-9]/.test(sisa);
    let digit = sisa.replace(/[^0-9]/g, '').replace(/^0+/, '');

    if (digit.startsWith('62')) digit = digit.slice(2);

    input.value = '+62' + digit.slice(0, 10);

    if (adaNonAngka) {
        if (error) {
            error.textContent = 'No HP hanya boleh angka.';
            error.style.display = 'block';
        }
        input.style.borderColor = 'red';
    } else {
        if (error) error.style.display = 'none';
        input.style.borderColor = '';
    }
}

function cekHurufSaja(input, errorId) {
    const error = document.getElementById(errorId);

    if (/[^a-zA-Z\s]/.test(input.value)) {
        input.value = input.value.replace(/[^a-zA-Z\s]/g, '');
        if (error) {
            error.textContent = 'Suku hanya boleh berisi huruf.';
            error.style.display = 'block';
        }
        input.style.borderColor = 'red';
    } else {
        if (error) error.style.display = 'none';
        input.style.borderColor = '';
    }
}

function aturInputLainnya(selectId, inputId, kode) {
    const select = document.getElementById(selectId);
    const input = document.getElementById(inputId);

    if (!select || !input) return;

    function perbarui() {
        const tampil = select.value === kode;
        input.style.display = tampil ? '' : 'none';
        input.required = tampil;

        if (!tampil) input.value = '';
    }

    select.addEventListener('change', perbarui);
    perbarui();
}

/* Tampilkan No. BPJS hanya jika pembayaran = BPJS */
function aturNoBpjs() {
    const pembayaran = document.getElementById('pembayaran');
    const baris = document.getElementById('row_no_bpjs');
    const input = document.getElementById('no_bpjs');
    const error = document.getElementById('noBpjsError');

    if (!pembayaran || !baris || !input) return;

    function perbarui() {
        const tampil = pembayaran.value === 'bpjs';
        baris.style.display = tampil ? '' : 'none';
        input.required = tampil;

        if (!tampil) {
            input.value = '';
            input.style.borderColor = '';
            if (error) error.style.display = 'none';
        }
    }

    pembayaran.addEventListener('change', perbarui);
    perbarui();
}

function hitungUmur() {
    const tanggal = document.getElementById('tgl_lahir');
    const val = tanggal.value;

    if (!val) {
        ['umur_tahun', 'umur_bulan', 'umur_hari'].forEach(id => {
            document.getElementById(id).value = '';
        });
        tanggal.setCustomValidity('');
        return;
    }

    const lahir = new Date(val + 'T00:00:00');
    const now = new Date();

    if (lahir > now) {
        tanggal.setCustomValidity('Tanggal lahir tidak boleh di masa depan.');
        return;
    }

    tanggal.setCustomValidity('');

    let th = now.getFullYear() - lahir.getFullYear();
    let bl = now.getMonth() - lahir.getMonth();
    let hr = now.getDate() - lahir.getDate();

    if (hr < 0) {
        bl--;
        hr += new Date(now.getFullYear(), now.getMonth(), 0).getDate();
    }

    if (bl < 0) {
        th--;
        bl += 12;
    }

    document.getElementById('umur_tahun').value = th;
    document.getElementById('umur_bulan').value = bl;
    document.getElementById('umur_hari').value = Math.min(hr, 30);
}

/* Gabungkan alamat lengkap, RT, dan RW menjadi satu teks untuk kolom "alamat" */
function gabungAlamat() {
    const detail = document.getElementById('alamat_detail').value.trim();
    const rt = document.getElementById('rt').value.trim();
    const rw = document.getElementById('rw').value.trim();

    const bagian = [detail];
    if (rt) bagian.push('RT ' + rt);
    if (rw) bagian.push('RW ' + rw);

    return bagian.filter(Boolean).join(', ');
}

/* Gabungkan seluruh alamat penanggung jawab menjadi satu teks untuk kolom "pj_alamat" */
function gabungAlamatPj() {
    const nilai = id => (document.getElementById(id)?.value || '').trim();

    const bagian = [nilai('pj_alamat_detail')];
    if (nilai('pj_rt')) bagian.push('RT ' + nilai('pj_rt'));
    if (nilai('pj_rw')) bagian.push('RW ' + nilai('pj_rw'));

    return bagian.concat([
        nilai('pj_kelurahan'),
        nilai('pj_kecamatan'),
        nilai('pj_kabupaten'),
        nilai('pj_provinsi'),
        nilai('pj_kode_pos'),
        nilai('pj_negara')
    ]).filter(Boolean).join(', ');
}

/* =========================================================
   BUKA MODAL GENERAL CONSENT DENGAN DATA PASIEN
   Fungsi bukaConsent() disediakan oleh partial.
   ========================================================= */

function bukaConsentDariPendaftaran() {
    const form = document.getElementById('formPendaftaran');

    if (!form) {
        alert('Form pendaftaran tidak ditemukan.');
        return;
    }

    const ambil = nama => {
        const field = form.elements.namedItem(nama);
        return field ? String(field.value || '').trim() : '';
    };

    const norm = ambil('no_rm');

    if (!/^[0-9]{6}$/.test(norm)) {
        alert('Nomor RM harus tersedia dan terdiri dari 6 digit angka.');
        return;
    }

    if (typeof window.bukaConsent !== 'function') {
        alert('Fungsi bukaConsent belum ditemukan. Periksa JavaScript di file partial general-consent.blade.php.');
        return;
    }

    const tanggalLahir = ambil('tgl_lahir');
    const tempatLahir = ambil('tempat_lahir');

    const ttl = [
        tempatLahir,
        tanggalLahir ? tanggalLahir.split('-').reverse().join('-') : ''
    ].filter(Boolean).join(', ');

    const jkValue = ambil('jenis_kelamin');

    const dataPasien = {
        norm: norm,
        nama: ambil('nama_pasien'),
        ttl: ttl,
        tempat_lahir: tempatLahir,
        tgl_lahir: tanggalLahir,
        umur: ambil('umur_tahun')
            ? ambil('umur_tahun') + ' Tahun'
            : '',
        jk: jkValue === '1'
            ? 'Laki-laki'
            : jkValue === '2'
                ? 'Perempuan'
                : '',
        hp: ambil('no_hp')
    };

    window.bukaConsent(dataPasien);
}

/* =========================================================
   CEK NIK DOBEL
   ========================================================= */

let nikSudahTerdaftar = false;
let pesanNikDobel = '';

function tampilNikDobel(pesan) {
    const input = document.getElementById('nik');
    const kotak = document.getElementById('nikDobel');

    nikSudahTerdaftar = pesan !== '';
    pesanNikDobel = pesan;
    kotak.textContent = pesan;
    kotak.style.display = pesan ? 'block' : 'none';
    if (pesan) input.style.borderColor = 'red';
}

async function cekNikDobel() {
    const input = document.getElementById('nik');
    const nik = input.value;

    tampilNikDobel('');
    if (!/^[0-9]{16}$/.test(nik)) return;

    try {
        const res = await fetch("{{ route('pendaftaran.cek-nik') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ nik: nik })
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);

        const data = await res.json();
        if (input.value !== nik) return; // NIK sudah diganti

        if (data.terdaftar) {
            tampilNikDobel('NIK sudah terdaftar atas nama ' + data.nama_pasien +
                ' (No. RM ' + data.no_rm + '). Gunakan menu tambah kunjungan di data pasien.');
            alert(pesanNikDobel);
        }
    } catch (err) {
        // Server tetap menolak NIK dobel saat disimpan
        console.error('Gagal mengecek NIK:', err);
    }
}

/* =========================================================
   INISIALISASI FORM
   ========================================================= */

document.addEventListener('DOMContentLoaded', function () {
    aturInputLainnya('agama', 'agama_lainnya', '8');
    aturInputLainnya('pekerjaan', 'pekerjaan_lainnya', '5');
    aturNoBpjs();

    const poli = document.getElementById('poli');
    const dokter = document.getElementById('dokter');

    const dokterPerPoli = {
        saraf: 'dr. Ratna Wijayanti, Sp.S',
        obgyn: 'dr. Aditya Iqbal M, Sp.OG',
        jantung: 'dr. Bagus Fitriadi, Sp.JP',
        jiwa: 'dr. Devi Anggraeni P, Sp.KJ',
        radiologi: 'dr. Ichwanul Aminin, Sp.Rad'
    };

    function sesuaikanDokter() {
        dokter.value = dokterPerPoli[poli.value] || '';
    }

    poli.addEventListener('change', sesuaikanDokter);
    sesuaikanDokter(); // isi ulang saat halaman dimuat (mis. setelah validasi gagal)

    document.querySelectorAll('.box select').forEach(function (sel) {
        const tandai = () => sel.classList.toggle('kosong', sel.value === '');
        sel.addEventListener('change', tandai);
        tandai();
    });

    document.getElementById('tgl_lahir').addEventListener('change', hitungUmur);
    hitungUmur();

    document.getElementById('nik').addEventListener('input', cekNikDobel);
    cekNikDobel(); // cek ulang saat halaman dimuat

    const form = document.getElementById('formPendaftaran');

    form.addEventListener('submit', function (e) {
        // Gabungkan alamat ke field yang dikirim ke server
        document.getElementById('alamat').value = gabungAlamat();
        document.getElementById('pj_alamat').value = gabungAlamatPj();

        const nik = document.getElementById('nik');

        if (nik.value.length !== 16 || !/^[0-9]{16}$/.test(nik.value)) {
            e.preventDefault();
            batasiAngka(nik, 16, 'nikError', 'NIK harus 16 digit angka.', true);
            nik.focus();
            return;
        }

        if (nikSudahTerdaftar) {
            e.preventDefault();
            alert(pesanNikDobel);
            nik.focus();
            return;
        }

        if (!/^[0-9]{6}$/.test(form.elements.namedItem('no_rm').value)) {
            e.preventDefault();
            alert('No RM harus 6 digit angka.');
            return;
        }

        if (document.getElementById('general_consent').value !== '1') {
            e.preventDefault();
            alert('General Consent belum disetujui. Lengkapi General Consent terlebih dahulu.');

            // Gunakan fungsi pembuka yang mengirim data pasien ke modal.
            bukaConsentDariPendaftaran();
            return;
        }

        // Status browser lokal; tidak menggantikan penyimpanan status ke database.
        const slug = form.elements.namedItem('poli').value;
        const awalan = {
            obgyn: 'obgyn',
            saraf: 'syaraf',
            jantung: 'jantung',
            jiwa: 'jiwa',
            radiologi: 'radiologi'
        }[slug];

        const noRm = String(form.elements.namedItem('no_rm').value || '')
            .trim()
            .toUpperCase();

        if (awalan && noRm) {
            try {
                const kunci = awalan + '_status_periksa';
                const status = JSON.parse(localStorage.getItem(kunci)) || {};
                status[noRm] = 'periksa';
                localStorage.setItem(kunci, JSON.stringify(status));

                const kunciWaktu = awalan + '_waktu_selesai';
                const waktu = JSON.parse(localStorage.getItem(kunciWaktu)) || {};
                delete waktu[noRm];
                localStorage.setItem(kunciWaktu, JSON.stringify(waktu));
            } catch (err) {
                console.error('Gagal memperbarui status browser:', err);
            }
        }
    });

    form.addEventListener('reset', function () {
        setTimeout(function () {
            document.querySelectorAll('.box select').forEach(function (select) {
                select.dispatchEvent(new Event('change'));
            });

            const btn = document.getElementById('btnConsent');
            btn.textContent = 'General Consent';
            btn.classList.remove('sudah');

            document.getElementById('general_consent').value = '0';

            [
                'gc-h-keluarga',
                'gc-h-ttd-pemberi',
                'gc-h-nama-pemberi',
                'gc-h-ttd-pasien',
                'gc-h-nama-pasien'
            ].forEach(function (id) {
                const field = document.getElementById(id);
                if (field) field.value = '';
            });

            hitungUmur();
            tampilNikDobel('');
            document.getElementById('nik').style.borderColor = '';

            // Reset data di modal jika fungsi dari partial tersedia.
            if (typeof window.gcReset === 'function') {
                window.gcReset();
            }
        }, 0);
    });
});
</script>

<script>
/* =========================================================
   WILAYAH BERJENJANG + KODE POS OTOMATIS
   Dipakai dua kali: alamat pasien (id biasa) dan
   alamat penanggung jawab (awalan id "pj_").
   ========================================================= */
(function () {
    const API = 'https://api.kodewilayah.web.id';
    // Alamat utama layanan kode pos, lalu cadangan jika gagal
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
    const cache = new Map();

    const idDari = s => s.selectedOptions[0]?.dataset.id || null;
    const tandai = s => s.classList.toggle('kosong', s.value === '');

    // Samakan penulisan, mis. "KABUPATEN NGAWI" dan "Ngawi"
    const polos = t => String(t || '').trim().toLowerCase();
    const buangAwalan = t => polos(t)
        .replace(/^(kabupaten|kab\.?|kota administrasi|kota adm\.?|kota|kecamatan|kec\.?|kelurahan|kel\.?|desa)\s+/, '')
        .replace(/[^a-z0-9 ]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    // Simpan permintaan yang sedang berjalan agar tidak ganda, ulangi jika gagal,
    // dan jangan simpan hasil kosong (supaya tidak "macet" kosong terus)
    const berjalan = new Map();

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

    // Ambil daftar hasil dari layanan kode pos: kedua alamat dicoba bersamaan,
    // yang pertama berhasil dipakai. Tiap permintaan dibatasi 8 detik.
    const cacheKodePos = new Map();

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

    // Pilih hasil terbaik, dari pencocokan paling ketat ke paling longgar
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

    function buatWilayah(awalan, idPesan) {
        const sel = Object.fromEntries(
            urutan.map(n => [n, document.getElementById(awalan + n)])
        );
        const kodePos = document.getElementById(awalan + 'kode_pos');
        const pesanKodePos = document.getElementById(idPesan);
        let tokenKodePos = 0;
        let tokenSet = 0;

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

        function tampilPesan(teks) {
            if (!pesanKodePos) return;
            pesanKodePos.textContent = teks;
            pesanKodePos.style.display = teks ? 'block' : 'none';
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
                if (token !== tokenKodePos) return; // pilihan sudah berganti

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
                    kodePos.dispatchEvent(new Event('input', { bubbles: true }));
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

        // Kode pos terisi otomatis setiap kelurahan dipilih
        sel.kelurahan.addEventListener('change', isiKodePos);

        async function inisialisasi() {
            let id = null;
            for (const n of urutan) {
                await muat(n, id, sel[n].dataset.terpilih);
                id = idDari(sel[n]);
            }

            // Kelurahan terpilih kembali (mis. setelah validasi gagal) tetapi kode pos kosong
            if (sel.kelurahan.value && !kodePos.value) isiKodePos();
        }

        // Isi seluruh dropdown dari nilai yang diberikan (dipakai untuk "Sama dengan alamat pasien")
        async function setNilai(v) {
            const saya = ++tokenSet;
            tokenKodePos++;
            tampilPesan('');

            let id = null;
            for (const n of urutan) {
                await muat(n, id, v[n]);
                if (saya !== tokenSet) return; // ada permintaan yang lebih baru
                id = idDari(sel[n]);
            }

            kodePos.value = v.kode_pos || '';
            kodePos.style.borderColor = '';
        }

        function reset() {
            tokenKodePos++;
            tokenSet++;
            tampilPesan('');
        }

        return { sel, kodePos, inisialisasi, setNilai, reset };
    }

    const wPasien = buatWilayah('', 'kodePosError');
    const wPj = buatWilayah('pj_', 'pjKodePosError');

    // Muat berurutan: alamat pasien dulu, lalu PJ memakai data yang sudah tersimpan
    wPasien.inisialisasi().then(() => wPj.inisialisasi());

    /* ---------- Centang "Sama dengan alamat pasien" ---------- */
    const cek = document.getElementById('pj_alamat_sama');
    const teksSalin = ['alamat_detail', 'rt', 'rw', 'negara'];
    const kolomPj = [
        'pj_alamat_detail', 'pj_rt', 'pj_rw', 'pj_negara', 'pj_kode_pos',
        'pj_provinsi', 'pj_kabupaten', 'pj_kecamatan', 'pj_kelurahan'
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

    function sinkron() {
        if (!cek.checked) return;

        teksSalin.forEach(function (id) {
            const dari = document.getElementById(id);
            const ke = document.getElementById('pj_' + id);
            if (dari && ke) ke.value = dari.value;
        });

        wPj.setNilai({
            provinsi: wPasien.sel.provinsi.value,
            kabupaten: wPasien.sel.kabupaten.value,
            kecamatan: wPasien.sel.kecamatan.value,
            kelurahan: wPasien.sel.kelurahan.value,
            kode_pos: wPasien.kodePos.value,
        });
    }

    cek.addEventListener('change', function () {
        kunciPj(cek.checked);
        if (cek.checked) sinkron();
    });

    teksSalin.concat(['kode_pos']).forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', sinkron);
    });
    urutan.forEach(function (n) {
        wPasien.sel[n].addEventListener('change', sinkron);
    });

    // Tombol Reset: muat ulang nilai awal (Jawa Timur, Kabupaten Ngawi)
    document.getElementById('formPendaftaran').addEventListener('reset', function () {
        wPasien.reset();
        wPj.reset();
        setTimeout(function () {
            kunciPj(false);
            wPasien.inisialisasi().then(() => wPj.inisialisasi());
        }, 50);
    });
})();
</script>
@endsection