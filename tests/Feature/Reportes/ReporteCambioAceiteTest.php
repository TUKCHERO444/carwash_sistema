<?php

namespace Tests\Feature\Reportes;

use App\Models\CambioAceite;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\Reportes\ReporteCambioAceiteService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReporteCambioAceiteTest extends TestCase
{
    use RefreshDatabase;

    private ReporteCambioAceiteService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ReporteCambioAceiteService::class);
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

    public function test_universo_confirmado_y_desgloses(): void
    {
        $usuario = User::factory()->create();
        $trabajador = Trabajador::factory()->create();
        $aceite = Producto::factory()->create(['nombre' => 'Aceite 5W30']);
        $filtro = Producto::factory()->create(['nombre' => 'Filtro A']);

        $cambio = CambioAceite::factory()->create([
            'user_id' => $usuario->id,
            'estado' => 'confirmado',
            'total' => 120,
            'created_at' => now(),
        ]);
        $cambio->trabajadores()->sync([$trabajador->id]);
        $cambio->productos()->attach($aceite->id, ['cantidad' => 2, 'precio' => 50, 'total' => 100]);
        $cambio->productos()->attach($filtro->id, ['cantidad' => 1, 'precio' => 20, 'total' => 20]);

        CambioAceite::factory()->create([
            'user_id' => $usuario->id,
            'estado' => 'pendiente',
            'total' => 999,
            'created_at' => now(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $kpis = $this->service->kpis($desde, $hasta);
        $this->assertSame(1, $kpis['operaciones']);
        $this->assertEqualsWithDelta(120, $kpis['total'], 0.01);

        $porProducto = $this->service->porProducto($desde, $hasta);
        $this->assertSame('Aceite 5W30', $porProducto[0]['nombre']);
        $this->assertSame(2, $porProducto[0]['cantidad']);

        $porTrabajador = $this->service->porTrabajador($desde, $hasta);
        $this->assertSame($trabajador->nombre_completo, $porTrabajador[0]['nombre']);
    }

    public function test_filtro_por_producto_via_pivot(): void
    {
        $aceiteA = Producto::factory()->create(['nombre' => 'Aceite A']);
        $aceiteB = Producto::factory()->create(['nombre' => 'Aceite B']);

        $cambioA = CambioAceite::factory()->create(['estado' => 'confirmado', 'total' => 50, 'created_at' => now()]);
        $cambioA->productos()->attach($aceiteA->id, ['cantidad' => 1, 'precio' => 50, 'total' => 50]);

        $cambioB = CambioAceite::factory()->create(['estado' => 'confirmado', 'total' => 500, 'created_at' => now()]);
        $cambioB->productos()->attach($aceiteB->id, ['cantidad' => 1, 'precio' => 500, 'total' => 500]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $kpis = $this->service->kpis($desde, $hasta, ['producto_id' => $aceiteA->id]);
        $this->assertSame(1, $kpis['operaciones']);
        $this->assertEqualsWithDelta(50, $kpis['total'], 0.01);
    }

    public function test_ruta_descarga_csv(): void
    {
        $cambio = CambioAceite::factory()->create(['estado' => 'confirmado', 'total' => 90, 'created_at' => now()]);
        $cambio->productos()->attach(Producto::factory()->create()->id, ['cantidad' => 1, 'precio' => 90, 'total' => 90]);

        $respuesta = $this->actingAs($this->admin)
            ->get(route('reportes.cambioAceite', ['export' => 'csv', 'desde' => now()->toDateString(), 'hasta' => now()->toDateString()]));

        $respuesta->assertOk();
        $contenido = $respuesta->streamedContent();
        $this->assertStringContainsString('id;fecha;cliente;placa;trabajadores;productos;total;estado', $contenido);
        $this->assertStringContainsString('90', $contenido);
    }

    public function test_agregados_paginados_de_diez_en_diez_y_endpoint(): void
    {
        $cambio = CambioAceite::factory()->create(['estado' => 'confirmado', 'total' => 120, 'created_at' => now()]);

        for ($i = 1; $i <= 12; $i++) {
            $cambio->productos()->attach(
                Producto::factory()->create()->id,
                ['cantidad' => 1, 'precio' => 10, 'total' => 10]
            );
            $cambio->trabajadores()->attach(Trabajador::factory()->create()->id);
        }

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $productos = $this->service->porProductoPaginado($desde, $hasta, [], 10, 'page');
        $this->assertSame(12, $productos->total());
        $this->assertSame(10, $productos->count());

        $trabajadores = $this->service->porTrabajadorPaginado($desde, $hasta, [], 10, 'page');
        $this->assertSame(13, $trabajadores->total()); // 12 adjuntos + el que crea la factory
        $this->assertSame(10, $trabajadores->count());

        // Exportaciones: las versiones sin paginar siguen devolviendo todo.
        $this->assertCount(12, $this->service->porProducto($desde, $hasta));
        $this->assertCount(13, $this->service->porTrabajador($desde, $hasta));

        $respuesta = $this->actingAs($this->admin)->getJson(route('reportes.cambioAceite.seccion', [
            'seccion' => 'productos',
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk()->assertJsonStructure(['html']);
        $html = $respuesta->json('html');
        $this->assertStringContainsString('Por producto', $html);
        $this->assertStringNotContainsString('Por trabajador', $html);

        $detalle = $this->actingAs($this->admin)->getJson(route('reportes.cambioAceite.seccion', [
            'seccion' => 'detalle',
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));
        $detalle->assertOk()->assertJsonStructure(['html']);
        $this->assertStringContainsString('Detalle', $detalle->json('html'));
    }
}
