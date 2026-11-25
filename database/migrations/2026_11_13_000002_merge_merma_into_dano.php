<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Unifica la pérdida de inventario en el tipo `daño` y retira `merma`.
 *
 * Decisión de negocio: `merma` y `daño` producían el mismo efecto (salida
 * valorizada al CPP) y la diferencia entre ambos es de causa, no de
 * contabilidad; el detalle se explica ahora en `motivo`. Por eso:
 *
 *   - los ajustes históricos con `tipo = 'merma'` pasan a `tipo = 'daño'`,
 *   - los movimientos de Kardex con `fuente = 'merma'` pasan a `fuente = 'daño'`
 *     (siguen siendo visibles y filtrables en el Kardex),
 *   - el CHECK de PostgreSQL se reconstruye sin `merma`.
 *
 * No se toca `registros_auditoria`: es un log y debe conservar lo ocurrido.
 *
 * `down()` no revierte los datos (no hay forma de distinguir qué `daño` era
 * una `merma`); solo vuelve a admitir el valor en el CHECK para no dejar la
 * columna más restrictiva que el código de una versión anterior.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const FUENTES_PERMITIDAS = [
        'venta',
        'compra',
        'cambio_aceite',
        'inventario',
        'ajuste_positivo',
        'ajuste_negativo',
        'daño',
        'conteo_fisico',
        'devolucion',
        'consumo_interno',
    ];

    public function up(): void
    {
        DB::table('ajustes_inventario')
            ->where('tipo', 'merma')
            ->update(['tipo' => 'daño']);

        DB::table('movimientos_kardex')
            ->where('fuente', 'merma')
            ->update(['fuente' => 'daño']);

        $this->reconstruirCheck(self::FUENTES_PERMITIDAS);
    }

    public function down(): void
    {
        // `merma` se admite de nuevo en el CHECK, pero los datos no se revierten.
        $this->reconstruirCheck([...self::FUENTES_PERMITIDAS, 'merma']);
    }

    /**
     * Recrea el CHECK de `movimientos_kardex.fuente` solo en PostgreSQL.
     * En SQLite/MySQL la columna no tiene constraint de catálogo.
     *
     * @param  list<string>  $permitidas
     */
    private function reconstruirCheck(array $permitidas): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $huerfanas = DB::table('movimientos_kardex')
            ->whereNotIn('fuente', $permitidas)
            ->distinct()
            ->pluck('fuente');

        if ($huerfanas->isNotEmpty()) {
            throw new RuntimeException(
                'Hay movimientos de Kardex con fuentes fuera del catálogo conocido: '
                .$huerfanas->implode(', ').'. Corrígelos antes de aplicar esta migración.'
            );
        }

        DB::statement('ALTER TABLE movimientos_kardex DROP CONSTRAINT IF EXISTS movimientos_kardex_fuente_check');

        $in = implode(', ', array_map(fn (string $f) => "'".str_replace("'", "''", $f)."'", $permitidas));
        DB::statement("ALTER TABLE movimientos_kardex ADD CONSTRAINT movimientos_kardex_fuente_check CHECK (fuente IN ({$in}))");
    }
};
