<?php

namespace App\Http\Controllers;

use App\Helpers\Audit;
use App\Models\Pendaftaran;
use App\Models\Ttv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TtvController extends Controller
{
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id_pendaftaran' => [
                'required',
                'integer',
                'exists:pendaftaran,id_pendaftaran',
            ],
            'tekanan_darah' => ['nullable', 'string', 'max:20'],
            'suhu' => ['nullable', 'numeric', 'min:20', 'max:50'],
            'heart_rate' => ['nullable', 'integer', 'min:0', 'max:300'],
            'respiratory_rate' => ['nullable', 'integer', 'min:0', 'max:100'],
            'spo2' => ['nullable', 'integer', 'min:0', 'max:100'],

            // Khusus input tambahan Poli Obgyn
            'hpht' => ['nullable', 'date', 'before_or_equal:today'],
            'usia_kehamilan' => ['nullable', 'integer', 'min:0', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data TTV belum valid. Periksa kembali isian.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // DIUBAH: poli Jantung dan Jiwa ikut diizinkan
        $pendaftaran = Pendaftaran::where(
            'id_pendaftaran',
            $validated['id_pendaftaran']
        )
            ->whereHas('poli', function ($query) {
                $query->whereIn('slug', ['saraf', 'obgyn', 'jantung', 'jiwa']);
            })
            ->first();

        if (!$pendaftaran) {
            return response()->json([
                'success' => false,
                'message' => 'Pendaftaran Poli Syaraf, Obgyn, Jantung, atau Jiwa tidak ditemukan.',
                'errors' => [
                    'id_pendaftaran' => [
                        'Pendaftaran tidak ditemukan atau bukan berasal dari poli yang diizinkan.',
                    ],
                ],
            ], 404);
        }

        try {
            $dataTtv = [
                'tekanan_darah' => $validated['tekanan_darah'] ?? null,
                'suhu' => $validated['suhu'] ?? null,
                'heart_rate' => $validated['heart_rate'] ?? null,
                'respiratory_rate' => $validated['respiratory_rate'] ?? null,
                'spo2' => $validated['spo2'] ?? null,
            ];

            // Tambahkan data kehamilan hanya jika dikirim oleh form.
            // Jika form Syaraf/Jantung/Jiwa tidak mengirimnya, nilai sebelumnya
            // tidak diubah.
            if ($request->exists('hpht')) {
                $dataTtv['hpht'] = $validated['hpht'] ?? null;
            }

            if ($request->exists('usia_kehamilan')) {
                $dataTtv['usia_kehamilan'] =
                    $validated['usia_kehamilan'] ?? null;
            }

            // Ambil nilai lama sebelum diubah, untuk audit trail.
            $ttvLama = Ttv::where(
                'id_pendaftaran',
                $pendaftaran->id_pendaftaran
            )->first();

            $lama = $ttvLama
                ? collect($ttvLama->getRawOriginal())
                    ->only(array_keys($dataTtv))
                    ->all()
                : null;

            $ttv = Ttv::updateOrCreate(
                [
                    'id_pendaftaran' => $pendaftaran->id_pendaftaran,
                ],
                $dataTtv
            );

            // DIUBAH: nama modul audit trail mengikuti route yang dipakai
            $modul = match (true) {
                $request->routeIs('poli.obgyn.ttv.store')   => 'Poli Obgyn',
                $request->routeIs('poli.jantung.ttv.store') => 'Poli Jantung',
                $request->routeIs('poli.jiwa.ttv.store')    => 'Poli Jiwa',
                default                                     => 'Poli Syaraf',
            };

            if ($lama === null) {
                Audit::catat('Menyimpan data TTV', $modul, $pendaftaran->no_rm);
            } else {
                Audit::catatPerubahan(
                    $modul,
                    $pendaftaran->no_rm,
                    $this->normalisasi($lama),
                    $this->normalisasi($dataTtv),
                    [
                        'tekanan_darah'    => 'tekanan darah',
                        'suhu'             => 'suhu',
                        'heart_rate'       => 'heart rate',
                        'respiratory_rate' => 'respiratory rate',
                        'spo2'             => 'SpO2',
                        'hpht'             => 'HPHT',
                        'usia_kehamilan'   => 'usia kehamilan',
                    ]
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Data TTV berhasil disimpan.',
                'data' => $ttv,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data TTV.',
            ], 500);
        }
    }

    /**
     * Menyamakan format nilai agar 36.50 dan 36.5 tidak dianggap berubah.
     */
    private function normalisasi(array $data): array
    {
        return array_map(function ($nilai) {
            if ($nilai === null) {
                return '';
            }

            return is_numeric($nilai) ? (string) (float) $nilai : (string) $nilai;
        }, $data);
    }
}