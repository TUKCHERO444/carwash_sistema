<?php

namespace Tests\Feature\Reportes;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\Reportes\ReporteClientesService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReporteClientesTest extends TestCase
{
    use RefreshDatabase;

    private ReporteClientesService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ReporteClientesService::class);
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

    public function test_gasto_suma_operaciones_de_lavados_y_cambios_confirmados(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create();

        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 50,
        ]);

        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'user_id' => $usuario->id,
            'estado' => 'confirmado',
            'total' => 200,
            'created_at' => now(),
        ]);

        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'user_id' => $usuario->id,
            'estado' => 'pendiente',
            'total' => 999,
            'created_at' => now(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $top = $this->service->topClientes($desde, $hasta);

        $this->assertCount(1, $top);
        $this->assertSame($cliente->nombre_completo, $top->first()['nombre']);
        $this->assertEqualsWithDelta(250, $top->first()['gasto'], 0.01);
        $this->assertSame(2, $top->first()['visitas']);
        $this->assertSame(0, $top->first()['vehiculos']);
    }

    public function test_vehiculos_atendidos_se_desglosa_por_fuentes(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create();

        Vehiculo::create(['placa' => 'AAA001', 'cliente_id' => $cliente->id]);
        Vehiculo::create(['placa' => 'BBB002', 'cliente_id' => $cliente->id]);
        Vehiculo::create(['placa' => 'CCC003', 'cliente_id' => $cliente->id]);
        Vehiculo::create(['placa' => 'DDD004', 'cliente_id' => $cliente->id]);

        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'AAA001',
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 40,
        ]);

        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'BBB002',
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 50,
        ]);
        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'BBB002',
            'user_id' => $usuario->id,
            'estado' => 'confirmado',
            'total' => 60,
            'created_at' => now(),
        ]);

        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'CCC003',
            'user_id' => $usuario->id,
            'estado' => 'confirmado',
            'total' => 70,
            'created_at' => now(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $top = $this->service->topClientes($desde, $hasta);

        $this->assertCount(1, $top);
        $fila = $top->first();
        $this->assertSame(3, $fila['vehiculos']);
        $this->assertSame(2, $fila['lavados']);
        $this->assertSame(2, $fila['cambio_aceite']);
    }

    public function test_vehiculos_solo_lavado_no_desglosa_cambio(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create();

        Vehiculo::create(['placa' => 'AAA001', 'cliente_id' => $cliente->id]);

        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'AAA001',
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 40,
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $top = $this->service->topClientes($desde, $hasta);

        $this->assertCount(1, $top);
        $fila = $top->first();
        $this->assertSame(1, $fila['vehiculos']);
        $this->assertSame(1, $fila['lavados']);
        $this->assertSame(0, $fila['cambio_aceite']);
    }

    public function test_top_vehiculos_combina_fuentes(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create();
        $placa = 'ABC123';

        Vehiculo::create([
            'placa' => $placa,
            'cliente_id' => $cliente->id,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
        ]);

        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $placa,
            'user_id' => $usuario->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 40,
        ]);

        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $placa,
            'user_id' => $usuario->id,
            'estado' => 'confirmado',
            'total' => 160,
            'created_at' => now(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $top = $this->service->topVehiculos($desde, $hasta);

        $this->assertCount(1, $top);
        $this->assertSame($placa, $top->first()['placa']);
        $this->assertEqualsWithDelta(200, $top->first()['ingresos'], 0.01);
        $this->assertSame(2, $top->first()['visitas']);
    }

    public function test_ruta_descarga_csv(): void
    {
        $cliente = Cliente::factory()->create();
        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'fecha' => now()->toDateString(),
            'estado' => 'confirmado',
            'total' => 80,
        ]);

        $respuesta = $this->actingAs($this->admin)
            ->get(route('reportes.clientes', ['export' => 'csv', 'desde' => now()->toDateString(), 'hasta' => now()->toDateString()]));

        $respuesta->assertOk();
        $contenido = $respuesta->streamedContent();
        $this->assertStringContainsString('cliente;gasto;visitas;vehiculos;lavados;cambio_aceite;visitas_por_mes', $contenido);
        $this->assertStringContainsString('80', $contenido);
    }

    public function test_frecuencia_pagina_de_diez_en_diez_y_exportacion_usa_coleccion_completa(): void
    {
        Cliente::factory()->count(12)->create();

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $pagina = $this->service->detalle($desde, $hasta, 10, 'page');
        $this->assertSame(12, $pagina->total());
        $this->assertSame(10, $pagina->count());
        $this->assertSame(2, $pagina->lastPage());

        // Las exportaciones no dependen de la página visible ni del paginador.
        $this->assertCount(12, $this->service->detalleColeccion($desde, $hasta));

        $respuesta = $this->actingAs($this->admin)->getJson(route('reportes.clientes.seccion', [
            'seccion' => 'frecuencia',
            'page' => 2,
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk()->assertJsonStructure(['html']);
        $html = $respuesta->json('html');
        $this->assertStringContainsString('Frecuencia por cliente', $html);
        $this->assertStringContainsString('Mostrando 11–12 de 12', $html);
        $this->assertStringNotContainsString('Top clientes por gasto', $html);
    }
}
