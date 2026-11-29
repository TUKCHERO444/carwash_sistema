<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresión de la cadena de demostración compras -> producto -> inventario.
 *
 * Fija el contrato que debe cumplir `DatabaseSeeder`:
 *   - las compras recibidas se siembran después de ventas y cambios de aceite,
 *     con cantidades que cubren la demanda real;
 *   - ningún producto termina con stock negativo y el Kardex no recorta salidas;
 *   - cada movimiento es aritméticamente coherente y sigue el orden cronológico;
 *   - las compras recibidas actualizan el costo sin romper el margen;
 *   - borradores y anuladas no generan movimientos de inventario.
 */
class SeederCompraInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_compras_recibidas_cubren_el_consumo_y_no_dejan_stock_negativo(): void
    {
        $this->seed();

        $this->assertSame(
            0,
            Producto::where('stock', '<', 0)->count(),
            'Ningún producto puede quedar con stock negativo.'
        );
        $this->assertSame(
            0,
            Producto::where('stock', 0)->count(),
            'Las compras demo deben dejar existencias en todos los productos activos.'
        );

        foreach (Producto::all() as $producto) {
            $this->assertGreaterThanOrEqual(
                $producto->stock,
                $producto->inventario,
                "El inventario del ciclo de {$producto->nombre} no puede ser menor que su stock."
            );
        }

        $comprasRecibidas = Compra::where('estado', 'recibida')->pluck('id');
        $this->assertNotEmpty($comprasRecibidas, 'La demo debe incluir compras recibidas.');

        $unidadesCompradas = (int) DetalleCompra::whereIn('compra_id', $comprasRecibidas)->sum('cantidad');
        $entradasKardex = (int) MovimientoKardex::where('fuente', 'compra')->sum('cantidad');
        $salidasKardex = (int) MovimientoKardex::where('tipo', 'salida')->sum('cantidad');

        $this->assertSame($unidadesCompradas, $entradasKardex, 'Cada unidad comprada debe tener su entrada de Kardex.');
        $this->assertSame(
            $unidadesCompradas - $salidasKardex,
            (int) Producto::sum('stock'),
            'El stock final debe ser exactamente compras recibidas menos salidas.'
        );
    }

    public function test_el_kardex_es_aritmeticamente_coherente_y_cronologico(): void
    {
        $this->seed();

        foreach (Producto::all() as $producto) {
            $stockCorrido = 0;

            $movimientos = $producto->movimientos()
                ->orderBy('fecha_movimiento')
                ->orderBy('id')
                ->get();

            foreach ($movimientos as $movimiento) {
                $this->assertSame(
                    $stockCorrido,
                    $movimiento->stock_antes,
                    "Stock antes incoherente en {$producto->nombre} ({$movimiento->origen_id})."
                );

                $esperado = $movimiento->tipo === 'entrada'
                    ? $stockCorrido + $movimiento->cantidad
                    : $stockCorrido - $movimiento->cantidad;

                $this->assertSame(
                    $esperado,
                    $movimiento->stock_despues,
                    "Stock después incoherente en {$producto->nombre} ({$movimiento->origen_id})."
                );
                $this->assertGreaterThanOrEqual(0, $movimiento->stock_despues);

                $stockCorrido = $movimiento->stock_despues;
            }

            $this->assertSame(
                $producto->stock,
                $stockCorrido,
                "El último movimiento de {$producto->nombre} debe coincidir con su stock."
            );
        }
    }

    public function test_las_compras_recibidas_actualizan_costo_y_conservan_el_margen(): void
    {
        $this->seed();

        $this->assertSame(
            0,
            DetalleCompra::whereNull('destino')->count(),
            'Toda línea demo debe declarar su destino (comercial o consumo interno).'
        );

        foreach (Producto::all() as $producto) {
            $ultimaCompra = DetalleCompra::query()
                ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
                ->where('compras.estado', 'recibida')
                ->where('detalle_compras.producto_id', $producto->id)
                ->orderByDesc('compras.fecha_recepcion')
                ->orderByDesc('detalle_compras.id')
                ->first();

            $this->assertNotNull($ultimaCompra, "{$producto->nombre} debe tener una compra recibida.");

            $this->assertEqualsWithDelta(
                (float) $ultimaCompra->costo_unitario,
                (float) $producto->precio_compra,
                0.001,
                "El costo de {$producto->nombre} debe ser el de su última compra recibida."
            );

            $this->assertLessThan(
                (float) $producto->precio_venta,
                (float) $producto->precio_compra,
                "La compra demo no puede dejar el costo de {$producto->nombre} por encima del precio de venta."
            );
        }

        foreach (Compra::with('detalles')->get() as $compra) {
            $sumaLineas = round((float) $compra->detalles->sum('subtotal'), 2);

            $this->assertEqualsWithDelta($sumaLineas, (float) $compra->subtotal, 0.001);
            $this->assertEqualsWithDelta($sumaLineas, (float) $compra->total, 0.001);

            foreach ($compra->detalles as $detalle) {
                $this->assertEqualsWithDelta(
                    round($detalle->cantidad * (float) $detalle->costo_unitario, 2),
                    (float) $detalle->subtotal,
                    0.001
                );
            }
        }
    }

    public function test_borradores_y_anuladas_no_mueven_inventario(): void
    {
        $this->seed();

        $origenesRecibidos = Compra::where('estado', 'recibida')->pluck('correlativo')->sort()->values()->all();
        $origenesKardex = MovimientoKardex::where('fuente', 'compra')
            ->distinct()
            ->pluck('origen_id')
            ->sort()
            ->values()
            ->all();

        $this->assertSame($origenesRecibidos, $origenesKardex);

        $this->assertGreaterThan(0, Compra::where('estado', 'borrador')->count());
        $this->assertGreaterThan(0, Compra::where('estado', 'anulada')->count());

        foreach (Compra::whereIn('estado', ['borrador', 'anulada'])->get() as $compra) {
            $this->assertGreaterThan(0, $compra->detalles()->count(), 'Los borradores demo deben tener líneas editables.');
        }
    }
}
