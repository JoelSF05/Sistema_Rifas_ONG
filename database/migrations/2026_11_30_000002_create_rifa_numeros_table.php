<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rifa_numeros')) {
            return;
        }

        Schema::create('rifa_numeros', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rifa_id')->constrained('rifas')->cascadeOnDelete();
            $table->string('numero', 20)->unique('uq_rifa_numeros_numero');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Existing hosting tables may have been created outside Laravel.
    }
};
