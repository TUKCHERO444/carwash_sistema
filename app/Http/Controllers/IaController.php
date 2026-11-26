<?php

namespace App\Http\Controllers;

use App\Models\IaDotacion;
use App\Services\IA\DotacionTrabajadoresService;
use App\Services\IA\PronosticoDemandaService;
use App\Services\IA\SaludModeloService;
use App\Services\IA\TiempoCambioAceiteService;
use App\Services\IA\TiempoEstimadoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Endpoints del módulo de IA operativa.
 *
 * Motor A (tiempo de atención) y Motor B (pronóstico de demanda).
 */
class IaController extends Controller
{
    public function __construct(
        private readonly TiempoEstimadoService $tiempoEstimado,
        private readonly PronosticoDemandaService $demanda,
        private readonly SaludModeloService $salud,
        private readonly DotacionTrabajadoresService $dotacion,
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
     */
    public function pronostico(): View
    {
        $datos = $this->demanda->pronostico(7);
        $datos['saludEta'] = $this->salud->eta(30);
        $datos['saludCambio'] = $this->salud->cambioAceite(30);
        $datos['dotacion'] = $this->dotacionDelPanel();
        $datos['historicoDotacion'] = $this->dotacion->historico(28)->values()->all();
        $datos['saludDotacion'] = $this->salud->dotacion(28);

        return view('ia.pronostico', $datos);
    }

    /**
     * GET /ia/pronostico/datos — datos para recargar el gráfico.
     */
    public function datosPronostico(): JsonResponse
    {
        $datos = $this->demanda->pronostico(7);

        return response()->json([
            'dias' => array_map(fn ($dia) => $dia->toArray(), $datos['dias']),
            'metodo' => $datos['metodo'],
            'metricas' => $datos['metricas']?->toArray(),
            'parametros' => $datos['parametros'],
            'serie' => $datos['serie'],
            'salud_eta' => $this->salud->eta(30),
            'salud_cambio' => $this->salud->cambioAceite(30),
            'dotacion' => $this->dotacionDelPanel(),
            'historico_dotacion' => $this->dotacion->historico(28)->values()->all(),
            'salud_dotacion' => $this->salud->dotacion(28),
        ]);
    }

    /**
     * Promesas de dotación de los próximos 7 días, listas para la vista y el JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    private function dotacionDelPanel(): array
    {
        return $this->dotacion->promesas(7)
            ->map(fn (IaDotacion $promesa) => [
                'fecha' => $promesa->fecha->toDateString(),
                'dia' => ucfirst($promesa->fecha->locale('es')->isoFormat('dddd')),
                'atenciones' => round((float) $promesa->atenciones, 1),
                'duracion' => round((float) $promesa->duracion_media, 1),
                'recomendado' => $promesa->recomendado,
                'minimo' => $promesa->minimo,
                'maximo' => $promesa->maximo,
                'faltante' => (int) ($promesa->parametros['faltante'] ?? 0),
                'origen' => $promesa->origen,
                'metodo' => $promesa->metodo,
                'demo' => $promesa->demo,
            ])
            ->all();
    }

    /**
     * POST /ia/entrenar — reentrenamiento manual de ambos modelos.
     */
    public function entrenar(): RedirectResponse
    {
        if (! config('ia.activo')) {
            return back()->with('info', 'El módulo de IA está desactivado (IA_ACTIVO=false).');
        }

        $eta = $this->tiempoEstimado->entrenarYGuardar();
        $cambio = app(TiempoCambioAceiteService::class)->entrenarYGuardar();
        $demanda = $this->demanda->entrenarYGuardar();

        if ($eta === null && $cambio === null && $demanda === null) {
            return back()->with('info', 'Aún no hay datos suficientes para entrenar.');
        }

        return back()->with(
            'success',
            'Modelos reentrenados: ETA y pronóstico de demanda actualizados.'
        );
    }
}
