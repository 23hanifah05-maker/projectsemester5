<?php

namespace App\Services;

use App\Models\SatuSehatLog;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Simpan di: app/Services/SatuSehatService.php
 *
 * .env (sandbox / staging):
 *   SATUSEHAT_ENV=sandbox
 *   SATUSEHAT_ORGANIZATION_ID=<organization id klinik dari portal developer>
 *   SATUSEHAT_CLIENT_ID=...
 *   SATUSEHAT_CLIENT_SECRET=...
 *   SATUSEHAT_AUTH_URL=https://api-satusehat-stg.dto.kemkes.go.id/oauth2/v1
 *   SATUSEHAT_BASE_URL=https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1
 *
 * Setelah mengubah .env jalankan: php artisan config:clear
 */
class SatuSehatService
{
    private string $authUrl;
    private string $baseUrl;
    private string $orgId;
    private string $clientId;
    private string $clientSecret;

    public function __construct()
    {
        $c = config('services.satusehat');

        $this->authUrl      = rtrim((string) $c['auth_url'], '/');
        $this->baseUrl      = rtrim((string) $c['base_url'], '/');
        $this->orgId        = (string) $c['organization_id'];
        $this->clientId     = (string) $c['client_id'];
        $this->clientSecret = (string) $c['client_secret'];
    }

    /**
     * Builder HTTP bersama untuk semua request.
     * - Paksa IPv4 (di Windows/XAMPP sering mencegah cURL error 28)
     * - connect timeout 30 detik, total timeout 60 detik
     */
    private function http(): PendingRequest
    {
        return Http::connectTimeout(30)
            ->timeout(60)
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->acceptJson();
    }

    /* ------------------------------------------------------------------
     | 1. Autentikasi: POST /accesstoken (di-cache 50 menit)
     |------------------------------------------------------------------ */
    public function getToken(bool $fresh = false): string
    {
        if ($fresh) {
            Cache::forget('satusehat_token');
        }

        return Cache::remember('satusehat_token', now()->addMinutes(50), function () {
            $res = $this->http()
                ->asForm()
                ->post($this->authUrl . '/accesstoken?grant_type=client_credentials', [
                    'client_id'     => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ]);

            $token = $res->json('access_token');

            if (!$res->successful() || !$token) {
                throw new RuntimeException('Gagal mengambil token SATUSEHAT: ' . $res->body());
            }

            return $token;
        });
    }

    /** Request ke FHIR API. Kalau token ditolak (401), ambil token baru lalu coba sekali lagi. */
    private function send(string $method, string $path, array $options = []): Response
    {
        $call = fn () => $this->http()
            ->withToken($this->getToken())
            ->send($method, $this->baseUrl . $path, $options);

        $res = $call();

        if ($res->status() === 401) {
            $this->getToken(true);
            $res = $call();
        }

        return $res;
    }

    /** Ambil id resource dari balasan POST (FHIR mengembalikan resource dengan field "id"). */
    public function idDari(Response $res): ?string
    {
        return $res->successful() ? $res->json('id') : null;
    }

    /* ------------------------------------------------------------------
     | 2. Cari IHS Number dari NIK: GET /Patient dan GET /Practitioner
     |------------------------------------------------------------------ */
    public function cariIhsPasien(string $nik): ?string
    {
        return $this->cariIhsByNik('Patient', $nik);
    }

    public function cariIhsPractitioner(string $nik): ?string
    {
        return $this->cariIhsByNik('Practitioner', $nik);
    }

    private function cariIhsByNik(string $resource, string $nik): ?string
    {
        $res = $this->send('GET', "/{$resource}", [
            'query' => ['identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $nik],
        ]);

        return $res->successful() ? $res->json('entry.0.resource.id') : null;
    }

    /** Dipakai tombol "Uji Practitioner" (read by id). */
    public function getPractitioner(string $ihs): Response
    {
        return $this->send('GET', "/Practitioner/{$ihs}");
    }

    /**
     * Cari Practitioner berdasarkan NIK. Mengembalikan Response mentah (Bundle FHIR),
     * supaya pemanggil bisa membaca id (IHS Number) dan nama sekaligus.
     */
    public function cariPractitionerByNik(string $nik): Response
    {
        return $this->send('GET', '/Practitioner', [
            'query' => ['identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $nik],
        ]);
    }

    
    /* ------------------------------------------------------------------
     | Method untuk SatuSehatLogController (Uji Koneksi, Practitioner, log)
     |------------------------------------------------------------------ */
 
    /** Alias: controller lama memanggil getAccessToken(), isinya sama dengan getToken(). */
    public function getAccessToken(): string
    {
        return $this->getToken();
    }
 
    /** Simpan satu baris ke tabel log integrasi SATUSEHAT. */
    public function saveLog(
        string $resourceType,
        string|int|null $localId,
        ?string $ihsId,
        string $status,
        ?int $httpStatus,
        ?string $message,
        array $response = []
    ): void {
        SatuSehatLog::create([
            'resource_type' => $resourceType,
            'local_id'      => $localId,
            'ihs_id'        => $ihsId,
            'status'        => $status,
            'http_status'   => $httpStatus,
            'message'       => $message,
            'response'      => $response,
        ]);
    }
 
    /**
     * Cari Practitioner berdasarkan NIK, mengembalikan Bundle FHIR sebagai array.
     * Melempar exception bila HTTP gagal, supaya masuk ke catch di controller.
     */
    public function searchPractitionerByNik(string $nik): array
    {
        $res = $this->cariPractitionerByNik($nik);
 
        if (!$res->successful()) {
            throw new RuntimeException(
                'Pencarian Practitioner gagal (HTTP ' . $res->status() . '): '
                . mb_substr($res->body(), 0, 300)
            );
        }
 
        return $res->json() ?? [];
    }
 
    /**
     * Ambil Practitioner berdasarkan IHS Number, mengembalikan resource sebagai array.
     * Melempar exception bila HTTP gagal atau isinya bukan Practitioner.
     */
    public function getPractitionerByIhsNumber(string $ihsNumber): array
    {
        $res = $this->getPractitioner(trim($ihsNumber));
 
        if (!$res->successful()) {
            throw new RuntimeException(
                'Practitioner tidak dapat diakses (HTTP ' . $res->status() . '): '
                . mb_substr($res->body(), 0, 300)
            );
        }
 
        $data = $res->json();
 
        if (($data['resourceType'] ?? null) !== 'Practitioner' || empty($data['id'])) {
            throw new RuntimeException('Respons SATUSEHAT bukan resource Practitioner yang valid.');
        }
 
        return $data;
    }

    /**
     * Cari Patient berdasarkan NIK, mengembalikan Bundle FHIR sebagai array.
     * Melempar exception bila HTTP gagal, supaya masuk ke catch di controller.
     */
    public function searchPatientByNik(string $nik): array
    {
        $res = $this->send('GET', '/Patient', [
            'query' => ['identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $nik],
        ]);
 
        if (!$res->successful()) {
            throw new RuntimeException(
                'Pencarian Patient gagal (HTTP ' . $res->status() . '): '
                . mb_substr($res->body(), 0, 300)
            );
        }
 
        return $res->json() ?? [];
    }
 
    /**
     * Ambil Patient berdasarkan IHS Number, mengembalikan resource sebagai array.
     * Melempar exception bila HTTP gagal atau isinya bukan Patient.
     */
    public function getPatientByIhsNumber(string $ihsNumber): array
    {
        $res = $this->send('GET', '/Patient/' . trim($ihsNumber));
 
        if (!$res->successful()) {
            throw new RuntimeException(
                'Patient tidak dapat diakses (HTTP ' . $res->status() . '): '
                . mb_substr($res->body(), 0, 300)
            );
        }
 
        $data = $res->json();
 
        if (($data['resourceType'] ?? null) !== 'Patient' || empty($data['id'])) {
            throw new RuntimeException('Respons SATUSEHAT bukan resource Patient yang valid.');
        }
 
        return $data;
    }
    /* ------------------------------------------------------------------
     | 3. Daftarkan poli: POST /Organization dan POST /Location
     |------------------------------------------------------------------ */
    public function buatOrganization(string $kodePoli, string $namaPoli): Response
    {
        return $this->send('POST', '/Organization', ['json' => [
            'resourceType' => 'Organization',
            'active'       => true,
            'identifier'   => [[
                'use'    => 'official',
                'system' => "http://sys-ids.kemkes.go.id/organization/{$this->orgId}",
                'value'  => $kodePoli,
            ]],
            'type' => [[
                'coding' => [[
                    'system'  => 'http://terminology.hl7.org/CodeSystem/organization-type',
                    'code'    => 'dept',
                    'display' => 'Hospital Department',
                ]],
            ]],
            'name'   => $namaPoli,
            'partOf' => ['reference' => "Organization/{$this->orgId}"],
        ]]);
    }

    public function buatLocation(string $kodePoli, string $namaPoli, string $organizationIdPoli): Response
    {
        return $this->send('POST', '/Location', ['json' => [
            'resourceType' => 'Location',
            'status'       => 'active',
            'identifier'   => [[
                'system' => "http://sys-ids.kemkes.go.id/location/{$this->orgId}",
                'value'  => $kodePoli,
            ]],
            'name'         => $namaPoli,
            'description'  => "Ruang pelayanan {$namaPoli}",
            'mode'         => 'instance',
            'physicalType' => ['coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/location-physical-type',
                'code'    => 'ro',
                'display' => 'Room',
            ]]],
            'managingOrganization' => ['reference' => "Organization/{$organizationIdPoli}"],
        ]]);
    }

    /* ------------------------------------------------------------------
     | 4. Kirim kunjungan: POST /Encounter (rawat jalan, class AMB)
     |
     | $d = [
     |   'kunjungan_id' => 123,                 // id kunjungan lokal (dipakai sebagai identifier)
     |   'pasien_ihs'   => '...', 'pasien_nama' => '...',
     |   'dokter_ihs'   => '...', 'dokter_nama' => '...',
     |   'location_id'  => '...', 'location_nama' => 'Poli Saraf',
     |   'waktu_masuk'  => '2026-12-09 08:00:00',
     | ]
     |------------------------------------------------------------------ */
    public function kirimEncounter(array $d): Response
    {
        $mulai = Carbon::parse($d['waktu_masuk'], 'Asia/Jakarta')->toIso8601String();

        return $this->send('POST', '/Encounter', ['json' => [
            'resourceType' => 'Encounter',
            'status'       => 'arrived',
            'class'        => [
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code'    => 'AMB',
                'display' => 'ambulatory',
            ],
            'subject'      => [
                'reference' => 'Patient/' . $d['pasien_ihs'],
                'display'   => $d['pasien_nama'],
            ],
            'participant'  => [[
                'type' => [[
                    'coding' => [[
                        'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                        'code'    => 'ATND',
                        'display' => 'attender',
                    ]],
                ]],
                'individual' => [
                    'reference' => 'Practitioner/' . $d['dokter_ihs'],
                    'display'   => $d['dokter_nama'],
                ],
            ]],
            'period'        => ['start' => $mulai],
            'location'      => [[
                'location' => [
                    'reference' => 'Location/' . $d['location_id'],
                    'display'   => $d['location_nama'],
                ],
            ]],
            'statusHistory' => [[
                'status' => 'arrived',
                'period' => ['start' => $mulai],
            ]],
            'serviceProvider' => ['reference' => "Organization/{$this->orgId}"],
            'identifier'      => [[
                'system' => "http://sys-ids.kemkes.go.id/encounter/{$this->orgId}",
                'value'  => (string) $d['kunjungan_id'],
            ]],
        ]]);
    }

    /* ------------------------------------------------------------------
     | 5. Kirim diagnosis: POST /Condition (kode ICD-10 + referensi Encounter)
     |
     | $d = [
     |   'pasien_ihs' => '...', 'pasien_nama' => '...',
     |   'encounter_id' => '...',               // id Encounter dari SATUSEHAT
     |   'kode_icd' => 'N39.0', 'nama_icd' => 'Urinary tract infection, site not specified',
     | ]
     |------------------------------------------------------------------ */
    public function kirimCondition(array $d): Response
    {
        return $this->send('POST', '/Condition', ['json' => [
            'resourceType'   => 'Condition',
            'clinicalStatus' => ['coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                'code'    => 'active',
                'display' => 'Active',
            ]]],
            'category' => [[
                'coding' => [[
                    'system'  => 'http://terminology.hl7.org/CodeSystem/condition-category',
                    'code'    => 'encounter-diagnosis',
                    'display' => 'Encounter Diagnosis',
                ]],
            ]],
            'code' => ['coding' => [[
                'system'  => 'http://hl7.org/fhir/sid/icd-10',
                'code'    => $d['kode_icd'],
                'display' => $d['nama_icd'],
            ]]],
            'subject' => [
                'reference' => 'Patient/' . $d['pasien_ihs'],
                'display'   => $d['pasien_nama'],
            ],
            'encounter' => ['reference' => 'Encounter/' . $d['encounter_id']],
        ]]);
    }
}