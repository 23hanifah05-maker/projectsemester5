<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatuSehatEncounter extends Model
{
    protected $table = 'satusehat_encounters';

    protected $fillable = [
        'id_pendaftaran',
        'ihs_number',
        'status',
    ];

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            Pendaftaran::class,
            'id_pendaftaran',
            'id_pendaftaran'
        );
    }
}