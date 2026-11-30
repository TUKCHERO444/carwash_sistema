<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * El CRUD de clientes debe aceptar la misma ficha mínima que los tickets:
 * solo el nombre es obligatorio; DNI y apellidos son opcionales.
 */
class ClienteCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-clientes', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-clientes');
    }

    public function test_crea_cliente_solo_con_nombre(): void
    {
        $this->actingAs($this->user)
            ->post(route('clientes.store'), ['nombre' => 'Juan'])
            ->assertRedirect(route('clientes.index'));

        $this->assertDatabaseHas('clientes', [
            'nombre' => 'Juan',
            'dni' => null,
            'apellido_paterno' => null,
            'apellido_materno' => null,
        ]);
    }

    public function test_rechaza_nombre_mayor_a_50(): void
    {
        $this->actingAs($this->user)
            ->post(route('clientes.store'), ['nombre' => str_repeat('A', 51)])
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('clientes', 0);
    }
}
