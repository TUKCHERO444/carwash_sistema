<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\MetodoPago;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda de lavados pendientes y confirmados.
 *
 * Feature: filtros-busqueda-listados
 */
class LavadoFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Cliente $cliente;

    private TipoVehiculo $tipo;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');
        $this->actingAs($this->user);

        $this->cliente = Cliente::factory()->create([
            'dni' => '12345678',
            'nombre' => 'Juan',
            'apellido_paterno' => 'Perez',
        ]);
        $this->tipo = TipoVehiculo::factory()->create(['nombre' => 'Sedán']);
    }

    public function test_confirmados_busca_por_placa_cliente_y_id(): void
    {
        $lavado = $this->lavadoConfirmado(['vehiculo_id' => 'ABC123']);

        $this->get(route('lavados.confirmados', ['q' => 'ABC123']))
            ->assertOk()
            ->assertSee('ABC123');

        $this->get(route('lavados.confirmados', ['q' => 'Juan']))
            ->assertOk()
            ->assertSee('ABC123');

        $this->get(route('lavados.confirmados', ['q' => '#'.$lavado->id]))
            ->assertOk()
            ->assertSee('ABC123');

        $this->getJson(route('lavados.buscar', ['vista' => 'confirmados', 'q' => 'ABC123']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['html', 'html_tarjetas']);
    }

    public function test_confirmados_filtra_por_tipo_suciedad_trabajador_servicio_metodo_y_total(): void
    {
        $trabajador = Trabajador::factory()->create();
        $servicio = Servicio::factory()->create(['nombre' => 'Lavado premium']);
        $metodo = MetodoPago::firstOrCreate(
            ['codigo' => 'yape'],
            ['nombre' => 'Yape', 'activo' => true, 'es_efectivo' => false, 'orden' => 1]
        );

        $lavado = $this->lavadoConfirmado([
            'vehiculo_id' => 'FILTRO1',
            'tipo_vehiculo_id' => $this->tipo->id,
            'nivel_suciedad' => 'muy_sucio',
            'total' => 120,
        ]);
        $lavado->trabajadores()->attach($trabajador->id);
        $lavado->servicios()->attach($servicio->id);
        $lavado->pagos()->create([
            'metodo_pago_id' => $metodo->id,
            'monto' => 120,
            'user_id' => $this->user->id,
        ]);

        $this->get(route('lavados.confirmados', [
            'tipo_vehiculo_id' => $this->tipo->id,
            'nivel_suciedad' => 'muy_sucio',
            'trabajador_id' => $trabajador->id,
            'servicio_id' => $servicio->id,
            'metodo_pago' => 'yape',
            'total_min' => 100,
            'total_max' => 150,
        ]))->assertOk()->assertSee('FILTRO1');

        $this->get(route('lavados.confirmados', ['metodo_pago' => 'efectivo']))
            ->assertOk()
            ->assertDontSee('FILTRO1');
    }

    public function test_confirmados_filtra_por_fecha_y_preserva_paginacion(): void
    {
        foreach (range(1, 11) as $i) {
            $this->lavadoConfirmado([
                'vehiculo_id' => 'FECHA'.$i,
                'fecha' => '2026-11-28',
            ]);
        }

        $this->get(route('lavados.confirmados', [
            'desde' => '2026-11-28',
            'hasta' => '2026-11-28',
        ]))->assertOk()->assertSee('FECHA1');

        $this->get(route('lavados.confirmados', ['desde' => '2026-11-29']))
            ->assertOk()
            ->assertDontSee('FECHA1');

        $this->get(route('lavados.confirmados', ['desde' => '2026-11-28']))
            ->assertOk()
            ->assertSee('desde=2026-11-28', false);
    }

    public function test_pendientes_busca_por_placa_y_eta_ya_no_filtra(): void
    {
        $this->vehiculo('PEND01');
        $this->vehiculo('PEND02');

        Lavado::factory()->create([
            'cliente_id' => $this->cliente->id,
            'tipo_vehiculo_id' => $this->tipo->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'PEND01',
            'estado' => 'pendiente',
            'eta_estimado_at' => now()->subHour(),
        ]);

        Lavado::factory()->create([
            'cliente_id' => $this->cliente->id,
            'tipo_vehiculo_id' => $this->tipo->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'PEND02',
            'estado' => 'pendiente',
            'eta_estimado_at' => now()->addHour(),
        ]);

        $this->get(route('lavados.index', ['q' => 'PEND01']))
            ->assertOk()
            ->assertSee('PEND01');

        // El filtro "Entrega" fue retirado de lavados pendientes: un `eta`
        // residual en la URL se ignora y no recorta la cola.
        $this->get(route('lavados.index', ['eta' => 'vencido']))
            ->assertOk()
            ->assertSee('PEND01')
            ->assertSee('PEND02');

        $this->getJson(route('lavados.buscar', ['vista' => 'pendientes', 'q' => 'PEND02']))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_buscar_no_mezcla_pendientes_y_confirmados(): void
    {
        $this->vehiculo('MIX001');
        $this->lavadoConfirmado(['vehiculo_id' => 'MIX001']);
        Lavado::factory()->create([
            'cliente_id' => $this->cliente->id,
            'tipo_vehiculo_id' => $this->tipo->id,
            'user_id' => $this->user->id,
            'vehiculo_id' => 'MIX001',
            'estado' => 'pendiente',
        ]);

        $this->getJson(route('lavados.buscar', ['vista' => 'confirmados', 'q' => 'MIX001']))
            ->assertOk()
            ->assertJsonPath('total', 1);

        $this->getJson(route('lavados.buscar', ['vista' => 'pendientes', 'q' => 'MIX001']))
            ->assertOk()
            ->assertJsonPath('total', 1);
    }

    public function test_usuario_sin_permiso_no_accede_al_buscador(): void
    {
        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('lavados.buscar', ['q' => 'ABC123']))
            ->assertForbidden();
    }

    public function test_ordena_por_menor_tiempo(): void
    {
        $this->lavadoConfirmado(['vehiculo_id' => 'TIE001', 'tiempo_atencion_minutos' => 90]);
        $this->lavadoConfirmado(['vehiculo_id' => 'TIE002', 'tiempo_atencion_minutos' => 15]);

        $this->get(route('lavados.confirmados', ['orden' => 'tiempo_asc']))
            ->assertOk()
            ->assertSeeInOrder(['TIE002', 'TIE001']);
    }

    private function lavadoConfirmado(array $atributos = []): Lavado
    {
        if (isset($atributos['vehiculo_id'])) {
            $this->vehiculo($atributos['vehiculo_id']);
        }

        return Lavado::factory()->confirmado()->create(array_merge([
            'cliente_id' => $this->cliente->id,
            'tipo_vehiculo_id' => $this->tipo->id,
            'user_id' => $this->user->id,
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
