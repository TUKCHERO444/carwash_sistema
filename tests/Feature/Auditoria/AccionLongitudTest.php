<?php

namespace Tests\Feature\Auditoria;

use App\Services\Sitio\SitioDefaults;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Las acciones de auditoría compuestas del editor del sitio deben caber en
 * `registros_auditoria.accion` (varchar(150) desde la migración 2026_11_30_000003).
 */
class AccionLongitudTest extends TestCase
{
    public function test_las_acciones_de_publicacion_caben_en_la_columna(): void
    {
        $limite = 150;

        foreach (SitioDefaults::PAGINAS as $nombre) {
            $this->assertLessThanOrEqual(
                $limite,
                mb_strlen('publicó la página '.$nombre),
                "La acción para la página «{$nombre}» no cabe en la columna."
            );
        }

        foreach (['identidad', 'contacto', 'horario'] as $clave) {
            $this->assertLessThanOrEqual(
                $limite,
                mb_strlen('publicó los ajustes de '.$clave),
                "La acción para el ajuste «{$clave}» no cabe en la columna."
            );
        }
    }

    public function test_la_columna_admite_al_menos_150_caracteres(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('La longitud de varchar solo se puede inspeccionar en MySQL.');
        }

        $columna = DB::selectOne("SHOW COLUMNS FROM registros_auditoria LIKE 'accion'");

        $this->assertNotNull($columna);
        $this->assertStringContainsString('150', (string) $columna->Type);
    }
}
