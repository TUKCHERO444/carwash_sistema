<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\CustomerUserLink;
use App\Models\Lavado;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de clientes.
 *
 * Feature: filtros-busqueda-listados, Requirement 16
 */
class ClienteFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-clientes', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-clientes');
        $this->actingAs($this->user);
    }

    private function cliente(array $atributos = []): Cliente
    {
        return Cliente::factory()->create(array_merge([
            'nombre' => 'Cliente '.fake()->unique()->numerify('####'),
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Gomez',
            'dni' => fake()->unique()->numerify('########'),
            'telefono' => '9'.fake()->unique()->numerify('########'),
        ], $atributos));
    }

    private function vehiculo(Cliente $cliente, string $placa, array $atributos = []): Vehiculo
    {
        return Vehiculo::create(array_merge([
            'placa' => $placa,
            'cliente_id' => $cliente->id,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_clientes(): void
    {
        $cliente = $this->cliente(['nombre' => 'Ana', 'dni' => '45678912']);

        $this->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('Ana')
            ->assertSee('id="buscador-clientes"', false)
            ->assertSee('id="clientes-filtros"', false)
            ->assertSee('id="clientes-tbody"', false)
            ->assertSee('id="clientes-cards"', false)
            ->assertSee('data-cliente-lavados="'.$cliente->id.'"', false);
    }

    public function test_busca_por_dni_con_ceros_nombre_completo_telefono_y_placa(): void
    {
        $cliente = $this->cliente([
            'nombre' => 'Juan Carlos',
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Lopez',
            'dni' => '01234567',
            'telefono' => '987654321',
        ]);
        $this->vehiculo($cliente, 'ABC-123');

        foreach (['01234567', '01.234.567', 'Juan Carlos', 'Perez Lopez', '987654321', '987-654-321', 'ABC123', 'ABC-123', 'ABC 123'] as $termino) {
            $this->get(route('clientes.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('Juan Carlos');
        }
    }

    public function test_filtra_por_vehiculos_cuenta_y_lavados(): void
    {
        $conVehiculo = $this->cliente(['nombre' => 'Con Vehiculo']);
        $this->vehiculo($conVehiculo, 'AAA-111');

        $sinVehiculo = $this->cliente(['nombre' => 'Sin Vehiculo']);

        $conCuenta = $this->cliente(['nombre' => 'Con Cuenta']);
        $cuentaUser = User::factory()->create();
        CustomerUserLink::create([
            'user_id' => $cuentaUser->id,
            'cliente_id' => $conCuenta->id,
        ]);

        $conLavado = $this->cliente(['nombre' => 'Con Lavado']);
        Lavado::factory()->create(['cliente_id' => $conLavado->id]);

        $conCambio = $this->cliente(['nombre' => 'Con Cambio']);
        CambioAceite::factory()->create(['cliente_id' => $conCambio->id]);

        $this->get(route('clientes.index', ['con_vehiculos' => 'con_vehiculos']))
            ->assertOk()
            ->assertSee('Con Vehiculo')
            ->assertDontSee('Sin Vehiculo');

        $this->get(route('clientes.index', ['con_vehiculos' => 'sin_vehiculos']))
            ->assertOk()
            ->assertSee('Sin Vehiculo')
            ->assertDontSee('Con Vehiculo');

        $this->get(route('clientes.index', ['con_cuenta' => 'con_cuenta']))
            ->assertOk()
            ->assertSee('Con Cuenta')
            ->assertDontSee('Sin Vehiculo');

        $this->get(route('clientes.index', ['con_cuenta' => 'sin_cuenta']))
            ->assertOk()
            ->assertSee('Sin Vehiculo')
            ->assertDontSee('Con Cuenta');

        $this->get(route('clientes.index', ['lavados' => 'con_lavados']))
            ->assertOk()
            ->assertSee('Con Lavado')
            ->assertDontSee('Sin Vehiculo');

        $this->get(route('clientes.index', ['lavados' => 'sin_lavados']))
            ->assertOk()
            ->assertSee('Sin Vehiculo')
            ->assertDontSee('Con Lavado');

        $this->get(route('clientes.index', ['cambios' => 'con_cambios']))
            ->assertOk()
            ->assertSee('Con Cambio')
            ->assertDontSee('Sin Vehiculo');

        $this->get(route('clientes.index', ['cambios' => 'sin_cambios']))
            ->assertOk()
            ->assertSee('Sin Vehiculo')
            ->assertDontSee('Con Cambio');
    }

    public function test_filtra_por_fechas_y_ordena(): void
    {
        $reciente = $this->cliente(['nombre' => 'Cliente Reciente', 'apellido_paterno' => 'Zapata']);
        $antiguo = $this->cliente(['nombre' => 'Cliente Antiguo', 'apellido_paterno' => 'Alvarez']);

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('clientes.index', [
            'desde' => now()->toDateString(),
            'hasta' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('Cliente Reciente')
            ->assertDontSee('Cliente Antiguo');

        $this->get(route('clientes.index', ['orden' => 'alfabetico']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Antiguo', 'Cliente Reciente']);

        $this->get(route('clientes.index', ['orden' => 'nombre_desc']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Reciente', 'Cliente Antiguo']);

        $this->get(route('clientes.index', ['orden' => 'recientes']))
            ->assertOk()
            ->assertSeeInOrder(['Cliente Reciente', 'Cliente Antiguo']);
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $this->cliente(['nombre' => 'Cliente Ajax', 'dni' => '87654321']);

        $this->getJson(route('clientes.buscar', ['q' => 'Cliente Ajax']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('clientes.buscar', ['q' => 'Cliente Ajax']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $cliente = $this->cliente(['nombre' => 'Cliente Pag '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
            $this->vehiculo($cliente, 'PAG-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT));
        }

        $this->get(route('clientes.index', ['con_vehiculos' => 'con_vehiculos', 'page' => 2]))
            ->assertOk()
            ->assertSee('con_vehiculos=con_vehiculos', false);
    }

    public function test_visitante_y_usuario_sin_permiso_no_acceden(): void
    {
        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('clientes.index'))->assertRedirect(route('login'));

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso)
            ->get(route('clientes.index'))
            ->assertRedirect(route('dashboard'));
    }
}
