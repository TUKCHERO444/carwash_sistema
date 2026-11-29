<?php

namespace Tests\Feature\Reportes;

use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use App\Services\Reportes\ReporteKardexService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReporteKardexTest extends TestCase
{
    use RefreshDatabase;

    private ReporteKardexService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ReporteKardexService::class);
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

    public function test_agregado_entradas_salidas_y_saldo_neto(): void
    {
        $producto = Producto::factory()->create(['stock' => 7]);

        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'fuente' => 'inventario',
            'cantidad' => 10,
            'stock_antes' => 0,
            'stock_despues' => 10,
            'origen_id' => 1,
            'usuario_id' => $this->admin->id,
            'fecha_movimiento' => now()->startOfDay(),
        ]);
        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'venta',
            'cantidad' => 3,
            'stock_antes' => 10,
            'stock_despues' => 7,
            'origen_id' => 1,
            'usuario_id' => $this->admin->id,
            'fecha_movimiento' => now()->startOfDay(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $agregado = $this->service->agregado($desde, $hasta);
        $fila = $agregado[0];

        $this->assertSame($producto->nombre, $fila['producto']);
        $this->assertSame(10, $fila['entradas']);
        $this->assertSame(3, $fila['salidas']);
        $this->assertSame(7, $fila['saldo_neto']);
        $this->assertSame(7, $fila['stock_actual']);
    }

    public function test_filtro_por_tipo(): void
    {
        $producto = Producto::factory()->create(['stock' => 10]);

        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'fuente' => 'inventario',
            'cantidad' => 10,
            'stock_antes' => 0,
            'stock_despues' => 10,
            'origen_id' => 1,
            'usuario_id' => $this->admin->id,
            'fecha_movimiento' => now()->startOfDay(),
        ]);
        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => 'salida',
            'fuente' => 'venta',
            'cantidad' => 3,
            'stock_antes' => 10,
            'stock_despues' => 7,
            'origen_id' => 1,
            'usuario_id' => $this->admin->id,
            'fecha_movimiento' => now()->startOfDay(),
        ]);

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $soloSalidas = $this->service->agregado($desde, $hasta, ['tipo' => 'salida']);
        $this->assertSame(0, $soloSalidas[0]['entradas']);
        $this->assertSame(3, $soloSalidas[0]['salidas']);
    }

    public function test_ruta_descarga_csv(): void
    {
        $producto = Producto::factory()->create(['stock' => 10]);
        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'fuente' => 'inventario',
            'cantidad' => 10,
            'stock_antes' => 0,
            'stock_despues' => 10,
            'origen_id' => 1,
            'usuario_id' => $this->admin->id,
            'fecha_movimiento' => now()->startOfDay(),
        ]);

        $respuesta = $this->actingAs($this->admin)
            ->get(route('reportes.kardex', ['export' => 'csv', 'desde' => now()->toDateString(), 'hasta' => now()->toDateString()]));

        $respuesta->assertOk();
        $contenido = $respuesta->streamedContent();
        $this->assertStringContainsString('fecha;producto;tipo;fuente;cantidad;stock_antes;stock_despues;usuario', $contenido);
        $this->assertStringContainsString('entrada', $contenido);
    }

    public function test_agregado_paginado_coincide_con_el_agregado_completo(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $producto = Producto::factory()->create(['stock' => 5]);
            MovimientoKardex::create([
                'producto_id' => $producto->id,
                'tipo' => 'entrada',
                'fuente' => 'inventario',
                'cantidad' => $i,
                'stock_antes' => 0,
                'stock_despues' => $i,
                'origen_id' => 1,
                'usuario_id' => $this->admin->id,
                'fecha_movimiento' => now()->startOfDay(),
            ]);
        }

        $desde = CarbonImmutable::today()->startOfDay();
        $hasta = CarbonImmutable::today()->endOfDay();

        $pagina = $this->service->agregadoPaginado($desde, $hasta, [], 10, 'page');
        $this->assertSame(12, $pagina->total());
        $this->assertSame(10, $pagina->count());

        $completo = $this->service->agregado($desde, $hasta);
        $this->assertSame($completo[0]['producto_id'], $pagina->items()[0]['producto_id']);
        $this->assertSame($completo[0]['saldo_neto'], $pagina->items()[0]['saldo_neto']);

        $respuesta = $this->actingAs($this->admin)->getJson(route('reportes.kardex.seccion', [
            'seccion' => 'agregado',
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk()->assertJsonStructure(['html']);
        $html = $respuesta->json('html');
        $this->assertStringContainsString('Movimientos agregados por producto', $html);
        $this->assertStringNotContainsString('Detalle de movimientos', $html);

        $detalle = $this->actingAs($this->admin)->getJson(route('reportes.kardex.seccion', [
            'seccion' => 'detalle',
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));
        $detalle->assertOk()->assertJsonStructure(['html']);
        $this->assertStringContainsString('Detalle de movimientos', $detalle->json('html'));
    }
}
