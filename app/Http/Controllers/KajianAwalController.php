<?php

namespace App\Http\Controllers;

use App\Helpers\Audit;
use App\Models\KajianAwal;
use App\Models\Pendaftaran;
use Illuminate\Http\Request;

class KajianAwalController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pendaftaran' => 'required|integer|exists:pendaftaran,id_pendaftaran',
            'data'           => 'required|array',
        ]);

        $pendaftaran = Pendaftaran::where('id_pendaftaran', $validated['id_pendaftaran'])->firstOrFail();

        KajianAwal::updateOrCreate(
            ['kunjungan_id' => $pendaftaran->id_pendaftaran],
            [
                'no_rm' => $pendaftaran->no_rm,
                'poli'  => 'syaraf',
                'data'  => $validated['data'],
            ]
        );

        Audit::catat('Menyimpan Kajian Awal', 'Poli Syaraf', $pendaftaran->no_rm);

        return response()->json([
            'success' => true,
            'message' => 'Kajian Awal berhasil disimpan.',
        ]);
    }
}