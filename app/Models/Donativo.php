<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donativo extends Model
{
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_APROBADA = 'validada';
    public const ESTADO_RECHAZADA = 'rechazada';

    protected $fillable = [
        'nombre',
        'correo',
        'telefono',
        'dni',
        'tipo_producto',
        'cantidad',
        'descripcion',
        'foto_path',
        'estado',
    ];
}
