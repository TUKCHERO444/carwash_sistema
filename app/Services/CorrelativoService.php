<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Genera correlativos legibles (VTA-0001, DEV-0001, CMP-0001, ...) a partir
 * de la tabla `secuencias`.
 *
 * El `lockForUpdate` sobre la fila de la clave serializa las peticiones
 * concurrentes; el índice único del documento sigue siendo la última red.
 */
class CorrelativoService
{
    /**
     * Devuelve el siguiente correlativo con formato PREFIJO-0001.
     *
     * Debe llamarse dentro de la transacción que crea el documento.
     */
    public function siguiente(string $clave, int $longitud = 4): string
    {
        return DB::transaction(function () use ($clave, $longitud) {
            DB::table('secuencias')->insertOrIgnore([
                'clave' => $clave,
                'ultimo' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $fila = DB::table('secuencias')
                ->where('clave', $clave)
                ->lockForUpdate()
                ->first();

            // Piso de seguridad: si alguien creó documentos directamente
            // (seeders, importaciones, pruebas) sin pasar por el servicio, la
            // secuencia podría quedar por detrás. Usamos el máximo real para
            // no emitir un correlativo ya ocupado.
            $ultimo = max((int) $fila->ultimo, $this->minimoPara($clave));
            $siguiente = $ultimo + 1;

            DB::table('secuencias')
                ->where('clave', $clave)
                ->update(['ultimo' => $siguiente, 'updated_at' => now()]);

            return $clave.'-'.str_pad((string) $siguiente, $longitud, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Último número realmente existente para la clave, como piso de seguridad.
     */
    private function minimoPara(string $clave): int
    {
        return match ($clave) {
            'VTA' => max(
                (int) DB::table('ventas')->max('id'),
                $this->maxCorrelativo('ventas', 'correlativo', 'VTA-%'),
            ),
            'DEV' => max(
                (int) DB::table('devoluciones_venta')->max('id'),
                $this->maxCorrelativo('devoluciones_venta', 'correlativo', 'DEV-%'),
            ),
            'CMP' => $this->maxOrigen('CMP-%'),
            'AJU' => max(
                $this->maxCorrelativo('ajustes_inventario', 'correlativo', 'AJU-%'),
                $this->maxOrigen('AJU-%'),
            ),
            'INV' => $this->maxOrigen('INV-%'),
            default => 0,
        };
    }

    private function maxCorrelativo(string $tabla, string $columna, string $like): int
    {
        return (int) DB::table($tabla)
            ->where($columna, 'like', $like)
            ->pluck($columna)
            ->map(fn ($correlativo) => (int) substr((string) $correlativo, 4))
            ->max();
    }

    private function maxOrigen(string $like): int
    {
        $max = DB::table('movimientos_kardex')
            ->where('origen_id', 'like', $like)
            ->max('origen_id');

        return $max ? (int) substr($max, 4) : 0;
    }
}
