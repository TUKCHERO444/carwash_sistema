<?php

namespace Tests\Feature;

use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de ventas.
 *
 * Feature: filtros-busqueda-listados
 */
class VentaFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');
        $this->actingAs($this->user);
    }

    public function test_listado_muestra_filtros_y_ventas(): void
    {
        $venta = $this->venta(['correlativo' => 'VTA-0001']);

        $this->get(route('ventas.index'))
            ->assertOk()
            ->assertSee('VTA-0001')
            ->assertSee('id="buscador-ventas"', false)
            ->assertSee('id="ventas-filtros"', false)
            ->assertSee('id="ventas-tbody"', false)
            ->assertSee('id="ventas-cards"', false);
    }

    public function test_busca_por_correlativo_y_por_producto(): void
    {
        $venta = $this->venta(['correlativo' => 'VTA-BUSCAR']);
        $producto = Producto::factory()->create(['nombre' => 'Shampoo de prueba']);
        DetalleVenta::create([
            'venta_id' => $venta->id,
            'producto_id' => $producto->id,
            'cantidad' => 1,
            'precio_unitario' => 100,
            'subtotal' => 100,
        ]);

        $this->get(route('ventas.index', ['q' => 'VTA-BUSCAR']))
            ->assertOk()
            ->assertSee('VTA-BUSCAR');

        $this->getJson(route('ventas.buscar', ['q' => 'Shampoo']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('success', true);
    }

    public function test_filtra_por_fecha_usuario_metodo_y_total(): void
    {
        $otroUsuario = User::factory()->create(['name' => 'Cajero dos']);
        $metodo = MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 1]
        );

        $venta = $this->venta([
            'correlativo' => 'VTA-FILTRO',
            'user_id' => $otroUsuario->id,
            'total' => 250,
        ]);
        $venta->forceFill(['created_at' => '2026-11-28 10:00:00', 'updated_at' => '2026-11-28 10:00:00'])->saveQuietly();
        $venta->pagos()->create([
            'metodo_pago_id' => $metodo->id,
            'monto' => 250,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('ventas.index', [
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
            'usuario_id' => $otroUsuario->id,
            'metodo_pago' => 'yape',
            'total_min' => 200,
            'total_max' => 300,
        ]))->assertOk()->assertSee('VTA-FILTRO');

        $this->get(route('ventas.index', ['metodo_pago' => 'efectivo']))
            ->assertOk()
            ->assertDontSee('VTA-FILTRO');

        $this->get(route('ventas.index', ['total_max' => 300]))->assertOk();
    }

    public function test_filtra_por_devolucion(): void
    {
        $conDevolucion = $this->venta(['correlativo' => 'VTA-DEV']);
        $sinDevolucion = $this->venta(['correlativo' => 'VTA-SIN']);

        DevolucionVenta::create([
            'correlativo' => 'DEV-0001',
            'venta_id' => $conDevolucion->id,
            'tipo' => 'devolucion',
            'motivo' => 'Producto dañado',
            'total_devuelto' => 10,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('ventas.index', ['con' => 'devolucion']))
            ->assertOk()
            ->assertSee('VTA-DEV')
            ->assertDontSee('VTA-SIN');

        $this->get(route('ventas.index', ['con' => 'sin_devolucion']))
            ->assertOk()
            ->assertSee('VTA-SIN')
            ->assertDontSee('VTA-DEV');
    }

    public function test_orden_y_paginacion_conservan_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->venta(['correlativo' => 'VTA-ORD-'.$i, 'total' => $i]);
        }

        $this->get(route('ventas.index', ['orden' => 'total_desc']))
            ->assertOk()
            ->assertSee('VTA-ORD-12')
            ->assertSee('orden=total_desc', false);
    }

    public function test_busqueda_ajax_respeta_filtros_y_permite_sin_permiso(): void
    {
        $this->venta(['correlativo' => 'VTA-AJAX']);

        $this->getJson(route('ventas.buscar', ['q' => 'VTA-AJAX']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('ventas.buscar', ['q' => 'VTA-AJAX']))
            ->assertForbidden();
    }

    private function venta(array $atributos = []): Venta
    {
        return Venta::create(array_merge([
            'correlativo' => 'VTA-'.strtoupper(uniqid()),
            'subtotal' => 100,
            'total' => 100,
            'user_id' => $this->user->id,
        ], $atributos));
    }
}
