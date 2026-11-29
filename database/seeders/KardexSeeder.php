<?php

namespace Database\Seeders;

use App\Models\CambioAceite;
use App\Models\Compra;
use App\Models\DetalleVenta;
use App\Models\MovimientoKardex;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use RuntimeException;

class KardexSeeder extends Seeder
{
    /**
     * Reconstruye el Kardex a partir de operaciones reales, en orden
     * cronológico:
     *
     * 1. Entradas por compras recibidas (fuente='compra', origen=CMP-XXXX).
     * 2. Salidas por ventas (fuente='venta', origen=VTA-XXXX).
     * 3. Salidas por cambios de aceite confirmados (fuente='cambio_aceite',
     *    origen=placa del vehículo).
     *
     * Los productos nacen en 0 y las compras recibidas de CompraSeeder cubren
     * toda la demanda posterior, por lo que ninguna salida puede dejar stock
     * negativo. Si eso ocurriera, el seeder falla de forma ruidosa en lugar de
     * recortar el movimiento a 0 y fabricar un Kardex incoherente.
     *
     * `productos.inventario` conserva el stock del ciclo: se actualiza con cada
     * entrada (como hace la recepción real) y NO se descuenta con las salidas.
     * Así la alerta de consumo del 75 % tiene una referencia verdadera.
     */
    public function run(): void
    {
        MovimientoKardex::query()->delete();

        $productos = Producto::all()->keyBy('id');
        $eventos = $this->recolectarEventos();

        // Orden cronológico. A igualdad de fecha, las entradas van antes que
        // las salidas, para que una reposición del mismo día pueda cubrir el
        // consumo posterior.
        usort($eventos, function (array $a, array $b) {
            return [
                $a['fecha']->timestamp,
                $a['orden'],
                $a['secuencia'],
            ] <=> [
                $b['fecha']->timestamp,
                $b['orden'],
                $b['secuencia'],
            ];
        });

        $stock = [];
        $inventario = [];

        foreach ($eventos as $evento) {
            $producto = $productos->get($evento['producto_id']);

            if (! $producto) {
                continue;
            }

            $stockAntes = $stock[$producto->id] ?? 0;
            $cantidad = (int) $evento['cantidad'];

            if ($evento['tipo'] === 'entrada') {
                $stockDespues = $stockAntes + $cantidad;
                $inventario[$producto->id] = $stockDespues;
            } else {
                $stockDespues = $stockAntes - $cantidad;

                if ($stockDespues < 0) {
                    throw new RuntimeException(
                        "Kardex incoherente: {$producto->nombre} intenta salir {$cantidad} ".
                        "unidades con stock {$stockAntes} (origen {$evento['origen']})."
                    );
                }
            }

            $this->registrarMovimiento($producto, $evento, $stockAntes, $stockDespues);

            $stock[$producto->id] = $stockDespues;
        }

        foreach ($productos as $producto) {
            $producto->update([
                'stock' => $stock[$producto->id] ?? 0,
                'inventario' => $inventario[$producto->id] ?? 0,
            ]);
        }
    }

    /**
     * Reúne todas las operaciones con su fecha real. No toca stock: solo arma
     * la línea de tiempo que luego se procesa en orden.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recolectarEventos(): array
    {
        $eventos = [];
        $secuencia = 0;

        // 1. Entradas por compras recibidas.
        $compras = Compra::where('estado', 'recibida')
            ->with('detalles')
            ->orderBy('fecha_recepcion')
            ->orderBy('id')
            ->get();

        foreach ($compras as $compra) {
            $fecha = $compra->fecha_recepcion?->copy()
                ?? $compra->fecha?->copy()->setTime(9, 0)
                ?? now();

            foreach ($compra->detalles as $detalle) {
                $eventos[] = [
                    'tipo' => 'entrada',
                    'fuente' => 'compra',
                    'origen' => (string) $compra->correlativo,
                    'producto_id' => (int) $detalle->producto_id,
                    'cantidad' => (int) $detalle->cantidad,
                    'costo_unitario' => (float) $detalle->costo_unitario,
                    'usuario_id' => (int) $compra->user_id,
                    'fecha' => $fecha,
                    'orden' => 0,
                    'secuencia' => $secuencia++,
                ];
            }
        }

        // 2. Salidas por venta.
        $detalleVentas = DetalleVenta::with('venta')
            ->orderBy('venta_id')
            ->orderBy('id')
            ->get();

        foreach ($detalleVentas as $detalle) {
            $venta = $detalle->venta;

            if (! $venta) {
                continue;
            }

            $eventos[] = [
                'tipo' => 'salida',
                'fuente' => 'venta',
                'origen' => (string) $venta->correlativo,
                'producto_id' => (int) $detalle->producto_id,
                'cantidad' => (int) $detalle->cantidad,
                'costo_unitario' => 0,
                'usuario_id' => (int) $venta->user_id,
                'fecha' => $venta->created_at?->copy() ?? now(),
                'orden' => 1,
                'secuencia' => $secuencia++,
            ];
        }

        // 3. Salidas por cambio de aceite confirmado. El origen es la placa,
        //    igual que en producción.
        $cambios = CambioAceite::where('estado', 'confirmado')
            ->with(['vehiculo', 'productos'])
            ->get();

        foreach ($cambios as $cambio) {
            $fecha = $cambio->fecha?->copy()->setTime(12, 0) ?? now();

            foreach ($cambio->productos as $producto) {
                $eventos[] = [
                    'tipo' => 'salida',
                    'fuente' => 'cambio_aceite',
                    'origen' => (string) ($cambio->vehiculo?->placa ?? 'N/A'),
                    'producto_id' => (int) $producto->id,
                    'cantidad' => (int) $producto->pivot->cantidad,
                    'costo_unitario' => 0,
                    'usuario_id' => (int) $cambio->user_id,
                    'fecha' => $fecha,
                    'orden' => 1,
                    'secuencia' => $secuencia++,
                ];
            }
        }

        return $eventos;
    }

    /**
     * @param  array<string, mixed>  $evento
     */
    private function registrarMovimiento(
        Producto $producto,
        array $evento,
        int $stockAntes,
        int $stockDespues
    ): void {
        // Las entradas traen el costo de la línea de compra; las salidas se
        // valorizan al costo vigente del producto.
        $costoUnitario = (float) $evento['costo_unitario'];

        if ($costoUnitario <= 0) {
            $costoUnitario = (float) $producto->precio_compra;
        }

        MovimientoKardex::create([
            'producto_id' => $producto->id,
            'tipo' => $evento['tipo'],
            'fuente' => $evento['fuente'],
            'origen_id' => $evento['origen'],
            'cantidad' => $evento['cantidad'],
            'stock_antes' => $stockAntes,
            'stock_despues' => $stockDespues,
            'costo_unitario' => round($costoUnitario, 2),
            'costo_total' => round($evento['cantidad'] * $costoUnitario, 2),
            'usuario_id' => $evento['usuario_id'] ?: 1,
            'fecha_movimiento' => $evento['fecha'],
        ]);
    }
}
