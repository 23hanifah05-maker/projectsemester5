<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SatuSehatLog extends Model
{
    protected $table = 'satusehat_logs';

    protected $fillable = [
        'resource_type',
        'local_id',
        'ihs_id',
        'status',
        'http_status',
        'message',
        'response',
    ];

    protected $casts = [
        'response' => 'array',
    ];
}
