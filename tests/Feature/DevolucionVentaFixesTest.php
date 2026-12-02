<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\DetalleDevolucionVenta;
use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\EgresoCaja;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\DashboardService;
use App\Services\KardexService;
use App\Services\Reportes\ReporteIngresosService;
use App\Services\Reportes\ReporteVentasService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\Support\Pagos;
use Tests\TestCase;

/**
 * Regresiones y nuevas reglas de devoluciones (fixes 9.1, 9.2, 9.4, 9.5,
 * 9.7, 9.10, 9.11 y 9.12).
 */
class DevolucionVentaFixesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['acceso-ventas', 'anular-devoluciones', 'registrar-egresos-caja'] as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['acceso-ventas', 'anular-devoluciones', 'registrar-egresos-caja']);
        $this->actingAs($this->user);
    }

    private function producto(int $stock = 10, float $precio = 35.00): Producto
    {
        return Producto::factory()->conExistencias($stock)->create(['precio_venta' => $precio]);
    }

    /**
     * @param  array<int, array{producto: Producto, cantidad: int, precio?: float}>  $lineas
     */
    private function vender(
        Caja $caja,
        array $lineas,
        string $metodoPago = 'efectivo',
        ?float $total = null,
        array $montos = []
    ): Venta {
        $venta = Venta::create([
            'correlativo' => 'VTA-'.str_pad((Venta::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
            'subtotal' => 0,
            'total' => 0,
            'user_id' => $this->user->id,
            'caja_id' => $caja->id,
        ]);

        $suma = 0.0;
        foreach ($lineas as $linea) {
            $precio = $linea['precio'] ?? (float) $linea['producto']->precio_venta;
            $subtotal = round($linea['cantidad'] * $precio, 2);
            $suma += $subtotal;

            DetalleVenta::create([
                'venta_id' => $venta->id,
                'producto_id' => $linea['producto']->id,
                'cantidad' => $linea['cantidad'],
                'precio_unitario' => $precio,
                'subtotal' => $subtotal,
            ]);

            Producto::where('id', $linea['producto']->id)->decrement('stock', $linea['cantidad']);
        }

        $venta->update([
            'subtotal' => round($suma, 2),
            'total' => round($total ?? $suma, 2),
        ]);

        if ($metodoPago !== '') {
            if ($metodoPago === 'mixto') {
                Pagos::mixto($venta, $montos);
            } else {
                Pagos::linea($venta, $metodoPago, (float) ($total ?? $suma));
            }
        }

        return $venta->fresh();
    }

    private function payload(Venta $venta, array $cantidades, array $extras = []): array
    {
        $lineas = [];
        foreach ($venta->detalles as $i => $detalle) {
            $lineas[] = array_merge([
                'detalle_venta_id' => $detalle->id,
                'cantidad' => $cantidades[$detalle->id] ?? 0,
            ], $extras[$detalle->id] ?? []);
        }

        return ['motivo' => 'Producto defectuoso', 'tipo' => 'devolucion', 'lineas' => $lineas];
    }

    public function test_rechaza_lineas_duplicadas_y_no_deja_efectos(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 2]]);

        $detalleId = $venta->detalles->first()->id;

        $this->post(route('ventas.devoluciones.store', $venta), [
            'motivo' => 'Duplicado',
            'tipo' => 'devolucion',
            'lineas' => [
                ['detalle_venta_id' => $detalleId, 'cantidad' => 1],
                ['detalle_venta_id' => $detalleId, 'cantidad' => 1],
            ],
        ])->assertSessionHasErrors();

        $this->assertSame(0, DevolucionVenta::count());
        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertEquals(0, EgresoCaja::count());
        $this->assertEquals(0, MovimientoKardex::count());
    }

    public function test_prorratea_el_descuento_y_topa_el_total_devuelto(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10, 35.0);
        // 3 × 35 = 105 de lista, pero el cliente pagó 100 (descuento).
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 3]], 'efectivo', 100.0);
        $detalleId = $venta->detalles->first()->id;

        foreach ([1, 1, 1] as $cantidad) {
            $this->post(
                route('ventas.devoluciones.store', $venta),
                $this->payload($venta, [$detalleId => $cantidad])
            )->assertSessionHas('success');
        }

        $devoluciones = DevolucionVenta::orderBy('id')->get();
        $this->assertEquals([33.33, 33.33, 33.34], $devoluciones->pluck('total_devuelto')->map(fn ($t) => round((float) $t, 2))->all());
        $this->assertEqualsWithDelta(100.0, (float) $devoluciones->sum('total_devuelto'), 0.01);
        $this->assertEqualsWithDelta(100.0, (float) EgresoCaja::sum('monto'), 0.01);
        $this->assertSame(10, $producto->fresh()->stock);
    }

    public function test_venta_sin_pagos_exige_metodo_de_reembolso(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        // Venta sin filas en `pagos` (registro legado/incompleto).
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]], '');

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 1])
        )->assertSessionHasErrors('metodo_reembolso');

        $this->assertSame(0, DevolucionVenta::count());
    }

    public function test_venta_sin_pagos_usa_el_metodo_elegido(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]], '');

        $payload = $this->payload($venta, [$venta->detalles->first()->id => 1]);
        $payload['metodo_reembolso'] = 'yape';

        $this->post(route('ventas.devoluciones.store', $venta), $payload)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('egresos_caja', [
            'tipo_pago' => 'yape',
            'categoria' => 'devolucion',
        ]);
    }

    public function test_cambio_compensa_por_metodo_y_reembolsa_la_diferencia(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $devuelto = $this->producto(10, 100.0);
        $sustituto = $this->producto(5, 60.0);
        $venta = $this->vender($caja, [['producto' => $devuelto, 'cantidad' => 1]], 'yape');

        $payload = $this->payload($venta, [$venta->detalles->first()->id => 1], [
            $venta->detalles->first()->id => [],
        ]);
        $payload['tipo'] = 'cambio';
        $payload['producto_nuevo_id'] = $sustituto->id;
        $payload['cantidad_nueva'] = 1;
        $payload['metodo_reembolso'] = 'efectivo';

        $this->post(route('ventas.devoluciones.store', $venta), $payload)
            ->assertSessionHas('success');

        $devolucion = DevolucionVenta::first();
        $this->assertEqualsWithDelta(-40.0, (float) $devolucion->diferencia, 0.01);
        $this->assertSame(DevolucionVenta::TIPO_DIFERENCIA_REEMBOLSO, $devolucion->tipo_diferencia);
        $this->assertSame('efectivo', $devolucion->metodoDiferencia?->codigo);

        $egresos = EgresoCaja::orderBy('id')->get();
        $this->assertEqualsWithDelta(100.0, (float) $egresos->sum('monto'), 0.01);
        $this->assertEqualsCanonicalizing(['yape', 'efectivo'], $egresos->pluck('tipo_pago')->all());

        $nueva = Venta::findOrFail($devolucion->venta_nueva_id);
        $pagosNueva = $nueva->pagos()->with('metodoPago')->get();
        $this->assertEqualsWithDelta(60.0, (float) $pagosNueva->sum('monto'), 0.01);
        $this->assertSame(['yape'], $pagosNueva->pluck('metodoPago.codigo')->all());
    }

    public function test_cambio_cobra_la_diferencia_con_el_metodo_elegido(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $devuelto = $this->producto(10, 50.0);
        $sustituto = $this->producto(5, 80.0);
        $venta = $this->vender($caja, [['producto' => $devuelto, 'cantidad' => 1]], 'efectivo');

        $payload = $this->payload($venta, [$venta->detalles->first()->id => 1]);
        $payload['tipo'] = 'cambio';
        $payload['producto_nuevo_id'] = $sustituto->id;
        $payload['cantidad_nueva'] = 1;
        $payload['metodo_pago_diferencia'] = 'yape';

        $this->post(route('ventas.devoluciones.store', $venta), $payload)
            ->assertSessionHas('success');

        $devolucion = DevolucionVenta::first();
        $this->assertEqualsWithDelta(30.0, (float) $devolucion->diferencia, 0.01);
        $this->assertSame(DevolucionVenta::TIPO_DIFERENCIA_COBRO, $devolucion->tipo_diferencia);

        // Solo se egresa la compensación (50); el cobro de 30 entra por Yape.
        $this->assertEqualsWithDelta(50.0, (float) EgresoCaja::sum('monto'), 0.01);

        $nueva = Venta::findOrFail($devolucion->venta_nueva_id);
        $pagos = $nueva->pagos()->with('metodoPago')->get();
        $this->assertEqualsWithDelta(80.0, (float) $pagos->sum('monto'), 0.01);
        $this->assertSame(['efectivo', 'yape'], $pagos->pluck('metodoPago.codigo')->all());
    }

    public function test_devolucion_sin_reingreso_no_toca_stock_ni_kardex(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]]);
        $detalleId = $venta->detalles->first()->id;

        $payload = $this->payload($venta, [$detalleId => 1], [
            $detalleId => ['reingresa_stock' => '0', 'motivo_baja' => 'dañado'],
        ]);

        $this->post(route('ventas.devoluciones.store', $venta), $payload)
            ->assertSessionHas('success');

        $linea = DetalleDevolucionVenta::first();
        $this->assertFalse($linea->reingresa_stock);
        $this->assertSame('dañado', $linea->motivo_baja);
        $this->assertSame(9, $producto->fresh()->stock);
        $this->assertEquals(0, MovimientoKardex::count());
        $this->assertEqualsWithDelta(35.0, (float) EgresoCaja::sum('monto'), 0.01);
    }

    public function test_anular_devolucion_revierte_stock_caja_y_libera_la_venta(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 2]]);

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 1])
        )->assertSessionHas('success');

        $devolucion = DevolucionVenta::first();
        $this->assertSame(9, $producto->fresh()->stock);

        $this->post(route('devoluciones.anular', $devolucion), [
            'motivo_anulacion' => 'Error de digitación',
        ])->assertRedirect(route('devoluciones.show', $devolucion));

        $devolucion->refresh();
        $this->assertTrue($devolucion->estaAnulada());
        $this->assertSame($this->user->id, $devolucion->anulada_user_id);
        $this->assertSame(8, $producto->fresh()->stock);
        $this->assertEqualsWithDelta(0.0, (float) EgresoCaja::sum('monto'), 0.01);
        $this->assertSame(0, $venta->fresh()->cantidadDevueltaPorDetalle($venta->detalles->first()->id));
        $this->assertDatabaseHas('registros_auditoria', [
            'modulo' => 'ventas',
            'accion' => 'anular devolución',
        ]);

        // Al quedar anulada, la venta ya puede eliminarse.
        $this->delete(route('ventas.destroy', $venta))
            ->assertRedirect(route('ventas.index'))
            ->assertSessionHas('success');
    }

    public function test_anular_cambio_anula_tambien_la_venta_sustituta(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $devuelto = $this->producto(10, 50.0);
        $sustituto = $this->producto(5, 60.0);
        $venta = $this->vender($caja, [['producto' => $devuelto, 'cantidad' => 1]]);

        $payload = $this->payload($venta, [$venta->detalles->first()->id => 1]);
        $payload['tipo'] = 'cambio';
        $payload['producto_nuevo_id'] = $sustituto->id;
        $payload['cantidad_nueva'] = 1;

        $this->post(route('ventas.devoluciones.store', $venta), $payload)
            ->assertSessionHas('success');

        $devolucion = DevolucionVenta::first();
        $ventaNuevaId = $devolucion->venta_nueva_id;
        $this->assertNotNull($ventaNuevaId);
        $this->assertSame(10, $devuelto->fresh()->stock);
        $this->assertSame(4, $sustituto->fresh()->stock);

        $this->post(route('devoluciones.anular', $devolucion), [
            'motivo_anulacion' => 'Cambio equivocado',
        ])->assertSessionHas('success');

        $devolucion->refresh();
        $this->assertTrue($devolucion->estaAnulada());
        $this->assertNull($devolucion->venta_nueva_id);
        $this->assertDatabaseMissing('ventas', ['id' => $ventaNuevaId]);
        $this->assertSame(9, $devuelto->fresh()->stock);
        $this->assertSame(5, $sustituto->fresh()->stock);
        $this->assertEqualsWithDelta(0.0, (float) EgresoCaja::sum('monto'), 0.01);
    }

    public function test_no_se_puede_anular_dos_veces(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]]);

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 1])
        );

        $devolucion = DevolucionVenta::first();

        $this->post(route('devoluciones.anular', $devolucion), ['motivo_anulacion' => 'Primera']);
        $this->post(route('devoluciones.anular', $devolucion), ['motivo_anulacion' => 'Segunda'])
            ->assertSessionHas('error');

        $this->assertSame(1, EgresoCaja::where('categoria', 'devolucion')->where('monto', '<', 0)->count());
    }

    public function test_requiere_permiso_para_anular(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]]);

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 1])
        );

        $devolucion = DevolucionVenta::first();
        $this->user->revokePermissionTo('anular-devoluciones');

        $this->post(route('devoluciones.anular', $devolucion), [
            'motivo_anulacion' => 'Sin permiso',
        ])->assertRedirect();

        $this->assertFalse($devolucion->fresh()->estaAnulada());
    }

    public function test_reportes_netean_devoluciones(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10, 100.0);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 1]], 'efectivo', 100.0);

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 1])
        )->assertSessionHas('success');

        $desde = now()->startOfDay()->toImmutable();
        $hasta = now()->endOfDay()->toImmutable();

        $ingresos = app(ReporteIngresosService::class)->consolidado($desde, $hasta);
        $this->assertEqualsWithDelta(100.0, $ingresos['bruto'], 0.01);
        $this->assertEqualsWithDelta(100.0, $ingresos['devoluciones'], 0.01);
        $this->assertEqualsWithDelta(0.0, $ingresos['total'], 0.01);

        $dashboard = app(DashboardService::class)->resumenGeneral();
        $this->assertEqualsWithDelta(0.0, $dashboard['ingresos_hoy'], 0.01);
        $this->assertEqualsWithDelta(100.0, $dashboard['devoluciones_hoy'], 0.01);

        $metodo = app(DashboardService::class)->metodoPago($desde, $hasta);
        $this->assertEqualsWithDelta(0.0, $metodo['efectivo'], 0.01);

        $ventas = app(ReporteVentasService::class)->kpis($desde, $hasta);
        $this->assertEqualsWithDelta(100.0, $ventas['total'], 0.01);
        $this->assertEqualsWithDelta(100.0, $ventas['devoluciones'], 0.01);
        $this->assertEqualsWithDelta(0.0, $ventas['neto'], 0.01);
    }

    public function test_venta_totalmente_devuelta_se_marca_y_filtra(): void
    {
        $caja = Caja::factory()->abierta()->create();
        $producto = $this->producto(10);
        $venta = $this->vender($caja, [['producto' => $producto, 'cantidad' => 2]]);

        $this->post(
            route('ventas.devoluciones.store', $venta),
            $this->payload($venta, [$venta->detalles->first()->id => 2])
        )->assertSessionHas('success');

        $this->assertTrue($venta->fresh()->estaTotalmenteDevuelta());

        $this->get(route('ventas.index', ['con' => 'devuelta_total']))
            ->assertOk()
            ->assertSee($venta->correlativo);

        $this->get(route('ventas.index', ['con' => 'sin_devolucion']))
            ->assertOk()
            ->assertDontSee($venta->correlativo);
    }

    public function test_fuente_devolucion_sigue_en_catalogo(): void
    {
        $this->assertContains('devolucion', KardexService::fuentesValidas());
    }
}
