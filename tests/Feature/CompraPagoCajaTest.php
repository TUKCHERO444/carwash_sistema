<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Compra;
use App\Models\CompraPago;
use App\Models\DetalleCompra;
use App\Models\EgresoCaja;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CajaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Pago de compras desde caja con medio seleccionable y desglose mixto.
 *
 * Feature: compras-ingreso-mercaderia (ampliación de pago por medio).
 */
class CompraPagoCajaTest extends TestCase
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

    private function crearCaja(float $inicial = 500): Caja
    {
        return Caja::create([
            'user_id' => $this->user->id,
            'estado' => 'abierta',
            'monto_inicial' => $inicial,
            'fecha_apertura' => now(),
        ]);
    }

    private function crearCompra(float $total = 100, int $stock = 10): Compra
    {
        $producto = Producto::factory()->conExistencias($stock)->create([
            'precio_compra' => $total,
            'precio_venta' => $total * 2,
        ]);

        $compra = Compra::factory()->create([
            'proveedor_id' => $this->proveedor->id,
            'fecha' => now()->format('Y-m-d'),
            'tipo_documento' => 'Factura',
            'numero_documento' => 'F001-001',
            'estado' => 'borrador',
            'subtotal' => $total,
            'total' => $total,
            'user_id' => $this->user->id,
        ]);

        DetalleCompra::create([
            'compra_id' => $compra->id,
            'producto_id' => $producto->id,
            'cantidad' => $stock,
            'costo_unitario' => round($total / $stock, 2),
            'subtotal' => $total,
        ]);

        return $compra;
    }

    public function test_recibir_con_medio_yape_genera_egreso_y_desglose(): void
    {
        $caja = $this->crearCaja();
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->post(route('compras.recibir', $compra), [
                'origen_pago' => 'caja',
                'pagos' => [
                    ['tipo_pago' => 'yape', 'monto' => 100],
                ],
            ])
            ->assertRedirect(route('compras.show', $compra))
            ->assertSessionHas('success');

        $compra->refresh();
        $this->assertSame('recibida', $compra->estado);
        $this->assertSame($caja->id, $compra->caja_id);

        $egreso = EgresoCaja::findOrFail($compra->egreso_caja_id);
        $this->assertSame('yape', $egreso->tipo_pago);
        $this->assertEqualsWithDelta(100, (float) $egreso->monto, 0.01);

        $pago = CompraPago::where('compra_id', $compra->id)->firstOrFail();
        $this->assertSame('yape', $pago->tipo_pago);
        $this->assertEqualsWithDelta(100, (float) $pago->monto, 0.01);
        $this->assertSame($egreso->id, $pago->egreso_caja_id);
    }

    public function test_recibir_mixto_crea_un_egreso_por_medio(): void
    {
        $caja = $this->crearCaja(500);
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->post(route('compras.recibir', $compra), [
                'origen_pago' => 'caja',
                'pagos' => [
                    ['tipo_pago' => 'efectivo', 'monto' => 60],
                    ['tipo_pago' => 'yape', 'monto' => 40],
                ],
            ])
            ->assertSessionHas('success');

        $compra->refresh();
        $this->assertSame(2, EgresoCaja::where('caja_id', $caja->id)->count());
        $this->assertSame(2, CompraPago::where('compra_id', $compra->id)->count());
        $this->assertNotNull($compra->egreso_caja_id);

        $porTipo = EgresoCaja::where('caja_id', $caja->id)->get()->keyBy('tipo_pago');
        $this->assertEqualsWithDelta(60, (float) $porTipo['efectivo']->monto, 0.01);
        $this->assertEqualsWithDelta(40, (float) $porTipo['yape']->monto, 0.01);

        // El pago en efectivo reduce el arqueo; el de Yape no.
        $this->assertEqualsWithDelta(
            440,
            app(CajaService::class)->calcularEfectivoEsperado($caja),
            0.01
        );

        $this->actingAs($this->user)
            ->get(route('compras.show', $compra))
            ->assertOk()
            ->assertSee('Efectivo')
            ->assertSee('Yape')
            ->assertSee('S/ 60.00')
            ->assertSee('S/ 40.00');
    }

    public function test_suma_distinta_al_total_es_rechazada(): void
    {
        $caja = $this->crearCaja();
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->from(route('compras.show', $compra))
            ->post(route('compras.recibir', $compra), [
                'origen_pago' => 'caja',
                'pagos' => [
                    ['tipo_pago' => 'efectivo', 'monto' => 60],
                    ['tipo_pago' => 'yape', 'monto' => 30],
                ],
            ])
            ->assertRedirect(route('compras.show', $compra))
            ->assertSessionHasErrors('pagos');

        $this->assertSame('borrador', $compra->fresh()->estado);
        $this->assertSame(0, EgresoCaja::where('caja_id', $caja->id)->count());
        $this->assertSame(0, CompraPago::count());
    }

    public function test_medio_invalido_es_rechazado(): void
    {
        $caja = $this->crearCaja();
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->from(route('compras.show', $compra))
            ->post(route('compras.recibir', $compra), [
                'origen_pago' => 'caja',
                'pagos' => [
                    ['tipo_pago' => 'bitcoin', 'monto' => 100],
                ],
            ])
            ->assertSessionHasErrors('pagos.0.tipo_pago');

        $this->assertSame(0, EgresoCaja::where('caja_id', $caja->id)->count());
        $this->assertSame('borrador', $compra->fresh()->estado);
    }

    public function test_sin_desglose_mantiene_efectivo_por_defecto(): void
    {
        $caja = $this->crearCaja();
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->post(route('compras.recibir', $compra), ['origen_pago' => 'caja'])
            ->assertSessionHas('success');

        $egreso = EgresoCaja::where('caja_id', $caja->id)->firstOrFail();
        $this->assertSame('efectivo', $egreso->tipo_pago);
        $this->assertEqualsWithDelta(100, (float) $egreso->monto, 0.01);

        $pago = CompraPago::where('compra_id', $compra->id)->firstOrFail();
        $this->assertSame('efectivo', $pago->tipo_pago);
    }

    public function test_anular_compra_fuera_de_caja_no_compensa(): void
    {
        $caja = $this->crearCaja(500);
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->post(route('compras.recibir', $compra), ['origen_pago' => 'externo'])
            ->assertSessionHas('success');

        $this->assertNull($compra->fresh()->caja_id);
        $this->assertSame(0, EgresoCaja::where('caja_id', $caja->id)->count());

        $this->actingAs($this->user)
            ->post(route('compras.anular-recibida', $compra))
            ->assertSessionHas('success');

        $this->assertSame('anulada', $compra->fresh()->estado);
        $this->assertSame(0, EgresoCaja::where('caja_id', $caja->id)->count());
        $this->assertEqualsWithDelta(500, app(CajaService::class)->calcularEfectivoEsperado($caja), 0.01);
    }

    public function test_anular_compra_mixta_compensa_por_medio(): void
    {
        $caja = $this->crearCaja(500);
        $compra = $this->crearCompra(100);

        $this->actingAs($this->user)
            ->post(route('compras.recibir', $compra), [
                'origen_pago' => 'caja',
                'pagos' => [
                    ['tipo_pago' => 'efectivo', 'monto' => 60],
                    ['tipo_pago' => 'yape', 'monto' => 40],
                ],
            ]);

        $this->assertEqualsWithDelta(440, app(CajaService::class)->calcularEfectivoEsperado($caja), 0.01);

        $this->actingAs($this->user)
            ->post(route('compras.anular-recibida', $compra))
            ->assertSessionHas('success');

        $compensaciones = EgresoCaja::where('caja_id', $caja->id)
            ->where('monto', '<', 0)
            ->get()
            ->keyBy('tipo_pago');

        $this->assertCount(2, $compensaciones);
        $this->assertEqualsWithDelta(-60, (float) $compensaciones['efectivo']->monto, 0.01);
        $this->assertEqualsWithDelta(-40, (float) $compensaciones['yape']->monto, 0.01);

        // El efectivo vuelve al arqueo; el Yape no lo afecta.
        $this->assertEqualsWithDelta(500, app(CajaService::class)->calcularEfectivoEsperado($caja), 0.01);
        $this->assertSame('anulada', $compra->fresh()->estado);
    }
}
