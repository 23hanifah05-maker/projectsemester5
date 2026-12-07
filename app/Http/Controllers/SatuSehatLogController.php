<?php

namespace App\Http\Controllers;

use App\Models\Pasien;
use App\Models\SatuSehatLog;
use App\Models\SatuSehatPatient;
use App\Services\SatuSehatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SatuSehatLogController extends Controller
{
    /**
     * Menampilkan halaman utama integrasi SATUSEHAT.
     */
    public function index()
    {
        $logs = SatuSehatLog::latest()->paginate(10);

        $total = SatuSehatLog::count();
        $berhasil = SatuSehatLog::where('status', 'berhasil')->count();
        $gagal = SatuSehatLog::where('status', 'gagal')->count();
        $tertunda = SatuSehatLog::where('status', 'tertunda')->count();

        // Mengambil pasien lokal dan status pemetaannya.
        $pasienLokal = Pasien::orderBy('nama_pasien')->get();

        $pemetaanPasien = SatuSehatPatient::all()
            ->keyBy('no_rm');

        return view(
            'pengaturan.integrasi-satusehat.index',
            compact(
                'logs',
                'total',
                'berhasil',
                'gagal',
                'tertunda',
                'pasienLokal',
                'pemetaanPasien'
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
            $bundle = $service->searchPatientByNik($request->nik);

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
     * Memetakan pasien lokal ke Patient SATUSEHAT.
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
            if (
                !$pasien->nik ||
                !preg_match('/^[0-9]{16}$/', $pasien->nik)
            ) {
                throw new \RuntimeException(
                    'NIK pasien lokal tidak valid. Pemetaan tidak dapat dilakukan.'
                );
            }

            if (!$pasien->tgl_lahir) {
                throw new \RuntimeException(
                    'Tanggal lahir pasien lokal belum tersedia.'
                );
            }

            // Mencari Patient berdasarkan nama, tanggal lahir, dan NIK.
            $token = $service->getAccessToken();

            $response = Http::withToken($token)
                ->accept('application/fhir+json')
                ->get(
                    rtrim(config('services.satusehat.base_url'), '/') . '/Patient',
                    [
                        'name' => $pasien->nama_pasien,
                        'birthdate' => $pasien->tgl_lahir->format('Y-m-d'),
                        'identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $pasien->nik,
                    ]
                );

            if (!$response->successful()) {
                throw new \RuntimeException(
                    'Pencarian Patient gagal. HTTP Status: '
                    . $response->status()
                );
            }

            $bundle = $response->json();

            $entries = $bundle['entry'] ?? [];
            $patients = [];

            foreach ($entries as $entry) {
                $resource = $entry['resource'] ?? [];

                if (($resource['resourceType'] ?? '') === 'Patient') {
                    $patients[] = $resource;
                }
            }

            // Memastikan hanya ada satu hasil pencarian.
            if (count($patients) === 0) {
                throw new \RuntimeException(
                    'Patient tidak ditemukan di SATUSEHAT Sandbox.'
                );
            }

            if (count($patients) !== 1) {
                throw new \RuntimeException(
                    'Ditemukan lebih dari satu Patient. Pemetaan dibatalkan untuk menghindari kesalahan identitas.'
                );
            }

            $patient = $patients[0];

            // Memastikan NIK pada resource sesuai dengan pasien lokal.
            $nikCocok = collect($patient['identifier'] ?? [])
                ->contains(function ($identifier) use ($pasien) {
                    return
                        ($identifier['system'] ?? '') ===
                            'https://fhir.kemkes.go.id/id/nik'
                        && ($identifier['value'] ?? '') === $pasien->nik;
                });

            // Mengambil nama dari resource FHIR.
            $humanName = $patient['name'][0] ?? [];

            $namaSandbox = $humanName['text']
                ?? trim(implode(' ', array_filter(array_merge(
                    $humanName['given'] ?? [],
                    [$humanName['family'] ?? '']
                ))));

            // Membandingkan nama tanpa membedakan kapitalisasi.
            $namaCocok = Str::lower(Str::squish($namaSandbox))
                === Str::lower(Str::squish($pasien->nama_pasien));

            // Membandingkan tanggal lahir.
            $tanggalLahirSandbox = $patient['birthDate'] ?? null;

            $tanggalLahirLokal = $pasien->tgl_lahir->format('Y-m-d');

            $tanggalLahirCocok =
                $tanggalLahirSandbox !== null
                && $tanggalLahirSandbox === $tanggalLahirLokal;

            // Pada data lokal: 1 = laki-laki, 2 = perempuan.
            $genderLokal = match ((string) $pasien->jenis_kelamin) {
                '1' => 'male',
                '2' => 'female',
                default => null,
            };

            $genderCocok = $genderLokal !== null
                && ($patient['gender'] ?? null) === $genderLokal;

            if (
                !$nikCocok ||
                !$namaCocok ||
                !$tanggalLahirCocok ||
                !$genderCocok
            ) {
                throw new \RuntimeException(
                    'Identitas pasien lokal tidak cocok dengan data Patient SATUSEHAT. Pemetaan dibatalkan.'
                );
            }

            $ihsId = $patient['id'] ?? null;

            if (!$ihsId) {
                throw new \RuntimeException(
                    'IHS Number tidak ditemukan pada resource Patient.'
                );
            }

            // Mencegah satu IHS Number dipetakan ke dua nomor RM.
            $mappingLain = SatuSehatPatient::where(
                'ihs_number',
                $ihsId
            )
                ->where('no_rm', '!=', $pasien->no_rm)
                ->exists();

            if ($mappingLain) {
                throw new \RuntimeException(
                    'IHS Number tersebut sudah terhubung dengan pasien lokal lain.'
                );
            }

            $mapping = SatuSehatPatient::firstOrNew([
                'no_rm' => $pasien->no_rm,
            ]);

            // Mencegah pemetaan lama tertimpa oleh identitas berbeda.
            if (
                $mapping->exists &&
                $mapping->ihs_number &&
                $mapping->ihs_number !== $ihsId
            ) {
                throw new \RuntimeException(
                    'Pasien lokal sudah memiliki pemetaan IHS Number yang berbeda. Periksa pemetaan sebelumnya.'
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
                'Pemetaan Patient berhasil. Identitas pasien cocok.',
                [
                    'resourceType' => 'Patient',
                    'patient_id' => $ihsId,
                    'nama' => $namaSandbox,
                    'tanggal_lahir' => $tanggalLahirSandbox,
                    'gender' => $patient['gender'] ?? null,
                ]
            );

            return redirect()
                ->route('pengaturan.integrasi-satusehat.index')
                ->with(
                    'mapping_success',
                    'Pasien ' . $pasien->nama_pasien
                    . ' berhasil dipetakan ke SATUSEHAT. IHS Number: '
                    . $ihsId
                );

        } catch (\Throwable $e) {
            $service->saveLog(
                'Patient',
                $pasien->no_rm,
                null,
                'gagal',
                null,
                $e->getMessage(),
                [
                    'keterangan' => 'Pemetaan Patient lokal gagal.',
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
}
