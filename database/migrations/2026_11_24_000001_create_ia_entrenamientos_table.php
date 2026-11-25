<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Telemetría de los modelos de IA operativa.
 *
 * Guarda una fila por entrenamiento con sus métricas y parámetros. No es una
 * entidad de negocio: sirve para evidencia académica, detección de deriva y
 * reproducibilidad (version_hash).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ia_entrenamientos', function (Blueprint $table) {
            $table->id();
            $table->string('modelo', 20);          // 'eta' | 'demanda'
            $table->timestamp('ejecutado_at');
            $table->unsignedInteger('n_muestras');
            $table->decimal('mae', 10, 4)->nullable();
            $table->decimal('rmse', 10, 4)->nullable();
            $table->decimal('r2', 8, 4)->nullable();
            $table->decimal('mape', 8, 4)->nullable();
            $table->decimal('mejora_baseline', 8, 4)->nullable();
            $table->json('parametros');
            $table->string('version_hash', 64);
            $table->timestamps();

            $table->index(['modelo', 'ejecutado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_entrenamientos');
    }
};
