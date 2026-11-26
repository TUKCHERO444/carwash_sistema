<?php

namespace App\Services\IA;

use App\Models\CambioAceite;
use App\Models\Lavado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Duración media de una atención, compartida por el pronóstico de demanda y la
 * dotación de trabajadores.
 *
 * Usa lavados y cambios confirmados de las últimas 8 semanas, recorta el
 * percentil 99 y cae a `ia.personal.duracion_base` cuando no hay tickets.
 * Tener una sola fuente evita que la columna "Personal" y la dotación muestren
 * números distintos.
 */
class DuracionAtencionService
{
    public function promedio(): float
    {
        $clave = 'ia.duracion_atencion.v1|'.CarbonImmutable::today()->toDateString();

        return (float) Cache::remember(
            $clave,
            (int) config('ia.personal.cache_segundos', 1800),
            function () {
                $desde = CarbonImmutable::today()
                    ->subDays((int) config('ia.personal.dias_promedio', 56))
                    ->toDateString();

                $valores = [];

                foreach ([Lavado::class, CambioAceite::class] as $modelo) {
                    $modelo::query()
                        ->where('estado', 'confirmado')
                        ->whereNotNull('tiempo_atencion_minutos')
                        ->where('tiempo_atencion_minutos', '>', 0)
                        ->whereDate('fecha', '>=', $desde)
                        ->pluck('tiempo_atencion_minutos')
                        ->each(function ($valor) use (&$valores) {
                            $valores[] = (float) $valor;
                        });
                }

                if ($valores === []) {
                    return (float) config('ia.personal.duracion_base', 60);
                }

                $corte = Estadistica::percentil($valores, 0.99);
                $filtrados = array_values(array_filter(
                    $valores,
                    fn (float $valor) => $valor <= $corte,
                ));

                return Estadistica::media($filtrados);
            },
        );
    }
}
