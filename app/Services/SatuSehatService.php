<?php

namespace App\Services;

use App\Models\SatuSehatLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class SatuSehatService
{
    /**
     * Mengambil access token SATUSEHAT.
     */
    public function getAccessToken(): string
    {
        return Cache::remember(
            'satusehat_access_token',
            now()->addMinutes(55),
            function () {
                $url = rtrim(
                    config('services.satusehat.auth_url'),
                    '/'
                ) . '/accesstoken?grant_type=client_credentials';

                $response = Http::asForm()->post($url, [
                    'client_id' => config('services.satusehat.client_id'),
                    'client_secret' => config('services.satusehat.client_secret'),
                ]);

                if (!$response->successful()) {
                    throw new RuntimeException(
                        'Gagal mendapatkan token SATUSEHAT. HTTP: '
                        . $response->status()
                    );
                }

                $token = $response->json('access_token');

                if (!$token) {
                    throw new RuntimeException(
                        'Access token tidak ditemukan pada response.'
                    );
                }

                return $token;
            }
        );
    }

    /**
     * Mencari Patient berdasarkan NIK.
     */
    public function searchPatientByNik(string $nik): array
    {
        if (!preg_match('/^[0-9]{16}$/', $nik)) {
            throw new RuntimeException(
                'Format NIK harus terdiri dari 16 digit.'
            );
        }

        $url = rtrim(
            config('services.satusehat.base_url'),
            '/'
        ) . '/Patient';

        $response = Http::withToken($this->getAccessToken())
            ->accept('application/fhir+json')
            ->get($url, [
                'identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $nik,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Pencarian Patient gagal. HTTP: '
                . $response->status()
                . ' - '
                . $response->json(
                    'issue.0.details.text',
                    'Kesalahan tidak diketahui.'
                )
            );
        }

        return $response->json();
    }

    /**
     * Mencari Practitioner berdasarkan NIK.
     */
    public function searchPractitionerByNik(string $nik): array
    {
        if (!preg_match('/^[0-9]{16}$/', $nik)) {
            throw new RuntimeException(
                'Format NIK harus terdiri dari 16 digit.'
            );
        }

        $url = rtrim(
            config('services.satusehat.base_url'),
            '/'
        ) . '/Practitioner';

        $response = Http::withToken($this->getAccessToken())
            ->accept('application/fhir+json')
            ->get($url, [
                'identifier' => 'https://fhir.kemkes.go.id/id/nik|' . $nik,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'Pencarian Practitioner gagal. HTTP: '
                . $response->status()
                . ' - '
                . $response->json(
                    'issue.0.details.text',
                    'Kesalahan tidak diketahui.'
                )
            );
        }

        return $response->json();
    }

    /**
     * Mengirim Bundle Transaction ke SATUSEHAT.
     */
    public function sendTransactionBundle(array $bundle)
    {
        $url = rtrim(
            config('services.satusehat.base_url'),
            '/'
        );

        $response = Http::withToken($this->getAccessToken())
            ->accept('application/fhir+json')
            ->contentType('application/fhir+json')
            ->post($url, $bundle);

        return $response;
    }

    /**
     * Mengirim resource Encounter ke SATUSEHAT.
     */
    public function sendEncounter(array $encounter)
    {
        if (($encounter['resourceType'] ?? null) !== 'Encounter') {
            throw new RuntimeException(
                'Resource yang dikirim harus bertipe Encounter.'
            );
        }

        $url = rtrim(
            config('services.satusehat.base_url'),
            '/'
        ) . '/Encounter';

        $response = Http::withToken($this->getAccessToken())
            ->accept('application/fhir+json')
            ->contentType('application/fhir+json')
            ->post($url, $encounter);

        return $response;
    }

    /**
     * Menyimpan riwayat integrasi SATUSEHAT.
     */
    public function saveLog(
        string $resourceType,
        ?string $localId,
        ?string $ihsId,
        string $status,
        ?int $httpStatus = null,
        ?string $message = null,
        ?array $response = null
    ): SatuSehatLog {
        return SatuSehatLog::create([
            'resource_type' => $resourceType,
            'local_id' => $localId,
            'ihs_id' => $ihsId,
            'status' => $status,
            'http_status' => $httpStatus,
            'message' => $message,
            'response' => $response,
        ]);
    }
}
