<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatuSehatPatient extends Model
{
    protected $table = 'satusehat_patients';

    protected $fillable = [
        'no_rm',
        'ihs_number',
        'status',
    ];

    public function pasien(): BelongsTo
    {
        return $this->belongsTo(Pasien::class, 'no_rm', 'no_rm');
    }
}