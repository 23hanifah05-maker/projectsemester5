<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RadiologiController extends Controller
{
    public function index()
    {
        // Data pasien asli dari database bisa dikirim lewat variabel $pasien.
        // Selama belum ada, view memakai data dummy.
        return view('radiologi.index');
    }

    /**
     * Simpan form radiologi (permintaan + hasil).
     * Saat ini: validasi + simpan file scan ke storage.
     * TODO: simpan juga ke tabel database radiologi (buat migration + model).
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'no_rm'            => ['required', 'string', 'max:50'],
            'ceklist'          => ['required', 'array', 'min:1'],
            'ceklist.*'        => ['string', 'max:100'],
            'jenis'            => ['required', 'array', 'min:1'],
            'jenis.*'          => ['string', 'max:100'],
            'nomor_permintaan' => ['nullable', 'string', 'max:50'],
            'tanggal'          => ['nullable', 'date'],
            'jam'              => ['nullable', 'date_format:H:i'],
            'dokter_pengirim'  => ['nullable', 'string', 'max:100'],
            'diagnosis_masuk'  => ['nullable', 'string', 'max:255'],
            'prioritas'        => ['nullable', 'in:Cito,Non-Cito'],
            'status_alergi'    => ['nullable', 'in:Ya,Tidak'],
            'interpretasi'     => ['nullable', 'string', 'max:5000'],
            'scan'             => ['nullable', 'array', 'max:20'],
            'scan.*'           => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'], // 10 MB
            'nama'             => ['nullable', 'array'],
            'nama.*'           => ['nullable', 'string', 'max:150'],
        ]);

        $tersimpan = [];
        foreach ($request->file('scan', []) as $i => $file) {
            $folder = 'radiologi/' . Str::slug($data['no_rm']);
            $path   = $file->store($folder, 'public');

            $tersimpan[] = [
                'nama' => $data['nama'][$i] ?? $file->getClientOriginalName(),
                'path' => $path,
            ];
        }

        // TODO: simpan $data + $tersimpan ke database di sini.

        return response()->json([
            'message' => 'Data radiologi tersimpan.',
            'files'   => $tersimpan,
        ]);
    }
}
