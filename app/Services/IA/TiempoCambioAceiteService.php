<?php

namespace App\Services\IA;

use App\Models\Asistencia;
use App\Models\CambioAceite;
use App\Models\IaEntrenamiento;
use App\Services\IA\Dto\EstimacionTiempo;
use App\Services\IA\Dto\MetricasModelo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Estimación del tiempo de atención de un cambio de aceite.
 *
 * Modelo propio (no reutiliza el de lavados): el ticket usa productos, no
 * servicios, y la distribución de duración es distinta. Comparte el núcleo
 * matemático (ridge, métricas, fallback, caché y telemetría).
 */
class TiempoCambioAceiteService
{
    private const CACHE_KEY = 'ia.eta_cambio.modelo.v2';

    public function __construct(
        private readonly DatasetCambioAceite $dataset,
        private readonly RegresionLineal $regresion,
    ) {}

    public function estimar(
        int $cantidadProductos,
        float $total,
        ?CarbonImmutable $ahora = null,
        int $trabajadoresAsignados = 1
    ): EstimacionTiempo {
        $ahora ??= CarbonImmutable::now();

        if (! config('ia.activo')) {
            return $this->tablaBase($cantidadProductos, $ahora);
        }

        try {
            $bundle = $this->obtenerModelo();
            $contexto = $this->contexto($ahora, incluirPropia: true);

            return $this->estimarCon(
                $bundle,
                $contexto,
                $cantidadProductos,
                $total,
                max(1, $trabajadoresAsignados),
                $ahora,
            );
        } catch (\Throwable $e) {
            Log::warning('ia.cambio.fallo', ['error' => $e->getMessage()]);

            return $this->tablaBase($cantidadProductos, $ahora);
        }
    }

    /**
     * @param  Collection<int, CambioAceite>  $cambios
     * @return array<int, EstimacionTiempo>
     */
    public function estimarLote(Collection $cambios, ?CarbonImmutable $ahora = null): array
    {
        $ahora ??= CarbonImmutable::now();
        $resultado = [];

        if (! config('ia.activo')) {
            foreach ($cambios as $cambio) {
                $resultado[$cambio->id] = $this->tablaBase(
                    (int) ($cambio->productos_count ?? 0),
                    $ahora
                );
            }

            return $resultado;
        }

        try {
            $bundle = $this->obtenerModelo();
            $contexto = $this->contexto($ahora, incluirPropia: false);
        } catch (\Throwable $e) {
            Log::warning('ia.cambio.lote.fallo', ['error' => $e->getMessage()]);
            $bundle = null;
            $contexto = [];
        }

        foreach ($cambios as $cambio) {
            $cantidad = (int) ($cambio->productos_count ?? 0);

            try {
                $resultado[$cambio->id] = $bundle === null
                    ? $this->tablaBase($cantidad, $ahora)
                    : $this->estimarCon(
                        $bundle,
                        $contexto,
                        $cantidad,
                        (float) $cambio->total,
                        max(1, (int) ($cambio->trabajadores_count ?? 1)),
                        $ahora,
                    );
            } catch (\Throwable $e) {
                Log::warning('ia.cambio.lote.item.fallo', ['id' => $cambio->id, 'error' => $e->getMessage()]);
                $resultado[$cambio->id] = $this->tablaBase($cantidad, $ahora);
            }
        }

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerModelo(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            (int) config('ia.cambio.cache_segundos', 600),
            fn () => $this->construirModelo(),
        );
    }

    public function entrenarYGuardar(): ?MetricasModelo
    {
        if (! config('ia.activo')) {
            return null;
        }

        Cache::forget(self::CACHE_KEY);

        return $this->obtenerModelo()['metricas'] ?? null;
    }

    public function estrategia(int $n, float $mejora): string
    {
        $minimoModelo = (int) config('ia.cambio.min_muestras_modelo', 150);
        $minimoLimitado = (int) config('ia.cambio.min_muestras_limitado', 40);
        $minimoMedia = (int) config('ia.cambio.min_muestras_media', 15);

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
        $minimoMedia = (int) config('ia.cambio.min_muestras_media', 15);

        if ($n < $minimoMedia) {
            return $this->bundleBase($n, $ahora);
        }

        $corte = max(1, min($n - 1, (int) floor($n * 0.8)));

        $xTrain = array_slice($dataset['x'], 0, $corte);
        $yTrain = array_slice($dataset['y'], 0, $corte);
        $xTest = array_slice($dataset['x'], $corte);
        $yTest = array_slice($dataset['y'], $corte);

        $modelo = $this->regresion->entrenar(
            $xTrain,
            $yTrain,
            (float) config('ia.cambio.lambda', 1.0),
            (array) config('ia.cambio.restricciones_signo', []),
            $dataset['columnas'],
        );

        $metricasTest = $this->regresion->evaluar($modelo, $xTest, $yTest);
        $mediaGlobal = Estadistica::media($yTrain);
        $prediccionGlobal = array_fill(0, count($yTest), $mediaGlobal);
        $maeGlobal = Estadistica::mae($yTest, $prediccionGlobal);

        $mejora = $maeGlobal > 0 ? 1 - $metricasTest['mae'] / $maeGlobal : 0.0;
        $estrategia = $this->estrategia($n, $mejora);

        $erroresModelo = $this->regresion->erroresAbsolutos($modelo, $xTest, $yTest);
        $erroresBase = [];

        foreach ($yTest as $real) {
            $erroresBase[] = abs($real - $mediaGlobal);
        }

        $bootstrap = $this->regresion->bootstrapMejora(
            $erroresModelo,
            $erroresBase,
            (int) config('ia.demanda.semilla_bootstrap', 20261125),
        );

        $parametros = [
            'lambda' => (float) config('ia.cambio.lambda', 1.0),
            'beta' => $modelo['beta'],
            'beta0' => $modelo['beta0'],
            'se' => $modelo['se'],
            'columnas' => $dataset['columnas'],
            'bloques' => $dataset['bloques'],
            'sigma' => sqrt(max(0.0, (float) $modelo['sigma2'])),
            'n_train' => $corte,
            'n_test' => $n - $corte,
            'baseline' => ['global' => $mediaGlobal],
            'bootstrap' => $bootstrap,
            'metricas_test' => $metricasTest,
            'estrategia' => $estrategia,
        ];

        $hash = hash('sha256', json_encode([
            'dataset' => $dataset,
            'parametros' => $parametros,
        ]));

        $ultimo = IaEntrenamiento::ultimo('eta_cambio');
        $registrar = $ultimo === null
            || $ultimo->version_hash !== $hash
            || $ultimo->ejecutado_at->lessThan($ahora->subHour());

        if ($registrar) {
            IaEntrenamiento::create([
                'modelo' => 'eta_cambio',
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
                modelo: 'eta_cambio',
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
            'parametros' => ['baseline' => ['global' => null]],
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
        int $cantidadProductos,
        float $total,
        int $trabajadoresAsignados,
        CarbonImmutable $ahora
    ): EstimacionTiempo {
        $estrategia = (string) $bundle['estrategia'];

        if ($estrategia === 'estimación base' || $bundle['modelo'] === null) {
            return $this->tablaBase($cantidadProductos, $ahora);
        }

        if ($estrategia === 'media histórica') {
            $base = $bundle['parametros']['baseline']['global']
                ?? config('ia.cambio.tabla_base.default', 50);
            $punto = (float) $base + 8 * max(0, $cantidadProductos);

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
            $cantidadProductos,
            $total,
            max(1, $trabajadoresAsignados),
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
     * @param  array<string, mixed>  $parametros
     * @param  array<string, mixed>  $contexto
     * @return array<int, float>
     */
    private function vector(
        array $parametros,
        array $contexto,
        int $cantidadProductos,
        float $total,
        int $trabajadoresAsignados
    ): array {
        $vector = [(float) $cantidadProductos, $total];

        $bloques = (array) ($parametros['bloques'] ?? []);

        foreach (array_slice($bloques, 1) as $categoria) {
            $vector[] = ((int) $contexto['bloque']) === (int) $categoria ? 1.0 : 0.0;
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

    private function tablaBase(int $cantidadProductos, CarbonImmutable $ahora): EstimacionTiempo
    {
        $tabla = (array) config('ia.cambio.tabla_base', []);
        $base = (float) ($tabla['default'] ?? 50);
        $punto = $base + 8 * max(0, $cantidadProductos);

        return $this->formatear($punto, 0.20 * max(10.0, $punto), 'estimación base', 0, $ahora);
    }

    /**
     * @return array{cola: int, personal: int, finde: bool, bloque: int}
     */
    private function contexto(CarbonImmutable $ahora, bool $incluirPropia): array
    {
        $abiertas = (int) CambioAceite::query()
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

    private function redondear(int $minutos): int
    {
        return (int) (round($minutos / 5) * 5);
    }
}
