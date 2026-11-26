<?php

namespace App\Services\IA;

use App\Models\Asistencia;
use App\Models\Lavado;
use Illuminate\Support\Collection;

/**
 * Construye el dataset del modelo de tiempo de atención (ETA).
 *
 * Reglas:
 *  - Solo órdenes confirmadas con tiempo válido.
 *  - La cola se reconstruye históricamente con un barrido de intervalos.
 *  - El personal presente sale de `asistencias` del día (se conoce al
 *    registrar, a diferencia de la asignación de la orden).
 *  - Se recorta el objetivo al percentil configurado (outliers).
 *
 * Todo el cálculo derivado se hace en PHP para que sea portable entre
 * MySQL, SQLite y PostgreSQL.
 */
class DatasetEta
{
    public function __construct(
        private readonly ?float $percentilRecorte = null,
    ) {}

    /**
     * @return array{
     *   x: array<int, array<int, float>>,
     *   y: array<int, float>,
     *   columnas: array<int, string>,
     *   fechas: array<int, string>
     * }
     */
    public function construir(): array
    {
        $lavados = Lavado::query()
            ->where('estado', 'confirmado')
            ->whereNotNull('tiempo_atencion_minutos')
            ->where('tiempo_atencion_minutos', '>', 0)
            ->withCount(['servicios', 'trabajadores'])
            ->orderBy('atencion_inicio_at')
            ->orderBy('id')
            ->get();

        if ($lavados->isEmpty()) {
            return [
                'x' => [],
                'y' => [],
                'columnas' => [],
                'fechas' => [],
                'tipos' => [],
                'bloques' => [],
                'grupos' => [],
                'suciedades' => [],
            ];
        }

        $cola = $this->calcularCola($lavados);

        $personal = Asistencia::query()
            ->selectRaw('fecha, count(*) as total')
            ->groupBy('fecha')
            ->pluck('total', 'fecha')
            ->all();

        $corte = Estadistica::percentil(
            $lavados->pluck('tiempo_atencion_minutos')->map(fn ($valor) => (float) $valor)->all(),
            $this->percentilRecorte ?? (float) config('ia.eta.percentil_recorte', 0.99)
        );

        $tipos = $lavados->pluck('tipo_vehiculo_id')->unique()->sort()->values()->all();
        $bloques = $lavados
            ->map(fn (Lavado $lavado) => $this->bloque($this->hora($lavado)))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $columnas = ['n_servicios', 'precio'];

        foreach (array_slice($tipos, 1) as $tipo) {
            $columnas[] = 'tipo_'.$tipo;
        }

        foreach (array_slice($bloques, 1) as $bloque) {
            $columnas[] = 'bloque_'.$bloque;
        }

        $nivelesSuciedad = array_values((array) config('ia.eta.niveles_suciedad', [
            'limpio', 'normal', 'muy_sucio',
        ]));

        foreach (array_slice($nivelesSuciedad, 1) as $nivel) {
            $columnas[] = 'suciedad_'.$nivel;
        }

        $columnas[] = 'cola';
        $columnas[] = 'personal';
        $columnas[] = 'trabajadores_asignados';
        $columnas[] = 'carga_por_trabajador';
        $columnas[] = 'finde';

        $x = [];
        $y = [];
        $fechas = [];
        $grupos = [];

        foreach ($lavados as $lavado) {
            $minutos = (float) $lavado->tiempo_atencion_minutos;

            if ($minutos > $corte) {
                continue;
            }

            $fecha = $this->fechaTexto($lavado);
            $tipo = (int) $lavado->tipo_vehiculo_id;
            $bloqueActual = $this->bloque($this->hora($lavado));

            $fila = [(float) $lavado->servicios_count, (float) $lavado->precio];

            foreach (array_slice($tipos, 1) as $categoria) {
                $fila[] = $tipo === (int) $categoria ? 1.0 : 0.0;
            }

            foreach (array_slice($bloques, 1) as $categoria) {
                $fila[] = $bloqueActual === (int) $categoria ? 1.0 : 0.0;
            }

            $nivelSuciedad = (string) $lavado->nivel_suciedad;

            if (! in_array($nivelSuciedad, $nivelesSuciedad, true)) {
                $nivelSuciedad = 'normal';
            }

            foreach (array_slice($nivelesSuciedad, 1) as $categoria) {
                $fila[] = $nivelSuciedad === $categoria ? 1.0 : 0.0;
            }

            $fila[] = (float) ($cola[$lavado->id] ?? 1);
            $fila[] = (float) ($personal[$fecha] ?? 0);
            $fila[] = (float) max(1, (int) ($lavado->trabajadores_count ?? 1));
            $fila[] = (float) ($cola[$lavado->id] ?? 1) / max(1, (int) ($personal[$fecha] ?? 0));
            $fila[] = (float) ($lavado->fecha?->dayOfWeekIso >= 6 ? 1 : 0);

            $x[] = $fila;
            $y[] = $minutos;
            $fechas[] = $fecha;
            $grupos[] = $tipo;
        }

        return [
            'x' => $x,
            'y' => $y,
            'columnas' => $columnas,
            'fechas' => $fechas,
            'tipos' => array_map('intval', $tipos),
            'bloques' => array_map('intval', $bloques),
            'grupos' => $grupos,
            'suciedades' => $nivelesSuciedad,
        ];
    }

    /**
     * Órdenes abiertas en el instante de inicio de cada orden.
     *
     * Se procesan los cierres antes que las aperturas del mismo segundo y,
     * entre aperturas simultáneas, se cuenta cada una (la propia incluida).
     *
     * @param  Collection<int, Lavado>  $lavados
     * @return array<int, int>
     */
    private function calcularCola(Collection $lavados): array
    {
        $eventos = [];

        foreach ($lavados as $lavado) {
            $inicio = $lavado->atencion_inicio_at?->getTimestamp()
                ?? strtotime((string) $lavado->fecha);

            $fin = $lavado->atencion_fin_at?->getTimestamp()
                ?? $inicio + ((int) $lavado->tiempo_atencion_minutos * 60);

            $eventos[] = [$inicio, 1, $lavado->id];
            $eventos[] = [$fin, -1, $lavado->id];
        }

        usort($eventos, function (array $a, array $b) {
            return $a[0] <=> $b[0]
                ?: $a[1] <=> $b[1]
                ?: $a[2] <=> $b[2];
        });

        $activos = 0;
        $cola = [];

        foreach ($eventos as [$instante, $tipo, $id]) {
            if ($tipo === -1) {
                $activos = max(0, $activos - 1);
            } else {
                $activos++;
                $cola[$id] = $activos;
            }
        }

        return $cola;
    }

    private function hora(Lavado $lavado): int
    {
        return (int) ($lavado->atencion_inicio_at?->hour ?? 0);
    }

    /**
     * Bloque horario (corte inferior de la configuración).
     */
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

    private function fechaTexto(Lavado $lavado): string
    {
        $fecha = $lavado->fecha;

        return $fecha instanceof \DateTimeInterface
            ? $fecha->format('Y-m-d')
            : (string) $fecha;
    }
}
