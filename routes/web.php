<?php

use App\Http\Controllers\SatuSehatDokterController;
use App\Http\Controllers\SatuSehatLogController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PoliController;
use App\Http\Controllers\RadiologiController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PencarianKodeController;
use App\Http\Controllers\AuditTrailController;
use App\Http\Controllers\TtvController;
use App\Http\Controllers\AssesmenController;
use App\Http\Controllers\ClinicalPathwayController;
use App\Http\Controllers\ResumeMedisController;
use App\Http\Controllers\KajianAwalController;

/*
|--------------------------------------------------------------------------
| HAK AKSES
|--------------------------------------------------------------------------
| admin     : edit semua
| dokter    : edit SOAP, rujukan, informed consent, clinical pathway, resume.
|             Hanya LIHAT: TTV, kode ICD, radiologi, daftar pasien per poli.
|             Hanya bisa membuka poli miliknya sendiri (username = nama_dokter
|             di tabel poli), poli lain menampilkan 403.
| perawat   : edit TTV, S, O, clinical pathway.
|             Hanya LIHAT: A, P, ICD, rujukan, informed consent, resume, radiologi.
| pmik      : edit pendaftaran dan kode ICD (+ SNOMED), resume.
|             Hanya LIHAT: riwayat kunjungan, SOAP.
| radiologi : dashboard dan halaman radiologi.
|
| General Consent (halaman Poli Obgyn, Saraf, Jantung, dan Jiwa): dokter,
| perawat, pmik (+ admin) boleh mengisi dan menyimpan. Resume Medis baru
| terbuka setelah General Consent kunjungan tersebut tersimpan.
*/


// ======================================================================
// TANPA LOGIN
// ======================================================================

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| LOGIN / LOGOUT
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.process');

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');


// ======================================================================
// HARUS LOGIN
// ======================================================================

// BatasiPoliDokter: dokter hanya bisa membuka poli miliknya
Route::middleware(['auth', \App\Http\Middleware\BatasiPoliDokter::class])->group(function () {

    // ------------------------------------------------------------------
    // Dashboard: semua role
    // ------------------------------------------------------------------
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');


    // ------------------------------------------------------------------
    // Pendaftaran: pmik (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:pmik')
        ->prefix('pendaftaran')
        ->name('pendaftaran.')
        ->group(function () {

            Route::get('/', [PendaftaranController::class, 'index'])->name('index');
            Route::get('/create', [PendaftaranController::class, 'create'])->name('create');
            Route::post('/', [PendaftaranController::class, 'store'])->name('store');

            // Cek NIK dobel (JSON)
            Route::post('/cek-nik', [PendaftaranController::class, 'cekNik'])->name('cek-nik');

            // Riwayat kunjungan pasien (JSON), tambah kunjungan baru
            Route::get('/{no_rm}/kunjungan', [PendaftaranController::class, 'riwayatKunjungan'])
                ->name('kunjungan.riwayat');

            Route::post('/{no_rm}/kunjungan', [PendaftaranController::class, 'storeKunjungan'])
                ->name('kunjungan.store');

            // Edit & hapus satu kunjungan (berdasarkan id_pendaftaran)
            Route::put('/kunjungan/{id}', [PendaftaranController::class, 'updateKunjungan'])
                ->whereNumber('id')
                ->name('kunjungan.update');

            Route::delete('/kunjungan/{id}', [PendaftaranController::class, 'destroyKunjungan'])
                ->whereNumber('id')
                ->name('kunjungan.destroy');

            Route::get('/{id}', [PendaftaranController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [PendaftaranController::class, 'edit'])->name('edit');
            Route::put('/{id}', [PendaftaranController::class, 'update'])->name('update');
            Route::delete('/{id}', [PendaftaranController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/tambah', [PendaftaranController::class, 'tambah'])->name('tambah');
        });


    // ------------------------------------------------------------------
    // Poli (LIHAT SAJA): dokter, perawat, pmik (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,perawat,pmik')->group(function () {

        Route::get('/poli', [PoliController::class, 'index'])->name('poli');

        Route::get('/poli/show/{slug}', function ($slug) {
            return view('poli.' . $slug);
        })->name('poli.show');

        // Poli Syaraf
        Route::get('/poli/syaraf', [PoliController::class, 'saraf'])
            ->name('poli.syaraf');

        Route::get('/poli/syaraf/detail/{no_rm}', [PoliController::class, 'riwayatSaraf'])
            ->name('poli.syaraf.detail');

        Route::get('/poli/syaraf/kunjungan-baru/{no_rm}', [PoliController::class, 'kunjunganSaraf'])
            ->name('poli.syaraf.kunjungan-baru');

        Route::get('/poli/syaraf/detail/{no_rm}/{id_pendaftaran}', [PoliController::class, 'kunjunganSarafDetail'])
            ->name('poli.syaraf.kunjungan.detail');

        // Clinical Pathway Poli Saraf (lihat)
        Route::get('/poli/saraf/clinical-pathway', [PoliController::class, 'clinicalPathway'])
            ->name('poli.clinical_pathway');

        // Poli Obgyn
        Route::get('/poli/obgyn', [PoliController::class, 'obgyn'])
            ->name('poli.obgyn');

        Route::get('/poli/obgyn/kunjungan/{no_rm}', [PoliController::class, 'riwayatObgyn'])
            ->name('poli.obgyn.kunjungan');

        Route::get('/poli/obgyn/kunjungan/{no_rm}/{id_pendaftaran}', [PoliController::class, 'kunjunganObgyn'])
            ->name('poli.obgyn.kunjungan.detail');

        Route::get('/poli/obgyn/kunjungan-baru/{no_rm}', [PoliController::class, 'kunjunganObgyn'])
            ->name('poli.obgyn.kunjungan-baru');

        // Poli Jantung (DATABASE)
        Route::get('/poli/jantung', [PoliController::class, 'jantung'])
            ->name('poli.jantung');

        Route::get('/poli/jantung/detail/{no_rm}', [PoliController::class, 'riwayatJantung'])
            ->name('poli.jantung.riwayat');

        // Halaman kunjungan (assesmen) Poli Jantung
        Route::get('/poli/jantung/kunjungan/{no_rm}', [PoliController::class, 'kunjunganJantung'])
            ->name('poli.jantung.kunjungan');

        Route::get('/poli/jantung/kunjungan/{no_rm}/{id_pendaftaran}', [PoliController::class, 'kunjunganJantung'])
            ->name('poli.jantung.kunjungan.detail');

        // Poli Jiwa (DATABASE)
        Route::get('/poli/jiwa', [PoliController::class, 'jiwa'])
            ->name('poli.jiwa');

        Route::get('/poli/jiwa/detail/{no_rm}', [PoliController::class, 'riwayatJiwa'])
            ->name('poli.jiwa.riwayat');

        // Halaman kunjungan (assesmen) Poli Jiwa
        Route::get('/poli/jiwa/kunjungan/{no_rm}', [PoliController::class, 'kunjunganJiwa'])
            ->name('poli.jiwa.kunjungan');

        Route::get('/poli/jiwa/kunjungan/{no_rm}/{id_pendaftaran}', [PoliController::class, 'kunjunganJiwa'])
            ->name('poli.jiwa.kunjungan.detail');
    });


    // ------------------------------------------------------------------
    // Poli (UBAH STATUS PERIKSA): dokter, perawat (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,perawat')->group(function () {

        Route::patch('/poli/syaraf/status-periksa/{id}', [PoliController::class, 'updateStatusPeriksa'])
            ->name('poli.syaraf.status-periksa');

        Route::patch('/poli/obgyn/status-periksa/{id}', [PoliController::class, 'updateStatusPeriksaObgyn'])
            ->name('poli.obgyn.status-periksa');

        Route::patch('/poli/jantung/status-periksa/{id}', [PoliController::class, 'updateStatusPeriksaJantung'])
            ->name('poli.jantung.status-periksa');

        Route::patch('/poli/jiwa/status-periksa/{id}', [PoliController::class, 'updateStatusPeriksaJiwa'])
            ->name('poli.jiwa.status-periksa');
    });


    // ------------------------------------------------------------------
    // TTV: perawat (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:perawat')->group(function () {

        Route::post('/poli/syaraf/ttv', [TtvController::class, 'store'])
            ->name('poli.syaraf.ttv.store');

        Route::post('/poli/obgyn/ttv', [TtvController::class, 'store'])
            ->name('poli.obgyn.ttv.store');

        Route::post('/poli/jantung/ttv', [TtvController::class, 'store'])
            ->name('poli.jantung.ttv.store');

        Route::post('/poli/jiwa/ttv', [TtvController::class, 'store'])
            ->name('poli.jiwa.ttv.store');
    });


    // ------------------------------------------------------------------
    // Clinical Pathway + Kajian Awal Poli Saraf: dokter, perawat (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,perawat')->group(function () {

        Route::post('/poli/syaraf/clinical-pathway', [ClinicalPathwayController::class, 'store'])
            ->name('poli.syaraf.clinical-pathway.store');

        Route::post('/poli/syaraf/kajian-awal', [KajianAwalController::class, 'store'])
            ->name('poli.syaraf.kajian-awal.store');
    });


    // ------------------------------------------------------------------
    // Asesmen: dokter, perawat, pmik
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,perawat,pmik')->group(function () {

        Route::post('/poli/syaraf/assesmen', [AssesmenController::class, 'store'])
            ->name('poli.syaraf.assesmen.store');

        Route::post('/poli/obgyn/assesmen', [AssesmenController::class, 'store'])
            ->name('poli.obgyn.assesmen.store');

        Route::post('/poli/jantung/assesmen', [AssesmenController::class, 'store'])
            ->name('poli.jantung.assesmen.store');

        Route::post('/poli/jiwa/assesmen', [AssesmenController::class, 'store'])
            ->name('poli.jiwa.assesmen.store');
    });


    // ------------------------------------------------------------------
    // General Consent: perawat, pmik (+ admin sesuai middleware role)
    // ------------------------------------------------------------------
    Route::middleware('role:perawat,pmik')->group(function () {

        Route::post('/poli/obgyn/general-consent/simpan', [PoliController::class, 'simpanGeneralConsent'])
            ->name('poli.obgyn.general-consent.simpan');

        Route::post('/poli/syaraf/general-consent/simpan', [PoliController::class, 'simpanGeneralConsent'])
            ->name('poli.syaraf.general-consent.simpan');
    });


    // ------------------------------------------------------------------
    // Resume Medis: dokter, pmik (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,pmik')->group(function () {

        Route::post('/poli/{poli}/resume-medis', [ResumeMedisController::class, 'store'])
            ->whereIn('poli', ['obgyn', 'syaraf', 'jantung', 'jiwa'])
            ->name('poli.resume.store');
    });


    // ------------------------------------------------------------------
    // Rujukan & Informed Consent: dokter (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:dokter')->group(function () {

        Route::post('/poli/syaraf/rujukan', [PoliController::class, 'kirimRujukan'])
            ->name('poli.syaraf.rujukan');

        Route::post('/poli/obgyn/rujukan', [PoliController::class, 'kirimRujukanObgyn'])
            ->name('poli.obgyn.rujukan');

        Route::post('/poli/jantung/rujukan', [PoliController::class, 'kirimRujukanKunjungan'])
            ->name('poli.jantung.rujukan');

        Route::post('/poli/jiwa/rujukan', [PoliController::class, 'kirimRujukanKunjungan'])
            ->name('poli.jiwa.rujukan');

        Route::post('/poli/obgyn/informed-consent', [PoliController::class, 'simpanInformedConsent'])
            ->name('poli.obgyn.informed.simpan');
    });


    // ------------------------------------------------------------------
    // Pencarian Kode ICD (ICD-10 & ICD-9-CM): pmik (+ admin)
    // ------------------------------------------------------------------
    Route::middleware('role:pmik')->group(function () {

        Route::get('/cari-kode/{jenis}', [PencarianKodeController::class, 'cari'])
            ->whereIn('jenis', ['penyakit', 'tindakan'])
            ->name('cari.kode');
    });


    // ------------------------------------------------------------------
    // Radiologi: radiologi, dokter
    // ------------------------------------------------------------------
    Route::middleware('role:dokter,radiologi')->group(function () {

        Route::get('/radiologi', [RadiologiController::class, 'index'])
            ->name('radiologi.index');

        Route::post('/radiologi', [RadiologiController::class, 'store'])
            ->name('radiologi.store');
    });


    // ------------------------------------------------------------------
    // File scan radiologi: radiologi, dokter, perawat, pmik
    // ------------------------------------------------------------------
    Route::middleware('role:radiologi,dokter,perawat,pmik')->group(function () {

        Route::get('/radiologi/scan/{id}', [RadiologiController::class, 'scan'])
            ->whereNumber('id')
            ->name('radiologi.scan');
    });


    // ------------------------------------------------------------------
    // Audit Trail: admin saja
    // ------------------------------------------------------------------
    Route::middleware('role:admin')->group(function () {

        Route::get('/audit-trail', [AuditTrailController::class, 'index'])
            ->name('audit-trail.index');
    });


    // ==================================================================
    // INTEGRASI SATUSEHAT
    // ==================================================================

    // Halaman integrasi dan riwayat log: admin, pmik
    Route::middleware('role:admin,pmik')
        ->prefix('pengaturan')
        ->name('pengaturan.')
        ->group(function () {

            Route::get('/integrasi-satusehat', [SatuSehatLogController::class, 'index'])
                ->name('integrasi-satusehat.index');

            Route::get('/integrasi-satusehat/{id}', [SatuSehatLogController::class, 'show'])
                ->whereNumber('id')
                ->name('integrasi-satusehat.show');
        });


    // UJI KONEKSI SATUSEHAT: khusus admin
    Route::post(
        '/pengaturan/integrasi-satusehat/uji-koneksi',
        [SatuSehatLogController::class, 'testConnection']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.test');


    // PENCARIAN PATIENT SATUSEHAT: khusus admin
    Route::post(
        '/pengaturan/integrasi-satusehat/cari-patient',
        [SatuSehatLogController::class, 'searchPatient']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.patient-search');


    // PENCARIAN PRACTITIONER SATUSEHAT: khusus admin
    Route::post(
        '/pengaturan/integrasi-satusehat/cari-practitioner',
        [SatuSehatLogController::class, 'searchPractitioner']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.practitioner-search');


    // PEMETAAN PATIENT SATUSEHAT: khusus admin
    Route::post(
        '/pengaturan/integrasi-satusehat/petakan-patient',
        [SatuSehatLogController::class, 'mapLocalPatient']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.map-patient');


    // PEMETAAN PRACTITIONER SATUSEHAT: khusus admin
    Route::post(
        '/pengaturan/integrasi-satusehat/petakan-practitioner',
        [SatuSehatLogController::class, 'mapPractitioner']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.map-practitioner');


    // UJI PRACTITIONER SANDBOX: khusus admin
    // Tidak menghubungkan IHS Number contoh dengan dokter lokal.
    Route::post(
        '/pengaturan/integrasi-satusehat/uji-practitioner-sandbox',
        [SatuSehatLogController::class, 'testPractitionerSandbox']
    )
        ->middleware('role:admin')
        ->name('pengaturan.integrasi-satusehat.test-practitioner-sandbox');

});