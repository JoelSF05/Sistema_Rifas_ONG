<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rifa extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA = 'validada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'rifas';

    protected $fillable = [
        'nombre',
        'correo',
        'telefono',
        'dni',
        'cantidad',
        'monto_total',
        'comprobante_path',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'monto_total' => 'decimal:2',
        ];
    }

    public function numeros(): HasMany
    {
        return $this->hasMany(RifaNumero::class);
    }
}
