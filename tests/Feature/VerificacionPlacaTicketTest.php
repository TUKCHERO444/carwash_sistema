<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\Producto;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\VehiculoApiService;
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

    private function lavadoPendiente(Cliente $cliente, Vehiculo $vehiculo): Lavado
    {
        return Lavado::create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $this->tipoVehiculo->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'user_id' => $this->user->id,
            'estado' => 'pendiente',
        ]);
    }

    private function cambioPendiente(Cliente $cliente, Vehiculo $vehiculo): CambioAceite
    {
        $cambio = CambioAceite::create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'fecha' => now()->toDateString(),
            'precio' => 35,
            'total' => 35,
            'user_id' => $this->user->id,
            'estado' => 'pendiente',
        ]);

        $cambio->productos()->attach($this->producto->id, [
            'cantidad' => 1,
            'precio' => 35,
            'total' => 35,
        ]);

        return $cambio;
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

    public function test_lavado_sin_nombre_no_crea_cliente_ni_ticket(): void
    {
        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado())
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('vehiculos', 0);
        $this->assertDatabaseCount('lavados', 0);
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

    public function test_cambio_aceite_sin_nombre_no_crea_cliente_ni_ticket(): void
    {
        $this->actingAs($this->user)
            ->post(route('cambio-aceite.store'), $this->payloadCambio())
            ->assertSessionHasErrors('nombre');

        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('vehiculos', 0);
        $this->assertDatabaseCount('cambio_aceites', 0);
    }

    public function test_placa_con_guion_se_canoniza_y_la_api_completa_el_vehiculo(): void
    {
        $this->mock(VehiculoApiService::class, function ($mock) {
            $mock->shouldReceive('buscarPorPlaca')
                ->once()
                ->with('ABC123')
                ->andReturn([
                    'marca' => 'Toyota',
                    'modelo' => 'Corolla',
                    'serie' => 'SERIE1',
                    'color' => 'Rojo',
                    'motor' => 'MOTOR1',
                    'vin' => 'VIN1',
                ]);
        });

        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([
                'placa' => 'abc-123',
                'nombre' => 'Juan Pérez',
            ]))
            ->assertRedirect(route('lavados.index'));

        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'ABC123',
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
            'serie' => 'SERIE1',
            'color' => 'Rojo',
            'motor' => 'MOTOR1',
            'vin' => 'VIN1',
        ]);
        $this->assertDatabaseHas('lavados', ['vehiculo_id' => 'ABC123']);
    }

    public function test_nombre_completo_se_guarda_en_tres_columnas_y_se_muestra(): void
    {
        $this->actingAs($this->user)
            ->post(route('lavados.store'), $this->payloadLavado([
                'nombre' => 'Juan',
                'apellido_paterno' => 'Pérez',
                'apellido_materno' => 'Gómez',
            ]))
            ->assertRedirect(route('lavados.index'));

        $cliente = Cliente::where('nombre', 'Juan')->firstOrFail();
        $this->assertSame('Pérez', $cliente->apellido_paterno);
        $this->assertSame('Gómez', $cliente->apellido_materno);

        $lavado = Lavado::firstOrFail();
        $this->get(route('lavados.ticket', $lavado))
            ->assertOk()
            ->assertSee('Juan Pérez Gómez');
    }

    public function test_update_lavado_sin_nombre_es_rechazado(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $lavado = $this->lavadoPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->put(route('lavados.update', $lavado), $this->payloadLavado([
                'precio' => 50,
                'total' => 50,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_lavado_sin_dni_no_duplica_cliente(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $lavado = $this->lavadoPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->put(route('lavados.update', $lavado), $this->payloadLavado([
                'nombre' => 'Juan',
                'precio' => 50,
                'total' => 50,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertRedirect(route('lavados.confirmar', $lavado));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
    }

    public function test_confirmar_lavado_sin_nombre_es_rechazado(): void
    {
        Caja::factory()->abierta()->create();
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $lavado = $this->lavadoPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->post(route('lavados.procesarConfirmacion', $lavado), $this->payloadLavado([
                'precio' => 50,
                'total' => 50,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_cambio_sin_nombre_es_rechazado(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $cambio = $this->cambioPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->put(route('cambio-aceite.update', $cambio), $this->payloadCambio([
                'precio' => 35,
                'total' => 35,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertSessionHasErrors('nombre');
    }

    public function test_update_cambio_sin_dni_no_duplica_cliente(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $cambio = $this->cambioPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->put(route('cambio-aceite.update', $cambio), $this->payloadCambio([
                'nombre' => 'Juan',
                'precio' => 35,
                'total' => 35,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertRedirect(route('cambio-aceite.show', $cambio));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $dueno->id]);
    }

    public function test_confirmar_cambio_sin_nombre_es_rechazado(): void
    {
        Caja::factory()->abierta()->create();
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $cambio = $this->cambioPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->post(route('cambio-aceite.procesarConfirmacion', $cambio), $this->payloadCambio([
                'precio' => 35,
                'total' => 35,
                'metodo_pago' => 'efectivo',
            ]))
            ->assertSessionHasErrors('nombre');
    }

    public function test_actualizar_ticket_cambio_sin_nombre_es_rechazado(): void
    {
        $dueno = $this->clienteConVehiculo(['nombre' => 'Juan', 'dni' => null]);
        $vehiculo = $dueno->vehiculos()->firstOrFail();
        $cambio = $this->cambioPendiente($dueno, $vehiculo);

        $this->actingAs($this->user)
            ->put(route('cambio-aceite.actualizarTicket', $cambio), $this->payloadCambio())
            ->assertSessionHasErrors('nombre');
    }

    public function test_vistas_create_muestran_nombre_obligatorio_y_boton_dni(): void
    {
        $this->actingAs($this->user)
            ->get(route('lavados.create'))
            ->assertOk()
            ->assertSee('id="btn-consultar-dni"', false)
            ->assertSee('name="apellido_paterno"', false)
            ->assertSee('maxlength="50"', false)
            ->assertSee('bg-surface', false)
            ->assertSee('input-main', false);

        $this->actingAs($this->user)
            ->get(route('cambio-aceite.create'))
            ->assertOk()
            ->assertSee('id="btn-consultar-dni"', false)
            ->assertSee('name="apellido_paterno"', false)
            ->assertSee('bg-surface', false)
            ->assertSee('input-main', false);
    }
}
