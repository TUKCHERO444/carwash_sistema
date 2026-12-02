<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Desglose del pago de una compra cuando el dinero sale de la caja.
 *
 * Una fila por método (efectivo, yape, transferencia, tarjeta). `compras`
 * conserva `egreso_caja_id` apuntando al primer egreso por compatibilidad;
 * el detalle completo vive aquí.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compra_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
            $table->string('tipo_pago', 20);
            $table->decimal('monto', 10, 2);
            $table->foreignId('egreso_caja_id')->nullable()->constrained('egresos_caja')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('compra_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compra_pagos');
    }
};
