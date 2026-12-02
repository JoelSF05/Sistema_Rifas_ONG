<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donacion extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA = 'validada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $table = 'donaciones';

    protected $fillable = [
        'nombre',
        'correo',
        'telefono',
        'dni',
        'monto',
        'comprobante_path',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }
}
