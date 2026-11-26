<?php

namespace App\Services\IA\Demo;

use Illuminate\Support\Str;

/**
 * Tiempo base de lavado según el tipo de vehículo.
 *
 * Es un estándar operativo: a mayor tamaño/carrocería, más superficie y
 * dificultad de acceso, y por lo tanto más tiempo. No es una regla
 * determinista: la suciedad real (que el sistema no ve) puede hacer que un
 * vehículo chico tarde más que uno grande. El generador añade esa variación.
 */
final class TiempoBaseVehiculo
{
    public static function normalizar(string $nombre): string
    {
        return Str::lower(Str::ascii(trim($nombre)));
    }

    /**
     * Minutos base del tipo según las reglas de `config/ia.php`.
     */
    public static function minutos(?string $nombre): float
    {
        $nombreNormalizado = self::normalizar((string) $nombre);

        foreach ((array) config('ia.vehiculos.base', []) as $regla) {
            if (str_contains($nombreNormalizado, $regla['clave'])) {
                return (float) $regla['minutos'];
            }
        }

        return (float) config('ia.vehiculos.fallback', 40);
    }

    /**
     * Indica si el nombre del tipo contiene la clave indicada.
     */
    public static function coincide(?string $nombre, string $clave): bool
    {
        return str_contains(self::normalizar((string) $nombre), $clave);
    }
}
