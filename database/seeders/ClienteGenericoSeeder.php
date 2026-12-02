<?php

namespace Database\Seeders;

use App\Models\Cliente;
use Illuminate\Database\Seeder;

/**
 * Garantiza el cliente genérico para ventas sin DNI.
 *
 * Es idempotente y no sobrescribe el nombre si el cliente ya existe.
 */
class ClienteGenericoSeeder extends Seeder
{
    public function run(): void
    {
        Cliente::firstOrCreate(
            ['dni' => Cliente::DNI_GENERICO],
            ['nombre' => 'Cliente genérico'],
        );
    }
}
