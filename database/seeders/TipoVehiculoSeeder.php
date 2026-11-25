<?php

namespace Database\Seeders;

use App\Models\TipoVehiculo;
use App\Services\DataNormalizer;
use Illuminate\Database\Seeder;

class TipoVehiculoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * El campo `precio` es el precio base de lavado (en soles), NO el valor
     * del vehículo: el tipo de vehículo funciona como catálogo de precios que
     * LavadoController suma al de los servicios. Se calcula por tamaño y
     * carrocería: superficie y altura de la carrocería, número de filas o
     * plazas y dificultad de acceso (tolva, techo alto, capota). Todos los
     * valores quedan dentro del rango operativo de S/ 10 a S/ 50.
     *
     * Las descripciones siguen el estándar alfanumérico (letras, números y
     * espacios; sin símbolos) definido por la validación de TipoVehiculoController.
     */
    public function run(): void
    {
        $normalizer = app(DataNormalizer::class);

        // Ordenados de menor a mayor tamaño/carrocería (y por lo tanto precio).
        $tipos = [
            [
                'nombre' => 'Moto Lineal',
                'descripcion' => 'Mototaxi lineal de una plaza y carrocería pequeña lavado básico de menor tamaño',
                'precio' => 10.00,
            ],
            [
                'nombre' => 'Hatchback',
                'descripcion' => 'Auto compacto de 3 6 a 4 0 metros con dos filas de asientos y carrocería corta',
                'precio' => 20.00,
            ],
            [
                'nombre' => 'Sedan Compacto',
                'descripcion' => 'Sedan de 4 puertas de 4 2 a 4 5 metros con carrocería baja de superficie media',
                'precio' => 20.00,
            ],
            [
                'nombre' => 'Crossover',
                'descripcion' => 'Crossover urbano de 4 3 a 4 6 metros con altura intermedia entre auto y SUV',
                'precio' => 25.00,
            ],
            [
                'nombre' => 'Sedan Medio',
                'descripcion' => 'Sedan de 4 5 a 4 8 metros con más superficie y volumen que un compacto',
                'precio' => 25.00,
            ],
            [
                'nombre' => 'Station Wagon',
                'descripcion' => 'Familiar de carrocería alargada hasta 4 8 metros con área trasera de carga',
                'precio' => 25.00,
            ],
            [
                'nombre' => 'Coupe Deportivo',
                'descripcion' => 'Coupe de 2 puertas de 4 4 metros con carrocería baja curvas y superficies amplias',
                'precio' => 30.00,
            ],
            [
                'nombre' => 'Sedan Ejecutivo',
                'descripcion' => 'Sedan ejecutivo de 4 9 a 5 1 metros con carrocería amplia y acabados premium',
                'precio' => 30.00,
            ],
            [
                'nombre' => 'SUV Compacta',
                'descripcion' => 'SUV de 4 2 a 4 5 metros más alta que un auto con mayor superficie frontal',
                'precio' => 30.00,
            ],
            [
                'nombre' => 'Convertible',
                'descripcion' => 'Descapotable de 2 puertas con capota y superficies delicadas que exigen más cuidado',
                'precio' => 35.00,
            ],
            [
                'nombre' => 'Pickup Simple',
                'descripcion' => 'Pickup de cabina simple de 5 metros con tolva y zonas de difícil acceso',
                'precio' => 35.00,
            ],
            [
                'nombre' => 'SUV Mediana',
                'descripcion' => 'SUV de 4 6 a 4 8 metros con 5 pasajeros y mayor superficie lateral y frontal',
                'precio' => 35.00,
            ],
            [
                'nombre' => 'Minivan',
                'descripcion' => 'Monovolumen familiar de 7 pasajeros y 4 8 metros con carrocería alta y amplia',
                'precio' => 40.00,
            ],
            [
                'nombre' => 'Pickup Doble Cabina',
                'descripcion' => 'Pickup de doble cabina de 5 2 a 5 4 metros con tolva y mayor altura de carrocería',
                'precio' => 45.00,
            ],
            [
                'nombre' => 'SUV Grande',
                'descripcion' => 'SUV grande de 7 pasajeros y 5 metros con carrocería alta y superficie máxima',
                'precio' => 45.00,
            ],
            [
                'nombre' => 'Van Comercial',
                'descripcion' => 'Furgoneta comercial de carga de 5 4 metros con techo alto y superficie extensa',
                'precio' => 50.00,
            ],
        ];

        foreach ($tipos as $tipo) {
            $tipo['nombre'] = $normalizer->normalizarAlfanumerico($tipo['nombre']);
            $tipo['descripcion'] = $normalizer->normalizarAlfanumerico($tipo['descripcion']);

            // updateOrCreate para que un re-seed corrija los precios legados
            // (valores de vehículo) que ya existan en la base de datos.
            TipoVehiculo::updateOrCreate(
                ['nombre' => $tipo['nombre']],
                ['descripcion' => $tipo['descripcion'], 'precio' => $tipo['precio']]
            );
        }
    }
}
