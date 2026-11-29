<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda de cambios de aceite pendientes y confirmados.
 *
 * Feature: filtros-busqueda-listados
 */
class CambioAceiteFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');
        $this->actingAs($this->user);

        $this->cliente = Cliente::factory()->create([
            'nombre' => 'Ana',
            'apellido_paterno' => 'Torres',
        ]);
    }

    public function test_confirmados_busca_por_placa_cliente_descripcion_y_producto(): void
    {
        $cambio = $this->cambioConfirmado([
            'vehiculo_id' => 'OIL123',
            'descripcion' => 'Cambio sintético premium',
        ]);
        $producto = Producto::factory()->create(['nombre' => 'Aceite 10W40']);
        $cambio->productos()->attach($producto->id, [
            'cantidad' => 1,
            'precio' => 100,
            'total' => 100,
        ]);

        $this->get(route('cambio-aceite.confirmados', ['q' => 'OIL123']))
            ->assertOk()
            ->assertSee('OIL123');

        $this->get(route('cambio-aceite.confirmados', ['q' => 'Ana']))
            ->assertOk()
            ->assertSee('OIL123');

        $this->get(route('cambio-aceite.confirmados', ['q' => 'sintético']))
            ->assertOk()
            ->assertSee('OIL123');

        $this->get(route('cambio-aceite.confirmados', ['q' => '10W40']))
            ->assertOk()
            ->assertSee('OIL123');
    }

    public function test_confirmados_filtra_por_trabajador_producto_metodo_fecha_y_total(): void
    {
        $cambio = $this->cambioConfirmado([
            'vehiculo_id' => 'OIL456',
            'fecha' => '2026-11-28',
            'total' => 180,
        ]);
        $trabajador = Trabajador::factory()->create();
        $cambio->trabajadores()->attach($trabajador->id);
        $producto = Producto::factory()->create(['nombre' => 'Filtro de aceite']);
        $cambio->productos()->attach($producto->id, [
            'cantidad' => 1,
            'precio' => 80,
            'total' => 80,
        ]);
        $metodo = MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 1]
        );
        $cambio->pagos()->create([
            'metodo_pago_id' => $metodo->id,
            'monto' => 180,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('cambio-aceite.confirmados', [
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
            'trabajador_id' => $trabajador->id,
            'producto_id' => $producto->id,
            'metodo_pago' => 'yape',
            'total_min' => 150,
            'total_max' => 200,
        ]))->assertOk()->assertSee('OIL456');

        $this->get(route('cambio-aceite.confirmados', ['metodo_pago' => 'efectivo']))
            ->assertOk()
            ->assertDontSee('OIL456');
    }

    public function test_pendientes_busca_por_placa_y_eta_ya_no_filtra(): void
    {
        $this->vehiculo('OILP01');
        $this->vehiculo('OILP02');

        CambioAceite::factory()->create([
            'cliente_id' => $this->cliente->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'OILP01',
            'estado' => 'pendiente',
            'eta_estimado_at' => now()->subHour(),
        ]);
        CambioAceite::factory()->create([
            'cliente_id' => $this->cliente->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'OILP02',
            'estado' => 'pendiente',
            'eta_estimado_at' => now()->addHour(),
        ]);

        $this->get(route('cambio-aceite.index', ['q' => 'OILP01']))
            ->assertOk()
            ->assertSee('OILP01');

        // El filtro "Entrega" fue retirado de cambios pendientes: un `eta`
        // residual en la URL se ignora y no recorta la cola.
        $this->get(route('cambio-aceite.index', ['eta' => 'vencido']))
            ->assertOk()
            ->assertSee('OILP01')
            ->assertSee('OILP02');

        $this->getJson(route('cambio-aceite.buscar', ['vista' => 'pendientes', 'q' => 'OILP02']))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_buscar_respeta_la_vista_y_los_filtros(): void
    {
        $this->vehiculo('OILMIX');
        $this->cambioConfirmado(['vehiculo_id' => 'OILMIX']);
        CambioAceite::factory()->create([
            'cliente_id' => $this->cliente->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'OILMIX',
            'estado' => 'pendiente',
        ]);

        $this->getJson(route('cambio-aceite.buscar', ['vista' => 'confirmados', 'q' => 'OILMIX']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $this->getJson(route('cambio-aceite.buscar', ['vista' => 'pendientes', 'q' => 'OILMIX']))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_usuario_sin_permiso_no_accede_al_buscador(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('cambio-aceite.buscar', ['q' => 'OIL123']))
            ->assertForbidden();
    }

    public function test_ordena_por_menor_tiempo(): void
    {
        $this->cambioConfirmado(['vehiculo_id' => 'TIE001', 'tiempo_atencion_minutos' => 90]);
        $this->cambioConfirmado(['vehiculo_id' => 'TIE002', 'tiempo_atencion_minutos' => 15]);

        $this->get(route('cambio-aceite.confirmados', ['orden' => 'tiempo_asc']))
            ->assertOk()
            ->assertSeeInOrder(['TIE002', 'TIE001']);
    }

    private function cambioConfirmado(array $atributos = []): CambioAceite
    {
        if (isset($atributos['vehiculo_id'])) {
            $this->vehiculo($atributos['vehiculo_id']);
        }

        return CambioAceite::factory()->create(array_merge([
            'cliente_id' => $this->cliente->id,
            'user_id' => $this->user->id,
            'estado' => 'confirmado',
            'atencion_fin_at' => now(),
            'tiempo_atencion_minutos' => 45,
        ], $atributos));
    }

    private function vehiculo(string $placa): Vehiculo
    {
        return Vehiculo::firstOrCreate(
            ['placa' => $placa],
            ['cliente_id' => $this->cliente->id]
        );
    }
}
