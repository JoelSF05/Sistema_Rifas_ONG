<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rifas')) {
            return;
        }

        Schema::create('rifas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('correo', 150)->index('idx_rifas_correo');
            $table->string('telefono', 20);
            $table->string('dni', 15)->index('idx_rifas_dni');
            $table->unsignedTinyInteger('cantidad');
            $table->decimal('monto_total', 10, 2);
            $table->string('comprobante_path', 255);
            $table->enum('estado', ['pendiente', 'validada', 'rechazada'])->default('pendiente')->index('idx_rifas_estado');
            $table->text('motivo_rechazo')->nullable();
            $table->timestamp('validada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Existing hosting tables may have been created outside Laravel.
    }
};
