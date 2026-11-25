<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use App\Services\DniApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Consulta del cliente por DNI desde el formulario de vehículos:
 * primero los datos locales y, si el DNI no está registrado, la API.
 */
class VehiculoConsultaDniTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-vehiculos', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-vehiculos');
    }

    public function test_devuelve_los_datos_del_cliente_registrado(): void
    {
        $cliente = Cliente::factory()->create([
            'nombre' => 'Juan',
            'apellido_paterno' => 'Perez',
            'apellido_materno' => 'Gomez',
            'dni' => '12345678',
            'telefono' => '987654321',
        ]);

        $this->actingAs($this->user)
            ->getJson(route('vehiculos.consultarDni', ['dni' => '12345678']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.numero', '12345678')
            ->assertJsonPath('data.nombres', 'Juan')
            ->assertJsonPath('data.nombre_completo', 'Juan Perez Gomez')
            ->assertJsonPath('data.telefono', '987654321')
            ->assertJsonPath('data.registrado', true);
    }

    public function test_consulta_la_api_cuando_el_dni_no_esta_registrado(): void
    {
        $this->mock(DniApiService::class, function ($mock) {
            $mock->shouldReceive('buscarPorDni')
                ->once()
                ->with('87654321')
                ->andReturn([
                    'numero' => '87654321',
                    'nombres' => 'MARIA',
                    'apellido_paterno' => 'LOPEZ',
                    'apellido_materno' => 'DIAZ',
                    'nombre_completo' => 'MARIA LOPEZ DIAZ',
                ]);
        });

        $this->actingAs($this->user)
            ->getJson(route('vehiculos.consultarDni', ['dni' => '87654321']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nombres', 'MARIA')
            ->assertJsonPath('data.nombre_completo', 'MARIA LOPEZ DIAZ')
            ->assertJsonMissingPath('data.registrado');
    }

    public function test_rechaza_un_dni_invalido(): void
    {
        $this->actingAs($this->user)
            ->getJson(route('vehiculos.consultarDni', ['dni' => '123']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('dni');
    }

    public function test_requiere_permiso_de_vehiculos(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)
            ->getJson(route('vehiculos.consultarDni', ['dni' => '12345678']))
            ->assertStatus(403);
    }
}
