<?php

namespace App\Services\Reportes;

use App\Models\DevolucionVenta;
use App\Models\Venta;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reporte de ventas por rango con filtros por usuario, método de pago
 * y correlativo. Funciones puras de agregación.
 */
class ReporteVentasService
{
    /**
     * Query base: ventas en el rango (por DATE(created_at)) + filtros.
     */
    private function base(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): Builder
    {
        $query = Venta::query()
            ->whereBetween('ventas.created_at', [$desde, $hasta]);

        if (! empty($filtros['user_id'])) {
            $query->where('user_id', $filtros['user_id']);
        }

        if (! empty($filtros['metodo_pago'])) {
            if ($filtros['metodo_pago'] === 'mixto') {
                $query->has('pagos', '>', 1);
            } else {
                $query->whereHas('pagos.metodoPago', fn (Builder $q) => $q->where('codigo', $filtros['metodo_pago']));
            }
        }

        if (! empty($filtros['correlativo'])) {
            $query->where('correlativo', 'like', '%'.$filtros['correlativo'].'%');
        }

        return $query;
    }

    /**
     * @return array{ total: float, devoluciones: float, neto: float, operaciones: int, ticket_promedio: float }
     */
    public function kpis(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): array
    {
        $query = $this->base($desde, $hasta, $filtros);

        $total = (float) (clone $query)->sum('total');
        $numero = (clone $query)->count();
        $devoluciones = $this->devolucionesBase($desde, $hasta, $filtros)->sum('total_devuelto');

        return [
            'total' => $total,
            'devoluciones' => round((float) $devoluciones, 2),
            'neto' => round($total - (float) $devoluciones, 2),
            'operaciones' => $numero,
            'ticket_promedio' => $numero > 0 ? round($total / $numero, 2) : 0.0,
        ];
    }

    /**
     * Devoluciones vigentes del rango aplicando los mismos filtros de venta.
     */
    private function devolucionesBase(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): Builder
    {
        return DevolucionVenta::query()
            ->vigentes()
            ->whereBetween('devoluciones_venta.created_at', [$desde, $hasta])
            ->when(! empty($filtros['user_id']),
                fn (Builder $q) => $q->whereHas('venta',
                    fn (Builder $venta) => $venta->where('user_id', $filtros['user_id'])))
            ->when(! empty($filtros['correlativo']),
                fn (Builder $q) => $q->whereHas('venta',
                    fn (Builder $venta) => $venta->where('correlativo', 'like', '%'.$filtros['correlativo'].'%')))
            ->when(! empty($filtros['metodo_pago']), function (Builder $q) use ($filtros) {
                if ($filtros['metodo_pago'] === 'mixto') {
                    $q->whereHas('venta', fn (Builder $venta) => $venta->has('pagos', '>', 1));
                } else {
                    $q->whereHas('venta', fn (Builder $venta) => $venta
                        ->whereHas('pagos.metodoPago', fn (Builder $metodo) => $metodo->where('codigo', $filtros['metodo_pago'])));
                }
            });
    }

    /**
     * @return array<int, array{ usuario_id:int, usuario:string, total:float, operaciones:int }>
     */
    public function porUsuario(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): array
    {
        return $this->base($desde, $hasta, $filtros)
            ->selectRaw('ventas.user_id, users.name, SUM(ventas.total) as total, COUNT(*) as operaciones')
            ->join('users', 'users.id', '=', 'ventas.user_id')
            ->groupBy('ventas.user_id', 'users.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($fila) => [
                'usuario_id' => (int) $fila->user_id,
                'usuario' => (string) $fila->name,
                'total' => round((float) $fila->total, 2),
                'operaciones' => (int) $fila->operaciones,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{ metodo:string, nombre:string, total:float, operaciones:int }>
     */
    public function porMetodo(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): array
    {
        return $this->base($desde, $hasta, $filtros)
            ->selectRaw('metodos_pago.codigo as metodo, metodos_pago.nombre as nombre, SUM(pagos.monto) as total, COUNT(DISTINCT ventas.id) as operaciones')
            ->join('pagos', function ($join) {
                $join->on('pagos.pagable_id', '=', 'ventas.id')
                    ->where('pagos.pagable_type', 'App\\Models\\Venta');
            })
            ->join('metodos_pago', 'metodos_pago.id', '=', 'pagos.metodo_pago_id')
            ->groupBy('metodos_pago.codigo', 'metodos_pago.nombre')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($fila) => [
                'metodo' => (string) $fila->metodo,
                'nombre' => (string) $fila->nombre,
                'total' => round((float) $fila->total, 2),
                'operaciones' => (int) $fila->operaciones,
            ])
            ->values()
            ->all();
    }

    public function detalle(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->base($desde, $hasta, $filtros)
            ->with(['user:id,name', 'pagos.metodoPago'])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    public function detalleColeccion(CarbonImmutable $desde, CarbonImmutable $hasta, array $filtros = []): Collection
    {
        return $this->base($desde, $hasta, $filtros)
            ->with(['user:id,name', 'pagos.metodoPago'])
            ->orderByDesc('created_at')
            ->get();
    }
}
