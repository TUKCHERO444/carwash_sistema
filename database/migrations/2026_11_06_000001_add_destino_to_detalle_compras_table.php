<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Destino de la mercadería comprada, por línea de detalle.
 *
 * Permite marcar en la compra si lo adquirido es para comercialización /
 * operación facturable (`comercial`) o para consumo interno
 * (`consumo_interno`). Al recibir la compra, ese destino se aplica al
 * producto para que quede clasificado sin editarlo a mano.
 *
 * Es nullable a propósito: las líneas históricas (anteriores a esta feature)
 * no tienen destino definido y la recepción no debe reescribir la
 * clasificación que ya tenía el producto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->string('destino', 20)->nullable()->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_compras', function (Blueprint $table) {
            $table->dropColumn('destino');
        });
    }
};
