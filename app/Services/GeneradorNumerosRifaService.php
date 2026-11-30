<?php

namespace App\Services;

use App\Models\Rifa;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GeneradorNumerosRifaService
{
    public function asignar(Rifa $rifa): void
    {
        DB::transaction(function () use ($rifa): void {
            $secuencia = DB::table('rifa_secuencias')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if ($secuencia === null) {
                throw new RuntimeException('No se encontró la secuencia de números de rifa.');
            }

            $ultimoNumero = (int) $secuencia->ultimo_numero;

            if ($ultimoNumero + $rifa->cantidad > 9999) {
                throw new RuntimeException('Se agotaron los números de rifa de cuatro cifras.');
            }

            for ($i = 1; $i <= $rifa->cantidad; $i++) {
                $numero = str_pad((string) ($ultimoNumero + $i), 4, '0', STR_PAD_LEFT);
                $rifa->numeros()->create(['numero' => $numero]);
            }

            DB::table('rifa_secuencias')
                ->where('id', 1)
                ->update(['ultimo_numero' => $ultimoNumero + $rifa->cantidad]);
        });
    }
}
