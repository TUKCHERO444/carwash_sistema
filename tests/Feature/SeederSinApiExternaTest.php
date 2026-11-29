<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\ClienteVehiculoService;
use Database\Seeders\ClienteSeeder;
use Database\Seeders\VehiculoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Regresión del gasto de tokens en datos de demostración.
 *
 * El seeder de vehículos crea placas ficticias directamente en la base, sin
 * llamar a la API. El flujo de tickets solo debe consultar `VehiculoApiService`
 * cuando la placa NO existe localmente; de lo contrario, cada confirmación o
 * refresh de un ticket demo gastaría tokens por datos que ya están guardados.
 */
class SeederSinApiExternaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_seed_completo_no_realiza_llamadas_http_externas(): void
    {
        $this->configurarApi();

        Http::fake();

        $this->seed();

        Http::assertNothingSent();
        $this->assertGreaterThan(0, Vehiculo::count(), 'El seed debe crear vehículos ficticios.');
    }

    public function test_un_vehiculo_sembrado_no_consulta_la_api(): void
    {
        $this->configurarApi();

        Http::fake();

        $this->seed(ClienteSeeder::class);
        $this->seed(VehiculoSeeder::class);

        Http::assertNothingSent();

        $vehiculo = Vehiculo::query()->firstOrFail();

        // Servicio real con conApi=true: al existir la placa localmente, no
        // debe tocar la API aunque se solicite el enriquecimiento.
        $servicio = app(ClienteVehiculoService::class);
        $resultado = $servicio->obtenerVehiculo($vehiculo->placa, $vehiculo->cliente_id, true);

        $this->assertSame($vehiculo->placa, $resultado->placa);
        Http::assertNothingSent();
    }

    public function test_consultar_placa_desde_la_ui_usa_el_registro_local_sin_api(): void
    {
        $this->configurarApi();

        Http::fake();

        $this->seed(ClienteSeeder::class);
        $this->seed(VehiculoSeeder::class);

        Permission::firstOrCreate(['name' => 'acceso-vehiculos', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->givePermissionTo('acceso-vehiculos');

        $vehiculo = Vehiculo::query()->firstOrFail();

        $this->actingAs($user)
            ->get(route('vehiculos.consultarPlaca', ['placa' => $vehiculo->placa]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.placa', $vehiculo->placa);

        Http::assertNothingSent();
    }

    public function test_una_placa_nueva_si_consulta_la_api_una_sola_vez(): void
    {
        $this->configurarApi();

        Http::fake([
            'https://api.json.pe/api/placa' => Http::response([
                'success' => true,
                'data' => [
                    'placa' => 'NVA123',
                    'marca' => 'Toyota',
                    'modelo' => 'Yaris',
                    'serie' => 'SERIE001',
                    'color' => 'Rojo',
                    'motor' => 'MOTOR1',
                    'vin' => 'VIN001',
                ],
            ]),
        ]);

        $cliente = Cliente::factory()->create();

        $vehiculo = app(ClienteVehiculoService::class)
            ->obtenerVehiculo('NVA123', $cliente->id, true);

        Http::assertSentCount(1);
        $this->assertSame('NVA123', $vehiculo->placa);
        $this->assertSame('Toyota', $vehiculo->marca);
    }

    /**
     * Configura una URL y token reales de prueba. Así los asserts de "no se
     * envió nada" detectan de verdad una consulta: sin esta configuración el
     * servicio se saltaría la API por falta de credenciales y ocultaría la
     * regresión.
     */
    private function configurarApi(): void
    {
        config([
            'services.vehicle_api.url' => 'https://api.json.pe/api/placa',
            'services.vehicle_api.token' => 'token-de-prueba',
            'services.dni_api.url' => 'https://api.json.pe/api/dni',
            'services.dni_api.token' => 'token-de-prueba',
        ]);
    }
}
