<?php

namespace App\Http\Controllers;

use App\Models\SatuSehatLog;
use App\Services\SatuSehatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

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

        return view(
            'pengaturan.integrasi-satusehat.index',
            compact('logs', 'total', 'berhasil', 'gagal', 'tertunda')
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
     * Mencari Patient berdasarkan NIK Sandbox.
     */
    public function searchPatient(
        Request $request,
        SatuSehatService $service
    ) {
        $request->validate([
            'nik' => ['required', 'digits:16'],
        ]);

        try {
            // Memanggil pencarian Patient melalui service
            $bundle = $service->searchPatientByNik(
                $request->nik
            );

            // Mengambil daftar Patient dari FHIR Bundle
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

            // Mengambil IHS ID jika hanya ditemukan satu Patient
            $ihsId = count($patients) === 1
                ? $patients[0]['id']
                : null;

            // Menyimpan log pencarian tanpa NIK lengkap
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

            // Mencatat kegagalan pencarian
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
            // Memanggil pencarian Practitioner melalui service
            $bundle = $service->searchPractitionerByNik(
                $request->nik
            );

            // Mengambil daftar Practitioner dari FHIR Bundle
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

            // Mengambil IHS ID jika hanya ditemukan satu Practitioner
            $ihsId = count($practitioners) === 1
                ? $practitioners[0]['id']
                : null;

            // Menyimpan log pencarian tanpa NIK lengkap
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

            // Mencatat kegagalan pencarian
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
