<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Secuencias para generar correlativos sin `max(id)+1`.
 *
 * Cada prefijo (VTA, DEV, CMP, AJU, INV) tiene una fila con el último
 * número emitido. El servicio `CorrelativoService` la bloquea con
 * `lockForUpdate` dentro de la transacción del documento, de modo que dos
 * peticiones concurrentes no pueden obtener el mismo valor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secuencias', function (Blueprint $table) {
            $table->string('clave', 10)->primary();
            $table->unsignedBigInteger('ultimo')->default(0);
            $table->timestamps();
        });

        $ahora = now();

        $filas = [
            [
                'clave' => 'VTA',
                'ultimo' => (int) DB::table('ventas')->max('id'),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'clave' => 'DEV',
                'ultimo' => (int) DB::table('devoluciones_venta')->max('id'),
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ];

        $prefijos = [
            'CMP' => 'CMP-%',
            'INV' => 'INV-%',
        ];

        foreach ($prefijos as $clave => $like) {
            $max = DB::table('movimientos_kardex')
                ->where('origen_id', 'like', $like)
                ->max('origen_id');

            $filas[] = [
                'clave' => $clave,
                'ultimo' => $max ? (int) substr($max, 4) : 0,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ];
        }

        // AJU vive en dos tablas: la cabecera del ajuste y el Kardex.
        $maxAjuste = DB::table('ajustes_inventario')
            ->where('correlativo', 'like', 'AJU-%')
            ->pluck('correlativo')
            ->map(fn ($correlativo) => (int) substr((string) $correlativo, 4))
            ->max() ?? 0;

        $maxKardexAjuste = DB::table('movimientos_kardex')
            ->where('origen_id', 'like', 'AJU-%')
            ->pluck('origen_id')
            ->map(fn ($origen) => (int) substr((string) $origen, 4))
            ->max() ?? 0;

        $filas[] = [
            'clave' => 'AJU',
            'ultimo' => max((int) $maxAjuste, (int) $maxKardexAjuste),
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ];

        DB::table('secuencias')->insert($filas);
    }

    public function down(): void
    {
        Schema::dropIfExists('secuencias');
    }
};
