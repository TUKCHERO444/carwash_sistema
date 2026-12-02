<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class VehiculoCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-vehiculos', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-vehiculos');
        $this->cliente = Cliente::factory()->create([
            'nombre' => 'Juan Perez',
            'dni' => '12345678',
            'telefono' => '987654321',
        ]);
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'placa' => 'ABC123',
            'dni' => $this->cliente->dni,
            'nombre' => $this->cliente->nombre,
            'telefono' => $this->cliente->telefono,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
            'serie' => 'SERIE001',
            'color' => 'Rojo',
            'motor' => 'MOTOR1',
            'vin' => 'VIN12345',
        ], $overrides);
    }

    /**
     * Crea el vehículo directamente en BD (sin pasar por el controlador).
     */
    private function crearVehiculo(array $overrides = []): Vehiculo
    {
        return Vehiculo::create(array_merge([
            'placa' => 'ABC123',
            'cliente_id' => $this->cliente->id,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
            'serie' => 'SERIE001',
            'color' => 'Rojo',
            'motor' => 'MOTOR1',
            'vin' => 'VIN12345',
        ], $overrides));
    }

    public function test_index_renders_vehiculos_list(): void
    {
        $this->crearVehiculo();

        $this->actingAs($this->user)
            ->get(route('vehiculos.index'))
            ->assertOk()
            ->assertSee('ABC123')
            ->assertSee($this->cliente->nombre);
    }

    public function test_store_creates_automotor_and_redirects(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload());

        $response->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'ABC123',
            'cliente_id' => $this->cliente->id,
            'marca' => 'Toyota',
            'vin' => 'VIN12345',
        ]);
    }

    public function test_store_limpia_el_modelo_autocompletado_con_caracteres_invisibles(): void
    {
        // La API de placas devuelve a veces espacios duros o saltos de línea
        // que el regex rechazaba aunque el valor se viera correcto.
        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload([
                'placa' => 'WX2001',
                'modelo' => "WX200GY8M\u{00A0}",
            ]));

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'WX2001',
            'modelo' => 'WX200GY8M',
        ]);
    }

    public function test_store_normalizes_placa_to_uppercase(): void
    {
        $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload(['placa' => 'abc123']));

        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123']);
    }

    public function test_store_requires_placa(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload(['placa' => '']));

        $response->assertSessionHasErrors('placa');
    }

    public function test_store_requires_nombre_del_cliente(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload(['nombre' => '']));

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseCount('vehiculos', 0);
    }

    public function test_store_con_dni_no_registrado_crea_el_cliente(): void
    {
        $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload([
                'placa' => 'NEW123',
                'dni' => '87654321',
                'nombre' => 'Maria Lopez',
                'telefono' => '912345678',
            ]))
            ->assertRedirect(route('vehiculos.index'));

        $cliente = Cliente::where('dni', '87654321')->firstOrFail();

        $this->assertSame('Maria Lopez', $cliente->nombre);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'NEW123', 'cliente_id' => $cliente->id]);
    }

    public function test_store_con_dni_existente_reutiliza_el_cliente(): void
    {
        $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload(['placa' => 'REU123']))
            ->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'REU123', 'cliente_id' => $this->cliente->id]);
    }

    public function test_update_sin_dni_actualiza_el_cliente_actual_sin_duplicarlo(): void
    {
        $vehiculo = $this->crearVehiculo();

        $this->actingAs($this->user)
            ->put(route('vehiculos.update', $vehiculo), $this->validPayload([
                'dni' => '',
                'nombre' => 'Juan Actualizado',
                'telefono' => '',
            ]))
            ->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseCount('clientes', 1);
        $this->assertSame('Juan Actualizado', $this->cliente->fresh()->nombre);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $this->cliente->id]);
    }

    public function test_update_con_dni_de_otro_cliente_reasigna_el_vehiculo(): void
    {
        $vehiculo = $this->crearVehiculo();

        $otro = Cliente::factory()->create([
            'nombre' => 'Pedro Otro',
            'dni' => '11112222',
            'telefono' => '900000000',
        ]);

        $this->actingAs($this->user)
            ->put(route('vehiculos.update', $vehiculo), $this->validPayload([
                'dni' => $otro->dni,
                'nombre' => $otro->nombre,
                'telefono' => $otro->telefono,
            ]))
            ->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC123', 'cliente_id' => $otro->id]);
    }

    public function test_los_formularios_consultan_el_dni_en_lugar_de_elegir_un_cliente(): void
    {
        $vehiculo = $this->crearVehiculo();

        foreach ([route('vehiculos.create'), route('vehiculos.edit', $vehiculo)] as $url) {
            $this->actingAs($this->user)
                ->get($url)
                ->assertOk()
                ->assertSee('id="dni"', false)
                ->assertSee('id="btn-consultar-dni"', false)
                ->assertSee('name="nombre"', false)
                ->assertDontSee('name="cliente_id"', false);
        }
    }

    public function test_placa_is_unique(): void
    {
        $this->crearVehiculo();

        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload());

        $response->assertSessionHasErrors('placa');
        $this->assertDatabaseCount('vehiculos', 1);
    }

    public function test_vin_is_unique(): void
    {
        $this->crearVehiculo();

        $response = $this->actingAs($this->user)
            ->post(route('vehiculos.store'), $this->validPayload(['placa' => 'XYZ999']));

        $response->assertSessionHasErrors('vin');
        $this->assertDatabaseCount('vehiculos', 1);
    }

    public function test_update_modifies_automotor_fields(): void
    {
        $vehiculo = $this->crearVehiculo();

        $this->actingAs($this->user)
            ->put(route('vehiculos.update', $vehiculo), $this->validPayload([
                'marca' => 'Nissan',
                'modelo' => 'Sentra',
                'vin' => 'VIN99999',
            ]));

        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'ABC123',
            'marca' => 'Nissan',
            'modelo' => 'Sentra',
            'vin' => 'VIN99999',
        ]);
    }

    public function test_destroy_deletes_automotor(): void
    {
        $vehiculo = $this->crearVehiculo();

        $this->actingAs($this->user)
            ->delete(route('vehiculos.destroy', $vehiculo))
            ->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseMissing('vehiculos', ['placa' => 'ABC123']);
    }

    public function test_rechaza_nombre_de_dueno_mayor_a_50(): void
    {
        $response = $this->actingAs($this->user)->post(route('vehiculos.store'), $this->validPayload([
            'nombre' => str_repeat('A', 51),
        ]));

        $response->assertSessionHasErrors('nombre');
        $this->assertDatabaseCount('vehiculos', 0);
    }

    public function test_unauthenticated_user_is_redirected(): void
    {
        $this->get(route('vehiculos.index'))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_redirected(): void
    {
        $noPerm = User::factory()->create();

        $this->actingAs($noPerm)
            ->get(route('vehiculos.index'))
            ->assertRedirect(route('dashboard'));
    }
}
