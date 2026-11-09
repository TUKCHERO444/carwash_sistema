<?php

namespace App\Rules;

use App\Models\Producto;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Impide vender o aplicar en servicios productos de consumo interno.
 *
 * Solo los productos con destino `comercial` pueden formar parte de una venta
 * o de un cambio de aceite. Los insumos de consumo interno se descuentan por
 * ajustes de inventario, no por el punto de venta.
 */
class ProductoVendible implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $producto = Producto::find($value);

        // Un id inexistente lo reporta la regla `exists`; aquí no duplicamos
        // el mensaje de error.
        if (! $producto) {
            return;
        }

        if (! $producto->esVendible()) {
            $fail("El producto \"{$producto->nombre}\" está registrado como consumo interno y no puede venderse ni aplicarse en cambios de aceite.");
        }
    }
}
