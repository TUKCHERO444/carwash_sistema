<?php

namespace App\Services\IA;

/**
 * Fórmula única de dotación de trabajadores.
 *
 * La usan el servicio de dotación y el pronóstico de demanda para que la
 * columna "Personal" y la sección de dotación nunca muestren números distintos
 * para la misma fecha.
 */
class CalculoDotacion
{
    /**
     * Minutos efectivos que cubre un trabajador en su jornada.
     */
    public function capacidad(): float
    {
        $horas = (float) config('ia.personal.horas_jornada', 12);
        $utilizacion = (float) config('ia.personal.utilizacion', 0.75);

        return max(1.0, $horas * 60 * $utilizacion);
    }

    /**
     * Trabajadores recomendados para una carga diaria.
     *
     * Redondeo al entero más cercano, con mínimo y máximo de configuración.
     */
    public function calcular(float $atenciones, float $duracion): int
    {
        $punto = max(0.0, $atenciones) * max(1.0, $duracion) / $this->capacidad();
        $minimo = (int) config('ia.personal.minimo', 1);
        $maximo = (int) config('ia.personal.maximo', 99);

        return max($minimo, min($maximo, (int) round($punto)));
    }

    /**
     * Rango visible de la recomendación.
     *
     * @return array{minimo: int, maximo: int}
     */
    public function rango(int $recomendado): array
    {
        $margen = max(0, (int) config('ia.personal.margen', 1));
        $tope = (int) config('ia.personal.maximo', 99);

        return [
            'minimo' => max(0, $recomendado - $margen),
            'maximo' => min($tope, $recomendado + $margen),
        ];
    }
}
