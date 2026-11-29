<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Compra;
use App\Models\EgresoCaja;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de compras.
 *
 * Feature: filtros-busqueda-listados, Requirement 11
 */
class CompraFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Proveedor $proveedor;

    private Proveedor $otroProveedor;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-compras', 'guard_name' => 'web']);

        $this->user = User::factory()->create(['name' => 'Administrador de compras']);
        $this->user->givePermissionTo('acceso-compras');
        $this->actingAs($this->user);

        $this->proveedor = Proveedor::factory()->create([
            'razon_social' => 'Distribuidora Norte SAC',
            'ruc' => '20123456789',
        ]);

        $this->otroProveedor = Proveedor::factory()->create([
            'razon_social' => 'Comercial Sur EIRL',
            'ruc' => '20987654321',
        ]);
    }

    private function compra(array $atributos = []): Compra
    {
        return Compra::create(array_merge([
            'correlativo' => 'CMP-'.strtoupper(uniqid()),
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->toDateString(),
            'tipo_documento' => 'Factura',
            'numero_documento' => 'F001-0001',
            'estado' => 'borrador',
            'subtotal' => 100,
            'total' => 100,
            'user_id' => $this->user->id,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_compras(): void
    {
        $compra = $this->compra(['correlativo' => 'CMP-0001']);

        $this->get(route('compras.index'))
            ->assertOk()
            ->assertSee('CMP-0001')
            ->assertSee('Distribuidora Norte SAC')
            ->assertSee('id="buscador-compras"', false)
            ->assertSee('id="compras-filtros"', false)
            ->assertSee('id="compras-tbody"', false)
            ->assertSee('id="compras-cards"', false);
    }

    public function test_busca_por_correlativo_documento_proveedor_y_ruc(): void
    {
        $compra = $this->compra([
            'correlativo' => 'CMP-BUSCAR',
            'numero_documento' => 'F001-00777',
        ]);

        foreach (['CMP-BUSCAR', 'F001-00777', 'Norte', '20123456789'] as $termino) {
            $this->get(route('compras.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('CMP-BUSCAR')
                ->assertDontSee('CMP-OTRA');
        }
    }

    public function test_filtra_por_estado_proveedor_y_fechas(): void
    {
        $recibida = $this->compra([
            'correlativo' => 'CMP-RECIBIDA',
            'estado' => 'recibida',
            'fecha' => now()->toDateString(),
        ]);

        $borrador = $this->compra([
            'correlativo' => 'CMP-BORRADOR',
            'estado' => 'borrador',
            'proveedor_id' => $this->otroProveedor->id,
            'fecha' => now()->subDays(5)->toDateString(),
        ]);

        $this->get(route('compras.index', ['estado' => 'recibida']))
            ->assertOk()
            ->assertSee('CMP-RECIBIDA')
            ->assertDontSee('CMP-BORRADOR');

        $this->get(route('compras.index', ['proveedor_id' => $this->otroProveedor->id]))
            ->assertOk()
            ->assertSee('CMP-BORRADOR')
            ->assertDontSee('CMP-RECIBIDA');

        $this->get(route('compras.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('CMP-RECIBIDA')
            ->assertDontSee('CMP-BORRADOR');
    }

    public function test_filtra_por_egreso_y_sin_egreso(): void
    {
        $egreso = EgresoCaja::create([
            'caja_id' => Caja::factory()->abierta()->create()->id,
            'monto' => 100,
            'descripcion' => 'Pago de compra',
            'tipo_pago' => 'efectivo',
            'user_id' => $this->user->id,
        ]);

        $conEgreso = $this->compra([
            'correlativo' => 'CMP-CON-EGRESO',
            'estado' => 'recibida',
            'egreso_caja_id' => $egreso->id,
        ]);

        $sinEgreso = $this->compra([
            'correlativo' => 'CMP-SIN-EGRESO',
            'estado' => 'borrador',
        ]);

        $this->get(route('compras.index', ['con' => 'egreso']))
            ->assertOk()
            ->assertSee('CMP-CON-EGRESO')
            ->assertDontSee('CMP-SIN-EGRESO');

        $this->get(route('compras.index', ['con' => 'sin_egreso']))
            ->assertOk()
            ->assertSee('CMP-SIN-EGRESO')
            ->assertDontSee('CMP-CON-EGRESO');
    }

    public function test_filtra_por_total_y_ordena_por_total_descendente(): void
    {
        $this->compra(['correlativo' => 'CMP-BAJO', 'total' => 50, 'subtotal' => 50]);
        $this->compra(['correlativo' => 'CMP-ALTO', 'total' => 500, 'subtotal' => 500]);

        $this->get(route('compras.index', ['total_min' => 100, 'total_max' => 600]))
            ->assertOk()
            ->assertSee('CMP-ALTO')
            ->assertDontSee('CMP-BAJO');

        $this->get(route('compras.index', ['orden' => 'total_desc']))
            ->assertOk()
            ->assertSeeInOrder(['CMP-ALTO', 'CMP-BAJO']);
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $this->compra(['correlativo' => 'CMP-AJAX']);

        $this->getJson(route('compras.buscar', ['q' => 'CMP-AJAX']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('compras.buscar', ['q' => 'CMP-AJAX']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->compra([
                'correlativo' => 'CMP-PAG-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'estado' => 'borrador',
            ]);
        }

        $this->get(route('compras.index', ['estado' => 'borrador', 'page' => 2]))
            ->assertOk()
            ->assertSee('estado=borrador', false);
    }
}
