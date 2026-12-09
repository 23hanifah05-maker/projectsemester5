@extends('layouts.app')

@section('title', 'Integrasi SATUSEHAT - Klinik Utama Merah Putih')

@section('header-title', 'Integrasi SATUSEHAT')

@section('header-icon')
    <i class="fa-solid fa-cloud-arrow-up"></i>
@endsection

@section('extra-css')
    <link rel="stylesheet" href="{{ asset('css/satusehat.css') }}">
@endsection

@section('content')

<div class="satusehat-container">

    {{-- HEADER INFORMASI SANDBOX --}}

    <div class="satusehat-card">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 15px; flex-wrap: wrap;">

            <div>
                <h3 class="satusehat-title" style="margin-bottom: 8px;">
                    <i class="fa-solid fa-cloud"></i>
                    Integrasi Sistem SATUSEHAT
                </h3>

                <p style="margin: 0; color: #777; font-size: 12px; line-height: 1.7;">
                    Halaman untuk memantau koneksi API, pengujian resource,
                    pemetaan tenaga kesehatan, dan riwayat integrasi
                    SATUSEHAT pada sistem Klinik Utama Merah Putih.
                </p>
            </div>

            <span class="status-badge tertunda">
                <i class="fa-solid fa-flask"></i>
                Environment Sandbox
            </span>

        </div>
    </div>


    {{-- NOTIFIKASI HASIL UJI KONEKSI --}}

    @if (session('connection_success'))
        <div class="connection-alert success">
            <i class="fa-solid fa-circle-check"></i>

            <div>
                <strong>
                    {{ session('connection_success.message') }}
                </strong>

                <p>
                    Organization:
                    {{ session('connection_success.organization_name') }}
                    <span>|</span>
                    HTTP:
                    {{ session('connection_success.http_status') }}
                </p>
            </div>
        </div>
    @endif

    @if (session('connection_error'))
        <div class="connection-alert error">
            <i class="fa-solid fa-circle-xmark"></i>

            <div>
                <strong>{{ session('connection_error') }}</strong>
            </div>
        </div>
    @endif


    {{-- STATUS KONEKSI SATUSEHAT --}}

    @if (auth()->user()->role === 'admin')

        <div class="connection-action">

            <div class="connection-info">

                <div class="connection-heading">
                    <i class="fa-solid fa-plug"></i>
                    <h3>Status Koneksi SATUSEHAT</h3>
                </div>

                <p>
                    Lakukan pengujian untuk memastikan sistem dapat
                    memperoleh access token dan terhubung dengan API
                    SATUSEHAT Sandbox.
                </p>

            </div>

            <form
                action="{{ route('pengaturan.integrasi-satusehat.test') }}"
                method="POST"
                onsubmit="return confirm('Apakah kamu ingin menguji koneksi SATUSEHAT sekarang?')"
            >
                @csrf

                <button type="submit" class="btn-test-connection">
                    <i class="fa-solid fa-plug"></i>
                    Uji Koneksi
                </button>
            </form>

        </div>

    @endif


    {{-- UJI AKSES PRACTITIONER SANDBOX --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-flask"></i>
            Uji Akses Practitioner Sandbox
        </h3>

        <p style="font-size: 12px; color: #777; line-height: 1.7; margin: 0 0 18px;">
            Pengujian dilakukan menggunakan IHS Number Practitioner
            data uji untuk memastikan sistem dapat mengambil resource
            Practitioner dari SATUSEHAT Sandbox.

            Pengujian ini hanya untuk membuktikan akses API dan tidak
            digunakan untuk memetakan identitas dokter lokal.
        </p>

        @if (auth()->user()->role === 'admin')

            {{-- VALIDASI INPUT --}}

            @if ($errors->has('ihs_number'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div>
                        <strong>{{ $errors->first('ihs_number') }}</strong>
                    </div>
                </div>
            @endif

            {{-- NOTIFIKASI GAGAL --}}

            @if (session('practitioner_sandbox_error'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-xmark"></i>

                    <div>
                        <strong>
                            {{ session('practitioner_sandbox_error') }}
                        </strong>
                    </div>
                </div>
            @endif

            {{-- FORM UJI PRACTITIONER --}}

            <form
                action="{{ route('pengaturan.integrasi-satusehat.test-practitioner-sandbox') }}"
                method="POST"
                style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;"
            >
                @csrf

                <div style="flex: 1; min-width: 240px;">

                    <label
                        for="ihs_number"
                        style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 8px;"
                    >
                        IHS Number Practitioner Sandbox
                    </label>

                    <input
                        type="text"
                        id="ihs_number"
                        name="ihs_number"
                        inputmode="numeric"
                        pattern="[0-9]+"
                        placeholder="Masukkan IHS Number data uji"
                        value="{{ old('ihs_number') }}"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="btn-test-connection"
                >
                    <i class="fa-solid fa-vial"></i>
                    Uji Practitioner
                </button>

            </form>

            <small style="display: block; margin-top: 10px; color: #888; font-size: 11px;">
                Contoh IHS Number data uji yang sebelumnya berhasil diakses:
                <strong>10009880728</strong>.
            </small>

            {{-- HASIL UJI PRACTITIONER --}}

            @if (session('practitioner_sandbox_result'))

                @php
                    $hasilUji = session('practitioner_sandbox_result');
                @endphp

                <div class="connection-alert success" style="margin-top: 18px;">

                    <i class="fa-solid fa-circle-check"></i>

                    <div style="width: 100%;">

                        <strong>
                            Resource Practitioner berhasil diakses.
                        </strong>

                        <div style="margin-top: 10px;">

                            <p>
                                Resource:
                                <strong>{{ $hasilUji['resource_type'] }}</strong>
                            </p>

                            <p>
                                IHS Number:
                                <strong>{{ $hasilUji['ihs_number'] }}</strong>
                            </p>

                            <p>
                                Nama pada Sandbox:
                                <strong>{{ $hasilUji['name'] }}</strong>
                            </p>

                            <p>
                                Jenis Kelamin:
                                <strong>{{ $hasilUji['gender'] }}</strong>
                            </p>

                            <p>
                                Tanggal Lahir:
                                <strong>{{ $hasilUji['birth_date'] }}</strong>
                            </p>

                        </div>

                        <small style="display: block; margin-top: 8px;">
                            Hasil ini membuktikan resource dapat diakses,
                            bukan verifikasi identitas dokter lokal.
                        </small>

                    </div>

                </div>

            @endif

        @else

            <div class="connection-alert success">
                <i class="fa-solid fa-eye"></i>

                <div>
                    <strong>Mode hanya melihat</strong>

                    <p>
                        Pengguna PMIK tidak memiliki akses untuk
                        menjalankan pengujian Practitioner Sandbox.
                    </p>
                </div>
            </div>

        @endif

    </div>


    {{-- PENCARIAN PATIENT BERDASARKAN NIK --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-id-card"></i>
            Cari Patient dengan NIK
        </h3>

        <p style="font-size: 12px; color: #777; line-height: 1.7; margin: 0 0 18px;">
            Mencari resource Patient di SATUSEHAT Sandbox berdasarkan NIK
            untuk memperoleh IHS Number. Pencarian ini hanya menampilkan
            hasil dan tidak mengubah data pasien maupun pemetaan lokal.
        </p>

        @if (auth()->user()->role === 'admin')

            {{-- VALIDASI INPUT --}}

            @if ($errors->has('nik'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-exclamation"></i>

                    <div>
                        <strong>{{ $errors->first('nik') }}</strong>
                    </div>
                </div>
            @endif

            {{-- NOTIFIKASI GAGAL --}}

            @if (session('patient_search_error'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-xmark"></i>

                    <div>
                        <strong>{{ session('patient_search_error') }}</strong>
                    </div>
                </div>
            @endif

            {{-- FORM CARI PATIENT --}}

            <form
                action="{{ route('pengaturan.integrasi-satusehat.patient-search') }}"
                method="POST"
                style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;"
            >
                @csrf

                <div style="flex: 1; min-width: 240px;">

                    <label
                        for="nik_patient"
                        style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 8px;"
                    >
                        NIK Patient (16 digit)
                    </label>

                    <input
                        type="text"
                        id="nik_patient"
                        name="nik"
                        inputmode="numeric"
                        pattern="[0-9]{16}"
                        maxlength="16"
                        placeholder="Masukkan 16 digit NIK"
                        value="{{ old('nik') }}"
                        required
                    >

                </div>

                <button type="submit" class="btn-test-connection">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari Patient
                </button>

            </form>

            {{-- HASIL PENCARIAN PATIENT --}}

            @if (session('patient_search_result'))

                @php
                    $hasilCari = session('patient_search_result');
                @endphp

                @if (!empty($hasilCari['patients']))

                    <div class="connection-alert success" style="margin-top: 18px;">

                        <i class="fa-solid fa-circle-check"></i>

                        <div style="width: 100%;">

                            <strong>
                                Ditemukan {{ $hasilCari['total'] }} data Patient.
                            </strong>

                            <div class="table-wrap" style="margin-top: 12px;">

                                <table class="satusehat-table">

                                    <thead>
                                        <tr>
                                            <th>No.</th>
                                            <th>Nama pada SATUSEHAT</th>
                                            <th>IHS Number</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach ($hasilCari['patients'] as $i => $p)
                                            <tr>
                                                <td>{{ $i + 1 }}</td>
                                                <td>{{ $p['name'] }}</td>
                                                <td><strong>{{ $p['id'] }}</strong></td>
                                            </tr>
                                        @endforeach
                                    </tbody>

                                </table>

                            </div>

                            @if (count($hasilCari['patients']) > 1)
                                <small style="display: block; margin-top: 8px;">
                                    Ditemukan lebih dari satu Patient. Cocokkan identitas
                                    sebelum memakai salah satu IHS Number.
                                </small>
                            @endif

                        </div>

                    </div>

                @else

                    <div class="connection-alert error" style="margin-top: 18px;">
                        <i class="fa-solid fa-circle-xmark"></i>

                        <div>
                            <strong>
                                Patient dengan NIK tersebut tidak ditemukan
                                di SATUSEHAT Sandbox.
                            </strong>

                            <p>
                                Pastikan NIK adalah data uji Sandbox yang valid.
                            </p>
                        </div>
                    </div>

                @endif

            @endif


            {{-- PASIEN YANG SUDAH DIPETAKAN (referensi untuk pencarian) --}}

            @php
    $pasienDipetakan = $pasienLokal->filter(function ($pasien) use ($pemetaanPasien) {
        $mapping = $pemetaanPasien->get($pasien->no_rm);

        $punyaIhsDiPasien = !empty($pasien->ihs_number);

        $punyaIhsDiPemetaan = $mapping
            && $mapping->status === 'sudah_dipetakan'
            && $mapping->ihs_number;

        return $punyaIhsDiPasien || $punyaIhsDiPemetaan;
    });
@endphp

            <div style="margin-top: 24px;">

                <h4 style="font-size: 13px; margin: 0 0 6px;">
                    <i class="fa-solid fa-link"></i>
                    Pasien yang Sudah Dipetakan
                    <span style="color: #888; font-weight: normal;">
                        ({{ $pasienDipetakan->count() }})
                    </span>
                </h4>

                <p style="font-size: 11px; color: #888; margin: 0 0 12px;">
                    Klik satu kali pada NIK atau IHS Number untuk memilih
                    seluruh angkanya, lalu salin dengan Ctrl+C.
                </p>

                <div class="table-wrap">

                    <table class="satusehat-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>No. RM</th>
                                <th>Nama Pasien</th>
                                <th>NIK</th>
                                <th>IHS Number</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($pasienDipetakan->values() as $i => $pasien)

                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $pasien->no_rm }}</td>
                                    <td>{{ $pasien->nama_pasien }}</td>
                                    <td style="user-select: all; cursor: pointer;">
                                        {{ $pasien->nik ?? '-' }}
                                    </td>
                                    <td style="user-select: all; cursor: pointer;">
    {{ $pasien->ihs_number ?: $pemetaanPasien->get($pasien->no_rm)?->ihs_number }}
</td>
                                </tr>

                            @empty

                                <tr>
                                    <td colspan="5" class="empty">
                                        Belum ada pasien yang dipetakan.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        @else

            <div class="connection-alert success">
                <i class="fa-solid fa-eye"></i>

                <div>
                    <strong>Mode hanya melihat</strong>

                    <p>
                        Pengguna PMIK tidak memiliki akses untuk
                        mencari Patient di SATUSEHAT Sandbox.
                    </p>
                </div>
            </div>

        @endif

    </div>


    {{-- PEMETAAN DOKTER LOKAL --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-user-doctor"></i>
            Pemetaan Dokter Lokal
        </h3>

        <p style="font-size: 12px; color: #777; line-height: 1.7; margin: 0 0 18px;">
            Menampilkan status pemetaan akun dokter lokal terhadap resource Practitioner SATUSEHAT. Pada environment Sandbox, pemetaan memakai data uji Practitioner dari dokumentasi SATUSEHAT.
        </p>

        <div class="table-wrap">

            <table class="satusehat-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Dokter</th>
                        <th>Poli</th>
                        <th>Status Pemetaan</th>
                        <th>IHS Number</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($dokterLokal as $index => $dokter)

                        @php
                            $mapping = $pemetaanPractitioner->get($dokter->id_user);

                            $sudahDipetakan = $mapping
                                && $mapping->status === 'sudah_dipetakan'
                                && $mapping->ihs_number;
                        @endphp

                        <tr>

                            <td>{{ $index + 1 }}</td>

                            <td>{{ $dokter->username }}</td>

                            <td>{{ $dokter->nama_poli ?? '-' }}</td>

                            <td>
                                @if ($sudahDipetakan)

                                    <span class="status-badge berhasil">
                                        Sudah Dipetakan
                                    </span>

                                @else

                                    <span class="status-badge tertunda">
                                        Belum Dipetakan
                                    </span>

                                @endif
                            </td>

                            <td>
                                {{ $mapping->ihs_number ?? '-' }}
                            </td>

                            <td>
                                @if ($sudahDipetakan)

                                    <span style="font-size: 11px; color: #16834a;">
                                        <i class="fa-solid fa-check-circle"></i>
                                        Terhubung
                                    </span>

                                @else

                                    <span style="font-size: 11px; color: #888;">
                                        Menunggu verifikasi identitas
                                    </span>

                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada akun dokter yang terdaftar.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <small style="display: block; margin-top: 12px; color: #888; font-size: 11px; line-height: 1.6;">
            Catatan: NIK dan IHS Number dokter pada environment Sandbox memakai data uji Practitioner dari SATUSEHAT, bukan identitas asli dokter. Pemetaan identitas asli dilakukan pada environment Production setelah verifikasi masing-masing dokter.
        </small>

    </div>


    {{-- RINGKASAN LOG --}}

    <div class="summary-grid">

        <div class="summary-card">

            <div class="summary-icon total">
                <i class="fa-solid fa-database"></i>
            </div>

            <div>
                <span>Total Log</span>
                <h3>{{ $total }}</h3>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon berhasil">
                <i class="fa-solid fa-circle-check"></i>
            </div>

            <div>
                <span>Berhasil</span>
                <h3>{{ $berhasil }}</h3>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon gagal">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>

            <div>
                <span>Gagal</span>
                <h3>{{ $gagal }}</h3>
            </div>

        </div>


        <div class="summary-card">

            <div class="summary-icon tertunda">
                <i class="fa-solid fa-clock"></i>
            </div>

            <div>
                <span>Tertunda</span>
                <h3>{{ $tertunda }}</h3>
            </div>

        </div>

    </div>


    {{-- RIWAYAT INTEGRASI SATUSEHAT --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-clock-rotate-left"></i>
            Riwayat Integrasi SATUSEHAT
        </h3>

        <div class="table-wrap">

            <table class="satusehat-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Resource</th>
                        <th>ID Lokal</th>
                        <th>IHS ID</th>
                        <th>Status</th>
                        <th>HTTP</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($logs as $index => $log)

                        <tr>

                            <td>
                                {{ $logs->firstItem() + $index }}
                            </td>

                            <td>
                                {{ $log->resource_type }}
                            </td>

                            <td>
                                {{ $log->local_id ?? '-' }}
                            </td>

                            <td>
                                {{ $log->ihs_id ?? '-' }}
                            </td>

                            <td>
                                <span class="status-badge {{ $log->status }}">
                                    {{ ucfirst($log->status) }}
                                </span>
                            </td>

                            <td>
                                {{ $log->http_status ?? '-' }}
                            </td>

                            <td>
                                {{ $log->created_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>

                            <td>
                                <a
                                    href="{{ route('pengaturan.integrasi-satusehat.show', $log->id) }}"
                                    class="btn-detail"
                                >
                                    <i class="fa-solid fa-eye"></i>
                                    Detail
                                </a>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="8" class="empty">
                                Belum ada riwayat integrasi SATUSEHAT.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINATION --}}

        <div class="pagination-wrapper">
            {{ $logs->links() }}
        </div>

    </div>

</div>

@endsection