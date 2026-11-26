<?php

namespace Tests\Feature\Reportes;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\Reportes\ReporteLavadosService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReporteLavadosTest extends TestCase
{
    use RefreshDatabase;

    private ReporteLavadosService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ReporteLavadosService::class);
        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 8, 20, 12, 0, 0));

        Permission::firstOrCreate(['name' => 'acceso-reportes', 'guard_name' => 'web']);
        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo('acceso-reportes');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function lavadoEn(array $atributos = []): Lavado
    {
        return Lavado::factory()->confirmado()->create(array_merge([
            'fecha' => now()->toDateString(),
            'total' => 100,
        ], $atributos));
    }

    public function test_universo_confirmado_y_desgloses(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create();
        $tipoVehiculo = TipoVehiculo::factory()->create();
        $servicio = Servicio::factory()->create();
        $trabajador = Trabajador::factory()->create();
        $vehiculo = Vehiculo::create([
            'placa' => 'ABC-123',
            'cliente_id' => $cliente->id,
        ]);

        $lavado = $this->lavadoEn([
            'cliente_id' => $cliente->id,
            'tipo_vehiculo_id' => $tipoVehiculo->id,
            'vehiculo_id' => $vehiculo->placa,
            'user_id' => $usuario->id,
            'total' => 120,
        ]);
        $lavado->servicios()->attach($servicio->id);
        $lavado->trabajadores()->attach($trabajador->id);

        // Pendiente en rango → fuera del universo
        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'tipo_vehiculo_id' => $tipoVehiculo->id,
            'vehiculo_id' => $vehiculo->placa,
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'pendiente',
            'total' => 999,
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $kpis = $this->service->kpis($desde, $hasta);
        $this->assertSame(1, $kpis['operaciones']);
        $this->assertEqualsWithDelta(120, $kpis['total'], 0.01);

        $porVehiculo = $this->service->porVehiculo($desde, $hasta);
        $this->assertSame($vehiculo->placa, $porVehiculo[0]['placa']);

        $porServicio = $this->service->porServicio($desde, $hasta);
        $this->assertSame($servicio->nombre, $porServicio[0]['nombre']);

        $porTrabajador = $this->service->porTrabajador($desde, $hasta);
        $this->assertSame($trabajador->nombre_completo, $porTrabajador[0]['nombre']);
    }

    public function test_filtro_por_trabajador_via_pivot(): void
    {
        $trabajadorA = Trabajador::factory()->create();
        $trabajadorB = Trabajador::factory()->create();

        $lavadoA = $this->lavadoEn(['total' => 50]);
        $lavadoA->trabajadores()->attach($trabajadorA->id);

        $lavadoB = $this->lavadoEn(['total' => 500]);
        $lavadoB->trabajadores()->attach($trabajadorB->id);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $kpis = $this->service->kpis($desde, $hasta, ['trabajador_id' => $trabajadorA->id]);
        $this->assertSame(1, $kpis['operaciones']);
        $this->assertEqualsWithDelta(50, $kpis['total'], 0.01);
    }

    public function test_ruta_descarga_csv(): void
    {
        $this->lavadoEn(['total' => 30]);

        $respuesta = $this->actingAs($this->admin)
            ->get(route('reportes.lavados', ['export' => 'csv', 'desde' => now()->toDateString(), 'hasta' => now()->toDateString()]));

        $respuesta->assertOk();
        $contenido = $respuesta->streamedContent();
        $this->assertStringContainsString('id;fecha;cliente;placa;vehiculo;servicios;total;estado', $contenido);
        $this->assertStringContainsString('30', $contenido);
    }

    /**
     * Crea $cantidad lavados confirmados con placas distintas para probar
     * la paginación por sección (10 filas por página).
     */
    private function lavadosConPlacasDistintas(int $cantidad): void
    {
        for ($i = 1; $i <= $cantidad; $i++) {
            $cliente = Cliente::factory()->create();
            $vehiculo = Vehiculo::create([
                'placa' => 'ABC-10'.$i,
                'cliente_id' => $cliente->id,
            ]);

            $this->lavadoEn([
                'cliente_id' => $cliente->id,
                'vehiculo_id' => $vehiculo->placa,
                'tipo_vehiculo_id' => TipoVehiculo::factory()->create()->id,
                'total' => 10,
            ]);
        }
    }

    public function test_secciones_paginan_de_diez_en_diez(): void
    {
        $this->lavadosConPlacasDistintas(12);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $vehiculos = $this->service->porVehiculoPaginado($desde, $hasta, [], 10, 'pagina_vehiculo');
        $this->assertSame(10, $vehiculos->count());
        $this->assertSame(12, $vehiculos->total());
        $this->assertSame('pagina_vehiculo', $vehiculos->getPageName());
        $this->assertIsArray($vehiculos->items()[0]);

        $detalle = $this->service->detalle($desde, $hasta, [], 10, 'pagina_detalle');
        $this->assertSame(10, $detalle->count());
        $this->assertSame(12, $detalle->total());
        $this->assertSame('pagina_detalle', $detalle->getPageName());
    }

    public function test_endpoint_devuelve_solo_la_seccion_solicitada(): void
    {
        $this->lavadosConPlacasDistintas(12);

        $respuesta = $this->actingAs($this->admin)->getJson(route('reportes.lavados.seccion', [
            'seccion' => 'vehiculo',
            'page' => 2,
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk()->assertJsonStructure(['html']);

        $html = $respuesta->json('html');
        $this->assertStringContainsString('Por vehículo', $html);
        $this->assertStringContainsString('data-pagina="1"', $html);
        $this->assertStringNotContainsString('Por servicio', $html);
        $this->assertStringNotContainsString('Por trabajador', $html);
    }

    public function test_detalle_muestra_el_tipo_de_vehiculo_del_ticket(): void
    {
        $tipo = TipoVehiculo::factory()->create(['nombre' => 'Pickup Doble Cabina']);
        $this->lavadoEn(['tipo_vehiculo_id' => $tipo->id]);

        $respuesta = $this->actingAs($this->admin)->getJson(route('reportes.lavados.seccion', [
            'seccion' => 'detalle',
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk();
        $html = $respuesta->json('html');
        $this->assertStringContainsString('Pickup Doble Cabina', $html);
        $this->assertStringContainsString('Detalle', $html);
    }

    public function test_endpoint_de_seccion_requiere_permiso(): void
    {
        $ruta = route('reportes.lavados.seccion', ['seccion' => 'detalle']);

        $this->get($ruta)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get($ruta)->assertRedirect(route('dashboard'));
    }
}
