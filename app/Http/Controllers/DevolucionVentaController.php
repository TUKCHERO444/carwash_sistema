<?php

namespace App\Http\Controllers;

use App\Models\DetalleDevolucionVenta;
use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\EgresoCaja;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Rules\ProductoVendible;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Services\CorrelativoService;
use App\Services\KardexService;
use App\Services\PagoService;
use App\Support\FiltrosListado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class DevolucionVentaController extends Controller
{
    /**
     * Máximo de líneas por devolución (defensa ante payloads gigantes).
     */
    private const MAX_LINEAS = 50;

    /**
     * Máximo de unidades por línea (el tope real es la cantidad vendida).
     */
    private const MAX_CANTIDAD = 100000;

    public function __construct(
        private CajaService $cajaService,
        private KardexService $kardexService,
        private PagoService $pagoService,
    ) {}

    /**
     * Listado paginado de devoluciones y cambios con filtros.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $devoluciones = FiltrosListado::orden(
            $this->aplicarFiltros(DevolucionVenta::with([
                'venta', 'ventaNueva', 'user', 'metodoDiferencia', 'anuladaPor',
            ]), $request),
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->paginate(10)->withQueryString();

        return view('devoluciones.index', [
            'devoluciones' => $devoluciones,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'productos' => Producto::orderBy('nombre')->pluck('nombre', 'id'),
            'estados' => DevolucionVenta::ESTADOS,
        ]);
    }

    /**
     * Búsqueda AJAX del listado de devoluciones (solo tabla).
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(
            DevolucionVenta::with(['venta', 'ventaNueva', 'user', 'metodoDiferencia', 'anuladaPor']),
            $request
        );
        $total = (clone $query)->count();

        $devoluciones = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $devoluciones->count(),
            'truncado' => $total > $devoluciones->count(),
            'html' => view('devoluciones.partials.filas', compact('devoluciones'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'tipo' => ['nullable', 'in:devolucion,cambio'],
            'estado' => ['nullable', Rule::in(array_keys(DevolucionVenta::ESTADOS))],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'venta' => ['nullable', 'string', 'max:50'],
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:recientes,antiguos,total_desc'],
        ], FiltrosListado::reglasRango($request)));
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $venta = trim((string) $request->input('venta', ''));

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('correlativo', 'like', $like)
                        ->orWhere('motivo', 'like', $like)
                        ->orWhereHas('venta', fn (Builder $venta) => $venta->where('correlativo', 'like', $like))
                        ->orWhereHas('detalles.producto', fn (Builder $producto) => $producto->where('nombre', 'like', $like));
                });
            })
            ->when($request->filled('tipo'),
                fn (Builder $q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->when($request->filled('estado'),
                fn (Builder $q) => $q->where('estado', $request->string('estado')->toString()))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($venta !== '',
                fn (Builder $q) => $q->whereHas('venta',
                    fn (Builder $ventaQuery) => $ventaQuery->where('correlativo', 'like', '%'.$venta.'%')))
            ->when($request->filled('producto_id'),
                fn (Builder $q) => $q->whereHas('detalles',
                    fn (Builder $detalle) => $detalle->where('producto_id', $request->integer('producto_id'))))
            ->when($request->filled('total_min'),
                fn (Builder $q) => $q->where('total_devuelto', '>=', $request->float('total_min')))
            ->when($request->filled('total_max'),
                fn (Builder $q) => $q->where('total_devuelto', '<=', $request->float('total_max')));

        return FiltrosListado::rangoFechas($query, $request, 'created_at');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
            'total_desc' => fn (Builder $q) => $q->orderByDesc('total_devuelto')->orderByDesc('id'),
        ];
    }

    /**
     * Detalle de una devolución con trazabilidad completa.
     */
    public function show(DevolucionVenta $devolucion): View
    {
        $devolucion->load([
            'venta',
            'ventaNueva',
            'detalles.producto',
            'detalles.detalleVenta',
            'user',
            'caja',
            'metodoDiferencia',
            'anuladaPor',
        ]);

        return view('devoluciones.show', [
            'devolucion' => $devolucion,
            'egresos' => EgresoCaja::where('devolucion_id', $devolucion->id)->orderBy('id')->get(),
        ]);
    }

    /**
     * Formulario para devolver líneas de una venta existente.
     * Muestra por línea: vendida, ya devuelta y disponible, con el precio
     * efectivo (descuento prorrateado) que se reembolsará.
     */
    public function create(Venta $venta): View
    {
        $venta->load(['user', 'detalles.producto', 'devoluciones.detalles']);

        $factor = $this->factorPrecio($venta);
        $lineas = $venta->detalles->map(function (DetalleVenta $detalle) use ($venta, $factor) {
            $devuelta = $venta->cantidadDevueltaPorDetalle($detalle->id);
            $precioUnitario = round((float) $detalle->precio_unitario, 2);

            return [
                'detalle_venta_id' => $detalle->id,
                'producto_id' => $detalle->producto_id,
                'producto_nombre' => $detalle->producto->nombre,
                'precio_unitario' => $precioUnitario,
                'precio_efectivo' => round($precioUnitario * $factor, 2),
                'vendida' => (int) $detalle->cantidad,
                'devuelta' => $devuelta,
                'disponible' => (int) $detalle->cantidad - $devuelta,
            ];
        });

        $sustituto = null;
        $productoNuevoId = old('producto_nuevo_id');
        if ($productoNuevoId) {
            $producto = Producto::find($productoNuevoId);
            if ($producto) {
                $sustituto = [
                    'id' => $producto->id,
                    'nombre' => $producto->nombre,
                    'precio_venta' => (float) $producto->precio_venta,
                    'stock' => (int) $producto->stock,
                ];
            }
        }

        $reembolso = $this->pagoService->lineasDeVenta($venta);

        return view('ventas.devoluciones.create', [
            'venta' => $venta,
            'lineas' => $lineas,
            'sustituto' => $sustituto,
            'factor' => $factor,
            'reembolso' => $reembolso,
            'requiereMetodoReembolso' => $reembolso === [],
            'metodosPago' => $this->pagoService->metodosActivos(),
            'motivosBaja' => DetalleDevolucionVenta::MOTIVOS_BAJA,
        ]);
    }

    /**
     * Registra una devolución parcial o un cambio (devolución + nueva venta).
     *
     * La venta original nunca se modifica ni se elimina. Todo ocurre en una
     * única transacción: líneas de devolución, entradas Kardex, egreso(s) de
     * caja y, si es cambio, la venta sustituta con su salida Kardex y sus
     * líneas de pago (compensación por método + diferencia explícita).
     */
    public function store(Request $request, Venta $venta): RedirectResponse
    {
        $caja = $this->cajaService->getCajaActiva();
        if (! $caja) {
            return back()->with('error_caja', true)->withInput();
        }

        $request->validate([
            'motivo' => ['required', 'string', 'max:500'],
            'tipo' => ['required', 'in:devolucion,cambio'],
            'lineas' => ['required', 'array', 'min:1', 'max:'.self::MAX_LINEAS],
            'lineas.*.detalle_venta_id' => ['required', 'integer', 'exists:detalle_ventas,id', 'distinct'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:0', 'max:'.self::MAX_CANTIDAD],
            'lineas.*.reingresa_stock' => ['nullable', 'boolean'],
            'lineas.*.motivo_baja' => ['nullable', Rule::in(array_keys(DetalleDevolucionVenta::MOTIVOS_BAJA))],
            'producto_nuevo_id' => ['nullable', 'required_if:tipo,cambio', 'integer', 'exists:productos,id', new ProductoVendible],
            'cantidad_nueva' => ['nullable', 'required_if:tipo,cambio', 'integer', 'min:1', 'max:'.self::MAX_CANTIDAD],
            'metodo_reembolso' => ['nullable', Rule::in($this->pagoService->codigosActivos())],
            'metodo_pago_diferencia' => ['nullable', Rule::in($this->pagoService->codigosActivos())],
        ], [
            'motivo.required' => 'Debe indicar el motivo de la devolución.',
            'lineas.required' => 'Debe seleccionar al menos un producto a devolver.',
            'lineas.min' => 'Debe seleccionar al menos un producto a devolver.',
            'lineas.max' => 'No se pueden devolver más de '.self::MAX_LINEAS.' líneas a la vez.',
            'lineas.*.detalle_venta_id.distinct' => 'No se puede repetir la misma línea de la venta.',
            'producto_nuevo_id.required_if' => 'Debe seleccionar el producto sustituto para el cambio.',
            'cantidad_nueva.required_if' => 'Debe indicar la cantidad del producto sustituto.',
        ]);

        // El servidor no confía en el JS: descarta cantidades 0 y agrupa
        // cualquier repetición de la misma línea antes de validar topes.
        $lineasSolicitadas = $this->agruparLineas($request->input('lineas', []));

        if ($lineasSolicitadas === []) {
            return back()
                ->withErrors(['lineas' => 'Debe seleccionar al menos un producto a devolver.'])
                ->withInput();
        }

        try {
            $resultado = DB::transaction(function () use ($request, $venta, $caja, $lineasSolicitadas) {
                return $this->registrarDevolucion($request, $venta, $caja, $lineasSolicitadas);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            return back()->withErrors(['lineas' => $e->getMessage()])->withInput();
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['lineas' => 'No se pudo registrar la devolución. Intente nuevamente.'])->withInput();
        }

        /** @var DevolucionVenta $devolucion */
        [$devolucion, $ventaNueva] = $resultado;

        $mensaje = "Devolución {$devolucion->correlativo} registrada correctamente.";
        if ($ventaNueva) {
            $mensaje = "Cambio registrado: devolución {$devolucion->correlativo} y nueva venta {$ventaNueva->correlativo}.";
        }

        return redirect()->route('devoluciones.show', $devolucion)->with('success', $mensaje);
    }

    /**
     * Anula una devolución vigente revirtiendo stock, caja y (si es cambio)
     * la venta sustituta. No borra evidencia: deja estado, motivo y auditoría.
     */
    public function anular(Request $request, DevolucionVenta $devolucion): RedirectResponse
    {
        $request->validate([
            'motivo_anulacion' => ['required', 'string', 'max:500'],
        ], [
            'motivo_anulacion.required' => 'Debe indicar el motivo de la anulación.',
        ]);

        $caja = $this->cajaService->getCajaActiva();
        if (! $caja) {
            return back()->with('error_caja', true);
        }

        try {
            DB::transaction(function () use ($request, $devolucion, $caja) {
                $dev = DevolucionVenta::lockForUpdate()->findOrFail($devolucion->id);

                if ($dev->estaAnulada()) {
                    throw new RuntimeException('La devolución ya está anulada.');
                }

                $dev->load(['detalles', 'venta', 'ventaNueva.detalles']);

                // 1. Revertir stock de las líneas que sí reingresaron.
                $lineas = $dev->detalles->where('reingresa_stock', true);
                $ventaNueva = $dev->ventaNueva;

                $idsProductos = $lineas->pluck('producto_id')
                    ->merge($ventaNueva?->detalles->pluck('producto_id') ?? collect())
                    ->unique()->sort()->values();

                $productos = Producto::whereIn('id', $idsProductos)
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($lineas as $linea) {
                    $producto = $productos[$linea->producto_id] ?? null;
                    if (! $producto || (int) $producto->stock < (int) $linea->cantidad) {
                        throw new RuntimeException(
                            "No hay stock suficiente de \"{$linea->producto->nombre}\" para revertir la devolución."
                        );
                    }
                }

                foreach ($lineas as $linea) {
                    $producto = $productos[$linea->producto_id];
                    $stockAntes = (int) $producto->stock;

                    Producto::where('id', $producto->id)->decrement('stock', $linea->cantidad);
                    $producto->stock = $stockAntes - (int) $linea->cantidad;

                    $this->kardexService->registrarSalida(
                        $producto,
                        (int) $linea->cantidad,
                        $stockAntes,
                        'devolucion',
                        $dev->correlativo
                    );
                }

                // 2. Revertir la caja con un ingreso compensatorio por cada
                //    egreso de la devolución (o por el total si es histórica).
                $this->revertirCaja($caja, $dev);

                // 3. Si es cambio, anular también la venta sustituta.
                if ($ventaNueva) {
                    $this->anularVentaSustituta($ventaNueva, $productos);
                }

                // 4. Estado + auditoría.
                app(AuditService::class)->anotarAccion(
                    'anular devolución',
                    DevolucionVenta::class,
                    $dev->id
                );

                $dev->update([
                    'estado' => DevolucionVenta::ESTADO_ANULADA,
                    'anulada_at' => now(),
                    'anulada_user_id' => auth()->id(),
                    'motivo_anulacion' => trim((string) $request->input('motivo_anulacion')),
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo anular la devolución. Intente nuevamente.');
        }

        $redirect = redirect()->route('devoluciones.show', $devolucion)
            ->with('success', "Devolución {$devolucion->correlativo} anulada correctamente.");

        if ($devolucion->caja?->estado === 'cerrada') {
            $redirect->with('warning', 'La caja original de esta devolución está cerrada: el ingreso compensatorio quedó registrado en la caja activa.');
        }

        return $redirect;
    }

    /**
     * @return array{0: DevolucionVenta, 1: ?Venta}
     */
    private function registrarDevolucion(Request $request, Venta $venta, $caja, array $lineasSolicitadas): array
    {
        $ventaBloqueada = Venta::lockForUpdate()->findOrFail($venta->id);

        $detalles = DetalleVenta::where('venta_id', $ventaBloqueada->id)
            ->lockForUpdate()
            ->orderBy('producto_id')
            ->get()
            ->keyBy('id');

        $yaDevuelto = DetalleDevolucionVenta::whereIn('detalle_venta_id', $detalles->keys())
            ->whereHas('devolucion', fn ($q) => $q->where('venta_id', $ventaBloqueada->id)->vigentes())
            ->selectRaw('detalle_venta_id, SUM(cantidad) as total')
            ->groupBy('detalle_venta_id')
            ->pluck('total', 'detalle_venta_id');

        $yaDevueltoImporte = (float) DevolucionVenta::where('venta_id', $ventaBloqueada->id)
            ->vigentes()->sum('total_devuelto');

        // 1. Validar pertenencia y topes por línea (ya agrupadas).
        $lineasValidadas = [];
        foreach ($lineasSolicitadas as $linea) {
            $detalle = $detalles->get((int) $linea['detalle_venta_id']);

            if (! $detalle) {
                throw new RuntimeException('Una de las líneas seleccionadas no pertenece a esta venta.');
            }

            $cantidad = (int) $linea['cantidad'];
            $disponible = (int) $detalle->cantidad - (int) ($yaDevuelto[$detalle->id] ?? 0);

            if ($cantidad > $disponible) {
                throw new RuntimeException(
                    "La cantidad a devolver de \"{$detalle->producto->nombre}\" ({$cantidad}) "
                    ."excede la disponible ({$disponible})."
                );
            }

            if ($cantidad <= 0) {
                continue;
            }

            $lineasValidadas[] = [
                'detalle' => $detalle,
                'cantidad' => $cantidad,
                'reingresa_stock' => $linea['reingresa_stock'],
                'motivo_baja' => $linea['motivo_baja'],
            ];
        }

        if ($lineasValidadas === []) {
            throw new RuntimeException('Debe seleccionar al menos un producto a devolver.');
        }

        // 2. Precio efectivo (descuento/recargo prorrateado) y tope acumulado.
        $factor = $this->factorPrecio($ventaBloqueada);
        $totalDevuelto = 0.0;

        foreach ($lineasValidadas as &$linea) {
            $linea['precio_unitario'] = round((float) $linea['detalle']->precio_unitario, 2);
            $linea['precio_efectivo'] = round($linea['precio_unitario'] * $factor, 2);
            $linea['subtotal'] = round($linea['cantidad'] * $linea['precio_efectivo'], 2);
            $totalDevuelto += $linea['subtotal'];
        }
        unset($linea);

        $totalDevuelto = round($totalDevuelto, 2);

        $saldo = (float) $ventaBloqueada->total > 0
            ? round(max(0.0, (float) $ventaBloqueada->total - $yaDevueltoImporte), 2)
            : null;

        if ($saldo !== null) {
            $totalDevuelto = $this->ajustarAlSaldo(
                $lineasValidadas,
                $totalDevuelto,
                $saldo,
                $this->esDevolucionTotal($detalles, $yaDevuelto, $lineasValidadas)
            );
        }

        if ($totalDevuelto <= 0) {
            throw new RuntimeException('El importe a devolver debe ser mayor que cero.');
        }

        // 3. Producto sustituto (solo cambio) y bloqueo ordenado de productos.
        $productoNuevo = null;
        $cantidadNueva = 0;
        $precioNuevo = 0.0;
        $totalNuevo = 0.0;

        if ($request->input('tipo') === 'cambio') {
            $productoNuevo = Producto::findOrFail((int) $request->input('producto_nuevo_id'));

            if (! $productoNuevo->activo) {
                throw new RuntimeException("El producto \"{$productoNuevo->nombre}\" está inactivo.");
            }

            if (! $productoNuevo->esVendible()) {
                throw new RuntimeException(
                    "El producto \"{$productoNuevo->nombre}\" está registrado como consumo interno y no puede venderse."
                );
            }

            if ($productoNuevo->precio_venta === null || (float) $productoNuevo->precio_venta <= 0) {
                throw ValidationException::withMessages([
                    'producto_nuevo_id' => 'El producto sustituto no tiene un precio de venta vigente.',
                ]);
            }

            $cantidadNueva = (int) $request->input('cantidad_nueva');
            $precioNuevo = (float) $productoNuevo->precio_venta;
            $totalNuevo = round($cantidadNueva * $precioNuevo, 2);
        }

        $idsProductos = collect($lineasValidadas)
            ->where('reingresa_stock', true)
            ->map(fn ($linea) => $linea['detalle']->producto_id);

        if ($productoNuevo) {
            $idsProductos->push($productoNuevo->id);
        }

        $productos = Producto::whereIn('id', $idsProductos->unique()->sort()->values())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($productoNuevo) {
            $productoNuevo = $productos[$productoNuevo->id] ?? null;

            if (! $productoNuevo) {
                throw new RuntimeException('El producto sustituto ya no está disponible.');
            }

            if ($cantidadNueva > (int) $productoNuevo->stock) {
                throw new RuntimeException(
                    "Stock insuficiente para \"{$productoNuevo->nombre}\". "
                    ."Disponible: {$productoNuevo->stock}, requerido: {$cantidadNueva}."
                );
            }
        }

        // 4. Egresos y pagos del cambio (compensación por método + diferencia).
        $movimientos = $this->calcularMovimientosCaja(
            $request, $ventaBloqueada, $totalDevuelto, $totalNuevo
        );

        // 5. Cabecera DEV-XXXX.
        $correlativo = app(CorrelativoService::class)->siguiente('DEV');

        app(AuditService::class)->anotarAccion(
            $request->input('tipo') === 'cambio' ? 'registrar cambio' : 'registrar devolución'
        );

        $devolucion = DevolucionVenta::create([
            'correlativo' => $correlativo,
            'venta_id' => $ventaBloqueada->id,
            'caja_id' => $caja->id,
            'tipo' => $request->input('tipo'),
            'estado' => DevolucionVenta::ESTADO_VIGENTE,
            'motivo' => trim((string) $request->input('motivo')),
            'total_devuelto' => $totalDevuelto,
            'diferencia' => $movimientos['diferencia'],
            'tipo_diferencia' => $movimientos['tipo_diferencia'],
            'metodo_diferencia_id' => $movimientos['metodo_diferencia_id'],
            'user_id' => auth()->id(),
        ]);

        // 6. Líneas: stock + Kardex solo de las que reingresan.
        foreach ($lineasValidadas as $linea) {
            DetalleDevolucionVenta::create([
                'devolucion_id' => $devolucion->id,
                'detalle_venta_id' => $linea['detalle']->id,
                'producto_id' => $linea['detalle']->producto_id,
                'cantidad' => $linea['cantidad'],
                'reingresa_stock' => $linea['reingresa_stock'],
                'motivo_baja' => $linea['reingresa_stock'] ? null : ($linea['motivo_baja'] ?: 'otro'),
                'precio_unitario' => $linea['precio_unitario'],
                'precio_efectivo' => $linea['precio_efectivo'],
                'subtotal' => $linea['subtotal'],
            ]);
        }

        foreach ($productos as $producto) {
            $cantidad = (int) collect($lineasValidadas)
                ->filter(fn ($linea) => $linea['reingresa_stock'] && $linea['detalle']->producto_id === $producto->id)
                ->sum('cantidad');

            if ($cantidad <= 0) {
                continue;
            }

            $stockAntes = (int) $producto->stock;

            Producto::where('id', $producto->id)->increment('stock', $cantidad);
            $producto->stock = $stockAntes + $cantidad;

            $this->kardexService->registrarEntrada(
                $producto,
                $cantidad,
                $stockAntes,
                'devolucion',
                $devolucion->correlativo
            );
        }

        // 7. Egreso(s) compensatorio(s) en la caja activa.
        foreach ($movimientos['egresos'] as $i => $movimiento) {
            $this->registrarEgreso(
                $caja,
                $devolucion,
                $movimiento['codigo'],
                $movimiento['monto'],
                $i,
                count($movimientos['egresos'])
            );
        }

        // 8. Venta sustituta del cambio.
        $ventaNueva = null;
        if ($productoNuevo) {
            $ventaNueva = $this->registrarVentaSustituta(
                $ventaBloqueada,
                $productoNuevo,
                $cantidadNueva,
                $precioNuevo,
                $totalNuevo,
                $movimientos['pagos'],
                $caja,
                $devolucion
            );

            $devolucion->update(['venta_nueva_id' => $ventaNueva->id]);
        }

        return [$devolucion, $ventaNueva];
    }

    /**
     * Calcula los egresos de la devolución y los pagos de la venta sustituta.
     *
     * - La parte compensada (min(devuelto, sustituto)) se mueve con la misma
     *   mezcla de pago de la venta original: el neto por método queda en cero.
     * - La diferencia se cobra o reembolsa con el método elegido.
     *
     * @return array{
     *   egresos: list<array{codigo:string, monto:float}>,
     *   pagos: list<array{codigo:string, monto:float}>,
     *   diferencia: float,
     *   tipo_diferencia: string,
     *   metodo_diferencia_id: ?int,
     * }
     */
    private function calcularMovimientosCaja(
        Request $request,
        Venta $venta,
        float $totalDevuelto,
        float $totalNuevo
    ): array {
        $componentes = $this->pagoService->lineasDeVenta($venta);
        $metodoReembolso = $request->input('metodo_reembolso');

        if ($componentes === []) {
            if (! $metodoReembolso) {
                throw ValidationException::withMessages([
                    'metodo_reembolso' => 'No se pudo determinar el método de pago original. Selecciona el método de reembolso.',
                ]);
            }

            $componentes = [['codigo' => $metodoReembolso, 'monto' => $totalDevuelto]];
        }

        if ($totalNuevo <= 0) {
            // Devolución simple: reembolso completo (con override opcional).
            if ($metodoReembolso) {
                $componentes = [['codigo' => $metodoReembolso, 'monto' => $totalDevuelto]];
            }

            return [
                'egresos' => $this->prorratear($componentes, $totalDevuelto),
                'pagos' => [],
                'diferencia' => 0.0,
                'tipo_diferencia' => DevolucionVenta::TIPO_DIFERENCIA_NINGUNA,
                'metodo_diferencia_id' => null,
            ];
        }

        $compensacion = round(min($totalDevuelto, $totalNuevo), 2);
        $cobro = round(max(0.0, $totalNuevo - $totalDevuelto), 2);
        $reembolsoExtra = round(max(0.0, $totalDevuelto - $totalNuevo), 2);

        $egresos = $this->prorratear($componentes, $compensacion);
        $pagos = $this->prorratear($componentes, $compensacion);

        $metodoDiferencia = null;

        if ($cobro > 0) {
            $metodoDiferencia = $request->input('metodo_pago_diferencia') ?: $this->metodoPorDefecto();
            $pagos[] = ['codigo' => $metodoDiferencia, 'monto' => $cobro];
        }

        if ($reembolsoExtra > 0) {
            $metodoDiferencia = $request->input('metodo_reembolso') ?: $this->metodoPorDefecto();
            $egresos[] = ['codigo' => $metodoDiferencia, 'monto' => $reembolsoExtra];
        }

        $diferencia = round($totalNuevo - $totalDevuelto, 2);

        return [
            'egresos' => $egresos,
            'pagos' => $pagos,
            'diferencia' => $diferencia,
            'tipo_diferencia' => $diferencia > 0
                ? DevolucionVenta::TIPO_DIFERENCIA_COBRO
                : ($diferencia < 0 ? DevolucionVenta::TIPO_DIFERENCIA_REEMBOLSO : DevolucionVenta::TIPO_DIFERENCIA_NINGUNA),
            'metodo_diferencia_id' => $metodoDiferencia
                ? $this->pagoService->metodoIdParaCodigo($metodoDiferencia)
                : null,
        ];
    }

    /**
     * Crea la venta sustituta del cambio: descuenta stock del producto nuevo
     * con salida Kardex (fuente devolucion), registra sus líneas de pago y la
     * vincula a la devolución.
     */
    private function registrarVentaSustituta(
        Venta $ventaOriginal,
        Producto $producto,
        int $cantidad,
        float $precio,
        float $total,
        array $pagos,
        $caja,
        DevolucionVenta $devolucion
    ): Venta {
        $pagos = $this->normalizarPagos($pagos, $total);

        if ($pagos === []) {
            throw new RuntimeException('No se pudo determinar el pago de la venta sustituta.');
        }

        $correlativo = app(CorrelativoService::class)->siguiente('VTA');

        $ventaNueva = Venta::create([
            'correlativo' => $correlativo,
            'observacion' => "Cambio por devolución {$devolucion->correlativo} de {$ventaOriginal->correlativo}",
            'subtotal' => $total,
            'total' => $total,
            'user_id' => auth()->id(),
            'caja_id' => $caja->id,
        ]);

        $lineasPago = [];
        foreach ($pagos as $pago) {
            $metodoId = $this->pagoService->metodoIdParaCodigo($pago['codigo']);

            if (! $metodoId) {
                throw new RuntimeException(
                    "No existe el método de pago \"{$pago['codigo']}\" configurado. "
                    .'Configúralo o registra la venta sustituta con otro método.'
                );
            }

            $lineasPago[] = [
                'metodo_pago_id' => $metodoId,
                'codigo' => $pago['codigo'],
                'monto' => $pago['monto'],
            ];
        }

        $this->pagoService->guardarLineas($ventaNueva, $lineasPago, auth()->id(), $caja->id);

        DetalleVenta::create([
            'venta_id' => $ventaNueva->id,
            'producto_id' => $producto->id,
            'cantidad' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => $total,
        ]);

        $stockAntes = (int) $producto->stock;

        Producto::where('id', $producto->id)->decrement('stock', $cantidad);
        $producto->stock = $stockAntes - $cantidad;

        $this->kardexService->registrarSalida(
            $producto,
            $cantidad,
            $stockAntes,
            'devolucion',
            $devolucion->correlativo
        );

        return $ventaNueva;
    }

    /**
     * Registra un egreso compensatorio de la devolución.
     */
    private function registrarEgreso(
        $caja,
        DevolucionVenta $devolucion,
        string $codigo,
        float $monto,
        int $indice,
        int $total
    ): void {
        $tipoPago = $this->pagoService->tipoEgresoPara($codigo);

        if ($tipoPago === null) {
            throw new RuntimeException(
                "No se pudo clasificar el método de pago \"{$codigo}\" para el egreso. "
                .'Selecciona un método de reembolso válido.'
            );
        }

        $descripcion = "Devolución {$devolucion->correlativo} de {$devolucion->venta->correlativo} ({$devolucion->motivo})";
        if ($total > 1) {
            $descripcion .= ' [mixto '.($indice + 1).'/'.$total.']';
        }

        $this->cajaService->registrarEgreso($caja, [
            'monto' => round($monto, 2),
            'descripcion' => mb_substr($descripcion, 0, 500),
            'tipo_pago' => $tipoPago,
            'categoria' => 'devolucion',
            'devolucion_id' => $devolucion->id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * Revierte el dinero de una devolución anulada.
     */
    private function revertirCaja($caja, DevolucionVenta $devolucion): void
    {
        $egresos = EgresoCaja::where('devolucion_id', $devolucion->id)->orderBy('id')->get();

        if ($egresos->isEmpty()) {
            // Devolución histórica sin vínculo: reconstruye desde la venta.
            $componentes = $this->pagoService->lineasDeVenta($devolucion->venta);
            if ($componentes === []) {
                $componentes = [['codigo' => 'efectivo', 'monto' => (float) $devolucion->total_devuelto]];
            }

            foreach ($this->prorratear($componentes, (float) $devolucion->total_devuelto) as $movimiento) {
                $this->cajaService->registrarIngresoCompensatorio($caja, [
                    'monto' => $movimiento['monto'],
                    'descripcion' => "Anulación devolución {$devolucion->correlativo} (sin egreso histórico)",
                    'tipo_pago' => $this->pagoService->tipoEgresoPara($movimiento['codigo']) ?? 'efectivo',
                    'categoria' => 'devolucion',
                    'devolucion_id' => $devolucion->id,
                    'user_id' => auth()->id(),
                ]);
            }

            return;
        }

        foreach ($egresos as $egreso) {
            if ((float) $egreso->monto <= 0) {
                continue;
            }

            $this->cajaService->registrarIngresoCompensatorio($caja, [
                'monto' => (float) $egreso->monto,
                'descripcion' => "Anulación devolución {$devolucion->correlativo}",
                'tipo_pago' => $egreso->tipo_pago,
                'categoria' => 'devolucion',
                'devolucion_id' => $devolucion->id,
                'user_id' => auth()->id(),
            ]);
        }
    }

    /**
     * Anula la venta sustituta de un cambio (misma semántica que destroy).
     */
    private function anularVentaSustituta(Venta $ventaNueva, Collection $productos): void
    {
        if ($ventaNueva->devoluciones()->vigentes()->exists()) {
            throw new RuntimeException(
                "No se puede anular el cambio: la venta sustituta {$ventaNueva->correlativo} ya tiene devoluciones vigentes."
            );
        }

        foreach ($ventaNueva->detalles as $detalle) {
            $producto = $productos[$detalle->producto_id] ?? Producto::lockForUpdate()->find($detalle->producto_id);

            if (! $producto) {
                continue;
            }

            $stockAntes = (int) $producto->stock;

            Producto::where('id', $producto->id)->increment('stock', $detalle->cantidad);
            $producto->stock = $stockAntes + (int) $detalle->cantidad;

            $this->kardexService->registrarEntrada(
                $producto,
                (int) $detalle->cantidad,
                $stockAntes,
                'venta',
                $ventaNueva->correlativo
            );
        }

        $ventaNueva->pagos()->delete();

        app(AuditService::class)->anotarAccion('anular venta', Venta::class, $ventaNueva->id);

        $ventaNueva->delete();
    }

    /**
     * Agrupa por `detalle_venta_id` para que un payload repetido no multiplique
     * el tope. La validación `distinct` ya rechaza duplicados; esto es defensa
     * en profundidad.
     *
     * @param  array<int, array<string, mixed>>  $lineas
     * @return list<array{detalle_venta_id:int, cantidad:int, reingresa_stock:bool, motivo_baja:?string}>
     */
    private function agruparLineas(array $lineas): array
    {
        $agrupadas = [];

        foreach ($lineas as $linea) {
            $detalleId = (int) ($linea['detalle_venta_id'] ?? 0);
            $cantidad = (int) ($linea['cantidad'] ?? 0);

            if ($detalleId <= 0 || $cantidad <= 0) {
                continue;
            }

            if (! isset($agrupadas[$detalleId])) {
                $agrupadas[$detalleId] = [
                    'detalle_venta_id' => $detalleId,
                    'cantidad' => 0,
                    'reingresa_stock' => true,
                    'motivo_baja' => null,
                ];
            }

            $agrupadas[$detalleId]['cantidad'] += $cantidad;

            if (! $this->boolInput($linea['reingresa_stock'] ?? true)) {
                $agrupadas[$detalleId]['reingresa_stock'] = false;
                $agrupadas[$detalleId]['motivo_baja'] ??= $linea['motivo_baja'] ?? 'otro';
            }
        }

        return array_values($agrupadas);
    }

    /**
     * Prorratea un total entre componentes de pago.
     *
     * @param  list<array{codigo:string, monto:float}>  $componentes
     * @return list<array{codigo:string, monto:float}>
     */
    private function prorratear(array $componentes, float $total): array
    {
        $total = round($total, 2);
        $activos = array_values(array_filter($componentes, fn ($c) => (float) $c['monto'] > 0));

        if ($total <= 0 || $activos === []) {
            return [];
        }

        $totalPagos = round(array_sum(array_column($activos, 'monto')), 2);

        if ($totalPagos <= 0) {
            return [];
        }

        $resultado = [];
        $acumulado = 0.0;
        $n = count($activos);

        foreach ($activos as $i => $componente) {
            if ($i === $n - 1) {
                $monto = round($total - $acumulado, 2);
            } else {
                $monto = round($total * ((float) $componente['monto'] / $totalPagos), 2);
                $acumulado = round($acumulado + $monto, 2);
            }

            if ($monto > 0) {
                $resultado[] = ['codigo' => $componente['codigo'], 'monto' => $monto];
            }
        }

        $suma = round(array_sum(array_column($resultado, 'monto')), 2);
        $ajuste = round($total - $suma, 2);

        if (abs($ajuste) >= 0.01 && $resultado !== []) {
            $ultimo = count($resultado) - 1;
            $resultado[$ultimo]['monto'] = round($resultado[$ultimo]['monto'] + $ajuste, 2);
        }

        return array_values(array_filter($resultado, fn ($r) => $r['monto'] > 0));
    }

    /**
     * Ajusta el total al saldo efectivo de la venta (descuento/redondeo).
     *
     * @param  list<array<string, mixed>>  $lineas
     */
    private function ajustarAlSaldo(array &$lineas, float $total, float $saldo, bool $esTotal): float
    {
        $diferencia = round($total - $saldo, 2);

        if ($diferencia > 0) {
            for ($i = count($lineas) - 1; $i >= 0 && $diferencia > 0; $i--) {
                $recorte = min($lineas[$i]['subtotal'], $diferencia);
                $lineas[$i]['subtotal'] = round($lineas[$i]['subtotal'] - $recorte, 2);
                $diferencia = round($diferencia - $recorte, 2);
            }

            if ($diferencia > 0) {
                throw new RuntimeException('El importe a devolver excede el saldo pendiente de la venta.');
            }

            return round($saldo, 2);
        }

        if ($esTotal && $diferencia < 0) {
            $ultimo = count($lineas) - 1;
            $lineas[$ultimo]['subtotal'] = round($lineas[$ultimo]['subtotal'] + abs($diferencia), 2);

            return round($saldo, 2);
        }

        return $total;
    }

    /**
     * ¿La devolución agota todas las unidades vendidas?
     *
     * @param  Collection<int, DetalleVenta>  $detalles
     * @param  Collection<int, int|string>  $yaDevuelto
     * @param  list<array<string, mixed>>  $lineasValidadas
     */
    private function esDevolucionTotal(Collection $detalles, Collection $yaDevuelto, array $lineasValidadas): bool
    {
        $porDetalle = [];

        foreach ($lineasValidadas as $linea) {
            $id = $linea['detalle']->id;
            $porDetalle[$id] = ($porDetalle[$id] ?? 0) + $linea['cantidad'];
        }

        foreach ($detalles as $detalle) {
            $nuevo = (int) ($yaDevuelto[$detalle->id] ?? 0) + (int) ($porDetalle[$detalle->id] ?? 0);

            if ($nuevo < (int) $detalle->cantidad) {
                return false;
            }
        }

        return true;
    }

    /**
     * Factor de precio efectivo: total/subtotal (descuento o recargo).
     */
    private function factorPrecio(Venta $venta): float
    {
        $subtotal = (float) $venta->subtotal;
        $total = (float) $venta->total;

        if ($subtotal <= 0 || $total <= 0) {
            return 1.0;
        }

        return $total / $subtotal;
    }

    /**
     * Ajusta las líneas de pago de la venta sustituta a su total exacto.
     *
     * @param  list<array{codigo:string, monto:float}>  $pagos
     * @return list<array{codigo:string, monto:float}>
     */
    private function normalizarPagos(array $pagos, float $total): array
    {
        $pagos = array_values(array_filter($pagos, fn ($p) => (float) $p['monto'] > 0));

        if ($pagos === []) {
            return [];
        }

        $suma = round(array_sum(array_column($pagos, 'monto')), 2);
        $ajuste = round($total - $suma, 2);

        if (abs($ajuste) >= 0.01) {
            $ultimo = count($pagos) - 1;
            $pagos[$ultimo]['monto'] = round($pagos[$ultimo]['monto'] + $ajuste, 2);
        }

        return array_values(array_filter($pagos, fn ($p) => $p['monto'] > 0));
    }

    /**
     * Código de método por defecto para la diferencia.
     */
    private function metodoPorDefecto(): string
    {
        $metodos = $this->pagoService->metodosActivos();

        return $metodos->firstWhere('codigo', 'efectivo')?->codigo
            ?? $metodos->first()?->codigo
            ?? 'efectivo';
    }

    private function boolInput(mixed $valor, bool $default = true): bool
    {
        if ($valor === null || $valor === '') {
            return $default;
        }

        $booleano = filter_var($valor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $booleano ?? $default;
    }
}
