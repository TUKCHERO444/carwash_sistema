<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\CambioAceite;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Venta;
use App\Support\StockAgotado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Aviso de "producto agotado" tras vender el total de existencias en una
 * venta o en un cambio de aceite confirmado.
 *
 * El aviso viaja como flash de sesión (`StockAgotado::FLASH_KEY`) y lo
 * consume `resources/js/stock-agotado-alert.js` en la pantalla de destino.
 */
class StockAgotadoAlertaTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private Trabajador $trabajador;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ventas', 'acceso-caja'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ventas', 'acceso-caja']);
        $this->actingAs($this->user);

        Caja::factory()->abierta()->create();

        $this->trabajador = Trabajador::create(['nombre' => 'Mecánico Test', 'estado' => true]);
        $this->marcarAsistenciaHoy($this->trabajador);
    }

    private function producto(int $stock, string $nombre, float $precio = 35.00): Producto
    {
        return Producto::factory()->conExistencias($stock)->create([
            'nombre' => $nombre,
            'precio_compra' => 20.00,
            'precio_venta' => $precio,
            'activo' => true,
        ]);
    }

    /**
     * @param  array<int, array{producto: Producto, cantidad: int}>  $lineas
     */
    private function pagarVenta(array $lineas): TestResponse
    {
        $productos = [];
        $subtotal = 0.0;

        foreach ($lineas as $linea) {
            $precio = (float) $linea['producto']->precio_venta;
            $lineaSubtotal = round($linea['cantidad'] * $precio, 2);
            $subtotal += $lineaSubtotal;

            $productos[] = [
                'producto_id' => $linea['producto']->id,
                'cantidad' => $linea['cantidad'],
                'precio_unitario' => $precio,
                'subtotal' => $lineaSubtotal,
            ];
        }

        $subtotal = round($subtotal, 2);

        return $this->post(route('ventas.store'), [
            'cliente_id' => $this->clienteGenericoId(),
            'subtotal' => $subtotal,
            'total' => $subtotal,
            'metodo_pago' => 'efectivo',
            'productos' => $productos,
        ]);
    }

    /**
     * Crea un ticket pendiente y lo confirma, descontando stock.
     *
     * @param  array<int, array{producto: Producto, cantidad: int}>  $lineas
     */
    private function confirmarCambio(array $lineas): TestResponse
    {
        $cliente = Cliente::create(['placa' => 'ABC123', 'nombre' => 'Juan']);

        $pendiente = CambioAceite::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
            'fecha' => now()->toDateString(),
            'precio' => 0,
            'total' => 0,
            'estado' => 'pendiente',
        ]);

        $productos = [];
        $total = 0.0;

        foreach ($lineas as $linea) {
            $precio = (float) $linea['producto']->precio_venta;
            $lineaTotal = round($linea['cantidad'] * $precio, 2);
            $total += $lineaTotal;

            $pendiente->productos()->attach($linea['producto']->id, [
                'cantidad' => $linea['cantidad'],
                'precio' => $precio,
                'total' => $lineaTotal,
            ]);

            $productos[] = [
                'producto_id' => $linea['producto']->id,
                'cantidad' => $linea['cantidad'],
                'precio' => $precio,
                'total' => $lineaTotal,
            ];
        }

        $total = round($total, 2);

        return $this->post(route('cambio-aceite.procesarConfirmacion', $pendiente), [
            'placa' => 'ABC123',
            'nombre' => 'Juan',
            'fecha' => now()->toDateString(),
            'trabajadores_ids' => [$this->trabajador->id],
            'precio' => $total,
            'total' => $total,
            'metodo_pago' => 'efectivo',
            'productos' => $productos,
        ]);
    }

    public function test_venta_que_agota_el_producto_genera_el_aviso(): void
    {
        $producto = $this->producto(2, 'Shampoo premium');

        $this->pagarVenta([['producto' => $producto, 'cantidad' => 2]])
            ->assertRedirect()
            ->assertSessionHas(StockAgotado::FLASH_KEY, function ($agotados) use ($producto) {
                return count($agotados) === 1
                    && $agotados[0]['nombre'] === $producto->nombre
                    && $agotados[0]['id'] === $producto->id;
            });

        $this->assertSame(0, $producto->fresh()->stock);
    }

    public function test_el_aviso_se_muestra_en_la_pantalla_de_destino_una_sola_vez(): void
    {
        $producto = $this->producto(1, 'Cera líquida');

        $this->pagarVenta([['producto' => $producto, 'cantidad' => 1]])->assertRedirect();

        $venta = Venta::firstOrFail();

        // Primera carga: el layout imprime los datos para el modal.
        $this->get(route('ventas.show', $venta))
            ->assertOk()
            ->assertSee('window.productosAgotados', false)
            ->assertSee($producto->nombre);

        // Segunda carga: el flash ya se consumió y no vuelve a aparecer.
        $this->get(route('ventas.show', $venta))
            ->assertOk()
            ->assertDontSee('window.productosAgotados', false);
    }

    public function test_venta_parcial_no_genera_aviso(): void
    {
        $producto = $this->producto(3, 'Silicona');

        $this->pagarVenta([['producto' => $producto, 'cantidad' => 2]])
            ->assertRedirect()
            ->assertSessionMissing(StockAgotado::FLASH_KEY);

        $this->assertSame(1, $producto->fresh()->stock);
    }

    public function test_el_aviso_lista_solo_los_productos_agotados(): void
    {
        $agotado = $this->producto(2, 'Aceite 10W40');
        $restante = $this->producto(5, 'Filtro de aceite');

        $this->pagarVenta([
            ['producto' => $agotado, 'cantidad' => 2],
            ['producto' => $restante, 'cantidad' => 1],
        ])->assertRedirect()->assertSessionHas(StockAgotado::FLASH_KEY, function ($agotados) use ($agotado, $restante) {
            $ids = array_column($agotados, 'id');

            return $ids === [$agotado->id] && ! in_array($restante->id, $ids, true);
        });

        $this->assertSame(4, $restante->fresh()->stock);
    }

    public function test_cambio_de_aceite_confirmado_que_agota_genera_el_aviso(): void
    {
        $producto = $this->producto(2, 'Aceite sintético');

        $this->confirmarCambio([['producto' => $producto, 'cantidad' => 2]])
            ->assertRedirect(route('cambio-aceite.index'))
            ->assertSessionHas(StockAgotado::FLASH_KEY, function ($agotados) use ($producto) {
                return count($agotados) === 1 && $agotados[0]['nombre'] === $producto->nombre;
            });

        $this->assertSame(0, $producto->fresh()->stock);

        $this->get(route('cambio-aceite.index'))
            ->assertOk()
            ->assertSee('window.productosAgotados', false);
    }

    public function test_cambio_de_aceite_parcial_no_genera_aviso(): void
    {
        $producto = $this->producto(5, 'Aceite mineral');

        $this->confirmarCambio([['producto' => $producto, 'cantidad' => 2]])
            ->assertRedirect(route('cambio-aceite.index'))
            ->assertSessionMissing(StockAgotado::FLASH_KEY);

        $this->assertSame(3, $producto->fresh()->stock);
    }
}
