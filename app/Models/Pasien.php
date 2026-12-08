<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pasien extends Model
{
    protected $table = 'pasien';

    protected $primaryKey = 'no_rm';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'no_rm',
        'nik',
        'ihs_number',
        'nama_pasien',
        'tempat_lahir',
        'tgl_lahir',
        'jenis_kelamin',
        'agama',
        'pendidikan',
        'pekerjaan',
        'no_hp',
        'suku',
        'bangsa',
        'bahasa',
        'alamat',
        'kelurahan',
        'kabupaten',
        'provinsi',
        'kecamatan',
        'kode_pos',
        'negara',
        'pj_nama',
        'pj_hubungan',
        'pj_jenis_kelamin',
        'pj_no_hp',
        'pj_alamat',
                'pj_alamat',
        'pj_rt',
        'pj_rw',
        'pj_provinsi',
        'pj_kabupaten',
        'pj_kecamatan',
        'pj_kelurahan',
        'pj_kode_pos',
        'pj_negara',
    
    ];

    protected $casts = [
        'tgl_lahir' => 'date',
    ];
}
