<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Feature: verificacion-placa-tickets.
 *
 * Cubre la guardia de servidor de los dos `store` de creación: una placa
 * existente debe usar al dueño actual, sin duplicar clientes ni reasignar
 * vehículos; los datos que no coinciden se rechazan.
 */
class VerificacionPlacaTicketTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private Trabajador $trabajador;

    private TipoVehiculo $tipoVehiculo;

    private Producto $producto;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        $this->trabajador = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($this->trabajador);

        $this->tipoVehiculo = TipoVehiculo::factory()->create(['precio' => 50]);
        $this->producto = Producto::factory()->conExistencias(10)->create([
            'precio_venta' => 35,
        ]);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function payloadLavado(array $overrides = []): array
    {
        return array_merge([
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'placa' => 'ABC123',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => [$this->trabajador->id],
        ], $overrides);
    }

    private function payloadCambio(array $overrides = []): array
    {
        return array_merge([
            'placa' => 'ABC123',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => [$this->trabajador->id],
            'productos' => [
                [
                    'producto_id' => $this->producto->id,
                    'cantidad' => 1,
                    'precio' => 35,
                    'total' => 35,
                ],
            ],
        ], $overrides);
    }

    private function clienteConVehiculo(array $datosCliente = [], string $placa = 'ABC123'): Cliente
    {
        $dueno = Cliente::factory()->create($datosCliente);
        Vehiculo::create(['placa' => $placa, 'cliente_id' => $dueno->id]);

        return $dueno;
    }

    // ─── Lavados ────────────────────────────────────────────────────────────

    public function test_lavado_con_placa_nueva_crea_cliente_y_vehiculo(): void
    {
        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado(['nombre' => 'Juan Pérez']))
            ->assertRedirect(route('lavados.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123']);
        $this->assertDatabaseHas('lavados', ['vehiculo_id' => 'ABC123', 'estado' => 'pendiente']);
    }

    public function test_lavado_con_placa_existente_sin_dni_reutiliza_al_dueno(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan Pérez', 'dni' => null]);

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado(['nombre' => 'Juan Pérez']))
            ->assertRedirect(route('lavados.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
        $this->assertDatabaseHas('lavados', ['cliente_id' => $dueno->id, 'vehiculo_id' => 'ABC123']);
    }

    public function test_lavado_con_dni_coincidente_no_sobrescribe_el_nombre_del_titular(): void
    {
        $dueno = $this->clienteConVehiculo([
            'nombre' => 'Titular Real',
            'dni' => '12345678',
        ]);

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([
                'nombre' => 'Nombre Erróneo',
                'dni' => '12345678',
            ]))
            ->assertRedirect(route('lavados.index'));

        $this->assertSame('Titular Real', $dueno->refresh()->nombre);
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('lavados', ['cliente_id' => $dueno->id]);
    }

    public function test_lavado_con_placa_existente_y_datos_distintos_es_rechazado(): void
    {
        $dueno = $this->clienteConVehiculo([
            'nombre' => 'Titular Real',
            'dni' => '12345678',
        ]);

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([
                'nombre' => 'Otra Persona',
                'dni' => '87654321',
            ]))
            ->assertSessionHasErrors('placa');

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('lavados', 0);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
        $this->assertSame('Titular Real', $dueno->refresh()->nombre);
    }

    public function test_lavado_con_cliente_fantasma_completa_ese_mismo_cliente(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => null, 'dni' => null, 'telefono' => null]);

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([
                'nombre' => 'Nuevo Nombre',
                'dni' => '12345678',
                'telefono' => '987654321',
            ]))
            ->assertRedirect(route('lavados.index'));

        $dueno->refresh();

        $this->assertDatabaseCount('clientes', 1);
        $this->assertSame('Nuevo Nombre', $dueno->nombre);
        $this->assertSame('12345678', $dueno->dni);
        $this->assertSame('987654321', $dueno->telefono);
        $this->assertDatabaseHas('lavados', ['cliente_id' => $dueno->id, 'vehiculo_id' => 'ABC123']);
    }

    // ─── Cambio de aceite ───────────────────────────────────────────────────

    public function test_cambio_aceite_con_placa_nueva_crea_cliente_y_vehiculo(): void
    {
        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio(['nombre' => 'Juan Pérez']))
            ->assertRedirect(route('cambio-aceite.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123']);
        $this->assertDatabaseHas('cambio_aceites', ['vehiculo_id' => 'ABC123', 'estado' => 'pendiente']);
    }

    public function test_cambio_aceite_con_placa_existente_sin_dni_reutiliza_al_dueno(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan Pérez', 'dni' => null]);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio(['nombre' => 'Juan Pérez']))
            ->assertRedirect(route('cambio-aceite.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
        $this->assertDatabaseHas('cambio_aceites', ['cliente_id' => $dueno->id, 'vehiculo_id' => 'ABC123']);
    }

    public function test_cambio_aceite_con_dni_coincidente_no_sobrescribe_el_nombre_del_titular(): void
    {
        $dueno = $this->clienteConVehiculo([
            'nombre' => 'Titular Real',
            'dni' => '12345678',
        ]);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio([
                'nombre' => 'Nombre Erróneo',
                'dni' => '12345678',
            ]))
            ->assertRedirect(route('cambio-aceite.index'));

        $this->assertSame('Titular Real', $dueno->refresh()->nombre);
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('cambio_aceites', ['cliente_id' => $dueno->id]);
    }

    public function test_cambio_aceite_con_placa_existente_y_datos_distintos_es_rechazado(): void
    {
        $dueno = $this->clienteConVehiculo([
            'nombre' => 'Titular Real',
            'dni' => '12345678',
        ]);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio([
                'nombre' => 'Otra Persona',
                'dni' => '87654321',
            ]))
            ->assertSessionHasErrors('placa');

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('cambio_aceites', 0);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
        $this->assertSame('Titular Real', $dueno->refresh()->nombre);
    }

    public function test_cambio_aceite_con_cliente_fantasma_completa_ese_mismo_cliente(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => null, 'dni' => null, 'telefono' => null]);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio([
                'nombre' => 'Nuevo Nombre',
                'dni' => '12345678',
                'telefono' => '987654321',
            ]))
            ->assertRedirect(route('cambio-aceite.index'));

        $dueno->refresh();

        $this->assertDatabaseCount('clientes', 1);
        $this->assertSame('Nuevo Nombre', $dueno->nombre);
        $this->assertSame('12345678', $dueno->dni);
        $this->assertSame('987654321', $dueno->telefono);
        $this->assertDatabaseHas('cambio_aceites', ['cliente_id' => $dueno->id, 'vehiculo_id' => 'ABC123']);
    }
}
