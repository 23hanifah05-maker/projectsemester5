<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\SatuSehatLog;
use App\Models\SatuSehatPatient;
use App\Models\SatuSehatPractitioner;
use App\Services\SatuSehatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SatuSehatLogController extends Controller
{
    /**
     * Menampilkan halaman integrasi SATUSEHAT.
     */
    public function index()
    {
        $logs = SatuSehatLog::latest()->paginate(10);

        $total = SatuSehatLog::count();
        $berhasil = SatuSehatLog::where('status', 'berhasil')->count();
        $gagal = SatuSehatLog::where('status', 'gagal')->count();
        $tertunda = SatuSehatLog::where('status', 'tertunda')->count();

        // ==========================================
        // PEMETAAN PASIEN
        // ==========================================

        $pasienLokal = Pasien::orderBy('nama_pasien')->get();

        $pemetaanPasien = SatuSehatPatient::all()
            ->keyBy('no_rm');

        /*
         * Menampilkan IHS Number dari tabel pasien
         * jika belum terdapat baris pemetaan.
         *
         * Perubahan hanya dilakukan pada data tampilan,
         * bukan langsung ke database.
         */
        foreach ($pasienLokal as $pasien) {

            if (!$pemetaanPasien->has($pasien->no_rm)) {

                if ($pasien->ihs_number) {
                    $pemetaanPasien->put(
                        $pasien->no_rm,
                        new SatuSehatPatient([
                            'no_rm' => $pasien->no_rm,
                            'ihs_number' => $pasien->ihs_number,
                            'status' => 'belum_dipetakan',
                        ])
                    );
                }

                continue;
            }

            $mapping = $pemetaanPasien->get($pasien->no_rm);

            if (!$mapping->ihs_number && $pasien->ihs_number) {
                $mapping->ihs_number = $pasien->ihs_number;
            }
        }


        // ==========================================
        // PEMETAAN PRACTITIONER / DOKTER
        // ==========================================

        // Mengambil seluruh akun dokter beserta nama poli.
        $dokterLokal = DB::table('user')
            ->leftJoin(
                'poli',
                'user.id_poli',
                '=',
                'poli.id_poli'
            )
            ->where('user.role', 'dokter')
            ->select(
                'user.id_user',
                'user.username',
                'user.id_poli',
                'poli.nama_poli'
            )
            ->orderBy('user.id_user')
            ->get();

        // Mengambil seluruh data pemetaan Practitioner.
        $pemetaanPractitioner = SatuSehatPractitioner::all()
            ->keyBy('id_user');

        /*
         * Jika akun dokter belum mempunyai baris pemetaan,
         * buat objek sementara untuk kebutuhan tampilan.
         *
         * Data ini belum disimpan ke database.
         */
        foreach ($dokterLokal as $dokter) {

            if (!$pemetaanPractitioner->has($dokter->id_user)) {

                $pemetaanPractitioner->put(
                    $dokter->id_user,
                    new SatuSehatPractitioner([
                        'id_user' => $dokter->id_user,
                        'ihs_number' => null,
                        'status' => 'belum_dipetakan',
                    ])
                );
            }
        }


        return view(
            'pengaturan.integrasi-satusehat.index',
            compact(
                'logs',
                'total',
                'berhasil',
                'gagal',
                'tertunda',
                'pasienLokal',
                'pemetaanPasien',
                'dokterLokal',
                'pemetaanPractitioner'
            )
        );
    }


    /**
     * Menampilkan detail log integrasi SATUSEHAT.
     */
    public function show($id)
    {
        $log = SatuSehatLog::findOrFail($id);

        return view(
            'pengaturan.integrasi-satusehat.show',
            compact('log')
        );
    }


    /**
     * Menguji koneksi ke SATUSEHAT Sandbox.
     */
    public function testConnection(SatuSehatService $service)
    {
        try {

            $organizationId = config(
                'services.satusehat.organization_id'
            );

            if (!$organizationId) {
                return redirect()
                    ->route('pengaturan.integrasi-satusehat.index')
                    ->with(
                        'connection_error',
                        'Organization ID belum dikonfigurasi.'
                    );
            }

            $token = $service->getAccessToken();

            $url = rtrim(
                config('services.satusehat.base_url'),
                '/'
            ) . '/Organization/' . $organizationId;

            $response = Http::withToken($token)
                ->accept('application/fhir+json')
                ->get($url);

            if ($response->successful()) {

                return redirect()
                    ->route('pengaturan.integrasi-satusehat.index')
                    ->with('connection_success', [
                        'message' => 'Koneksi SATUSEHAT Sandbox berhasil.',
                        'http_status' => $response->status(),
                        'organization_name' => $response->json('name') ?? '-',
                    ]);
            }

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'connection_error',
                    'Pengujian koneksi gagal. HTTP Status: '
                    . $response->status()
                );

        } catch (\Throwable $e) {

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'connection_error',
                    'Pengujian koneksi gagal. Periksa konfigurasi SATUSEHAT dan koneksi internet.'
                );
        }
    }


    /**
     * Mencari Patient berdasarkan NIK Sandbox secara manual.
     */
    public function searchPatient(
        Request $request,
        SatuSehatService $service
    ) {
        $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        try {

            $bundle = $service->searchPatientByNik(
                $request->nik
            );

            $entries = $bundle['entry'] ?? [];
            $patients = [];

            foreach ($entries as $entry) {

                $resource = $entry['resource'] ?? [];

                if (($resource['resourceType'] ?? '') !== 'Patient') {
                    continue;
                }

                $humanName = $resource['name'][0] ?? [];

                $patientName = $humanName['text']
                    ?? trim(implode(' ', array_filter(array_merge(
                        $humanName['prefix'] ?? [],
                        $humanName['given'] ?? [],
                        [$humanName['family'] ?? '']
                    ))));

                $patients[] = [
                    'id' => $resource['id'] ?? '-',
                    'name' => $patientName ?: 'Nama tidak tersedia',
                ];
            }

            $jumlah = $bundle['total'] ?? count($patients);

            $ihsId = count($patients) === 1
                ? $patients[0]['id']
                : null;

            SatuSehatLog::create([
                'resource_type' => 'Patient',
                'local_id' => 'PENCARIAN-PATIENT',
                'ihs_id' => $ihsId,
                'status' => 'berhasil',
                'http_status' => 200,
                'message' => 'Pencarian Patient berhasil. Ditemukan '
                    . $jumlah . ' data.',
                'response' => [
                    'resourceType' => $bundle['resourceType'] ?? 'Bundle',
                    'total' => $jumlah,
                    'patient_ids' => array_column($patients, 'id'),
                ],
            ]);

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with('patient_search_result', [
                    'total' => $jumlah,
                    'patients' => $patients,
                ]);

        } catch (\Throwable $e) {

            SatuSehatLog::create([
                'resource_type' => 'Patient',
                'local_id' => 'PENCARIAN-PATIENT',
                'ihs_id' => null,
                'status' => 'gagal',
                'http_status' => null,
                'message' => $e->getMessage(),
                'response' => [
                    'keterangan' => 'Pencarian Patient Sandbox gagal.',
                ],
            ]);

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'patient_search_error',
                    'Pencarian Patient gagal. Periksa NIK Sandbox atau koneksi SATUSEHAT.'
                );
        }
    }


    /**
     * Memetakan pasien lokal dengan Patient SATUSEHAT.
     */
    public function mapLocalPatient(
        Request $request,
        SatuSehatService $service
    ) {
        $validated = $request->validate([
            'no_rm' => ['required', 'exists:pasien,no_rm'],
        ]);

        $pasien = Pasien::findOrFail($validated['no_rm']);

        try {

            $ihsId = $pasien->ihs_number;

            if (!$ihsId || !preg_match('/^P[0-9]+$/', $ihsId)) {
                throw new \RuntimeException(
                    'IHS Number pasien belum tersedia atau formatnya tidak valid. '
                    . 'Pemetaan tidak dapat dilakukan.'
                );
            }

            // Mengambil resource Patient berdasarkan IHS Number.
            $patient = $service->getPatientByIhsNumber($ihsId);

            if (($patient['resourceType'] ?? null) !== 'Patient') {
                throw new \RuntimeException(
                    'Respons SATUSEHAT bukan resource Patient.'
                );
            }

            if (($patient['id'] ?? null) !== $ihsId) {
                throw new \RuntimeException(
                    'IHS Number pada respons SATUSEHAT tidak sesuai dengan data lokal.'
                );
            }

            // Mencegah IHS Number ganda pada pasien lokal.
            $ihsDipakaiPasienLain = Pasien::where('ihs_number', $ihsId)
                ->where('no_rm', '!=', $pasien->no_rm)
                ->exists();

            if ($ihsDipakaiPasienLain) {
                throw new \RuntimeException(
                    'IHS Number tersebut sudah digunakan oleh pasien lokal lain.'
                );
            }

            $mappingLain = SatuSehatPatient::where('ihs_number', $ihsId)
                ->where('no_rm', '!=', $pasien->no_rm)
                ->exists();

            if ($mappingLain) {
                throw new \RuntimeException(
                    'IHS Number tersebut sudah terhubung dengan nomor RM lain.'
                );
            }

            $mapping = SatuSehatPatient::firstOrNew([
                'no_rm' => $pasien->no_rm,
            ]);

            if (
                $mapping->exists &&
                $mapping->ihs_number &&
                $mapping->ihs_number !== $ihsId
            ) {
                throw new \RuntimeException(
                    'Pasien lokal sudah memiliki pemetaan IHS Number yang berbeda. '
                    . 'Periksa pemetaan sebelumnya sebelum melanjutkan.'
                );
            }

            $mapping->ihs_number = $ihsId;
            $mapping->status = 'sudah_dipetakan';
            $mapping->save();

            $service->saveLog(
                'Patient',
                $pasien->no_rm,
                $ihsId,
                'berhasil',
                200,
                'Resource Patient berhasil diakses dan IHS Number berhasil disinkronkan.',
                [
                    'resourceType' => 'Patient',
                    'patient_id' => $ihsId,
                    'verification' => 'IHS Number pada respons sama dengan IHS Number lokal.',
                ]
            );

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'mapping_success',
                    'Resource Patient untuk pasien '
                    . $pasien->nama_pasien
                    . ' berhasil diakses dan IHS Number berhasil disinkronkan. '
                    . 'IHS Number: ' . $ihsId
                );

        } catch (\Throwable $e) {

            $service->saveLog(
                'Patient',
                $pasien->no_rm,
                $pasien->ihs_number,
                'gagal',
                null,
                $e->getMessage(),
                [
                    'keterangan' => 'Sinkronisasi IHS Number ke tabel pemetaan SATUSEHAT gagal.',
                ]
            );

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'mapping_error',
                    $e->getMessage()
                );
        }
    }


    /**
     * Mencari Practitioner berdasarkan NIK Sandbox.
     */
    public function searchPractitioner(
        Request $request,
        SatuSehatService $service
    ) {
        $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        try {

            $bundle = $service->searchPractitionerByNik(
                $request->nik
            );

            $entries = $bundle['entry'] ?? [];
            $practitioners = [];

            foreach ($entries as $entry) {

                $resource = $entry['resource'] ?? [];

                if (
                    ($resource['resourceType'] ?? '') !== 'Practitioner'
                ) {
                    continue;
                }

                $humanName = $resource['name'][0] ?? [];

                $practitionerName = $humanName['text']
                    ?? trim(implode(' ', array_filter(array_merge(
                        $humanName['prefix'] ?? [],
                        $humanName['given'] ?? [],
                        [$humanName['family'] ?? '']
                    ))));

                $practitioners[] = [
                    'id' => $resource['id'] ?? '-',
                    'name' => $practitionerName
                        ?: 'Nama tidak tersedia',
                ];
            }

            $jumlah = $bundle['total'] ?? count($practitioners);

            $ihsId = count($practitioners) === 1
                ? $practitioners[0]['id']
                : null;

            SatuSehatLog::create([
                'resource_type' => 'Practitioner',
                'local_id' => 'PENCARIAN-PRACTITIONER',
                'ihs_id' => $ihsId,
                'status' => 'berhasil',
                'http_status' => 200,
                'message' => 'Pencarian Practitioner berhasil. Ditemukan '
                    . $jumlah . ' data.',
                'response' => [
                    'resourceType' => $bundle['resourceType'] ?? 'Bundle',
                    'total' => $jumlah,
                    'practitioner_ids' => array_column(
                        $practitioners,
                        'id'
                    ),
                ],
            ]);

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with('practitioner_search_result', [
                    'total' => $jumlah,
                    'practitioners' => $practitioners,
                ]);

        } catch (\Throwable $e) {

            SatuSehatLog::create([
                'resource_type' => 'Practitioner',
                'local_id' => 'PENCARIAN-PRACTITIONER',
                'ihs_id' => null,
                'status' => 'gagal',
                'http_status' => null,
                'message' => $e->getMessage(),
                'response' => [
                    'keterangan' => 'Pencarian Practitioner Sandbox gagal.',
                ],
            ]);

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'practitioner_search_error',
                    'Pencarian Practitioner gagal. Periksa NIK Sandbox atau koneksi SATUSEHAT.'
                );
        }
    }


    /**
     * Memetakan akun dokter lokal dengan Practitioner SATUSEHAT.
     */
    public function mapPractitioner(
        Request $request,
        SatuSehatService $service
    ) {
        // Validasi input dari form pemetaan.
        $validated = $request->validate([
            'id_user' => [
                'required',
                'integer',
                'exists:user,id_user',
            ],
            'ihs_number' => [
                'required',
                'string',
                'regex:/^N[0-9]+$/',
            ],
        ]);

        // Pastikan akun yang dipetakan benar-benar dokter.
        $dokter = DB::table('user')
            ->where('id_user', $validated['id_user'])
            ->where('role', 'dokter')
            ->first();

        if (!$dokter) {
            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'practitioner_mapping_error',
                    'Akun yang dipilih tidak terdaftar sebagai dokter.'
                );
        }

        $ihsId = $validated['ihs_number'];

        try {

            // Ambil resource Practitioner dari SATUSEHAT.
            $practitioner = $service->getPractitionerByIhsNumber(
                $ihsId
            );

            // Pastikan resource yang diterima adalah Practitioner.
            if (
                ($practitioner['resourceType'] ?? null) !== 'Practitioner'
            ) {
                throw new \RuntimeException(
                    'Respons SATUSEHAT bukan resource Practitioner.'
                );
            }

            // Pastikan ID resource sesuai dengan IHS Number yang dimasukkan.
            if (($practitioner['id'] ?? null) !== $ihsId) {
                throw new \RuntimeException(
                    'IHS Number pada respons SATUSEHAT tidak sesuai dengan input.'
                );
            }

            // Cegah IHS Number digunakan oleh dokter lain.
            $ihsDipakaiDokterLain = SatuSehatPractitioner::where(
                'ihs_number',
                $ihsId
            )
                ->where('id_user', '!=', $dokter->id_user)
                ->exists();

            if ($ihsDipakaiDokterLain) {
                throw new \RuntimeException(
                    'IHS Number tersebut sudah digunakan oleh akun dokter lain.'
                );
            }

            // Ambil atau buat data pemetaan berdasarkan id_user.
            $mapping = SatuSehatPractitioner::firstOrNew([
                'id_user' => $dokter->id_user,
            ]);

            // Jangan menimpa IHS Number yang sudah berbeda.
            if (
                $mapping->exists &&
                $mapping->ihs_number &&
                $mapping->ihs_number !== $ihsId
            ) {
                throw new \RuntimeException(
                    'Dokter sudah memiliki pemetaan IHS Number yang berbeda. '
                    . 'Periksa pemetaan sebelumnya sebelum menggantinya.'
                );
            }

            // Simpan pemetaan Practitioner.
            $mapping->ihs_number = $ihsId;
            $mapping->status = 'sudah_dipetakan';
            $mapping->save();

            // Catat keberhasilan pemetaan.
            $service->saveLog(
                'Practitioner',
                $dokter->id_user,
                $ihsId,
                'berhasil',
                200,
                'Resource Practitioner berhasil diakses dan IHS Number berhasil disimpan.',
                [
                    'resourceType' => 'Practitioner',
                    'practitioner_id' => $ihsId,
                    'practitioner_name' => $practitioner['name'][0]['text']
                        ?? null,
                    'verification' => 'Resource Practitioner berhasil diakses dan ID sesuai dengan input.',
                ]
            );

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'practitioner_mapping_success',
                    'Resource Practitioner berhasil diakses dan IHS Number berhasil disimpan untuk dokter '
                    . $dokter->username
                    . '. Pastikan identitas pada data Sandbox sudah dicocokkan.'
                );

        } catch (\Throwable $e) {

            // Catat kegagalan pemetaan.
            $service->saveLog(
                'Practitioner',
                $dokter->id_user,
                $ihsId,
                'gagal',
                null,
                $e->getMessage(),
                [
                    'keterangan' => 'Pemetaan Practitioner ke akun dokter lokal gagal.',
                ]
            );

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'practitioner_mapping_error',
                    $e->getMessage()
                );
        }
    }
    
/**
 * Menguji akses resource Practitioner SATUSEHAT Sandbox
 * tanpa menghubungkannya dengan dokter lokal.
 */
public function testPractitionerSandbox(
    Request $request,
    SatuSehatService $service
) {
    $validated = $request->validate([
        'ihs_number' => [
            'required',
            'string',
            'regex:/^[0-9]+$/',
        ],
    ], [
        'ihs_number.required' => 'IHS Number wajib diisi.',
        'ihs_number.regex' => 'IHS Number Practitioner harus berupa angka.',
    ]);

    $ihsNumber = $validated['ihs_number'];

    try {
        // Mengambil resource Practitioner dari Sandbox.
        $practitioner = $service->getPractitionerByIhsNumber(
            $ihsNumber
        );

        if (($practitioner['resourceType'] ?? null) !== 'Practitioner') {
            throw new \RuntimeException(
                'Respons API bukan resource Practitioner.'
            );
        }

        if (($practitioner['id'] ?? null) !== $ihsNumber) {
            throw new \RuntimeException(
                'ID Practitioner pada respons tidak sesuai dengan input.'
            );
        }

        // Mengambil nama jika tersedia.
        $humanName = $practitioner['name'][0] ?? [];

        $nama = $humanName['text']
            ?? trim(implode(' ', array_filter(array_merge(
                $humanName['prefix'] ?? [],
                $humanName['given'] ?? [],
                [$humanName['family'] ?? '']
            ))));

        $nama = $nama ?: 'Nama tidak tersedia';

        // Mencatat pengujian tanpa mengubah pemetaan dokter lokal.
        SatuSehatLog::create([
            'resource_type' => 'Practitioner',
            'local_id' => 'SANDBOX-TEST',
            'ihs_id' => $ihsNumber,
            'status' => 'berhasil',
            'http_status' => 200,
            'message' => 'Resource Practitioner Sandbox berhasil diakses.',
            'response' => [
                'resourceType' => $practitioner['resourceType'],
                'practitioner_id' => $practitioner['id'],
                'practitioner_name' => $nama,
                'gender' => $practitioner['gender'] ?? null,
                'birthDate' => $practitioner['birthDate'] ?? null,
                'verification' => 'ID Practitioner pada respons sesuai dengan IHS Number pengujian.',
            ],
        ]);

        return redirect()
            ->route('pengaturan.integrasi-satusehat.index')
            ->with('practitioner_sandbox_result', [
                'resource_type' => $practitioner['resourceType'],
                'ihs_number' => $practitioner['id'],
                'name' => $nama,
                'gender' => $practitioner['gender'] ?? '-',
                'birth_date' => $practitioner['birthDate'] ?? '-',
            ]);

    } catch (\Throwable $e) {

        SatuSehatLog::create([
            'resource_type' => 'Practitioner',
            'local_id' => 'SANDBOX-TEST',
            'ihs_id' => $ihsNumber,
            'status' => 'gagal',
            'http_status' => null,
            'message' => 'Pengujian Practitioner Sandbox gagal: '
                . $e->getMessage(),
            'response' => [
                'keterangan' => 'Pengujian akses resource Practitioner Sandbox gagal.',
            ],
        ]);

        return redirect()
            ->route('pengaturan.integrasi-satusehat.index')
            ->with(
                'practitioner_sandbox_error',
                'Pengujian Practitioner Sandbox gagal. Periksa IHS Number dan koneksi SATUSEHAT.'
            );
    }
}
}
