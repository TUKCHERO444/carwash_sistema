<?php

namespace App\Services\IA;

use App\Models\CambioAceite;
use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use Carbon\CarbonImmutable;

/**
 * Salud del modelo ETA en producción.
 *
 * Compara la promesa guardada al registrar el ticket (`eta_estimado_minutos`)
 * contra el tiempo real de cierre (`tiempo_atencion_minutos`). No es un
 * backtest: es el error de la operación diaria.
 */
class SaludModeloService
{
    /**
     * @return array{
     *   disponible: bool, confiable: bool, n: int, minimo: int,
     *   mae: ?float, mae_entrenamiento: ?float, umbral: ?float,
     *   alerta: bool, desde: string
     * }
     */
    public function eta(int $dias = 30): array
    {
        $desde = CarbonImmutable::today()->subDays($dias)->startOfDay();

        $filas = Lavado::query()
            ->where('estado', 'confirmado')
            ->whereNotNull('eta_estimado_minutos')
            ->whereNotNull('tiempo_atencion_minutos')
            ->where('atencion_fin_at', '>=', $desde)
            ->get(['eta_estimado_minutos', 'tiempo_atencion_minutos', 'eta_origen']);

        $n = $filas->count();
        $minimo = (int) config('ia.eta.min_muestras_error', 20);
        $ultimo = IaEntrenamiento::ultimo('eta');
        $maeEntrenamiento = $ultimo !== null ? (float) $ultimo->mae : null;

        if ($n === 0) {
            return [
                'disponible' => false,
                'confiable' => false,
                'n' => 0,
                'minimo' => $minimo,
                'mae' => null,
                'mae_entrenamiento' => $maeEntrenamiento,
                'umbral' => null,
                'alerta' => false,
                'demo' => false,
                'desde' => $desde->toDateString(),
            ];
        }

        $mae = (float) $filas->avg(
            fn ($fila) => abs((int) $fila->tiempo_atencion_minutos - (int) $fila->eta_estimado_minutos)
        );

        $umbral = $maeEntrenamiento !== null
            ? $maeEntrenamiento * (1 + (float) config('ia.eta.umbral_deriva', 0.20))
            : null;

        $confiable = $n >= $minimo;
        $demo = $filas->contains(fn ($fila) => $fila->eta_origen === 'demo');

        return [
            'disponible' => true,
            'confiable' => $confiable,
            'n' => $n,
            'minimo' => $minimo,
            'mae' => round($mae, 2),
            'mae_entrenamiento' => $maeEntrenamiento !== null ? round($maeEntrenamiento, 2) : null,
            'umbral' => $umbral !== null ? round($umbral, 2) : null,
            'alerta' => $confiable && $umbral !== null && $mae > $umbral,
            'demo' => $demo,
            'desde' => $desde->toDateString(),
        ];
    }

    /**
     * Salud del modelo de cambios de aceite (modelo separado).
     *
     * @return array{
     *   disponible: bool, confiable: bool, n: int, minimo: int,
     *   mae: ?float, mae_entrenamiento: ?float, umbral: ?float,
     *   alerta: bool, demo: bool, desde: string
     * }
     */
    public function cambioAceite(int $dias = 30): array
    {
        $desde = CarbonImmutable::today()->subDays($dias)->startOfDay();

        $filas = CambioAceite::query()
            ->where('estado', 'confirmado')
            ->whereNotNull('eta_estimado_minutos')
            ->whereNotNull('tiempo_atencion_minutos')
            ->where('atencion_fin_at', '>=', $desde)
            ->get(['eta_estimado_minutos', 'tiempo_atencion_minutos', 'eta_origen']);

        $n = $filas->count();
        $minimo = (int) config('ia.cambio.min_muestras_error', 20);
        $ultimo = IaEntrenamiento::ultimo('eta_cambio');
        $maeEntrenamiento = $ultimo !== null ? (float) $ultimo->mae : null;

        if ($n === 0) {
            return [
                'disponible' => false,
                'confiable' => false,
                'n' => 0,
                'minimo' => $minimo,
                'mae' => null,
                'mae_entrenamiento' => $maeEntrenamiento,
                'umbral' => null,
                'alerta' => false,
                'demo' => false,
                'desde' => $desde->toDateString(),
            ];
        }

        $mae = (float) $filas->avg(
            fn ($fila) => abs((int) $fila->tiempo_atencion_minutos - (int) $fila->eta_estimado_minutos)
        );

        $umbral = $maeEntrenamiento !== null
            ? $maeEntrenamiento * (1 + (float) config('ia.cambio.umbral_deriva', 0.20))
            : null;

        $confiable = $n >= $minimo;
        $demo = $filas->contains(fn ($fila) => $fila->eta_origen === 'demo');

        return [
            'disponible' => true,
            'confiable' => $confiable,
            'n' => $n,
            'minimo' => $minimo,
            'mae' => round($mae, 2),
            'mae_entrenamiento' => $maeEntrenamiento !== null ? round($maeEntrenamiento, 2) : null,
            'umbral' => $umbral !== null ? round($umbral, 2) : null,
            'alerta' => $confiable && $umbral !== null && $mae > $umbral,
            'demo' => $demo,
            'desde' => $desde->toDateString(),
        ];
    }
}
