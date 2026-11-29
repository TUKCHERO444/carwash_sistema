<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\EgresoCaja;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Recepción de compras cuyo pago no sale de la caja.
 *
 * Feature: compras-ingreso-mercaderia
 */
class CompraRecibirFueraCajaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Proveedor $proveedor;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'acceso-compras', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'acceso-caja', 'guard_name' => 'web']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-compras', 'acceso-caja']);

        $this->proveedor = Proveedor::factory()->create(['estado' => '1']);
    }

    private function crearCompra(Producto $producto, float $total = 500): Compra
    {
        $compra = Compra::factory()->create([
            'correlativo' => null,
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->format('Y-m-d'),
            'estado' => 'borrador',
            'subtotal' => $total,
            'total' => $total,
            'user_id' => $this->user->id,
        ]);

        DetalleCompra::create([
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => 10,
            'costo_unitario' => $total / 10,
            'subtotal' => $total,
        ]);

        return $compra;
    }

    /**
     * Sin caja abierta, una compra pagada fuera de caja debe recibirse igual.
     */
    public function test_recibir_fuera_de_caja_sin_caja_abierta(): void
    {
        $producto = Producto::factory()->conExistencias(0)->create();

        $compra = $this->crearCompra($producto);

        $response = $this->actingAs($this->user)->post(route('compras.recibir', $compra), [
            'origen_pago' => 'externo',
        ]);

        $response->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('success')
            ->assertSessionMissing('error_caja');

        $compra->refresh();
        $this->assertEquals('recibida', $compra->estado);
        $this->assertNotNull($compra->correlativo);
        $this->assertNotNull($compra->fecha_recepcion);
        $this->assertNull($compra->caja_id);
        $this->assertNull($compra->egreso_caja_id);

        $producto->refresh();
        $this->assertEquals(10, $producto->stock);
        $this->assertEquals(10, $producto->inventario);

        $this->assertEquals(1, MovimientoKardex::where('fuente', 'compra')
            ->where('origen_id', $compra->correlativo)->count());
        $this->assertEquals(0, EgresoCaja::count());
    }

    /**
     * Aunque exista una caja abierta, un pago externo no debe mover la caja.
     */
    public function test_recibir_fuera_de_caja_no_genera_egreso_aunque_haya_caja_abierta(): void
    {
        Caja::create([
            'user_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => 500,
            'fecha_apertura' => now(),
        ]);

        $producto = Producto::factory()->conExistencias(0)->create();

        $compra = $this->crearCompra($producto);

        $response = $this->actingAs($this->user)->post(route('compras.recibir', $compra), [
            'origen_pago' => 'externo',
        ]);

        $response->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('success');

        $compra->refresh();
        $this->assertEquals('recibida', $compra->estado);
        $this->assertNull($compra->caja_id);
        $this->assertNull($compra->egreso_caja_id);
        $this->assertEquals(0, EgresoCaja::count());
    }

    /**
     * El flujo original sigue intacto: sin origen explícito se asume caja y,
     * si no hay caja abierta, se rechaza con error_caja.
     */
    public function test_recibir_sin_origen_pago_mantiene_el_flujo_de_caja(): void
    {
        $producto = Producto::factory()->conExistencias(0)->create();

        $compra = $this->crearCompra($producto);

        $response = $this->actingAs($this->user)->post(route('compras.recibir', $compra));

        $response->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('error_caja', true);

        $compra->refresh();
        $this->assertEquals('borrador', $compra->estado);
        $producto->refresh();
        $this->assertEquals(0, $producto->stock);
        $this->assertEquals(0, EgresoCaja::count());
    }

    /**
     * Un origen desconocido se trata como caja (no permite saltarse la caja).
     */
    public function test_recibir_origen_invalido_se_trata_como_caja(): void
    {
        $producto = Producto::factory()->conExistencias(0)->create();

        $compra = $this->crearCompra($producto);

        $response = $this->actingAs($this->user)->post(route('compras.recibir', $compra), [
            'origen_pago' => 'otro',
        ]);

        $response->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('error_caja', true);

        $compra->refresh();
        $this->assertEquals('borrador', $compra->estado);
    }
}
