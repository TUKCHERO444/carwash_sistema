<?php

namespace Database\Seeders;

use App\Models\Trabajador;
use Database\Seeders\Concerns\UsaFotosCatalogo;
use Illuminate\Database\Seeder;

class TrabajadorSeeder extends Seeder
{
    use UsaFotosCatalogo;

    /**
     * Run the database seeds.
     *
     * Roster fijo de 10 trabajadores (8 activos, 2 inactivos). Al ser
     * determinista, el manifiesto de fotos puede asociarse por DNI y
     * `migrate:fresh --seed` recupera los retratos sin llamar a Internet.
     */
    public function run(): void
    {
        $trabajadores = [
            ['dni' => '43470684', 'nombre' => 'Isaac', 'apellido_paterno' => 'Muro', 'apellido_materno' => 'Palacios', 'estado' => true],
            ['dni' => '90081578', 'nombre' => 'Emmanuel', 'apellido_paterno' => 'Carrero', 'apellido_materno' => 'Alcala', 'estado' => true],
            ['dni' => '97905477', 'nombre' => 'Juan Diego', 'apellido_paterno' => 'Feliciano', 'apellido_materno' => 'Orozco', 'estado' => true],
            ['dni' => '45637935', 'nombre' => 'Isabella', 'apellido_paterno' => 'Guardado', 'apellido_materno' => 'Cervantes', 'estado' => true],
            ['dni' => '08175344', 'nombre' => 'Miranda', 'apellido_paterno' => 'Castillo', 'apellido_materno' => 'Cano', 'estado' => true],
            ['dni' => '12988956', 'nombre' => 'Nicole', 'apellido_paterno' => 'Alejandro', 'apellido_materno' => 'Mercado', 'estado' => true],
            ['dni' => '31099966', 'nombre' => 'Amanda', 'apellido_paterno' => 'Fernández', 'apellido_materno' => 'Cedillo', 'estado' => true],
            ['dni' => '02497103', 'nombre' => 'Antonia', 'apellido_paterno' => 'Holguín', 'apellido_materno' => 'Prado', 'estado' => true],
            ['dni' => '20941833', 'nombre' => 'Zoe', 'apellido_paterno' => 'Morales', 'apellido_materno' => 'Bétancourt', 'estado' => false],
            ['dni' => '04635539', 'nombre' => 'María Paula', 'apellido_paterno' => 'Fonseca', 'apellido_materno' => 'Carvajal', 'estado' => false],
        ];

        foreach ($trabajadores as $data) {
            $datos = [
                'nombre' => $data['nombre'],
                'apellido_paterno' => $data['apellido_paterno'],
                'apellido_materno' => $data['apellido_materno'],
                'estado' => $data['estado'],
                'pago_diario' => 50,
            ];

            $foto = $this->fotoTrabajador($data['dni']);
            if ($foto !== null) {
                $datos['foto'] = $foto;
            }

            Trabajador::updateOrCreate(['dni' => $data['dni']], $datos);
        }
    }
}
