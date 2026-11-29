<?php

namespace Tests\Feature;

use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Lavado;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Filtros y búsqueda del listado de vehículos.
 *
 * Feature: filtros-busqueda-listados, Requirement 17
 */
class VehiculoFiltrosTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-vehiculos', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-vehiculos');
        $this->actingAs($this->user);
    }

    private function cliente(array $atributos = []): Cliente
    {
        return Cliente::factory()->create($atributos);
    }

    private function vehiculo(Cliente $cliente, string $placa, array $atributos = []): Vehiculo
    {
        return Vehiculo::create(array_merge([
            'placa' => $placa,
            'cliente_id' => $cliente->id,
            'marca' => 'Toyota',
            'modelo' => 'Corolla',
            'serie' => 'SERIE-001',
            'vin' => null,
        ], $atributos));
    }

    public function test_listado_muestra_filtros_y_vehiculos(): void
    {
        $vehiculo = $this->vehiculo($this->cliente(), 'ABC-123');

        $this->get(route('vehiculos.index'))
            ->assertOk()
            ->assertSee('ABC-123')
            ->assertSee('id="buscador-vehiculos"', false)
            ->assertSee('id="vehiculos-filtros"', false)
            ->assertSee('id="vehiculos-tbody"', false)
            ->assertSee('id="vehiculos-cards"', false);
    }

    public function test_busca_por_placa_vin_marca_modelo_serie_y_cliente(): void
    {
        $cliente = $this->cliente(['nombre' => 'Maria', 'dni' => '11223344']);
        $this->vehiculo($cliente, 'ABC-123', ['vin' => '1HGCM82633A004352']);

        foreach (['ABC-123', 'ABC123', 'abc 123', '1HGCM82633A004352', 'Toyota', 'Corolla', 'SERIE-001', 'Maria', '11223344'] as $termino) {
            $this->get(route('vehiculos.index', ['q' => $termino]))
                ->assertOk()
                ->assertSee('ABC-123');
        }
    }

    public function test_filtra_por_marca_y_ofrece_catalogo_dinamico(): void
    {
        $cliente = $this->cliente();
        $this->vehiculo($cliente, 'TOY-111', ['marca' => 'Toyota']);
        $this->vehiculo($cliente, 'HYU-222', ['marca' => 'Hyundai']);

        $response = $this->get(route('vehiculos.index'))
            ->assertOk()
            ->assertSee('<option value="Toyota"', false)
            ->assertSee('<option value="Hyundai"', false);

        $this->get(route('vehiculos.index', ['marca' => 'Toyota']))
            ->assertOk()
            ->assertSee('TOY-111')
            ->assertDontSee('HYU-222');
    }

    public function test_filtra_historial_de_ventas_y_de_cambios(): void
    {
        $cliente = $this->cliente();

        $conLavado = $this->vehiculo($cliente, 'LAV-111');
        Lavado::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $conLavado->placa,
        ]);

        $conCambio = $this->vehiculo($cliente, 'CAM-222');
        CambioAceite::factory()->create([
            'cliente_id' => $cliente->id,
            'vehiculo_id' => $conCambio->placa,
        ]);

        $this->vehiculo($cliente, 'SIN-333');

        $this->get(route('vehiculos.index', ['lavados' => 'con_lavados']))
            ->assertOk()
            ->assertSee('LAV-111')
            ->assertDontSee('CAM-222')
            ->assertDontSee('SIN-333');

        $this->get(route('vehiculos.index', ['cambios' => 'con_cambios']))
            ->assertOk()
            ->assertSee('CAM-222')
            ->assertDontSee('LAV-111')
            ->assertDontSee('SIN-333');

        $this->get(route('vehiculos.index', ['lavados' => 'sin_lavados']))
            ->assertOk()
            ->assertSee('CAM-222')
            ->assertSee('SIN-333')
            ->assertDontSee('LAV-111');

        $this->get(route('vehiculos.index', ['cambios' => 'sin_cambios']))
            ->assertOk()
            ->assertSee('LAV-111')
            ->assertSee('SIN-333')
            ->assertDontSee('CAM-222');
    }

    public function test_ordena_por_placa_y_por_antiguos(): void
    {
        $cliente = $this->cliente();
        $antiguo = $this->vehiculo($cliente, 'ZZZ-999');
        $this->vehiculo($cliente, 'AAA-111');

        $antiguo->forceFill([
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ])->saveQuietly();

        $this->get(route('vehiculos.index', ['orden' => 'placa_asc']))
            ->assertOk()
            ->assertSeeInOrder(['AAA-111', 'ZZZ-999']);

        $this->get(route('vehiculos.index', ['orden' => 'placa_desc']))
            ->assertOk()
            ->assertSeeInOrder(['ZZZ-999', 'AAA-111']);

        $this->get(route('vehiculos.index', ['orden' => 'antiguos']))
            ->assertOk()
            ->assertSeeInOrder(['ZZZ-999', 'AAA-111']);
    }

    public function test_busqueda_ajax_devuelve_tabla_y_tarjetas(): void
    {
        $this->vehiculo($this->cliente(), 'AJX-111');

        $this->getJson(route('vehiculos.buscar', ['q' => 'AJX111']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('mostrados', 1)
            ->assertJsonPath('truncado', false)
            ->assertJsonStructure(['html', 'html_tarjetas']);

        $sinPermiso = User::factory()->create();
        $this->actingAs($sinPermiso);

        $this->getJson(route('vehiculos.buscar', ['q' => 'AJX111']))
            ->assertForbidden();
    }

    public function test_paginacion_conserva_los_filtros(): void
    {
        $cliente = $this->cliente();

        foreach (range(1, 12) as $i) {
            $this->vehiculo($cliente, 'PAG-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), ['marca' => 'Toyota']);
        }

        $this->get(route('vehiculos.index', ['marca' => 'Toyota', 'page' => 2]))
            ->assertOk()
            ->assertSee('marca=Toyota', false);
    }
}
