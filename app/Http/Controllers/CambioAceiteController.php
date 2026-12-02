<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MensajesClienteTicket;
use App\Http\Controllers\Concerns\NormalizaPlaca;
use App\Models\CambioAceite;
use App\Models\CambioProducto;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Trabajador;
use App\Models\User;
use App\Rules\ProductoVendible;
use App\Rules\TrabajadoresConAsistencia;
use App\Services\AsistenciaService;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Services\ClienteVehiculoService;
use App\Services\IA\TiempoCambioAceiteService;
use App\Services\KardexService;
use App\Services\PagoService;
use App\Services\TicketIdentidadService;
use App\Services\TiempoAtencionService;
use App\Services\TotalesService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use App\Support\StockAgotado;
use Carbon\CarbonImmutable;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CambioAceiteController extends Controller
{
    use MensajesClienteTicket;
    use NormalizaPlaca;

    /**
     * Regla de placa canónica: 6-7 caracteres alfanuméricos (sin guion).
     */
    private const PLACA_RULE = 'regex:/^[A-Z0-9]{6,7}$/i';

    /**
     * Solo letras (con acentos españoles y ñ) y espacios internos simples.
     * Rechaza números, símbolos y espacios dobles.
     */
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    /**
     * DNI peruano: exactamente 8 dígitos.
     */
    private const DNI_RULE = 'regex:/^[0-9]{8}$/';

    /**
     * Teléfono móvil: exactamente 9 dígitos.
     */
    private const TELEFONO_RULE = 'regex:/^[0-9]{9}$/';

    /**
     * Reglas validación del cliente que persisten en Cliente/Vehiculo.
     * Deben coincidir con el patrón estándar de ClienteController/VehiculoController.
     */
    private function clienteRules(): array
    {
        return [
            'placa' => ['required', 'string', 'max:7', self::PLACA_RULE],
            'nombre' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_paterno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_materno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'telefono' => ['nullable', 'string', 'digits:9', self::TELEFONO_RULE],
            'dni' => ['nullable', 'string', 'digits:8', self::DNI_RULE],
        ];
    }

    public function __construct(
        private AsistenciaService $asistenciaService,
        private CajaService $cajaService,
        private ClienteVehiculoService $clienteVehiculoService,
        private KardexService $kardexService,
        private PagoService $pagoService,
        private TotalesService $totalesService,
        private TicketIdentidadService $ticketIdentidad,
    ) {}

    /**
     * Trabajadores disponibles para el formulario: asistentes de hoy y, al
     * editar/confirmar, asignaciones existentes que no tengan asistencia hoy.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function trabajadoresParaFormulario(?Collection $asignados = null): array
    {
        $asistentes = $this->asistenciaService->trabajadoresAsistentes();

        $sinAsistencia = collect($asignados ?? [])
            ->reject(fn ($trabajador) => $asistentes->contains('id', $trabajador->id))
            ->values();

        return [$asistentes, $sinAsistencia];
    }

    /**
     * Tabla_Pendientes: lista CambioAceites con estado = 'pendiente'.
     * Vista: cambio-aceite.pendientes
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $cambioAceites = FiltrosListado::orden(
            $this->aplicarFiltros(
                CambioAceite::with(['cliente', 'trabajadores', 'pagos.metodoPago'])
                    ->withCount(['productos', 'trabajadores'])
                    ->pendientes(),
                $request,
                false
            ),
            $request->input('orden'),
            $this->ordenes(),
            'cola'
        )->paginate(10)->withQueryString();

        return view('cambio-aceite.pendientes', [
            'cambioAceites' => $cambioAceites,
            'estimaciones' => $this->estimar($cambioAceites->getCollection()),
            'trabajadores' => Trabajador::orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    public function confirmados(Request $request): View
    {
        $this->validarFiltros($request);

        $cambioAceites = FiltrosListado::orden(
            $this->aplicarFiltros(
                CambioAceite::with(['cliente', 'trabajadores', 'pagos.metodoPago'])
                    ->withCount(['productos', 'trabajadores'])
                    ->confirmados(),
                $request,
                true
            ),
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->paginate(10)->withQueryString();

        return view('cambio-aceite.confirmados', [
            'cambioAceites' => $cambioAceites,
            'trabajadores' => Trabajador::orderBy('nombre')->pluck('nombre', 'id'),
            'productos' => Producto::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'metodosPago' => $this->pagoService->metodosActivos(),
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Búsqueda AJAX de cambios de aceite pendientes o confirmados.
     */
    public function buscar(Request $request): JsonResponse
    {
        $request->validate([
            'vista' => ['nullable', 'in:pendientes,confirmados'],
        ]);

        $this->validarFiltros($request);

        $confirmados = $request->input('vista') === 'confirmados';

        $query = $this->aplicarFiltros(
            CambioAceite::with(['cliente', 'trabajadores', 'pagos.metodoPago'])
                ->withCount(['productos', 'trabajadores'])
                ->when($confirmados,
                    fn (Builder $q) => $q->confirmados(),
                    fn (Builder $q) => $q->pendientes()),
            $request,
            $confirmados
        );

        $total = (clone $query)->count();

        $cambioAceites = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            $confirmados ? 'recientes' : 'cola'
        )->limit(20)->get();

        $estimaciones = $confirmados ? collect() : $this->estimar($cambioAceites);
        $datos = [
            'cambioAceites' => $cambioAceites,
            'estimaciones' => $estimaciones,
            'offset' => 0,
        ];

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $cambioAceites->count(),
            'truncado' => $total > $cambioAceites->count(),
            'html' => view(
                $confirmados ? 'cambio-aceite.partials.filas-confirmados' : 'cambio-aceite.partials.filas-pendientes',
                $datos
            )->render(),
            'html_tarjetas' => view(
                $confirmados ? 'cambio-aceite.partials.tarjetas-confirmadas' : 'cambio-aceite.partials.tarjetas-pendientes',
                $datos
            )->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'trabajador_id' => ['nullable', 'integer', 'min:1'],
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'metodo_pago' => ['nullable', 'string', 'max:30'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:cola,registro,recientes,antiguos,total_desc,total_asc,tiempo_desc,tiempo_asc'],
        ], FiltrosListado::reglasRango($request)));
    }

    private function aplicarFiltros(Builder $query, Request $request, bool $confirmados): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $id = (int) ltrim($q, '#');

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like, $id) {
                $sub->where(function (Builder $texto) use ($like, $id) {
                    $texto->whereHas('vehiculo',
                        fn (Builder $vehiculo) => $vehiculo->where('placa', 'like', $like))
                        ->orWhereHas('cliente', function (Builder $cliente) use ($like) {
                            $cliente->where('nombre', 'like', $like)
                                ->orWhere('apellido_paterno', 'like', $like)
                                ->orWhere('apellido_materno', 'like', $like)
                                ->orWhere('dni', 'like', $like);
                        })
                        ->orWhere('descripcion', 'like', $like)
                        ->orWhereHas('productos',
                            fn (Builder $producto) => $producto->where('nombre', 'like', $like));

                    if ($id > 0) {
                        $texto->orWhere('id', $id);
                    }
                });
            })
            ->when($request->filled('trabajador_id'),
                fn (Builder $q) => $q->whereHas('trabajadores',
                    fn (Builder $trabajador) => $trabajador->where('trabajadores.id', $request->integer('trabajador_id'))))
            ->when($request->filled('producto_id'),
                fn (Builder $q) => $q->whereHas('productos',
                    fn (Builder $producto) => $producto->where('productos.id', $request->integer('producto_id'))))
            ->when($request->filled('metodo_pago'),
                fn (Builder $q) => $q->whereHas('pagos.metodoPago',
                    fn (Builder $metodo) => $metodo->where('codigo', $request->string('metodo_pago')->toString())))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($request->filled('total_min'),
                fn (Builder $q) => $q->where('total', '>=', $request->float('total_min')))
            ->when($request->filled('total_max'),
                fn (Builder $q) => $q->where('total', '<=', $request->float('total_max')));

        if ($confirmados) {
            $query = FiltrosListado::rangoFechas($query, $request, 'fecha');
        }

        return $query;
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'cola' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'registro' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('atencion_fin_at')->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('atencion_fin_at')->orderBy('created_at')->orderBy('id'),
            'total_desc' => fn (Builder $q) => $q->orderByDesc('total')->orderByDesc('id'),
            'total_asc' => fn (Builder $q) => $q->orderBy('total')->orderBy('id'),
            'tiempo_desc' => fn (Builder $q) => $q->orderByDesc('tiempo_atencion_minutos')->orderByDesc('id'),
            'tiempo_asc' => fn (Builder $q) => $q->orderBy('tiempo_atencion_minutos')->orderBy('id'),
        ];
    }

    /**
     * Estimaciones de entrega para una colección de cambios de aceite.
     */
    private function estimar(Collection $cambioAceites): Collection
    {
        if (! config('ia.activo')) {
            return collect();
        }

        $ahora = CarbonImmutable::now();

        return collect(app(TiempoCambioAceiteService::class)->estimarLote($cambioAceites, $ahora))
            ->map(fn ($estimacion) => [
                'hora' => $ahora->addMinutes($estimacion->minutos)->format('H:i'),
                'margen' => (int) round(($estimacion->maximo - $estimacion->minimo) / 2),
                'origen' => $estimacion->origen,
            ]);
    }

    public function create(): View
    {
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario();

        $idsOld = collect(old('productos', []))
            ->pluck('producto_id')
            ->filter()
            ->unique()
            ->values();

        $catalogoProductos = Producto::whereIn('id', $idsOld)
            ->get(['id', 'nombre', 'precio_venta', 'stock'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'precio_venta' => (float) $p->precio_venta,
                'stock' => (int) $p->stock,
            ])
            ->values();

        return view('cambio-aceite.create', compact('trabajadores', 'trabajadoresSinAsistencia', 'catalogoProductos'));
    }

    /**
     * Crea CambioAceite con estado = 'pendiente'.
     * No valida caja ni campos de pago.
     * NO descuenta stock: el inventario se descuenta recién al confirmar el ticket
     * (ver procesarConfirmacion).
     * Redirige a cambio-aceite.index (Tabla_Pendientes).
     */
    public function store(Request $request): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        $request->validate(array_merge($this->clienteRules(), [
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia([])],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'fecha' => ['required', 'date'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
            'productos.*.precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos.*.total' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'productos.required' => 'Debe agregar al menos un producto al cambio de aceite.',
            'productos.min' => 'Debe agregar al menos un producto al cambio de aceite.',
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al cambio de aceite.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al cambio de aceite.',
        ]));

        foreach ($request->productos as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            if ($item['cantidad'] > $producto->stock) {
                return back()->withErrors([
                    "productos.{$item['producto_id']}.cantidad" => "La cantidad de \"{$producto->nombre}\" ({$item['cantidad']}) excede el stock disponible ({$producto->stock}).",
                ])->withInput();
            }
        }

        // Coherencia aritmética (patrón Compras): totales de línea recalculados.
        $lineasDetalle = $this->totalesService->normalizarLineasConCatalogo($request->productos, 'precio', 'total');

        // Guardia de servidor: si la placa ya existe, se usa al dueño actual y
        // se rechazan datos que no coincidan. Debe ejecutarse ANTES del try
        // para que la ValidationException no la capture el catch genérico.
        $dueno = $this->clienteVehiculoService->duenoVerificado($request);
        $cambioAceite = null;

        try {
            DB::transaction(function () use ($request, $lineasDetalle, $dueno, &$cambioAceite) {
                $cliente = $dueno
                    ? $this->clienteVehiculoService->completarCliente($dueno, $request)
                    : $this->clienteVehiculoService->obtenerCliente($request);

                $vehiculo = $this->clienteVehiculoService->obtenerVehiculo($request->placa, $cliente->id, true);

                $foto = null;
                if ($request->hasFile('foto')) {
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                // Calcular precio en servidor (no confiar en el cliente)
                $precio = $this->totalesService->suma($lineasDetalle);

                $cambioAceite = CambioAceite::create([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'fecha' => $request->fecha,
                    'precio' => $precio,
                    'total' => $precio,
                    'descripcion' => $request->descripcion,
                    'foto' => $foto,
                    'user_id' => auth()->id(),
                    'estado' => 'pendiente',
                    'atencion_inicio_at' => now(),
                ]);

                $cambioAceite->trabajadores()->sync($request->trabajadores_ids);

                foreach ($lineasDetalle as $item) {
                    CambioProducto::create([
                        'cambio_aceite_id' => $cambioAceite->id,
                        'producto_id' => $item['producto_id'],
                        'cantidad' => $item['cantidad'],
                        'precio' => $item['precio'],
                        'total' => $item['total'],
                    ]);
                }
            });

            if ($cambioAceite instanceof CambioAceite) {
                $this->guardarEstimacion($cambioAceite);
            }

            return redirect()->route('cambio-aceite.index')
                ->with('success', 'Ticket de cambio de aceite registrado correctamente.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo registrar el cambio de aceite. Intente nuevamente.');
        }
    }

    /**
     * Guarda la promesa de tiempo del ticket recién creado.
     *
     * Un fallo del modelo no bloquea el alta; se registra y se sigue.
     */
    private function guardarEstimacion(CambioAceite $cambioAceite): void
    {
        try {
            $cambioAceite->loadCount(['productos', 'trabajadores']);
            $ahora = CarbonImmutable::now();

            $estimacion = app(TiempoCambioAceiteService::class)
                ->estimarLote(collect([$cambioAceite]), $ahora)[$cambioAceite->id] ?? null;

            if ($estimacion === null) {
                return;
            }

            $cambioAceite->updateQuietly([
                'eta_estimado_minutos' => $estimacion->minutos,
                'eta_origen' => $estimacion->origen,
                'eta_estimado_at' => $ahora,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function buscarProductos(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        $productos = Producto::where('activo', true)
            ->where('destino', 'comercial')
            ->where('nombre', 'like', '%'.$q.'%')
            ->where('stock', '>', 0)
            ->select('id', 'nombre', 'precio_venta', 'stock')
            ->limit(10)
            ->get();

        return response()->json($productos);
    }

    public function show(CambioAceite $cambioAceite): View
    {
        $cambioAceite->load(['cliente', 'trabajadores', 'user', 'productos', 'pagos.metodoPago']);

        return view('cambio-aceite.show', compact('cambioAceite'));
    }

    public function edit(CambioAceite $cambioAceite): View
    {
        $cambioAceite->load(['cliente', 'trabajadores', 'productos']);
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario($cambioAceite->trabajadores);

        $productosExistentes = $this->productosParaEdicion($cambioAceite);

        $trabajadoresAsignados = $cambioAceite->trabajadores->pluck('id')->toArray();

        $cambioAceiteMontos = $this->pagoService->resumen($cambioAceite)['montos'];
        $resumenPagos = $this->pagoService->resumen($cambioAceite);
        $metodosPago = $this->pagoService->metodosActivos();

        return view('cambio-aceite.edit', compact('cambioAceite', 'trabajadores', 'trabajadoresSinAsistencia', 'productosExistentes', 'cambioAceiteMontos', 'trabajadoresAsignados', 'metodosPago', 'resumenPagos'));
    }

    /**
     * Productos con los que arranca la tabla del formulario de edición.
     *
     * Tras un error de validación manda `old('productos')` —incluida una tabla
     * vacía—, para no revertir lo que el usuario acababa de editar. En una
     * carga normal se usan los productos guardados en BD.
     *
     * @return array<int, array{id:int, nombre:string, precio:float, cantidad:int, total:float}>
     */
    private function productosParaEdicion(CambioAceite $cambioAceite): array
    {
        if (session()->hasOldInput()) {
            $lineas = old('productos', []);
            $lineas = is_array($lineas) ? $lineas : [];
            $ids = collect($lineas)->pluck('producto_id')->filter()->unique()->all();
            $catalogo = Producto::whereIn('id', $ids)->get()->keyBy('id');

            return collect($lineas)
                ->filter(fn ($linea) => is_array($linea))
                ->map(function (array $linea) use ($catalogo) {
                    $producto = $catalogo->get($linea['producto_id'] ?? null);

                    if (! $producto) {
                        return null;
                    }

                    $cantidad = max(1, (int) ($linea['cantidad'] ?? 1));
                    $precio = (float) ($linea['precio'] ?? $producto->precio_venta ?? 0);

                    return [
                        'id' => $producto->id,
                        'nombre' => $producto->nombre,
                        'precio' => $precio,
                        'cantidad' => $cantidad,
                        'total' => (float) ($linea['total'] ?? ($cantidad * $precio)),
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        return $cambioAceite->productos->map(fn ($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'precio' => (float) $p->pivot->precio,
            'cantidad' => (int) $p->pivot->cantidad,
            'total' => (float) $p->pivot->total,
        ])->values()->all();
    }

    public function update(Request $request, CambioAceite $cambioAceite): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        $conservados = $cambioAceite->trabajadores()->pluck('trabajadores.id')->all();

        $request->validate(array_merge($this->clienteRules(), $this->pagoService->reglas(), [
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia($conservados)],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'fecha' => ['required', 'date'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'precio' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'total' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
            'productos.*.precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos.*.total' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'productos.required' => 'Debe agregar al menos un producto al cambio de aceite.',
            'productos.min' => 'Debe agregar al menos un producto al cambio de aceite.',
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al cambio de aceite.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al cambio de aceite.',
        ]));

        $cambioAceite->load('productos');
        $oldStockMap = $cambioAceite->productos->pluck('pivot.cantidad', 'id')->toArray();

        // Regla de stock: un ticket pendiente nunca ha descontado inventario,
        // por lo que la disponibilidad es el stock real. Solo un ticket ya
        // confirmado "reserva" su cantidad anterior descontada.
        $esConfirmado = $cambioAceite->estado === 'confirmado';

        foreach ($request->productos as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            $availableStock = $producto->stock + ($esConfirmado ? ($oldStockMap[$item['producto_id']] ?? 0) : 0);
            if ($item['cantidad'] > $availableStock) {
                return back()->withErrors([
                    "productos.{$item['producto_id']}.cantidad" => "La cantidad de \"{$producto->nombre}\" ({$item['cantidad']}) excede el stock disponible ({$availableStock}).",
                ])->withInput();
            }
        }

        $lineasPago = $this->pagoService->validar($request, (float) $request->total);

        // Coherencia aritmética (patrón Compras): líneas recalculadas;
        // el precio base iguala la suma y el total admite descuento.
        $lineasDetalle = $this->totalesService->normalizarLineasConCatalogo($request->productos, 'precio', 'total');
        $sumaDetalle = $this->totalesService->suma($lineasDetalle);
        $this->totalesService->validarIgualdad((float) $request->precio, $sumaDetalle, 'precio');
        $this->totalesService->validarCabecera((float) $request->total, $sumaDetalle);

        // Stock previo a la edición: solo un ticket confirmado mueve inventario,
        // así que el aviso de agotado se calcula con este mapa (puede quedar vacío).
        $stockInicial = [];

        // En pendiente se corrige la identidad; en confirmado se conserva la
        // identidad original y solo se actualizan los demás campos.
        try {
            DB::transaction(function () use ($request, $cambioAceite, $lineasPago, $lineasDetalle, $sumaDetalle, $esConfirmado, &$stockInicial) {
                $identidad = $cambioAceite->estado === 'pendiente'
                    ? $this->ticketIdentidad->resolverEdicion($request, $cambioAceite->cliente, $cambioAceite->vehiculo)
                    : [
                        'cliente' => $cambioAceite->cliente,
                        'vehiculo' => $this->ticketIdentidad->vehiculoParaTicket($request, $cambioAceite->cliente, $cambioAceite->vehiculo),
                    ];

                $cliente = $identidad['cliente'];
                $vehiculo = $identidad['vehiculo'];

                $foto = $cambioAceite->foto;
                if ($request->hasFile('foto')) {
                    // Eliminar imagen anterior
                    if ($cambioAceite->foto) {
                        if (str_starts_with($cambioAceite->foto, 'http')) {
                            $parts = explode('/', $cambioAceite->foto);
                            $filename = end($parts);
                            $publicId = pathinfo($filename, PATHINFO_FILENAME);
                            try {
                                Cloudinary::uploadApi()->destroy($publicId);
                            } catch (\Exception $e) {
                            }
                        } elseif (Storage::disk('public')->exists($cambioAceite->foto)) {
                            Storage::disk('public')->delete($cambioAceite->foto);
                        }
                    }
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                $cambioAceite->update([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'fecha' => $request->fecha,
                    'precio' => $sumaDetalle,
                    'total' => $request->total,
                    'descripcion' => $request->descripcion,
                    'foto' => $foto,
                ]);

                // Sincronizar trabajadores
                $cambioAceite->trabajadores()->sync($request->trabajadores_ids);

                $this->pagoService->guardarLineas($cambioAceite, $lineasPago, auth()->id(), $cambioAceite->caja_id);

                // Cargar productos con pivot para restaurar stock
                $cambioAceite->load('productos');

                // Regla de stock: solo un ticket confirmado tiene inventario
                // descontado. Un pendiente nunca descontó, así que restaurar/
                // decrementar aquí duplicaría el movimiento y dejaría el stock
                // negativo (bug de la edición de tickets).
                if ($esConfirmado) {
                    // Restaurar stock de los productos anteriores (movimiento de entrada compensatorio)
                    foreach ($cambioAceite->productos as $productoAnterior) {
                        $producto = Producto::find($productoAnterior->id);
                        $stockInicial[$productoAnterior->id] ??= (int) $producto->stock;
                        $stockAntes = $producto->stock;

                        Producto::where('id', $productoAnterior->id)
                            ->increment('stock', $productoAnterior->pivot->cantidad);

                        $this->kardexService->registrarEntrada(
                            $producto,
                            $productoAnterior->pivot->cantidad,
                            $stockAntes,
                            'cambio_aceite',
                            $vehiculo->placa
                        );
                    }
                }

                $syncData = [];
                foreach ($lineasDetalle as $item) {
                    $syncData[$item['producto_id']] = [
                        'cantidad' => $item['cantidad'],
                        'precio' => $item['precio'],
                        'total' => $item['total'],
                    ];
                }
                $cambioAceite->productos()->sync($syncData);

                if ($esConfirmado) {
                    // Decrementar stock con los nuevos productos (nueva salida)
                    foreach ($lineasDetalle as $item) {
                        $producto = Producto::find($item['producto_id']);
                        $stockInicial[$item['producto_id']] ??= (int) $producto->stock;
                        $stockAntes = $producto->stock;

                        Producto::where('id', $item['producto_id'])
                            ->decrement('stock', $item['cantidad']);

                        $this->kardexService->registrarSalida(
                            $producto,
                            $item['cantidad'],
                            $stockAntes,
                            'cambio_aceite',
                            $vehiculo->placa
                        );
                    }
                }
            });

            return StockAgotado::adjuntar(
                redirect()->route('cambio-aceite.show', $cambioAceite)
                    ->with('success', 'Cambio de aceite actualizado correctamente.'),
                $stockInicial
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo actualizar el cambio de aceite. Intente nuevamente.');
        }
    }

    /**
     * Elimina el CambioAceite, restaura stock, elimina foto.
     * Éxito: redirige a cambio-aceite.index (Tabla_Pendientes).
     * Error: redirige a cambio-aceite.confirmar (Panel_Confirmacion).
     */
    public function destroy(CambioAceite $cambioAceite): RedirectResponse
    {
        try {
            $placa = $cambioAceite->vehiculo_id;

            DB::transaction(function () use ($cambioAceite, $placa) {
                // El stock solo se descuenta al confirmar el ticket. Restaurar
                // únicamente si el ticket ya estaba confirmado, registrando el
                // movimiento compensatorio en el Kardex.
                if ($cambioAceite->estado === 'confirmado') {
                    // Cargar productos con pivot para restaurar stock
                    $cambioAceite->load('productos');

                    foreach ($cambioAceite->productos as $producto) {
                        $modelo = Producto::find($producto->id);
                        $stockAntes = $modelo->stock;

                        Producto::where('id', $producto->id)
                            ->increment('stock', $producto->pivot->cantidad);

                        $this->kardexService->registrarEntrada(
                            $modelo,
                            $producto->pivot->cantidad,
                            $stockAntes,
                            'cambio_aceite',
                            $placa ?? 'N/A'
                        );
                    }
                }

                $cambioAceite->pagos()->delete();
                $cambioAceite->delete();
            });

            // La foto se elimina solo cuando el registro ya se borró: si el
            // borrado falla, el ticket conserva su imagen.
            if ($cambioAceite->foto) {
                if (str_starts_with($cambioAceite->foto, 'http')) {
                    $parts = explode('/', $cambioAceite->foto);
                    $filename = end($parts);
                    $publicId = pathinfo($filename, PATHINFO_FILENAME);
                    try {
                        Cloudinary::uploadApi()->destroy($publicId);
                    } catch (\Exception $e) {
                    }
                } elseif (Storage::disk('public')->exists($cambioAceite->foto)) {
                    Storage::disk('public')->delete($cambioAceite->foto);
                }
            }

            return redirect()->route('cambio-aceite.index')
                ->with('success', 'Ticket eliminado y stock restaurado correctamente.');
        } catch (\Throwable $e) {
            if ($e instanceof QueryException && EliminacionBloqueada::esViolacionDeVinculos($e)) {
                return EliminacionBloqueada::redirigir(
                    route('cambio-aceite.index'),
                    'No se puede eliminar el ticket porque tiene información vinculada en otros módulos.'
                );
            }

            report($e);

            return redirect()->route('cambio-aceite.confirmar', $cambioAceite)
                ->with('error', 'No se pudo eliminar el ticket. Intente nuevamente.');
        }
    }

    public function ticket(CambioAceite $cambioAceite): View
    {
        $cambioAceite->load(['cliente', 'trabajadores', 'user', 'productos', 'pagos.metodoPago']);

        return view('cambio-aceite.ticket', compact('cambioAceite'));
    }

    /**
     * Panel_Confirmacion: muestra el formulario completo de un pendiente.
     * Si ya está confirmado, redirige a cambio-aceite.confirmados.
     * Vista: cambio-aceite.confirmar
     */
    public function confirmar(CambioAceite $cambioAceite): View|RedirectResponse
    {
        if ($cambioAceite->estado === 'confirmado') {
            return redirect()->route('cambio-aceite.confirmados')
                ->with('info', 'Este cambio de aceite ya fue confirmado.');
        }

        $cambioAceite->load(['cliente', 'trabajadores', 'productos']);
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario($cambioAceite->trabajadores);

        $productosData = $cambioAceite->productos->map(fn ($p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'precio' => (float) $p->pivot->precio,
            'cantidad' => (int) $p->pivot->cantidad,
            'total' => (float) $p->pivot->total,
            'stock' => (int) $p->stock,
        ])->values()->all();

        $trabajadoresAsignados = $cambioAceite->trabajadores->pluck('id')->toArray();

        $montosData = $this->pagoService->resumen($cambioAceite)['montos'];
        $resumenPagos = $this->pagoService->resumen($cambioAceite);
        $metodosPago = $this->pagoService->metodosActivos();

        return view('cambio-aceite.confirmar', compact(
            'cambioAceite',
            'trabajadores',
            'trabajadoresSinAsistencia',
            'productosData',
            'montosData',
            'trabajadoresAsignados',
            'metodosPago',
            'resumenPagos'
        ));
    }

    /**
     * Procesa la confirmación del pago.
     * Valida caja activa + campos de pago.
     * Actualiza estado a 'confirmado', sincroniza cambio_productos.
     * Es el único punto donde se descuenta stock (con disponibilidad = stock real).
     * Redirige a cambio-aceite.index con mensaje de éxito.
     */
    public function procesarConfirmacion(Request $request, CambioAceite $cambioAceite): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        // Guarda anti doble-confirmación: reenviar el formulario (doble clic,
        // refresh POST) no debe repetir el descuento de stock ni el pago.
        if ($cambioAceite->estado === 'confirmado') {
            return redirect()->route('cambio-aceite.confirmados')
                ->with('info', 'Este cambio de aceite ya fue confirmado.');
        }

        $caja = $this->cajaService->getCajaActiva();
        if (! $caja) {
            return back()->with('error_caja', true)->withInput();
        }

        $conservados = $cambioAceite->trabajadores()->pluck('trabajadores.id')->all();

        $request->validate(array_merge($this->clienteRules(), $this->pagoService->reglas(), [
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia($conservados)],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'fecha' => ['required', 'date'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'precio' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'total' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
            'productos.*.precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos.*.total' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'productos.required' => 'Debe agregar al menos un producto al cambio de aceite.',
            'productos.min' => 'Debe agregar al menos un producto al cambio de aceite.',
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al cambio de aceite.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al cambio de aceite.',
        ]));

        $cambioAceite->load('productos');

        // Regla de stock: el pendiente nunca descontó inventario, así que la
        // disponibilidad al confirmar es el stock real (no stock + cantidad
        // anterior, fórmula residua del diseño viejo que permitía negativos).
        foreach ($request->productos as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            $availableStock = $producto->stock;
            if ($item['cantidad'] > $availableStock) {
                return back()->withErrors([
                    "productos.{$item['producto_id']}.cantidad" => "La cantidad de \"{$producto->nombre}\" ({$item['cantidad']}) excede el stock disponible ({$availableStock}).",
                ])->withInput();
            }
        }

        $lineasPago = $this->pagoService->validar($request, (float) $request->total);

        // Coherencia aritmética (patrón Compras): líneas recalculadas;
        // el precio base iguala la suma y el total admite descuento.
        $lineasDetalle = $this->totalesService->normalizarLineasConCatalogo($request->productos, 'precio', 'total');
        $sumaDetalle = $this->totalesService->suma($lineasDetalle);
        $this->totalesService->validarIgualdad((float) $request->precio, $sumaDetalle, 'precio');
        $this->totalesService->validarCabecera((float) $request->total, $sumaDetalle);

        // Stock previo a la confirmación, para avisar si algún producto se agota.
        $stockInicial = [];

        // La confirmación solo completa campos vacíos; la placa no cambia.
        try {
            DB::transaction(function () use ($request, $caja, $cambioAceite, $lineasPago, $lineasDetalle, $sumaDetalle, &$stockInicial) {
                $identidad = $this->ticketIdentidad->resolverConfirmacion($request, $cambioAceite->cliente, $cambioAceite->vehiculo);

                $cliente = $identidad['cliente'];
                $vehiculo = $identidad['vehiculo'];

                $foto = $cambioAceite->foto;
                if ($request->hasFile('foto')) {
                    // Eliminar imagen anterior
                    if ($cambioAceite->foto) {
                        if (str_starts_with($cambioAceite->foto, 'http')) {
                            $parts = explode('/', $cambioAceite->foto);
                            $filename = end($parts);
                            $publicId = pathinfo($filename, PATHINFO_FILENAME);
                            try {
                                Cloudinary::uploadApi()->destroy($publicId);
                            } catch (\Exception $e) {
                            }
                        } elseif (Storage::disk('public')->exists($cambioAceite->foto)) {
                            Storage::disk('public')->delete($cambioAceite->foto);
                        }
                    }
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                app(AuditService::class)->anotarAccion('confirmar');

                // Cierre de la orden de atención: el pago confirma el fin
                // y persiste la duración en minutos.
                $tiempos = app(TiempoAtencionService::class);
                $inicioAtencion = $cambioAceite->atencion_inicio_at ?? $cambioAceite->created_at ?? now();
                $cierre = $tiempos->datosFinalizacion($inicioAtencion);

                $cambioAceite->update([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'fecha' => $request->fecha,
                    'precio' => $sumaDetalle,
                    'total' => $request->total,
                    'descripcion' => $request->descripcion,
                    'foto' => $foto,
                    'estado' => 'confirmado',
                    'caja_id' => $caja->id,
                    'atencion_inicio_at' => $inicioAtencion,
                    'atencion_fin_at' => $cierre['atencion_fin_at'],
                    'tiempo_atencion_minutos' => $cierre['tiempo_atencion_minutos'],
                ]);

                // Sincronizar trabajadores en pivote
                $cambioAceite->trabajadores()->sync($request->trabajadores_ids);

                $this->pagoService->guardarLineas($cambioAceite, $lineasPago, auth()->id(), $caja->id);

                // Sincronizar productos con valores finales y decrementar stock nuevo.
                // Este es el ÚNICO punto donde el cambio de aceite descuenta inventario:
                // se registra la salida en el Kardex por cada producto con la placa como origen.
                $syncData = [];
                foreach ($lineasDetalle as $item) {
                    $syncData[$item['producto_id']] = [
                        'cantidad' => $item['cantidad'],
                        'precio' => $item['precio'],
                        'total' => $item['total'],
                    ];
                    $producto = Producto::find($item['producto_id']);
                    $stockInicial[$producto->id] ??= (int) $producto->stock;
                    $stockAntes = $producto->stock;

                    Producto::where('id', $item['producto_id'])
                        ->decrement('stock', $item['cantidad']);

                    $this->kardexService->registrarSalida(
                        $producto,
                        $item['cantidad'],
                        $stockAntes,
                        'cambio_aceite',
                        $vehiculo->placa
                    );
                }
                $cambioAceite->productos()->sync($syncData);
            });

            return StockAgotado::adjuntar(
                redirect()->route('cambio-aceite.index')
                    ->with('success', 'Cambio de aceite confirmado correctamente.'),
                $stockInicial
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo confirmar el cambio de aceite. Intente nuevamente.');
        }
    }

    /**
     * Actualiza datos del ticket sin confirmar (estado permanece 'pendiente').
     * NO toca el stock: un pendiente nunca ha descontado inventario.
     * Redirige a cambio-aceite.confirmar del mismo ticket.
     */
    public function actualizarTicket(Request $request, CambioAceite $cambioAceite): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        // Guarda: el panel de confirmación solo edita tickets pendientes.
        if ($cambioAceite->estado === 'confirmado') {
            return redirect()->route('cambio-aceite.confirmados')
                ->with('info', 'Este cambio de aceite ya fue confirmado.');
        }

        $conservados = $cambioAceite->trabajadores()->pluck('trabajadores.id')->all();

        $request->validate(array_merge($this->clienteRules(), [
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia($conservados)],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'fecha' => ['required', 'date'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'productos' => ['required', 'array', 'min:1'],
            'productos.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct', new ProductoVendible],
            'productos.*.cantidad' => ['required', 'integer', 'min:1'],
            'productos.*.precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'productos.*.total' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'productos.required' => 'Debe agregar al menos un producto al cambio de aceite.',
            'productos.min' => 'Debe agregar al menos un producto al cambio de aceite.',
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al cambio de aceite.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al cambio de aceite.',
        ]));

        $cambioAceite->load('productos');

        // Regla de stock: el pendiente no tiene inventario descontado, así que
        // la disponibilidad es el stock real (no stock + cantidad anterior).
        foreach ($request->productos as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            $availableStock = $producto->stock;
            if ($item['cantidad'] > $availableStock) {
                return back()->withErrors([
                    "productos.{$item['producto_id']}.cantidad" => "La cantidad de \"{$producto->nombre}\" ({$item['cantidad']}) excede el stock disponible ({$availableStock}).",
                ])->withInput();
            }
        }

        try {
            // Coherencia aritmética (patrón Compras): líneas recalculadas.
            $lineasDetalle = $this->totalesService->normalizarLineasConCatalogo($request->productos, 'precio', 'total');

            DB::transaction(function () use ($request, $cambioAceite, $lineasDetalle) {
                $identidad = $this->ticketIdentidad->resolverEdicion($request, $cambioAceite->cliente, $cambioAceite->vehiculo);

                $cliente = $identidad['cliente'];
                $vehiculo = $identidad['vehiculo'];

                $foto = $cambioAceite->foto;
                if ($request->hasFile('foto')) {
                    // Eliminar imagen anterior
                    if ($cambioAceite->foto) {
                        if (str_starts_with($cambioAceite->foto, 'http')) {
                            $parts = explode('/', $cambioAceite->foto);
                            $filename = end($parts);
                            $publicId = pathinfo($filename, PATHINFO_FILENAME);
                            try {
                                Cloudinary::uploadApi()->destroy($publicId);
                            } catch (\Exception $e) {
                            }
                        } elseif (Storage::disk('public')->exists($cambioAceite->foto)) {
                            Storage::disk('public')->delete($cambioAceite->foto);
                        }
                    }
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                // Recalcular precio en servidor
                $precio = $this->totalesService->suma($lineasDetalle);

                app(AuditService::class)->anotarAccion('actualizar ticket');

                $cambioAceite->update([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'fecha' => $request->fecha,
                    'precio' => $precio,
                    'total' => $precio,
                    'descripcion' => $request->descripcion,
                    'foto' => $foto,
                    // estado permanece 'pendiente'
                ]);

                // Sincronizar trabajadores en pivote
                $cambioAceite->trabajadores()->sync($request->trabajadores_ids);

                // Sincronizar productos sin tocar stock (el pendiente no descuenta)
                $syncData = [];
                foreach ($lineasDetalle as $item) {
                    $syncData[$item['producto_id']] = [
                        'cantidad' => $item['cantidad'],
                        'precio' => $item['precio'],
                        'total' => $item['total'],
                    ];
                }
                $cambioAceite->productos()->sync($syncData);
            });

            return redirect()->route('cambio-aceite.confirmar', $cambioAceite)
                ->with('success', 'Ticket actualizado correctamente.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo actualizar el ticket. Intente nuevamente.');
        }
    }
}
