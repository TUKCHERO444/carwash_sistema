<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Promesa de tiempo guardada al registrar el ticket de cambio de aceite.
 *
 * Permite medir el error real del modelo propio de cambios:
 * al confirmar se compara `tiempo_atencion_minutos` con `eta_estimado_minutos`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cambio_aceites', function (Blueprint $table) {
            $table->unsignedInteger('eta_estimado_minutos')->nullable()->after('tiempo_atencion_minutos');
            $table->string('eta_origen', 40)->nullable()->after('eta_estimado_minutos');
            $table->dateTime('eta_estimado_at')->nullable()->after('eta_origen');
        });
    }

    public function down(): void
    {
        Schema::table('cambio_aceites', function (Blueprint $table) {
            $table->dropColumn(['eta_estimado_minutos', 'eta_origen', 'eta_estimado_at']);
        });
    }
};
