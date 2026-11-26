<?php

namespace App\Console\Commands;

use App\Services\IA\Dto\MetricasModelo;
use App\Services\IA\PronosticoDemandaService;
use App\Services\IA\TiempoCambioAceiteService;
use App\Services\IA\TiempoEstimadoService;
use Illuminate\Console\Command;

/**
 * Reentrenamiento por lote de los dos modelos de IA operativa.
 *
 * Se puede programar (03:00) o ejecutar a mano antes de una demo:
 *   php artisan ia:entrenar
 *   php artisan ia:entrenar --solo=eta
 *   php artisan ia:entrenar --solo=demanda
 */
class EntrenarIaCommand extends Command
{
    protected $signature = 'ia:entrenar
                            {--solo= : Entrena solo un modelo: eta, cambio o demanda}';

    protected $description = 'Reentrena los modelos de IA operativa (lavados, cambios y demanda)';

    public function handle(
        TiempoEstimadoService $tiempo,
        TiempoCambioAceiteService $cambio,
        PronosticoDemandaService $demanda
    ): int {
        if (! config('ia.activo')) {
            $this->warn('Módulo IA desactivado (IA_ACTIVO=false). No se entrenó nada.');

            return self::SUCCESS;
        }

        $solo = $this->option('solo');

        if ($solo !== null && ! in_array($solo, ['eta', 'cambio', 'demanda'], true)) {
            $this->error('Opción --solo inválida. Usa "eta", "cambio" o "demanda".');

            return self::FAILURE;
        }

        $inicio = microtime(true);

        if ($solo === null || $solo === 'eta') {
            $this->reportar('ETA (lavados)', $tiempo->entrenarYGuardar());
        }

        if ($solo === null || $solo === 'cambio') {
            $this->reportar('ETA (cambios de aceite)', $cambio->entrenarYGuardar());
        }

        if ($solo === null || $solo === 'demanda') {
            $this->reportar('Demanda', $demanda->entrenarYGuardar());
        }

        $this->newLine();
        $this->info(sprintf('Reentrenamiento terminado en %.2f s.', microtime(true) - $inicio));

        return self::SUCCESS;
    }

    private function reportar(string $nombre, ?MetricasModelo $metricas): void
    {
        if ($metricas === null) {
            $this->line("{$nombre}: sin datos suficientes; no se generó modelo.");

            return;
        }

        $this->line(sprintf(
            '%s: n=%d, MAE=%.2f, MAPE=%.2f %%, mejora vs baseline=%.1f %%.',
            $nombre,
            $metricas->n,
            $metricas->mae,
            $metricas->mape,
            $metricas->mejora * 100,
        ));
    }
}
