<?php

namespace App\Services\IA;

use App\Models\Asistencia;
use App\Models\CambioAceite;
use App\Models\IaDotacion;
use App\Models\Lavado;
use App\Models\Trabajador;
use App\Services\IA\Dto\DotacionDia;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Recomendación diaria de dotación de trabajadores.
 *
 * Un solo pool: todos los trabajadores rotan entre lavado y cambio de aceite.
 * La recomendación se apoya en el pronóstico de demanda y en la duración real
 * de los tickets; si no hay pronóstico, usa la media del mismo día de la semana.
 *
 * Las promesas son inmutables: la primera recomendación guardada para una fecha
 * es la que se compara después contra la asistencia real.
 */
class DotacionTrabajadoresService
{
    private ?float $duracionMemo = null;

    private ?int $activosMemo = null;

    private ?bool $demoMemo = null;

    public function __construct(
        private readonly PronosticoDemandaService $demanda,
        private readonly CalculoDotacion $calculo,
    ) {}

    /**
     * Promesas de los próximos días, desde mañana.
     *
     * @return Collection<int, IaDotacion>
     */
    public function promesas(int $dias = 7): Collection
    {
        if (! config('ia.activo')) {
            return collect();
        }

        $dias = max(1, min(14, $dias));
        $inicio = CarbonImmutable::today()->addDay();
        $promesas = collect();

        for ($i = 0; $i < $dias; $i++) {
            $promesas->push($this->promesa($inicio->addDays($i)));
        }

        return $promesas;
    }

    /**
     * Promesa de una fecha. Si ya existe, se devuelve sin recalcular.
     */
    public function promesa(CarbonImmutable $fecha): IaDotacion
    {
        $existente = IaDotacion::paraFecha($fecha->toDateString())->first();

        if ($existente !== null) {
            return $existente;
        }

        $dia = $this->calcular($fecha);

        try {
            return IaDotacion::create([
                'fecha' => $fecha->toDateString(),
                'recomendado' => $dia->recomendado,
                'minimo' => $dia->minimo,
                'maximo' => $dia->maximo,
                'origen' => $dia->origen,
                'metodo' => $dia->metodo,
                'atenciones' => $dia->atenciones,
                'duracion_media' => $dia->duracion,
                'demo' => $dia->demo,
                'parametros' => [
                    'capacidad' => round($this->calculo->capacidad(), 2),
                    'margen' => (int) config('ia.personal.margen', 1),
                    'activos' => $this->activos(),
                    'faltante' => $dia->faltante,
                ],
            ]);
        } catch (UniqueConstraintViolationException) {
            // Otra petición guardó la misma fecha entre la comprobación y el
            // insert; se devuelve la promesa existente sin sobrescribirla.
            return IaDotacion::paraFecha($fecha->toDateString())->firstOrFail();
        }
    }

    /**
     * Cálculo de un día sin persistir.
     */
    public function calcular(CarbonImmutable $fecha): DotacionDia
    {
        try {
            $duracion = $this->duracionMedia();
            $pronostico = $this->demanda->pronostico(7);
            $previsto = $this->buscarDia($pronostico['dias'] ?? [], $fecha->toDateString());

            if ($previsto !== null) {
                $atenciones = max(0.0, (float) ($previsto['atenciones'] ?? 0));

                return $this->armar(
                    $fecha,
                    $atenciones,
                    $duracion,
                    $this->calculo->calcular($atenciones, $duracion),
                    'pronóstico',
                    $pronostico['metodo'] ?? null,
                );
            }

            $media = $this->mediaMismoDia($fecha);

            if ($media !== null) {
                return $this->armar(
                    $fecha,
                    $media,
                    $duracion,
                    $this->calculo->calcular($media, $duracion),
                    'media histórica',
                    null,
                );
            }

            return $this->armar(
                $fecha,
                0.0,
                $duracion,
                (int) config('ia.personal.dotacion_base', 2),
                'estimación base',
                null,
            );
        } catch (\Throwable $e) {
            Log::warning('ia.dotacion.fallo', [
                'fecha' => $fecha->toDateString(),
                'error' => $e->getMessage(),
            ]);

            return $this->armar(
                $fecha,
                0.0,
                (float) config('ia.personal.duracion_base', 60),
                (int) config('ia.personal.dotacion_base', 2),
                'estimación base',
                null,
            );
        }
    }

    /**
     * Duración media de los tickets confirmados (p99 recortado).
     */
    public function duracionMedia(): float
    {
        if ($this->duracionMemo !== null) {
            return $this->duracionMemo;
        }

        $clave = 'ia.dotacion.duracion.v1|'.CarbonImmutable::today()->toDateString();

        $this->duracionMemo = (float) Cache::remember(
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

        return $this->duracionMemo;
    }

    /**
     * Trabajadores activos menos la recomendación; nunca negativo.
     */
    public function faltante(int $recomendado): int
    {
        return max(0, $recomendado - $this->activos());
    }

    /**
     * Histórico de promesas vs. asistentes reales.
     *
     * Los días sin asistencia no son válidos para el MAE: pueden ser cierres
     * (0 atenciones) o paneles de asistencia sin llenar (atenciones > 0).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function historico(int $dias = 28): Collection
    {
        $dias = max(1, min(365, $dias));
        $hasta = CarbonImmutable::today()->subDay();
        $desde = $hasta->subDays($dias - 1);

        $promesas = IaDotacion::query()
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->whereDate('fecha', '<=', $hasta->toDateString())
            ->orderByDesc('fecha')
            ->get();

        if ($promesas->isEmpty()) {
            return collect();
        }

        $asistencias = $this->asistenciasPorFecha($desde);
        $atenciones = $this->atencionesPorFecha($desde);

        return $promesas->map(function (IaDotacion $promesa) use ($asistencias, $atenciones) {
            $fecha = $promesa->fecha->toDateString();
            $asistentes = (int) ($asistencias[$fecha] ?? 0);
            $atencionesReales = (int) ($atenciones[$fecha] ?? 0);

            return [
                'fecha' => $fecha,
                'recomendado' => $promesa->recomendado,
                'minimo' => $promesa->minimo,
                'maximo' => $promesa->maximo,
                'asistentes' => $asistentes,
                'atenciones' => $atencionesReales,
                'error' => $asistentes > 0 ? abs($promesa->recomendado - $asistentes) : null,
                'valido' => $asistentes > 0,
                'incompleto' => $asistentes === 0 && $atencionesReales > 0,
                'demo' => $promesa->demo,
            ];
        });
    }

    private function armar(
        CarbonImmutable $fecha,
        float $atenciones,
        float $duracion,
        int $recomendado,
        string $origen,
        ?string $metodo,
    ): DotacionDia {
        $rango = $this->calculo->rango($recomendado);

        return new DotacionDia(
            fecha: $fecha->toDateString(),
            diaSemana: ucfirst($fecha->locale('es')->isoFormat('dddd')),
            atenciones: $atenciones,
            duracion: $duracion,
            recomendado: $recomendado,
            minimo: $rango['minimo'],
            maximo: $rango['maximo'],
            faltante: $this->faltante($recomendado),
            origen: $origen,
            metodo: $metodo,
            demo: $this->hayDemo(),
        );
    }

    /**
     * @param  array<int, mixed>  $dias
     * @return array<string, mixed>|null
     */
    private function buscarDia(array $dias, string $fecha): ?array
    {
        foreach ($dias as $dia) {
            $datos = is_array($dia) ? $dia : $dia->toArray();

            if (($datos['fecha'] ?? null) === $fecha) {
                return $datos;
            }
        }

        return null;
    }

    /**
     * Media de atenciones del mismo día de la semana en las últimas 8 semanas.
     * Solo considera días operativos (con al menos una asistencia).
     */
    private function mediaMismoDia(CarbonImmutable $fecha): ?float
    {
        $desde = CarbonImmutable::today()
            ->subDays((int) config('ia.personal.dias_promedio', 56));

        $atenciones = $this->atencionesPorFecha($desde);
        $asistencias = $this->asistenciasPorFecha($desde);
        $hoy = CarbonImmutable::today();
        $valores = [];

        for ($dia = $desde; $dia->lessThan($hoy); $dia = $dia->addDay()) {
            if ($dia->dayOfWeekIso !== $fecha->dayOfWeekIso) {
                continue;
            }

            $clave = $dia->toDateString();

            // Sin asistencias: no laborable o dato incompleto; no promedia.
            if (($asistencias[$clave] ?? 0) <= 0) {
                continue;
            }

            $valores[] = (float) ($atenciones[$clave] ?? 0);
        }

        if ($valores === []) {
            return null;
        }

        return Estadistica::media($valores);
    }

    /**
     * @return array<string, int>
     */
    private function atencionesPorFecha(CarbonImmutable $desde): array
    {
        $porFecha = [];

        foreach ([Lavado::class, CambioAceite::class] as $modelo) {
            $filas = $modelo::query()
                ->where('estado', 'confirmado')
                ->whereDate('fecha', '>=', $desde->toDateString())
                ->selectRaw('fecha, count(*) as total')
                ->groupBy('fecha')
                ->pluck('total', 'fecha');

            foreach ($filas as $fecha => $total) {
                $clave = $this->fechaTexto($fecha);
                $porFecha[$clave] = ($porFecha[$clave] ?? 0) + (int) $total;
            }
        }

        return $porFecha;
    }

    /**
     * @return array<string, int>
     */
    private function asistenciasPorFecha(CarbonImmutable $desde): array
    {
        $porFecha = [];
        $filas = Asistencia::query()
            ->whereDate('fecha', '>=', $desde->toDateString())
            ->selectRaw('fecha, count(*) as total')
            ->groupBy('fecha')
            ->pluck('total', 'fecha');

        foreach ($filas as $fecha => $total) {
            $porFecha[$this->fechaTexto($fecha)] = (int) $total;
        }

        return $porFecha;
    }

    private function activos(): int
    {
        return $this->activosMemo ??= (int) Trabajador::query()
            ->where('estado', true)
            ->count();
    }

    private function hayDemo(): bool
    {
        if ($this->demoMemo !== null) {
            return $this->demoMemo;
        }

        $desde = CarbonImmutable::today()
            ->subDays((int) config('ia.personal.dias_promedio', 56))
            ->toDateString();

        $this->demoMemo = Lavado::query()
            ->where('eta_origen', 'demo')
            ->whereDate('fecha', '>=', $desde)
            ->exists()
            || CambioAceite::query()
                ->where('eta_origen', 'demo')
                ->whereDate('fecha', '>=', $desde)
                ->exists();

        return $this->demoMemo;
    }

    private function fechaTexto(mixed $fecha): string
    {
        return $fecha instanceof \DateTimeInterface
            ? $fecha->format('Y-m-d')
            : substr((string) $fecha, 0, 10);
    }
}
