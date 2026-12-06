<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SatuSehatLocation extends Model
{
    protected $table = 'satusehat_locations';

    protected $fillable = [
    'id_poli',
    'location_id',
    'status'
];

    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class, 'id_poli', 'id_poli');
    }
}