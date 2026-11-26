<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promesas diarias de dotación de trabajadores.
 *
 * Una fila por fecha con la recomendación mostrada al administrador. Es una
 * lectura-modelo del módulo de IA, no una entidad de negocio; por eso no se
 * audita. La asistencia real no se guarda: se deriva de `asistencias` para que
 * el histórico use siempre la fuente de verdad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ia_dotaciones', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->unsignedTinyInteger('recomendado');
            $table->unsignedTinyInteger('minimo');
            $table->unsignedTinyInteger('maximo');
            $table->string('origen', 40);            // pronóstico | media histórica | estimación base
            $table->string('metodo', 40)->nullable(); // Holt-Winters | naive estacional | media móvil
            $table->decimal('atenciones', 8, 1)->nullable();
            $table->decimal('duracion_media', 6, 1)->nullable();
            $table->boolean('demo')->default(false);
            $table->json('parametros')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_dotaciones');
    }
};
