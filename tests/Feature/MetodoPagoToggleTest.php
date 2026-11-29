<?php

namespace Tests\Feature;

use App\Models\MetodoPago;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Activación/inactivación de métodos de pago desde el listado.
 */
class MetodoPagoToggleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-metodos-pago', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-metodos-pago');
    }

    public function test_toggle_invierte_el_estado_y_devuelve_json(): void
    {
        $metodo = MetodoPago::create([
            'codigo' => 'plin',
            'nombre' => 'Plin',
            'activo' => true,
            'orden' => 4,
        ]);

        $this->actingAs($this->user)
            ->patchJson(route('metodos-pago.toggleStatus', $metodo))
            ->assertOk()
            ->assertJson(['success' => true, 'activo' => false]);

        $this->assertDatabaseHas('metodos_pago', ['id' => $metodo->id, 'activo' => false]);

        $this->actingAs($this->user)
            ->patchJson(route('metodos-pago.toggleStatus', $metodo))
            ->assertOk()
            ->assertJson(['success' => true, 'activo' => true]);

        $this->assertDatabaseHas('metodos_pago', ['id' => $metodo->id, 'activo' => true]);
    }

    public function test_index_muestra_el_boton_de_toggle(): void
    {
        $metodo = MetodoPago::create(['codigo' => 'plin', 'nombre' => 'Plin', 'activo' => true]);

        $this->actingAs($this->user)
            ->get(route('metodos-pago.index'))
            ->assertOk()
            ->assertSee('data-toggle-status', false)
            ->assertSee(route('metodos-pago.toggleStatus', $metodo), false);
    }

    public function test_toggle_sin_permiso_retorna_403_sin_cambiar(): void
    {
        $metodo = MetodoPago::create(['codigo' => 'plin', 'nombre' => 'Plin', 'activo' => true]);

        $this->actingAs(User::factory()->create())
            ->patchJson(route('metodos-pago.toggleStatus', $metodo))
            ->assertStatus(403);

        $this->assertDatabaseHas('metodos_pago', ['id' => $metodo->id, 'activo' => true]);
    }

    public function test_toggle_sin_autenticacion_redirige_a_login(): void
    {
        $metodo = MetodoPago::create(['codigo' => 'plin', 'nombre' => 'Plin']);

        $this->patch(route('metodos-pago.toggleStatus', $metodo))
            ->assertRedirect(route('login'));
    }
}
