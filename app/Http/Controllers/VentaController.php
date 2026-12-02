<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\DevolucionVenta;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Rules\ProductoVendible;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Services\CorrelativoService;
use App\Services\KardexService;
use App\Services\PagoService;
use App\Services\TotalesService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use App\Support\StockAgotado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function __construct(
        private CajaService $cajaService,
        private KardexService $kardexService,
        private PagoService $pagoService,
        private TotalesService $totalesService,
    ) {}

    /**
     * Display a paginated listing of ventas with combinable filters.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(
            Venta::with(['user', 'pagos.metodoPago', 'detalles', 'devoluciones.detalles']),
            $request
        );

        $ventas = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->paginate(10)->withQueryString();

        return view('ventas.index', [
            'ventas' => $ventas,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'metodosPago' => MetodoPago::orderBy('orden')->pluck('nombre', 'codigo'),
        ]);
    }

    /**
     * Búsqueda AJAX del listado de ventas.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(
            Venta::with(['user', 'pagos.metodoPago', 'detalles', 'devoluciones.detalles']),
            $request
        );

        $total = (clone $query)->count();

        $ventas = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $ventas->count(),
            'truncado' => $total > $ventas->count(),
            'html' => view('ventas.partials.filas', compact('ventas'))->render(),
            'html_tarjetas' => view('ventas.partials.tarjetas', compact('ventas'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'metodo_pago' => ['nullable', 'string', 'max:30'],
            'con' => ['nullable', 'in:devolucion,sin_devolucion,devuelta_total'],
            'orden' => ['nullable', 'in:recientes,antiguos,total_desc,total_asc'],
        ], FiltrosListado::reglasRango($request)));
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('correlativo', 'like', $like)
                        ->orWhere('observacion', 'like', $like)
                        ->orWhereHas('detalles.producto', fn (Builder $producto) => $producto->where('nombre', 'like', $like));
                });
            })
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($request->filled('metodo_pago'),
                fn (Builder $q) => $q->whereHas('pagos.metodoPago',
                    fn (Builder $metodo) => $metodo->where('codigo', $request->string('metodo_pago')->toString())))
            ->when($request->filled('total_min'),
                fn (Builder $q) => $q->where('total', '>=', $request->float('total_min')))
            ->when($request->filled('total_max'),
                fn (Builder $q) => $q->where('total', '<=', $request->float('total_max')))
            ->when($request->input('con') === 'devolucion',
                fn (Builder $q) => $q->has('devoluciones'))
            ->when($request->input('con') === 'sin_devolucion',
                fn (Builder $q) => $q->doesntHave('devoluciones'))
            ->when($request->input('con') === 'devuelta_total',
                fn (Builder $q) => $q->whereRaw(
                    '(SELECT COALESCE(SUM(ddv.cantidad), 0)
                        FROM detalle_devoluciones_venta ddv
                        JOIN devoluciones_venta dv ON dv.id = ddv.devolucion_id
                       WHERE dv.venta_id = ventas.id AND dv.estado = ?)
                     >=
                     (SELECT COALESCE(SUM(dt.cantidad), 0)
                        FROM detalle_ventas dt
                       WHERE dt.venta_id = ventas.id)
                     AND EXISTS (SELECT 1 FROM detalle_ventas dtx WHERE dtx.venta_id = ventas.id)',
                    [DevolucionVenta::ESTADO_VIGENTE]
                ));

        return FiltrosListado::rangoFechas($query, $request, 'created_at');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'recientes' => fn (Builder $q) => $q->latest('created_at')->latest('id'),
            'antiguos' => fn (Builder $q) => $q->oldest('created_at')->oldest('id'),
            'total_desc' => fn (Builder $q) => $q->orderByDesc('total')->orderByDesc('id'),
            'total_asc' => fn (Builder $q) => $q->orderBy('total')->orderBy('id'),
        ];
    }

    /**
     * Show the form for creating a new venta.
     */
    public function create(): View
    {
        $metodosPago = $this->pagoService->metodosActivos();

        $idsOld = collect(old('productos', []))
            ->pluck('producto_id')
            ->filter()
            ->unique()
            ->values();

        $catalogoProductos = Producto::whereIn('id', $idsOld)
            ->get(['id', 'nombre', 'precio_venta', 'stock', 'inventario'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'precio_venta' => (float) $p->precio_venta,
                'stock' => (int) $p->stock,
                'stock_bajo' => $p->esta_en_alerta,
            ])
            ->values();

        $clienteGenerico = Cliente::generico();
        $clienteSeleccionado = old('cliente_id')
            ? Cliente::find(old('cliente_id'))
            : null;

        return view('ventas.create', compact(
            'metodosPago',
            'catalogoProductos',
            'clienteGenerico',
            'clienteSeleccionado',
        ));
    }

    /**
     * Search active productos by name (Ajax endpoint).
     * Must be registered BEFORE the resource route to avoid Route Model Binding conflicts.
     */
    public function buscarProductos(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        $productos = Producto::where('activo', true)
            ->where('destino', 'comercial')
            ->where('nombre', 'like', '%'.$q.'%')
            ->where('stock', '>', 0)
            ->select('id', 'nombre', 'precio_venta', 'stock', 'inventario')
            ->limit(10)
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'precio_venta' => $p->precio_venta,
                'stock' => $p->stock,
                'stock_bajo' => $p->esta_en_alerta,
            ]);

        return response()->json($productos);
    }

    /**
     * Store a newly created venta in the database.
     * Persists the venta header, all detalle lines, and decrements product stock
     * within a single DB transaction to guarantee atomicity.
     */
    public function store(Request $request): RedirectResponse
    {
        $caja = $this->cajaService->getCajaActiva();
        if (! $caja) {
            return back()->with('error_caja', true)->withInput();
        }

        $request->validate(array_merge([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'observacion' => ['nullable', 'string', 'max:500'],
            'subtotal' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'total' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
            'productos.*.precio_unitario' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos.*.subtotal' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
        ], $this->pagoService->reglas()), [
            'productos.required' => 'Debe agregar al menos un producto a la venta.',
            'productos.min' => 'Debe agregar al menos un producto a la venta.',
            'cliente_id.required' => 'Selecciona un cliente por DNI o usa el cliente genérico.',
            'cliente_id.exists' => 'El cliente seleccionado ya no existe. Búscalo nuevamente.',
        ]);

        $lineasPago = $this->pagoService->validar($request, (float) $request->total);

        // Coherencia aritmética (patrón Compras): los subtotales de línea se
        // recalculan en el servidor; subtotal y total de cabecera deben
        // cuadrar con el detalle (el total admite descuento).
        $lineas = $this->totalesService->normalizarLineasConCatalogo($request->productos, 'precio_unitario', 'subtotal');
        $suma = $this->totalesService->suma($lineas, 'subtotal');
        $this->totalesService->validarIgualdad((float) $request->subtotal, $suma, 'subtotal');
        $this->totalesService->validarCabecera((float) $request->total, $suma);

        // Stock previo a la venta: con él se detecta qué producto se agota
        // (pasa de > 0 a 0) y se avisa en la pantalla de destino.
        $stockInicial = [];
        foreach ($lineas as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            if ($item['cantidad'] > $producto->stock) {
                return back()->withErrors([
                    "productos.{$item['producto_id']}.cantidad" => "La cantidad de \"{$producto->nombre}\" ({$item['cantidad']}) excede el stock disponible ({$producto->stock}).",
                ])->withInput();
            }

            $stockInicial[$producto->id] ??= (int) $producto->stock;
        }

        $venta = null;
        $lineasPago = $lineasPago ?? [];
        $pagoService = $this->pagoService;
        DB::transaction(function () use ($request, $caja, &$venta, $lineasPago, $pagoService, $lineas, $suma) {
            $correlativo = app(CorrelativoService::class)->siguiente('VTA');

            $venta = Venta::create([
                'correlativo' => $correlativo,
                'observacion' => $request->observacion,
                'subtotal' => $suma,
                'total' => $request->total,
                'user_id' => auth()->id(),
                'cliente_id' => $request->cliente_id,
                'caja_id' => $caja->id,
            ]);

            $pagoService->guardarLineas($venta, $lineasPago, auth()->id(), $caja->id);

            foreach ($lineas as $item) {
                DetalleVenta::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $item['producto_id'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario'],
                    'subtotal' => $item['subtotal'],
                ]);

                $producto = Producto::find($item['producto_id']);
                $stockAntes = $producto->stock;

                Producto::where('id', $item['producto_id'])
                    ->decrement('stock', $item['cantidad']);

                $this->kardexService->registrarSalida(
                    $producto,
                    $item['cantidad'],
                    $stockAntes,
                    'venta',
                    $venta->correlativo
                );
            }
        });

        return StockAgotado::adjuntar(
            redirect()->route('ventas.show', $venta)
                ->with('success', 'Venta registrada correctamente.'),
            $stockInicial
        );
    }

    /**
     * Display the specified venta with all its details.
     */
    public function show(Venta $venta): View
    {
        $venta->load('cliente', 'user', 'detalles.producto', 'devoluciones.detalles', 'devoluciones.user', 'devoluciones.ventaNueva', 'pagos.metodoPago');

        return view('ventas.show', compact('venta'));
    }

    /**
     * Display the printable ticket for the specified venta.
     */
    public function ticket(Venta $venta): View
    {
        $venta->load('cliente', 'user', 'detalles.producto', 'pagos.metodoPago');

        return view('ventas.ticket', compact('venta'));
    }

    /**
     * Remove the specified venta from the database.
     * Restores product stock for each detalle line within a DB transaction.
     *
     * Una venta con devoluciones registradas no puede anularse: sus líneas ya
     * tienen movimientos Kardex de devolución que quedarían huérfanos. En ese
     * caso se rechaza con un mensaje explícito (la restricción FK restrict en
     * devoluciones_venta.venta_id lo impediría de todos modos).
     */
    public function destroy(Venta $venta): RedirectResponse
    {
        if ($venta->devoluciones()->vigentes()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('ventas.index'),
                'No se puede eliminar la venta '.$venta->correlativo.': tiene devoluciones vigentes. La anulación completa solo aplica a ventas sin devoluciones vigentes.'
            );
        }

        try {
            $correlativo = $venta->correlativo;

            DB::transaction(function () use ($venta, $correlativo) {
                // Las devoluciones anuladas ya no afectan stock ni caja, pero sus
                // FK (venta_id y detalle_venta_id) impiden el borrado. Se purgan
                // dejando el rastro en registros_auditoria.
                foreach ($venta->devoluciones()->anuladas()->get() as $devolucion) {
                    $devolucion->delete();
                }

                $venta->pagos()->delete();

                foreach ($venta->detalles as $detalle) {
                    $producto = Producto::find($detalle->producto_id);
                    $stockAntes = $producto->stock;

                    Producto::where('id', $detalle->producto_id)
                        ->increment('stock', $detalle->cantidad);

                    // Movimiento compensatorio (entrada) por la anulación de la venta
                    $this->kardexService->registrarEntrada(
                        $producto,
                        $detalle->cantidad,
                        $stockAntes,
                        'venta',
                        $correlativo
                    );
                }

                app(AuditService::class)->anotarAccion('anular venta');

                $venta->delete();
            });

            return redirect()->route('ventas.index')
                ->with('success', 'Venta eliminada y stock restaurado correctamente.');
        } catch (\Throwable $e) {
            if ($e instanceof QueryException && EliminacionBloqueada::esViolacionDeVinculos($e)) {
                return EliminacionBloqueada::redirigir(
                    route('ventas.index'),
                    'No se puede eliminar la venta porque tiene información vinculada en otros módulos.'
                );
            }

            return redirect()->route('ventas.index')
                ->with('error', 'No se pudo eliminar la venta. Intente nuevamente.');
        }
    }
}
