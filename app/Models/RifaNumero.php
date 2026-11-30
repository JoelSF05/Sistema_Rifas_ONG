<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RifaNumero extends Model
{
    protected $table = 'rifa_numeros';

    protected $fillable = [
        'rifa_id',
        'numero',
    ];

    public function rifa(): BelongsTo
    {
        return $this->belongsTo(Rifa::class);
    }
}
