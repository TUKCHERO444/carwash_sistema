<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 9.4 / 9.5 — Diferencia del cambio y estado de la devolución.
 *
 * - `diferencia` / `tipo_diferencia` / `metodo_diferencia_id`: registran
 *   explícitamente el cobro o reembolso adicional de un cambio.
 * - `estado` + campos de anulación: permiten corregir una devolución sin
 *   borrar la evidencia (soft delete con contra-asientos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            if (! Schema::hasColumn('devoluciones_venta', 'estado')) {
                $table->string('estado', 10)->default('vigente')->after('tipo');
            }

            if (! Schema::hasColumn('devoluciones_venta', 'diferencia')) {
                $table->decimal('diferencia', 10, 2)->default(0)->after('total_devuelto');
            }

            if (! Schema::hasColumn('devoluciones_venta', 'tipo_diferencia')) {
                $table->string('tipo_diferencia', 10)->default('ninguna')->after('diferencia');
            }

            if (! Schema::hasColumn('devoluciones_venta', 'metodo_diferencia_id')) {
                $table->foreignId('metodo_diferencia_id')->nullable()->after('tipo_diferencia')
                    ->constrained('metodos_pago')->nullOnDelete();
            }

            if (! Schema::hasColumn('devoluciones_venta', 'anulada_at')) {
                $table->timestamp('anulada_at')->nullable()->after('metodo_diferencia_id');
            }

            if (! Schema::hasColumn('devoluciones_venta', 'anulada_user_id')) {
                $table->foreignId('anulada_user_id')->nullable()->after('anulada_at')
                    ->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('devoluciones_venta', 'motivo_anulacion')) {
                $table->string('motivo_anulacion', 500)->nullable()->after('anulada_user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('devoluciones_venta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('metodo_diferencia_id');
            $table->dropConstrainedForeignId('anulada_user_id');
            $table->dropColumn([
                'estado', 'diferencia', 'tipo_diferencia',
                'anulada_at', 'motivo_anulacion',
            ]);
        });
    }
};
