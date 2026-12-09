<?php

namespace App\Http\Controllers;

use App\Models\Dokter;
use App\Services\SatuSehatService;
use RuntimeException;

class DokterController extends Controller
{
    public function index()
    {
        return view('dokter', [
            'dokters'    => Dokter::orderBy('poli')->orderBy('nama')->get(),
            'daftarPoli' => Dokter::DAFTAR_POLI,
            'poliAktif'  => null,
        ]);
    }

    public function cariIhs(Dokter $dokter, SatuSehatService $satusehat)
    {
        try {
            $hasil = $this->proses($dokter, $satusehat);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return $hasil
            ? back()->with('success', "IHS {$dokter->nama} ditemukan: {$dokter->ihs_number}")
            : back()->with('error', "NIK {$dokter->nama} tidak ditemukan di SATUSEHAT.");
    }

    public function cariSemua(SatuSehatService $satusehat)
    {
        $ok = 0;
        $gagal = [];

        foreach (Dokter::whereNotNull('nik')->get() as $dokter) {
            try {
                $this->proses($dokter, $satusehat) ? $ok++ : $gagal[] = $dokter->nama;
            } catch (RuntimeException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $msg = "$ok dokter berhasil dipetakan.";
        if ($gagal) {
            return back()->with('success', $msg)->with('error', 'Tidak ditemukan: '.implode(', ', $gagal));
        }

        return back()->with('success', $msg);
    }

    private function proses(Dokter $dokter, SatuSehatService $satusehat): bool
    {
        if (! $dokter->nik) {
            throw new RuntimeException("{$dokter->nama} belum punya NIK.");
        }

        $hasil = $satusehat->cariPractitionerByNik($dokter->nik);

        if (! $hasil) {
            return false;
        }

        $dokter->update(['ihs_number' => $hasil['ihs'], 'ihs_nama' => $hasil['nama']]);

        return true;
    }
}
