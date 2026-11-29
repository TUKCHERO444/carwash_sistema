<?php

namespace Database\Seeders;

use App\Models\Servicio;
use App\Services\DataNormalizer;
use Database\Seeders\Concerns\UsaFotosCatalogo;
use Illuminate\Database\Seeder;

class ServicioSeeder extends Seeder
{
    use UsaFotosCatalogo;

    /**
     * Run the database seeds.
     *
     * Catálogo de servicios adicionales del carwash. El `precio` de cada uno
     * se suma al precio base del tipo de vehículo al registrar un lavado.
     * El `orden` respeta el orden de atención comercial del negocio.
     *
     * Las descripciones son el texto comercial que se muestra en la web
     * pública (`inicio`, `busqueda`, ficha del servicio) y en el contexto del
     * chatbot, por eso explican el beneficio para el cliente y no repiten el
     * nombre. Siguen el estándar alfanumérico de ServicioController y
     * DataNormalizer (letras, números y espacios; sin símbolos) y no superan
     * los 100 caracteres de la columna.
     */
    public function run(): void
    {
        $normalizer = app(DataNormalizer::class);

        $servicios = [
            [
                'nombre' => 'Cambio de Líquido de Frenos',
                'descripcion' => 'Renueva el líquido de frenos y mejora la respuesta del pedal para frenar con seguridad',
                'precio' => 10.00,
            ],
            [
                'nombre' => 'Encerado de Carrocería',
                'descripcion' => 'Aplica cera protectora que aporta brillo y protege la pintura del sol y la lluvia',
                'precio' => 20.00,
            ],
            [
                'nombre' => 'Limpieza de Motor con Agua',
                'descripcion' => 'Lavado del motor con agua a presión para retirar polvo grasa y suciedad acumulada',
                'precio' => 5.00,
            ],
            [
                'nombre' => 'Limpieza de Motor a Vapor',
                'descripcion' => 'Limpieza del motor con vapor que desengrasa a fondo sin dañar piezas ni cables',
                'precio' => 15.00,
            ],
            [
                'nombre' => 'Limpieza de Motor con Ácido Desengrasante',
                'descripcion' => 'Desengrase profundo del motor con ácido que disuelve grasa y sarro adherido',
                'precio' => 25.00,
            ],
            [
                'nombre' => 'Detallado de Interior',
                'descripcion' => 'Limpieza detallada de asientos tablero y alfombras con aspirado y brillo final',
                'precio' => 10.00,
            ],
            [
                'nombre' => 'Lavado de Tapicería por Succión',
                'descripcion' => 'Lavado de tapices con succión que extrae manchas y olores del interior del auto',
                'precio' => 80.00,
            ],
            [
                'nombre' => 'Lavado de Tapicería a Vapor',
                'descripcion' => 'Limpieza de tapices con vapor que desinfecta y elimina manchas sin exceso de agua',
                'precio' => 70.00,
            ],
            [
                'nombre' => 'Hidratación de Cueros y Plásticos',
                'descripcion' => 'Hidrata y protege cueros y plásticos interiores para evitar rajaduras y opacidad',
                'precio' => 15.00,
            ],
            [
                'nombre' => 'Lavado de Techo',
                'descripcion' => 'Limpieza especializada del techo para retirar polvo manchas y residuos adheridos',
                'precio' => 80.00,
            ],
            [
                'nombre' => 'Descontaminación Férrica',
                'descripcion' => 'Retira partículas de óxido y contaminantes férricos adheridos a la pintura',
                'precio' => 15.00,
            ],
            [
                'nombre' => 'Limpieza y Lubricación de Cadena',
                'descripcion' => 'Limpia y lubrica la cadena del vehículo para un andar suave y sin ruidos',
                'precio' => 10.00,
            ],
            [
                'nombre' => 'Cambio de Plumillas y Limpiaparabrisas',
                'descripcion' => 'Reemplazo de plumillas gastadas para limpiar el parabrisas sin dejar marcas',
                'precio' => 5.00,
            ],
            [
                'nombre' => 'Lavado de Salón',
                'descripcion' => 'Limpieza integral del salón que renueva tapices alfombras y techo del vehículo',
                'precio' => 250.00,
            ],
            [
                'nombre' => 'Pulido de Faros',
                'descripcion' => 'Pulido por faro que devuelve la transparencia y mejora la visibilidad nocturna',
                'precio' => 15.00,
                'por_unidad' => true,
            ],
        ];

        foreach ($servicios as $indice => $servicio) {
            $data = [
                'descripcion' => $normalizer->normalizarAlfanumerico($servicio['descripcion']),
                'precio' => $servicio['precio'],
                'por_unidad' => $servicio['por_unidad'] ?? false,
                'activo' => true,
                'orden' => $indice + 1,
            ];

            // URL de Cloudinary desde el manifiesto versionado; si no existe,
            // se conserva la imagen actual (o null en un fresh).
            $imagen = $this->imagenServicio($servicio['nombre']);
            if ($imagen !== null) {
                $data['imagen'] = $imagen;
            }

            // updateOrCreate para que un re-seed corrija precios/orden/
            // descripción ya existentes sin duplicar filas.
            Servicio::updateOrCreate(['nombre' => $servicio['nombre']], $data);
        }
    }
}
