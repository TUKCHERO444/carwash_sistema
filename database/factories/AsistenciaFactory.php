<?php

namespace Database\Factories;

use App\Models\Asistencia;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asistencia>
 */
class AsistenciaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trabajador_id' => Trabajador::factory(),
            'fecha' => now()->toDateString(),
            'hora_entrada' => '08:00',
        ];
    }
}
