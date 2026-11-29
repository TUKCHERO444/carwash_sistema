<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ClienteResumenCambiosAceiteTest extends TestCase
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

    private function cliente(string $nombre = 'Juan Perez'): Cliente
    {
        return Cliente::create(['nombre' => $nombre, 'dni' => null, 'telefono' => '987654321']);
    }

    private function cambioConfirmado(Cliente $cliente, string $fecha, ?string $placa = null, ?string $descripcion = null): CambioAceite
    {
        return CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $placa,
            'fecha' => $fecha,
            'descripcion' => $descripcion,
            'estado' => 'confirmado',
        ]);
    }

    public function test_resumen_cuenta_solo_confirmados_del_cliente(): void
    {
        $cliente = $this->cliente();
        $vehiculo = Vehiculo::create(['placa' => 'ABC-123', 'cliente_id' => $cliente->id]);

        $this->cambioConfirmado($cliente, now()->subDays(10)->toDateString(), $vehiculo->placa);
        $this->cambioConfirmado($cliente, now()->subDays(2)->toDateString());
        $this->cambioConfirmado($cliente, now()->subDays(1)->toDateString(), $vehiculo->placa, 'Aceite 10W-40');

        // Ruido: pendiente del mismo cliente y confirmado de otro cliente.
        CambioAceite::factory()->create(['cliente_id' => $cliente->id, 'estado' => 'pendiente']);
        $otro = $this->cliente('Otro Cliente');
        $this->cambioConfirmado($otro, now()->toDateString());

        $respuesta = $this->actingAs($this->user)
            ->get(route('clientes.resumenCambiosAceite', $cliente))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('resumen.total_cambios', 3);

        $datos = $respuesta->json();
        $this->assertSame('ABC-123', $datos['resumen']['ultimo_cambio']['placa']);
        $this->assertSame(now()->subDays(1)->format('d/m/Y'), $datos['resumen']['ultimo_cambio']['fecha']);
        $this->assertSame('Aceite 10W-40', $datos['resumen']['ultimo_cambio']['descripcion']);
        $this->assertSame(
            [['placa' => 'ABC-123', 'cambios' => 2]],
            $datos['resumen']['vehiculos']
        );
    }

    public function test_resumen_sin_cambios_devuelve_ceros_y_nulo(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($this->user)
            ->get(route('clientes.resumenCambiosAceite', $cliente))
            ->assertOk()
            ->assertJsonPath('resumen.total_cambios', 0)
            ->assertJsonPath('resumen.ultimo_cambio', null)
            ->assertJsonPath('resumen.vehiculos', []);
    }

    public function test_index_muestra_boton_cambios_y_modal(): void
    {
        $cliente = $this->cliente();

        $this->actingAs($this->user)
            ->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('data-cliente-cambios="'.$cliente->id.'"', false)
            ->assertSee('modal-cambios-cliente');
    }

    public function test_acceso_requiere_sesion_y_permiso(): void
    {
        $cliente = $this->cliente();

        $this->get(route('clientes.resumenCambiosAceite', $cliente))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get(route('clientes.resumenCambiosAceite', $cliente))->assertRedirect(route('dashboard'));
    }
}
