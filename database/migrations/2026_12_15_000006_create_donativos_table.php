<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('donativos')) {
            return;
        }

        Schema::create('donativos', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('correo', 150)->index();
            $table->string('telefono', 20);
            $table->string('dni', 15)->index();
            $table->string('tipo_producto', 50);
            $table->string('cantidad', 50);
            $table->text('descripcion')->nullable();
            $table->string('foto_path', 255);
            $table->enum('estado', ['pendiente', 'validada', 'rechazada'])->default('pendiente')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Keep records if this table is managed outside Laravel.
    }
};
