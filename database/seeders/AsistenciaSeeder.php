<?php

namespace Database\Seeders;

use App\Models\Asistencia;
use App\Models\Trabajador;
use Illuminate\Database\Seeder;

class AsistenciaSeeder extends Seeder
{
    /**
     * Marca la asistencia de hoy para todos los trabajadores activos.
     * Idempotente: usa updateOrCreate por la clave única (fecha, trabajador_id).
     */
    public function run(): void
    {
        $fecha = now()->toDateString();

        Trabajador::where('estado', true)->each(function (Trabajador $trabajador) use ($fecha) {
            Asistencia::updateOrCreate(
                ['fecha' => $fecha, 'trabajador_id' => $trabajador->id],
                ['hora_entrada' => '08:00']
            );
        });
    }
}
