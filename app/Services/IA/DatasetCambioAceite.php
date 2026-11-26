<?php

namespace App\Services\IA;

use App\Models\Asistencia;
use App\Models\CambioAceite;
use Illuminate\Support\Collection;

/**
 * Dataset del modelo de tiempo de cambios de aceite.
 *
 * El ticket de cambio no pregunta tipo de vehículo: pide productos (aceite,
 * filtros). Las features son, por tanto, el número de productos, el total,
 * el bloque horario, la cola, el personal y el fin de semana.
 */
class DatasetCambioAceite
{
    public function __construct(
        private readonly ?float $percentilRecorte = null,
    ) {}

    /**
     * @return array{
     *   x: array<int, array<int, float>>,
     *   y: array<int, float>,
     *   columnas: array<int, string>,
     *   fechas: array<int, string>,
     *   bloques: array<int, int>
     * }
     */
    public function construir(): array
    {
        $cambios = CambioAceite::query()
            ->where('estado', 'confirmado')
            ->whereNotNull('tiempo_atencion_minutos')
            ->where('tiempo_atencion_minutos', '>', 0)
            ->withCount(['productos', 'trabajadores'])
            ->orderBy('atencion_inicio_at')
            ->orderBy('id')
            ->get();

        if ($cambios->isEmpty()) {
            return [
                'x' => [],
                'y' => [],
                'columnas' => [],
                'fechas' => [],
                'bloques' => [],
            ];
        }

        $cola = $this->calcularCola($cambios);

        $personal = Asistencia::query()
            ->selectRaw('fecha, count(*) as total')
            ->groupBy('fecha')
            ->pluck('total', 'fecha')
            ->all();

        $corte = Estadistica::percentil(
            $cambios->pluck('tiempo_atencion_minutos')->map(fn ($valor) => (float) $valor)->all(),
            $this->percentilRecorte ?? (float) config('ia.cambio.percentil_recorte', 0.99)
        );

        $bloques = $cambios
            ->map(fn (CambioAceite $cambio) => $this->bloque($this->hora($cambio)))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $columnas = ['n_productos', 'total'];

        foreach (array_slice($bloques, 1) as $bloque) {
            $columnas[] = 'bloque_'.$bloque;
        }

        $columnas[] = 'cola';
        $columnas[] = 'personal';
        $columnas[] = 'trabajadores_asignados';
        $columnas[] = 'carga_por_trabajador';
        $columnas[] = 'finde';

        $x = [];
        $y = [];
        $fechas = [];

        foreach ($cambios as $cambio) {
            $minutos = (float) $cambio->tiempo_atencion_minutos;

            if ($minutos > $corte) {
                continue;
            }

            $fecha = $this->fechaTexto($cambio);
            $bloqueActual = $this->bloque($this->hora($cambio));

            $fila = [(float) $cambio->productos_count, (float) $cambio->total];

            foreach (array_slice($bloques, 1) as $categoria) {
                $fila[] = $bloqueActual === (int) $categoria ? 1.0 : 0.0;
            }

            $fila[] = (float) ($cola[$cambio->id] ?? 1);
            $fila[] = (float) ($personal[$fecha] ?? 0);
            $fila[] = (float) max(1, (int) ($cambio->trabajadores_count ?? 1));
            $fila[] = (float) ($cola[$cambio->id] ?? 1) / max(1, (int) ($personal[$fecha] ?? 0));
            $fila[] = (float) ($cambio->fecha?->dayOfWeekIso >= 6 ? 1 : 0);

            $x[] = $fila;
            $y[] = $minutos;
            $fechas[] = $fecha;
        }

        return [
            'x' => $x,
            'y' => $y,
            'columnas' => $columnas,
            'fechas' => $fechas,
            'bloques' => array_map('intval', $bloques),
        ];
    }

    /**
     * @param  Collection<int, CambioAceite>  $cambios
     * @return array<int, int>
     */
    private function calcularCola(Collection $cambios): array
    {
        $eventos = [];

        foreach ($cambios as $cambio) {
            $inicio = $cambio->atencion_inicio_at?->getTimestamp()
                ?? strtotime((string) $cambio->fecha);

            $fin = $cambio->atencion_fin_at?->getTimestamp()
                ?? $inicio + ((int) $cambio->tiempo_atencion_minutos * 60);

            $eventos[] = [$inicio, 1, $cambio->id];
            $eventos[] = [$fin, -1, $cambio->id];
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

    private function hora(CambioAceite $cambio): int
    {
        return (int) ($cambio->atencion_inicio_at?->hour ?? 0);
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

    private function fechaTexto(CambioAceite $cambio): string
    {
        $fecha = $cambio->fecha;

        return $fecha instanceof \DateTimeInterface
            ? $fecha->format('Y-m-d')
            : substr((string) $fecha, 0, 10);
    }
}
