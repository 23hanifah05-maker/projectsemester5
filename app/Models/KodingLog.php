<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KodingLog extends Model
{
    protected $table = 'koding_log';

    protected $guarded = [];

    // dipanggil di tampilan
    public static function ambil($idPendaftaran, string $poli)
    {
        return static::where('id_pendaftaran', $idPendaftaran)->where('poli', $poli)->first();
    }
}