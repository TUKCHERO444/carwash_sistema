<?php

namespace Tests\Feature\CambioAceite;

use App\Models\CambioAceite;
use App\Models\CambioProducto;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Columna “Entrega est.” de la cola de cambios de aceite.
 *
 * Verifica que el listado de pendientes pinte la promesa del modelo propio
 * de cambios (hora estimada + margen) y que respete el interruptor IA_ACTIVO.
 */
class EntregaEstimadaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        $this->user = User::factory()->create();
        $this->user->givePermissionTo('acceso-ventas');

        // Hora fija de media mañana: evita que la promesa cruce la medianoche
        // y hace determinista la comparación de horas del listado.
        $this->travelTo(now()->startOfDay()->addHours(10));
    }

    public function test_la_cola_muestra_la_columna_entrega_estimada(): void
    {
        $this->crearPendiente('ABC123', 50.00);

        $response = $this->actingAs($this->user)->get('/cambio-aceite');

        $response->assertOk()
            ->assertViewIs('cambio-aceite.pendientes')
            ->assertSee('Entrega est.')
            ->assertSee('±', false)
            ->assertSee('min');
    }

    public function test_la_estimacion_se_comparte_con_la_vista_por_ticket(): void
    {
        $cambio = $this->crearPendiente('XYZ999', 70.00);

        $response = $this->actingAs($this->user)->get('/cambio-aceite');

        $response->assertViewHas('estimaciones', function ($estimaciones) use ($cambio) {
            if (! $estimaciones->has($cambio->id)) {
                return false;
            }

            $entrega = $estimaciones[$cambio->id];

            return preg_match('/^\d{2}:\d{2}$/', (string) $entrega['hora']) === 1
                && (int) $entrega['margen'] > 0
                && $entrega['origen'] !== '';
        });
    }

    public function test_la_estimacion_crece_con_la_cantidad_de_productos(): void
    {
        $sinProductos = $this->crearPendiente('AAA111', 40.00);
        $conProductos = $this->crearPendiente('BBB222', 90.00);

        $productos = Producto::factory()->count(2)->create([
            'precio_venta' => 30.00,
            'stock' => 10,
            'inventario' => 10,
            'activo' => true,
        ]);

        foreach ($productos as $producto) {
            CambioProducto::create([
                'cambio_aceite_id' => $conProductos->id,
                'producto_id' => $producto->id,
                'cantidad' => 1,
                'precio' => 30.00,
                'total' => 30.00,
            ]);
        }

        $response = $this->actingAs($this->user)->get('/cambio-aceite');

        $response->assertOk();

        $estimaciones = $response->viewData('estimaciones');

        $this->assertGreaterThan(
            $estimaciones[$sinProductos->id]['hora'],
            $estimaciones[$conProductos->id]['hora'],
            'Un ticket con más productos no puede prometerse antes que uno sin productos.'
        );
    }

    public function test_sin_modulo_ia_la_columna_queda_vacia(): void
    {
        config(['ia.activo' => false]);

        $this->crearPendiente('CCC333', 50.00);

        $response = $this->actingAs($this->user)->get('/cambio-aceite');

        $response->assertOk()
            ->assertViewHas('estimaciones', fn ($estimaciones) => $estimaciones->isEmpty())
            ->assertSee('Entrega est.')
            ->assertSee('—');
    }

    private function crearPendiente(string $placa, float $total): CambioAceite
    {
        $cliente = Cliente::create(['placa' => $placa, 'nombre' => 'Cliente '.$placa]);

        return CambioAceite::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => $total,
            'total' => $total,
            'estado' => 'pendiente',
        ]);
    }
}
