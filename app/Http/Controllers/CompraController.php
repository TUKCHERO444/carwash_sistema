<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Compra;
use App\Models\CompraPago;
use App\Models\DetalleCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Services\KardexService;
use App\Support\FiltrosListado;
use App\Support\Limites;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    /**
     * Estados posibles de una compra y las transiciones permitidas desde cada uno.
     *
     * `recibida` y `anulada` son terminales en el Hito 1: una compra ya recibida no
     * puede revertirse, porque ya movió inventario, Kardex y caja. Agregar esos casos
     * más adelante exigiría una reversión transaccional, no una simple actualización.
     */
    private const TRANSICIONES = [
        'borrador' => ['recibida', 'anulada'],
        'recibida' => [],
        'anulada' => [],
    ];

    private const TIPOS_DOCUMENTO = ['Factura', 'Boleta', 'Ticket', 'Nota de venta', 'Guia de remision', 'Otros'];

    private const MENSAJES = [
        'proveedor_id.required' => 'Debe seleccionar un proveedor.',
        'proveedor_id.exists' => 'El proveedor seleccionado no existe.',
        'fecha.required' => 'La fecha de la compra es obligatoria.',
        'fecha.date' => 'La fecha de la compra no es válida.',
        'tipo_documento.required' => 'Debe seleccionar el tipo de documento.',
        'tipo_documento.in' => 'El tipo de documento no es válido.',
        'numero_documento.required' => 'El número de documento es obligatorio.',
        'numero_documento.max' => 'El número de documento es demasiado largo.',
        'observaciones.max' => 'Las observaciones son demasiado largas.',
        'detalle.required' => 'Debe agregar al menos un producto a la compra.',
        'detalle.min' => 'Debe agregar al menos un producto a la compra.',
        'detalle.*.producto_id.required' => 'Cada línea debe tener un producto.',
        'detalle.*.producto_id.exists' => 'Uno de los productos seleccionados no existe.',
        'detalle.*.producto_id.distinct' => 'No puede repetir el mismo producto en dos líneas.',
        'detalle.*.cantidad.required' => 'Cada línea debe tener una cantidad.',
        'detalle.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
        'detalle.*.cantidad.max' => 'La cantidad es demasiado grande.',
        'detalle.*.costo_unitario.required' => 'Cada línea debe tener un costo unitario.',
        'detalle.*.costo_unitario.numeric' => 'El costo unitario debe ser numérico.',
        'detalle.*.costo_unitario.min' => 'El costo unitario no puede ser negativo.',
        'detalle.*.destino.in' => 'El destino seleccionado en una línea no es válido.',
    ];

    /**
     * Reglas de validación compartidas entre store y update.
     */
    private function reglas(): array
    {
        return [
            'proveedor_id' => ['required', 'integer', 'exists:proveedores,id'],
            'fecha' => ['required', 'date'],
            'tipo_documento' => ['required', 'string', 'max:20', 'in:'.implode(',', self::TIPOS_DOCUMENTO)],
            'numero_documento' => ['required', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'detalle' => ['required', 'array', 'min:1'],
            'detalle.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct'],
            'detalle.*.cantidad' => ['required', 'integer', 'min:1', 'max:999999'],
            'detalle.*.costo_unitario' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'detalle.*.destino' => ['nullable', 'string', 'in:'.implode(',', array_keys(Producto::DESTINOS))],
        ];
    }

    /**
     * Listado de compras con filtros combinables.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $compras = FiltrosListado::orden(
            $this->aplicarFiltros(Compra::query()->with(['proveedor', 'user']), $request),
            $request->input('orden'),
            $this->ordenes(),
            'fecha_desc'
        )->paginate(10)->withQueryString();

        return view('compras.index', [
            'compras' => $compras,
            'proveedores' => Proveedor::orderBy('razon_social')->pluck('razon_social', 'id'),
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Búsqueda AJAX del listado de compras.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Compra::query()->with(['proveedor', 'user']), $request);
        $total = (clone $query)->count();

        $compras = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'fecha_desc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $compras->count(),
            'truncado' => $total > $compras->count(),
            'html' => view('compras.partials.filas', compact('compras'))->render(),
            'html_tarjetas' => view('compras.partials.tarjetas', compact('compras'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'estado' => ['nullable', 'in:borrador,recibida,anulada'],
            'proveedor_id' => ['nullable', 'integer', 'min:1'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'con' => ['nullable', 'in:egreso,sin_egreso'],
            'orden' => ['nullable', 'in:fecha_desc,fecha_asc'],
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
                        ->orWhere('tipo_documento', 'like', $like)
                        ->orWhere('numero_documento', 'like', $like)
                        ->orWhereHas('proveedor', function (Builder $proveedor) use ($like) {
                            $proveedor->where('razon_social', 'like', $like)
                                ->orWhere('ruc', 'like', $like);
                        });
                });
            })
            ->when($request->filled('estado'),
                fn (Builder $q) => $q->where('estado', $request->string('estado')->toString()))
            ->when($request->filled('proveedor_id'),
                fn (Builder $q) => $q->where('proveedor_id', $request->integer('proveedor_id')))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($request->filled('total_min'),
                fn (Builder $q) => $q->where('total', '>=', $request->float('total_min')))
            ->when($request->filled('total_max'),
                fn (Builder $q) => $q->where('total', '<=', $request->float('total_max')))
            ->when($request->input('con') === 'egreso',
                fn (Builder $q) => $q->whereNotNull('egreso_caja_id'))
            ->when($request->input('con') === 'sin_egreso',
                fn (Builder $q) => $q->whereNull('egreso_caja_id'));

        return FiltrosListado::rangoFechas($query, $request, 'fecha');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'fecha_desc' => fn (Builder $q) => $q->orderByDesc('fecha')->orderByDesc('id'),
            'fecha_asc' => fn (Builder $q) => $q->orderBy('fecha')->orderBy('id'),
        ];
    }

    public function create(): View
    {
        $proveedores = Proveedor::where('estado', '1')->orderBy('razon_social')->get();
        // `precio_venta` viaja al formulario para avisar en vivo cuando el costo
        // supera el precio de venta (margen negativo).
        $productos = Producto::where('activo', 1)->orderBy('nombre')->get(['id', 'nombre', 'precio_compra', 'precio_venta', 'stock']);

        return view('compras.create', compact('proveedores', 'productos'));
    }

    /**
     * Busca proveedores activos por razón social o RUC para el autocomplete
     * del formulario de compra.
     */
    public function buscarProveedores(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        $proveedores = Proveedor::where('estado', '1')
            ->where(function ($query) use ($q) {
                $query->where('razon_social', 'like', '%'.$q.'%')
                    ->orWhere('ruc', 'like', '%'.$q.'%');
            })
            ->select('id', 'razon_social', 'ruc')
            ->limit(10)
            ->get();

        return response()->json($proveedores);
    }

    /**
     * Busca productos activos por nombre para el autocomplete del formulario de compra.
     */
    public function buscarProductos(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        $productos = Producto::where('activo', 1)
            ->where('nombre', 'like', '%'.$q.'%')
            ->select('id', 'nombre', 'precio_compra', 'precio_venta', 'stock')
            ->limit(10)
            ->get();

        return response()->json($productos);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglas(), self::MENSAJES);

        $compra = DB::transaction(function () use ($validated, $request) {
            [$lineas, $subtotal] = $this->prepararLineas($validated['detalle']);

            app(AuditService::class)->anotarAccion('crear borrador', Compra::class);

            $compra = Compra::create([
                'correlativo' => null,
                'proveedor_id' => $validated['proveedor_id'],
                'fecha' => $validated['fecha'],
                'tipo_documento' => $validated['tipo_documento'],
                'numero_documento' => $validated['numero_documento'],
                'estado' => 'borrador',
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'observaciones' => $validated['observaciones'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            $this->guardarLineas($compra, $lineas);

            return $compra;
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Compra registrada como borrador. Recíbela para ingresar las existencias.');
    }

    public function show(Compra $compra): View
    {
        $compra->load(['proveedor', 'user', 'detalles.producto', 'pagosCompra.egresoCaja', 'egresoCaja']);

        return view('compras.show', compact('compra'));
    }

    public function edit(Compra $compra): View|RedirectResponse
    {
        if ($this->rechazarSiNoEsBorrador($compra)) {
            return redirect()->route('compras.show', $compra);
        }

        $compra->load('detalles.producto');
        $proveedores = Proveedor::where('estado', '1')->orderBy('razon_social')->get();
        $productos = Producto::where('activo', 1)->orderBy('nombre')->get(['id', 'nombre', 'precio_compra', 'precio_venta', 'stock']);

        return view('compras.edit', compact('compra', 'proveedores', 'productos'));
    }

    public function update(Request $request, Compra $compra): RedirectResponse
    {
        if ($this->rechazarSiNoEsBorrador($compra)) {
            return redirect()->route('compras.show', $compra);
        }

        $validated = $request->validate($this->reglas(), self::MENSAJES);

        DB::transaction(function () use ($compra, $validated) {
            [$lineas, $subtotal] = $this->prepararLineas($validated['detalle']);

            app(AuditService::class)->anotarAccion('actualizar borrador', Compra::class, $compra->getKey());

            $compra->update([
                'proveedor_id' => $validated['proveedor_id'],
                'fecha' => $validated['fecha'],
                'tipo_documento' => $validated['tipo_documento'],
                'numero_documento' => $validated['numero_documento'],
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            $compra->detalles()->delete();
            $this->guardarLineas($compra, $lineas);

            $this->registrarEdicionSinCambiosDeCabecera($compra);
        });

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Compra actualizada correctamente.');
    }

    /**
     * Elimina una compra. Solo los borradores son eliminables: una compra recibida ya
     * movió existencias, Kardex y caja, y borrarla dejaría esos registros huérfanos.
     */
    public function destroy(Compra $compra): RedirectResponse
    {
        if ($this->rechazarSiNoEsBorrador($compra)) {
            return redirect()->route('compras.show', $compra);
        }

        $compra->delete();

        return redirect()->route('compras.index')
            ->with('success', 'Borrador de compra eliminado.');
    }

    /**
     * Anula un borrador. La anulación se reserva al borrador porque una compra
     * recibida no tiene reversión disponible en esta fase.
     */
    public function anular(Compra $compra): RedirectResponse
    {
        if (! in_array('anulada', self::TRANSICIONES[$compra->estado] ?? [], true)) {
            return $this->errorTransicion($compra, 'anular');
        }

        app(AuditService::class)->anotarAccion('anular compra', Compra::class, $compra->getKey());
        $compra->update(['estado' => 'anulada']);

        return redirect()->route('compras.show', $compra)
            ->with('success', 'Compra anulada.');
    }

    /**
     * Anula una compra RECIBIDA generando salida compensatoria en Kardex
     * e ingreso compensatorio en caja (nota de crédito).
     *
     * Solo permitido en estado 'recibida'. Requiere caja abierta.
     */
    public function anularRecibida(Request $request, Compra $compra): RedirectResponse
    {
        if (! $compra->esRecibida()) {
            return $this->errorTransicion($compra, 'anular con reversión');
        }

        // Caja debe estar abierta ANTES de iniciar la transacción
        $caja = app(CajaService::class)->getCajaActiva();
        if (! $caja) {
            return redirect()->route('compras.show', $compra)
                ->with('error_caja', true);
        }

        try {
            $resultado = DB::transaction(function () use ($compra, $caja, $request) {
                // 1. Lock compra
                $compra = Compra::lockForUpdate()->findOrFail($compra->id);

                if (! $compra->esRecibida()) {
                    throw new \RuntimeException('La compra ya no está en estado recibida.');
                }

                // 2. Lock productos ordenados ASC para evitar deadlocks
                $lineas = $compra->detalles()
                    ->join('productos', 'detalle_compras.producto_id', '=', 'productos.id')
                    ->select('detalle_compras.*', 'productos.stock')
                    ->orderBy('detalle_compras.producto_id')
                    ->get();

                foreach ($lineas as $linea) {
                    $producto = Producto::lockForUpdate()->findOrFail($linea->producto_id);

                    $stockAntes = $producto->stock;
                    $cantidad = (int) $linea->cantidad;
                    $stockDespues = $stockAntes - $cantidad;

                    if ($stockDespues < 0) {
                        throw new \RuntimeException(
                            "Stock insuficiente para {$producto->nombre}. ".
                            "Disponible: {$stockAntes}, requerido: {$cantidad}"
                        );
                    }

                    // Actualizar stock e inventario
                    $producto->update([
                        'stock' => $stockDespues,
                        'inventario' => $stockDespues,
                    ]);

                    // Kardex salida compensatoria (fuente = ajuste_negativo)
                    app(KardexService::class)->registrarSalidaCompensatoria(
                        $producto,
                        $cantidad,
                        $stockAntes,
                        $compra->correlativo
                    );
                }

                // Ingreso compensatorio en caja (nota de crédito): una línea por
                // medio de pago original, para devolver el efectivo al efectivo y
                // no descuadrar el arqueo. Las compras anteriores al desglose se
                // compensan con el tipo del egreso original. Si la compra se pagó
                // fuera de caja no hay nada que compensar.
                $pagosCompra = $compra->pagosCompra()->get();
                $compensado = false;

                if ($pagosCompra->isNotEmpty()) {
                    foreach ($pagosCompra as $pago) {
                        app(CajaService::class)->registrarIngresoCompensatorio($caja, [
                            'monto' => (float) $pago->monto,
                            'descripcion' => "Anulación compra {$compra->correlativo} ({$compra->proveedor->razon_social}) · ".CompraPago::etiquetaTipo($pago->tipo_pago),
                            'tipo_pago' => $pago->tipo_pago,
                            'user_id' => $request->user()->id,
                        ]);
                    }

                    $compensado = true;
                } elseif ($compra->egresoCaja) {
                    app(CajaService::class)->registrarIngresoCompensatorio($caja, [
                        'monto' => (float) $compra->total,
                        'descripcion' => "Anulación compra {$compra->correlativo} ({$compra->proveedor->razon_social})",
                        'tipo_pago' => $compra->egresoCaja->tipo_pago,
                        'user_id' => $request->user()->id,
                    ]);

                    $compensado = true;
                }

                // Marcar como anulada
                app(AuditService::class)->anotarAccion('anular compra recibida', Compra::class, $compra->getKey());
                $compra->update([
                    'estado' => 'anulada',
                    'fecha_anulacion' => now(),
                ]);

                return [
                    'compra' => $compra,
                    'compensado' => $compensado,
                ];
            });

            // Se elimina el rastro de depuración previo: la auditoría ya registra
            // la anulación con etiqueta propia.
            $mensaje = $resultado['compensado']
                ? 'Compra anulada con salida compensatoria y nota de crédito registrada.'
                : 'Compra anulada. El pago fue fuera de caja: no se registró movimiento en caja.';

            return redirect()->route('compras.show', $resultado['compra'])
                ->with('success', $mensaje);

        } catch (\RuntimeException $e) {
            \Log::error('anularRecibida RuntimeException: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return redirect()->route('compras.show', $compra)
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            \Log::error('anularRecibida Throwable: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return redirect()->route('compras.show', $compra)
                ->with('error', 'Error al anular la compra: '.$e->getMessage());
        }
    }

    /**
     * Recibe una compra en estado borrador: ingresa mercadería, actualiza stock,
     * registra Kardex, actualiza precio_compra y, si el pago sale de la caja,
     * genera el egreso correspondiente.
     *
     * Todo se ejecuta en una única transacción con bloqueos pesimistas para
     * garantizar atomicidad y evitar deadlocks (requisitos 29-40, 90).
     */
    public function recibir(Request $request, Compra $compra): RedirectResponse
    {
        if ($compra->estado !== 'borrador') {
            return $this->errorTransicion($compra, 'recibir');
        }

        // El pago puede salir de la caja (flujo original) o registrarse fuera de
        // ella porque el dinero no salió de esta. Solo el primer caso exige una
        // sesión de caja abierta y genera egreso(s).
        $origenPago = $request->input('origen_pago') === 'externo' ? 'externo' : 'caja';

        // Desglose del pago desde caja: uno o varios medios (pago mixto).
        // Sin desglose se conserva el comportamiento histórico: efectivo por el total.
        $pagosCaja = collect();

        if ($origenPago === 'caja') {
            $request->validate([
                'pagos' => ['nullable', 'array'],
                'pagos.*.tipo_pago' => ['required', 'string', 'in:'.implode(',', CajaService::TIPOS_PAGO_EGRESO)],
                'pagos.*.monto' => ['required', 'numeric', 'min:0.01', 'max:'.Limites::DECIMAL_10_2],
            ], [
                'pagos.*.tipo_pago.in' => 'El medio de pago no es válido.',
                'pagos.*.monto.min' => 'El monto del pago debe ser mayor que cero.',
                'pagos.*.monto.max' => 'El monto del pago supera el límite permitido.',
            ]);

            $pagosCaja = $this->normalizarPagosCompra($request->input('pagos', []), (float) $compra->total);

            $sumaPagos = round((float) $pagosCaja->sum('monto'), 2);
            $totalCompra = round((float) $compra->total, 2);

            if (abs($sumaPagos - $totalCompra) > 0.01) {
                return back()->withErrors([
                    'pagos' => 'La suma de los medios de pago (S/ '.number_format($sumaPagos, 2)
                        .') debe igualar el total de la compra (S/ '.number_format($totalCompra, 2).').',
                ])->withInput();
            }
        }

        $caja = null;

        if ($origenPago === 'caja') {
            // La caja debe existir y estar abierta ANTES de iniciar la transacción,
            // para no dejar rastro si falla (requisito 29).
            $caja = app(CajaService::class)->getCajaActiva();
            if (! $caja) {
                return redirect()->route('compras.show', $compra)
                    ->with('error_caja', true);
            }
        }

        // Verificar productos inactivos antes de bloquear (requisito 30).
        $productosInactivos = $compra->detalles()
            ->join('productos', 'detalle_compras.producto_id', '=', 'productos.id')
            ->where('productos.activo', 0)
            ->pluck('productos.nombre')
            ->all();

        if ($productosInactivos) {
            return redirect()->route('compras.show', $compra)
                ->with('error', 'No se puede recibir: los siguientes productos están inactivos: '.implode(', ', $productosInactivos));
        }

        try {
            $resultado = DB::transaction(function () use ($compra, $caja, $request, $pagosCaja) {
                // La compra ya viene del route model binding; verificamos estado y usamos esa instancia
                // para evitar lockForUpdate redundante que causa problemas en SQLite.
                if ($compra->estado !== 'borrador') {
                    throw new \RuntimeException('La compra ya no está en borrador.');
                }

                // 2. Generar correlativo si falta (requisito 31)
                $correlativo = $compra->correlativo ?? app(KardexService::class)->siguienteCorrelativoCompra();

                // 3. Procesar cada línea ordenada por producto_id para evitar deadlocks (requisito 32, 35-36)
                $lineas = $compra->detalles()
                    ->join('productos', 'detalle_compras.producto_id', '=', 'productos.id')
                    ->select('detalle_compras.*', 'productos.activo', 'productos.precio_compra as precio_compra_actual')
                    ->orderBy('detalle_compras.producto_id')
                    ->get();

                $productosConMargenPerdido = [];
                $detalleMargenPerdido = [];

                foreach ($lineas as $linea) {
                    // Bloquear producto (el lock crítico para evitar deadlocks)
                    $producto = Producto::lockForUpdate()->findOrFail($linea->producto_id);

                    // Verificar estado activo (doble chequeo dentro de la transacción)
                    if (! $producto->activo) {
                        throw new \RuntimeException("El producto {$producto->nombre} está inactivo.");
                    }

                    $stockAntes = $producto->stock;
                    $cantidad = (int) $linea->cantidad;
                    $stockDespues = $stockAntes + $cantidad;

                    // Actualizar stock e inventario (requisitos 33-34)
                    $producto->update([
                        'stock' => $stockDespues,
                        'inventario' => $stockDespues,
                    ]);

                    // Clasificar el producto según el destino marcado en la
                    // línea (comercial / consumo interno). Las líneas históricas
                    // sin destino no reescriben la clasificación existente.
                    if (! empty($linea->destino)) {
                        $producto->update(['destino' => $linea->destino]);
                    }

                    // Registrar entrada en Kardex (requisito 35)
                    app(KardexService::class)->registrarEntradaCompra(
                        $producto,
                        $cantidad,
                        $stockAntes,
                        $correlativo
                    );

                    // Actualizar precio_compra salvo que sea 0 (costo desconocido) — requisito 36
                    $nuevoCosto = (float) $linea->costo_unitario;
                    if ($nuevoCosto > 0) {
                        $producto->update(['precio_compra' => round($nuevoCosto, 2)]);

                        // Advertencia de margen: marcar producto como precio incoherente si costo > precio_venta
                        if ($producto->precio_venta > 0 && $nuevoCosto > $producto->precio_venta) {
                            $producto->update(['precio_incoherente' => true]);
                            $productosConMargenPerdido[] = $producto->nombre;
                            $detalleMargenPerdido[] = [
                                'nombre' => $producto->nombre,
                                'costo' => round($nuevoCosto, 2),
                                'precio_venta' => round((float) $producto->precio_venta, 2),
                            ];
                        } else {
                            $producto->update(['precio_incoherente' => false]);
                        }
                    }
                }

                // 4. Registrar egreso(s) en caja (requisito 37) solo cuando el pago
                // sale de la caja. Una compra con pago mixto genera un egreso por
                // medio; el desglose queda en `compra_pagos`. Se clasifica como
                // compra/abastecimiento: es el mismo egreso del flujo, no un gasto
                // manual duplicado.
                $egresoPrincipal = null;

                if ($caja) {
                    $proveedorNombre = $compra->proveedor?->razon_social ?? 'Proveedor';
                    $variosMedios = $pagosCaja->count() > 1;

                    foreach ($pagosCaja as $pago) {
                        $descripcion = "Pago compra {$correlativo} ({$proveedorNombre})";
                        if ($variosMedios) {
                            $descripcion .= ' · '.CompraPago::etiquetaTipo($pago['tipo_pago']);
                        }

                        $egreso = app(CajaService::class)->registrarEgreso($caja, [
                            'monto' => $pago['monto'],
                            'descripcion' => $descripcion,
                            'tipo_pago' => $pago['tipo_pago'],
                            'categoria' => 'compra_abastecimiento',
                            'user_id' => $request->user()->id,
                        ]);

                        CompraPago::create([
                            'compra_id' => $compra->id,
                            'tipo_pago' => $pago['tipo_pago'],
                            'monto' => $pago['monto'],
                            'egreso_caja_id' => $egreso->id,
                            'user_id' => $request->user()->id,
                        ]);

                        $egresoPrincipal ??= $egreso;
                    }
                }

                // 5. Marcar compra como recibida (requisito 38)
                app(AuditService::class)->anotarAccion('recibir compra', Compra::class, $compra->getKey());
                $compra->update([
                    'correlativo' => $correlativo,
                    'estado' => 'recibida',
                    'caja_id' => $caja?->id,
                    'egreso_caja_id' => $egresoPrincipal?->id,
                    'fecha_recepcion' => now(),
                ]);

                $compra->refresh();

                return [
                    'compra' => $compra,
                    'productosConMargenPerdido' => $productosConMargenPerdido,
                    'detalleMargenPerdido' => $detalleMargenPerdido,
                ];
            });

            $mensaje = "Compra recibida como {$resultado['compra']->correlativo}. Stock e inventario actualizados.";

            if ($caja) {
                $detallePagos = $pagosCaja
                    ->map(fn ($pago) => CompraPago::etiquetaTipo($pago['tipo_pago']).' S/ '.number_format($pago['monto'], 2))
                    ->implode(' + ');

                $mensaje .= ' Egreso registrado en caja'
                    .($pagosCaja->count() > 1 ? " ({$detallePagos})." : '.');
            } else {
                $mensaje .= ' Pago registrado fuera de caja (sin egreso).';
            }

            if ($resultado['productosConMargenPerdido']) {
                $mensaje .= ' ⚠ Productos con costo > precio de venta: '.implode(', ', $resultado['productosConMargenPerdido']);
            }

            return redirect()->route('compras.show', $resultado['compra'])
                ->with('success', $mensaje)
                ->with('precios_incoherentes', $resultado['detalleMargenPerdido']);

        } catch (\RuntimeException $e) {
            return redirect()->route('compras.show', $compra)
                ->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            // Cualquier error inesperado: revertido por la transacción
            return redirect()->route('compras.show', $compra)
                ->with('error', 'Error al recibir la compra: '.$e->getMessage());
        }
    }

    /**
     * Normaliza el desglose de pago enviado por el formulario.
     *
     * Sin líneas se conserva el comportamiento histórico: un solo pago en
     * efectivo por el total. Con líneas, agrupa por medio, redondea a 2
     * decimales y descarta montos vacíos.
     *
     * @param  mixed  $pagos
     * @return Collection<int, array{tipo_pago:string, monto:float}>
     */
    private function normalizarPagosCompra($pagos, float $total): Collection
    {
        if (! is_array($pagos) || $pagos === []) {
            return collect([[
                'tipo_pago' => 'efectivo',
                'monto' => round($total, 2),
            ]]);
        }

        return collect($pagos)
            ->filter(fn ($pago) => is_array($pago) && (float) ($pago['monto'] ?? 0) > 0)
            ->map(fn ($pago) => [
                'tipo_pago' => (string) ($pago['tipo_pago'] ?? 'efectivo'),
                'monto' => round((float) $pago['monto'], 2),
            ])
            ->groupBy('tipo_pago')
            ->map(fn ($grupo, $tipo) => [
                'tipo_pago' => (string) $tipo,
                'monto' => round((float) $grupo->sum('monto'), 2),
            ])
            ->values();
    }

    /**
     * Registra la edición cuando solo cambiaron las líneas y no la cabecera.
     *
     * El observer de Compra solo se dispara si cambia un atributo de la cabecera;
     * si el usuario editó únicamente cantidades o costos, el detalle no genera
     * evento y la acción `actualizar borrador` quedaría sin registrar.
     */
    private function registrarEdicionSinCambiosDeCabecera(Compra $compra): void
    {
        if ($compra->wasChanged()) {
            return;
        }

        $auditoria = app(AuditService::class);
        $auditoria->consumirAccionAnotada($compra);
        $auditoria->registrar($compra, 'actualizar borrador');
    }

    /**
     * Normaliza las líneas y calcula el total en el servidor.
     *
     * El formulario envía `subtotal` y `total` por comodidad, pero no se confían:
     * se recalculan aquí con `round(..., 2)` para que la suma de subtotales sea
     * exactamente el total almacenado, sin arrastrar coma flotante.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: float}
     */
    private function prepararLineas(array $detalle): array
    {
        $lineas = collect($detalle)->map(function (array $linea) {
            $cantidad = (int) $linea['cantidad'];
            $costo = (float) $linea['costo_unitario'];
            $destino = $linea['destino'] ?? 'comercial';

            return [
                'producto_id' => (int) $linea['producto_id'],
                'cantidad' => $cantidad,
                'costo_unitario' => round($costo, 2),
                'subtotal' => round($cantidad * $costo, 2),
                // El formulario siempre envía un destino; si falta (cliente
                // antiguo), la línea queda clasificada como comercial.
                'destino' => array_key_exists($destino, Producto::DESTINOS) ? $destino : 'comercial',
            ];
        })->values()->all();

        $subtotal = round(collect($lineas)->sum('subtotal'), 2);

        return [$lineas, $subtotal];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lineas
     */
    private function guardarLineas(Compra $compra, array $lineas): void
    {
        foreach ($lineas as $linea) {
            DetalleCompra::create($linea + ['compra_id' => $compra->id]);
        }
    }

    /**
     * Corta la edición, el borrado y la anulación cuando la compra ya no es borrador.
     *
     * @return bool True si la operación fue rechazada y ya se respondió al usuario.
     */
    private function rechazarSiNoEsBorrador(Compra $compra): bool
    {
        if ($compra->esBorrador()) {
            return false;
        }

        $this->errorTransicion($compra, 'modificar');

        return true;
    }

    /**
     * Mensaje explícito de transición rechazada, en lugar de un 403 genérico.
     */
    private function errorTransicion(Compra $compra, string $accion): RedirectResponse
    {
        if ($compra->estado === 'recibida') {
            $motivo = 'ya fue recibida, por lo que las existencias, el Kardex y el egreso de caja ya están registrados. La reversión no está disponible en esta fase.';
        } elseif ($compra->estado === 'anulada') {
            $motivo = 'está anulada y no admite cambios.';
        } else {
            $motivo = 'no está en un estado que permita la operación.';
        }

        return redirect()->route('compras.show', $compra)
            ->with('error', "No se puede {$accion} la compra {$compra->etiquetaEstado()}: {$motivo}");
    }
}
