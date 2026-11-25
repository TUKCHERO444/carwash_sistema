<?php

namespace App\Http\Controllers;

use App\Services\IA\TiempoEstimadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Endpoints del módulo de IA operativa.
 *
 * Fase 0: el endpoint público ya responde con la estimación base (degradación
 * elegante) y la pantalla de pronóstico muestra su estado vacío. Las fases
 * siguientes conectan los motores reales sin cambiar los contratos.
 */
class IaController extends Controller
{
    public function __construct(
        private readonly TiempoEstimadoService $tiempoEstimado,
    ) {}

    /**
     * GET /tiempo-estimado — estimación pública, sin autenticación ni PII.
     */
    public function tiempoEstimado(Request $request): JsonResponse
    {
        $maxServicios = (int) config('ia.publico.max_servicios', 6);

        $datos = $request->validate([
            'tipo_vehiculo' => ['nullable', 'integer', Rule::exists('tipos_vehiculo', 'id')],
            'servicios' => ['sometimes', 'array', 'max:'.$maxServicios],
            'servicios.*' => [
                'integer',
                'distinct',
                Rule::exists('servicios', 'id')->where('activo', true),
            ],
        ], [
            'tipo_vehiculo.exists' => 'El tipo de vehículo no es válido.',
            'servicios.max' => "Puedes seleccionar hasta {$maxServicios} servicios.",
            'servicios.*.exists' => 'El servicio seleccionado no está disponible.',
            'servicios.*.distinct' => 'No repitas el mismo servicio.',
        ]);

        $estimacion = $this->tiempoEstimado->estimar(
            isset($datos['tipo_vehiculo']) ? (int) $datos['tipo_vehiculo'] : null,
            $datos['servicios'] ?? [],
        );

        return response()
            ->json($estimacion->toArray())
            ->header('Cache-Control', 'public, max-age=60');
    }

    /**
     * GET /ia/pronostico — pantalla del pronóstico de demanda.
     *
     * Fase 0: estado vacío honesto. La Fase 6 conecta el servicio.
     */
    public function pronostico(): View
    {
        return view('ia.pronostico', [
            'dias' => [],
            'metodo' => 'sin_datos',
            'metricas' => null,
        ]);
    }

    /**
     * GET /ia/pronostico/datos — datos para recargar el gráfico.
     */
    public function datosPronostico(): JsonResponse
    {
        return response()->json([
            'dias' => [],
            'metodo' => 'sin_datos',
        ]);
    }

    /**
     * POST /ia/entrenar — reentrenamiento manual.
     *
     * Fase 0: todavía no hay modelos; se informa sin romper el flujo.
     */
    public function entrenar(): RedirectResponse
    {
        return back()->with(
            'info',
            'El reentrenamiento estará disponible cuando los motores estén implementados.'
        );
    }
}
