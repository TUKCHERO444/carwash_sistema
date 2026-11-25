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
 * El rol Cliente se crea solo desde el registro público del portal, por lo que
 * no debe ofrecerse en el select de rol del formulario de usuarios del panel.
 */
class RolClienteOcultoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-usuarios', 'guard_name' => 'web']);

        $adminRole = Role::firstOrCreate(['name' => RoleNames::ADMINISTRADOR, 'guard_name' => 'web']);
        $adminRole->givePermissionTo('acceso-usuarios');

        Role::firstOrCreate(['name' => RoleNames::CLIENTE, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Asistente', 'guard_name' => 'web']);

        $this->admin = User::factory()->create([
            'name' => 'Administrador Panel',
            'email' => 'admin-panel@example.com',
        ]);
        $this->admin->assignRole($adminRole);

        $this->actingAs($this->admin);
    }

    #[Test]
    public function el_formulario_de_creacion_no_ofrece_el_rol_cliente(): void
    {
        $this->get(route('users.create'))
            ->assertOk()
            ->assertSee('value="Asistente"', false)
            ->assertDontSee('value="'.RoleNames::CLIENTE.'"', false);
    }

    #[Test]
    public function el_formulario_de_edicion_de_un_usuario_del_panel_no_ofrece_el_rol_cliente(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Asistente');

        $this->get(route('users.edit', $usuario))
            ->assertOk()
            ->assertSee('value="Asistente"', false)
            ->assertDontSee('value="'.RoleNames::CLIENTE.'"', false);
    }

    #[Test]
    public function la_edicion_de_una_cuenta_cliente_conserva_su_rol_actual(): void
    {
        $cliente = User::factory()->create();
        $cliente->assignRole(RoleNames::CLIENTE);

        $this->get(route('users.edit', $cliente))
            ->assertOk()
            ->assertSee('value="'.RoleNames::CLIENTE.'" selected', false);
    }
}
