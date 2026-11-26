<?php

namespace Database\Seeders;

use App\Models\Servicio;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Catálogo de servicios adicionales del carwash. El `precio` de cada uno
     * se suma al precio base del tipo de vehículo al registrar un lavado.
     * El `orden` respeta el orden de atención comercial del negocio.
     */
    public function run(): void
    {
        $servicios = [
            ['nombre' => 'Cambio de Líquido de Frenos',                'precio' => 10.00],
            ['nombre' => 'Encerado de Carrocería',                      'precio' => 20.00],
            ['nombre' => 'Limpieza de Motor con Agua',                  'precio' => 5.00],
            ['nombre' => 'Limpieza de Motor a Vapor',                   'precio' => 15.00],
            ['nombre' => 'Limpieza de Motor con Ácido Desengrasante',   'precio' => 25.00],
            ['nombre' => 'Detallado de Interior',                       'precio' => 10.00],
            ['nombre' => 'Lavado de Tapicería por Succión',             'precio' => 80.00],
            ['nombre' => 'Lavado de Tapicería a Vapor',                 'precio' => 70.00],
            ['nombre' => 'Hidratación de Cueros y Plásticos',           'precio' => 15.00],
            ['nombre' => 'Lavado de Techo',                             'precio' => 80.00],
            ['nombre' => 'Descontaminación Férrica',                    'precio' => 15.00],
            ['nombre' => 'Limpieza y Lubricación de Cadena',            'precio' => 10.00],
            ['nombre' => 'Cambio de Plumillas y Limpiaparabrisas',      'precio' => 5.00],
            ['nombre' => 'Lavado de Salón',                             'precio' => 250.00],
            [
                'nombre' => 'Pulido de Faros',
                'descripcion' => 'Precio por faro',
                'precio' => 15.00,
                'por_unidad' => true,
            ],
        ];

        foreach ($servicios as $indice => $servicio) {
            $data = [
                'precio' => $servicio['precio'],
                'por_unidad' => $servicio['por_unidad'] ?? false,
                'activo' => true,
                'orden' => $indice + 1,
            ];

            if (isset($servicio['descripcion'])) {
                $data['descripcion'] = $servicio['descripcion'];
            }

            // updateOrCreate para que un re-seed corrija precios/orden ya
            // existentes sin duplicar filas.
            Servicio::updateOrCreate(['nombre' => $servicio['nombre']], $data);
        }
    }
}
