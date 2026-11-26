<?php

namespace App\Services\IA;

use App\Models\CambioAceite;
use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use App\Services\IA\Dto\MetricasModelo;
use App\Services\IA\Dto\PronosticoDia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Pronóstico de demanda diaria (Motor B).
 *
 * Serie: lavados + cambios confirmados por fecha operativa, con días sin
 * datos en 0 y sin incluir el día en curso. Modelo: Holt-Winters semanal con
 * tendencia amortiguada; si el modelo no supera al naive estacional, se usa
 * el naive y se declara. Si hay menos de 6 semanas, media móvil.
 */
class PronosticoDemandaService
{
    private const CACHE_KEY = 'ia.demanda.pronostico.v1';

    public function __construct(
        private readonly SerieTemporal $serieTemporal,
    ) {}

    /**
     * @return array{
     *   dias: array<int, PronosticoDia>,
     *   metodo: string,
     *   metricas: ?MetricasModelo,
     *   parametros: array<string, mixed>,
     *   serie: array{fechas: array<int, string>, valores: array<int, float>}
     * }
     */
    public function pronostico(int $horizonte = 7): array
    {
        $horizonte = max(1, min(14, $horizonte));

        if (! config('ia.activo')) {
            return [
                'dias' => [],
                'metodo' => 'desactivado',
                'metricas' => null,
                'parametros' => [],
                'serie' => ['fechas' => [], 'valores' => []],
            ];
        }

        return Cache::remember(
            self::CACHE_KEY.'|'.$horizonte,
            (int) config('ia.demanda.cache_segundos', 1800),
            fn () => $this->construir($horizonte),
        );
    }

    /**
     * Fuerza un reentrenamiento y devuelve las métricas persistidas.
     */
    public function entrenarYGuardar(int $horizonte = 7): ?MetricasModelo
    {
        if (! config('ia.activo')) {
            return null;
        }

        $horizonte = max(1, min(14, $horizonte));
        Cache::forget(self::CACHE_KEY.'|'.$horizonte);

        return $this->pronostico($horizonte)['metricas'] ?? null;
    }

    /**
     * Serie diaria continua (días sin atenciones = 0), hasta ayer.
     *
     * @return array{fechas: array<int, string>, valores: array<int, float>}
     */
    public function serie(): array
    {
        $porFecha = [];

        $fuentes = [
            Lavado::query()
                ->where('estado', 'confirmado')
                ->selectRaw('fecha, COUNT(*) as total')
                ->groupBy('fecha')
                ->pluck('total', 'fecha')
                ->all(),
            CambioAceite::query()
                ->where('estado', 'confirmado')
                ->selectRaw('fecha, COUNT(*) as total')
                ->groupBy('fecha')
                ->pluck('total', 'fecha')
                ->all(),
        ];

        foreach ($fuentes as $fuente) {
            foreach ($fuente as $fecha => $total) {
                $clave = $fecha instanceof \DateTimeInterface
                    ? $fecha->format('Y-m-d')
                    : substr((string) $fecha, 0, 10);

                $porFecha[$clave] = ($porFecha[$clave] ?? 0) + (int) $total;
            }
        }

        if ($porFecha === []) {
            return ['fechas' => [], 'valores' => []];
        }

        $claves = array_keys($porFecha);
        sort($claves);

        $inicio = CarbonImmutable::parse($claves[0])->startOfDay();
        $fin = CarbonImmutable::today()->subDay()->startOfDay();

        if ($inicio->greaterThan($fin)) {
            return ['fechas' => [], 'valores' => []];
        }

        $fechas = [];
        $valores = [];

        for ($dia = $inicio; $dia->lessThanOrEqualTo($fin); $dia = $dia->addDay()) {
            $clave = $dia->toDateString();
            $fechas[] = $clave;
            $valores[] = (float) ($porFecha[$clave] ?? 0);
        }

        return ['fechas' => $fechas, 'valores' => $valores];
    }

    /**
     * Personal sugerido para una carga diaria.
     */
    public function personalSugerido(float $atenciones, float $duracionMedia): int
    {
        $utilizacion = (float) config('ia.demanda.utilizacion', 0.75);
        $minutosTurno = (float) config('ia.demanda.minutos_turno', 480);

        if ($utilizacion <= 0 || $minutosTurno <= 0) {
            return 0;
        }

        $carga = max(0.0, $atenciones) * max(1.0, $duracionMedia);

        return (int) ceil($carga / ($minutosTurno * $utilizacion));
    }

    /**
     * @return array{
     *   dias: array<int, PronosticoDia>,
     *   metodo: string,
     *   metricas: ?MetricasModelo,
     *   parametros: array<string, mixed>,
     *   serie: array{fechas: array<int, string>, valores: array<int, float>}
     * }
     */
    private function construir(int $horizonte): array
    {
        $serie = $this->serie();
        $n = count($serie['valores']);

        if ($n === 0) {
            return [
                'dias' => [],
                'metodo' => 'sin_datos',
                'metricas' => null,
                'parametros' => [],
                'serie' => $serie,
            ];
        }

        $m = (int) config('ia.demanda.estacionalidad', 7);
        $minimoModelo = (int) config('ia.demanda.min_semanas_modelo', 6) * $m;
        $feriados = $this->indicesFeriados($serie['fechas']);

        $metodo = 'media móvil';
        $parametros = ['metodo' => $metodo, 'n_dias' => $n, 'horizonte' => $horizonte];
        $metricas = null;
        $forecast = [];
        $mae = 0.0;
        $mape = 0.0;
        $mejora = 0.0;
        $naiveMape = 0.0;
        $sigma = max(1.0, Estadistica::desviacion(array_slice($serie['valores'], -28)));

        if ($n >= $minimoModelo) {
            try {
                $modelo = $this->serieTemporal->entrenar($serie['valores'], $m, $feriados);
                $backtest = $this->serieTemporal->backtest($serie['valores'], 14, $horizonte, $m);

                $naiveMape = (float) $backtest['naive_mape'];
                $mape = (float) $backtest['mape'];
                $mae = (float) $backtest['mae'];
                $mejora = $naiveMape > 0 ? 1 - $mape / $naiveMape : 0.0;

                if ($mejora > 0) {
                    $metodo = 'Holt-Winters';
                    $forecast = $this->serieTemporal->pronosticar($modelo, $horizonte);
                    $sigma = max(1.0, (float) $modelo['sigma']);
                    $parametros = [
                        'metodo' => $metodo,
                        'n_dias' => $n,
                        'horizonte' => $horizonte,
                        'alpha' => $modelo['alpha'],
                        'beta' => $modelo['beta'],
                        'gamma' => $modelo['gamma'],
                        'phi' => $modelo['phi'],
                        'sigma' => $sigma,
                        'mae' => $mae,
                        'mape' => $mape,
                        'naive_mape' => $naiveMape,
                        'mejora' => $mejora,
                        'feriados' => count($feriados),
                    ];
                } else {
                    // El modelo no supera al naive: se usa el naive y se declara.
                    $metodo = 'naive estacional';
                    $puntos = $this->serieTemporal->predecirNaiveEstacional($serie['valores'], $horizonte, $m);
                    $forecast = $this->envolver($puntos, $sigma);
                    $parametros = [
                        'metodo' => $metodo,
                        'n_dias' => $n,
                        'horizonte' => $horizonte,
                        'sigma' => $sigma,
                        'mae' => $mae,
                        'mape' => $mape,
                        'naive_mape' => $naiveMape,
                        'mejora' => $mejora,
                        'feriados' => count($feriados),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('ia.demanda.fallo', ['error' => $e->getMessage()]);
            }
        }

        if ($forecast === []) {
            $metodo = 'media móvil';
            $puntos = $this->serieTemporal->predecirMediaMovil($serie['valores'], $horizonte, $m);
            $forecast = $this->envolver($puntos, $sigma);
            $parametros = [
                'metodo' => $metodo,
                'n_dias' => $n,
                'horizonte' => $horizonte,
                'sigma' => $sigma,
            ];
        }

        $duracion = $this->duracionMedia();
        $inicio = CarbonImmutable::today()->addDay();
        $feriadosConfig = (array) config('ia.demanda.feriados', []);
        $dias = [];

        foreach ($forecast as $indice => $dia) {
            $fecha = $inicio->addDays($indice);
            $punto = max(0.0, (float) $dia['punto']);

            $dias[] = new PronosticoDia(
                fecha: $fecha->toDateString(),
                diaSemana: ucfirst($fecha->locale('es')->isoFormat('dddd')),
                atenciones: $punto,
                minimo: max(0.0, (float) $dia['inf80']),
                maximo: (float) $dia['sup80'],
                personal: $this->personalSugerido($punto, $duracion),
                feriado: in_array($fecha->format('m-d'), $feriadosConfig, true),
            );
        }

        $hash = hash('sha256', json_encode([
            'serie' => $serie,
            'parametros' => $parametros,
        ]));

        if ($metricas === null) {
            $metricas = new MetricasModelo(
                modelo: 'demanda',
                n: $n,
                mae: $mae,
                rmse: 0.0,
                r2: 0.0,
                mape: $mape,
                mejora: $mejora,
                parametros: $parametros,
                hash: $hash,
            );
        }

        $ultimo = IaEntrenamiento::ultimo('demanda');
        $registrar = $ultimo === null
            || $ultimo->version_hash !== $hash
            || $ultimo->ejecutado_at->lessThan(CarbonImmutable::now()->subHour());

        if ($registrar) {
            IaEntrenamiento::create([
                'modelo' => 'demanda',
                'ejecutado_at' => CarbonImmutable::now(),
                'n_muestras' => $n,
                'mae' => $mae,
                'rmse' => null,
                'r2' => null,
                'mape' => $mape,
                'mejora_baseline' => $mejora,
                'parametros' => $parametros,
                'version_hash' => $hash,
            ]);
        }

        return [
            'dias' => $dias,
            'metodo' => $metodo,
            'metricas' => $metricas,
            'parametros' => $parametros,
            'serie' => $serie,
        ];
    }

    /**
     * @param  array<int, float>  $puntos
     * @return array<int, array{punto: float, inf80: float, sup80: float, inf95: float, sup95: float}>
     */
    private function envolver(array $puntos, float $sigma): array
    {
        $resultado = [];

        foreach ($puntos as $punto) {
            $punto = max(0.0, (float) $punto);

            $resultado[] = [
                'punto' => $punto,
                'inf80' => max(0.0, $punto - 1.2816 * $sigma),
                'sup80' => $punto + 1.2816 * $sigma,
                'inf95' => max(0.0, $punto - 1.96 * $sigma),
                'sup95' => $punto + 1.96 * $sigma,
            ];
        }

        return $resultado;
    }

    /**
     * @param  array<int, string>  $fechas
     * @return array<int, int>
     */
    private function indicesFeriados(array $fechas): array
    {
        $feriados = (array) config('ia.demanda.feriados', []);
        $indices = [];

        foreach ($fechas as $indice => $fecha) {
            if (in_array(substr($fecha, 5, 5), $feriados, true)) {
                $indices[] = $indice;
            }
        }

        return $indices;
    }

    /**
     * Duración media real de las atenciones recientes.
     */
    private function duracionMedia(): float
    {
        return (float) Cache::remember('ia.demanda.duracion_media.v1', 1800, function () {
            $promedio = Lavado::query()
                ->where('estado', 'confirmado')
                ->whereNotNull('tiempo_atencion_minutos')
                ->where('fecha', '>=', CarbonImmutable::today()->subDays(90)->toDateString())
                ->avg('tiempo_atencion_minutos');

            return $promedio ?: (float) config('ia.eta.tabla_base.default', 40);
        });
    }
}
