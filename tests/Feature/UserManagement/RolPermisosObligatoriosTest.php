<?php

namespace Tests\Feature\UserManagement;

use App\Models\User;
use App\Support\RoleNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Un rol sin permisos no puede hacer nada en el panel, así que el formulario
 * de roles exige seleccionar al menos uno antes de guardar.
 */
class RolPermisosObligatoriosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-usuarios', 'acceso-roles', 'acceso-ventas'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => RoleNames::ADMINISTRADOR, 'guard_name' => 'web']);
        $adminRole->givePermissionTo(['acceso-usuarios', 'acceso-roles']);

        $this->admin = User::factory()->create([
            'name' => 'Administrador Roles',
            'email' => 'admin-roles@example.com',
        ]);
        $this->admin->assignRole($adminRole);

        $this->actingAs($this->admin);
    }

    #[Test]
    public function store_sin_permisos_no_crea_el_rol(): void
    {
        $response = $this->post(route('roles.store'), ['name' => 'SinPermisos']);

        $response->assertSessionHasErrors('permissions');
        $this->assertDatabaseMissing('roles', ['name' => 'SinPermisos']);
    }

    #[Test]
    public function store_con_lista_vacia_de_permisos_no_crea_el_rol(): void
    {
        $response = $this->post(route('roles.store'), [
            'name' => 'ListaVacia',
            'permissions' => [],
        ]);

        $response->assertSessionHasErrors([
            'permissions' => 'Debes seleccionar al menos un permiso para el rol.',
        ]);
        $this->assertDatabaseMissing('roles', ['name' => 'ListaVacia']);
    }

    #[Test]
    public function store_con_un_permiso_crea_el_rol(): void
    {
        $this->post(route('roles.store'), [
            'name' => 'OperadorVentas',
            'permissions' => ['acceso-ventas'],
        ])->assertRedirect(route('roles.index'));

        $role = Role::where('name', 'OperadorVentas')->firstOrFail();

        $this->assertTrue($role->hasPermissionTo('acceso-ventas'));
    }

    #[Test]
    public function update_sin_permisos_no_deja_el_rol_vacio(): void
    {
        $role = Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);
        $role->syncPermissions(['acceso-ventas']);

        $response = $this->put(route('roles.update', $role), [
            'name' => 'Operador',
            'permissions' => [],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertTrue($role->fresh()->hasPermissionTo('acceso-ventas'));
    }

    #[Test]
    public function los_formularios_marcan_los_permisos_como_obligatorios(): void
    {
        $role = Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);

        foreach ([route('roles.create'), route('roles.edit', $role)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-validate-group="permissions"', false)
                ->assertSee('data-validate-min="1"', false)
                ->assertSee('id="error-container-permissions"', false)
                ->assertSee('Selecciona al menos un permiso para poder guardar el rol.', false);
        }
    }
}
