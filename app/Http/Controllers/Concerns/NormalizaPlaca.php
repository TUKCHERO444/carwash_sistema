<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Vehiculo;
use Illuminate\Http\Request;

/**
 * Normaliza la placa antes de validar y guardar.
 *
 * La forma canónica no lleva espacios ni guiones (ABC-123 → ABC123).
 * Se aplica en los puntos de escritura de tickets y vehículos para que
 * la validación y las búsquedas usen el mismo valor.
 */
trait NormalizaPlaca
{
    protected function normalizarPlacaRequest(Request $request): void
    {
        if (! $request->has('placa')) {
            return;
        }

        $request->merge([
            'placa' => Vehiculo::normalizarPlaca((string) $request->input('placa')),
        ]);
    }
}
