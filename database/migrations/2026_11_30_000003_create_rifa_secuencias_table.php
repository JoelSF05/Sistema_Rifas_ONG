<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rifa_secuencias')) {
            Schema::create('rifa_secuencias', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedInteger('ultimo_numero')->default(0);
            });
        }

        $ultimoNumeroExistente = (int) DB::table('rifa_numeros')->max(DB::raw('CAST(numero AS UNSIGNED)'));

        if ($ultimoNumeroExistente > 9999) {
            throw new RuntimeException(
                'Hay números existentes mayores a 9999. Migra esos códigos antes de activar la secuencia de cuatro cifras.'
            );
        }

        DB::table('rifa_secuencias')->updateOrInsert(
            ['id' => 1],
            ['ultimo_numero' => $ultimoNumeroExistente]
        );
    }

    public function down(): void
    {
        // Keep sequence state to avoid reissuing codes if the migration is rolled back.
    }
};
