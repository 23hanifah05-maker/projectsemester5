<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodingLog extends Model
{
    protected $table = 'koding_log';
    public $timestamps = false;
    protected $fillable = ['id_pendaftaran', 'poli', 'dikoding_oleh', 'dikoding_pada'];

    // dipanggil di controller setiap poli saat PMIK menyimpan kode ICD
    public static function catat($idPendaftaran, string $poli): void
    {
        $user = auth()->user();

        static::updateOrCreate(
            ['id_pendaftaran' => $idPendaftaran, 'poli' => $poli],
            [
                'dikoding_oleh' => $user->nama ?? $user->name ?? $user->username,
                'dikoding_pada' => now(),
            ]
        );
    }

    // dipanggil di tampilan
    public static function ambil($idPendaftaran, string $poli)
    {
        return static::where('id_pendaftaran', $idPendaftaran)->where('poli', $poli)->first();
    }
}