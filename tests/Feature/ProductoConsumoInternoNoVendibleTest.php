<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\CambioAceite;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RegistraAsistencia;
use Tests\TestCase;

/**
 * Los productos de consumo interno no se pueden vender ni aplicar en
 * cambios de aceite: solo se descuentan por ajustes de inventario.
 *
 * Feature: productos-consumo-interno-no-vendibles
 */
class ProductoConsumoInternoNoVendibleTest extends TestCase
{
    use RefreshDatabase;
    use RegistraAsistencia;

    private User $user;

    private Trabajador $trabajador;

    private Producto $comercial;

    private Producto $consumoInterno;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-ventas', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'acceso-caja', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'registrar-egresos-caja', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ventas', 'acceso-caja', 'registrar-egresos-caja']);
        $this->actingAs($this->user);

        Caja::factory()->abierta()->create();
        $this->trabajador = Trabajador::factory()->create();
        $this->marcarAsistenciaHoy($this->trabajador);

        $this->comercial = Producto::factory()->conExistencias(10)->create([
            'nombre' => 'Aceite comercial',
            'precio_venta' => 35.00,
            'destino' => 'comercial',
        ]);

        $this->consumoInterno = Producto::factory()->conExistencias(10)->create([
            'nombre' => 'Shampoo de consumo interno',
            'precio_venta' => 35.00,
            'destino' => 'consumo_interno',
        ]);
    }

    private function lineaVenta(Producto $producto, int $cantidad = 1): array
    {
        return [[
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'precio_unitario' => 35.00,
            'subtotal' => round($cantidad * 35.00, 2),
        ]];
    }

    private function lineaCambio(Producto $producto, int $cantidad = 1): array
    {
        return [[
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'precio' => 35.00,
            'total' => round($cantidad * 35.00, 2),
        ]];
    }

    public function test_venta_rechaza_un_producto_de_consumo_interno(): void
    {
        $response = $this->post(route('ventas.store'), [
            'cliente_id' => $this->clienteGenericoId(),
            'subtotal' => 35.00,
            'total' => 35.00,
            'metodo_pago' => 'efectivo',
            'productos' => $this->lineaVenta($this->consumoInterno),
        ]);

        $response->assertSessionHasErrors('productos.0.producto_id');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('detalle_ventas', 0);
        $this->assertSame(10, $this->consumoInterno->fresh()->stock);
    }

    public function test_venta_acepta_un_producto_comercial(): void
    {
        $response = $this->post(route('ventas.store'), [
            'cliente_id' => $this->clienteGenericoId(),
            'subtotal' => 35.00,
            'total' => 35.00,
            'metodo_pago' => 'efectivo',
            'productos' => $this->lineaVenta($this->comercial),
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('detalle_ventas', [
            'producto_id' => $this->comercial->id,
            'cantidad' => 1,
        ]);
        $this->assertSame(9, $this->comercial->fresh()->stock);
    }

    public function test_cambio_aceite_rechaza_un_producto_de_consumo_interno(): void
    {
        $response = $this->post(route('cambio-aceite.store'), [
            'placa' => 'ABC-123',
            'fecha' => now()->format('Y-m-d'),
            'trabajadores_ids' => [$this->trabajador->id],
            'productos' => $this->lineaCambio($this->consumoInterno),
        ]);

        $response->assertSessionHasErrors('productos.0.producto_id');

        $this->assertDatabaseCount('cambio_aceites', 0);
        $this->assertSame(10, $this->consumoInterno->fresh()->stock);
    }

    public function test_confirmar_cambio_aceite_rechaza_un_producto_de_consumo_interno(): void
    {
        $cambio = CambioAceite::factory()->create(['estado' => 'pendiente']);

        $response = $this->post(route('cambio-aceite.procesarConfirmacion', $cambio), [
            'placa' => 'ABC-123',
            'fecha' => now()->format('Y-m-d'),
            'trabajadores_ids' => [$this->trabajador->id],
            'metodo_pago' => 'efectivo',
            'precio' => 70.00,
            'total' => 70.00,
            'productos' => $this->lineaCambio($this->consumoInterno, 2),
        ]);

        $response->assertSessionHasErrors('productos.0.producto_id');

        $this->assertSame('pendiente', $cambio->fresh()->estado);
        $this->assertSame(10, $this->consumoInterno->fresh()->stock);
    }

    public function test_devolucion_en_cambio_rechaza_un_sustituto_de_consumo_interno(): void
    {
        $venta = Venta::create([
            'correlativo' => 'VTA-0001',
            'subtotal' => 35.00,
            'total' => 35.00,
            'user_id' => $this->user->id,
            'caja_id' => Caja::first()->id,
        ]);

        $detalle = DetalleVenta::create([
            'venta_id' => $venta->id,
            'producto_id' => $this->comercial->id,
            'cantidad' => 1,
            'precio_unitario' => 35.00,
            'subtotal' => 35.00,
        ]);

        $response = $this->post(route('ventas.devoluciones.store', $venta), [
            'motivo' => 'Cambio solicitado por el cliente',
            'tipo' => 'cambio',
            'lineas' => [
                ['detalle_venta_id' => $detalle->id, 'cantidad' => 1],
            ],
            'producto_nuevo_id' => $this->consumoInterno->id,
            'cantidad_nueva' => 1,
        ]);

        $response->assertSessionHasErrors('producto_nuevo_id');

        $this->assertDatabaseCount('devoluciones_venta', 0);
        $this->assertSame(10, $this->consumoInterno->fresh()->stock);
    }

    public function test_busquedas_de_productos_excluyen_el_consumo_interno(): void
    {
        $this->comercial->update(['nombre' => 'Busqueda compartida comercial']);
        $this->consumoInterno->update(['nombre' => 'Busqueda compartida interna']);

        $ventas = $this->getJson(route('ventas.buscar-productos', ['q' => 'Busqueda compartida']))
            ->assertOk()
            ->json();

        $cambios = $this->getJson(route('cambio-aceite.buscar-productos', ['q' => 'Busqueda compartida']))
            ->assertOk()
            ->json();

        $this->assertCount(1, $ventas);
        $this->assertSame($this->comercial->id, $ventas[0]['id']);

        $this->assertCount(1, $cambios);
        $this->assertSame($this->comercial->id, $cambios[0]['id']);
    }
}
