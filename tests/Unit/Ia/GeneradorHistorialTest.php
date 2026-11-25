<?php

namespace Tests\Unit\Ia;

use App\Services\IA\Demo\GeneradorHistorial;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Fase 1: generador de historia sintética.
 *
 * Verifica el determinismo y las invariantes del plan (sin tocar la BD).
 */
class GeneradorHistorialTest extends TestCase
{
    public function test_es_determinista_con_la_misma_semilla_y_catalogo(): void
    {
        $primera = (new GeneradorHistorial(30, 5, 20261125))->generar($this->catalogo());
        $segunda = (new GeneradorHistorial(30, 5, 20261125))->generar($this->catalogo());

        $this->assertNotEmpty($primera);
        $this->assertSame($primera, $segunda);
    }

    public function test_una_semilla_distinta_produce_otra_historia(): void
    {
        $primera = (new GeneradorHistorial(10, 4, 1))->generar($this->catalogo());
        $segunda = (new GeneradorHistorial(10, 4, 2))->generar($this->catalogo());

        $this->assertNotSame($primera, $segunda);
    }

    public function test_las_ordenes_respetan_las_invariantes_del_dominio(): void
    {
        $generador = new GeneradorHistorial(20, 6, 99);
        $ordenes = $generador->generar($this->catalogo());
        $inicio = $generador->fechaInicio();
        $manana = CarbonImmutable::today();

        $this->assertNotEmpty($ordenes);

        foreach ($ordenes as $orden) {
            $inicioAtencion = CarbonImmutable::parse($orden['inicio']);
            $finAtencion = CarbonImmutable::parse($orden['fin']);

            $this->assertGreaterThanOrEqual(15, $orden['minutos']);
            $this->assertLessThanOrEqual(180, $orden['minutos']);
            $this->assertTrue($finAtencion->greaterThan($inicioAtencion));
            $this->assertSame(
                (int) $inicioAtencion->diffInMinutes($finAtencion),
                $orden['minutos']
            );

            $this->assertGreaterThanOrEqual(1, count($orden['servicios']));
            $this->assertLessThanOrEqual(4, count($orden['servicios']));
            $this->assertSame(
                count($orden['servicios']),
                count(array_unique($orden['servicios']))
            );

            $this->assertGreaterThanOrEqual(15.0, $orden['precio']);
            $this->assertLessThanOrEqual($orden['precio'], $orden['total']);
            $this->assertGreaterThanOrEqual(1, $orden['cola']);

            $fecha = CarbonImmutable::parse($orden['fecha']);
            $this->assertTrue($fecha->greaterThanOrEqualTo($inicio));
            $this->assertTrue($fecha->lessThan($manana));
        }
    }

    public function test_rechaza_un_catalogo_vacio(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new GeneradorHistorial(5, 3))->generar([
            'clientes' => [],
            'servicios' => [],
            'tipos' => [],
            'usuarios' => [],
        ]);
    }

    public function test_plan_de_asistencias_es_determinista_y_sin_duplicados_por_dia(): void
    {
        $generador = new GeneradorHistorial(10, 4, 7);

        $primera = $generador->planAsistencias([1, 2, 3, 4, 5, 6]);
        $segunda = $generador->planAsistencias([6, 5, 4, 3, 2, 1]);

        $this->assertSame($primera, $segunda);
        $this->assertCount(39, $primera); // 3,4,5 repetido en 10 días

        $porFecha = [];
        foreach ($primera as $fila) {
            $porFecha[$fila['fecha']][] = $fila['trabajador_id'];
        }

        foreach ($porFecha as $trabajadores) {
            $this->assertSame(count($trabajadores), count(array_unique($trabajadores)));
        }
    }

    /**
     * @return array{
     *   clientes: array<int, array{id: int, vehiculos: array<int, string>}>,
     *   servicios: array<int, array{id: int, precio: float}>,
     *   tipos: array<int, array{id: int, precio: float}>,
     *   usuarios: array<int, int>
     * }
     */
    private function catalogo(): array
    {
        $clientes = [];
        for ($i = 1; $i <= 10; $i++) {
            $clientes[] = [
                'id' => $i,
                'vehiculos' => ['ABC-10'.$i],
            ];
        }

        $servicios = [];
        for ($i = 1; $i <= 6; $i++) {
            $servicios[] = [
                'id' => $i,
                'precio' => 40.0 + $i * 15,
            ];
        }

        return [
            'clientes' => $clientes,
            'servicios' => $servicios,
            'tipos' => [
                ['id' => 1, 'precio' => 30.0],
                ['id' => 2, 'precio' => 45.0],
            ],
            'usuarios' => [1, 2],
        ];
    }
}
