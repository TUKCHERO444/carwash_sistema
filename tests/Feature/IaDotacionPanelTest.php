<?php

namespace Tests\Feature;

use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\Dto\PronosticoDia;
use App\Services\IA\PronosticoDemandaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Sección de dotación en el panel de pronóstico.
 */
class IaDotacionPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'ver-ia', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('ver-ia');
    }

    public function test_panel_muestra_la_dotacion_con_permiso(): void
    {
        $this->mockPronostico();
        Trabajador::factory()->create(['nombre' => 'Zoe Qa Nombre', 'estado' => true]);

        $response = $this->actingAs($this->user)->get('/ia/pronostico');

        $response->assertOk()
            ->assertSee('Dotación recomendada')
            ->assertSee('Trabajadores sugeridos')
            ->assertSee('Acierto de la recomendación')
            ->assertSee('Provisional')
            ->assertSee('Faltante máximo')
            ->assertDontSee('Zoe Qa Nombre');
    }

    public function test_panel_sin_permiso_es_rechazado(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/ia/pronostico')
            ->assertForbidden();
    }

    public function test_datos_incluye_la_dotacion(): void
    {
        $this->mockPronostico();

        $response = $this->actingAs($this->user)->getJson('/ia/pronostico/datos');

        $response->assertOk()
            ->assertJsonCount(7, 'dotacion')
            ->assertJsonPath('dotacion.0.recomendado', 2)
            ->assertJsonPath('salud_dotacion.estado', 'Provisional')
            ->assertJsonStructure(['dotacion', 'historico_dotacion', 'salud_dotacion']);
    }

    public function test_panel_avisa_si_la_ia_esta_desactivada(): void
    {
        config(['ia.activo' => false]);

        $response = $this->actingAs($this->user)->get('/ia/pronostico');

        $response->assertOk()
            ->assertSee('El módulo de IA está desactivado temporalmente');
    }

    private function mockPronostico(): void
    {
        $inicio = CarbonImmutable::today()->addDay();
        $dias = [];

        for ($i = 0; $i < 7; $i++) {
            $fecha = $inicio->addDays($i);
            $dias[] = new PronosticoDia(
                fecha: $fecha->toDateString(),
                diaSemana: ucfirst($fecha->locale('es')->isoFormat('dddd')),
                atenciones: 18.0,
                minimo: 14.0,
                maximo: 22.0,
                personal: 2,
                feriado: false,
            );
        }

        $this->mock(PronosticoDemandaService::class, function (MockInterface $mock) use ($dias) {
            $mock->shouldReceive('pronostico')->andReturn([
                'dias' => $dias,
                'metodo' => 'Holt-Winters',
                'metricas' => null,
                'parametros' => [],
                'serie' => ['fechas' => [], 'valores' => []],
            ]);
        });
    }
}
