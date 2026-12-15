<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('donaciones')) {
            return;
        }

        Schema::create('donaciones', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 120);
            $table->string('correo', 150)->index();
            $table->string('telefono', 20);
            $table->string('dni', 15)->index();
            $table->decimal('monto', 10, 2);
            $table->string('comprobante_path', 255);
            $table->enum('estado', ['pendiente', 'validada', 'rechazada'])->default('pendiente')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        
    }
};
