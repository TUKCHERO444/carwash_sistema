<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 9.5 / 9.7 — Enlace explícito egreso ↔ devolución y categoría propia.
 *
 * Antes la relación solo existía en el texto de `descripcion`, lo que hacía
 * frágil la anulación y el reporte. Se agrega `devolucion_id` y se enlazan
 * los egresos históricos de forma best-effort (por correlativo DEV).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('egresos_caja', function (Blueprint $table) {
            if (! Schema::hasColumn('egresos_caja', 'devolucion_id')) {
                $table->foreignId('devolucion_id')->nullable()->after('caja_id')
                    ->constrained('devoluciones_venta')->nullOnDelete();
            }
        });

        // Backfill: categoría y vínculo de los egresos ya generados por devoluciones.
        DB::table('egresos_caja')
            ->where('descripcion', 'like', 'Devolución %')
            ->orderBy('id')
            ->each(function ($egreso) {
                $categoria = 'devolucion';
                $devolucionId = null;

                if (preg_match('/^Devolución\s+(DEV-\d+)/u', (string) $egreso->descripcion, $m)) {
                    $devolucionId = DB::table('devoluciones_venta')
                        ->where('correlativo', $m[1])
                        ->value('id');
                }

                DB::table('egresos_caja')
                    ->where('id', $egreso->id)
                    ->update([
                        'categoria' => $categoria,
                        'devolucion_id' => $devolucionId,
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('egresos_caja', function (Blueprint $table) {
            $table->dropConstrainedForeignId('devolucion_id');
        });
    }
};
