<?php

namespace Tests\Concerns;

use App\Models\Asistencia;
use App\Models\Trabajador;

/**
 * Helper para las pruebas que envían `trabajadores_ids` a los endpoints de
 * lavados y cambios de aceite: la regla exige asistencia del día operativo.
 */
trait RegistraAsistencia
{
    protected function marcarAsistenciaHoy(Trabajador ...$trabajadores): void
    {
        foreach ($trabajadores as $trabajador) {
            Asistencia::factory()->create([
                'trabajador_id' => $trabajador->id,
                'fecha' => now()->toDateString(),
            ]);
        }
    }
}
