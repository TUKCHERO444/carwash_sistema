<?php

namespace Tests\Feature\Asistencia;

use App\Models\Asistencia;
use App\Models\Trabajador;
use App\Services\AsistenciaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature: asistencia-trabajadores-lavados-cambio-aceite
 * Requisito 1: fuente única de asistentes.
 */
class TrabajadoresAsistentesTest extends TestCase
{
    use RefreshDatabase;

    private function servicio(): AsistenciaService
    {
        return app(AsistenciaService::class);
    }

    public function test_devuelve_solo_activos_con_marca_de_hoy(): void
    {
        $activo = Trabajador::factory()->create(['nombre' => 'Activo']);
        $sinMarca = Trabajador::factory()->create(['nombre' => 'SinMarca']);

        Asistencia::factory()->create(['trabajador_id' => $activo->id]);

        $resultado = $this->servicio()->trabajadoresAsistentes();

        $this->assertSame([$activo->id], $resultado->pluck('id')->all());
        $this->assertFalse($resultado->contains('id', $sinMarca->id));
    }

    public function test_excluye_inactivos_aunque_tengan_marca(): void
    {
        $inactivo = Trabajador::factory()->create(['nombre' => 'Inactivo', 'estado' => false]);

        Asistencia::factory()->create(['trabajador_id' => $inactivo->id]);

        $this->assertTrue($this->servicio()->trabajadoresAsistentes()->isEmpty());
        $this->assertSame([], $this->servicio()->idsAsistentes());
    }

    public function test_excluye_marcas_de_otra_fecha(): void
    {
        $ayer = Trabajador::factory()->create(['nombre' => 'Ayer']);
        $hoy = Trabajador::factory()->create(['nombre' => 'Hoy']);

        Asistencia::factory()->create([
            'trabajador_id' => $ayer->id,
            'fecha' => now()->subDay()->toDateString(),
        ]);
        Asistencia::factory()->create(['trabajador_id' => $hoy->id]);

        $this->assertSame([$hoy->id], $this->servicio()->idsAsistentes());
    }

    public function test_ordena_por_hora_de_entrada_y_nombre(): void
    {
        $zulu = Trabajador::factory()->create(['nombre' => 'Zulu']);
        $beta = Trabajador::factory()->create(['nombre' => 'Beta']);
        $alfa = Trabajador::factory()->create(['nombre' => 'Alfa']);

        Asistencia::factory()->create(['trabajador_id' => $zulu->id, 'hora_entrada' => '09:00']);
        Asistencia::factory()->create(['trabajador_id' => $beta->id, 'hora_entrada' => '08:00']);
        Asistencia::factory()->create(['trabajador_id' => $alfa->id, 'hora_entrada' => '08:00']);

        $this->assertSame(
            [$alfa->id, $beta->id, $zulu->id],
            $this->servicio()->trabajadoresAsistentes()->pluck('id')->all()
        );
    }

    public function test_devuelve_coleccion_vacia_sin_marcas(): void
    {
        Trabajador::factory()->create(['nombre' => 'SinMarca']);

        $this->assertTrue($this->servicio()->trabajadoresAsistentes()->isEmpty());
    }

    public function test_acepta_una_fecha_explicita(): void
    {
        $manana = now()->addDay()->toDateString();
        $trabajador = Trabajador::factory()->create(['nombre' => 'Manana']);

        Asistencia::factory()->create([
            'trabajador_id' => $trabajador->id,
            'fecha' => $manana,
        ]);

        $this->assertSame([$trabajador->id], $this->servicio()->idsAsistentes($manana));
        $this->assertSame([], $this->servicio()->idsAsistentes());
    }
}
