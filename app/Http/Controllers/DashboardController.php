<?php

namespace App\Http\Controllers;

use App\Models\MetodoPago;
use App\Services\DashboardService;
use App\Services\IA\PronosticoDemandaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService,
        private PronosticoDemandaService $pronosticoDemanda,
    ) {}

    /**
     * Muestra el dashboard de estadísticas e ingresos del local.
     *
     * La zona pública (/cuenta/*) nunca entra aquí: una cuenta que solo
     * tiene el rol Cliente es devuelta a su panel (las rutas con
     * permission:* sí responden 403, ahí no hay a dónde redirigir).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Cliente') && $user->roles->pluck('name')->diff(['Cliente'])->isEmpty()) {
            return redirect()->route('cuenta.panel')
                ->with('info', 'Tu sesión es de cliente. Para entrar al panel operativo, cierra sesión e ingresa con una cuenta del local.');
        }

        // 7 | 30 | este mes. Se conserva como string para que `mes` no se
        // convierta a 0 con un cast a entero y caiga siempre en 30 días.
        $periodo = $request->query('periodo', '30');

        if (! is_string($periodo) || ! in_array($periodo, ['7', '30', 'mes'], true)) {
            $periodo = '30';
        }

        if ($periodo === '7') {
            $dias = 7;
            $desde = CarbonImmutable::today()->subDays(6)->startOfDay();
            $hasta = CarbonImmutable::today()->endOfDay();
        } elseif ($periodo === 'mes') {
            $dias = CarbonImmutable::today()->day;
            $desde = CarbonImmutable::today()->startOfMonth();
            $hasta = CarbonImmutable::today()->endOfDay();
        } else {
            $periodo = '30';
            $dias = 30;
            $desde = CarbonImmutable::today()->subDays(29)->startOfDay();
            $hasta = CarbonImmutable::today()->endOfDay();
        }

        $resumen = $this->dashboardService->resumenGeneral();
        $operativo = $this->dashboardService->resumenOperativo($desde, $hasta);
        $serie = $this->dashboardService->ingresosPorDia($dias);
        $metodoPago = $this->dashboardService->metodoPago($desde, $hasta);
        $nombresMetodos = MetodoPago::pluck('nombre', 'codigo')->all();
        $metodoPagoChart = [
            'labels' => array_map(fn ($codigo) => $nombresMetodos[$codigo] ?? ucfirst($codigo), array_keys($metodoPago)),
            'data' => array_values($metodoPago),
        ];
        $topProductos = $this->dashboardService->topProductos(5);
        $stockBajo = $this->dashboardService->productosStockBajo(5);

        $pronosticoIa = null;
        $puedeVerIa = $user->hasRole('Administrador')
            || $user->getAllPermissions()->contains('name', 'ver-ia');

        if ($puedeVerIa && config('ia.activo')) {
            $datos = $this->pronosticoDemanda->pronostico(7);
            $pronosticoIa = [
                'dias' => array_slice($datos['dias'], 0, 2),
                'metodo' => $datos['metodo'],
                'metricas' => $datos['metricas'],
            ];
        }

        return view('dashboard', compact(
            'resumen',
            'operativo',
            'serie',
            'metodoPago',
            'metodoPagoChart',
            'topProductos',
            'stockBajo',
            'periodo',
            'pronosticoIa'
        ));
    }
}
