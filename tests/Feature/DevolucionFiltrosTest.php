<?php

namespace Tests\Feature;

use App\Models\DetalleDevolucionVenta;
use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de devoluciones y cambios.
 *
 * Feature: filtros-busqueda-listados, Requirement 14
 */
class DevolucionFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otroUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Cajero']);
        $this->user->givePermissionTo('acceso-ventas');

        $this->otroUsuario = User::factory()->create(['name' => 'Supervisor']);

        $this->actingAs($this->user);
    }

    private function venta(string $correlativo = 'VTA-0001'): Venta
    {
        return Venta::create([
            'correlativo' => $correlativo,
            'subtotal' => 100,
            'total' => 100,
            'user_id' => $this->user->id,
        ]);
    }

    private function devolucion(Venta $venta, array $atributos = [], ?Producto $producto = null): DevolucionVenta
    {
        $devolucion = DevolucionVenta::create(array_merge([
            'correlativo' => 'DEV-'.strtoupper(uniqid()),
            'venta_id' => $venta->id,
            'tipo' => 'devolucion',
            'motivo' => 'Producto defectuoso',
            'total_devuelto' => 35,
            'user_id' => $this->user->id,
        ], $atributos));

        if ($producto !== null) {
            $detalleVenta = DetalleVenta::create([
                'venta_id' => $venta->id,
                'producto_id' => $producto->id,
                'cantidad' => 1,
                'precio_unitario' => 35,
                'subtotal' => 35,
            ]);

            DetalleDevolucionVenta::create([
                'devolucion_id' => $devolucion->id,
                'detalle_venta_id' => $detalleVenta->id,
                'producto_id' => $producto->id,
                'cantidad' => 1,
                'precio_unitario' => 35,
                'subtotal' => 35,
            ]);
        }

        return $devolucion;
    }

    public function test_listado_muestra_filtros_y_devoluciones(): void
    {
        $this->devolucion($this->venta('VTA-0001'), ['correlativo' => 'DEV-0001']);

        $this->get(route('devoluciones.index'))
            ->assertOk()
            ->assertSee('DEV-0001')
            ->assertSee('VTA-0001')
            ->assertSee('id="buscador-devoluciones"', false)
            ->assertSee('id="devoluciones-filtros"', false)
            ->assertSee('id="devoluciones-tbody"', false);
    }

    public function test_busca_por_correlativo_venta_motivo_y_producto(): void
    {
        $producto = Producto::factory()->conExistencias(10)->create(['nombre' => 'Aceite buscable']);
        $this->devolucion($this->venta('VTA-BUSCAR'), [
            'correlativo' => 'DEV-BUSCAR',
            'motivo' => 'Motivo singular',
        ], $producto);

        foreach (['DEV-BUSCAR', 'VTA-BUSCAR', 'Motivo singular', 'Aceite buscable'] as $termino) {
            $this->get(route('devoluciones.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('DEV-BUSCAR')
                ->assertDontSee('DEV-OTRA');
        }
    }

    public function test_filtra_por_tipo_venta_y_producto(): void
    {
        $producto = Producto::factory()->conExistencias(10)->create();
        $otroProducto = Producto::factory()->conExistencias(10)->create();

        $cambio = $this->devolucion($this->venta('VTA-CAMBIO'), [
            'correlativo' => 'DEV-CAMBIO',
            'tipo' => 'cambio',
        ], $producto);

        $devolucion = $this->devolucion($this->venta('VTA-DEVOLUCION'), [
            'correlativo' => 'DEV-DEVOLUCION',
            'tipo' => 'devolucion',
            'user_id' => $this->otroUsuario->id,
        ], $otroProducto);

        $this->get(route('devoluciones.index', ['tipo' => 'cambio']))
            ->assertOk()
            ->assertSee('DEV-CAMBIO')
            ->assertDontSee('DEV-DEVOLUCION');

        $this->get(route('devoluciones.index', ['venta' => 'VTA-DEVOLUCION']))
            ->assertOk()
            ->assertSee('DEV-DEVOLUCION')
            ->assertDontSee('DEV-CAMBIO');

        $this->get(route('devoluciones.index', ['producto_id' => $producto->id]))
            ->assertOk()
            ->assertSee('DEV-CAMBIO')
            ->assertDontSee('DEV-DEVOLUCION');

        $this->get(route('devoluciones.index', ['usuario_id' => $this->otroUsuario->id]))
            ->assertOk()
            ->assertSee('DEV-DEVOLUCION')
            ->assertDontSee('DEV-CAMBIO');
    }

    public function test_filtra_por_fechas_montos_y_ordena_por_total(): void
    {
        $reciente = $this->devolucion($this->venta('VTA-RECIENTE'), [
            'correlativo' => 'DEV-RECIENTE',
            'total_devuelto' => 300,
        ]);

        $antiguo = $this->devolucion($this->venta('VTA-ANTIGUO'), [
            'correlativo' => 'DEV-ANTIGUO',
            'total_devuelto' => 50,
        ]);

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('devoluciones.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('DEV-RECIENTE')
            ->assertDontSee('DEV-ANTIGUO');

        $this->get(route('devoluciones.index', ['total_min' => 100]))
            ->assertOk()
            ->assertSee('DEV-RECIENTE')
            ->assertDontSee('DEV-ANTIGUO');

        $this->get(route('devoluciones.index', ['total_max' => 60]))
            ->assertOk()
            ->assertSee('DEV-ANTIGUO')
            ->assertDontSee('DEV-RECIENTE');

        $this->get(route('devoluciones.index', ['orden' => 'total_desc']))
            ->assertOk()
            ->assertSeeInOrder(['DEV-RECIENTE', 'DEV-ANTIGUO']);
    }

    public function test_busqueda_ajax_devuelve_solo_html(): void
    {
        $this->devolucion($this->venta('VTA-AJAX'), [
            'correlativo' => 'DEV-AJAX',
            'motivo' => 'Devolución buscable',
        ]);

        $this->getJson(route('devoluciones.buscar', ['q' => 'Devolución buscable']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'total', 'mostrados', 'truncado'])
            ->assertJsonMissingPath('html_tarjetas');
    }

    public function test_busqueda_ajax_requiere_permiso(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('devoluciones.buscar'))->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->devolucion($this->venta('VTA-PAG-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)), [
                'correlativo' => 'DEV-PAG-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'tipo' => 'devolucion',
            ]);
        }

        $this->get(route('devoluciones.index', ['tipo' => 'devolucion', 'page' => 2]))
            ->assertOk()
            ->assertSee('tipo=devolucion', false);
    }
}
