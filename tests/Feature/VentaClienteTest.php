<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\ClienteGenericoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Cliente en ventas: DNI, alta inline y cliente genérico.
 */
class VentaClienteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ventas', 'acceso-clientes'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        $this->producto = Producto::factory()->create([
            'precio_venta' => 35.00,
            'stock' => 100,
            'inventario' => 100,
            'activo' => true,
        ]);

        Caja::factory()->abierta()->create();
    }

    public function test_el_formulario_muestra_el_bloque_cliente_y_el_generico(): void
    {
        $response = $this->actingAs($this->user)->get(route('ventas.create'));

        $response->assertOk()
            ->assertSee('Cliente genérico')
            ->assertSee('ventaCliente')
            ->assertSee('00000001');
    }

    public function test_buscar_dni_devuelve_el_cliente_local(): void
    {
        $cliente = Cliente::create([
            'dni' => '12345678',
            'nombre' => 'Juan',
            'apellido_paterno' => 'Pérez',
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('tickets.consultarDni', ['dni' => '12345678']));

        $response->assertOk()
            ->assertJsonPath('data.cliente_id', $cliente->id)
            ->assertJsonPath('data.registrado', true);
    }

    public function test_alta_de_cliente_desde_la_venta(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('ventas.cliente.store'), [
            'dni' => '87654321',
            'nombre' => 'María',
            'apellido_paterno' => 'Quispe',
            'telefono' => '987654321',
        ]);

        $response->assertOk()
            ->assertJsonPath('cliente.dni', '87654321')
            ->assertJsonPath('cliente.generico', false);

        $this->assertDatabaseHas('clientes', [
            'dni' => '87654321',
            'nombre' => 'María',
        ]);
    }

    public function test_alta_duplicada_devuelve_el_cliente_existente(): void
    {
        $cliente = Cliente::create(['dni' => '11112222', 'nombre' => 'Ana']);

        $response = $this->actingAs($this->user)->postJson(route('ventas.cliente.store'), [
            'dni' => '11112222',
            'nombre' => 'Otro nombre',
        ]);

        $response->assertOk()->assertJsonPath('cliente.id', $cliente->id);
        $this->assertSame(1, Cliente::where('dni', '11112222')->count());
    }

    public function test_alta_con_dni_generico_devuelve_el_generico(): void
    {
        $response = $this->actingAs($this->user)->postJson(route('ventas.cliente.store'), [
            'dni' => Cliente::DNI_GENERICO,
            'nombre' => 'Cualquiera',
        ]);

        $response->assertOk()
            ->assertJsonPath('cliente.generico', true)
            ->assertJsonPath('cliente.dni', Cliente::DNI_GENERICO);

        $this->assertSame(1, Cliente::where('dni', Cliente::DNI_GENERICO)->count());
    }

    public function test_venta_con_cliente_real_guarda_el_cliente(): void
    {
        $cliente = Cliente::create(['dni' => '33334444', 'nombre' => 'Pedro']);

        $response = $this->actingAs($this->user)->post(route('ventas.store'), [
            'cliente_id' => $cliente->id,
            'subtotal' => 70.00,
            'total' => 70.00,
            'metodo_pago' => 'efectivo',
            'productos' => $this->linea(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ventas', ['cliente_id' => $cliente->id]);
    }

    public function test_venta_con_cliente_generico_guarda_el_cliente(): void
    {
        $generico = Cliente::generico();

        $response = $this->actingAs($this->user)->post(route('ventas.store'), [
            'cliente_id' => $generico->id,
            'subtotal' => 70.00,
            'total' => 70.00,
            'metodo_pago' => 'efectivo',
            'productos' => $this->linea(),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('ventas', ['cliente_id' => $generico->id]);
    }

    public function test_venta_sin_cliente_es_rechazada(): void
    {
        $response = $this->actingAs($this->user)->post(route('ventas.store'), [
            'subtotal' => 70.00,
            'total' => 70.00,
            'metodo_pago' => 'efectivo',
            'productos' => $this->linea(),
        ]);

        $response->assertSessionHasErrors('cliente_id');
        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_ticket_muestra_nombre_y_dni_del_cliente_real(): void
    {
        $cliente = Cliente::create(['dni' => '55556666', 'nombre' => 'Lucía']);
        $venta = Venta::factory()->create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('ventas.ticket', $venta));

        $response->assertOk()
            ->assertSee('Lucía')
            ->assertSee('55556666');
    }

    public function test_ticket_del_generico_no_imprime_el_dni_00000001(): void
    {
        $generico = Cliente::generico();
        $venta = Venta::factory()->create([
            'cliente_id' => $generico->id,
            'user_id' => $this->user->id,
        ]);

        $response = $this->actingAs($this->user)->get(route('ventas.ticket', $venta));

        $response->assertOk()
            ->assertSee('Cliente genérico')
            ->assertDontSee('00000001');
    }

    public function test_el_cliente_generico_no_se_puede_editar_ni_eliminar(): void
    {
        $this->user->givePermissionTo('acceso-clientes');
        $generico = Cliente::generico();

        $this->actingAs($this->user)
            ->put(route('clientes.update', $generico), ['nombre' => 'Cambiado'])
            ->assertSessionHas('error');

        $this->actingAs($this->user)
            ->delete(route('clientes.destroy', $generico))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('clientes', [
            'id' => $generico->id,
            'dni' => Cliente::DNI_GENERICO,
            'nombre' => 'Cliente genérico',
        ]);
    }

    public function test_usuario_sin_acceso_ventas_no_puede_crear_cliente(): void
    {
        $otro = User::factory()->create();

        $this->actingAs($otro)
            ->postJson(route('ventas.cliente.store'), [
                'dni' => '99998888',
                'nombre' => 'Sin permiso',
            ])
            ->assertForbidden();
    }

    public function test_el_seeder_del_generico_es_idempotente(): void
    {
        $this->seed(ClienteGenericoSeeder::class);
        $this->seed(ClienteGenericoSeeder::class);

        $this->assertSame(1, Cliente::where('dni', Cliente::DNI_GENERICO)->count());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function linea(): array
    {
        return [[
            'producto_id' => $this->producto->id,
            'cantidad' => 2,
            'precio_unitario' => 35.00,
            'subtotal' => 70.00,
        ]];
    }
}
