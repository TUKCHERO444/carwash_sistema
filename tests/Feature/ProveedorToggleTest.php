<?php

namespace Tests\Feature;

use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Activación/inactivación de proveedores desde el listado.
 */
class ProveedorToggleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-proveedores', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-proveedores');
    }

    public function test_toggle_invierte_el_estado_y_devuelve_json(): void
    {
        $proveedor = Proveedor::factory()->create(['estado' => '1']);

        $this->actingAs($this->user)
            ->patchJson(route('proveedores.toggleStatus', $proveedor))
            ->assertOk()
            ->assertJson(['success' => true, 'activo' => false]);

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'estado' => '0']);

        $this->actingAs($this->user)
            ->patchJson(route('proveedores.toggleStatus', $proveedor))
            ->assertOk()
            ->assertJson(['success' => true, 'activo' => true]);

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'estado' => '1']);
    }

    public function test_index_muestra_el_boton_de_toggle(): void
    {
        $proveedor = Proveedor::factory()->create(['estado' => '1']);

        $this->actingAs($this->user)
            ->get(route('proveedores.index'))
            ->assertOk()
            ->assertSee('data-toggle-status', false)
            ->assertSee(route('proveedores.toggleStatus', $proveedor), false);
    }

    public function test_toggle_sin_permiso_retorna_403_sin_cambiar(): void
    {
        $proveedor = Proveedor::factory()->create(['estado' => '1']);

        $this->actingAs(User::factory()->create())
            ->patchJson(route('proveedores.toggleStatus', $proveedor))
            ->assertStatus(403);

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'estado' => '1']);
    }

    public function test_toggle_sin_autenticacion_redirige_a_login(): void
    {
        $proveedor = Proveedor::factory()->create(['estado' => '1']);

        $this->patch(route('proveedores.toggleStatus', $proveedor))
            ->assertRedirect(route('login'));
    }
}
