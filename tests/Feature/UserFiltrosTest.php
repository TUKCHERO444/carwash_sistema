<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de usuarios.
 *
 * Feature: filtros-busqueda-listados, Requirement 22
 */
class UserFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-usuarios', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Cajero', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);

        $this->actor = User::factory()->create(['name' => 'Administrador de prueba']);
        $this->actor->givePermissionTo('acceso-usuarios');
        $this->actingAs($this->actor);
    }

    private function usuario(array $atributos = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Usuario '.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'activo' => true,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_usuarios(): void
    {
        $this->usuario(['name' => 'Usuario Visible', 'email' => 'visible@example.com']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Usuario Visible')
            ->assertSee('visible@example.com')
            ->assertSee('id="buscador-users"', false)
            ->assertSee('id="users-filtros"', false)
            ->assertSee('id="users-tbody"', false)
            ->assertSee('id="users-cards"', false)
            ->assertSee('<option value="Operador"', false);
    }

    public function test_busca_por_nombre_y_email(): void
    {
        $this->usuario(['name' => 'Lucia Buscable', 'email' => 'lucia.buscable@example.com']);

        foreach (['Lucia Buscable', 'lucia.buscable'] as $termino) {
            $this->get(route('users.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('Lucia Buscable');
        }
    }

    public function test_filtra_por_rol_y_estado(): void
    {
        $operador = $this->usuario(['name' => 'Operador Uno', 'activo' => true]);
        $operador->assignRole('Operador');

        $cajero = $this->usuario(['name' => 'Cajero Dos', 'activo' => false]);
        $cajero->assignRole('Cajero');

        $this->get(route('users.index', ['rol' => 'Operador']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->count() === 1 && $u->first()->is($operador));

        $this->get(route('users.index', ['estado' => 'activo']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->every(fn ($user) => (bool) $user->activo));

        $this->get(route('users.index', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->count() === 1 && $u->first()->is($cajero));
    }

    public function test_ordena_por_nombre_y_ultimo_acceso(): void
    {
        $alfa = $this->usuario(['name' => 'Alfa Orden', 'last_login_at' => now()->subDays(5)]);
        $zeta = $this->usuario(['name' => 'Zeta Orden', 'last_login_at' => now()]);

        $this->get(route('users.index', ['q' => 'Orden', 'orden' => 'nombre_asc']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->first()->is($alfa));

        $this->get(route('users.index', ['q' => 'Orden', 'orden' => 'nombre_desc']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->first()->is($zeta));

        $this->get(route('users.index', ['q' => 'Orden', 'orden' => 'ultimo_acceso_desc']))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->first()->is($zeta));
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $usuario = $this->usuario(['name' => 'Usuario Ajax', 'email' => 'ajax@example.com']);
        $usuario->assignRole('Operador');

        $this->getJson(route('users.buscar', ['q' => 'Usuario Ajax']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('users.buscar', ['q' => 'Usuario Ajax']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        foreach (range(1, 12) as $i) {
            $usuario = $this->usuario([
                'name' => 'Usuario Pag '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
            $usuario->assignRole('Operador');
        }

        $this->get(route('users.index', ['rol' => 'Operador', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('users', fn ($u) => $u->perPage() === 10 && $u->currentPage() === 2)
            ->assertSee('rol=Operador', false);
    }

    public function test_listado_excluye_cuentas_web_y_su_rol_del_filtro(): void
    {
        $cuentaWeb = $this->usuario(['name' => 'Cliente Web Uno', 'email' => 'cliente.web@example.com']);
        $cuentaWeb->assignRole('Cliente');

        $staff = $this->usuario(['name' => 'Staff Panel Uno', 'email' => 'staff.panel@example.com']);
        $staff->assignRole('Operador');

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Staff Panel Uno')
            ->assertDontSee('Cliente Web Uno')
            ->assertDontSee('<option value="Cliente"', false);
    }

    public function test_usuario_mixto_cliente_y_panel_sigue_en_el_listado(): void
    {
        $mixto = $this->usuario(['name' => 'Usuario Mixto', 'email' => 'mixto@example.com']);
        $mixto->assignRole(['Cliente', 'Operador']);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('Usuario Mixto');
    }

    public function test_cuenta_web_no_se_edita_ni_se_alterna_desde_usuarios(): void
    {
        $cuentaWeb = $this->usuario(['name' => 'Cliente Protegido', 'email' => 'cliente.protegido@example.com']);
        $cuentaWeb->assignRole('Cliente');

        $this->get(route('users.edit', $cuentaWeb))
            ->assertRedirect(route('users.index'));

        $this->patchJson(route('users.toggle', $cuentaWeb))
            ->assertForbidden();
    }
}
