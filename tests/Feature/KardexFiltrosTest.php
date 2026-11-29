<?php

namespace Tests\Feature;

use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de Kardex.
 *
 * Feature: filtros-busqueda-listados, Requirement 12
 */
class KardexFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $otroUsuario;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-auditoria', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Auditor']);
        $this->user->givePermissionTo('acceso-auditoria');

        $this->otroUsuario = User::factory()->create(['name' => 'Almacenero']);

        $this->actingAs($this->user);
    }

    private function producto(string $nombre = 'Producto Kardex'): Producto
    {
        return Producto::factory()->conExistencias(10)->create(['nombre' => $nombre]);
    }

    private function movimiento(Producto $producto, array $atributos = []): MovimientoKardex
    {
        return MovimientoKardex::create(array_merge([
            'producto_id' => $producto->id,
            'tipo' => 'entrada',
            'fuente' => 'compra',
            'origen_id' => 'ORI-'.strtoupper(uniqid()),
            'cantidad' => 2,
            'stock_antes' => 10,
            'stock_despues' => 12,
            'usuario_id' => $this->user->id,
            'fecha_movimiento' => now(),
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_movimientos(): void
    {
        $this->movimiento($this->producto(), ['origen_id' => 'CMP-0001']);

        $this->get(route('kardex.index'))
            ->assertOk()
            ->assertSee('CMP-0001')
            ->assertSee('id="buscador-kardex"', false)
            ->assertSee('id="kardex-filtros"', false)
            ->assertSee('id="kardex-tbody"', false);
    }

    public function test_busca_por_producto_y_origen(): void
    {
        $producto = $this->producto('Shampoo trazable');
        $this->movimiento($producto, ['origen_id' => 'VTA-0099']);

        $this->get(route('kardex.index', ['q' => 'Shampoo trazable']))
            ->assertOk()
            ->assertSee('VTA-0099');

        $this->get(route('kardex.index', ['q' => 'VTA-0099']))
            ->assertOk()
            ->assertSee('Shampoo trazable');
    }

    public function test_filtra_por_tipo_fuente_y_usuario(): void
    {
        $producto = $this->producto();

        $this->movimiento($producto, [
            'tipo' => 'entrada',
            'fuente' => 'compra',
            'origen_id' => 'CMP-ENTRADA',
        ]);

        $this->movimiento($producto, [
            'tipo' => 'salida',
            'fuente' => 'venta',
            'origen_id' => 'VTA-SALIDA',
            'usuario_id' => $this->otroUsuario->id,
        ]);

        $this->get(route('kardex.index', ['tipo' => 'entrada']))
            ->assertOk()
            ->assertSee('CMP-ENTRADA')
            ->assertDontSee('VTA-SALIDA');

        $this->get(route('kardex.index', ['fuente' => 'venta']))
            ->assertOk()
            ->assertSee('VTA-SALIDA')
            ->assertDontSee('CMP-ENTRADA');

        $this->get(route('kardex.index', ['usuario_id' => $this->otroUsuario->id]))
            ->assertOk()
            ->assertSee('VTA-SALIDA')
            ->assertDontSee('CMP-ENTRADA');
    }

    public function test_filtra_por_rango_de_fechas(): void
    {
        $producto = $this->producto();

        $this->movimiento($producto, [
            'origen_id' => 'ORI-RECIENTE',
            'fecha_movimiento' => now()->startOfDay()->addHour(),
        ]);

        $this->movimiento($producto, [
            'origen_id' => 'ORI-ANTIGUO',
            'fecha_movimiento' => now()->subDays(10)->startOfDay()->addHour(),
        ]);

        $this->get(route('kardex.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('ORI-RECIENTE')
            ->assertDontSee('ORI-ANTIGUO');
    }

    public function test_orden_fecha_ascendente(): void
    {
        $producto = $this->producto();

        $this->movimiento($producto, [
            'origen_id' => 'ORI-VIEJO',
            'fecha_movimiento' => now()->subDay(),
        ]);

        $this->movimiento($producto, [
            'origen_id' => 'ORI-NUEVO',
            'fecha_movimiento' => now(),
        ]);

        $this->get(route('kardex.index', ['orden' => 'fecha_asc']))
            ->assertOk()
            ->assertSeeInOrder(['ORI-VIEJO', 'ORI-NUEVO']);
    }

    public function test_fuentes_disponibles_dependen_del_tipo(): void
    {
        $this->get(route('kardex.index', ['tipo' => 'entrada']))
            ->assertOk()
            ->assertViewHas('fuentes', fn (array $fuentes) => array_key_exists('compra', $fuentes)
                && array_key_exists('inventario', $fuentes)
                && ! array_key_exists('daño', $fuentes)
                && ! array_key_exists('consumo_interno', $fuentes));

        $this->get(route('kardex.index', ['tipo' => 'salida']))
            ->assertOk()
            ->assertViewHas('fuentes', fn (array $fuentes) => array_key_exists('venta', $fuentes)
                && array_key_exists('daño', $fuentes)
                && array_key_exists('consumo_interno', $fuentes)
                && ! array_key_exists('compra', $fuentes)
                && ! array_key_exists('inventario', $fuentes));

        // Una fuente que no corresponde al tipo se ignora.
        $this->get(route('kardex.index', ['tipo' => 'entrada', 'fuente' => 'daño']))
            ->assertOk()
            ->assertViewHas('filtros', fn (array $filtros) => $filtros['fuente'] === '');
    }

    public function test_busqueda_ajax_devuelve_solo_html(): void
    {
        $producto = $this->producto('Aceite 20W50');
        $this->movimiento($producto, ['origen_id' => 'CMP-AJAX']);

        $this->getJson(route('kardex.buscar', ['q' => 'Aceite 20W50']))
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

        $this->getJson(route('kardex.buscar'))->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        $producto = $this->producto();

        foreach (range(1, 12) as $i) {
            $this->movimiento($producto, [
                'fuente' => 'compra',
                'origen_id' => 'CMP-PAG-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $this->get(route('kardex.index', ['fuente' => 'compra', 'page' => 2]))
            ->assertOk()
            ->assertSee('fuente=compra', false);
    }
}
