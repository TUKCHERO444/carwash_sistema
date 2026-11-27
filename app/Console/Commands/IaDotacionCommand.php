<?php

namespace App\Console\Commands;

use App\Models\IaDotacion;
use App\Services\IA\DotacionTrabajadoresService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/**
 * Snapshot diario de la dotación recomendada.
 *
 * Guarda las promesas de los próximos días; es idempotente y no sobrescribe
 * las existentes. Se programa a las 06:00.
 */
class IaDotacionCommand extends Command
{
    protected $signature = 'ia:dotacion
                            {--dias=7 : Días a generar (1-14)}
                            {--reemplazar : Recalcula las promesas de hoy en adelante}';

    protected $description = 'Guarda la recomendación diaria de dotación de trabajadores';

    public function handle(DotacionTrabajadoresService $servicio): int
    {
        if (! config('ia.activo')) {
            $this->warn('Módulo IA desactivado (IA_ACTIVO=false). No se generó dotación.');

            return self::SUCCESS;
        }

        $dias = max(1, min(14, (int) $this->option('dias')));

        if ($this->option('reemplazar')) {
            $borradas = IaDotacion::query()
                ->whereDate('fecha', '>=', CarbonImmutable::today()->toDateString())
                ->delete();

            $this->line("Promesas futuras eliminadas: {$borradas}.");
        }

        $promesas = $servicio->promesas($dias);
        $nuevas = $promesas
            ->filter(fn (IaDotacion $promesa) => $promesa->wasRecentlyCreated)
            ->count();

        $inicio = CarbonImmutable::today()->addDay();
        $fin = $inicio->addDays($dias - 1);

        $this->info(sprintf(
            'Dotación: %d días (%s a %s), %d nuevas.',
            $dias,
            $inicio->toDateString(),
            $fin->toDateString(),
            $nuevas,
        ));

        return self::SUCCESS;
    }
}
