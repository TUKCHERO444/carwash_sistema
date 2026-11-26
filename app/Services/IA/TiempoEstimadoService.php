<?php

namespace App\Services\IA;

use App\Models\Asistencia;
use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use App\Models\Servicio;
use App\Services\IA\Dto\EstimacionTiempo;
use App\Services\IA\Dto\MetricasModelo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Estimación del tiempo de atención de una orden de lavado.
 *
 * Entrena un modelo ridge con la historia confirmada, lo cachea y degrada en
 * escalera cuando no hay datos suficientes. Nunca lanza excepción al usuario:
 * si algo falla, responde con la estimación base y registra el error.
 */
class TiempoEstimadoService
{
    private const CACHE_KEY = 'ia.eta.modelo.v2';

    public function __construct(
        private readonly DatasetEta $dataset,
        private readonly RegresionLineal $regresion,
    ) {}

    /**
     * Estima los minutos de atención para una combinación de tipo de vehículo
     * y servicios, en el instante indicado.
     *
     * @param  array<int, int|string>  $servicioIds
     */
    public function estimar(
        ?int $tipoVehiculoId,
        array $servicioIds = [],
        ?CarbonImmutable $ahora = null,
        string $nivelSuciedad = 'normal',
        int $trabajadoresAsignados = 1
    ): EstimacionTiempo {
        $ahora ??= CarbonImmutable::now();

        if (! config('ia.activo')) {
            return $this->tablaBase($tipoVehiculoId, count($servicioIds), $ahora);
        }

        try {
            $bundle = $this->obtenerModelo();
            $contexto = $this->contexto($ahora, incluirPropia: true);

            return $this->estimarCon(
                $bundle,
                $contexto,
                $tipoVehiculoId,
                count($servicioIds),
                $this->precioServicios($servicioIds),
                $nivelSuciedad,
                max(1, $trabajadoresAsignados),
                $ahora,
            );
        } catch (\Throwable $e) {
            Log::warning('ia.eta.fallo', ['error' => $e->getMessage()]);

            return $this->tablaBase($tipoVehiculoId, count($servicioIds), $ahora);
        }
    }

    /**
     * Estimaciones para una página de la cola del panel.
     *
     * @param  Collection<int, Lavado>  $lavados  con `servicios_count` precargado
     * @return array<int, EstimacionTiempo> id del lavado => estimación
     */
    public function estimarLote(Collection $lavados, ?CarbonImmutable $ahora = null): array
    {
        $ahora ??= CarbonImmutable::now();
        $resultado = [];

        if (! config('ia.activo')) {
            foreach ($lavados as $lavado) {
                $tipo = $lavado->tipo_vehiculo_id !== null ? (int) $lavado->tipo_vehiculo_id : null;
                $resultado[$lavado->id] = $this->tablaBase($tipo, (int) ($lavado->servicios_count ?? 0), $ahora);
            }

            return $resultado;
        }

        try {
            $bundle = $this->obtenerModelo();
            $contexto = $this->contexto($ahora, incluirPropia: false);
        } catch (\Throwable $e) {
            Log::warning('ia.eta.lote.fallo', ['error' => $e->getMessage()]);
            $bundle = null;
            $contexto = [];
        }

        foreach ($lavados as $lavado) {
            $tipo = $lavado->tipo_vehiculo_id !== null ? (int) $lavado->tipo_vehiculo_id : null;
            $cantidad = (int) ($lavado->servicios_count ?? 0);

            try {
                $resultado[$lavado->id] = $bundle === null
                    ? $this->tablaBase($tipo, $cantidad, $ahora)
                    : $this->estimarCon(
                        $bundle,
                        $contexto,
                        $tipo,
                        $cantidad,
                        (float) $lavado->precio,
                        (string) ($lavado->nivel_suciedad ?? 'normal'),
                        max(1, (int) ($lavado->trabajadores_count ?? 1)),
                        $ahora
                    );
            } catch (\Throwable $e) {
                Log::warning('ia.eta.lote.item.fallo', ['id' => $lavado->id, 'error' => $e->getMessage()]);
                $resultado[$lavado->id] = $this->tablaBase($tipo, $cantidad, $ahora);
            }
        }

        return $resultado;
    }

    /**
     * Bundle de modelo cacheado (estrategia, modelo, parámetros y métricas).
     *
     * @return array<string, mixed>
     */
    public function obtenerModelo(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            (int) config('ia.eta.cache_segundos', 600),
            fn () => $this->construirModelo(),
        );
    }

    /**
     * Fuerza un reentrenamiento y devuelve sus métricas.
     */
    public function entrenarYGuardar(): ?MetricasModelo
    {
        if (! config('ia.activo')) {
            return null;
        }

        Cache::forget(self::CACHE_KEY);

        return $this->obtenerModelo()['metricas'] ?? null;
    }

    /**
     * Política de fallback en escalera, aislada para poder probarla.
     */
    public function estrategia(int $n, float $mejora): string
    {
        $minimoModelo = (int) config('ia.eta.min_muestras_modelo', 200);
        $minimoLimitado = (int) config('ia.eta.min_muestras_limitado', 40);
        $minimoMedia = (int) config('ia.eta.min_muestras_media', 15);

        if ($n < $minimoMedia) {
            return 'estimación base';
        }

        if ($mejora <= 0.0) {
            return 'media histórica';
        }

        if ($n >= $minimoModelo) {
            return 'modelo';
        }

        return $n >= $minimoLimitado ? 'modelo (muestra limitada)' : 'media histórica';
    }

    /**
     * @return array<string, mixed>
     */
    private function construirModelo(): array
    {
        $dataset = $this->dataset->construir();
        $n = count($dataset['y']);
        $ahora = CarbonImmutable::now();
        $minimoMedia = (int) config('ia.eta.min_muestras_media', 15);

        if ($n < $minimoMedia) {
            return $this->bundleBase($n, $ahora);
        }

        $corte = max(1, min($n - 1, (int) floor($n * 0.8)));

        $xTrain = array_slice($dataset['x'], 0, $corte);
        $yTrain = array_slice($dataset['y'], 0, $corte);
        $xTest = array_slice($dataset['x'], $corte);
        $yTest = array_slice($dataset['y'], $corte);
        $gruposTrain = array_slice($dataset['grupos'], 0, $corte);
        $gruposTest = array_slice($dataset['grupos'], $corte);

        $modelo = $this->regresion->entrenar(
            $xTrain,
            $yTrain,
            (float) config('ia.eta.lambda', 1.0),
            (array) config('ia.eta.restricciones_signo', []),
            $dataset['columnas'],
        );

        $metricasTest = $this->regresion->evaluar($modelo, $xTest, $yTest);

        $mediaGlobal = Estadistica::media($yTrain);
        $mediasPorTipo = $this->mediasPorTipo($gruposTrain, $yTrain);

        $prediccionGlobal = array_fill(0, count($yTest), $mediaGlobal);
        $prediccionTipo = array_map(
            fn (int $grupo) => $mediasPorTipo[$grupo] ?? $mediaGlobal,
            $gruposTest
        );

        $maeGlobal = Estadistica::mae($yTest, $prediccionGlobal);
        $maeTipo = Estadistica::mae($yTest, $prediccionTipo);
        $baseline = $maeTipo <= $maeGlobal ? 'tipo' : 'global';
        $maeBase = min($maeGlobal, $maeTipo);
        $prediccionBase = $baseline === 'tipo' ? $prediccionTipo : $prediccionGlobal;

        $mejora = $maeBase > 0 ? 1 - $metricasTest['mae'] / $maeBase : 0.0;
        $estrategia = $this->estrategia($n, $mejora);

        $erroresModelo = $this->regresion->erroresAbsolutos($modelo, $xTest, $yTest);
        $erroresBase = [];

        foreach ($yTest as $i => $real) {
            $erroresBase[] = abs($real - $prediccionBase[$i]);
        }

        $bootstrap = $this->regresion->bootstrapMejora(
            $erroresModelo,
            $erroresBase,
            (int) config('ia.demanda.semilla_bootstrap', 20261125),
        );

        $parametros = [
            'lambda' => (float) config('ia.eta.lambda', 1.0),
            'beta' => $modelo['beta'],
            'beta0' => $modelo['beta0'],
            'se' => $modelo['se'],
            'columnas' => $dataset['columnas'],
            'tipos' => $dataset['tipos'],
            'bloques' => $dataset['bloques'],
            'suciedades' => $dataset['suciedades'],
            'sigma' => sqrt(max(0.0, (float) $modelo['sigma2'])),
            'n_train' => $corte,
            'n_test' => $n - $corte,
            'baseline' => [
                'global' => $mediaGlobal,
                'por_tipo' => $mediasPorTipo,
                'elegido' => $baseline,
            ],
            'bootstrap' => $bootstrap,
            'metricas_test' => $metricasTest,
            'estrategia' => $estrategia,
        ];

        $hash = hash('sha256', json_encode([
            'dataset' => $dataset,
            'parametros' => $parametros,
        ]));

        $ultimo = IaEntrenamiento::ultimo('eta');
        $registrar = $ultimo === null
            || $ultimo->version_hash !== $hash
            || $ultimo->ejecutado_at->lessThan($ahora->subHour());

        if ($registrar) {
            IaEntrenamiento::create([
                'modelo' => 'eta',
                'ejecutado_at' => $ahora,
                'n_muestras' => $n,
                'mae' => $metricasTest['mae'],
                'rmse' => $metricasTest['rmse'],
                'r2' => $metricasTest['r2'],
                'mape' => $metricasTest['mape'],
                'mejora_baseline' => $mejora,
                'parametros' => $parametros,
                'version_hash' => $hash,
            ]);
        }

        return [
            'estrategia' => $estrategia,
            'modelo' => $modelo,
            'parametros' => $parametros,
            'n' => $n,
            'actualizado_at' => $ahora,
            'metricas' => new MetricasModelo(
                modelo: 'eta',
                n: $n,
                mae: $metricasTest['mae'],
                rmse: $metricasTest['rmse'],
                r2: $metricasTest['r2'],
                mape: $metricasTest['mape'],
                mejora: $mejora,
                parametros: $parametros,
                hash: $hash,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bundleBase(int $n, CarbonImmutable $ahora): array
    {
        return [
            'estrategia' => 'estimación base',
            'modelo' => null,
            'parametros' => [
                'baseline' => ['global' => null, 'por_tipo' => []],
                'suciedades' => [],
            ],
            'n' => $n,
            'actualizado_at' => $ahora,
            'metricas' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $bundle
     * @param  array<string, mixed>  $contexto
     */
    private function estimarCon(
        array $bundle,
        array $contexto,
        ?int $tipoVehiculoId,
        int $cantidadServicios,
        float $precio,
        string $nivelSuciedad,
        int $trabajadoresAsignados,
        CarbonImmutable $ahora
    ): EstimacionTiempo {
        $estrategia = (string) $bundle['estrategia'];

        if ($estrategia === 'estimación base' || $bundle['modelo'] === null) {
            return $this->tablaBase($tipoVehiculoId, $cantidadServicios, $ahora);
        }

        if ($estrategia === 'media histórica') {
            $baseline = (array) ($bundle['parametros']['baseline'] ?? []);
            $base = $baseline['por_tipo'][$tipoVehiculoId]
                ?? $baseline['global']
                ?? config('ia.eta.tabla_base.default', 40);

            // Ajuste conservador: la media ya incluye la suciedad promedio.
            $extra = $nivelSuciedad === 'muy_sucio' ? 12 : 0;
            $punto = (float) $base + 6 * max(0, $cantidadServicios) + $extra;

            return $this->formatear(
                $punto,
                0.20 * max(10.0, $punto),
                $estrategia,
                (int) $bundle['n'],
                $bundle['actualizado_at'],
            );
        }

        $vector = $this->vector(
            $bundle['parametros'],
            $contexto,
            $tipoVehiculoId,
            $cantidadServicios,
            $precio,
            $nivelSuciedad,
            max(1, $trabajadoresAsignados)
        );
        $punto = max(0.0, $this->regresion->predecir($bundle['modelo'], $vector));

        return $this->formatear(
            $punto,
            (float) ($bundle['parametros']['sigma'] ?? 0.0),
            $estrategia,
            (int) $bundle['n'],
            $bundle['actualizado_at'],
        );
    }

    /**
     * Vector en el mismo orden que usó DatasetEta al entrenar.
     *
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>  $contexto
     * @return array<int, float>
     */
    private function vector(
        array $parametros,
        array $contexto,
        ?int $tipoVehiculoId,
        int $cantidadServicios,
        float $precio,
        string $nivelSuciedad,
        int $trabajadoresAsignados
    ): array {
        $vector = [(float) $cantidadServicios, $precio];

        $tipos = (array) ($parametros['tipos'] ?? []);
        $bloques = (array) ($parametros['bloques'] ?? []);

        foreach (array_slice($tipos, 1) as $categoria) {
            $vector[] = $tipoVehiculoId === (int) $categoria ? 1.0 : 0.0;
        }

        foreach (array_slice($bloques, 1) as $categoria) {
            $vector[] = ((int) $contexto['bloque']) === (int) $categoria ? 1.0 : 0.0;
        }

        $suciedades = (array) ($parametros['suciedades'] ?? []);

        foreach (array_slice($suciedades, 1) as $categoria) {
            $vector[] = $nivelSuciedad === $categoria ? 1.0 : 0.0;
        }

        $vector[] = (float) $contexto['cola'];
        $vector[] = (float) $contexto['personal'];
        $vector[] = (float) max(1, $trabajadoresAsignados);
        $vector[] = (float) $contexto['cola'] / max(1, (int) $contexto['personal']);
        $vector[] = $contexto['finde'] ? 1.0 : 0.0;

        return $vector;
    }

    private function formatear(
        float $punto,
        float $sigma,
        string $origen,
        int $nMuestra,
        CarbonImmutable $actualizadoAt
    ): EstimacionTiempo {
        $minutos = $this->redondear((int) round(max(15.0, min(240.0, $punto))));
        $margen = max(5, $this->redondear((int) round(1.28 * $sigma)));

        return new EstimacionTiempo(
            minutos: $minutos,
            minimo: max(0, $minutos - $margen),
            maximo: min(240, $minutos + $margen),
            origen: $origen,
            nMuestra: $nMuestra,
            actualizadoAt: $actualizadoAt,
        );
    }

    private function tablaBase(?int $tipoVehiculoId, int $cantidadServicios, CarbonImmutable $ahora): EstimacionTiempo
    {
        $tabla = (array) config('ia.eta.tabla_base', []);
        $base = (float) ($tabla[$tipoVehiculoId] ?? $tabla['default'] ?? 40);
        $punto = $base + 6 * max(0, $cantidadServicios);

        return $this->formatear($punto, 0.20 * max(10.0, $punto), 'estimación base', 0, $ahora);
    }

    /**
     * @return array{cola: int, personal: int, finde: bool, bloque: int}
     */
    private function contexto(CarbonImmutable $ahora, bool $incluirPropia): array
    {
        $abiertas = (int) Lavado::query()
            ->whereNull('atencion_fin_at')
            ->whereIn('estado', ['pendiente', 'confirmado'])
            ->whereDate('fecha', $ahora->toDateString())
            ->count();

        $personal = (int) Asistencia::query()
            ->whereDate('fecha', $ahora->toDateString())
            ->count();

        return [
            'cola' => max(1, $abiertas + ($incluirPropia ? 1 : 0)),
            'personal' => $personal,
            'finde' => $ahora->dayOfWeekIso >= 6,
            'bloque' => $this->bloque($ahora->hour),
        ];
    }

    private function bloque(int $hora): int
    {
        $cortes = (array) config('ia.eta.bloques_horarios', [7, 10, 13, 16]);
        $bloque = (int) ($cortes[0] ?? 7);

        foreach ($cortes as $corte) {
            if ($hora >= (int) $corte) {
                $bloque = (int) $corte;
            }
        }

        return $bloque;
    }

    /**
     * @param  array<int, int|string>  $servicioIds
     */
    private function precioServicios(array $servicioIds): float
    {
        if ($servicioIds === []) {
            return 0.0;
        }

        return (float) Servicio::query()
            ->whereIn('id', $servicioIds)
            ->where('activo', true)
            ->sum('precio');
    }

    /**
     * @param  array<int, int>  $grupos
     * @param  array<int, float>  $y
     * @return array<int, float>
     */
    private function mediasPorTipo(array $grupos, array $y): array
    {
        $sumas = [];
        $conteos = [];

        foreach ($grupos as $i => $grupo) {
            $sumas[$grupo] = ($sumas[$grupo] ?? 0.0) + $y[$i];
            $conteos[$grupo] = ($conteos[$grupo] ?? 0) + 1;
        }

        $medias = [];
        foreach ($sumas as $grupo => $suma) {
            $medias[$grupo] = $suma / $conteos[$grupo];
        }

        return $medias;
    }

    private function redondear(int $minutos): int
    {
        return (int) (round($minutos / 5) * 5);
    }
}
