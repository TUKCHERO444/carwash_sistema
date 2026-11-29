<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de proveedores.
 *
 * Feature: filtros-busqueda-listados, Requirement 19
 */
class ProveedorFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-proveedores', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-proveedores');
        $this->actingAs($this->user);
    }

    private function proveedor(array $atributos = []): Proveedor
    {
        return Proveedor::factory()->create(array_merge([
            'razon_social' => 'Proveedor '.fake()->unique()->numerify('####'),
            'direccion' => 'Av. Principal 123',
            'condicion' => 'Contribuyente',
            'estado' => 1,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_proveedores(): void
    {
        $this->proveedor(['razon_social' => 'Distribuidora Visible SAC', 'ruc' => '20123456789']);

        $this->get(route('proveedores.index'))
            ->assertOk()
            ->assertSee('Distribuidora Visible SAC')
            ->assertSee('20123456789', false)
            ->assertSee('id="buscador-proveedores"', false)
            ->assertSee('id="proveedores-filtros"', false)
            ->assertSee('id="proveedores-tbody"', false)
            ->assertSee('id="proveedores-cards"', false);
    }

    public function test_busca_por_ruc_razon_social_y_direccion(): void
    {
        $this->proveedor([
            'razon_social' => 'Comercial Andina EIRL',
            'ruc' => '20987654321',
            'direccion' => 'Jr. Los Olivos 456',
        ]);

        foreach (['20987654321', 'Comercial Andina', 'Los Olivos'] as $termino) {
            $this->get(route('proveedores.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('Comercial Andina EIRL');
        }
    }

    public function test_filtra_por_estado_con_compras_y_condicion(): void
    {
        $activo = $this->proveedor([
            'razon_social' => 'Activo con Compra',
            'estado' => 1,
            'condicion' => 'Contribuyente',
        ]);
        $inactivo = $this->proveedor([
            'razon_social' => 'Inactivo sin Compra',
            'estado' => 0,
            'condicion' => 'No habido',
        ]);

        Compra::factory()->create([
            'proveedor_id' => $activo->id,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('proveedores.index', ['estado' => '1']))
            ->assertOk()
            ->assertSee('Activo con Compra')
            ->assertDontSee('Inactivo sin Compra');

        $this->get(route('proveedores.index', ['estado' => '0']))
            ->assertOk()
            ->assertSee('Inactivo sin Compra')
            ->assertDontSee('Activo con Compra');

        $this->get(route('proveedores.index', ['con_compras' => 'con_compras']))
            ->assertOk()
            ->assertSee('Activo con Compra')
            ->assertDontSee('Inactivo sin Compra');

        $this->get(route('proveedores.index', ['con_compras' => 'sin_compras']))
            ->assertOk()
            ->assertSee('Inactivo sin Compra')
            ->assertDontSee('Activo con Compra');

        $response = $this->get(route('proveedores.index'))
            ->assertOk()
            ->assertSee('<option value="Contribuyente"', false)
            ->assertSee('<option value="No habido"', false);

        $this->get(route('proveedores.index', ['condicion' => 'No habido']))
            ->assertOk()
            ->assertSee('Inactivo sin Compra')
            ->assertDontSee('Activo con Compra');
    }

    public function test_ordena_por_razon_social_y_recientes(): void
    {
        $antiguo = $this->proveedor(['razon_social' => 'Alfa Antigua']);
        $reciente = $this->proveedor(['razon_social' => 'Zeta Reciente']);

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('proveedores.index', ['orden' => 'razon_social_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Alfa Antigua', 'Zeta Reciente']);

        $this->get(route('proveedores.index', ['orden' => 'recientes']))
            ->assertOk()
            ->assertSeeInOrder(['Zeta Reciente', 'Alfa Antigua']);
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $this->proveedor(['razon_social' => 'Proveedor Ajax']);

        $this->getJson(route('proveedores.buscar', ['q' => 'Proveedor Ajax']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('proveedores.buscar', ['q' => 'Proveedor Ajax']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->proveedor([
                'razon_social' => 'Proveedor Pag '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'estado' => 1,
            ]);
        }

        $this->get(route('proveedores.index', ['estado' => '1', 'page' => 2]))
            ->assertOk()
            ->assertSee('estado=1', false);
    }
}
