<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\CustomerUserLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Listado de cuentas web dentro de Clientes (opción A).
 */
class ClienteCuentasWebTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-clientes', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Cliente', 'guard_name' => 'web']);

        $this->actor = User::factory()->create();
        $this->actor->givePermissionTo('acceso-clientes');
        $this->actingAs($this->actor);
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

    private function cuenta(Cliente $cliente, array $atributos = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Cuenta '.fake()->unique()->numerify('####'),
            'email' => fake()->unique()->safeEmail(),
            'activo' => true,
            'status' => 'ACTIVE',
            'email_verified_at' => now(),
            'last_login_at' => now(),
            'locked_until' => null,
        ], $atributos));

        $user->assignRole('Cliente');

        CustomerUserLink::create([
            'user_id' => $user->id,
            'cliente_id' => $cliente->id,
        ]);

        return $user;
    }

    public function test_listado_muestra_cuentas_web_y_excluye_clientes_sin_cuenta(): void
    {
        $conCuenta = $this->cliente(['nombre' => 'Cliente Con Cuenta']);
        $cuenta = $this->cuenta($conCuenta, ['email' => 'con.cuenta@example.com']);

        $sinCuenta = $this->cliente(['nombre' => 'Cliente Sin Cuenta']);

        $this->get(route('clientes.cuentasWeb'))
            ->assertOk()
            ->assertSee('Cuentas web')
            ->assertSee('Cliente Con Cuenta')
            ->assertSee('con.cuenta@example.com')
            ->assertSee('Activa')
            ->assertDontSee('Cliente Sin Cuenta')
            ->assertViewHas('cuentas', fn ($items) => $items->count() === 1 && $items->first()->is($conCuenta));
    }

    public function test_filtra_por_estado_y_busca_por_correo(): void
    {
        $activa = $this->cliente(['nombre' => 'Cuenta Activa']);
        $this->cuenta($activa, ['email' => 'activa@example.com']);

        $pendiente = $this->cliente(['nombre' => 'Cuenta Pendiente']);
        $this->cuenta($pendiente, [
            'email' => 'pendiente@example.com',
            'status' => 'PENDING_EMAIL_VERIFICATION',
            'email_verified_at' => null,
        ]);

        $inactiva = $this->cliente(['nombre' => 'Cuenta Inactiva']);
        $this->cuenta($inactiva, ['email' => 'inactiva@example.com', 'activo' => false]);

        $bloqueada = $this->cliente(['nombre' => 'Cuenta Bloqueada']);
        $this->cuenta($bloqueada, [
            'email' => 'bloqueada@example.com',
            'locked_until' => now()->addMinutes(15),
        ]);

        $this->get(route('clientes.cuentasWeb', ['estado' => 'activa']))
            ->assertOk()
            ->assertSee('Cuenta Activa')
            ->assertDontSee('Cuenta Pendiente');

        $this->get(route('clientes.cuentasWeb', ['estado' => 'pendiente']))
            ->assertOk()
            ->assertSee('Cuenta Pendiente')
            ->assertDontSee('Cuenta Activa');

        $this->get(route('clientes.cuentasWeb', ['estado' => 'inactiva']))
            ->assertOk()
            ->assertSee('Cuenta Inactiva')
            ->assertDontSee('Cuenta Activa');

        $this->get(route('clientes.cuentasWeb', ['estado' => 'bloqueada']))
            ->assertOk()
            ->assertSee('Cuenta Bloqueada')
            ->assertDontSee('Cuenta Activa');

        $this->get(route('clientes.cuentasWeb', ['q' => 'pendiente@example.com']))
            ->assertOk()
            ->assertSee('Cuenta Pendiente')
            ->assertDontSee('Cuenta Activa');
    }

    public function test_listado_de_clientes_muestra_el_estado_de_la_cuenta_web(): void
    {
        $conCuenta = $this->cliente(['nombre' => 'Cliente Con Estado']);
        $this->cuenta($conCuenta);

        $sinCuenta = $this->cliente(['nombre' => 'Cliente Sin Estado']);

        $this->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('Cliente Con Estado')
            ->assertSee('Activa')
            ->assertSee('Cliente Sin Estado')
            ->assertSee('Sin cuenta');
    }

    public function test_usuario_sin_permiso_no_accede_al_listado_de_cuentas(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->get(route('clientes.cuentasWeb'))
            ->assertRedirect(route('dashboard'));
    }
}
