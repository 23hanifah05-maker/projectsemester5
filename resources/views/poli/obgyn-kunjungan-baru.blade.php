@extends('layouts.app')

@section('title', 'Kunjungan Baru - Poli Obgyn')
@section('header-icon', '')
@section('header-title', 'Poli Obgyn')

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/pendaftaran.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pendaftaran-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/general-consent.css') }}">
    <link rel="stylesheet" href="{{ asset('css/obgyn.css') }}?v={{ @filemtime(public_path('css/obgyn.css')) }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/obgyn-kunjungan-baru.css') }}?v={{ @filemtime(public_path('css/obgyn-kunjungan-baru.css')) }}">


    <style>
        /* ===== Tombol tanda dagger (†) dan asterisk (*) pada kode ICD penyakit ===== */
        .ob-tanda-grup {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 0 10px;
        }

        .ob-tanda-btn {
            width: 44px;
            height: 44px;
            border: 1px solid #ccc;
            border-radius: 10px;
            background: #fff;
            color: #c1121f;
            font-size: 20px;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
        }

        .ob-tanda-btn:hover {
            border-color: #b81d24;
        }

        .ob-tanda-btn.aktif {
            background: #b81d24;
            border-color: #b81d24;
            color: #fff;
        }

        .ob-tanda-item {
            margin-left: 2px;
            color: #c1121f;
            font-weight: 700;
        }

        /* ===== Tab General Consent / Resume Medis ===== */
        .ob-tab.belum-consent { color: #c8102e; }

        .ob-ttd-wrap {
            display: flex;
            gap: 24px;
            margin: 24px 0 8px;
            padding: 20px;
            border: 1px solid #e5e5e5;
            border-radius: 6px;
        }

        .ob-ttd-item {
            flex: 1;
            min-width: 0;
            text-align: center;
        }

        .ob-ttd-judul {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
        }

        /* Kotak pratinjau tanda tangan: diklik untuk membuka popup besar */
        .ob-ttd-area {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 160px;
            box-sizing: border-box;
            overflow: hidden;
            background: #fff;
            border: 1px solid #999;
            border-radius: 4px;
            cursor: pointer;
        }

        .ob-ttd-area:hover {
            border-color: #b81d24;
            background: #fffafa;
        }

        .ob-ttd-area:focus-visible {
            outline: 2px solid #c8102e;
            outline-offset: 2px;
        }

        .ob-ttd-placeholder {
            padding: 0 10px;
            font-size: 12px;
            color: #999;
            pointer-events: none;
        }

        .ob-ttd-preview {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #fff;
            pointer-events: none;
        }

        .ob-ttd-preview[hidden],
        .ob-ttd-placeholder[hidden] {
            display: none !important;
        }

        /* Nama terang tepat di bawah kotak tanda tangan */
        .ob-ttd-nama {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin-top: 8px;
            padding: 6px 8px;
            border: 0;
            border-bottom: 1px solid #333;
            border-radius: 0;
            background: transparent;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            text-align: center;
            color: #222;
        }

        .ob-ttd-nama:focus {
            outline: none;
            border-bottom-color: #b81d24;
        }

        .ob-ttd-nama[readonly] {
            color: #222;
        }

        .ob-ttd-nama-ket {
            margin-top: 2px;
            font-size: 11px;
            color: #777;
        }

        .ob-ttd-hapus {
            display: inline-block;
            margin-top: 6px;
            font-size: 13px;
            color: #c1121f;
            text-decoration: underline;
        }

        /* Tombol Cetak & Simpan Informed Consent sejajar di kanan */
        .ob-ttd-aksi {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 16px;
        }

        /* Cetak di kiri; Rujuk dan Simpan di kanan, satu baris (di bawah Resep Obat) */
        .ob-plan-aksi {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ob-btn-simpan:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        @media (max-width: 900px) {
            .ob-ttd-wrap {
                flex-direction: column;
            }
        }

        .ob-radio-note {
            margin: -6px 0 14px;
            font-size: 12px;
            color: #777;
        }

        /* Tab terkunci: Informed Consent bila Tindakan Medis tidak berisi tindakan IUD,
           Resume Medis sebelum General Consent, dan semua tab selain Assessment untuk PMIK */
        .ob-tab-terkunci {
            opacity: .5;
            cursor: not-allowed;
        }

        .ob-radio-readonly .ob-checklist-item {
            cursor: default;
        }

        .ob-radio-readonly .ob-checklist-item input[type=checkbox]:disabled {
            opacity: 1;
            cursor: default;
            accent-color: #b81d24;
        }

        .ob-radio-readonly .ob-checklist-lainnya input[type=text]:disabled {
            background: #f7f7f7;
            color: #333;
            cursor: default;
        }

        .ob-radio-readonly .ob-upload-box {
            cursor: default;
            border-style: solid;
        }

        .ob-radio-readonly .ob-upload-box:hover {
            border-color: #ccc;
            color: #777;
        }

        .ob-radio-readonly .ob-hasil-textarea {
            background: #f7f7f7;
            cursor: default;
        }

        .ob-scan-img {
            display: block;
            max-width: 100%;
            max-height: 320px;
            margin: 0 auto 10px;
            border-radius: 6px;
        }

        .ob-scan-link {
            color: #b81d24;
            font-weight: 600;
            text-decoration: none;
        }

        .ob-scan-link:hover {
            text-decoration: underline;
        }

        /* =========================================================
           RESUME MEDIS (tampilan mengikuti Poli Syaraf)
           ========================================================= */
        .rm-wrap {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .rm-input {
            width: 100%;
            box-sizing: border-box;
            padding: 7px 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font: inherit;
            font-size: 12px;
            background: #fff;
        }

        textarea.rm-input {
            resize: vertical;
        }

        .rm-top {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            align-items: stretch;
        }

        .rm-top-col {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .rm-line {
            display: grid;
            grid-template-columns: 95px 1fr;
            align-items: center;
            gap: 8px;
        }

        .rm-line.rm-start {
            align-items: start;
        }

        .rm-line > label {
            font-size: 12px;
            font-weight: 600;
            text-align: right;
        }

        .rm-split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .rm-pj {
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

        .rm-pj-judul {
            font-size: 12px;
            font-weight: 700;
            color: #b81d24;
        }

        .rm-pj-grid {
            display: grid;
            grid-template-columns: auto 1fr auto 1fr;
            gap: 8px 10px;
            align-items: center;
            font-size: 12px;
        }

        .rm-bar {
            padding: 8px;
            background: #b81d24;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            border-radius: 4px;
        }

        .rm-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            align-items: stretch;
        }

        .rm-col {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .rm-blok {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .rm-blok.rm-grow {
            flex: 1;
        }

        .rm-blok.rm-grow textarea {
            flex: 1;
            min-height: 56px;
        }

        .rm-lbl {
            font-size: 12px;
            font-weight: 700;
        }

        .rm-cek {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 12px;
        }

        .rm-cek label {
            display: flex;
            align-items: center;
            gap: 6px;
            font-weight: 400;
        }

        .rm-snomed {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 8px 10px;
            background: #fff1f1;
            border: 1px solid #f3c1c4;
            border-radius: 4px;
        }

        .rm-snomed-judul {
            font-size: 11px;
            font-weight: 700;
            color: #b81d24;
        }

        .rm-snomed-kosong {
            font-size: 11px;
            color: #b98a8d;
        }

        .rm-snomed-daftar {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 2px;
        }

        .rm-snomed-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 1px 8px;
            background: #fff;
            border: 1px solid #b81d24;
            border-radius: 10px;
            font-size: 11px;
        }

        .rm-snomed-chip button {
            padding: 0;
            border: 0;
            background: none;
            color: #b81d24;
            font-size: 13px;
            line-height: 1;
            cursor: pointer;
        }

        .rm-snomed-btn {
            padding: 3px 8px;
            border: 1px solid #b81d24;
            border-radius: 4px;
            background: #fff;
            color: #b81d24;
            font-size: 11px;
            white-space: nowrap;
            cursor: pointer;
        }

        .rm-footer {
            display: flex;
            align-items: flex-end;
            justify-content: flex-end;
            gap: 14px;
            padding-top: 12px;
            border-top: 1px solid #ddd;
        }

        .rm-waktu label {
            display: block;
            margin-bottom: 2px;
            font-size: 11px;
        }

        .rm-btns {
            display: flex;
            gap: 8px;
        }

        /* ===== Tanda tangan DPJP (sama dengan Poli Syaraf) ===== */
        .rm-ttd {
            display: flex;
            flex: 0 0 auto;
            flex-direction: column;
            align-items: center;
            width: 220px;
            max-width: 100%;
            min-width: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .rm-ttd .rm-ttd-label {
            display: block;
            margin: 0 0 6px;
            text-align: center;
            font-size: 11px;
            line-height: 1.3;
            font-weight: 600;
            color: #222;
        }

        .rm-ttd .rm-ttd-area {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 220px;
            max-width: 100%;
            height: 110px;
            padding: 0;
            box-sizing: border-box;
            overflow: hidden;
            border: 1px solid #d6d6d6;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
        }

        .rm-ttd .rm-ttd-preview {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #fff;
            pointer-events: none;
        }

        .rm-ttd .rm-ttd-preview[hidden] {
            display: none !important;
        }

        /* Nama terang dokter di bawah kotak tanda tangan DPJP */
        .rm-ttd .rm-ttd-nama {
            width: 100%;
            margin: 6px 0 0;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
            color: #222;
        }

        .rm-ttd .rm-ttd-hapus {
            display: inline-block;
            margin: 4px 0 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: #c8102e;
            font-family: inherit;
            font-size: 11px;
            line-height: 1.3;
            text-decoration: underline;
            cursor: pointer;
        }

        .rm-ttd .rm-ttd-area:focus-visible,
        .rm-ttd .rm-ttd-hapus:focus-visible {
            outline: 2px solid #c8102e;
            outline-offset: 2px;
        }

        /* ===== Popup tanda tangan (dipakai DPJP dan Informed Consent) ===== */
        .rm-ttd-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: rgba(0, 0, 0, .45);
            backdrop-filter: blur(3px);
        }

        .rm-ttd-modal-overlay.aktif {
            display: flex;
        }

        .rm-ttd-modal {
            width: 100%;
            max-width: 600px;
            overflow: hidden;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, .3);
            font-family: 'Poppins', 'Segoe UI', Arial, sans-serif;
        }

        .rm-ttd-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 17px 22px;
            color: #fff;
            background: #c8102e;
        }

        .rm-ttd-modal-head span {
            font-size: 17px;
            font-weight: 600;
        }

        .rm-ttd-modal-close {
            padding: 0;
            border: 0;
            color: #fff;
            background: transparent;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
        }

        .rm-ttd-modal-body {
            padding: 22px;
        }

        .rm-ttd-modal-body p {
            margin: 0 0 12px;
            color: #666;
            font-size: 13px;
        }

        .rm-ttd-canvas-wrap {
            width: 100%;
            height: 260px;
            overflow: hidden;
            border: 1px solid #d6d6d6;
            border-radius: 8px;
            background: #fff;
        }

        #rmTtdModal .rm-ttd-canvas,
        #icTtdModal .rm-ttd-canvas {
            display: block;
            width: 100%;
            height: 100%;
            border: 0;
            border-radius: 0;
            background: #fff;
            touch-action: none;
            cursor: crosshair;
        }

        /* Popup tanda tangan Informed Consent dibuat lebih besar */
        #icTtdModal .rm-ttd-modal {
            max-width: 760px;
        }

        #icTtdModal .rm-ttd-canvas-wrap {
            height: 340px;
        }

        .rm-ttd-modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }

        .rm-ttd-modal-actions button {
            min-width: 0;
            padding: 10px 22px;
            border: 0;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .rm-ttd-btn-hapus {
            color: #c8102e;
            background: #fbe9e9;
        }

        .rm-ttd-btn-batal {
            color: #444;
            background: #e9e9e9;
        }

        .rm-ttd-btn-simpan {
            color: #fff;
            background: #c8102e;
        }

        .rm-ttd-btn-simpan:hover {
            background: #a50d26;
        }

        @media (max-width: 600px) {
            .rm-ttd-modal { max-width: 100%; }
            .rm-ttd-modal-body { padding: 15px; }
            .rm-ttd-canvas-wrap { height: 220px; }
            #icTtdModal .rm-ttd-canvas-wrap { height: 260px; }
            .rm-ttd-modal-actions { flex-wrap: wrap; gap: 8px; }
            .rm-ttd-modal-actions button { padding: 10px 16px; }
        }

        @media (max-width: 900px) {
            .rm-top,
            .rm-cols {
                grid-template-columns: 1fr;
            }

            .rm-footer {
                flex-wrap: wrap;
            }
        }

        /* =========================================================
           FORMULIR CETAK INFORMED CONSENT (A4, 1 lembar)
           ========================================================= */
        @page ic {
            size: A4;
            margin: 0;
        }

        @media screen {
            .ic-cetak-only {
                display: none;
            }
        }

        @media print {
            body.cetak-ic-mode > *:not(#cetak-ic-area) {
                display: none !important;
            }

            html,
            body.cetak-ic-mode {
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                overflow: visible !important;
                background: #fff !important;
            }

            body.cetak-ic-mode #cetak-ic-area {
                display: block !important;
                visibility: visible !important;
                position: static !important;
                page: ic;
                width: 100%;
                box-sizing: border-box;
                padding: 12mm 16mm;
                font-family: Arial, Helvetica, sans-serif;
                font-size: 11px;
                line-height: 1.4;
                color: #000;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            body.cetak-ic-mode #cetak-ic-area * {
                visibility: visible !important;
            }

            .icp-header {
                display: flex;
                align-items: center;
                padding-bottom: 8px;
                margin-bottom: 10px;
                border-bottom: 2px solid #000;
            }

            .icp-logo {
                width: 70px;
                height: 70px;
                margin-right: 16px;
                object-fit: contain;
            }

            .icp-header-text {
                flex-grow: 1;
                text-align: center;
            }

            .icp-header-text h2 {
                margin: 0;
                font-size: 17px;
            }

            .icp-header-text p {
                margin: 2px 0;
                font-size: 11px;
            }

            .icp-title {
                margin: 6px 0 10px;
                text-align: center;
                font-size: 14px;
                font-weight: bold;
                letter-spacing: .3px;
            }

            .icp-title span {
                display: block;
                font-size: 11px;
                font-weight: normal;
            }

            .icp-info {
                width: 100%;
                margin-bottom: 10px;
                font-size: 11px;
                border-collapse: collapse;
            }

            .icp-info td {
                padding: 2px 0;
                vertical-align: top;
            }

            .icp-info td.icp-info-label { width: 17%; }
            .icp-info td.icp-info-sep { width: 2%; }
            .icp-info td.icp-info-isi { width: 31%; }

            .icp-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 11px;
            }

            .icp-table th,
            .icp-table td {
                padding: 4px 7px;
                border: 1px solid #000;
                vertical-align: top;
            }

            .icp-table th {
                background: #e6e6e6;
                text-align: center;
                font-weight: bold;
            }

            .icp-table tr {
                page-break-inside: avoid;
            }

            .icp-table td.icp-kategori {
                width: 25%;
                font-weight: bold;
            }

            .icp-table td.icp-cek {
                width: 13%;
                text-align: center;
                vertical-align: middle;
            }

            .icp-box {
                display: inline-block;
                width: 12px;
                height: 12px;
                margin-right: 4px;
                border: 1.5px solid #000;
                font-size: 11px;
                font-weight: bold;
                line-height: 11px;
                text-align: center;
                vertical-align: middle;
            }

            .icp-table td.icp-cek .icp-box {
                margin-right: 0;
            }

            .icp-persetujuan {
                margin-top: 12px;
                page-break-inside: avoid;
            }

            .icp-subjudul {
                margin-bottom: 5px;
                font-size: 12px;
                font-weight: bold;
            }

            .icp-keputusan {
                margin-bottom: 6px;
            }

            .icp-keputusan span.icp-pilihan {
                display: inline-block;
                margin-right: 28px;
            }

            .icp-pernyataan {
                margin: 0 0 8px;
            }

            .icp-waktu {
                margin-bottom: 4px;
                text-align: right;
            }

            .icp-ttd {
                width: 100%;
                border-collapse: collapse;
                page-break-inside: avoid;
            }

            .icp-ttd td {
                width: 33.33%;
                padding: 0 8px;
                text-align: center;
                vertical-align: top;
            }

            .icp-ttd-judul {
                font-weight: bold;
            }

            .icp-ttd-gambar {
                display: flex;
                align-items: center;
                justify-content: center;
                height: 75px;
                margin: 4px 0;
            }

            .icp-ttd-gambar img {
                max-width: 100%;
                max-height: 75px;
            }

            .icp-ttd-nama {
                min-height: 14px;
                padding-top: 2px;
                border-top: 1px solid #000;
            }
        }
    </style>
@endsection

@section('content')

    @php

        $pasien = $pasien ?? null;
        $ttv = $ttv ?? null;
        $assesmen = $assesmen ?? null;
        $diagnosisTersimpan = $diagnosisTersimpan ?? collect();
        $tindakanTersimpan = $tindakanTersimpan ?? collect();
        $radiologi = $radiologi ?? null;
        $resumeMedis = $resumeMedis ?? null;

        // ---------- Dokter Penanggung Jawab (DPJP) Poli Obgyn ----------
        // Prioritas 1: tabel poli (kolom nama_dokter).
        // Prioritas 2: dokter yang dipilih di PENDAFTARAN kunjungan ini.
        // Prioritas 3: nama cadangan tetap.
        $poli = $poli ?? null;
        $namaDokterObgyn = trim((string) data_get($poli, 'nama_dokter', ''));

        if ($namaDokterObgyn === '') {
            $namaDokterObgyn = trim((string) ($namaDokter ?? ''));
        }

        if ($namaDokterObgyn === '') {
            $idDaftarDpjp  = $id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null);
            $barisDaftarDp = $pendaftaran ?? $kunjungan ?? $dataKunjungan ?? null;

            if (!$barisDaftarDp && !empty($idDaftarDpjp)) {
                $tabelDaftarDp = 'pendaftaran'; // ubah kalau nama tabel pendaftaranmu berbeda
                if (\Illuminate\Support\Facades\Schema::hasTable($tabelDaftarDp)) {
                    $kunciDaftarDp = \Illuminate\Support\Facades\Schema::hasColumn($tabelDaftarDp, 'id_pendaftaran') ? 'id_pendaftaran' : 'id';
                    $barisDaftarDp = \Illuminate\Support\Facades\DB::table($tabelDaftarDp)->where($kunciDaftarDp, $idDaftarDpjp)->first();
                }
            }

            $sumberDpjp = array_map(function ($o) {
                return is_array($o) ? $o : (method_exists($o, 'toArray') ? $o->toArray() : (array) $o);
            }, array_filter([$barisDaftarDp, $pasien]));

            $ambilDpjp = function (array $kolom) use ($sumberDpjp) {
                foreach ($sumberDpjp as $row) {
                    foreach ($kolom as $k) {
                        $v = $row[$k] ?? null;
                        if (is_scalar($v) && trim((string) $v) !== '') {
                            return trim((string) $v);
                        }
                    }
                }
                return '';
            };

            $namaDokterObgyn = $ambilDpjp([
                'nama_dokter', 'dokter_pemeriksa', 'nama_dpjp', 'dpjp',
                'dokter_tujuan', 'dokter_poli', 'dokter_penanggung_jawab', 'dokter',
            ]);

            if ($namaDokterObgyn === '') {
                foreach (['dokter.nama_dokter', 'dokter.nama', 'dokter.name', 'user_dokter.nama', 'user_dokter.name'] as $jalurDp) {
                    $v = data_get($barisDaftarDp, $jalurDp);
                    if (is_scalar($v) && trim((string) $v) !== '') {
                        $namaDokterObgyn = trim((string) $v);
                        break;
                    }
                }
            }

            // Kolom dokter ternyata berisi id (angka) -> cari namanya di tabel dokter / users
            $idDokterDp = $namaDokterObgyn !== '' && ctype_digit($namaDokterObgyn)
                ? $namaDokterObgyn
                : ($namaDokterObgyn === '' ? $ambilDpjp(['id_dokter', 'dokter_id', 'id_user_dokter', 'id_dpjp']) : '');

            if ($idDokterDp !== '') {
                $namaDokterObgyn = '';
                foreach (['dokter', 'dokters', 'users'] as $tabelDokterDp) {
                    if (!\Illuminate\Support\Facades\Schema::hasTable($tabelDokterDp)) continue;

                    $kunciDp = collect(['id_dokter', 'id', 'id_user'])
                        ->first(fn ($k) => \Illuminate\Support\Facades\Schema::hasColumn($tabelDokterDp, $k));
                    $kolomNamaDp = collect(['nama_dokter', 'nama', 'name'])
                        ->first(fn ($k) => \Illuminate\Support\Facades\Schema::hasColumn($tabelDokterDp, $k));

                    if (!$kunciDp || !$kolomNamaDp) continue;

                    $hasilNamaDp = \Illuminate\Support\Facades\DB::table($tabelDokterDp)->where($kunciDp, $idDokterDp)->value($kolomNamaDp);
                    if (is_scalar($hasilNamaDp) && trim((string) $hasilNamaDp) !== '') {
                        $namaDokterObgyn = trim((string) $hasilNamaDp);
                        break;
                    }
                }
            }
        }

        // Cadangan terakhir bila dokter tidak terbaca dari mana pun
        if ($namaDokterObgyn === '') {
            $namaDokterObgyn = 'dr. Aditya Iqbal M, Sp.OG';
        }

        // ---------- HAK AKSES PER ROLE ----------
        $role = auth()->user()->role ?? null;
        $bolehTtv          = in_array($role, ['admin', 'perawat']);
        $bolehSubjOb       = in_array($role, ['admin', 'dokter', 'perawat']); // S dan O
        $bolehAssPlan      = in_array($role, ['admin', 'dokter']);            // A dan P
        $bolehDiagnosa     = in_array($role, ['admin', 'pmik']);                // kode ICD
        $bolehRujuk        = $bolehAssPlan;
        $bolehConsent      = $bolehAssPlan;
        $bolehResume       = $bolehAssPlan;                                   // edit resume
        $bolehSimpan       = in_array($role, ['admin', 'dokter', 'perawat', 'pmik']);
        $bolehSimpanResume = in_array($role, ['admin', 'dokter', 'pmik']);

                // Mode lihat: dokter membuka poli lain
        if (!empty($hanyaLihat)) {
            $bolehTtv = $bolehSubjOb = $bolehAssPlan = $bolehDiagnosa = false;
            $bolehRujuk = $bolehConsent = $bolehResume = $bolehSimpan = $bolehSimpanResume = false;
        }

        // DIUBAH: dokter yang membuka poli bukan miliknya = hanya lihat (semua hak edit dimatikan).
        // $hanyaLihat dikirim oleh middleware BatasiPoliDokter.
        $hanyaLihat = $hanyaLihat ?? false;

        if ($hanyaLihat) {
            $bolehTtv = $bolehSubjOb = $bolehAssPlan = $bolehDiagnosa = false;
            $bolehRujuk = $bolehConsent = $bolehResume = false;
            $bolehSimpan = $bolehSimpanResume = false;
        }

        // PMIK hanya boleh membuka tab Assessment.
        // Tab lain tetap tampil (disamarkan, tidak bisa diklik), tetapi isi formulirnya tidak dirender.
        $hanyaAssesmen = ($role === 'pmik');

        $soapReadonly = fn ($n) => in_array($n, ['subjective', 'objective'])
            ? ($bolehSubjOb ? '' : 'readonly')
            : ($bolehAssPlan ? '' : 'readonly');

        $vitalFields = [
            ['TD', 'td', 'mmHg', 'mis. 120/80'],
            ['HR', 'hr', 'x/menit', 'mis. 88'],
            ['SpO2', 'spo2', '%', 'mis. 98'],
            ['Suhu', 'suhu', '°C', 'mis. 36.5'],
            ['RR', 'rr', 'x/menit', 'mis. 20'],
            ['HPHT', 'hpht', '', 'hh-bb-tttt'],
            ['UK', 'uk', 'minggu', 'mis. 12'],
        ];

        // Pemetaan kolom SOAP individual ke database.
        $soapKolom = [
            'subjective' => [
                'keluhan_utama', 'riwayat_penyakit_sekarang',
                'riwayat_penyakit_dahulu', 'riwayat_penyakit_keluarga',
                'riwayat_pengobatan', 'riwayat_sosial', 'riwayat_operasi',
                'riwayat_alergi', 'riwayat_imunisasi',
            ],
            'objective' => [
                null, 'pemeriksaan_fisik_lainnya',
            ],
            'assessment' => ['dx_utama', 'dx_sekunder'],
            'plan' => [
                'tindakan_medis', 'konseling_edukasi',
                'rencana_tindak_lanjut', 'diet', 'resep_obat',
            ],
        ];

        // SOAP berkolom: [kode, nama textarea asli, [[label, placeholder], ...]]
        $soapBlok = [
            ['S', 'subjective', [
                ['Keluhan Utama', 'Keluhan utama...'],
                ['Riwayat Penyakit Sekarang', 'Riwayat penyakit sekarang...'],
                ['Riwayat Penyakit Dahulu', 'Riwayat penyakit dahulu...'],
                ['Riwayat Penyakit Keluarga', 'Riwayat penyakit keluarga...'],
                ['Riwayat Pengobatan', 'Riwayat pengobatan...'],
                ['Riwayat Sosial', 'Riwayat sosial...'],
                ['Riwayat Operasi', 'Riwayat operasi...'],
                ['Riwayat Alergi', 'Riwayat alergi...'],
                ['Riwayat Imunisasi', 'Riwayat imunisasi...'],
            ]],
            ['O', 'objective', [
                ['Pemeriksaan Tanda Vital', 'Klik centang ✓ di atas untuk menarik data TTV'],
                ['Pemeriksaan Fisik Lainnya', 'Pemeriksaan fisik selain TTV...'],
            ]],
            ['A', 'assessment', [
                ['Dx Utama', 'Diagnosa utama...'],
                ['Dx Sekunder', 'Diagnosa sekunder...'],
            ]],
            ['P', 'plan', [
                ['Tindakan Medis', 'Tindakan medis...'],
                ['Konseling Edukasi', 'Konseling edukasi...'],
                ['Rencana Tindak Lanjut', 'Rencana tindak lanjut...'],
                ['Diet', 'Diet...'],
                ['Resep Obat', 'Resep obat...'],
            ]],
        ];

        $diagnosaFields = [
            ['Penyakit', 'Cari penyakit...'],
            ['Tindakan', 'Cari tindakan...'],
        ];

        $radiologiOptions = [
            'Foto Thoraks',
            'MRI',
            'USG Abdomen',
            'Rontgen',
            'CT Scan',
        ];

        $radPemeriksaan = (array) data_get($radiologi, 'pemeriksaan', []);
        $radLainnya = trim((string) data_get($radiologi, 'lainnya', ''));
        $radFile = data_get($radiologi, 'file_scan');
        $radHasil = (string) data_get($radiologi, 'hasil', '');
        $radDiubah = data_get($radiologi, 'diubah'); // waktu diubah oleh Radiologi (null bila belum)

        // Ringkasan radiologi untuk kolom Pemeriksaan Penunjang di Resume Medis
        $radRingkas = collect($radPemeriksaan)
            ->when($radLainnya !== '', fn ($c) => $c->push($radLainnya))
            ->implode(', ');

        $penunjangDefault = trim(
            ($radRingkas !== '' ? 'Radiologi: ' . $radRingkas : '') .
            ($radHasil !== '' ? "\nHasil: " . $radHasil : '')
        );

        $informedRows = [
            ['Diagnosis/ Tindakan', 'KB IUD'],
            ['Tindakan Kedokteran', 'Pemasangan IUD'],
            ['Indikasi Tindakan', 'Mengatur jumlah kelahiran bayi'],
            ['Tata Cara', 'Pengukuran rahim, penyiapan iud, persiapan alat'],
            ['Tujuan', 'Mencegah kehamilan dan mengatur jarak kelahiran'],
            ['Manfaat', 'Mencegah kehamilan jangka panjang'],
            ['Risiko', 'Kram perut, perdarahan (flek), atau infeksi rahim'],
            ['Komplikasi', 'IUD bergeser/ keluar, infeksi, panggul berat, robekan rahim dan barang hilang/ putus'],
            ['Prognosis', 'Dubia ad sanam'],
            ['Alternatif', 'KB yang lain'],
            ['Pertimbangan Pelayanan', '-'],
            ['Lain-lain', '-'],
        ];

        $tanggalLahir = $pasien && $pasien->tgl_lahir
            ? \Carbon\Carbon::parse($pasien->tgl_lahir)->format('Y-m-d')
            : '-';

        $umur = ($pasien && $pasien->tgl_lahir)
            ? \Carbon\Carbon::parse($pasien->tgl_lahir)->age . ' Tahun'
            : '-';

        $jenisKelamin = match ((string) ($pasien->jenis_kelamin ?? '')) {
            '0' => 'Tidak diketahui',
            '1' => 'Laki-laki',
            '2' => 'Perempuan',
            '3' => 'Tidak dapat ditentukan',
            '4' => 'Tidak dikonfirmasi',
            default => '-',
        };

        // 'tanda' = '†', '*', atau null (dikirim controller dari kolom pivot "tanda")
        $diagnosisJson = $diagnosisTersimpan->map(function ($item) {
            return [
                'id' => $item->id_kode10,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'tanda' => $item->tanda ?? null,
            ];
        })->values()->all();

        $tindakanJson = $tindakanTersimpan->map(function ($item) {
            return [
                'id' => $item->id_kode9,
                'kode' => $item->kode,
                'nama' => $item->nama,
            ];
        })->values()->all();

        // ---------- GENERAL CONSENT ----------
        $sudahConsent = !empty($generalConsent);

        $gcData = [
            'norm' => $pasien->no_rm ?? '',
            'nama' => $pasien->nama_pasien ?? '',
            'ttl'  => ($pasien->tempat_lahir ?? '-') . ', ' . $tanggalLahir,
            'umur' => $umur,
            'jk'   => $jenisKelamin,
            'hp'   => $pasien->no_hp ?? '-',
        ];

    @endphp

    {{-- DATA PASIEN --}}
    <div class="ob-card" id="kartu-pasien-utama">
        <div class="ob-section-title">Data Pasien</div>

        @if ($pasien)
            @php
                $dataPasien = [
                    'No RM' => $pasien->no_rm ?? '-',
                    'Tempat, Tgl Lahir' => ($pasien->tempat_lahir ?? '-') . ', ' . $tanggalLahir,
                    'Nama' => $pasien->nama_pasien ?? '-',
                    'Umur' => $umur,
                    'Jenis Kelamin' => $jenisKelamin,
                    'No Hp' => $pasien->no_hp ?? '-',
                ];
            @endphp

            <div class="ob-fields">
                @foreach ($dataPasien as $label => $value)
                    <div class="ob-field">
                        <span class="ob-label">{{ $label }}</span>
                        <span class="ob-value">{{ $value }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="teks-kosong">Data pasien tidak ditemukan.</p>
        @endif
    </div>

    {{-- TAB
         Semua tab selalu tampil. Untuk PMIK, tab selain Assessment disamarkan dan tidak bisa diklik. --}}
    <div class="ob-tabs">
        <div class="ob-tab active" id="ob-tab-btn-assessment"
             onclick="gantiTab('assessment', event)">
            <i class="fa-solid fa-clipboard-list"></i> Assessment
        </div>

        <div class="ob-tab {{ $hanyaAssesmen ? 'ob-tab-terkunci' : '' }}" id="ob-tab-btn-radiologi"
             onclick="gantiTab('radiologi', event)"
             @if ($hanyaAssesmen) aria-disabled="true" title="Tidak dapat diakses oleh PMIK" @endif>
            <i class="fa-solid fa-x-ray"></i> Radiologi
        </div>

        <div class="ob-tab {{ $hanyaAssesmen ? 'ob-tab-terkunci' : '' }}" id="ob-tab-btn-informed"
             onclick="gantiTab('informed', event)"
             @if ($hanyaAssesmen) aria-disabled="true" title="Tidak dapat diakses oleh PMIK" @endif>
            <i class="fa-solid fa-file-signature"></i> Informed Consent
        </div>

        <div class="ob-tab {{ $hanyaAssesmen ? 'ob-tab-terkunci' : ($sudahConsent ? '' : 'belum-consent') }}"
             id="ob-tab-btn-consent"
             onclick="gantiTab('consent', event)"
             @if ($hanyaAssesmen) aria-disabled="true" title="Tidak dapat diakses oleh PMIK" @endif>
            <i class="fa-solid fa-file-signature"></i>
            <span id="tabConsentLabel">{{ $sudahConsent ? '✔ ' : '' }}General Consent</span>
        </div>

        <div class="ob-tab {{ ($hanyaAssesmen || !$sudahConsent) ? 'ob-tab-terkunci' : '' }}" id="ob-tab-btn-resume"
             onclick="gantiTab('resume', event)"
             @if ($hanyaAssesmen) aria-disabled="true" title="Tidak dapat diakses oleh PMIK" @endif>
            <i class="fa-solid fa-file-medical"></i> Resume Medis
        </div>
    </div>

    {{-- AREA CETAK RESEP --}}
    <div id="cetak-resep-area" class="cetak-resep-only">
        <div class="cetak-header">
            <img src="{{ asset('images/logo.png') }}" class="cetak-logo" alt="Logo Klinik">
            <div class="cetak-header-text">
                <h2>KLINIK RAWAT INAP MERAH PUTIH</h2>
                <p>Jl. Ronggo Warsito No. 98 A, Ngawi</p>
                <p>Telp: (0351) 745596</p>
            </div>
        </div>

        <table class="cetak-info-table">
            <tr>
                <td width="15%">Nama Pasien</td>
                <td width="2%">:</td>
                <td width="83%">{{ $pasien->nama_pasien ?? '-' }}</td>
            </tr>
            <tr>
                <td>No. R.M.</td>
                <td>:</td>
                <td>{{ $pasien->no_rm ?? '-' }}</td>
            </tr>
            <tr>
                <td>Umur / JK</td>
                <td>:</td>
                <td>{{ $umur }} / {{ $jenisKelamin }}</td>
            </tr>
            <tr>
                <td>Pemberi Resep</td>
                <td>:</td>
                <td>{{ $namaDokterObgyn !== '' ? $namaDokterObgyn : 'Dokter Poli Obgyn' }}</td>
            </tr>
        </table>

        <div class="cetak-divider"></div>
        <div class="cetak-title">RESEP</div>

        <div class="cetak-body">
            <div class="resep-rp">R/</div>
            <div class="resep-isi" id="resep-isi-plan"></div>
        </div>

        <div class="cetak-footer">
            <p>Ngawi, <span id="resep-tanggal"></span></p>
            <div class="cetak-signature">
                <p>{{ $namaDokterObgyn }}</p>
            </div>
        </div>
    </div>

    {{-- AREA CETAK INFORMED CONSENT (tersembunyi, hanya muncul saat print; tidak dirender untuk PMIK) --}}
    @unless ($hanyaAssesmen)
    <div id="cetak-ic-area" class="ic-cetak-only">
        <div class="icp-header">
            <img src="{{ asset('images/logo.png') }}" class="icp-logo" alt="Logo Klinik">
            <div class="icp-header-text">
                <h2>KLINIK RAWAT INAP MERAH PUTIH</h2>
                <p>Jl. Ronggo Warsito No. 98 A, Ngawi</p>
                <p>Telp: (0351) 745596</p>
            </div>
        </div>

        <div class="icp-title">
            PERSETUJUAN TINDAKAN KEDOKTERAN
            <span>(INFORMED CONSENT)</span>
        </div>

        <table class="icp-info">
            <tr>
                <td class="icp-info-label">Nama Pasien</td>
                <td class="icp-info-sep">:</td>
                <td class="icp-info-isi">{{ $pasien->nama_pasien ?? '-' }}</td>
                <td class="icp-info-label">No. R.M.</td>
                <td class="icp-info-sep">:</td>
                <td class="icp-info-isi">{{ $pasien->no_rm ?? '-' }}</td>
            </tr>
            <tr>
                <td class="icp-info-label">Tempat, Tgl Lahir</td>
                <td class="icp-info-sep">:</td>
                <td class="icp-info-isi">{{ ($pasien->tempat_lahir ?? '-') . ', ' . $tanggalLahir }}</td>
                <td class="icp-info-label">Umur / JK</td>
                <td class="icp-info-sep">:</td>
                <td class="icp-info-isi">{{ $umur }} / {{ $jenisKelamin }}</td>
            </tr>
        </table>

        <table class="icp-table">
            <thead>
                <tr>
                    <th>Informed Consent</th>
                    <th>Isi Informasi</th>
                    <th>Checklist</th>
                </tr>
            </thead>
            <tbody id="ic-cetak-body"></tbody>
        </table>

        <div class="icp-persetujuan">
            <div class="icp-subjudul">Pernyataan Persetujuan dan/ Penolakan</div>

            <div class="icp-keputusan" id="ic-cetak-keputusan"></div>

            <p class="icp-pernyataan">
                Dengan ini menyatakan telah memahami informasi yang telah diberikan.
            </p>

            <div class="icp-waktu">
                Ngawi, <span id="ic-cetak-tanggal"></span>, pukul <span id="ic-cetak-pukul"></span>
            </div>

            <table class="icp-ttd">
                <tr>
                    <td>
                        <div class="icp-ttd-judul">Pemberi Informasi (Dokter)</div>
                        <div class="icp-ttd-gambar" id="ic-cetak-ttd-dokter"></div>
                        <div class="icp-ttd-nama" id="ic-cetak-nama-dokter"></div>
                    </td>
                    <td>
                        <div class="icp-ttd-judul">Pasien/ Keluarga</div>
                        <div class="icp-ttd-gambar" id="ic-cetak-ttd-pasien"></div>
                        <div class="icp-ttd-nama" id="ic-cetak-nama-pasien"></div>
                    </td>
                    <td>
                        <div class="icp-ttd-judul">Saksi Klinik</div>
                        <div class="icp-ttd-gambar" id="ic-cetak-ttd-saksi"></div>
                        <div class="icp-ttd-nama" id="ic-cetak-nama-saksi"></div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
    @endunless

    {{-- TAB ASSESSMENT --}}
    <div id="tab-assessment" class="ob-tab-content active">

        <div class="ob-vitals-box" style="display:flex; align-items:center; gap:24px;">
            <div class="ob-vitals-grid" style="flex:1; min-width:0;">
                @foreach ($vitalFields as [$label, $name, $unit, $placeholder])
                    <div class="ob-vital-row">
                        <label>{{ $label }}</label>

                        @if ($name === 'hpht')
                            <input
                                type="date"
                                name="hpht"
                                {{ $bolehTtv ? '' : 'readonly' }}
                                max="{{ date('Y-m-d') }}"
                                title="Pilih tanggal HPHT"
                                value="{{ old('hpht', $ttv->hpht ?? '') }}"
                            >
                        @elseif ($name === 'uk')
                            <input
                                type="number"
                                name="uk"
                                {{ $bolehTtv ? '' : 'readonly' }}
                                min="0"
                                max="50"
                                placeholder="{{ $placeholder }}"
                                value="{{ old('uk', $ttv->usia_kehamilan ?? '') }}"
                            >
                        @else
                            <input
                                type="text"
                                name="{{ $name }}"
                                @if ($name === 'td') data-tekanan-darah inputmode="text" autocomplete="off" @endif
                                {{ $bolehTtv ? '' : 'readonly' }}
                                placeholder="{{ $placeholder }}"
                                value="{{ old($name, match ($name) {
                                    'td' => $ttv->tekanan_darah ?? '',
                                    'hr' => $ttv->heart_rate ?? '',
                                    'spo2' => $ttv->spo2 ?? '',
                                    'suhu' => $ttv->suhu ?? '',
                                    'rr' => $ttv->respiratory_rate ?? '',
                                    default => '',
                                }) }}"
                            >
                        @endif

                        <span class="ob-vital-unit">{{ $unit }}</span>
                    </div>
                @endforeach

            </div>

            @if ($bolehSubjOb)
                <div style="flex:0 0 auto; padding-right:8px;">
                    <input type="checkbox" id="chkVital" title="Centang untuk memasukkan TTV ke Objective"
                           style="width:18px; height:18px; margin:0; accent-color:#b81d24; cursor:pointer;">
                </div>
            @endif
        </div>

        <hr class="ob-divider">

        {{-- SOAP BERKOLOM --}}
        <div class="ob-soap-title">SOAP</div>

        <div class="ob-soap-box">
            @foreach ($soapBlok as [$kode, $name, $fields])
                <div class="ob-soap-row">
                    <div class="ob-soap-badge">{{ $kode }}</div>

                    <div class="ob-soap-group" data-target="{{ $name }}">
                        @foreach ($fields as $i => [$label, $ph])
                            <div class="ob-sf">
                                <label for="sf-{{ $name }}-{{ $i }}">{{ $label }}</label>
                                <textarea
                                    class="ob-sf-input"
                                    id="sf-{{ $name }}-{{ $i }}"
                                    data-label="{{ $label }}"
                                    rows="{{ $label === 'Resep Obat' ? 3 : 1 }}"
                                    placeholder="{{ $ph }}"
                                    {{ $soapReadonly($name) }}
                                >{{ old($soapKolom[$name][$i] ?? '', $soapKolom[$name][$i] ? ($assesmen->{$soapKolom[$name][$i]} ?? '') : '') }}</textarea>
                            </div>

                            {{-- Tombol Cetak (kiri) serta Rujuk dan Simpan (kanan) tepat di bawah kolom Resep Obat --}}
                            @if ($kode === 'P' && $label === 'Resep Obat')
                                <div class="ob-sf">
                                    <label>&nbsp;</label>
                                    <div class="ob-plan-aksi">
                                        <button
                                            type="button"
                                            class="ob-btn ob-btn-reset ob-btn-rujuk"
                                            onclick="cetakResep()"
                                        >
                                            <i class="fa-solid fa-print"></i> Cetak
                                        </button>

                                        <div class="ob-plan-kanan">
                                            @if ($bolehRujuk)
                                                <button
                                                    type="button"
                                                    class="ob-btn ob-btn-reset ob-btn-rujuk"
                                                    onclick="rujukPasien()"
                                                >
                                                    <i class="fa-solid fa-right-from-bracket"></i> Rujuk
                                                </button>
                                            @endif

                                            @if ($bolehSimpan)
                                                <button
                                                    type="button"
                                                    class="ob-btn ob-btn-simpan"
                                                    onclick="simpanKunjunganBaru()"
                                                >
                                                    <i class="fa-solid fa-floppy-disk"></i> Simpan
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- textarea asli (tersembunyi) tetap dipakai oleh JS & simpan --}}
                    <textarea
                        name="{{ $name }}"
                        class="ob-soap-hidden"
                        {{ $soapReadonly($name) }}
                    >{{ old($name, match ($name) {
                        'subjective' => $assesmen->subjek ?? '',
                        'objective' => $assesmen->objek ?? '',
                        'assessment' => $assesmen->assesmen ?? '',
                        default => $assesmen->plan ?? '',
                    }) }}</textarea>
                </div>
            @endforeach
        </div>

        <hr class="ob-divider">

        {{-- DIAGNOSIS --}}
        <div class="ob-diagnosa-title">Diagnosa</div>

        <div class="ob-diagnosa-box">
            <div class="ob-diagnosa-row">
                @foreach ($diagnosaFields as [$label, $placeholder])
                    @php
                        $jenis = strtolower($label);
                    @endphp

                    <div class="ob-search-field">
                        <label>{{ $label }}</label>

                        <div class="ob-search-inline" {!! $bolehDiagnosa ? '' : 'style="display:none"' !!}>
                            <div class="ob-search-box">
                                <input
                                    type="text"
                                    id="cari{{ $label }}"
                                    placeholder="{{ $placeholder }}"
                                    autocomplete="off"
                                    oninput="cariItem('{{ $jenis }}')"
                                    onfocus="cariItem('{{ $jenis }}')"
                                    onkeydown="if (event.key === 'Enter') {
                                        event.preventDefault();
                                        tambahDiagnosa('{{ $jenis }}');
                                    }"
                                >

                                <span class="ob-search-icon">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>

                                <div class="ob-dropdown" id="dropdown{{ $label }}"></div>
                            </div>

                            {{-- Tombol tanda dagger (†) dan asterisk (*), hanya untuk Penyakit --}}
                            @if ($jenis === 'penyakit')
                                <div class="ob-tanda-grup">
                                    <button
                                        type="button"
                                        class="ob-tanda-btn"
                                        id="btnDagger"
                                        title="Tandai sebagai kode etiologi (†)"
                                        onclick="toggleTanda('†')"
                                    >†</button>

                                    <button
                                        type="button"
                                        class="ob-tanda-btn"
                                        id="btnAsterisk"
                                        title="Tandai sebagai kode manifestasi (*)"
                                        onclick="toggleTanda('*')"
                                    >✱</button>
                                </div>
                            @endif

                            <div class="ob-check-box">
                                <span
                                    class="ob-check-icon"
                                    id="check{{ $label }}"
                                    role="button"
                                    title="Tambahkan {{ strtolower($label) }} ke daftar"
                                    onclick="tambahDiagnosa('{{ $jenis }}')"
                                >✓</span>
                            </div>
                        </div>

                        <div class="ob-diagnosa-list" id="list{{ $label }}"></div>
                    </div>
                @endforeach
            </div>
        </div>
        @include('partials.info-koding', [
            'poli' => 'obgyn',
            'idPendaftaran' => $id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null),
        ])
        
        <div class="ob-actions">
            @if($bolehSimpan)
            <button
                type="button"
                id="btnSimpanKunjungan"
                class="ob-btn ob-btn-simpan"
                onclick="simpanKunjunganBaru()"
            >
                <i class="fa-solid fa-floppy-disk"></i> Simpan
            </button>
            @endif
        </div>
    </div>

{{-- =====================================================================
     SEMUA FORMULIR DI BAWAH INI TIDAK DIRENDER UNTUK PMIK
     (Radiologi, Informed Consent, General Consent, Resume Medis, Rujukan, modal)
     Tabnya tetap tampil di atas, tetapi disamarkan dan tidak bisa diklik.
     ===================================================================== --}}
@unless ($hanyaAssesmen)

    {{-- TAB RADIOLOGI: READ ONLY --}}
    <div id="tab-radiologi" class="ob-tab-content">
        <div class="ob-radio-card ob-radio-readonly">
            <div class="ob-radio-title">Form Pemeriksaan</div>
            @if ($radDiubah)
                <div class="notif-rad-diubah" style="margin-bottom:12px;padding:10px 14px;border-radius:6px;background:#fff3cd;border:1px solid #f0c36d;color:#7a5200;font-size:13px">
                    Hasil radiologi ini diperbarui oleh Radiologi pada {{ $radDiubah }}.
                </div>
            @endif
            <div class="ob-radio-note">Halaman ini hanya untuk melihat hasil radiologi.</div>
            <div class="ob-radio-sub">Ceklist Periksa Radiologi</div>

            <div class="ob-checklist-grid">
                @foreach ($radiologiOptions as $opt)
                    <label class="ob-checklist-item">
                        <input
                            type="checkbox"
                            disabled
                            {{ in_array($opt, $radPemeriksaan) ? 'checked' : '' }}
                        >
                        {{ $opt }}
                    </label>
                @endforeach

                <label class="ob-checklist-item ob-checklist-lainnya">
                    <input
                        type="checkbox"
                        disabled
                        {{ $radLainnya !== '' ? 'checked' : '' }}
                    >
                    Lainnya

                    <input
                        type="text"
                        value="{{ $radLainnya }}"
                        placeholder="-"
                        readonly
                        disabled
                    >
                </label>
            </div>

            <div class="ob-radio-sub">Scan Hasil</div>

            <div class="ob-upload-box">
                @if ($radFile)
                    @php
                        $radDataUrl = str_starts_with($radFile, 'data:');
                        $radGambar  = preg_match('/^data:image\/|\.(jpe?g|png)$/i', $radFile);
                        $radPdf     = preg_match('/^data:application\/pdf|\.pdf$/i', $radFile);
                    @endphp
                    @if ($radGambar)
                        <img src="{{ $radFile }}" alt="Scan hasil radiologi" class="ob-scan-img">
                    @elseif ($radPdf)
                        <embed src="{{ $radFile }}" type="application/pdf" style="width:100%;height:420px;margin-bottom:10px">
                    @endif

                    <a href="{{ $radFile }}" class="ob-scan-link"
                       @if ($radDataUrl) download="scan-radiologi{{ $radPdf ? '.pdf' : '.png' }}" @else target="_blank" rel="noopener" @endif>
                        <i class="fa-solid fa-download"></i> {{ $radDataUrl ? 'Unduh scan hasil' : 'Buka scan hasil' }}
                    </a>
                @else
                    Belum ada scan hasil.
                @endif
            </div>

            <div class="ob-radio-sub">Hasil Pemeriksaan Radiologi</div>

            <textarea
                class="ob-hasil-textarea"
                rows="5"
                readonly
                placeholder="Belum ada hasil pemeriksaan radiologi."
            >{{ $radHasil }}</textarea>
        </div>
    </div>

    {{-- TAB INFORMED CONSENT --}}
    <div id="tab-informed" class="ob-tab-content">
        <div class="ob-ic-card">
            <div class="ob-ic-title">Informed Consent</div>

            <div class="ob-ic-table-wrap">
                <table class="ob-ic-table">
                    <thead>
                        <tr>
                            <th class="ob-ic-col-kategori">Informed Consent</th>
                            <th>Isi Informasi</th>
                            <th class="ob-ic-col-cek">Checklist</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($informedRows as [$kategori, $isi])
                            @php
                                $bisaDiisi = in_array(
                                    $kategori,
                                    ['Pertimbangan Pelayanan', 'Lain-lain']
                                );
                            @endphp

                            <tr>
                                <td>{{ $kategori }}</td>

                                <td>
                                    @if ($bisaDiisi)
                                        <input
                                            type="text"
                                            class="ob-ic-isi-bebas"
                                            name="informed_isi[{{ $kategori }}]"
                                            autocomplete="off"
                                            placeholder="Tuliskan di sini..."
                                            style="width:100%;box-sizing:border-box;padding:6px 10px;border:1px solid #ccc;border-radius:4px;font:inherit;"
                                        >
                                    @else
                                        {{ $isi }}
                                    @endif
                                </td>

                                <td class="ob-ic-cek">
                                    <input
                                        type="checkbox"
                                        name="informed_cek[]"
                                        value="{{ $kategori }}"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="ob-ic-persetujuan">
                <div class="ob-ic-subtitle">
                    Pernyataan Persetujuan dan/ Penolakan
                </div>

                <div class="ob-ic-radio">
                    <label>
                        <input
                            type="radio"
                            name="informed_keputusan"
                            value="setuju"
                            checked
                        >
                        Setuju
                    </label>

                    <label>
                        <input
                            type="radio"
                            name="informed_keputusan"
                            value="menolak"
                        >
                        Menolak
                    </label>
                </div>

                <div class="ob-ic-pernyataan">
                    Dengan ini menyatakan telah memahami informasi yang telah diberikan.
                </div>

                {{-- Nama dokter / pasien / saksi dipindah ke bawah tanda tangan masing-masing --}}
                <div class="ob-ic-form">
                    <div class="ob-ic-field">
                        <label>Tanggal Tindakan</label>
                        <input
                            type="date"
                            id="icTanggal"
                            name="informed_tanggal"
                        >
                    </div>

                    <div class="ob-ic-field">
                        <label>Pukul</label>
                        <input
                            type="time"
                            id="icPukul"
                            name="informed_pukul"
                        >
                    </div>
                </div>

                {{-- TANDA TANGAN
                     Klik kotak tanda tangan untuk membuka popup besar.
                     Nama terang berada tepat di bawah kotak tanda tangan. --}}
                <div class="ob-ttd-wrap">
                    <div class="ob-ttd-item">
                        <div class="ob-ttd-judul">Pemberi Informasi (Dokter)</div>

                        <div class="ob-ttd-area" id="areaTtdDokter" role="button" tabindex="0"
                             onclick="bukaModalTtd('ttdDokter')"
                             onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaModalTtd('ttdDokter'); }"
                             aria-label="Klik untuk membubuhkan tanda tangan dokter">
                            <span class="ob-ttd-placeholder" id="ttdDokterKosong">Klik untuk tanda tangan</span>
                            <img id="ttdDokterPreview" class="ob-ttd-preview" alt="Tanda tangan dokter" hidden>
                        </div>

                        <input
                            type="text"
                            id="icDokter"
                            name="informed_dokter"
                            class="ob-ttd-nama"
                            value="{{ $namaDokterObgyn }}"
                            placeholder="Nama terang dokter"
                            autocomplete="off"
                            {{ $namaDokterObgyn !== '' ? 'readonly' : '' }}
                        >
                        <div class="ob-ttd-nama-ket">Nama Dokter</div>

                        <a
                            href="#"
                            class="ob-ttd-hapus"
                            onclick="hapusTtd('ttdDokter'); return false;"
                        >Hapus tanda tangan</a>
                    </div>

                    <div class="ob-ttd-item">
                        <div class="ob-ttd-judul">Tanda Tangan Pasien/ Keluarga</div>

                        <div class="ob-ttd-area" id="areaTtdPasien" role="button" tabindex="0"
                             onclick="bukaModalTtd('ttdPasien')"
                             onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaModalTtd('ttdPasien'); }"
                             aria-label="Klik untuk membubuhkan tanda tangan pasien atau keluarga">
                            <span class="ob-ttd-placeholder" id="ttdPasienKosong">Klik untuk tanda tangan</span>
                            <img id="ttdPasienPreview" class="ob-ttd-preview" alt="Tanda tangan pasien atau keluarga" hidden>
                        </div>

                        <input
                            type="text"
                            id="icPasien"
                            name="informed_pasien"
                            class="ob-ttd-nama"
                            value="{{ $pasien->nama_pasien ?? '' }}"
                            placeholder="Nama terang pasien/ keluarga"
                            autocomplete="off"
                        >
                        <div class="ob-ttd-nama-ket">Nama Pasien/ Keluarga</div>

                        <a
                            href="#"
                            class="ob-ttd-hapus"
                            onclick="hapusTtd('ttdPasien'); return false;"
                        >Hapus tanda tangan</a>
                    </div>

                    <div class="ob-ttd-item">
                        <div class="ob-ttd-judul">Saksi Klinik</div>

                        <div class="ob-ttd-area" id="areaTtdSaksi" role="button" tabindex="0"
                             onclick="bukaModalTtd('ttdSaksi')"
                             onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaModalTtd('ttdSaksi'); }"
                             aria-label="Klik untuk membubuhkan tanda tangan saksi klinik">
                            <span class="ob-ttd-placeholder" id="ttdSaksiKosong">Klik untuk tanda tangan</span>
                            <img id="ttdSaksiPreview" class="ob-ttd-preview" alt="Tanda tangan saksi klinik" hidden>
                        </div>

                        <input
                            type="text"
                            id="icSaksi"
                            name="informed_saksi"
                            class="ob-ttd-nama"
                            placeholder="Nama terang saksi klinik"
                            autocomplete="off"
                        >
                        <div class="ob-ttd-nama-ket">Nama Saksi Klinik</div>

                        <a
                            href="#"
                            class="ob-ttd-hapus"
                            onclick="hapusTtd('ttdSaksi'); return false;"
                        >Hapus tanda tangan</a>
                    </div>
                </div>

                <div class="ob-ttd-aksi">
                    <button
                        type="button"
                        class="ob-btn ob-btn-reset ob-btn-rujuk"
                        onclick="cetakInformedConsent()"
                    >
                        <i class="fa-solid fa-print"></i> Cetak
                    </button>

                    <button
                        type="button"
                        class="ob-btn ob-btn-simpan"
                        onclick="simpanInformedConsent()"
                    >
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- TAB GENERAL CONSENT: formulir inline, disamakan dengan Poli Saraf --}}
    <div id="tab-consent" class="ob-tab-content">
        @include('pendaftaran.partials.general-consent', ['inline' => true])
    </div>

    <script>
        // Konfigurasi General Consent untuk kunjungan Poli Obgyn.
        // Data tersimpan dikirim ke partial agar seluruh isian lama dapat dipulihkan.
        window.GC_URL_SIMPAN = @json(route('poli.obgyn.general-consent.simpan'));
        window.GC_CSRF = @json(csrf_token());
        window.GC_ID_PENDAFTARAN = @json($id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null));
        window.GC_DATA_PASIEN = @json($gcData);
        window.GC_SUDAH_ADA = @json($sudahConsent);
    </script>

        {{-- TAB RESUME MEDIS (tampilan mengikuti Poli Syaraf) --}}
    @php
        // Kotak kode SNOMED CT hanya untuk admin dan pmik.
        $bolehSnomed = false; // tampilan SNOMED CT disembunyikan (semula: in_array(auth()->user()->role ?? null, ['admin', 'pmik']))

        $snomed = fn ($kunci) => !$bolehSnomed ? '' : (
            '<div class="rm-snomed" data-kunci="' . $kunci . '">' .
                '<div class="rm-snomed-isi">' .
                    '<div class="rm-snomed-judul"><i class="fa-solid fa-tag"></i> Kode SNOMED CT</div>' .
                    '<div class="rm-snomed-daftar"><span class="rm-snomed-kosong">Belum ada kode SNOMED CT</span></div>' .
                '</div>' .
                '<button type="button" class="rm-snomed-btn" onclick="tambahKodeSnomed(this)">Tambah Kode +</button>' .
            '</div>'
        );

        // [id, label, placeholder, kunci snomed]
        // "Assesmen" terisi otomatis dari SOAP bagian S (Subjective)
        $rmKiri = [
            ['rmKeluhan', 'Assesmen', 'Terisi otomatis dari SOAP bagian S...', 'keluhan'],
            ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk', '', 'kesadaran'],
            ['rmFisik', 'Pemeriksaan Fisik (Objektif)', '', 'fisik'],
            ['rmPenunjang', 'Pemeriksaan Penunjang (Radiologi/Lab)', '', 'penunjang'],
            ['rmDxUtama', 'Diagnosa Utama / Akhir', '', 'dx_utama'],
            ['rmDxSekunder', 'Diagnosa Sekunder', '', 'dx_sekunder'],
        ];

        // "Instruksi atau Rencana Tindak Lanjut" terisi otomatis dari SOAP bagian P (kolom Rencana Tindak Lanjut)
        $rmKanan = [
            ['rmTindakan', 'Tindakan Sesuai ICD-9-CM', '', 'tindakan'],
            ['rmTerapi', 'Terapi Obat yang Diberikan', '', 'terapi'],
            ['rmInstruksi', 'Instruksi atau Rencana Tindak Lanjut', 'Terisi otomatis dari SOAP bagian P (Rencana Tindak Lanjut)...', 'instruksi'],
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
        // Klinik hanya melayani rawat jalan, jadi pilihan "Meninggal" tidak disediakan.
        // Pilihan pertama ("Pilih ...") hanya petunjuk: disabled, tidak bisa dipilih kembali.
        $rmSelect = [
            ['rmPrognosis', 'Prognosis', 'Pilih prognosis',
                ['Ad bonam', 'Dubia ad bonam', 'Dubia ad malam', 'Ad malam']],
            ['rmKondisiKeluar', 'Kondisi Saat Meninggalkan Klinik', 'Pilih kondisi',
                ['Sembuh', 'Membaik', 'Belum sembuh']],
            ['rmCaraKeluar', 'Cara Keluar', 'Pilih cara keluar',
                ['Atas persetujuan dokter', 'Dirujuk', 'Atas permintaan sendiri', 'Pulang paksa']],
        ];

        // ---------- Identitas otomatis dari data pasien & pendaftaran ----------
        // Pendaftaran diambil dari database lewat $id_pendaftaran; yang pertama terisi dipakai.
        $rowPendaftaran = $pendaftaran ?? $kunjungan ?? $dataKunjungan ?? null;
        if (!$rowPendaftaran && !empty($id_pendaftaran)) {
            $tabelDaftar = 'pendaftaran';
            if (\Illuminate\Support\Facades\Schema::hasTable($tabelDaftar)) {
                $kolomKunci = \Illuminate\Support\Facades\Schema::hasColumn($tabelDaftar, 'id_pendaftaran') ? 'id_pendaftaran' : 'id';
                $rowPendaftaran = \Illuminate\Support\Facades\DB::table($tabelDaftar)->where($kolomKunci, $id_pendaftaran)->first();
            }
        }
        $sumberIdentitas = array_map(function ($o) {
            return is_array($o) ? $o : (method_exists($o, 'toArray') ? $o->toArray() : (array) $o);
        }, array_filter([$rowPendaftaran, $pasien ?? null]));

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

        $kolomIdentitas = [
            'alamat'        => ['alamat', 'alamat_lengkap', 'alamat_pasien'],
            'kelurahan'     => ['kelurahan', 'desa', 'kel', 'kelurahan_desa'],
            'kecamatan'     => ['kecamatan', 'kec'],
            'kota'          => ['kota', 'kabupaten', 'kota_kabupaten', 'kab_kota', 'kabupaten_kota'],
            'provinsi'      => ['provinsi', 'prov'],
            'kode_pos'      => ['kode_pos', 'kodepos', 'kd_pos'],
            'pembayaran'    => ['pembayaran', 'jenis_pembayaran', 'cara_bayar', 'jenis_bayar', 'penjamin', 'jaminan', 'jenis_pasien', 'tipe_pasien', 'cara_pembayaran', 'metode_pembayaran'],
            'tgl_kunjungan' => ['tgl_registrasi', 'tgl_kunjungan', 'tanggal_kunjungan', 'tgl_daftar', 'tanggal_daftar', 'tgl_pendaftaran', 'tanggal_pendaftaran', 'tgl_periksa', 'tanggal', 'created_at'],
            'pj_nama'       => ['pj_nama', 'nama_pj', 'penanggung_jawab', 'nama_penanggung_jawab', 'penanggungjawab', 'nama_penanggungjawab', 'pj', 'nama_wali', 'nama_keluarga'],
            'pj_hubungan'   => ['pj_hubungan', 'hubungan_pj', 'hub_pj', 'hubungan_penanggung_jawab', 'hubungan_penanggungjawab', 'hubungan_keluarga', 'hubungan'],
            'pj_jk'         => ['pj_jk', 'jk_pj', 'pj_jenis_kelamin', 'jenis_kelamin_pj'],
            'pj_hp'         => ['pj_hp', 'hp_pj', 'no_hp_pj', 'pj_no_hp', 'no_hp_penanggung_jawab', 'hp_penanggung_jawab', 'telp_pj', 'no_telp_pj', 'telp_penanggung_jawab', 'no_telp_penanggung_jawab'],
        ];
        $identitas = [];
        foreach ($kolomIdentitas as $kunci => $kolom) {
            $identitas[$kunci] = $ambilIdentitas($kolom);
        }
        $identitas['kode_pos'] = substr(preg_replace('/\D/', '', $identitas['kode_pos']), 0, 5);

        // Ubah tanggal/waktu apa pun menjadi format kolom datetime-local (tanggal + jam)
        $keDateTime = function ($nilai) {
            if (!is_scalar($nilai) || trim((string) $nilai) === '') {
                return '';
            }
            try {
                return \Carbon\Carbon::parse($nilai)->format('Y-m-d\TH:i');
            } catch (\Throwable $e) {
                return '';
            }
        };

        // Tanggal & jam masuk dari data pendaftaran (cadangan; yang utama dari General Consent, lihat di bawah).
        // Harus ada jamnya, bukan 00:00.
        $identitas['tgl_kunjungan'] = (function () use ($sumberIdentitas, $kolomIdentitas, $keDateTime) {
            $adaJam = fn ($v) => is_scalar($v)
                && preg_match('/\d{1,2}:\d{2}/', (string) $v)
                && !preg_match('/\b00:00(:00)?(\.\d+)?\b/', (string) $v);

            $kolomJam = ['jam_daftar', 'jam_kunjungan', 'jam_pendaftaran', 'waktu_daftar', 'waktu_kunjungan', 'jam', 'waktu'];

            // 1) nilai yang sudah memuat tanggal + jam sungguhan
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    if ($adaJam($row[$k] ?? null)) {
                        return $keDateTime($row[$k]);
                    }
                }
            }

            // 2) kolom tanggal + kolom jam terpisah
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    $tgl = $row[$k] ?? null;
                    if (!is_scalar($tgl) || trim((string) $tgl) === '') continue;
                    foreach ($kolomJam as $kj) {
                        $jam = $row[$kj] ?? null;
                        if (is_scalar($jam) && preg_match('/^\d{1,2}:\d{2}/', trim((string) $jam))) {
                            return $keDateTime(\Carbon\Carbon::parse($tgl)->format('Y-m-d') . ' ' . trim((string) $jam));
                        }
                    }
                }
            }

            // 3) hanya tanggal
            foreach ($sumberIdentitas as $row) {
                foreach ($kolomIdentitas['tgl_kunjungan'] as $k) {
                    $tgl = $row[$k] ?? null;
                    if (is_scalar($tgl) && trim((string) $tgl) !== '') return $keDateTime($tgl);
                }
            }

            return '';
        })();

        // ---------- Penanggung jawab: sumber berurutan (sama seperti Poli Syaraf) ----------
        // 1) $penanggungJawab dari controller, 2) $resumeMedis, 3) tabel pendaftaran
        // Resume tersimpan dari database (tabel resume_medis)
        $rm = $resumeMedis ?? \App\Http\Controllers\ResumeMedisController::ambil($id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null));
        $pj = $penanggungJawab ?? null;

        // ---------- Tgl./Jam Masuk dan Keluar (rawat jalan) ----------
        // Masuk  = tanggal + jam General Consent yang diisi saat pasien mendaftar.
        //          Cadangan: data resume tersimpan (bukan 00:00), lalu data pendaftaran.
        // Keluar = saat pasien selesai dilayani; terisi otomatis oleh JavaScript bila belum pernah tersimpan.
        $masukTersimpan = $keDateTime(data_get($rm, 'tgl_kunjungan'));
        if (str_ends_with($masukTersimpan, 'T00:00')) {
            $masukTersimpan = '';
        }

        $masukConsent = '';
        if (!empty($generalConsent)) {
            try {
                $tglGc = $generalConsent->tanggal ?? null;
                $jamGc = trim((string) ($generalConsent->jam ?? ''));

                if ($tglGc instanceof \DateTimeInterface) {
                    $tglGc = $tglGc->format('Y-m-d');
                } elseif (is_scalar($tglGc) && trim((string) $tglGc) !== '') {
                    $tglGc = \Carbon\Carbon::parse((string) $tglGc)->format('Y-m-d');
                } else {
                    $tglGc = null;
                }

                if ($tglGc) {
                    $masukConsent = $keDateTime($tglGc . ' ' . ($jamGc !== '' ? $jamGc : '00:00'));
                }
            } catch (\Throwable $e) {
                $masukConsent = '';
            }

            // Cadangan: waktu consent dibuat
            if ($masukConsent === '') {
                $masukConsent = $keDateTime($generalConsent->created_at ?? null);
            }
        }

        $nilaiMasuk = $masukConsent
            ?: ($masukTersimpan
                ?: $identitas['tgl_kunjungan']);

        $nilaiKeluar = $keDateTime(data_get($rm, 'tgl_keluar'));
        if (str_ends_with($nilaiKeluar, 'T00:00')) {
            $nilaiKeluar = '';
        }

        $normalJk = function ($v) {
            $v = strtolower(trim((string) $v));
            return in_array($v, ['l', 'laki-laki', 'laki laki', 'laki', 'pria', 'male', 'm', '1'], true) ? 'Laki-laki'
                : (in_array($v, ['p', 'perempuan', 'wanita', 'female', 'f', '2'], true) ? 'Perempuan' : '');
        };

        $pjNama     = data_get($pj, 'nama')     ?: data_get($rm, 'pj_nama')     ?: $identitas['pj_nama'];
        $pjHubungan = data_get($pj, 'hubungan') ?: data_get($rm, 'pj_hubungan') ?: $identitas['pj_hubungan'];
        $pjHp       = data_get($pj, 'no_hp')    ?: data_get($rm, 'pj_hp')       ?: $identitas['pj_hp'];
        $pjJk       = $normalJk(
            data_get($pj, 'jenis_kelamin') ?: data_get($rm, 'pj_jk') ?: $identitas['pj_jk']
        );
    @endphp

    <div id="tab-resume" class="ob-tab-content">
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
                            <input type="text" id="rmKelurahan" class="rm-input" value="{{ $identitas['kelurahan'] }}" placeholder="Kelurahan / Desa">
                            <input type="text" id="rmKecamatan" class="rm-input" value="{{ $identitas['kecamatan'] }}" placeholder="Kecamatan">
                        </div>
                    </div>

                    <div class="rm-line">
                        <span></span>
                        <div class="rm-split">
                            <input type="text" id="rmKota" class="rm-input" value="{{ $identitas['kota'] }}" placeholder="Kota / Kabupaten">
                            <input type="text" id="rmProvinsi" class="rm-input" value="{{ $identitas['provinsi'] }}" placeholder="Provinsi">
                        </div>
                    </div>

                    <div class="rm-line">
                        <label for="rmKodePos">Kode Pos</label>
                        <input type="text" id="rmKodePos" class="rm-input" value="{{ $identitas['kode_pos'] }}" inputmode="numeric" maxlength="5">
                    </div>

                    <div class="rm-line">
                        <label for="rmPembayaran">Pembayaran</label>
                        <input type="text" id="rmPembayaran" class="rm-input" value="{{ $identitas['pembayaran'] }}" placeholder="mis. BPJS / Umum">
                    </div>
                </div>

                <div class="rm-top-col">
                    <div class="rm-line rm-tgl">
                        <label for="rmTglKunjungan">Tgl. / Jam Masuk</label>
                        <input type="datetime-local" id="rmTglKunjungan" class="rm-input" title="Waktu pasien mendaftar" value="{{ $nilaiMasuk }}">
                    </div>

                    <div class="rm-line rm-tgl">
                        <label for="rmTglKeluar">Tgl. / Jam Keluar</label>
                        <input type="datetime-local" id="rmTglKeluar" class="rm-input" title="Waktu pasien selesai dilayani" value="{{ $nilaiKeluar }}">
                    </div>
                    <div class="rm-pj">
                        <div class="rm-pj-judul">Penanggung Jawab</div>

                        <div class="rm-pj-grid">
                            <label for="rmPjNama">Nama</label>
                            <input type="text" id="rmPjNama" class="rm-input" value="{{ $pjNama }}">

                            <label for="rmPjHubungan">Hubungan</label>
                            <input type="text" id="rmPjHubungan" class="rm-input" value="{{ $pjHubungan }}">

                            <label for="rmPjJk">Jenis Kelamin</label>
                            <select id="rmPjJk" class="rm-input">
                                <option value=""></option>
                                <option value="Laki-laki" {{ $pjJk === 'Laki-laki' ? 'selected' : '' }}>Laki-laki</option>
                                <option value="Perempuan" {{ $pjJk === 'Perempuan' ? 'selected' : '' }}>Perempuan</option>
                            </select>

                            <label for="rmPjHp">No. HP</label>
                            <input type="text" id="rmPjHp" class="rm-input" value="{{ $pjHp }}" inputmode="tel">
                        </div>
                    </div>
                </div>
            </div>

            {{-- RINGKASAN KLINIS & PENATALAKSANAAN --}}
            <div class="rm-bar">Ringkasan Klinis &amp; Penatalaksanaan</div>

            <div class="rm-cols">
                {{-- KOLOM KIRI --}}
                <div class="rm-col">
                    @foreach ($rmKiri as [$id, $label, $placeholder, $kunci])
                        <div class="rm-blok rm-grow">
                            <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                            <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}">{{ $id === 'rmPenunjang' ? $penunjangDefault : '' }}</textarea>
                            {!! $snomed($kunci) !!}
                        </div>
                    @endforeach
                </div>

                {{-- KOLOM KANAN --}}
                <div class="rm-col">
                    @foreach ($rmKanan as [$id, $label, $placeholder, $kunci])
                        <div class="rm-blok rm-grow">
                            <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                            <textarea id="{{ $id }}" class="rm-input" rows="2" placeholder="{{ $placeholder }}"></textarea>
                            {!! $snomed($kunci) !!}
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

                        {!! $snomed('edukasi') !!}
                    </div>

                    @foreach ($rmSelect as [$id, $label, $placeholder, $opsi])
                        <div class="rm-blok">
                            <label class="rm-lbl" for="{{ $id }}">{{ $label }}</label>
                            <select id="{{ $id }}" class="rm-input">
                                <option value="" disabled selected>{{ $placeholder }}</option>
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
                <div class="rm-ttd">
                    <div class="rm-ttd-label">Tanda tangan DPJP</div>
                    <div class="rm-ttd-area" role="button" tabindex="0"
                         onclick="bukaModalTtdDpjp()"
                         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); bukaModalTtdDpjp(); }"
                         aria-label="Klik untuk membubuhkan tanda tangan DPJP">
                        <img id="ttdDpjpPreview" class="rm-ttd-preview" alt="Pratinjau tanda tangan DPJP" hidden>
                    </div>
                    <div class="rm-ttd-nama" id="namaDpjp">{{ $namaDokterObgyn !== '' ? $namaDokterObgyn : '(Nama dokter belum diatur)' }}</div>
                    <button type="button" class="rm-ttd-hapus" onclick="hapusTtdDpjpTersimpan()">Hapus tanda tangan</button>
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
                    @if($bolehSimpanResume)
                    <button type="button" class="ob-btn ob-btn-simpan" id="btnSimpanResume" onclick="simpanResumeMedis()">
                        <i class="fa-solid fa-floppy-disk"></i> Simpan
                    </button>
                    @endif

                    <button type="button" class="ob-btn ob-btn-simpan" onclick="cetakResumeMedis()">
                        <i class="fa-solid fa-print"></i> Cetak
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- POPUP TANDA TANGAN DPJP --}}
    <div class="rm-ttd-modal-overlay" id="rmTtdModal" role="dialog" aria-modal="true" aria-labelledby="rmTtdModalJudul">
        <div class="rm-ttd-modal">
            <div class="rm-ttd-modal-head">
                <span id="rmTtdModalJudul">Tanda Tangan DPJP</span>
                <button type="button" class="rm-ttd-modal-close" onclick="tutupModalTtdDpjp()" aria-label="Tutup">&times;</button>
            </div>
            <div class="rm-ttd-modal-body">
                <p>Silakan bubuhkan tanda tangan pada area di bawah ini.</p>
                <div class="rm-ttd-canvas-wrap">
                    <canvas id="ttdDpjp" class="rm-ttd-canvas" width="560" height="260"></canvas>
                </div>
                <div class="rm-ttd-modal-actions">
                    <button type="button" class="rm-ttd-btn-hapus" onclick="hapusTtdDpjp()">Hapus</button>
                    <button type="button" class="rm-ttd-btn-batal" onclick="tutupModalTtdDpjp()">Batal</button>
                    <button type="button" class="rm-ttd-btn-simpan" onclick="simpanTtdDpjp()">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- POPUP TANDA TANGAN INFORMED CONSENT (dokter, pasien/ keluarga, saksi) --}}
    <div class="rm-ttd-modal-overlay" id="icTtdModal" role="dialog" aria-modal="true" aria-labelledby="icTtdModalJudul">
        <div class="rm-ttd-modal">
            <div class="rm-ttd-modal-head">
                <span id="icTtdModalJudul">Tanda Tangan</span>
                <button type="button" class="rm-ttd-modal-close" onclick="tutupModalTtd()" aria-label="Tutup">&times;</button>
            </div>
            <div class="rm-ttd-modal-body">
                <p>Silakan bubuhkan tanda tangan pada area di bawah ini.</p>
                <div class="rm-ttd-canvas-wrap">
                    <canvas id="icTtdCanvas" class="rm-ttd-canvas" width="900" height="440"></canvas>
                </div>
                <div class="rm-ttd-modal-actions">
                    <button type="button" class="rm-ttd-btn-hapus" onclick="hapusCanvasModalTtd()">Hapus</button>
                    <button type="button" class="rm-ttd-btn-batal" onclick="tutupModalTtd()">Batal</button>
                    <button type="button" class="rm-ttd-btn-simpan" onclick="simpanModalTtd()">Simpan</button>
                </div>
            </div>
        </div>
    </div>

    {{-- FORM RUJUKAN --}}
    <div id="view-rujukan">
        <div class="rj-box">
            <div class="rj-back">
                <button
                    type="button"
                    onclick="tutupRujukan()"
                    aria-label="Kembali"
                >
                    <i class="fa-solid fa-arrow-left"></i>
                </button>
            </div>

            <div class="rj-body">
                <div class="rj-grid">
                    <div class="rj-field">
                        <label>Poli Asal</label>
                        <input type="text" id="rjPoliAsal" value="Poli Obgyn" readonly>
                    </div>

                    <div class="rj-field">
                        <label>Tujuan</label>
                        <select id="rjTujuan">
                            <option value="">-- Pilih Poli --</option>
                            <option value="saraf">Poli Syaraf</option>
                            <option value="jantung">Poli Jantung</option>
                            <option value="jiwa">Poli Jiwa</option>
                            <option value="radiologi">Radiologi</option>
                        </select>
                    </div>

                    <div class="rj-field">
                        <label>Dokter Pengirim</label>
                        <input type="text" id="rjDokter" value="{{ $namaDokterObgyn !== '' ? $namaDokterObgyn : (auth()->user()->name ?? '') }}" readonly>
                    </div>

                    <div class="rj-field">
                        <label>Tanggal Rujuk</label>
                        <input type="date" id="rjTanggal">
                    </div>
                </div>
            </div>
        </div>

        <div class="rj-box">
            <div class="rj-title">Data Pasien</div>

            <div class="rj-body">
                @if ($pasien)
                    <div class="rj-grid">
                        <div class="rj-field">
                            <label>No RM</label>
                            <input type="text" value="{{ $pasien->no_rm }}" readonly>
                        </div>

                        <div class="rj-field">
                            <label>Tempat, Tgl Lahir</label>
                            <input
                                type="text"
                                value="{{ ($pasien->tempat_lahir ?? '-') . ', ' . $tanggalLahir }}"
                                readonly
                            >
                        </div>

                        <div class="rj-field">
                            <label>Nama</label>
                            <input type="text" value="{{ $pasien->nama_pasien }}" readonly>
                        </div>

                        <div class="rj-field">
                            <label>Umur</label>
                            <input type="text" value="{{ $umur }}" readonly>
                        </div>

                        <div class="rj-field">
                            <label>Jenis Kelamin</label>
                            <input type="text" value="{{ $jenisKelamin }}" readonly>
                        </div>

                        <div class="rj-field">
                            <label>No Hp</label>
                            <input type="text" value="{{ $pasien->no_hp ?? '-' }}" readonly>
                        </div>
                    </div>
                @else
                    <p class="teks-kosong">Data pasien tidak ditemukan.</p>
                @endif

                <div class="rj-grid rj-grid-mt">
                    <div>
                        <div class="rj-field rj-mb">
                            <label>Diagnosa</label>
                            <input type="text" id="rjDiagnosa" autocomplete="off">
                        </div>

                        <div class="rj-field rj-top">
                            <label>Alasan Rujuk</label>
                            <textarea id="rjAlasan"></textarea>
                        </div>
                    </div>

                    <div>
                        <div class="rj-cek-title">Checklist Periksa Radiologi</div>

                        @foreach (['Foto Thoraks', 'USG Abdomen', 'CT Scan', 'MRI', 'Rontgen'] as $opt)
                            <label class="rj-cek-item">
                                <input
                                    type="checkbox"
                                    name="rujuk_radiologi[]"
                                    value="{{ $opt }}"
                                >
                                {{ $opt }}
                            </label>
                        @endforeach

                        <label class="rj-cek-item">
                            <input
                                type="checkbox"
                                id="rjCekLainnya"
                                name="rujuk_radiologi[]"
                                value="Lainnya"
                            >
                            Lainnya

                            <input
                                type="text"
                                id="rjLainnya"
                                placeholder="(tuliskan)"
                                autocomplete="off"
                            >
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="rj-actions">
            <button type="button" class="rj-kirim" onclick="kirimRujukan()">
                KIRIM RUJUKAN
            </button>
        </div>
    </div>

@endunless

@endsection

@section('extra-js')
<script>
    // ===== Tekanan darah (Assessment): hanya angka dan satu garis miring =====
    // Format: maksimal 3 angka / 3 angka, mis. 120/80.
    function bersihkanTekananDarah(teks) {
        const bersih = teks.replace(/[^0-9\/]/g, '').replace(/^\/+/, '');
        const [sistol, ...sisa] = bersih.split('/');
        const hasil = sistol.slice(0, 3);

        return sisa.length ? hasil + '/' + sisa.join('').slice(0, 3) : hasil;
    }

    // Fase capture (true): nilai dibersihkan lebih dulu, sebelum dibaca listener lain
    // (teks TTV di Objective dan pengecekan data belum disimpan).
    // Berlaku untuk ketikan, paste, drag & drop, autocorrect, dan keyboard HP.
    document.addEventListener('input', function (e) {
        const el = e.target;
        if (!el.matches('[data-tekanan-darah]')) return;

        const asli  = el.value;
        const hasil = bersihkanTekananDarah(asli);
        if (hasil === asli) return;

        // Pertahankan posisi kursor saat karakter terlarang dibuang
        const kursor = bersihkanTekananDarah(asli.slice(0, el.selectionStart)).length;
        el.value = hasil;
        el.setSelectionRange(kursor, kursor);
    }, true);

    // ===========================================================
    // KONFIGURASI
    // ===========================================================
    const NO_RM_PASIEN = @json($pasien->no_rm ?? null);
    const ID_PENDAFTARAN = @json($id_pendaftaran ?? null);

    // Nama terang dokter DPJP Poli Obgyn
    const NAMA_DPJP = @json($namaDokterObgyn);

    // Resume Medis -> tabel resume_medis (lewat ResumeMedisController)
    const URL_SIMPAN_RESUME = @json(\Illuminate\Support\Facades\Route::has('poli.resume.store') ? route('poli.resume.store', 'obgyn') : url('/poli/resume-medis/obgyn'));
    const RESUME_TERSIMPAN  = @json(\App\Http\Controllers\ResumeMedisController::ambil($id_pendaftaran ?? ($pendaftaran->id_pendaftaran ?? null)));

    // true bila kunjungan ini sudah punya data asesmen di database.
    // false = pasien baru: wajib klik Simpan sebelum meninggalkan halaman.
    const SUDAH_ADA_ASSESMEN = @json($assesmen !== null);

    const URL_SIMPAN_TTV = @json(route('poli.obgyn.ttv.store'));
    const URL_SIMPAN_ASSESMEN = @json(route('poli.obgyn.assesmen.store'));
    const URL_UPDATE_STATUS = @json(route('poli.obgyn.status-periksa', ['id' => '__ID__']));
    const URL_HALAMAN_OBGYN = @json(route('poli.obgyn'));
    const URL_CARI = @json(url('/cari-kode'));
    const CSRF_TOKEN = @json(csrf_token());

    // Hak akses (dari server). Server tetap memeriksa ulang di route & controller.
    const ROLE_USER = @json($role);
    const BOLEH_TTV = @json($bolehTtv);
    const BOLEH_SO = @json($bolehSubjOb);
    const BOLEH_ASS_PLAN = @json($bolehAssPlan);
    const BOLEH_DIAGNOSA = @json($bolehDiagnosa);
    const BOLEH_CONSENT = @json($bolehConsent);
    const BOLEH_RESUME = @json($bolehResume);
    const BOLEH_SIMPAN = @json($bolehSimpan);
    const URL_KIRIM_RUJUKAN = @json(route('poli.obgyn.rujukan'));

    // true bila user hanya boleh membuka tab Assessment (PMIK).
    // Formulir lain tidak dirender server, jadi kode harus aman tanpa elemennya.
    const HANYA_ASSESMEN = @json($hanyaAssesmen);

    // Simpan informed consent dan data yang sudah tersimpan
    const URL_SIMPAN_INFORMED = @json(route('poli.obgyn.informed.simpan'));
    const DATA_INFORMED = @json($informedConsent ?? null);

    // Status consent yang sudah tersimpan dan disetujui.
    let informedConsentTersimpan = Boolean(
        DATA_INFORMED && DATA_INFORMED.keputusan === 'setuju'
    );

    // Bernilai true jika tombol Simpan menunggu consent
    // sebelum melanjutkan penyimpanan TTV dan asesmen.
    let lanjutSimpanSetelahConsent = false;

    // true hanya sesaat sebelum pindah halaman setelah Simpan / Rujuk berhasil.
    let izinkanKeluar = false;

    // ===========================================================
    // GENERAL CONSENT
    // Resume Medis terkunci sampai General Consent kunjungan ini tersimpan.
    // ===========================================================
    let SUDAH_CONSENT = @json($sudahConsent);
    const DATA_PASIEN_GC = @json($gcData);

    function bukaGeneralConsent() {
        if (typeof window.bukaConsent !== 'function') {
            alert('Formulir General Consent belum dimuat. Periksa partial General Consent.');
            return;
        }

        // Formulir sekarang tampil langsung di tab, jadi tidak perlu konfirmasi
        // menimpa data hanya untuk melihat isian yang sudah tersimpan.
        window.bukaConsent(DATA_PASIEN_GC);
    }

    // Dipanggil modal setelah consent berhasil tersimpan di server
    window.gcSetelahSimpan = function () {
        SUDAH_CONSENT = true;
        window.GC_SUDAH_ADA = true;

        // Tgl./Jam Masuk Resume Medis = saat General Consent baru saja disimpan
        const masuk = document.getElementById('rmTglKunjungan');
        if (masuk) masuk.value = formatDateTimeLokal(new Date());

        document.getElementById('ob-tab-btn-resume')?.classList.remove('ob-tab-terkunci');
        document.getElementById('ob-tab-btn-consent')?.classList.remove('belum-consent');

        const label = document.getElementById('tabConsentLabel');
        if (label) label.textContent = '✔ General Consent';

        const status = document.getElementById('gcStatusTeks');
        if (status) status.innerHTML = '<span style="color:#198754;font-weight:600;">✔ Sudah diisi</span> pada kunjungan ini.';

        const tombol = document.getElementById('btnConsent');
        if (tombol) tombol.innerHTML = '<i class="fa-solid fa-file-signature"></i> ✔ General Consent (isi ulang)';
    };

    // Membaca respons server dengan aman, supaya error HTML/500 terlihat jelas.
    async function bacaJson(response, namaProses) {
        const teks = await response.text();

        try {
            return JSON.parse(teks);
        } catch (e) {
            console.error(
                'Respons ' + namaProses + ' bukan JSON:',
                response.status,
                teks
            );

            throw new Error(
                'Server tidak mengirim respons JSON saat ' + namaProses +
                ' (status ' + response.status + '). Periksa route dan log Laravel.'
            );
        }
    }

    // ===========================================================
    // TAB
    // ===========================================================
    function gantiTab(tab, event) {
        // PMIK hanya boleh berada di tab Assessment (tab lain tampil tetapi tidak bisa diklik)
        if (HANYA_ASSESMEN && tab !== 'assessment') return;

        // Tab Informed Consent terkunci bila Tindakan Medis tidak berisi tindakan IUD
        if (tab === 'informed' && !tabInformedTerbuka()) {
            alert('Informed Consent hanya tersedia untuk tindakan KB IUD. Isi kolom Tindakan Medis dengan tindakan IUD (mis. "Pemasangan IUD") terlebih dahulu.');
            return;
        }

        // Resume Medis baru terbuka setelah General Consent kunjungan ini tersimpan
        if (tab === 'resume' && !SUDAH_CONSENT) {
            alert('Isi General Consent terlebih dahulu sebelum membuka Resume Medis.');
            return;
        }

        // Segarkan isi resume setiap kali tabnya dibuka
        if (tab === 'resume') isiResumeOtomatis();

        document.querySelectorAll('.ob-tab').forEach(el => {
            el.classList.remove('active');
        });

        document.querySelectorAll('.ob-tab-content').forEach(el => {
            el.classList.remove('active');
        });

        // Tombol tab diaktifkan lewat id, jadi tetap benar
        // walau gantiTab dipanggil dari kode (event = null).
        const tombolTab = document.getElementById('ob-tab-btn-' + tab);
        if (tombolTab) tombolTab.classList.add('active');

        const panel = document.getElementById('tab-' + tab);
        if (panel) panel.classList.add('active');
    }

    // Tab Informed Consent terbuka bila kolom "Tindakan Medis" (bagian P di SOAP)
    // berisi tindakan IUD. Kata kunci: iud, akdr (alat kontrasepsi dalam rahim), spiral.
    // Untuk menambah tindakan KB lain, tambahkan katanya di POLA_TINDAKAN_IUD.
    const POLA_TINDAKAN_IUD = /\b(iud|akdr|spiral)\b/i;

    function tabInformedTerbuka() {
        const teks = document.getElementById('sf-plan-0')?.value ?? '';
        return POLA_TINDAKAN_IUD.test(teks);
    }

    function cekTabInformed() {
        const buka = tabInformedTerbuka();
        const tab = document.getElementById('ob-tab-btn-informed');

        if (tab) {
            // PMIK: tab selalu samar. Role lain: samar bila Tindakan Medis tidak berisi IUD.
            tab.classList.toggle('ob-tab-terkunci', HANYA_ASSESMEN || !buka);
            tab.title = HANYA_ASSESMEN
                ? 'Tidak dapat diakses oleh PMIK'
                : (buka ? '' : 'Hanya tersedia bila Tindakan Medis berisi tindakan IUD');
        }

        // Jika tindakan IUD dihapus saat tab sedang terbuka, kembali ke Assessment
        const panel = document.getElementById('tab-informed');

        if (!buka && panel && panel.classList.contains('active')) {
            document.getElementById('ob-tab-btn-assessment').click();
        }
    }

    // ===========================================================
    // SOAP BERKOLOM
    // Format: "Label: isi" per baris. Isi yang lebih dari satu baris
    // (mis. Resep Obat) disimpan sebagai baris lanjutan di bawahnya.
    // ===========================================================

    function gabungSoap(group) {
        const target = document.querySelector('[name="' + group.dataset.target + '"]');
        if (!target) return;

        target.value = Array.from(group.querySelectorAll('.ob-sf-input'))
            .map(el => {
                const v = el.value.trim();
                return v ? el.dataset.label + ': ' + v : '';
            })
            .filter(Boolean)
            .join('\n');
    }

    // Isi ulang kolom kecil dari data tersimpan
    function isiSoapDariTersimpan() {
        document.querySelectorAll('.ob-soap-group').forEach(function (group) {
            const target = document.querySelector('[name="' + group.dataset.target + '"]');
            const inputs = Array.from(group.querySelectorAll('.ob-sf-input'));

            // Jika kolom individual sudah terisi dari database, jangan timpa
            // dengan format SOAP gabungan dari kolom lama.
            if (inputs.some(el => el.value.trim() !== '')) return;

            let teks = (target?.value ?? '').trim();
            if (!teks) return;

            // Data lama format "Tindak Lanjut :" / "Resep Obat :" diubah ke format baru
            if (group.dataset.target === 'plan') {
                const lama = teks.match(/^Tindak Lanjut :\s*\n?([\s\S]*?)\n*\s*Resep Obat :\s*\n?([\s\S]*)$/);

                if (lama) {
                    teks = 'Rencana Tindak Lanjut: ' + lama[1].trim().replace(/\s*\n\s*/g, ' ') +
                           '\nResep Obat: ' + lama[2].trim();
                }
            }

            let ada = false;
            let terakhir = null;

            teks.split('\n').forEach(function (baris) {
                const m = baris.match(/^(.+?):\s*(.*)$/);
                const el = m && inputs.find(i => i.dataset.label === m[1].trim());

                if (el) {
                    el.value = m[2];
                    terakhir = el;
                    ada = true;
                } else if (terakhir) {
                    // Baris lanjutan dari kolom sebelumnya
                    terakhir.value += '\n' + baris;
                }
            });

            // Data lama (teks bebas) masuk ke kolom pertama
            if (!ada && inputs[0]) inputs[0].value = teks;
        });
    }

    document.querySelectorAll('.ob-soap-group').forEach(function (group) {
        group.addEventListener('input', () => gabungSoap(group));
    });

    isiSoapDariTersimpan();

    // Tab Informed Consent ikut berubah setiap kali "Tindakan Medis" diketik
    document.getElementById('sf-plan-0')?.addEventListener('input', cekTabInformed);

    // ===========================================================
    // RESUME MEDIS
    // ===========================================================

    // ----- Tgl./Jam Keluar = saat pasien selesai dilayani -----
    // Format kolom datetime-local: YYYY-MM-DDTHH:mm
    function formatDateTimeLokal(d) {
        const dua = n => String(n).padStart(2, '0');
        return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate()) +
               'T' + dua(d.getHours()) + ':' + dua(d.getMinutes());
    }

    // Selama belum pernah tersimpan dan belum diubah manual, waktu keluar selalu mengikuti
    // waktu sekarang (setiap tab Resume dibuka dan saat Simpan ditekan).
    function perbaruiWaktuKeluar() {
        const el = document.getElementById('rmTglKeluar');
        if (!el) return;

        if (el.value === '' || el.dataset.otomatis === '1') {
            el.value = formatDateTimeLokal(new Date());
            el.dataset.otomatis = '1';
        }
    }

    document.getElementById('rmTglKeluar')?.addEventListener('input', function () {
        // Diubah manual oleh petugas: tidak ditimpa lagi
        this.dataset.otomatis = '';
    });

    // Kolom yang diisi otomatis dari SOAP / diagnosa / tindakan.
    // Selama belum diketik manual, isinya ikut diperbarui setiap
    // tab Resume Medis dibuka; setelah diketik, tidak ditimpa lagi.
    //   Assesmen                          <- SOAP bagian S
    //   Pemeriksaan Fisik                 <- SOAP bagian O
    //   Terapi Obat                       <- SOAP bagian P, hanya kolom Resep Obat
    //   Instruksi / Rencana Tindak Lanjut <- SOAP bagian P, hanya kolom Rencana Tindak Lanjut
    //   Dx Utama/Sekunder                 <- SOAP bagian A; bila sudah dikode PMIK, kodenya ditambahkan
    const FIELD_RESUME_OTOMATIS = [
        'rmKeluhan', 'rmFisik', 'rmTerapi', 'rmInstruksi',
        'rmDxUtama', 'rmDxSekunder', 'rmTindakan'
    ];

    FIELD_RESUME_OTOMATIS.forEach(function (id) {
        const el = document.getElementById(id);

        if (el) {
            el.addEventListener('input', function () {
                this.dataset.otomatis = '';
            });
        }
    });

    function isiResumeOtomatis() {
        // Waktu keluar mengikuti saat pasien selesai dilayani
        perbaruiWaktuKeluar();

        // Baca langsung dari kolom-kolom kecil SOAP ("Label: isi" per baris),
        // supaya tetap terisi walau kolom tersembunyi belum disinkronkan.
        // Bila kolom kecil kosong semua, pakai teks gabungan yang tersimpan.
        const dariSoap = function (nama) {
            const group = document.querySelector('.ob-soap-group[data-target="' + nama + '"]');
            const teks = group
                ? Array.from(group.querySelectorAll('.ob-sf-input'))
                    .map(function (el) {
                        const v = el.value.trim();
                        return v ? el.dataset.label + ': ' + v : '';
                    })
                    .filter(Boolean)
                    .join('\n')
                : '';

            return teks !== ''
                ? teks
                : (document.querySelector('[name="' + nama + '"]')?.value ?? '').trim();
        };

        const dariId = id => (document.getElementById(id)?.value ?? '').trim();

        // Kode penyakit disertai tanda † / * bila ada, mis. "A18.0† — Tuberkulosis ..."
        const teksKode = item => (item.kode ?? '') + (item.tanda ?? '') + ' — ' + (item.nama ?? '');

        // Diagnosa dari bagian A; bila sudah dikode, kodenya ditambahkan di belakangnya
        const gabungDx = function (teksA, daftarKode) {
            const kode = daftarKode.map(teksKode).join('; ');
            if (kode === '') return teksA;
            return teksA !== '' ? teksA + ' (' + kode + ')' : kode;
        };

        const isi = (id, nilai) => {
            const el = document.getElementById(id);

            if (!el) return;

            if (el.value.trim() === '' || el.dataset.otomatis === '1') {
                el.value = nilai;
                el.dataset.otomatis = nilai ? '1' : '';
            }
        };

        const penyakit = diagnosaTerpilih.penyakit;
        const tindakan = diagnosaTerpilih.tindakan;

        isi('rmKeluhan', dariSoap('subjective'));
        isi('rmFisik', dariSoap('objective'));
        isi('rmTerapi', dariId('sf-plan-4'));
        // Instruksi / Rencana Tindak Lanjut: hanya kolom "Rencana Tindak Lanjut" di bagian P
        isi('rmInstruksi', dariId('sf-plan-2'));
        isi('rmDxUtama', gabungDx(dariId('sf-assessment-0'), penyakit.slice(0, 1)));
        isi('rmDxSekunder', gabungDx(dariId('sf-assessment-1'), penyakit.slice(1)));
        isi('rmTindakan', tindakan.map(teksKode).join('\n'));
    }

    // Data Resume Medis untuk disimpan (nama kunci = kolom tabel resume_medis).
    function kumpulkanResume() {
        isiResumeOtomatis();

        const n = id => (document.getElementById(id)?.value ?? '').trim();

        const snomed = {};

        document.querySelectorAll('#tab-resume .rm-snomed').forEach(function (kotak) {
            snomed[kotak.dataset.kunci] = Array.from(
                kotak.querySelectorAll('.rm-snomed-chip')
            ).map(chip => chip.dataset.kode);
        });

        const edukasi = Array.from(
            document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]:checked')
        ).map(c => c.value);

        return {
            id_pendaftaran: Number(ID_PENDAFTARAN),
            alamat: n('rmAlamat'),
            kelurahan: n('rmKelurahan'),
            kecamatan: n('rmKecamatan'),
            kota: n('rmKota'),
            provinsi: n('rmProvinsi'),
            kode_pos: n('rmKodePos'),
            pembayaran: n('rmPembayaran'),
            tgl_kunjungan: n('rmTglKunjungan') || null,
            tgl_keluar: n('rmTglKeluar') || null,
            pj_nama: n('rmPjNama'),
            pj_hubungan: n('rmPjHubungan'),
            pj_jk: n('rmPjJk'),
            pj_hp: n('rmPjHp'),
            keluhan: n('rmKeluhan'),
            kesadaran: n('rmKesadaran'),
            fisik: n('rmFisik'),
            penunjang: n('rmPenunjang'),
            dx_utama: n('rmDxUtama'),
            dx_sekunder: n('rmDxSekunder'),
            tindakan: n('rmTindakan'),
            terapi: n('rmTerapi'),
            instruksi: n('rmInstruksi'),
            edukasi: edukasi,
            prognosis: n('rmPrognosis'),
            kondisi_keluar: n('rmKondisiKeluar'),
            cara_keluar: n('rmCaraKeluar'),
            snomed: snomed,
            tanggal_ttd: n('rmTglTtd') || null,
            jam_ttd: n('rmJamTtd') || null,
            ttd_dpjp: ttdDpjpTerisi ? ttdDpjpData : null,
            // Nama terang = dokter penanggung jawab (DPJP) yang dipilih di pendaftaran kunjungan ini
            nama_dpjp: NAMA_DPJP || null
        };
    }

    // Simpan Resume Medis ke database
    // Semua bagian Resume Medis wajib terisi sebelum boleh disimpan.
    // Bila ada bagian yang memang boleh kosong, hapus barisnya dari daftar ini.
    const RESUME_WAJIB = [
        ['rmAlamat', 'Alamat'],
        ['rmKelurahan', 'Kelurahan / Desa'],
        ['rmKecamatan', 'Kecamatan'],
        ['rmKota', 'Kota / Kabupaten'],
        ['rmProvinsi', 'Provinsi'],
        ['rmKodePos', 'Kode Pos'],
        ['rmPembayaran', 'Pembayaran'],
        ['rmTglKunjungan', 'Tgl. / Jam Masuk'],
        ['rmTglKeluar', 'Tgl. / Jam Keluar'],
        ['rmPjNama', 'Penanggung Jawab: Nama'],
        ['rmPjHubungan', 'Penanggung Jawab: Hubungan'],
        ['rmPjJk', 'Penanggung Jawab: Jenis Kelamin'],
        ['rmPjHp', 'Penanggung Jawab: No. HP'],
        ['rmKeluhan', 'Assesmen'],
        ['rmKesadaran', 'Tingkat Kesadaran Pasien Masuk'],
        ['rmFisik', 'Pemeriksaan Fisik (Objektif)'],
        ['rmPenunjang', 'Pemeriksaan Penunjang'],
        ['rmDxUtama', 'Diagnosa Utama / Akhir'],
        ['rmDxSekunder', 'Diagnosa Sekunder'],
        ['rmTindakan', 'Tindakan Sesuai ICD-9-CM'],
        ['rmTerapi', 'Terapi Obat yang Diberikan'],
        ['rmInstruksi', 'Instruksi atau Rencana Tindak Lanjut'],
        ['rmPrognosis', 'Prognosis'],
        ['rmKondisiKeluar', 'Kondisi Saat Meninggalkan Klinik'],
        ['rmCaraKeluar', 'Cara Keluar'],
        ['rmTglTtd', 'Tanggal (tanda tangan)'],
        ['rmJamTtd', 'Jam (tanda tangan)']
    ];

    function periksaResumeLengkap() {
        isiResumeOtomatis();

        const kosong = [];
        let pertama = null;

        RESUME_WAJIB.forEach(function ([id, label]) {
            const el = document.getElementById(id);
            if (!el) return;

            const belum = el.value.trim() === '';
            el.style.borderColor = belum ? '#c8102e' : '';

            if (belum) {
                kosong.push(label);
                if (!pertama) pertama = el;
            }
        });

        if (!document.querySelector('#tab-resume input[name="rm_edukasi[]"]:checked')) {
            kosong.push('Edukasi (pilih minimal satu)');
        }

        if (!ttdDpjpTerisi) kosong.push('Tanda tangan DPJP');
        if (!NAMA_DPJP) kosong.push('Nama dokter DPJP (belum terbaca dari pendaftaran)');

        if (kosong.length) {
            alert('Resume Medis belum dapat disimpan. Lengkapi bagian berikut:\n- ' + kosong.join('\n- '));
            if (pertama) pertama.focus();
            return false;
        }

        return true;
    }

    // Garis merah hilang begitu bagian yang kosong diisi
    document.querySelectorAll('#tab-resume .rm-input').forEach(function (el) {
        ['input', 'change'].forEach(function (ev) {
            el.addEventListener(ev, function () { el.style.borderColor = ''; });
        });
    });

    async function simpanResumeMedis() {
        if (!URL_SIMPAN_RESUME || !ID_PENDAFTARAN) {
            alert('Data kunjungan (id pendaftaran) tidak ditemukan.');
            return;
        }

        if (!periksaResumeLengkap()) return;

        const tombol = document.getElementById('btnSimpanResume');
        const labelAsal = tombol ? tombol.innerHTML : '';

        if (tombol) {
            tombol.disabled = true;
            tombol.textContent = 'Menyimpan...';
        }

        try {
            const res = await fetch(URL_SIMPAN_RESUME, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(kumpulkanResume())
            });
            const hasil = await res.json().catch(() => ({}));

            if (res.ok) {
                // Nama server (user login) hanya dipakai bila dokter pendaftaran tidak ditemukan
                if (hasil.ttd_nama && !NAMA_DPJP) {
                    const nm = document.getElementById('namaDpjp');
                    if (nm) nm.textContent = hasil.ttd_nama;
                }
                alert(hasil.message || hasil.pesan || 'Resume medis berhasil disimpan.');
            } else if (res.status === 422 && hasil.errors) {
                alert('Periksa isian:\n- ' + Object.values(hasil.errors).flat().join('\n- '));
            } else if (res.status === 419) {
                alert('Sesi habis. Muat ulang halaman lalu coba lagi.');
            } else if (res.status === 401) {
                alert('Anda belum login / sesi login habis.');
            } else if (res.status === 403) {
                alert('Anda tidak berhak menyimpan Resume Medis.');
            } else {
                alert(hasil.message || 'Gagal menyimpan resume medis.');
            }
        } catch (e) {
            console.error('Gagal menyimpan Resume Medis:', e);
            alert('Tidak dapat terhubung ke server.');
        } finally {
            if (tombol) {
                tombol.disabled = false;
                tombol.innerHTML = labelAsal;
            }
        }
    }

    // Tombol "Tambah Kode +" (sementara pakai kotak isian sederhana)
    function tambahKodeSnomed(tombol) {
        const kotak = tombol.closest('.rm-snomed');
        const daftar = kotak.querySelector('.rm-snomed-daftar');

        const kode = (prompt('Masukkan kode SNOMED CT:') || '').trim();

        if (!kode) return;

        const kosong = daftar.querySelector('.rm-snomed-kosong');
        if (kosong) kosong.remove();

        const chip = document.createElement('span');
        chip.className = 'rm-snomed-chip';
        chip.dataset.kode = kode;
        chip.appendChild(document.createTextNode(kode));

        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.textContent = '×';
        hapus.setAttribute('aria-label', 'Hapus kode');

        hapus.addEventListener('click', function () {
            chip.remove();

            if (!daftar.querySelector('.rm-snomed-chip')) {
                const teks = document.createElement('span');
                teks.className = 'rm-snomed-kosong';
                teks.textContent = 'Belum ada kode SNOMED CT';
                daftar.appendChild(teks);
            }
        });

        chip.appendChild(hapus);
        daftar.appendChild(chip);
    }

    // Cetak: membuka jendela berisi isi resume + tanda tangan + nama terang DPJP
    function cetakResumeMedis() {
        const d = kumpulkanResume();
        const esc = x => String(x == null ? '' : x).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
        const teks = x => (x ? esc(x).replace(/\n/g, '<br>') : '-');
        const tgl = function (x) {
            if (!x) return '-';
            const p = String(x).split('-');
            return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : esc(x);
        };
        // Tanggal + jam dari nilai datetime-local (YYYY-MM-DDTHH:mm)
        const tglJam = function (x) {
            if (!x) return '-';
            const bagian = String(x).split('T');
            return bagian[1] ? tgl(bagian[0]) + ' ' + esc(bagian[1]) : tgl(bagian[0]);
        };
        const baris = (label, isi) => '<tr><td class="l">' + label + '</td><td>' + isi + '</td></tr>';

        const alamatLengkap = [d.alamat, d.kelurahan, d.kecamatan, d.kota, d.provinsi, d.kode_pos]
            .filter(Boolean).join(', ');
        const ttdGambar = d.ttd_dpjp
            ? '<img src="' + d.ttd_dpjp + '" style="height:90px">'
            : '<div style="height:90px"></div>';
        const namaTerang = NAMA_DPJP
            ? esc(NAMA_DPJP)
            : (ttdDpjpTerisi
                ? esc(document.getElementById('namaDpjp')?.textContent || '')
                : '..............................');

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
            '<h2>RESUME MEDIS - POLI OBGYN</h2>' +
            '<table>' +
            baris('No. RM', esc(NO_RM_PASIEN || '-')) +
            baris('Alamat', teks(alamatLengkap)) +
            baris('Pembayaran', teks(d.pembayaran)) +
            baris('Tgl. / Jam Masuk', tglJam(d.tgl_kunjungan)) +
            baris('Tgl. / Jam Keluar', tglJam(d.tgl_keluar)) +
            baris('Penanggung Jawab',
                teks([d.pj_nama, d.pj_hubungan && '(' + d.pj_hubungan + ')', d.pj_jk, d.pj_hp].filter(Boolean).join(' - '))) +
            '</table>' +
            '<h3>Ringkasan Klinis &amp; Penatalaksanaan</h3>' +
            '<table>' +
            baris('Assesmen', teks(d.keluhan)) +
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
        setTimeout(function () { w.print(); }, 400);
    }

    // ----- Tanda tangan DPJP: popup canvas (sama dengan Poli Syaraf) -----
    let ttdDpjpTerisi = false;
    let ttdDpjpData = null;
    let ttdDpjpGambar = false;
    let ttdDpjpDihapus = false;

    (function () {
        const canvas = document.getElementById('ttdDpjp');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        let menggambar = false;

        ctx.lineWidth = 2;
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
            menggambar = true;
            ttdDpjpGambar = true;
            canvas.setPointerCapture(e.pointerId);

            const p = posisi(e);
            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(p.x + 0.1, p.y + 0.1);
            ctx.stroke();
        });

        canvas.addEventListener('pointermove', function (e) {
            if (!menggambar) return;
            const p = posisi(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        });

        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) {
            canvas.addEventListener(ev, function () { menggambar = false; });
        });
    })();

    function bukaModalTtdDpjp() {
        const modal = document.getElementById('rmTtdModal');
        const canvas = document.getElementById('ttdDpjp');
        if (!modal || !canvas) return;

        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Muat tanda tangan terakhir ke kanvas agar dapat dilanjutkan atau diperbaiki.
        if (ttdDpjpData) {
            const gambar = new Image();
            gambar.onload = function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(gambar, 0, 0, canvas.width, canvas.height);
            };
            gambar.src = ttdDpjpData;
        }

        ttdDpjpGambar = false;
        ttdDpjpDihapus = false;
        modal.classList.add('aktif');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalTtdDpjp() {
        const modal = document.getElementById('rmTtdModal');
        if (!modal) return;
        modal.classList.remove('aktif');
        document.body.style.overflow = '';
    }

    function simpanTtdDpjp() {
        const canvas = document.getElementById('ttdDpjp');
        if (!canvas) return;

        if (!ttdDpjpGambar && !ttdDpjpData && !ttdDpjpDihapus) {
            alert('Silakan bubuhkan tanda tangan terlebih dahulu.');
            return;
        }

        if (ttdDpjpDihapus) {
            ttdDpjpData = null;
        } else if (ttdDpjpGambar) {
            ttdDpjpData = canvas.toDataURL('image/png');
        }

        ttdDpjpTerisi = !!ttdDpjpData;
        perbaruiPratinjauTtdDpjp();
        tutupModalTtdDpjp();
    }

    function perbaruiPratinjauTtdDpjp() {
        const preview = document.getElementById('ttdDpjpPreview');
        if (!preview) return;

        if (ttdDpjpData) {
            preview.src = ttdDpjpData;
            preview.hidden = false;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
        }
    }

    function hapusTtdDpjpTersimpan() {
        ttdDpjpData = null;
        ttdDpjpTerisi = false;
        ttdDpjpGambar = false;
        ttdDpjpDihapus = true;

        const canvas = document.getElementById('ttdDpjp');
        if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        perbaruiPratinjauTtdDpjp();
    }

    function hapusTtdDpjp() {
        const canvas = document.getElementById('ttdDpjp');
        if (!canvas) return;

        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        ttdDpjpGambar = false;
        ttdDpjpDihapus = true;
    }

    // Tutup popup bila area gelap di luar kotak diklik, atau tombol Esc ditekan.
    document.getElementById('rmTtdModal')?.addEventListener('click', function (e) {
        if (e.target === this) tutupModalTtdDpjp();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            tutupModalTtdDpjp();
            tutupModalTtd();
        }
    });

    // ----- Muat Resume Medis yang sudah tersimpan di database -----
    // Tgl./Jam Masuk dan Keluar dihitung server (lihat blok @php Resume Medis), jadi dilewati di sini.
    (function () {
        const r = RESUME_TERSIMPAN;
        if (!r) return;

        const PETA = {
            rmAlamat: 'alamat', rmKelurahan: 'kelurahan', rmKecamatan: 'kecamatan',
            rmKota: 'kota', rmProvinsi: 'provinsi', rmKodePos: 'kode_pos',
            rmPembayaran: 'pembayaran',
            rmPjNama: 'pj_nama', rmPjHubungan: 'pj_hubungan', rmPjJk: 'pj_jk', rmPjHp: 'pj_hp',
            rmKeluhan: 'keluhan', rmKesadaran: 'kesadaran', rmFisik: 'fisik',
            rmPenunjang: 'penunjang', rmDxUtama: 'dx_utama', rmDxSekunder: 'dx_sekunder',
            rmTindakan: 'tindakan', rmTerapi: 'terapi', rmInstruksi: 'instruksi',
            rmPrognosis: 'prognosis', rmKondisiKeluar: 'kondisi_keluar', rmCaraKeluar: 'cara_keluar',
            rmTglTtd: 'tanggal_ttd', rmJamTtd: 'jam_ttd'
        };

        Object.keys(PETA).forEach(function (id) {
            const el = document.getElementById(id);
            const v = r[PETA[id]];
            if (el && v !== null && v !== undefined && v !== '') {
                el.value = v;
                el.dataset.otomatis = '';   // isian tersimpan tidak ditimpa isian otomatis
            }
        });

        (r.edukasi || []).forEach(function (val) {
            document.querySelectorAll('#tab-resume input[name="rm_edukasi[]"]').forEach(function (c) {
                if (c.value === val) c.checked = true;
            });
        });

        // Kode SNOMED CT: { kunci: [kode, ...] }
        const sn = r.snomed;
        if (sn && typeof sn === 'object' && !Array.isArray(sn)) {
            Object.keys(sn).forEach(function (kunci) {
                const kotak = document.querySelector('#tab-resume .rm-snomed[data-kunci="' + kunci + '"]');
                const daftar = kotak?.querySelector('.rm-snomed-daftar');
                if (!daftar || !Array.isArray(sn[kunci]) || !sn[kunci].length) return;

                daftar.querySelector('.rm-snomed-kosong')?.remove();

                sn[kunci].forEach(function (kode) {
                    const chip = document.createElement('span');
                    chip.className = 'rm-snomed-chip';
                    chip.dataset.kode = kode;
                    chip.appendChild(document.createTextNode(kode));

                    const hapus = document.createElement('button');
                    hapus.type = 'button';
                    hapus.textContent = '×';
                    hapus.setAttribute('aria-label', 'Hapus kode');
                    hapus.addEventListener('click', function () {
                        chip.remove();
                        if (!daftar.querySelector('.rm-snomed-chip')) {
                            const teks = document.createElement('span');
                            teks.className = 'rm-snomed-kosong';
                            teks.textContent = 'Belum ada kode SNOMED CT';
                            daftar.appendChild(teks);
                        }
                    });
                    chip.appendChild(hapus);
                    daftar.appendChild(chip);
                });
            });
        }

        if (r.ttd_dpjp) {
            ttdDpjpData = r.ttd_dpjp;
            ttdDpjpTerisi = true;
            perbaruiPratinjauTtdDpjp();
            if (r.ttd_nama && !NAMA_DPJP) {
                const nm = document.getElementById('namaDpjp');
                if (nm) nm.textContent = r.ttd_nama;
            }
        }
    })();

    // Tanggal dan jam tanda tangan terisi sekarang; Tgl./Jam Keluar diisi perbaruiWaktuKeluar()
    (function () {
        const d = new Date();
        const dua = n => String(n).padStart(2, '0');
        const hariIni = d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate());

        const tglTtd = document.getElementById('rmTglTtd');
        if (tglTtd && !tglTtd.value) tglTtd.value = hariIni;

        const jam = document.getElementById('rmJamTtd');
        if (jam && !jam.value) jam.value = dua(d.getHours()) + ':' + dua(d.getMinutes());

        perbaruiWaktuKeluar();
    })();

    // ===========================================================
    // CETAK (resep & informed consent)
    // Area cetak dipindah ke <body> sementara agar hanya area itu
    // yang tampil di kertas, lalu dikembalikan setelah dialog print
    // ditutup (afterprint).
    // ===========================================================
    let areaCetakAktif = null;

    function siapkanCetak(idArea, kelasMode) {
        const area = document.getElementById(idArea);

        areaCetakAktif = {
            area: area,
            parent: area.parentNode,
            next: area.nextSibling
        };

        document.body.appendChild(area);
        document.body.classList.add(kelasMode);
    }

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('cetak-resep-mode', 'cetak-ic-mode');

        if (!areaCetakAktif) return;

        const { area, parent, next } = areaCetakAktif;

        if (next) {
            parent.insertBefore(area, next);
        } else {
            parent.appendChild(area);
        }

        areaCetakAktif = null;
    });

    function tanggalIndonesia(tanggal) {
        return tanggal.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    // Cetak resep: yang dicetak hanya isi kolom "Resep Obat" di bagian P.
    function cetakResep() {
        const resepEl = document.getElementById('sf-plan-4');
        const resepObat = resepEl ? resepEl.value.trim() : '';

        if (!resepObat) {
            alert('Isi kolom Resep Obat dulu sebelum mencetak resep.');
            return;
        }

        const isiPlan = document.getElementById('resep-isi-plan');
        isiPlan.style.whiteSpace = 'pre-wrap';
        isiPlan.innerText = resepObat;

        document.getElementById('resep-tanggal').innerText = tanggalIndonesia(new Date());

        siapkanCetak('cetak-resep-area', 'cetak-resep-mode');

        window.print();
    }

    // ===========================================================
    // RUJUKAN
    // ===========================================================
    function rujukPasien() {
        if (!NO_RM_PASIEN) {
            alert('Data pasien tidak ditemukan.');
            return;
        }

        const tgl = document.getElementById('rjTanggal');

        // Form rujukan tidak dirender untuk PMIK
        if (!tgl) return;

        if (!tgl.value) {
            const d = new Date();

            tgl.value =
                d.getFullYear() + '-' +
                String(d.getMonth() + 1).padStart(2, '0') + '-' +
                String(d.getDate()).padStart(2, '0');
        }

        // Diagnosa rujukan otomatis dari diagnosa penyakit di form Assessment
        const rjDx = document.getElementById('rjDiagnosa');

        // 1) daftar penyakit yang sudah ditambahkan (✓)
        const daftarDx = diagnosaTerpilih.penyakit
            .map(item => item.kode + (item.tanda ?? '') + ' — ' + item.nama);

        // 2) penyakit yang sudah dipilih dari pencarian tapi belum di-✓
        if (pilihan.penyakit) {
            const teksPilihan = pilihan.penyakit.kode + ' — ' + pilihan.penyakit.nama;
            if (!daftarDx.includes(teksPilihan)) daftarDx.push(teksPilihan);
        }

        let teksDx = daftarDx.join('; ');

        // 3) jika belum ada, pakai isian Dx Utama (lalu Dx Sekunder) di kolom A, tanpa labelnya
        if (!teksDx) {
            const isi = id => (document.getElementById(id)?.value ?? '').trim();
            teksDx = isi('sf-assessment-0') || isi('sf-assessment-1');
        }

        // Data lama yang hanya tersimpan gabungan: buang label "Dx Utama:" / "Dx Sekunder:"
        if (!teksDx) {
            teksDx = (document.querySelector('[name="assessment"]')?.value ?? '')
                .replace(/Dx\s*(Utama|Sekunder)\s*:\s*/gi, '')
                .trim()
                .replace(/\n+/g, '; ');
        }

        rjDx.value = teksDx;
        // terkunci jika terisi otomatis; jika kosong tetap bisa diketik manual
        rjDx.readOnly = teksDx !== '';

        document.body.classList.add('mode-rujukan');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function tutupRujukan() {
        document.body.classList.remove('mode-rujukan');
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    const rjCekLainnya = document.getElementById('rjCekLainnya');
    const rjLainnya = document.getElementById('rjLainnya');

    if (rjCekLainnya && rjLainnya) {
        rjCekLainnya.addEventListener('change', function () {
            if (this.checked) {
                rjLainnya.focus();
            } else {
                rjLainnya.value = '';
            }
        });

        rjLainnya.addEventListener('input', function () {
            rjCekLainnya.checked = this.value.trim() !== '';
        });
    }

    async function kirimRujukan() {
        const tujuan = document.getElementById('rjTujuan')?.value ?? '';
        const alasan = document.getElementById('rjAlasan')?.value.trim() ?? '';
        const diagnosa = document.getElementById('rjDiagnosa')?.value.trim() ?? '';
        const tanggal = document.getElementById('rjTanggal')?.value ?? '';
        const dokter = document.getElementById('rjDokter')?.value.trim() ?? '';

        if (!NO_RM_PASIEN) {
            alert('Data pasien tidak ditemukan.');
            return;
        }

        if (!tujuan) {
            alert('Pilih poli tujuan rujukan terlebih dahulu.');
            return;
        }

        if (!alasan) {
            alert('Isi alasan rujuk terlebih dahulu.');
            return;
        }

        if (!tanggal) {
            alert('Pilih tanggal rujukan terlebih dahulu.');
            return;
        }

        const tombol = document.querySelector('.rj-kirim');

        if (!tombol || tombol.disabled) return;

        const teksAwal = tombol.textContent;
        tombol.disabled = true;
        tombol.textContent = 'Memproses...';

        const radiologi = Array.from(
            document.querySelectorAll(
                '#view-rujukan input[name="rujuk_radiologi[]"]:checked'
            )
        )
            .filter(input => input.id !== 'rjCekLainnya')
            .map(input => input.value);

        const cekLainnya = document.getElementById('rjCekLainnya');
        const inputLainnya = document.getElementById('rjLainnya');
        const radiologiLainnya = cekLainnya?.checked
            ? (inputLainnya?.value.trim() ?? '')
            : '';

        if (cekLainnya?.checked && !radiologiLainnya) {
            alert('Tuliskan jenis pemeriksaan radiologi lainnya.');
            tombol.disabled = false;
            tombol.textContent = teksAwal;
            return;
        }

        try {
            const response = await fetch(URL_KIRIM_RUJUKAN, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    no_rm: NO_RM_PASIEN,
                    id_pendaftaran: ID_PENDAFTARAN,
                    tujuan: tujuan,
                    alasan: alasan,
                    diagnosa: diagnosa,
                    dokter_pengirim: dokter,
                    tanggal_rujuk: tanggal,
                    pemeriksaan_radiologi: radiologi,
                    radiologi_lainnya: radiologiLainnya
                })
            });

            const hasil = await bacaJson(response, 'mengirim rujukan');

            if (!response.ok || !hasil.success) {
                const pesanValidasi = Object.values(hasil.errors || {})
                    .flat()
                    .join('\n');

                throw new Error(
                    pesanValidasi ||
                    hasil.message ||
                    'Rujukan gagal diproses.'
                );
            }

            // Rujukan berhasil: halaman boleh ditinggalkan.
            izinkanKeluar = true;

            alert(hasil.message || 'Rujukan berhasil dikirim.');

            if (hasil.redirect) {
                window.location.href = hasil.redirect;
            } else {
                window.location.href = URL_HALAMAN_OBGYN;
            }

        } catch (error) {
            console.error('Gagal mengirim rujukan Obgyn:', error);
            alert('Rujukan gagal dikirim: ' + error.message);

        } finally {
            tombol.disabled = false;
            tombol.textContent = teksAwal;
        }
    }

    // ===========================================================
    // SIMPAN TTV, SOAP, DAN RESUME MEDIS KE DATABASE
    // ===========================================================
    async function simpanKunjunganBaru() {
        if (!NO_RM_PASIEN) {
            alert('Data pasien tidak ditemukan.');
            return;
        }

        if (!ID_PENDAFTARAN) {
            alert('ID pendaftaran tidak ditemukan. Periksa data pendaftaran pada controller.');
            return;
        }

        // Periksa IUD sebelum menyimpan TTV atau asesmen.
        const adaIud = BOLEH_CONSENT && tabInformedTerbuka();

        if (adaIud && !informedConsentTersimpan) {
            lanjutSimpanSetelahConsent = true;

            gantiTab('informed', null);

            alert(
                'Tindakan IUD dipilih. Lengkapi dan simpan Informed Consent ' +
                'dengan keputusan SETUJU terlebih dahulu. Setelah berhasil, ' +
                'penyimpanan TTV dan asesmen akan dilanjutkan.'
            );

            return;
        }

        // Semua tombol Simpan yang memanggil fungsi ini (di bawah SOAP,
        // di bawah Diagnosa, dan di tab Resume Medis) ikut dinonaktifkan.
        const tombolSimpan = document.querySelectorAll(
            '[onclick="simpanKunjunganBaru()"]'
        );

        tombolSimpan.forEach(function (tombol) {
            tombol.disabled = true;
            tombol.innerHTML =
                '<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...';
        });

        try {
            const ambilNilai = nama => {
                const el = document.querySelector(`[name="${nama}"]`);
                return el ? el.value.trim() : '';
            };

            const ttvPayload = {
                id_pendaftaran: ID_PENDAFTARAN,
                tekanan_darah: ambilNilai('td') || null,
                heart_rate: ambilNilai('hr') || null,
                spo2: ambilNilai('spo2') || null,
                suhu: ambilNilai('suhu') || null,
                respiratory_rate: ambilNilai('rr') || null,
                alergi: ambilNilai('alergi') || null,
                hpht: ambilNilai('hpht') || null,
                usia_kehamilan: ambilNilai('uk') || null
            };

            const penyakitIds = diagnosaTerpilih.penyakit.map(
                item => Number(item.id)
            );

            const tindakanIds = diagnosaTerpilih.tindakan.map(
                item => Number(item.id)
            );

            // Peta id penyakit -> tanda ('†' atau '*'), hanya untuk yang bertanda.
            const penyakitTanda = {};

            diagnosaTerpilih.penyakit.forEach(function (item) {
                if (item.tanda) penyakitTanda[Number(item.id)] = item.tanda;
            });

            // Kirim setiap komponen SOAP ke kolom database masing-masing.
            // TTV tetap disimpan melalui endpoint TTV, bukan kolom SOAP.
            const nilaiSoap = id => {
                const el = document.getElementById(id);
                return el ? el.value.trim() : '';
            };

            const assesmenPayload = {
                id_pendaftaran: Number(ID_PENDAFTARAN),
                ...(BOLEH_SO ? {
                    keluhan_utama: nilaiSoap('sf-subjective-0'),
                    riwayat_penyakit_sekarang: nilaiSoap('sf-subjective-1'),
                    riwayat_penyakit_dahulu: nilaiSoap('sf-subjective-2'),
                    riwayat_penyakit_keluarga: nilaiSoap('sf-subjective-3'),
                    riwayat_pengobatan: nilaiSoap('sf-subjective-4'),
                    riwayat_sosial: nilaiSoap('sf-subjective-5'),
                    riwayat_operasi: nilaiSoap('sf-subjective-6'),
                    riwayat_alergi: nilaiSoap('sf-subjective-7'),
                    riwayat_imunisasi: nilaiSoap('sf-subjective-8'),
                    pemeriksaan_fisik_lainnya: nilaiSoap('sf-objective-1')
                } : {}),
                ...(BOLEH_ASS_PLAN ? {
                    dx_utama: nilaiSoap('sf-assessment-0'),
                    dx_sekunder: nilaiSoap('sf-assessment-1'),
                    tindakan_medis: nilaiSoap('sf-plan-0'),
                    konseling_edukasi: nilaiSoap('sf-plan-1'),
                    rencana_tindak_lanjut: nilaiSoap('sf-plan-2'),
                    diet: nilaiSoap('sf-plan-3'),
                    resep_obat: nilaiSoap('sf-plan-4')
                } : {}),
                ...(BOLEH_DIAGNOSA ? {
                    penyakit_id: penyakitIds,
                    penyakit_tanda: penyakitTanda,
                    tindakan_id: tindakanIds
                } : {})
            };

            const headers = {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': CSRF_TOKEN
            };

            // 1. Simpan TTV (hanya perawat / admin).
            if (BOLEH_TTV) {
                const hasilTtv = await fetch(URL_SIMPAN_TTV, {
                    method: 'POST',
                    headers,
                    body: JSON.stringify(ttvPayload)
                });

                const dataTtv = await bacaJson(hasilTtv, 'menyimpan TTV');

                if (!hasilTtv.ok || dataTtv.success === false) {
                    const pesanValidasi = Object.values(dataTtv.errors || {})
                        .flat()
                        .join('\n');

                    throw new Error(
                        pesanValidasi || dataTtv.message || 'Gagal menyimpan TTV.'
                    );
                }
            }

            // 2. Simpan asesmen dan kode ICD.
            const hasilAssesmen = await fetch(URL_SIMPAN_ASSESMEN, {
                method: 'POST',
                headers,
                body: JSON.stringify(assesmenPayload)
            });

            const dataAssesmen = await bacaJson(
                hasilAssesmen,
                'menyimpan asesmen'
            );

            if (!hasilAssesmen.ok || !dataAssesmen.success) {
                const pesanValidasi = Object.values(dataAssesmen.errors || {})
                    .flat()
                    .join('\n');

                throw new Error(
                    pesanValidasi ||
                    dataAssesmen.message ||
                    'Gagal menyimpan asesmen.'
                );
            }

            // 3. Ubah status kunjungan menjadi selesai (hanya dokter / admin).
            if (BOLEH_ASS_PLAN) {
                const urlStatus = URL_UPDATE_STATUS.replace(
                    '__ID__',
                    encodeURIComponent(ID_PENDAFTARAN)
                );

                const hasilStatus = await fetch(urlStatus, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': CSRF_TOKEN
                    }
                });

                const dataStatus = await bacaJson(
                    hasilStatus,
                    'memperbarui status'
                );

                if (!hasilStatus.ok || !dataStatus.success) {
                    throw new Error(
                        dataStatus.message ||
                        'Gagal memperbarui status pemeriksaan.'
                    );
                }
            }

            lanjutSimpanSetelahConsent = false;
            izinkanKeluar = true;

            alert('TTV dan asesmen berhasil disimpan ke database.');

            window.location.href = URL_HALAMAN_OBGYN;

        } catch (error) {
            console.error('Gagal menyimpan kunjungan Obgyn:', error);

            alert('Data belum berhasil disimpan: ' + error.message);

        } finally {
            tombolSimpan.forEach(function (tombol) {
                tombol.disabled = false;
                tombol.innerHTML =
                    '<i class="fa-solid fa-floppy-disk"></i> Simpan';
            });
        }
    }

    // ===========================================================
    // INFORMED CONSENT - TAMPILAN FRONT-END
    // (elemennya tidak ada untuk PMIK; semua kode di sini aman terhadap null)
    // ===========================================================
    (function () {
        const d = new Date();
        const tgl = document.getElementById('icTanggal');

        if (tgl && !tgl.value) {
            tgl.value =
                d.getFullYear() + '-' +
                String(d.getMonth() + 1).padStart(2, '0') + '-' +
                String(d.getDate()).padStart(2, '0');
        }
    })();

    document.querySelectorAll('.ob-ic-isi-bebas').forEach(function (input) {
        input.addEventListener('input', function () {
            const cek = this.closest('tr').querySelector('input[type=checkbox]');

            if (cek) {
                cek.checked = this.value.trim() !== '';
            }
        });
    });

    // ===========================================================
    // TANDA TANGAN INFORMED CONSENT (dokter, pasien/ keluarga, saksi)
    // Kotak kecil di halaman hanya menampilkan pratinjau. Klik kotak
    // untuk membuka popup besar (#icTtdModal) lalu tanda tangan di sana.
    // Tanda tangan DPJP memakai popup tersendiri (bagian Resume Medis).
    // ===========================================================
    const ID_TTD = ['ttdDokter', 'ttdPasien', 'ttdSaksi'];

    const JUDUL_TTD = {
        ttdDokter: 'Tanda Tangan Pemberi Informasi (Dokter)',
        ttdPasien: 'Tanda Tangan Pasien/ Keluarga',
        ttdSaksi: 'Tanda Tangan Saksi Klinik'
    };

    // Data gambar (data URL PNG) tiap tanda tangan; null bila belum diisi.
    const ttdData = { ttdDokter: null, ttdPasien: null, ttdSaksi: null };

    // true bila tanda tangan sudah terisi (dipakai validasi simpan dan cetak).
    const ttdTerisi = { ttdDokter: false, ttdPasien: false, ttdSaksi: false };

    let ttdModalId = null;        // tanda tangan mana yang sedang dibuka di popup
    let ttdModalGambar = false;   // pengguna menggambar sesuatu di popup
    let ttdModalDihapus = false;  // pengguna menekan Hapus di popup

    function perbaruiPratinjauTtd(id) {
        const preview = document.getElementById(id + 'Preview');
        const kosong = document.getElementById(id + 'Kosong');

        if (!preview) return;

        if (ttdData[id]) {
            preview.src = ttdData[id];
            preview.hidden = false;
            if (kosong) kosong.hidden = true;
        } else {
            preview.removeAttribute('src');
            preview.hidden = true;
            if (kosong) kosong.hidden = false;
        }
    }

    function aturDataTtd(id, data) {
        ttdData[id] = data || null;
        ttdTerisi[id] = !!data;
        perbaruiPratinjauTtd(id);
    }

    // Kanvas di dalam popup (satu kanvas dipakai untuk ketiga tanda tangan)
    (function () {
        const canvas = document.getElementById('icTtdCanvas');
        if (!canvas) return;

        const ctx = canvas.getContext('2d');
        let menggambar = false;

        ctx.lineWidth = 3;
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
            menggambar = true;
            ttdModalGambar = true;
            ttdModalDihapus = false;

            canvas.setPointerCapture(e.pointerId);

            const p = posisi(e);

            ctx.beginPath();
            ctx.moveTo(p.x, p.y);
            ctx.lineTo(p.x + 0.1, p.y + 0.1);
            ctx.stroke();
        });

        canvas.addEventListener('pointermove', function (e) {
            if (!menggambar) return;

            const p = posisi(e);
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
        });

        ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) {
            canvas.addEventListener(ev, function () {
                menggambar = false;
            });
        });
    })();

    function bukaModalTtd(id) {
        // Hanya dokter / admin yang boleh mengisi tanda tangan informed consent
        if (!BOLEH_CONSENT) return;

        const modal = document.getElementById('icTtdModal');
        const canvas = document.getElementById('icTtdCanvas');

        if (!modal || !canvas) return;

        ttdModalId = id;
        ttdModalGambar = false;
        ttdModalDihapus = false;

        const judul = document.getElementById('icTtdModalJudul');
        if (judul) judul.textContent = JUDUL_TTD[id] || 'Tanda Tangan';

        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        // Muat tanda tangan yang sudah ada agar dapat dilanjutkan atau diperbaiki.
        if (ttdData[id]) {
            const gambar = new Image();

            gambar.onload = function () {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(gambar, 0, 0, canvas.width, canvas.height);
            };

            gambar.src = ttdData[id];
        }

        modal.classList.add('aktif');
        document.body.style.overflow = 'hidden';
    }

    function tutupModalTtd() {
        const modal = document.getElementById('icTtdModal');

        if (!modal) return;

        modal.classList.remove('aktif');
        document.body.style.overflow = '';
        ttdModalId = null;
    }

    function hapusCanvasModalTtd() {
        const canvas = document.getElementById('icTtdCanvas');

        if (!canvas) return;

        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);

        ttdModalGambar = false;
        ttdModalDihapus = true;
    }

    function simpanModalTtd() {
        const canvas = document.getElementById('icTtdCanvas');

        if (!canvas || !ttdModalId) return;

        if (!ttdModalGambar && !ttdData[ttdModalId] && !ttdModalDihapus) {
            alert('Silakan bubuhkan tanda tangan terlebih dahulu.');
            return;
        }

        if (ttdModalGambar) {
            aturDataTtd(ttdModalId, canvas.toDataURL('image/png'));
        } else if (ttdModalDihapus) {
            aturDataTtd(ttdModalId, null);
        }

        tutupModalTtd();
    }

    // Tutup popup bila area gelap di luar kotak diklik
    document.getElementById('icTtdModal')?.addEventListener('click', function (e) {
        if (e.target === this) tutupModalTtd();
    });

    // Link "Hapus tanda tangan" di bawah nama terang
    function hapusTtd(id) {
        if (!BOLEH_CONSENT) return;

        aturDataTtd(id, null);
    }

    // Mengisi ulang form dari data informed consent yang sudah tersimpan
    function isiDataInformed() {
        if (!DATA_INFORMED || HANYA_ASSESMEN) return;

        const set = (id, nilai) => {
            const el = document.getElementById(id);
            if (el && nilai) el.value = nilai;
        };

        const radio = document.querySelector(
            'input[name="informed_keputusan"][value="' + DATA_INFORMED.keputusan + '"]'
        );
        if (radio) radio.checked = true;

        const daftarCek = DATA_INFORMED.checklist || [];
        document.querySelectorAll('#tab-informed input[name="informed_cek[]"]')
            .forEach(c => { c.checked = daftarCek.includes(c.value); });

        const isiBebas = {
            'Pertimbangan Pelayanan': DATA_INFORMED.isi_pertimbangan,
            'Lain-lain': DATA_INFORMED.isi_lain
        };

        Object.keys(isiBebas).forEach(function (kategori) {
            const el = document.querySelector(
                '.ob-ic-isi-bebas[name="informed_isi[' + kategori + ']"]'
            );
            if (el && isiBebas[kategori]) el.value = isiBebas[kategori];
        });

        if (!NAMA_DPJP) set('icDokter', DATA_INFORMED.nama_dokter);
        set('icPasien', DATA_INFORMED.nama_penandatangan);
        set('icSaksi', DATA_INFORMED.nama_saksi);
        set('icTanggal', DATA_INFORMED.tanggal);
        set('icPukul', (DATA_INFORMED.pukul || '').slice(0, 5));

        [
            ['ttdDokter', DATA_INFORMED.ttd_dokter],
            ['ttdPasien', DATA_INFORMED.ttd_pasien],
            ['ttdSaksi', DATA_INFORMED.ttd_saksi]
        ].forEach(function (item) {
            if (!item[1]) return;

            aturDataTtd(item[0], item[1]);
        });
    }

    isiDataInformed();

    // Simpan informed consent ke database
    async function simpanInformedConsent() {
        if (!NO_RM_PASIEN || !ID_PENDAFTARAN) {
            alert('Data pasien atau kunjungan tidak ditemukan.');
            return;
        }

        const wajib = [
            ['icDokter', 'Nama Dokter'],
            ['icPasien', 'Nama Pasien/ Keluarga'],
            ['icSaksi', 'Nama Saksi Klinik'],
            ['icTanggal', 'Tanggal Tindakan'],
            ['icPukul', 'Pukul']
        ];

        for (const [id, nama] of wajib) {
            const el = document.getElementById(id);

            if (!el || el.value.trim() === '') {
                alert('Isi ' + nama + ' terlebih dahulu.');

                if (el) el.focus();

                return;
            }
        }

        if (!ttdTerisi['ttdDokter']) {
            alert('Tanda tangan dokter (pemberi informasi) belum diisi.');
            return;
        }

        if (!ttdTerisi['ttdPasien']) {
            alert('Tanda tangan pasien/ keluarga belum diisi.');
            return;
        }

        const nilai = id => (document.getElementById(id)?.value ?? '').trim();

        const isiBebas = kategori => (
            document.querySelector(
                '.ob-ic-isi-bebas[name="informed_isi[' + kategori + ']"]'
            )?.value ?? ''
        ).trim();

        const ttd = id => (ttdTerisi[id] ? ttdData[id] : null);

        const keputusanEl = document.querySelector(
            'input[name="informed_keputusan"]:checked'
        );

        const payload = {
            no_rm: NO_RM_PASIEN,
            id_kunjungan: Number(ID_PENDAFTARAN),
            keputusan: keputusanEl ? keputusanEl.value : 'setuju',
            checklist: Array.from(
                document.querySelectorAll(
                    '#tab-informed input[name="informed_cek[]"]:checked'
                )
            ).map(c => c.value),
            isi_pertimbangan: isiBebas('Pertimbangan Pelayanan') || null,
            isi_lain: isiBebas('Lain-lain') || null,
            nama_dokter: nilai('icDokter'),
            nama_penandatangan: nilai('icPasien'),
            nama_saksi: nilai('icSaksi'),
            tanggal: nilai('icTanggal'),
            pukul: nilai('icPukul'),
            ttd_dokter: ttd('ttdDokter'),
            ttd_pasien: ttd('ttdPasien'),
            ttd_saksi: ttd('ttdSaksi')
        };

        try {
            const response = await fetch(URL_SIMPAN_INFORMED, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload)
            });

            const hasil = await bacaJson(response, 'menyimpan informed consent');

            if (!response.ok || !hasil.success) {
                const pesanValidasi = Object.values(hasil.errors || {})
                    .flat()
                    .join('\n');

                throw new Error(
                    pesanValidasi ||
                    hasil.message ||
                    'Informed consent gagal disimpan.'
                );
            }

            if (hasil.keputusan === 'setuju') {
                informedConsentTersimpan = true;
                alert(hasil.message);

                if (lanjutSimpanSetelahConsent) {
                    lanjutSimpanSetelahConsent = false;
                    await simpanKunjunganBaru();
                }
            } else {
                informedConsentTersimpan = false;
                lanjutSimpanSetelahConsent = false;

                alert(
                    'Informed Consent tersimpan dengan keputusan MENOLAK. ' +
                    'TTV dan asesmen dengan tindakan IUD tidak dilanjutkan.'
                );
            }

        } catch (error) {
            console.error('Gagal menyimpan informed consent:', error);
            alert('Informed consent belum tersimpan: ' + error.message);
        }
    }

    // ===========================================================
    // INFORMED CONSENT - CETAK FORMULIR
    // Mengisi area cetak dari isian form, lalu membuka dialog print.
    // Di dialog print pilih "Save as PDF" atau printer (mis. Epson).
    // Cetak boleh dengan tanda tangan kosong (untuk ditandatangani manual).
    // ===========================================================
    function buatKotak(terisi, ikutiTeks) {
        const kotak = document.createElement('span');

        kotak.className = 'icp-box';
        kotak.textContent = terisi ? '✓' : '';

        return kotak;
    }

    async function cetakInformedConsent() {
        if (!NO_RM_PASIEN) {
            alert('Data pasien tidak ditemukan.');
            return;
        }

        const nilai = id => (document.getElementById(id)?.value ?? '').trim();

        // 1. Tabel isi informasi + checklist
        const tbody = document.getElementById('ic-cetak-body');
        tbody.innerHTML = '';

        document.querySelectorAll('#tab-informed .ob-ic-table tbody tr').forEach(function (tr) {
            const sel = tr.querySelectorAll(':scope > td');
            const isiBebas = sel[1].querySelector('.ob-ic-isi-bebas');
            const cek = sel[2].querySelector('input[type=checkbox]');

            const baris = document.createElement('tr');

            const tdKategori = document.createElement('td');
            tdKategori.className = 'icp-kategori';
            tdKategori.textContent = sel[0].textContent.trim();

            const tdIsi = document.createElement('td');
            tdIsi.textContent = isiBebas
                ? (isiBebas.value.trim() || '-')
                : sel[1].textContent.trim();

            const tdCek = document.createElement('td');
            tdCek.className = 'icp-cek';
            tdCek.appendChild(buatKotak(cek && cek.checked));

            baris.appendChild(tdKategori);
            baris.appendChild(tdIsi);
            baris.appendChild(tdCek);
            tbody.appendChild(baris);
        });

        // 2. Keputusan setuju / menolak
        const keputusanEl = document.querySelector('input[name="informed_keputusan"]:checked');
        const keputusan = keputusanEl ? keputusanEl.value : 'setuju';
        const wadahKeputusan = document.getElementById('ic-cetak-keputusan');
        wadahKeputusan.innerHTML = '';

        [['setuju', 'Setuju'], ['menolak', 'Menolak']].forEach(function (opsi) {
            const pilihanEl = document.createElement('span');
            pilihanEl.className = 'icp-pilihan';
            pilihanEl.appendChild(buatKotak(keputusan === opsi[0]));
            pilihanEl.appendChild(document.createTextNode(opsi[1]));
            wadahKeputusan.appendChild(pilihanEl);
        });

        // 3. Tanggal & pukul
        const tanggal = nilai('icTanggal');
        const pukul = nilai('icPukul');

        document.getElementById('ic-cetak-tanggal').textContent = tanggal
            ? tanggalIndonesia(new Date(tanggal + 'T00:00:00'))
            : '...............';

        document.getElementById('ic-cetak-pukul').textContent = pukul
            ? pukul + ' WIB'
            : '.........';

        // 4. Nama & tanda tangan
        const petaTtd = [
            ['ttdDokter', 'ic-cetak-ttd-dokter', 'ic-cetak-nama-dokter', 'icDokter'],
            ['ttdPasien', 'ic-cetak-ttd-pasien', 'ic-cetak-nama-pasien', 'icPasien'],
            ['ttdSaksi', 'ic-cetak-ttd-saksi', 'ic-cetak-nama-saksi', 'icSaksi']
        ];

        const daftarGambar = [];

        petaTtd.forEach(function (item) {
            const [idTtd, idGambar, idNama, idInput] = item;
            const wadah = document.getElementById(idGambar);

            wadah.innerHTML = '';

            if (ttdTerisi[idTtd] && ttdData[idTtd]) {
                const img = document.createElement('img');
                img.src = ttdData[idTtd];
                img.alt = 'Tanda tangan';
                wadah.appendChild(img);
                daftarGambar.push(img);
            }

            const nama = nilai(idInput);
            document.getElementById(idNama).textContent = nama ? '( ' + nama + ' )' : '(                              )';
        });

        // Pastikan gambar tanda tangan sudah siap sebelum print
        await Promise.all(daftarGambar.map(img => img.decode().catch(() => {})));

        siapkanCetak('cetak-ic-area', 'cetak-ic-mode');

        window.print();
    }

    // ===========================================================
    // TTV KE OBJECTIVE
    // Data TTV ditarik ke kolom "Pemeriksaan Tanda Vital" (kolom O pertama).
    // Centang berubah (class "aktif") hanya setelah di-klik.
    // ===========================================================
    function bangunTeksVital() {
        const bagian = [];

        document.querySelectorAll('.ob-vitals-grid .ob-vital-row').forEach(function (row) {
            const labelEl = row.querySelector('label');
            const inputEl = row.querySelector('input');
            if (!labelEl || !inputEl) return;

            let nilai = inputEl.value.trim();
            if (nilai === '') return;

            if (inputEl.type === 'date') {
                const [tahun, bulan, hari] = nilai.split('-');
                nilai = `${hari}-${bulan}-${tahun}`;
            }

            const unit = row.querySelector('.ob-vital-unit')?.textContent.trim() ?? '';
            bagian.push(labelEl.textContent.trim() + ': ' + nilai + (unit ? ' ' + unit : ''));
        });

        return bagian.join(', ');
    }

    function isiObjektifTtv(teks) {
        const kolom = document.getElementById('sf-objective-0');
        if (!kolom) return;

        kolom.value = teks;
        gabungSoap(kolom.closest('.ob-soap-group'));
        kolom.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // Dicentang: TTV masuk ke O. Centang dilepas: kolomnya dikosongkan.
    document.getElementById('chkVital')?.addEventListener('change', function () {
        if (!this.checked) {
            isiObjektifTtv('');
            return;
        }

        const teks = bangunTeksVital();

        if (teks === '') {
            this.checked = false;
            alert('Isi minimal satu tanda vital terlebih dahulu.');
            return;
        }

        isiObjektifTtv(teks);
    });

    // TTV yang sudah tersimpan langsung tampil di O saat halaman dibuka.
    // Dijalankan setelah semua skrip siap, sehingga tidak mengganggu pengisian data tersimpan.
    window.addEventListener('load', function () {
        const cek = document.getElementById('chkVital');
        const kolom = document.getElementById('sf-objective-0');
        const teks = bangunTeksVital();

        if (!cek || !kolom || !teks) return;

        if (kolom.value.trim() === '' || kolom.value.trim() === teks) {
            kolom.value = teks;
            cek.checked = true;
        }
    });

    // Selama masih dicentang, perubahan TTV ikut memperbarui O
    document.addEventListener('input', function (e) {
        if (!e.target.closest('.ob-vitals-grid')) return;
        if (document.getElementById('chkVital')?.checked) isiObjektifTtv(bangunTeksVital());
    });

    // ===========================================================
    // PENCARIAN ICD DARI DATABASE
    // ===========================================================
    const konfig = {
        penyakit: {
            input: 'cariPenyakit',
            dropdown: 'dropdownPenyakit',
            icon: 'checkPenyakit',
            list: 'listPenyakit',
            name: 'penyakit_id[]'
        },

        tindakan: {
            input: 'cariTindakan',
            dropdown: 'dropdownTindakan',
            icon: 'checkTindakan',
            list: 'listTindakan',
            name: 'tindakan_id[]'
        }
    };

    const pilihan = {
        penyakit: null,
        tindakan: null
    };

    // Isi dari diagnosis dan tindakan yang dikirim controller
    const diagnosaTerpilih = {
        penyakit: @json($diagnosisJson),
        tindakan: @json($tindakanJson)
    };

    // Tanda ICD untuk penyakit yang akan ditambahkan: '†', '*', atau null.
    // Klik tombol yang sama sekali lagi untuk membatalkan.
    let tandaAktif = null;

    function setTombolTanda() {
        document.getElementById('btnDagger')
            ?.classList.toggle('aktif', tandaAktif === '†');

        document.getElementById('btnAsterisk')
            ?.classList.toggle('aktif', tandaAktif === '*');
    }

    function toggleTanda(simbol) {
        tandaAktif = (tandaAktif === simbol) ? null : simbol;
        setTombolTanda();
    }

    const timerCari = {};
    const urutanCari = {
        penyakit: 0,
        tindakan: 0
    };

    function updateCentang(jenis) {
        const tombol = document.getElementById(konfig[jenis].icon);

        if (!tombol) return;

        tombol.classList.toggle(
            'aktif',
            pilihan[jenis] !== null
        );
    }

    function cariItem(jenis) {
        const k = konfig[jenis];
        const input = document.getElementById(k.input);
        const dropdown = document.getElementById(k.dropdown);

        if (!input || !dropdown) return;

        const keyword = input.value.trim();

        if (
            pilihan[jenis] &&
            input.value === pilihan[jenis].kode + ' — ' + pilihan[jenis].nama
        ) {
            return;
        }

        pilihan[jenis] = null;
        updateCentang(jenis);

        clearTimeout(timerCari[jenis]);

        if (keyword.length < 2) {
            tampilPesan(
                dropdown,
                keyword === '' ? null : 'Ketik minimal 2 karakter'
            );

            return;
        }

        timerCari[jenis] = setTimeout(async function () {
            const nomor = ++urutanCari[jenis];

            try {
                const res = await fetch(
                    URL_CARI + '/' + jenis + '?q=' +
                    encodeURIComponent(keyword),
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
                );

                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }

                const data = await res.json();

                if (nomor !== urutanCari[jenis]) return;

                renderDropdown(jenis, data);

            } catch (e) {
                console.error('Pencarian gagal:', e);
                tampilPesan(dropdown, 'Gagal memuat data');
            }
        }, 250);
    }

    function tampilPesan(dropdown, teks) {
        dropdown.innerHTML = '';

        if (teks === null) {
            dropdown.style.display = 'none';
            return;
        }

        const div = document.createElement('div');

        div.className = 'ob-dropdown-item ob-dropdown-empty';
        div.textContent = teks;

        dropdown.appendChild(div);
        dropdown.style.display = 'block';
    }

    function renderDropdown(jenis, data) {
        const dropdown = document.getElementById(
            konfig[jenis].dropdown
        );

        if (!Array.isArray(data) || data.length === 0) {
            tampilPesan(dropdown, 'Tidak ditemukan');
            return;
        }

        dropdown.innerHTML = '';

        data.forEach(function (item) {
            const div = document.createElement('div');
            div.className = 'ob-dropdown-item';

            const kode = document.createElement('b');
            kode.textContent = item.kode ?? '';

            div.appendChild(kode);
            div.appendChild(
                document.createTextNode(' — ' + (item.nama ?? ''))
            );

            div.addEventListener('click', function () {
                pilihItem(jenis, item);
            });

            dropdown.appendChild(div);
        });

        dropdown.style.display = 'block';
    }

    function pilihItem(jenis, item) {
        const k = konfig[jenis];

        pilihan[jenis] = item;

        document.getElementById(k.input).value =
            item.kode + ' — ' + item.nama;

        document.getElementById(k.dropdown).style.display = 'none';

        updateCentang(jenis);
    }

    function tambahDiagnosa(jenis) {
        const k = konfig[jenis];
        const item = pilihan[jenis];

        if (!item) {
            alert(
                'Pilih ' + jenis +
                ' dari daftar yang muncul terlebih dahulu.'
            );

            return;
        }

        if (
            diagnosaTerpilih[jenis].some(
                d => String(d.id) === String(item.id)
            )
        ) {
            alert('Item ini sudah ada di daftar.');
        } else {
            diagnosaTerpilih[jenis].push({
                id: item.id,
                kode: item.kode,
                nama: item.nama,
                tanda: jenis === 'penyakit' ? tandaAktif : null
            });
        }

        pilihan[jenis] = null;

        // Setelah ditambahkan, tombol † / * kembali netral
        if (jenis === 'penyakit') {
            tandaAktif = null;
            setTombolTanda();
        }

        document.getElementById(k.input).value = '';
        document.getElementById(k.dropdown).style.display = 'none';

        updateCentang(jenis);
        renderDiagnosa(jenis);
    }

    function renderDiagnosa(jenis) {
        const k = konfig[jenis];
        const list = document.getElementById(k.list);

        if (!list) return;

        list.innerHTML = '';

        diagnosaTerpilih[jenis].forEach(function (item, urutan) {
            const baris = document.createElement('div');
            baris.className = 'ob-diagnosa-item';

            const teks = document.createElement('span');
            const kode = document.createElement('b');

            kode.textContent = item.kode ?? '';

            teks.appendChild(kode);

            // Tanda † / * tepat di belakang kode
            if (item.tanda) {
                const tanda = document.createElement('span');
                tanda.className = 'ob-tanda-item';
                tanda.textContent = item.tanda;
                teks.appendChild(tanda);
            }

            teks.appendChild(
                document.createTextNode(' — ' + (item.nama ?? ''))
            );

            if (jenis === 'penyakit' && urutan === 0) {
                const badge = document.createElement('span');

                badge.textContent = 'Diagnosa Utama';
                badge.style.cssText =
                    'display:inline-block;margin-left:10px;' +
                    'padding:2px 10px;background:#c1121f;color:#fff;' +
                    'border-radius:10px;font-size:11px;font-weight:600;' +
                    'white-space:nowrap;vertical-align:middle;';

                teks.appendChild(badge);
            }

            baris.appendChild(teks);

            const hidden = document.createElement('input');

            hidden.type = 'hidden';
            hidden.name = k.name;
            hidden.value = item.id;

            baris.appendChild(hidden);

            const aksi = document.createElement('span');
            aksi.className = 'ob-diagnosa-aksi';

            const btn = document.createElement('button');

            btn.type = 'button';
            btn.className = 'ob-aksi-hapus';
            btn.title = 'Hapus';
            btn.setAttribute('aria-label', 'Hapus');
            btn.innerHTML = '<i class="fa-solid fa-trash-can"></i>';

            btn.addEventListener('click', function () {
                hapusDiagnosa(jenis, item.id);
            });

            aksi.appendChild(btn);
            baris.appendChild(aksi);
            list.appendChild(baris);
        });
    }

    function hapusDiagnosa(jenis, id) {
        diagnosaTerpilih[jenis] =
            diagnosaTerpilih[jenis].filter(
                d => String(d.id) !== String(id)
            );

        renderDiagnosa(jenis);
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.ob-search-box')) {
            const dp = document.getElementById('dropdownPenyakit');
            const dt = document.getElementById('dropdownTindakan');

            if (dp) dp.style.display = 'none';
            if (dt) dt.style.display = 'none';
        }
    });

    // Tampilkan diagnosis dan tindakan yang sudah tersimpan
    renderDiagnosa('penyakit');
    renderDiagnosa('tindakan');
    updateCentang('penyakit');
    updateCentang('tindakan');

    // Kunci / buka tab Informed Consent sesuai isi "Tindakan Medis" saat halaman dibuka
    // (untuk data yang sudah tersimpan sebelumnya).
    cekTabInformed();

    /* ===========================================================
       CEGAH KELUAR HALAMAN SEBELUM ASESMEN DISIMPAN
       Berlaku bila:
       - pasien baru (kunjungan ini belum punya data asesmen), atau
       - ada perubahan TTV / SOAP / diagnosa / tindakan / resume
         yang belum disimpan.

       - Tombol Back browser: ditahan, muncul peringatan.
       - Klik menu / link lain: dibatalkan, muncul peringatan.
       - Refresh / tutup tab: browser menampilkan konfirmasi.
       Setelah Simpan atau Rujuk berhasil, semua pembatasan dilepas.
       =========================================================== */
    const PESAN_BELUM_SIMPAN =
        'Data pasien belum disimpan.\n' +
        'Klik tombol Simpan terlebih dahulu sebelum meninggalkan halaman ini.';

    function ambilSnapshotForm() {
        const nilai = nama => (
            document.querySelector('[name="' + nama + '"]')?.value ?? ''
        ).trim();

        return JSON.stringify({
            ttv: [
                'td', 'hr', 'spo2', 'suhu', 'rr',
                'hpht', 'uk', 'alergi'
            ].map(nilai),
            soap: [
                'subjective', 'objective', 'assessment', 'plan'
            ].map(nilai),
            // id + tanda, supaya perubahan † / * juga terdeteksi
            penyakit: diagnosaTerpilih.penyakit
                .map(d => String(d.id) + (d.tanda ?? '')).sort(),
            tindakan: diagnosaTerpilih.tindakan
                .map(d => String(d.id)).sort(),
            resume: [
                'rmCaraKeluar', 'rmKondisiKeluar',
                'rmPrognosis', 'rmInstruksi'
            ].map(id => (document.getElementById(id)?.value ?? '').trim())
        });
    }

    // Kondisi form saat halaman dibuka.
    const snapshotAwal = ambilSnapshotForm();
    let guardHistoryAktif = false;

    function adaDataBelumDisimpan() {
        if (izinkanKeluar) return false;

        // Role yang tidak bisa menyimpan tidak perlu dihalangi keluar halaman.
        if (!BOLEH_SIMPAN) return false;

        // Pasien baru: wajib Simpan dulu, walaupun form belum diubah.
        if (!SUDAH_ADA_ASSESMEN && BOLEH_ASS_PLAN) return true;

        return ambilSnapshotForm() !== snapshotAwal;
    }

    // Tambah satu entri riwayat agar tombol Back bisa ditahan.
    function pasangGuardHistory() {
        if (guardHistoryAktif) return;

        history.pushState({ guardSimpan: true }, '', location.href);
        guardHistoryAktif = true;
    }

    function periksaGuard() {
        if (adaDataBelumDisimpan()) pasangGuardHistory();
    }

    // Pasien baru langsung dijaga sejak halaman dibuka.
    periksaGuard();

    document.addEventListener('input', periksaGuard);
    document.addEventListener('change', periksaGuard);
    document.addEventListener('click', function () {
        // Menangkap tambah/hapus diagnosa dan tindakan yang bukan input biasa.
        setTimeout(periksaGuard, 0);
    });

    // Tombol Back / Forward browser.
    window.addEventListener('popstate', function () {
        if (adaDataBelumDisimpan()) {
            alert(PESAN_BELUM_SIMPAN);
            history.pushState({ guardSimpan: true }, '', location.href);
        } else if (guardHistoryAktif) {
            guardHistoryAktif = false;
            history.back();
        }
    });

    // Klik link / menu sidebar ke halaman lain.
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href]');

        if (!link) return;

        const href = (link.getAttribute('href') || '').trim().toLowerCase();

        if (
            href === '' ||
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.target === '_blank'
        ) {
            return;
        }

        if (adaDataBelumDisimpan()) {
            e.preventDefault();
            e.stopPropagation();
            alert(PESAN_BELUM_SIMPAN);
        }
    }, true);

    // Refresh, tutup tab, atau mengetik alamat lain.
    window.addEventListener('beforeunload', function (e) {
        if (adaDataBelumDisimpan()) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // ===========================================================
    // PEMBATASAN TAMPILAN PER ROLE
    // ===========================================================
    (function () {
        // Diagnosa & tindakan: hanya pmik / admin yang boleh menghapus
        if (!BOLEH_DIAGNOSA) {
            const css = document.createElement('style');
            css.textContent = '.ob-aksi-hapus{display:none !important;}';
            document.head.appendChild(css);
        }

        // PMIK: formulir lain tidak dirender, tidak ada yang perlu dibatasi lagi
        if (HANYA_ASSESMEN) return;

        // DIUBAH: General Consent hanya lihat untuk dokter (tidak bisa mengisi atau menyimpan)
        if (ROLE_USER === 'dokter') {
            const gc = document.getElementById('consentModal');

            if (gc) {
                gc.querySelectorAll('input, textarea, select').forEach(el => { el.disabled = true; });
                gc.querySelectorAll('.gc-ttd-box, .gc-canvas').forEach(el => { el.style.pointerEvents = 'none'; });
                gc.querySelectorAll('.gc-link, #gc-btn-simpan, #gc-tambah-keluarga, .gc-keluarga-hapus')
                    .forEach(el => { el.style.display = 'none'; });
            }
        }

        // Informed consent: selain dokter / admin hanya melihat
        if (!BOLEH_CONSENT) {
            document.querySelectorAll('#tab-informed input').forEach(el => { el.disabled = true; });
            document.querySelectorAll('#tab-informed .ob-ttd-hapus').forEach(el => { el.style.display = 'none'; });
            document.querySelectorAll('#tab-informed .ob-ttd-area').forEach(el => { el.style.pointerEvents = 'none'; });

            const simpanIc = document.querySelector('#tab-informed button[onclick="simpanInformedConsent()"]');
            if (simpanIc) simpanIc.style.display = 'none';
        }

        // Resume medis: hanya dokter / admin yang mengedit.
        if (!BOLEH_RESUME) {
            document.querySelectorAll('#tab-resume input, #tab-resume textarea, #tab-resume select')
                .forEach(el => { el.disabled = true; });
            document.querySelectorAll('#tab-resume .rm-ttd-area').forEach(el => { el.style.pointerEvents = 'none'; });
            document.querySelectorAll('#tab-resume .rm-ttd-hapus').forEach(el => { el.style.display = 'none'; });
        }
    })();
</script>

@include('poli.notif-radiologi')
@endsection