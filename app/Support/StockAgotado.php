<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Http\RedirectResponse;

/**
 * Detecta los productos que quedaron sin existencias por un movimiento de
 * salida (venta, cambio de aceite) y los deja en un flash para que la vista
 * destino muestre el aviso de "producto agotado".
 *
 * Se compara contra el stock previo al movimiento (`$stockInicial`): solo se
 * anuncia la transición `> 0` → `<= 0`. Un producto que ya estaba agotado no
 * vuelve a generar el aviso en cada operación.
 */
final class StockAgotado
{
    /**
     * Clave de sesión que consume `resources/js/stock-agotado-alert.js`.
     */
    public const FLASH_KEY = 'productos_agotados';

    /**
     * @param  array<int, int>  $stockInicial  producto_id => stock antes del movimiento
     * @return array<int, array{id: int, nombre: string}>
     */
    public static function detectar(array $stockInicial): array
    {
        $ids = array_map('intval', array_keys($stockInicial));

        if ($ids === []) {
            return [];
        }

        return Producto::query()
            ->whereIn('id', $ids)
            ->where('stock', '<=', 0)
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->filter(fn (Producto $producto) => ((int) ($stockInicial[$producto->id] ?? 0)) > 0)
            ->map(fn (Producto $producto) => [
                'id' => (int) $producto->id,
                'nombre' => (string) $producto->nombre,
            ])
            ->values()
            ->all();
    }

    /**
     * Añade el aviso al redirect solo cuando hay productos agotados, de modo
     * que no se flashé una clave vacía en cada venta.
     *
     * @param  array<int, int>  $stockInicial
     */
    public static function adjuntar(RedirectResponse $redirect, array $stockInicial): RedirectResponse
    {
        $agotados = self::detectar($stockInicial);

        return $agotados === []
            ? $redirect
            : $redirect->with(self::FLASH_KEY, $agotados);
    }
}
