<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KajianAwal extends Model
{
    protected $table = 'kajian_awal';
    protected $guarded = ['id'];
    protected $casts = ['data' => 'array'];
}