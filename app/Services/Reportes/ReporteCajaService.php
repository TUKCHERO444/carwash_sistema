<?php

namespace App\Services\Reportes;

use App\Models\Caja;
use App\Models\EgresoCaja;
use App\Services\CajaService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reporte de caja: cajas cerradas en el rango (por fecha_cierre) con su
 * balance reutilizando {@see CajaService::calcularResumen}.
 */
class ReporteCajaService
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {}

    /**
     * @return array{
     *   cajas:int, ingresos:float, egresos:float, devoluciones:float,
     *   egresos_operativos:float, saldo_neto:float, faltantes:int,
     *   sobrantes:int, cuadradas:int, pendientes_conciliacion:int,
     *   diferencia_neta:float
     * }
     */
    public function kpis(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $cajas = $this->cerradasEnRango($desde, $hasta)->get();

        $ingresos = 0.0;
        $egresos = 0.0;
        $devoluciones = 0.0;
        $faltantes = 0;
        $sobrantes = 0;
        $cuadradas = 0;
        $pendientes = 0;
        $diferenciaNeta = 0.0;

        foreach ($cajas as $caja) {
            $resumen = $this->cajaService->calcularResumen($caja);
            $ingresos += (float) $resumen['total_ingresos'];
            $egresos += (float) $resumen['total_egresos'];
            $devoluciones += (float) EgresoCaja::where('caja_id', $caja->id)
                ->where('categoria', 'devolucion')->sum('monto');

            if ($caja->conciliacion_estado === 'pendiente') {
                $pendientes++;
            }

            if ($caja->diferencia === null) {
                continue;
            }

            $diferencia = (float) $caja->diferencia;
            $diferenciaNeta += $diferencia;

            if ($diferencia > 0) {
                $sobrantes++;
            } elseif ($diferencia < 0) {
                $faltantes++;
            } else {
                $cuadradas++;
            }
        }

        return [
            'cajas' => $cajas->count(),
            'ingresos' => round($ingresos, 2),
            'egresos' => round($egresos, 2),
            'devoluciones' => round($devoluciones, 2),
            'egresos_operativos' => round($egresos - $devoluciones, 2),
            'saldo_neto' => round($ingresos - $egresos, 2),
            'faltantes' => $faltantes,
            'sobrantes' => $sobrantes,
            'cuadradas' => $cuadradas,
            'pendientes_conciliacion' => $pendientes,
            'diferencia_neta' => round($diferenciaNeta, 2),
        ];
    }

    /**
     * Detalle paginado de cajas cerradas con resumen financiero por caja.
     */
    public function detalle(CarbonImmutable $desde, CarbonImmutable $hasta, int $perPage = 10, string $pageName = 'page'): LengthAwarePaginator
    {
        $pagina = $this->cerradasEnRango($desde, $hasta)
            ->with('user:id,name')
            ->orderByDesc('fecha_cierre')
            ->paginate($perPage, ['*'], $pageName);

        $items = $pagina->getCollection()->map(function (Caja $caja) {
            $resumen = $this->cajaService->calcularResumen($caja);
            $devoluciones = (float) EgresoCaja::where('caja_id', $caja->id)
                ->where('categoria', 'devolucion')->sum('monto');

            return [
                'id' => (int) $caja->id,
                'usuario' => (string) ($caja->user?->name ?? ''),
                'fecha_apertura' => $caja->fecha_apertura?->format('d/m/Y H:i'),
                'fecha_cierre' => $caja->fecha_cierre?->format('d/m/Y H:i'),
                'monto_inicial' => (float) $caja->monto_inicial,
                'total_ingresos' => round((float) $resumen['total_ingresos'], 2),
                'total_egresos' => round((float) $resumen['total_egresos'], 2),
                'devoluciones' => round($devoluciones, 2),
                'balance_final' => round((float) $resumen['balance_final'], 2),
                'efectivo_esperado' => $caja->efectivo_esperado !== null ? (float) $caja->efectivo_esperado : null,
                'efectivo_contado' => $caja->efectivo_contado !== null ? (float) $caja->efectivo_contado : null,
                'diferencia' => $caja->diferencia !== null ? (float) $caja->diferencia : null,
                'conciliacion_estado' => $caja->conciliacion_estado,
            ];
        });

        return $pagina->setCollection($items);
    }

    /**
     * @return Collection<int, EgresoCaja> egresos en el rango (por fecha_cierre de su caja).
     */
    public function egresos(CarbonImmutable $desde, CarbonImmutable $hasta): Collection
    {
        return $this->consultaEgresos($desde, $hasta)
            ->with(['caja:id,fecha_cierre', 'user:id,name'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Versión paginada del detalle de egresos para la tabla de la vista.
     */
    public function egresosPaginado(CarbonImmutable $desde, CarbonImmutable $hasta, int $perPage = 10, string $pageName = 'page'): LengthAwarePaginator
    {
        return $this->consultaEgresos($desde, $hasta)
            ->with(['caja:id,fecha_cierre', 'user:id,name'])
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], $pageName);
    }

    private function consultaEgresos(CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return EgresoCaja::whereHas('caja', function ($q) use ($desde, $hasta) {
            $q->where('estado', 'cerrada')->whereBetween('fecha_cierre', [$desde, $hasta]);
        });
    }

    /**
     * @return array<int, array{ descripcion:string, total:float, cantidad:int, tipo_pago:string }>
     */
    public function egresosPorDescripcion(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        return EgresoCaja::whereHas('caja', function ($q) use ($desde, $hasta) {
            $q->where('estado', 'cerrada')->whereBetween('fecha_cierre', [$desde, $hasta]);
        })
            ->selectRaw('descripcion, tipo_pago, SUM(monto) as total, COUNT(*) as cantidad')
            ->groupBy('descripcion', 'tipo_pago')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($fila) => [
                'descripcion' => (string) $fila->descripcion,
                'total' => round((float) $fila->total, 2),
                'cantidad' => (int) $fila->cantidad,
                'tipo_pago' => (string) $fila->tipo_pago,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{ categoria:string, etiqueta:string, total:float, cantidad:int }>
     */
    public function egresosPorCategoria(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        return EgresoCaja::whereHas('caja', function ($q) use ($desde, $hasta) {
            $q->where('estado', 'cerrada')->whereBetween('fecha_cierre', [$desde, $hasta]);
        })
            ->selectRaw('categoria, SUM(monto) as total, COUNT(*) as cantidad')
            ->groupBy('categoria')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($fila) => [
                'categoria' => (string) ($fila->categoria ?? ''),
                'etiqueta' => EgresoCaja::etiquetaCategoria($fila->categoria),
                'total' => round((float) $fila->total, 2),
                'cantidad' => (int) $fila->cantidad,
            ])
            ->values()
            ->all();
    }

    private function cerradasEnRango(CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return Caja::cerrada()->whereBetween('fecha_cierre', [$desde, $hasta]);
    }
}
