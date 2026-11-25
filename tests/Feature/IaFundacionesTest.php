<?php

namespace Tests\Feature;

use App\Models\IaEntrenamiento;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Fase 0 del módulo de IA operativa: fundaciones verificables.
 *
 * Cubre configuración, telemetría, permiso, rutas y el contrato del endpoint
 * público en su estado de degradación (estimación base).
 */
class IaFundacionesTest extends TestCase
{
    use RefreshDatabase;

    public function test_configuracion_del_modulo_existe(): void
    {
        $this->assertTrue((bool) config('ia.activo'));
        $this->assertSame(1.0, config('ia.eta.lambda'));
        $this->assertSame(7, (int) config('ia.demanda.horizonte'));
        $this->assertSame(0.75, (float) config('ia.demanda.utilizacion'));
        $this->assertNotEmpty(config('ia.demanda.feriados'));
    }

    public function test_tabla_de_entrenamientos_existe_y_castea_parametros(): void
    {
        $this->assertTrue(Schema::hasTable('ia_entrenamientos'));

        $registro = IaEntrenamiento::create([
            'modelo' => 'eta',
            'ejecutado_at' => now(),
            'n_muestras' => 120,
            'mae' => 6.5,
            'rmse' => 8.1,
            'r2' => 0.42,
            'mape' => 18.2,
            'mejora_baseline' => 0.55,
            'parametros' => ['lambda' => 1.0, 'beta' => [5.5, 8.0]],
            'version_hash' => str_repeat('a', 64),
        ]);

        $this->assertSame('eta', $registro->fresh()->modelo);
        $this->assertIsArray($registro->fresh()->parametros);
        $this->assertSame(120, $registro->fresh()->n_muestras);
        $this->assertSame('eta', IaEntrenamiento::ultimo('eta')?->modelo);
    }

    public function test_endpoint_publico_devuelve_estimacion_base_sin_datos(): void
    {
        $response = $this->getJson('/tiempo-estimado');

        $response->assertOk();

        $datos = $response->json();

        // Contrato exacto: cinco claves, sin datos personales.
        $this->assertSame(
            ['minutos_estimados', 'rango', 'origen', 'n_muestra', 'actualizado_at'],
            array_keys($datos)
        );

        $this->assertSame('estimación base', $datos['origen']);
        $this->assertSame(0, $datos['n_muestra']);
        $this->assertSame(0, $datos['minutos_estimados'] % 5);
        $this->assertGreaterThanOrEqual($datos['rango'][0], $datos['minutos_estimados']);
        $this->assertLessThanOrEqual($datos['rango'][1], $datos['minutos_estimados']);
        $this->assertNotSame('', (string) $datos['actualizado_at']);
    }

    public function test_endpoint_publico_rechaza_servicio_inexistente(): void
    {
        $this->getJson('/tiempo-estimado?servicios[]=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['servicios.0']);
    }

    public function test_endpoint_publico_rechaza_tipo_de_vehiculo_invalido(): void
    {
        $this->getJson('/tiempo-estimado?tipo_vehiculo=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['tipo_vehiculo']);
    }

    public function test_pantalla_de_pronostico_requiere_permiso_ver_ia(): void
    {
        Permission::firstOrCreate(['name' => 'ver-ia', 'guard_name' => 'web']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $usuario = User::factory()->create();

        // Convención del proyecto: HTML redirige al dashboard con error;
        // las peticiones JSON reciben 403.
        $this->actingAs($usuario)
            ->get('/ia/pronostico')
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($usuario)
            ->getJson('/ia/pronostico')
            ->assertForbidden();

        $usuario->givePermissionTo('ver-ia');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($usuario->fresh())
            ->get('/ia/pronostico')
            ->assertOk()
            ->assertSee('Aún no hay datos suficientes para pronosticar');
    }

    public function test_permiso_ver_ia_esta_en_el_seeder(): void
    {
        $this->seed(PermissionSeeder::class);

        $this->assertDatabaseHas('permissions', [
            'name' => 'ver-ia',
            'guard_name' => 'web',
        ]);
    }

    public function test_rutas_del_modulo_resuelven_al_controlador(): void
    {
        $this->assertSame('ia.tiempo-estimado', app('router')->getRoutes()->getByName('ia.tiempo-estimado')?->getName());
        $this->assertSame('ia.pronostico', app('router')->getRoutes()->getByName('ia.pronostico')?->getName());
        $this->assertSame('ia.entrenar', app('router')->getRoutes()->getByName('ia.entrenar')?->getName());
    }
}
