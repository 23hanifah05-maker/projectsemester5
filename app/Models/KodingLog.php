<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class KodingLog extends Model
{
    protected $table = 'koding_log';

    protected $guarded = [];

    // dipanggil di tampilan
    public static function ambil($idPendaftaran, string $poli)
    {
        return static::where('id_pendaftaran', $idPendaftaran)->where('poli', $poli)->first();
    }

    // dipanggil AssesmenController saat kode ICD berubah: catat siapa dan kapan
    public static function catat($idPendaftaran, string $poli)
    {
        $user = Auth::user();

        $nama = $user
            ? ($user->name ?? $user->nama ?? $user->username ?? 'User #' . $user->getKey())
            : null;

        return static::updateOrCreate(
            ['id_pendaftaran' => $idPendaftaran, 'poli' => $poli],
            ['dikoding_oleh' => $nama, 'dikoding_pada' => now()]
        );
    }
}