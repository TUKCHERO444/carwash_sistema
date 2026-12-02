<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\TicketIdentidadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

class TicketIdentidadTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private function cliente(array $atributos = []): Cliente
    {
        return Cliente::create(array_merge([
            'nombre' => 'Juan',
            'apellido_paterno' => 'Perez',
            'dni' => '12345678',
            'telefono' => '900000000',
        ], $atributos));
    }

    private function vehiculo(Cliente $cliente, string $placa = 'ABC123', array $atributos = []): Vehiculo
    {
        return Vehiculo::create(array_merge([
            'placa' => $placa,
            'cliente_id' => $cliente->id,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
        ], $atributos));
    }

    private function request(array $datos): Request
    {
        return Request::create('/', 'POST', $datos);
    }

    public function test_edicion_pendiente_actualiza_cliente_maestro_y_conserva_historial(): void
    {
        $cliente = $this->cliente();
        $vehiculo = $this->vehiculo($cliente);

        $lavado = Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
        ]);

        $resultado = app(TicketIdentidadService::class)->resolverEdicion(
            $this->request([
                'placa' => $vehiculo->placa,
                'nombre' => 'Juan Carlos',
                'dni' => $cliente->dni,
                'telefono' => '999999999',
            ]),
            $cliente,
            $vehiculo
        );

        $this->assertSame($cliente->id, $resultado['cliente']->id);
        $this->assertSame($vehiculo->placa, $resultado['vehiculo']->placa);
        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'nombre' => 'Juan Carlos',
            'telefono' => '999999999',
        ]);
        $this->assertSame($cliente->id, $lavado->fresh()->cliente_id);
    }

    public function test_edicion_pendiente_revincula_si_el_dni_pertenece_a_otro_cliente(): void
    {
        $actual = $this->cliente(['dni' => '11111111', 'nombre' => 'Juan']);
        $otro = $this->cliente(['dni' => '22222222', 'nombre' => 'Pedro']);
        $vehiculo = $this->vehiculo($actual);

        $otroLavado = Lavado::factory()->create([
            'cliente_id' => $actual->id,
            'vehiculo_id' => $vehiculo->placa,
        ]);

        $resultado = app(TicketIdentidadService::class)->resolverEdicion(
            $this->request([
                'placa' => $vehiculo->placa,
                'nombre' => 'Pedro',
                'dni' => '22222222',
            ]),
            $actual,
            $vehiculo
        );

        $this->assertSame($otro->id, $resultado['cliente']->id);
        $this->assertDatabaseHas('clientes', ['id' => $actual->id, 'nombre' => 'Juan']);
        $this->assertDatabaseHas('vehiculos', ['placa' => $vehiculo->placa, 'cliente_id' => $otro->id]);
        $this->assertSame($otro->id, $otroLavado->fresh()->cliente_id);
    }

    public function test_edicion_pendiente_corrige_placa_y_mueve_todos_los_tickets(): void
    {
        $cliente = $this->cliente();
        $vehiculo = $this->vehiculo($cliente, 'OLD123', ['vin' => 'VIN-OLD']);

        $lavado = Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'OLD123',
        ]);
        $cambio = CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => 'OLD123',
        ]);

        $resultado = app(TicketIdentidadService::class)->resolverEdicion(
            $this->request([
                'placa' => 'NEW123',
                'nombre' => $cliente->nombre,
                'dni' => $cliente->dni,
            ]),
            $cliente,
            $vehiculo
        );

        $this->assertSame('NEW123', $resultado['vehiculo']->placa);
        $this->assertDatabaseHas('lavados', ['id' => $lavado->id, 'vehiculo_id' => 'NEW123']);
        $this->assertDatabaseHas('cambio_aceites', ['id' => $cambio->id, 'vehiculo_id' => 'NEW123']);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'NEW123', 'vin' => 'VIN-OLD']);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'OLD123', 'vin' => null]);
    }

    public function test_edicion_pendiente_revincula_a_vehiculo_existente_y_su_dueno(): void
    {
        $clienteA = $this->cliente(['dni' => '11111111', 'nombre' => 'Ana']);
        $clienteB = $this->cliente(['dni' => '22222222', 'nombre' => 'Beto']);
        $vehiculoA = $this->vehiculo($clienteA, 'AAA111');
        $vehiculoB = $this->vehiculo($clienteB, 'BBB222');

        $resultado = app(TicketIdentidadService::class)->resolverEdicion(
            $this->request([
                'placa' => 'BBB222',
                'nombre' => 'Ana',
                'dni' => '11111111',
            ]),
            $clienteA,
            $vehiculoA
        );

        $this->assertSame($clienteB->id, $resultado['cliente']->id);
        $this->assertSame($vehiculoB->placa, $resultado['vehiculo']->placa);
    }

    public function test_confirmacion_solo_completa_campos_vacios(): void
    {
        $cliente = $this->cliente([
            'nombre' => 'Juan',
            'dni' => null,
            'telefono' => null,
        ]);
        $vehiculo = $this->vehiculo($cliente);

        $resultado = app(TicketIdentidadService::class)->resolverConfirmacion(
            $this->request([
                'placa' => $vehiculo->placa,
                'nombre' => 'Pedro',
                'dni' => '87654321',
                'telefono' => '988888888',
            ]),
            $cliente,
            $vehiculo
        );

        $this->assertSame('Juan', $resultado['cliente']->nombre);
        $this->assertSame('87654321', $resultado['cliente']->dni);
        $this->assertSame('988888888', $resultado['cliente']->telefono);
        $this->assertSame($vehiculo->placa, $resultado['vehiculo']->placa);
    }

    public function test_confirmacion_revincula_si_el_dni_vacio_pertenece_a_otro_cliente(): void
    {
        $actual = $this->cliente(['dni' => null, 'nombre' => 'Juan']);
        $existente = $this->cliente(['dni' => '22222222', 'nombre' => 'Pedro']);
        $vehiculo = $this->vehiculo($actual);

        $resultado = app(TicketIdentidadService::class)->resolverConfirmacion(
            $this->request([
                'placa' => $vehiculo->placa,
                'nombre' => 'Pedro',
                'dni' => '22222222',
            ]),
            $actual,
            $vehiculo
        );

        $this->assertSame($existente->id, $resultado['cliente']->id);
        $this->assertNull($actual->fresh()->dni);
        $this->assertSame($existente->id, $resultado['vehiculo']->fresh()->cliente_id);
    }

    public function test_edicion_confirmada_ignora_cambios_de_identidad(): void
    {
        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('acceso-ventas');

        $tipo = TipoVehiculo::factory()->create(['precio' => 50]);
        $trabajador = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($trabajador);

        $cliente = $this->cliente();
        $vehiculo = $this->vehiculo($cliente);

        $lavado = Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $tipo->id,
            'user_id' => $user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'confirmado',
        ]);

        $response = $this->actingAs($user)->put(route('lavados.update', $lavado), [
            'tipo_vehiculo_id' => $tipo->id,
            'placa' => 'HACK99',
            'nombre' => 'Intruso',
            'dni' => '99999999',
            'telefono' => '911111111',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => [$trabajador->id],
            'precio' => 50,
            'total' => 50,
            'metodo_pago' => 'efectivo',
            'servicios' => [],
        ]);

        $response->assertRedirect(route('lavados.show', $lavado));
        $this->assertSame($cliente->id, $lavado->fresh()->cliente_id);
        $this->assertSame($vehiculo->placa, $lavado->fresh()->vehiculo_id);
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'nombre' => 'Juan', 'dni' => '12345678']);
        $this->assertDatabaseMissing('vehiculos', ['placa' => 'HACK99']);
    }

    public function test_vistas_bloquean_la_identidad_cuando_corresponde(): void
    {
        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('acceso-ventas');

        $tipo = TipoVehiculo::factory()->create(['precio' => 50]);
        $cliente = $this->cliente();
        $vehiculo = $this->vehiculo($cliente);

        $pendiente = Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $tipo->id,
            'user_id' => $user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'pendiente',
        ]);

        $confirmado = Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $vehiculo->placa,
            'tipo_vehiculo_id' => $tipo->id,
            'user_id' => $user->id,
            'fecha' => now()->toDateString(),
            'precio' => 50,
            'total' => 50,
            'estado' => 'confirmado',
        ]);

        $this->actingAs($user)->get(route('lavados.edit', $pendiente))
            ->assertOk()
            ->assertSee('id="placa-opciones"', false);

        $this->actingAs($user)->get(route('lavados.edit', $confirmado))
            ->assertOk()
            ->assertDontSee('id="placa-opciones"', false)
            ->assertSee('Los datos del cliente y del vehículo no se pueden modificar aquí');

        $this->actingAs($user)->get(route('lavados.confirmar', $pendiente))
            ->assertOk()
            ->assertDontSee('id="placa-opciones"', false)
            ->assertSee('Solo puede completar los datos vacíos del cliente');
    }
}
