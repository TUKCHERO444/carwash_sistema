<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProveedorConsultarRucTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-proveedores', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-proveedores');

        config([
            'services.ruc_api.url' => 'https://api.json.pe/api/ruc',
            'services.ruc_api.token' => 'token-de-prueba',
        ]);
    }

    public function test_consulta_ruc_devuelve_datos_mapeados(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => true,
                'data' => [
                    'ruc' => '20123456789',
                    'razon_social' => 'DISTRIBUIDORA ANDINA S.A.C.',
                    'direccion' => 'AV. REPUBLICA DE PANAMA 3721',
                    'estado' => 'ACTIVO',
                    'condicion' => 'HABIDO',
                ],
            ]),
        ]);

        $this->actingAs($this->user)
            ->getJson(route('proveedores.consultarRuc', ['ruc' => '20123456789']))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'ruc' => '20123456789',
                    'razon_social' => 'DISTRIBUIDORA ANDINA S.A.C.',
                    'direccion' => 'AV. REPUBLICA DE PANAMA 3721',
                    'estado_tributario' => 'ACTIVO',
                    'condicion' => 'HABIDO',
                ],
            ]);
    }

    public function test_consulta_sin_resultado_devuelve_data_vacia_sin_bloquear(): void
    {
        Http::fake([
            'https://api.json.pe/api/ruc' => Http::response([
                'success' => false,
                'data' => null,
            ]),
        ]);

        $this->actingAs($this->user)
            ->getJson(route('proveedores.consultarRuc', ['ruc' => '20123456789']))
            ->assertOk()
            ->assertJson(['success' => true, 'data' => []]);
    }

    public function test_consulta_rechaza_ruc_con_formato_invalido(): void
    {
        $this->actingAs($this->user)
            ->getJson(route('proveedores.consultarRuc', ['ruc' => '123']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('ruc');

        Http::assertNothingSent();
    }

    public function test_consulta_requiere_permiso_de_proveedores(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('proveedores.consultarRuc', ['ruc' => '20123456789']))
            ->assertRedirect(route('dashboard'));
    }

    public function test_formularios_incluyen_boton_y_url_de_consulta_ruc(): void
    {
        $this->actingAs($this->user)
            ->get(route('proveedores.create'))
            ->assertOk()
            ->assertSee('data-consultar-ruc-url="'.route('proveedores.consultarRuc').'"', false)
            ->assertSee('id="btn-consultar-ruc"', false)
            ->assertSee('id="ruc-api-estado"', false);
    }
}
