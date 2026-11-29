<?php

namespace Database\Seeders;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CompraSeeder extends Seeder
{
    /**
     * Siembra compras de demostración coherentes con el inventario.
     *
     * Corre DESPUÉS de VentaSeeder/DetalleVentaSeeder y de
     * CambioAceiteSeeder/CambioProductoSeeder, y ANTES de KardexSeeder. Así
     * puede leer la demanda real de cada producto (ventas + cambios de aceite
     * confirmados) y comprar al menos esa cantidad: las entradas de Kardex
     * justifican todas las salidas posteriores y ningún producto queda con
     * stock negativo ni con movimientos recortados.
     *
     * Las compras recibidas imitan el flujo real de recepción:
     *   - actualizan `productos.precio_compra` con el costo de la línea;
     *   - mantienen el costo por debajo del precio de venta;
     *   - registran el destino de cada línea (comercial / consumo interno).
     *
     * El stock y el Kardex no se escriben aquí: los materializa KardexSeeder,
     * único punto que reconstruye la cadena compras -> producto -> inventario.
     */
    public function run(): void
    {
        $proveedores = Proveedor::where('estado', '1')->orderBy('id')->get();
        $productos = Producto::where('activo', 1)->orderBy('id')->get();

        if ($proveedores->isEmpty() || $productos->isEmpty()) {
            $this->command?->warn('CompraSeeder requiere proveedores activos y productos.');

            return;
        }

        $demanda = $this->demandaPorProducto();

        // 1) Compra de apertura: cubre todo el consumo histórico del periodo.
        //    Es la mercadería que luego descuentan las ventas y los cambios de
        //    aceite confirmados.
        $lineasApertura = $this->lineasApertura($productos, $demanda);
        $this->crearCompra([
            'correlativo' => 'CMP-0001',
            'proveedor_id' => $proveedores->get(0)->id,
            'fecha' => now()->subMonths(8)->format('Y-m-d'),
            'tipo_documento' => 'Factura',
            'numero_documento' => 'F001-000001',
            'estado' => 'recibida',
            'observaciones' => 'Carga inicial de inventario: cubre el consumo histórico de ventas y cambios de aceite.',
            'user_id' => 1,
            'fecha_recepcion' => now()->subMonths(8)->setTime(9, 0),
        ], $lineasApertura);
        $this->aplicarCostos($productos, $lineasApertura);

        // 2) Reposición de stock de seguridad: un colchón del 40 % de la
        //    demanda, para que el producto no quede al borde del agotado y la
        //    alerta de stock tenga un ciclo de referencia real.
        $lineasReposicion = $this->lineasReposicion($productos, $demanda);
        $this->crearCompra([
            'correlativo' => 'CMP-0002',
            'proveedor_id' => $proveedores->get(1 % $proveedores->count())->id,
            'fecha' => now()->subMonth()->format('Y-m-d'),
            'tipo_documento' => 'Boleta',
            'numero_documento' => 'B001-000245',
            'estado' => 'recibida',
            'observaciones' => 'Reposición de stock de seguridad para la temporada alta.',
            'user_id' => 1,
            'fecha_recepcion' => now()->subMonth()->setTime(10, 0),
        ], $lineasReposicion);
        $this->aplicarCostos($productos, $lineasReposicion);

        // 3) Borrador listo para recibir: tiene líneas y total, pero todavía
        //    no mueve inventario ni caja.
        $lineasBorrador = $this->lineasBorrador($productos, $demanda, 0, 5);
        $this->crearCompra([
            'correlativo' => null,
            'proveedor_id' => $proveedores->get(2 % $proveedores->count())->id,
            'fecha' => now()->subDays(2)->format('Y-m-d'),
            'tipo_documento' => 'Factura',
            'numero_documento' => 'F001-000987',
            'estado' => 'borrador',
            'observaciones' => 'Compra lista para recibir: al confirmarla ingresará stock, Kardex y egreso de caja.',
            'user_id' => 1,
        ], $lineasBorrador);

        // 4) Segundo borrador, en revisión por el administrador.
        $lineasRevision = $this->lineasBorrador($productos, $demanda, 5, 3);
        $this->crearCompra([
            'correlativo' => null,
            'proveedor_id' => $proveedores->get(3 % $proveedores->count())->id,
            'fecha' => now()->subDay()->format('Y-m-d'),
            'tipo_documento' => 'Nota de venta',
            'numero_documento' => 'NV-000456',
            'estado' => 'borrador',
            'observaciones' => 'Borrador en revisión: pendiente de validar cantidades antes de recibir.',
            'user_id' => 1,
        ], $lineasRevision);

        // 5) Compra anulada: conserva sus líneas para auditoría, pero no tiene
        //    efecto sobre stock, Kardex ni caja.
        $lineasAnuladas = $this->lineasBorrador($productos, $demanda, 10, 2);
        $this->crearCompra([
            'correlativo' => null,
            'proveedor_id' => $proveedores->get(4 % $proveedores->count())->id,
            'fecha' => now()->subDays(20)->format('Y-m-d'),
            'tipo_documento' => 'Ticket',
            'numero_documento' => 'T001-000123',
            'estado' => 'anulada',
            'observaciones' => 'Anulada por error del proveedor en el documento de venta.',
            'user_id' => 1,
            'fecha_anulacion' => now()->subDays(19),
        ], $lineasAnuladas);
    }

    /**
     * Demanda real por producto: unidades vendidas más unidades consumidas en
     * cambios de aceite confirmados (las únicas que KardexSeeder descuenta).
     *
     * @return array<int, int>
     */
    private function demandaPorProducto(): array
    {
        $ventas = DB::table('detalle_ventas')
            ->selectRaw('producto_id, SUM(cantidad) as total')
            ->groupBy('producto_id')
            ->pluck('total', 'producto_id');

        $cambios = DB::table('cambio_productos')
            ->join('cambio_aceites', 'cambio_aceites.id', '=', 'cambio_productos.cambio_aceite_id')
            ->where('cambio_aceites.estado', 'confirmado')
            ->selectRaw('cambio_productos.producto_id as producto_id, SUM(cambio_productos.cantidad) as total')
            ->groupBy('cambio_productos.producto_id')
            ->pluck('total', 'cambio_productos.producto_id');

        $demanda = [];

        foreach ([$ventas, $cambios] as $fuente) {
            foreach ($fuente as $productoId => $total) {
                $id = (int) $productoId;
                $demanda[$id] = ($demanda[$id] ?? 0) + (int) $total;
            }
        }

        return $demanda;
    }

    /**
     * Líneas de la compra de apertura: una por producto activo.
     *
     * La cantidad cubre toda la demanda del periodo y deja una carga mínima
     * de 5 unidades para los productos sin rotación, de modo que el catálogo
     * demo nunca arranque vacío.
     *
     * @param  Collection<int, Producto>  $productos
     * @param  array<int, int>  $demanda
     * @return array<int, array<string, mixed>>
     */
    private function lineasApertura(Collection $productos, array $demanda): array
    {
        return $productos->map(function (Producto $producto) use ($demanda) {
            $consumo = $demanda[$producto->id] ?? 0;

            return $this->linea(
                $producto,
                max(5, $consumo),
                $this->costoUnitario($producto, 0.98)
            );
        })->values()->all();
    }

    /**
     * Líneas de reposición: colchón del 40 % de la demanda (mínimo 2).
     *
     * @param  Collection<int, Producto>  $productos
     * @param  array<int, int>  $demanda
     * @return array<int, array<string, mixed>>
     */
    private function lineasReposicion(Collection $productos, array $demanda): array
    {
        return $productos->map(function (Producto $producto) use ($demanda) {
            $consumo = $demanda[$producto->id] ?? 0;

            return $this->linea(
                $producto,
                max(2, (int) ceil($consumo * 0.40)),
                $this->costoUnitario($producto, 1.02)
            );
        })->values()->all();
    }

    /**
     * Líneas de un borrador/anulada: toma productos a partir del desplazamiento
     * indicado, sin repetir producto y con cantidades pequeñas de reposición.
     *
     * @param  Collection<int, Producto>  $productos
     * @param  array<int, int>  $demanda
     * @return array<int, array<string, mixed>>
     */
    private function lineasBorrador(Collection $productos, array $demanda, int $desde, int $cuantas): array
    {
        return $productos
            ->slice($desde, $cuantas)
            ->map(function (Producto $producto) use ($demanda) {
                $consumo = $demanda[$producto->id] ?? 0;

                return $this->linea(
                    $producto,
                    max(3, (int) ceil($consumo * 0.25)),
                    $this->costoUnitario($producto, 1.00)
                );
            })
            ->values()
            ->all();
    }

    /**
     * Arma una línea de detalle con el destino del producto y el subtotal
     * recalculado en el servidor (nunca se confía en el formulario).
     *
     * @return array<string, mixed>
     */
    private function linea(Producto $producto, int $cantidad, float $costoUnitario): array
    {
        return [
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'costo_unitario' => $costoUnitario,
            'subtotal' => round($cantidad * $costoUnitario, 2),
            'destino' => $producto->destino ?: 'comercial',
        ];
    }

    /**
     * Costo de compra coherente: parte del costo vigente del producto, aplica
     * una variación pequeña y nunca supera el 95 % del precio de venta, para
     * no sembrar productos con margen perdido.
     */
    private function costoUnitario(Producto $producto, float $factor): float
    {
        $precioVenta = (float) $producto->precio_venta;
        $costoBase = (float) $producto->precio_compra;

        if ($costoBase <= 0) {
            $costoBase = $precioVenta > 0 ? round($precioVenta / 1.5, 2) : 1.00;
        }

        $costo = round($costoBase * $factor, 2);

        if ($precioVenta > 0) {
            $costo = min($costo, round($precioVenta * 0.95, 2));
        }

        return max(0.01, $costo);
    }

    /**
     * Crea la cabecera y sus líneas. El total se recalcula desde los subtotales
     * para que la compra siempre sume exactamente lo que muestran sus líneas.
     *
     * @param  array<string, mixed>  $cabecera
     * @param  array<int, array<string, mixed>>  $lineas
     */
    private function crearCompra(array $cabecera, array $lineas): Compra
    {
        $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);

        $compra = Compra::create(array_merge($cabecera, [
            'subtotal' => $subtotal,
            'total' => $subtotal,
        ]));

        foreach ($lineas as $linea) {
            DetalleCompra::create($linea + ['compra_id' => $compra->id]);
        }

        return $compra;
    }

    /**
     * Replica el efecto de la recepción sobre el costo del producto: el último
     * costo recibido pasa a `precio_compra` y se recalcula `precio_incoherente`.
     *
     * @param  Collection<int, Producto>  $productos
     * @param  array<int, array<string, mixed>>  $lineas
     */
    private function aplicarCostos(Collection $productos, array $lineas): void
    {
        $porId = $productos->keyBy('id');

        foreach ($lineas as $linea) {
            $producto = $porId->get($linea['producto_id']);

            if (! $producto) {
                continue;
            }

            $costo = (float) $linea['costo_unitario'];

            $producto->update([
                'precio_compra' => $costo,
                'precio_incoherente' => $producto->precio_venta > 0 && $costo > $producto->precio_venta,
            ]);
        }
    }
}
