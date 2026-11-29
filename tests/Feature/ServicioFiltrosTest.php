<?php

namespace Tests\Feature;

use App\Models\Lavado;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de servicios.
 *
 * Feature: filtros-busqueda-listados, Requirement 20
 */
class ServicioFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-servicios', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-servicios');
        $this->actingAs($this->user);
    }

    private function servicio(array $atributos = []): Servicio
    {
        return Servicio::factory()->create(array_merge([
            'nombre' => 'Servicio '.fake()->unique()->numerify('####'),
            'descripcion' => 'Descripción de prueba',
            'precio' => 25,
            'activo' => true,
            'por_unidad' => false,
            'orden' => 0,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_servicios(): void
    {
        $servicio = $this->servicio(['nombre' => 'Lavado Visible']);

        $this->get(route('servicios.index'))
            ->assertOk()
            ->assertSee('Lavado Visible')
            ->assertSee('id="buscador-servicios"', false)
            ->assertSee('id="servicios-filtros"', false)
            ->assertSee('id="servicios-tbody"', false)
            ->assertSee('id="servicios-cards"', false)
            ->assertSee(route('servicios.toggleStatus', $servicio), false);
    }

    public function test_busca_por_nombre_y_descripcion(): void
    {
        $this->servicio([
            'nombre' => 'Pulido Premium',
            'descripcion' => 'Acabado brillante para faros',
        ]);

        foreach (['Pulido Premium', 'Acabado brillante'] as $termino) {
            $this->get(route('servicios.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('Pulido Premium');
        }
    }

    public function test_filtra_por_activo_y_por_unidad(): void
    {
        $this->servicio(['nombre' => 'Activo por Unidad', 'activo' => true, 'por_unidad' => true]);
        $this->servicio(['nombre' => 'Inactivo por Servicio', 'activo' => false, 'por_unidad' => false]);

        $this->get(route('servicios.index', ['activo' => '1']))
            ->assertOk()
            ->assertSee('Activo por Unidad')
            ->assertDontSee('Inactivo por Servicio');

        $this->get(route('servicios.index', ['activo' => '0']))
            ->assertOk()
            ->assertSee('Inactivo por Servicio')
            ->assertDontSee('Activo por Unidad');

        $this->get(route('servicios.index', ['por_unidad' => '1']))
            ->assertOk()
            ->assertSee('Activo por Unidad')
            ->assertDontSee('Inactivo por Servicio');

        $this->get(route('servicios.index', ['por_unidad' => '0']))
            ->assertOk()
            ->assertSee('Inactivo por Servicio')
            ->assertDontSee('Activo por Unidad');
    }

    public function test_filtra_por_precio_y_ordena(): void
    {
        $this->servicio(['nombre' => 'Servicio Barato', 'precio' => 15]);
        $this->servicio(['nombre' => 'Servicio Caro', 'precio' => 120]);

        $this->get(route('servicios.index', ['precio_min' => 50]))
            ->assertOk()
            ->assertSee('Servicio Caro')
            ->assertDontSee('Servicio Barato');

        $this->get(route('servicios.index', ['precio_max' => 20]))
            ->assertOk()
            ->assertSee('Servicio Barato')
            ->assertDontSee('Servicio Caro');

        $this->get(route('servicios.index', ['orden' => 'precio_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Servicio Barato', 'Servicio Caro']);

        $this->get(route('servicios.index', ['orden' => 'precio_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Servicio Caro', 'Servicio Barato']);

        $this->get(route('servicios.index', ['orden' => 'nombre_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Servicio Caro', 'Servicio Barato']);
    }

    public function test_filtra_por_uso(): void
    {
        $usado = $this->servicio(['nombre' => 'Servicio Usado']);
        $sinUso = $this->servicio(['nombre' => 'Servicio Sin Uso']);

        $lavado = Lavado::factory()->create();
        $usado->lavados()->attach($lavado->id, ['cantidad' => 1]);

        $this->get(route('servicios.index', ['uso' => 'con_uso']))
            ->assertOk()
            ->assertSee('Servicio Usado')
            ->assertDontSee('Servicio Sin Uso');

        $this->get(route('servicios.index', ['uso' => 'sin_uso']))
            ->assertOk()
            ->assertSee('Servicio Sin Uso')
            ->assertDontSee('Servicio Usado');
    }

    public function test_ordena_por_nombre_por_defecto(): void
    {
        $this->servicio(['nombre' => 'Zeta Servicio', 'orden' => 1]);
        $this->servicio(['nombre' => 'Alfa Servicio', 'orden' => 2]);

        $this->get(route('servicios.index'))
            ->assertOk()
            ->assertSeeInOrder(['Alfa Servicio', 'Zeta Servicio']);
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $this->servicio(['nombre' => 'Servicio Ajax']);

        $this->getJson(route('servicios.buscar', ['q' => 'Servicio Ajax']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('servicios.buscar', ['q' => 'Servicio Ajax']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $this->servicio([
                'nombre' => 'Servicio Pag '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'activo' => true,
            ]);
        }

        $this->get(route('servicios.index', ['activo' => '1', 'page' => 2]))
            ->assertOk()
            ->assertSee('activo=1', false);
    }
}
