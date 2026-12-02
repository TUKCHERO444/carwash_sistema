<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\IaEntrenamiento;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\IA\PronosticoDemandaService;
use Carbon\CarbonImmutable;
use Database\Seeders\HistorialIaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Fase 6: pronóstico de demanda (Motor B).
 */
class IaPronosticoTest extends TestCase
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

    public function test_sin_datos_muestra_estado_vacio(): void
    {
        $usuario = $this->usuarioConPermiso();

        $this->actingAs($usuario)
            ->get('/ia/pronostico')
            ->assertOk()
            ->assertSee('Salud del modelo')
            ->assertSee('Aún no hay tickets con estimación guardada', false)
            ->assertSee('Aún no hay datos suficientes');
    }

    public function test_muestra_siete_dias_y_el_endpoint_json(): void
    {
        $this->prepararHistoria();
        $usuario = $this->usuarioConPermiso();

        $this->actingAs($usuario)
            ->get('/ia/pronostico')
            ->assertOk()
            ->assertSee('IA operativa')
            ->assertSee('Salud del modelo')
            ->assertSee('trabajadores');

        $datos = $this->actingAs($usuario)
            ->getJson('/ia/pronostico/datos')
            ->assertOk()
            ->json();

        $this->assertCount(7, $datos['dias']);
        $this->assertContains($datos['metodo'], ['Holt-Winters', 'naive estacional', 'media móvil']);
        $this->assertArrayHasKey('salud_eta', $datos);
        $this->assertArrayHasKey('salud_cambio', $datos);

        foreach ($datos['dias'] as $dia) {
            $this->assertGreaterThanOrEqual(0, $dia['atenciones']);
            $this->assertGreaterThanOrEqual($dia['minimo'], $dia['atenciones']);
            $this->assertLessThanOrEqual($dia['maximo'], $dia['atenciones']);
            $this->assertGreaterThanOrEqual(0, $dia['personal']);
        }
    }

    public function test_persiste_metricas_y_el_hash_es_reproducible(): void
    {
        // Fecha fija: el viaje de 61 minutos no debe cruzar la medianoche
        // (cambiaría la ventana de la serie y, con ella, el hash).
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 8, 20, 12, 0, 0));

        try {
            $this->prepararHistoria();

            $servicio = app(PronosticoDemandaService::class);

            $primera = $servicio->entrenarYGuardar();
            $this->travel(61)->minutes();
            $segunda = $servicio->entrenarYGuardar();

            $this->assertNotNull($primera);
            $this->assertNotNull($segunda);
            $this->assertSame($primera->hash, $segunda->hash);
            $this->assertSame(64, strlen($primera->hash));
            $this->assertSame(2, IaEntrenamiento::query()->where('modelo', 'demanda')->count());
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_con_poca_historia_usa_media_movil(): void
    {
        config(['ia.demo.dias' => 20]);

        $this->prepararHistoria();

        $datos = app(PronosticoDemandaService::class)->pronostico(7);

        $this->assertCount(7, $datos['dias']);
        $this->assertSame('media móvil', $datos['metodo']);
    }

    public function test_la_serie_rellena_ceros_y_excluye_el_dia_en_curso(): void
    {
        $usuario = User::factory()->create();
        $tipo = TipoVehiculo::factory()->create();
        $cliente = Cliente::factory()->create();

        $hoy = now();
        $fechas = [$hoy->copy()->subDays(3), $hoy->copy()->subDay(), $hoy];

        foreach ($fechas as $fecha) {
            Lavado::create([
                'cliente_id' => $cliente->id,
                'vehiculo_id' => null,
                'tipo_vehiculo_id' => $tipo->id,
                'fecha' => $fecha->toDateString(),
                'estado' => 'confirmado',
                'precio' => 50,
                'total' => 50,
                'user_id' => $usuario->id,
                'atencion_inicio_at' => $fecha->copy()->setTime(10, 0),
            ]);
        }

        $serie = app(PronosticoDemandaService::class)->serie();

        $this->assertSame([
            $hoy->copy()->subDays(3)->toDateString(),
            $hoy->copy()->subDays(2)->toDateString(),
            $hoy->copy()->subDay()->toDateString(),
        ], $serie['fechas']);

        $this->assertSame([1.0, 0.0, 1.0], $serie['valores']);
        $this->assertNotContains($hoy->toDateString(), $serie['fechas']);
    }

    public function test_el_dashboard_muestra_la_tarjeta_con_permiso_y_datos(): void
    {
        $this->prepararHistoria();
        $usuario = $this->usuarioConPermiso();

        $this->actingAs($usuario)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Pronóstico 7 días')
            ->assertSee('lavadores');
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
