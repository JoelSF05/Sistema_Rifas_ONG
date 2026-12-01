<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('administradores')) {
            return;
        }

        Schema::create('administradores', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 100)->unique('uq_administradores_nombre');
            $table->string('password');
        });
    }

    public function down(): void
    {
        // Keep administrator records if the table is managed outside Laravel.
    }
};
