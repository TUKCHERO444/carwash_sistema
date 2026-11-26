<?php

namespace Tests\Feature;

use App\Models\IaEntrenamiento;
use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\DatasetEta;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Fase 8: operación del módulo de IA.
 *
 * Comando de reentrenamiento, interruptor general y degradación sin 500.
 */
class IaOperacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ia.demo.dias' => 60,
            'ia.demo.base_diaria' => 8,
            'ia.demo.clientes_minimos' => 40,
            'ia.demo.semilla' => 20261125,
        ]);
    }

    public function test_el_comando_entrena_ambos_modelos(): void
    {
        $this->prepararHistoria();

        $this->artisan('ia:entrenar')
            ->expectsOutputToContain('ETA')
            ->expectsOutputToContain('Demanda')
            ->assertExitCode(0);

        $this->assertTrue(IaEntrenamiento::query()->where('modelo', 'eta')->exists());
        $this->assertTrue(IaEntrenamiento::query()->where('modelo', 'demanda')->exists());
    }

    public function test_el_comando_sin_datos_no_falla(): void
    {
        $this->artisan('ia:entrenar')
            ->expectsOutputToContain('sin datos')
            ->assertExitCode(0);
    }

    public function test_el_comando_se_puede_limitar_a_un_modelo(): void
    {
        $this->prepararHistoria();

        $this->artisan('ia:entrenar', ['--solo' => 'eta'])->assertExitCode(0);

        $this->assertTrue(IaEntrenamiento::query()->where('modelo', 'eta')->exists());
        $this->assertFalse(IaEntrenamiento::query()->where('modelo', 'demanda')->exists());
    }

    public function test_ia_desactivado_no_rompe_la_web(): void
    {
        config(['ia.activo' => false]);

        $this->getJson('/tiempo-estimado')
            ->assertOk()
            ->assertJsonPath('origen', 'estimación base');

        $this->get('/nuestros-servicios')
            ->assertOk()
            ->assertDontSee('id="calcula-tu-tiempo"', false);
    }

    public function test_ia_desactivado_muestra_aviso_en_el_panel(): void
    {
        config(['ia.activo' => false]);
        $usuario = $this->usuarioConPermiso();

        $this->actingAs($usuario)
            ->get('/ia/pronostico')
            ->assertOk()
            ->assertSee('desactivado temporalmente');
    }

    public function test_una_falla_del_modelo_devuelve_estimacion_base(): void
    {
        $this->mock(DatasetEta::class, function (MockInterface $mock) {
            $mock->shouldReceive('construir')->andThrow(new RuntimeException('fallo simulado'));
        });

        $this->getJson('/tiempo-estimado')
            ->assertOk()
            ->assertJsonPath('origen', 'estimación base');
    }

    private function usuarioConPermiso(): User
    {
        Permission::firstOrCreate(['name' => 'ver-ia', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $usuario = User::factory()->create();
        $usuario->givePermissionTo('ver-ia');

        return $usuario->fresh();
    }

    private function prepararHistoria(): void
    {
        User::factory()->create();

        TipoVehiculo::factory()->count(2)->create();
        Servicio::factory()->count(4)->create(['activo' => true]);

        MetodoPago::firstOrCreate(
            ['codigo' => 'efectivo'],
            ['nombre' => 'Efectivo', 'activo' => true, 'es_efectivo' => true, 'orden' => 1]
        );

        Trabajador::factory()->count(6)->create();

        $this->seed(HistorialIaSeeder::class);
    }
}
