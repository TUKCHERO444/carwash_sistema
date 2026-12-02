<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conciliación de medios de pago digitales por caja.
 *
 * Una fila por método no efectivo con movimientos: guarda el esperado del
 * sistema (snapshot), el monto confirmado en la app/banco y la diferencia.
 * No afecta el arqueo de efectivo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_conciliaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caja_id')->constrained('cajas')->onDelete('restrict');
            $table->foreignId('metodo_pago_id')->constrained('metodos_pago')->onDelete('restrict');
            $table->decimal('esperado', 10, 2);
            $table->decimal('confirmado', 10, 2);
            $table->decimal('diferencia', 10, 2);
            $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
            $table->timestamps();

            $table->unique(['caja_id', 'metodo_pago_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caja_conciliaciones');
    }
};
