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

    {{-- NOTIFIKASI HASIL UJI KONEKSI --}}

    @if (session('connection_success'))
        <div class="connection-alert success">
            <i class="fa-solid fa-circle-check"></i>

            <div>
                <strong>{{ session('connection_success.message') }}</strong>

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


    {{-- NOTIFIKASI PEMETAAN PASIEN --}}

    @if (session('mapping_success'))
        <div class="connection-alert success">
            <i class="fa-solid fa-circle-check"></i>
            <div>
                <strong>{{ session('mapping_success') }}</strong>
            </div>
        </div>
    @endif

    @if (session('mapping_error'))
        <div class="connection-alert error">
            <i class="fa-solid fa-circle-xmark"></i>
            <div>
                <strong>{{ session('mapping_error') }}</strong>
            </div>
        </div>
    @endif


    {{-- NOTIFIKASI PEMETAAN PRACTITIONER --}}

    @if (session('practitioner_mapping_success'))
        <div class="connection-alert success">
            <i class="fa-solid fa-circle-check"></i>
            <div>
                <strong>{{ session('practitioner_mapping_success') }}</strong>
            </div>
        </div>
    @endif

    @if (session('practitioner_mapping_error'))
        <div class="connection-alert error">
            <i class="fa-solid fa-circle-xmark"></i>
            <div>
                <strong>{{ session('practitioner_mapping_error') }}</strong>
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
                    Lakukan pengujian untuk memastikan sistem
                    terhubung dengan API SATUSEHAT Sandbox.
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


    {{-- PEMETAAN PASIEN LOKAL --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-link"></i>
            Pemetaan Pasien Lokal
        </h3>

        <p style="font-size: 13px; color: #777; margin-bottom: 18px;">
            Hubungkan data pasien dari database klinik dengan Patient
            yang telah terdaftar di SATUSEHAT Sandbox berdasarkan NIK
            dan kecocokan identitas.
        </p>

        @if (auth()->user()->role === 'admin')

            <div class="table-wrap">

                <table class="satusehat-table">

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>No. Rekam Medis</th>
                            <th>Nama Pasien</th>
                            <th>Status Pemetaan</th>
                            <th>IHS Number</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($pasienLokal as $index => $pasien)

                            @php
                                $mapping = $pemetaanPasien->get($pasien->no_rm);

                                $sudahDipetakan = $mapping
                                    && $mapping->status === 'sudah_dipetakan'
                                    && $mapping->ihs_number;
                            @endphp

                            <tr>

                                <td>{{ $index + 1 }}</td>

                                <td>{{ $pasien->no_rm }}</td>

                                <td>{{ $pasien->nama_pasien }}</td>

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
                                    @if (!$sudahDipetakan)

                                        <form
                                            action="{{ route('pengaturan.integrasi-satusehat.map-patient') }}"
                                            method="POST"
                                            onsubmit="return confirm('Petakan pasien {{ addslashes($pasien->nama_pasien) }} ke SATUSEHAT menggunakan NIK yang tersimpan di database?')"
                                        >
                                            @csrf

                                            <input
                                                type="hidden"
                                                name="no_rm"
                                                value="{{ $pasien->no_rm }}"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-detail"
                                                style="border: none; cursor: pointer;"
                                            >
                                                <i class="fa-solid fa-link"></i>
                                                Petakan
                                            </button>
                                        </form>

                                    @else

                                        <span style="font-size: 12px; color: #16834a;">
                                            <i class="fa-solid fa-check-circle"></i>
                                            Terhubung
                                        </span>

                                    @endif
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="empty">
                                    Belum ada data pasien lokal.
                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        @else

            <div class="connection-alert success">
                <i class="fa-solid fa-eye"></i>
                <div>
                    <strong>Mode hanya melihat</strong>
                    <p>Pengguna PMIK dapat melihat informasi pemetaan pasien.</p>
                </div>
            </div>

        @endif

    </div>


    {{-- PENCARIAN PATIENT SANDBOX --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-hospital-user"></i>
            Pencarian Patient SATUSEHAT
        </h3>

        <p style="font-size: 13px; color: #777; margin-bottom: 18px;">
            Cari data Patient yang tersedia pada lingkungan
            SATUSEHAT Sandbox menggunakan NIK data uji.
        </p>

        {{-- NOTIFIKASI KESALAHAN VALIDASI PATIENT --}}

        @if ($errors->has('nik'))
            <div class="connection-alert error" style="margin-bottom: 15px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong>{{ $errors->first('nik') }}</strong>
                </div>
            </div>
        @endif

        {{-- NOTIFIKASI PENCARIAN PATIENT GAGAL --}}

        @if (session('patient_search_error'))
            <div class="connection-alert error" style="margin-bottom: 15px;">
                <i class="fa-solid fa-circle-xmark"></i>
                <div>
                    <strong>{{ session('patient_search_error') }}</strong>
                </div>
            </div>
        @endif

        {{-- FORM PENCARIAN PATIENT KHUSUS ADMIN --}}

        @if (auth()->user()->role === 'admin')

            <form
                action="{{ route('pengaturan.integrasi-satusehat.patient-search') }}"
                method="POST"
                style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;"
            >
                @csrf

                <div style="flex: 1; min-width: 240px;">
                    <label
                        for="nik"
                        style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;"
                    >
                        NIK Pasien Sandbox
                    </label>

                    <input
                        type="text"
                        id="nik"
                        name="nik"
                        maxlength="16"
                        minlength="16"
                        inputmode="numeric"
                        pattern="[0-9]{16}"
                        placeholder="Masukkan 16 digit NIK Sandbox"
                        value="{{ old('nik') }}"
                        required
                        style="width: 100%; padding: 11px 13px; border: 1px solid #ddd; border-radius: 6px; font-family: 'Poppins', sans-serif; font-size: 13px;"
                    >
                </div>

                <button
                    type="submit"
                    class="btn-test-connection"
                    style="height: 42px;"
                >
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari Patient
                </button>

            </form>

            <small style="display: block; margin-top: 10px; color: #888;">
                Gunakan NIK khusus data uji Sandbox, bukan NIK pasien asli.
            </small>

        @else

            <div class="connection-alert success">
                <i class="fa-solid fa-eye"></i>
                <div>
                    <strong>Mode hanya melihat</strong>
                    <p>Pengguna PMIK dapat melihat hasil pencarian dan riwayat integrasi.</p>
                </div>
            </div>

        @endif

    </div>


    {{-- HASIL PENCARIAN PATIENT --}}

    @if (session('patient_search_result'))

        @php
            $hasilPatient = session('patient_search_result');
        @endphp

        <div class="satusehat-card">

            <h3 class="satusehat-title">
                Hasil Pencarian Patient
            </h3>

            <div style="margin-bottom: 15px; font-size: 13px; color: #555;">
                Jumlah data ditemukan:
                <strong>{{ $hasilPatient['total'] }}</strong>
            </div>

            @if (count($hasilPatient['patients']) > 0)

                <div class="table-wrap">

                    <table class="satusehat-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Patient</th>
                                <th>IHS ID</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($hasilPatient['patients'] as $index => $patient)

                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $patient['name'] }}</td>
                                    <td>{{ $patient['id'] }}</td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <div class="connection-alert error">
                    <i class="fa-solid fa-circle-info"></i>
                    <div>
                        <strong>Patient tidak ditemukan.</strong>
                        <p>Tidak ada data Patient yang sesuai dengan pencarian.</p>
                    </div>
                </div>

            @endif

        </div>

    @endif


    {{-- PENCARIAN PRACTITIONER SANDBOX --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-user-doctor"></i>
            Pencarian Practitioner SATUSEHAT
        </h3>

        <p style="font-size: 13px; color: #777; margin-bottom: 18px;">
            Cari data tenaga kesehatan yang tersedia pada lingkungan
            SATUSEHAT Sandbox menggunakan NIK data uji.
        </p>

        {{-- NOTIFIKASI PENCARIAN PRACTITIONER GAGAL --}}

        @if (session('practitioner_search_error'))
            <div class="connection-alert error" style="margin-bottom: 15px;">
                <i class="fa-solid fa-circle-xmark"></i>
                <div>
                    <strong>{{ session('practitioner_search_error') }}</strong>
                </div>
            </div>
        @endif

        {{-- FORM PENCARIAN PRACTITIONER KHUSUS ADMIN --}}

        @if (auth()->user()->role === 'admin')

            <form
                action="{{ route('pengaturan.integrasi-satusehat.practitioner-search') }}"
                method="POST"
                style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;"
            >
                @csrf

                <div style="flex: 1; min-width: 240px;">
                    <label
                        for="nik_practitioner"
                        style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;"
                    >
                        NIK Tenaga Kesehatan Sandbox
                    </label>

                    <input
                        type="text"
                        id="nik_practitioner"
                        name="nik"
                        maxlength="16"
                        minlength="16"
                        inputmode="numeric"
                        pattern="[0-9]{16}"
                        placeholder="Masukkan 16 digit NIK Sandbox"
                        required
                        style="width: 100%; padding: 11px 13px; border: 1px solid #ddd; border-radius: 6px; font-family: 'Poppins', sans-serif; font-size: 13px;"
                    >
                </div>

                <button
                    type="submit"
                    class="btn-test-connection"
                    style="height: 42px;"
                >
                    <i class="fa-solid fa-magnifying-glass"></i>
                    Cari Practitioner
                </button>

            </form>

            <small style="display: block; margin-top: 10px; color: #888;">
                Gunakan NIK khusus tenaga kesehatan data uji Sandbox.
            </small>

        @endif

    </div>


    {{-- HASIL PENCARIAN PRACTITIONER --}}

    @if (session('practitioner_search_result'))

        @php
            $hasilPractitioner = session('practitioner_search_result');
        @endphp

        <div class="satusehat-card">

            <h3 class="satusehat-title">
                Hasil Pencarian Practitioner
            </h3>

            <div style="margin-bottom: 15px; font-size: 13px; color: #555;">
                Jumlah data ditemukan:
                <strong>{{ $hasilPractitioner['total'] }}</strong>
            </div>

            @if (count($hasilPractitioner['practitioners']) > 0)

                <div class="table-wrap">

                    <table class="satusehat-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Practitioner</th>
                                <th>IHS ID</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($hasilPractitioner['practitioners'] as $index => $practitioner)

                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $practitioner['name'] }}</td>
                                    <td>{{ $practitioner['id'] }}</td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @else

                <div class="connection-alert error">
                    <i class="fa-solid fa-circle-info"></i>
                    <div>
                        <strong>Practitioner tidak ditemukan.</strong>
                        <p>Tidak ada data Practitioner yang sesuai dengan pencarian.</p>
                    </div>
                </div>

            @endif

        </div>

    @endif


    {{-- UJI AKSES PRACTITIONER SANDBOX --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-flask"></i>
            Uji Akses Practitioner Sandbox
        </h3>

        <p style="font-size: 13px; color: #777; margin-bottom: 18px;">
            Gunakan IHS Number Practitioner data uji untuk memastikan
            sistem dapat mengambil resource Practitioner dari SATUSEHAT Sandbox.
            Pengujian ini tidak menghubungkan data dengan dokter lokal.
        </p>

        @if (auth()->user()->role === 'admin')

            @if ($errors->has('ihs_number'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>
                        <strong>{{ $errors->first('ihs_number') }}</strong>
                    </div>
                </div>
            @endif

            @if (session('practitioner_sandbox_error'))
                <div class="connection-alert error" style="margin-bottom: 15px;">
                    <i class="fa-solid fa-circle-xmark"></i>
                    <div>
                        <strong>{{ session('practitioner_sandbox_error') }}</strong>
                    </div>
                </div>
            @endif

            <form
                action="{{ route('pengaturan.integrasi-satusehat.test-practitioner-sandbox') }}"
                method="POST"
                style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;"
            >
                @csrf

                <div style="flex: 1; min-width: 240px;">
                    <label
                        for="ihs_number"
                        style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 8px;"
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
                        style="width: 100%; padding: 11px 13px; border: 1px solid #ddd; border-radius: 6px; font-family: 'Poppins', sans-serif; font-size: 13px;"
                    >
                </div>

                <button
                    type="submit"
                    class="btn-test-connection"
                    style="height: 42px;"
                >
                    <i class="fa-solid fa-vial"></i>
                    Uji Practitioner
                </button>
            </form>

            <small style="display: block; margin-top: 10px; color: #888;">
                Contoh IHS Number data uji yang sebelumnya berhasil diakses:
                10009880728.
            </small>

            @if (session('practitioner_sandbox_result'))
                @php
                    $hasilUji = session('practitioner_sandbox_result');
                @endphp

                <div class="connection-alert success" style="margin-top: 18px;">
                    <i class="fa-solid fa-circle-check"></i>

                    <div style="width: 100%;">
                        <strong>Resource Practitioner berhasil diakses.</strong>

                        <p style="margin-top: 8px;">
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

                        <small style="display: block; margin-top: 8px;">
                            Hasil ini hanya membuktikan resource dapat diakses,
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
                    <p>Pengguna PMIK tidak memiliki akses untuk menjalankan pengujian.</p>
                </div>
            </div>

        @endif

    </div>


    {{-- PEMETAAN PRACTITIONER LOKAL --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
            <i class="fa-solid fa-link"></i>
            Pemetaan Dokter Lokal
        </h3>

        <p style="font-size: 13px; color: #777; margin-bottom: 18px;">
            Menampilkan status pemetaan akun dokter lokal terhadap
            resource Practitioner SATUSEHAT. Pemetaan dilakukan setelah
            IHS Number resmi masing-masing dokter berhasil diverifikasi.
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
                                    <span style="font-size: 12px; color: #16834a;">
                                        <i class="fa-solid fa-check-circle"></i>
                                        Terhubung
                                    </span>
                                @else
                                    <span style="font-size: 12px; color: #888;">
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

        <small style="display: block; margin-top: 12px; color: #888;">
            IHS Number dokter lokal tidak diisi menggunakan nomor data uji
            Sandbox. Pemetaan menunggu verifikasi identitas masing-masing dokter.
        </small>

    </div>


    {{-- RINGKASAN --}}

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


    {{-- RIWAYAT INTEGRASI --}}

    <div class="satusehat-card">

        <h3 class="satusehat-title">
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
