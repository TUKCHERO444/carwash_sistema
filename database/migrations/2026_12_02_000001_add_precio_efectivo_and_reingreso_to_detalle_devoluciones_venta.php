<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.2 / 9.10 — Precio efectivo (descuento prorrateado) y devolución sin
 * reingreso de stock.
 *
 * `precio_efectivo` es el precio unitario que realmente pagó el cliente
 * (precio de lista × total/subtotal de la venta). `precio_unitario` conserva
 * el precio original para trazabilidad.
 *
 * `reingresa_stock` permite devolver un producto dañado/descartado sin
 * reincorporarlo al inventario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalle_devoluciones_venta', function (Blueprint $table) {
            if (! Schema::hasColumn('detalle_devoluciones_venta', 'precio_efectivo')) {
                $table->decimal('precio_efectivo', 10, 2)->nullable()->after('precio_unitario');
            }

            if (! Schema::hasColumn('detalle_devoluciones_venta', 'reingresa_stock')) {
                $table->boolean('reingresa_stock')->default(true)->after('cantidad');
            }

            if (! Schema::hasColumn('detalle_devoluciones_venta', 'motivo_baja')) {
                $table->string('motivo_baja', 20)->nullable()->after('reingresa_stock');
            }
        });

        // Backfill: las devoluciones históricas no tenían descuento prorrateado.
        DB::table('detalle_devoluciones_venta')
            ->whereNull('precio_efectivo')
            ->update(['precio_efectivo' => DB::raw('precio_unitario')]);
    }

    public function down(): void
    {
        Schema::table('detalle_devoluciones_venta', function (Blueprint $table) {
            $table->dropColumn(['precio_efectivo', 'reingresa_stock', 'motivo_baja']);
        });
    }
};
