<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\MensajesClienteTicket;
use App\Http\Controllers\Concerns\NormalizaPlaca;
use App\Models\Lavado;
use App\Models\Servicio;
use App\Models\TipoVehiculo;
use App\Models\Trabajador;
use App\Models\User;
use App\Rules\TrabajadoresConAsistencia;
use App\Services\AsistenciaService;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Services\ClienteVehiculoService;
use App\Services\IA\TiempoEstimadoService;
use App\Services\PagoService;
use App\Services\TicketIdentidadService;
use App\Services\TiempoAtencionService;
use App\Services\TotalesService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use Carbon\CarbonImmutable;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LavadoController extends Controller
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
     * Normaliza las líneas de servicio enviadas por el formulario.
     *
     * Solo los servicios marcados `por_unidad` respetan la cantidad enviada;
     * el resto se fuerza a 1 para que un formulario manipulado no altere el
     * precio. Devuelve las líneas listas para `sync()` y el total calculado
     * en servidor.
     *
     * @return array{lineas: array<int, array{cantidad: int}>, total: float}
     */
    private function prepararServicios(Request $request): array
    {
        $enviadas = collect($request->input('servicios', []))
            ->filter(fn ($linea) => is_array($linea) && ! empty($linea['servicio_id']))
            ->keyBy(fn ($linea) => (int) $linea['servicio_id']);

        $servicios = Servicio::whereIn('id', $enviadas->keys())
            ->get(['id', 'precio', 'por_unidad']);

        $lineas = [];
        $total = 0.0;

        foreach ($servicios as $servicio) {
            $cantidad = $servicio->por_unidad
                ? max(1, (int) ($enviadas[$servicio->id]['cantidad'] ?? 1))
                : 1;

            $lineas[$servicio->id] = ['cantidad' => $cantidad];
            $total += (float) $servicio->precio * $cantidad;
        }

        return ['lineas' => $lineas, 'total' => $total];
    }

    /**
     * Calcula el precio base del lavado desde el catálogo y devuelve las
     * líneas de servicio normalizadas.
     *
     * @return array{precio: float, servicios: array{lineas: array<int, array{cantidad: int}>, total: float}}
     */
    private function calcularPrecioBase(Request $request): array
    {
        $tipo = TipoVehiculo::findOrFail($request->tipo_vehiculo_id);
        $servicios = $this->prepararServicios($request);

        return [
            'precio' => round((float) $tipo->precio + $servicios['total'], 2),
            'servicios' => $servicios,
        ];
    }

    /**
     * Rechaza un precio base que no coincida con el catálogo actual.
     */
    private function validarPrecioBase(float $precioEnviado, float $precioCalculado): void
    {
        if (abs(round($precioEnviado, 2) - round($precioCalculado, 2)) > TotalesService::TOLERANCIA) {
            throw ValidationException::withMessages([
                'precio' => 'El precio base no coincide con el catálogo actual. Recarga el ticket para recalcularlo antes de confirmar.',
            ]);
        }
    }

    /**
     * Precio base que se debe cobrar.
     *
     * Si el tipo de vehículo y los servicios no cambiaron, se conserva el
     * precio con el que se cotizó el ticket (`lavados.precio`). Si el usuario
     * cambió algo, se exige que el `precio` enviado coincida con el catálogo
     * actual (el JS lo recalcula al modificar una línea).
     *
     * @param  array{precio: float, servicios: array{lineas: array<int, array{cantidad: int}>, total: float}}  $calculo
     */
    private function precioBasePara(Lavado $lavado, Request $request, array $calculo): float
    {
        $guardados = $lavado->servicios()->get()
            ->mapWithKeys(fn (Servicio $servicio) => [
                $servicio->id => ['cantidad' => (int) $servicio->pivot->cantidad],
            ])
            ->all();

        $sinCambios = (int) $request->tipo_vehiculo_id === (int) $lavado->tipo_vehiculo_id
            && $guardados == $calculo['servicios']['lineas'];

        if ($sinCambios && (float) $lavado->precio > 0) {
            return round((float) $lavado->precio, 2);
        }

        $this->validarPrecioBase((float) $request->precio, $calculo['precio']);

        return $calculo['precio'];
    }

    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $lavados = FiltrosListado::orden(
            $this->aplicarFiltros(
                Lavado::with(['cliente', 'vehiculo', 'tipoVehiculo', 'trabajadores', 'pagos.metodoPago'])
                    ->withCount(['servicios', 'trabajadores'])
                    ->pendientes(),
                $request,
                false
            ),
            $request->input('orden'),
            $this->ordenes(),
            'cola'
        )->paginate(10)->withQueryString();

        return view('lavados.pendientes', [
            'lavados' => $lavados,
            'estimaciones' => $this->estimar($lavados->getCollection()),
            'tiposVehiculo' => TipoVehiculo::orderBy('nombre')->pluck('nombre', 'id'),
            'trabajadores' => Trabajador::orderBy('nombre')->pluck('nombre', 'id'),
            'niveles' => Lavado::SUCIEDAD,
        ]);
    }

    public function confirmados(Request $request): View
    {
        $this->validarFiltros($request);

        $lavados = FiltrosListado::orden(
            $this->aplicarFiltros(
                Lavado::with(['cliente', 'vehiculo', 'tipoVehiculo', 'trabajadores', 'pagos.metodoPago'])
                    ->withCount(['servicios', 'trabajadores'])
                    ->confirmados(),
                $request,
                true
            ),
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->paginate(10)->withQueryString();

        return view('lavados.confirmados', [
            'lavados' => $lavados,
            'tiposVehiculo' => TipoVehiculo::orderBy('nombre')->pluck('nombre', 'id'),
            'trabajadores' => Trabajador::orderBy('nombre')->pluck('nombre', 'id'),
            'servicios' => Servicio::orderBy('nombre')->pluck('nombre', 'id'),
            'metodosPago' => $this->pagoService->metodosActivos(),
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'niveles' => Lavado::SUCIEDAD,
        ]);
    }

    /**
     * Búsqueda AJAX de lavados pendientes o confirmados.
     */
    public function buscar(Request $request): JsonResponse
    {
        $request->validate([
            'vista' => ['nullable', 'in:pendientes,confirmados'],
        ]);

        $this->validarFiltros($request);

        $confirmados = $request->input('vista') === 'confirmados';

        $query = $this->aplicarFiltros(
            Lavado::with(['cliente', 'vehiculo', 'tipoVehiculo', 'trabajadores', 'pagos.metodoPago'])
                ->withCount(['servicios', 'trabajadores'])
                ->when($confirmados,
                    fn (Builder $q) => $q->confirmados(),
                    fn (Builder $q) => $q->pendientes()),
            $request,
            $confirmados
        );

        $total = (clone $query)->count();

        $lavados = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            $confirmados ? 'recientes' : 'cola'
        )->limit(20)->get();

        $estimaciones = $confirmados ? collect() : $this->estimar($lavados);
        $datos = [
            'lavados' => $lavados,
            'estimaciones' => $estimaciones,
            'offset' => 0,
        ];

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $lavados->count(),
            'truncado' => $total > $lavados->count(),
            'html' => view(
                $confirmados ? 'lavados.partials.filas-confirmados' : 'lavados.partials.filas-pendientes',
                $datos
            )->render(),
            'html_tarjetas' => view(
                $confirmados ? 'lavados.partials.tarjetas-confirmadas' : 'lavados.partials.tarjetas-pendientes',
                $datos
            )->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'tipo_vehiculo_id' => ['nullable', 'integer', 'min:1'],
            'nivel_suciedad' => ['nullable', Rule::in(array_keys(Lavado::SUCIEDAD))],
            'trabajador_id' => ['nullable', 'integer', 'min:1'],
            'servicio_id' => ['nullable', 'integer', 'min:1'],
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
                        });

                    if ($id > 0) {
                        $texto->orWhere('id', $id);
                    }
                });
            })
            ->when($request->filled('tipo_vehiculo_id'),
                fn (Builder $q) => $q->where('tipo_vehiculo_id', $request->integer('tipo_vehiculo_id')))
            ->when($request->filled('nivel_suciedad'),
                fn (Builder $q) => $q->where('nivel_suciedad', $request->string('nivel_suciedad')->toString()))
            ->when($request->filled('trabajador_id'),
                fn (Builder $q) => $q->whereHas('trabajadores',
                    fn (Builder $trabajador) => $trabajador->where('trabajadores.id', $request->integer('trabajador_id'))))
            ->when($request->filled('servicio_id'),
                fn (Builder $q) => $q->whereHas('servicios',
                    fn (Builder $servicio) => $servicio->where('servicios.id', $request->integer('servicio_id'))))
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
     * Estimaciones de entrega para una colección de lavados.
     */
    private function estimar(Collection $lavados): Collection
    {
        if (! config('ia.activo')) {
            return collect();
        }

        $ahora = CarbonImmutable::now();

        return collect(app(TiempoEstimadoService::class)->estimarLote($lavados, $ahora))
            ->map(fn ($estimacion) => [
                'hora' => $ahora->addMinutes($estimacion->minutos)->format('H:i'),
                'margen' => (int) round(($estimacion->maximo - $estimacion->minimo) / 2),
                'origen' => $estimacion->origen,
            ]);
    }

    public function confirmar(Lavado $lavado): View|RedirectResponse
    {
        if ($lavado->estado === 'confirmado') {
            return redirect()->route('lavados.confirmados')
                ->with('info', 'Este lavado ya fue confirmado.');
        }

        $lavado->load(['cliente', 'vehiculo', 'tipoVehiculo', 'trabajadores', 'servicios']);
        $tiposVehiculo = TipoVehiculo::orderBy('nombre')->get();
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario($lavado->trabajadores);
        $metodosPago = $this->pagoService->metodosActivos();
        $resumenPagos = $this->pagoService->resumen($lavado);

        $serviciosData = $lavado->servicios->map(fn ($s) => [
            'id' => $s->id,
            'nombre' => $s->nombre,
            'precio' => (float) $s->precio,
            'cantidad' => (int) ($s->pivot->cantidad ?? 1),
            'por_unidad' => (bool) $s->por_unidad,
        ])->values()->all();

        $montosData = $resumenPagos['montos'];

        return view('lavados.confirmar', compact('lavado', 'tiposVehiculo', 'trabajadores', 'trabajadoresSinAsistencia', 'serviciosData', 'montosData', 'metodosPago', 'resumenPagos'));
    }

    public function procesarConfirmacion(Request $request, Lavado $lavado): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        // Guarda anti doble-confirmación: reenviar el formulario (doble clic,
        // refresh POST) no debe repetir el registro del pago ni la auditoría.
        if ($lavado->estado === 'confirmado') {
            return redirect()->route('lavados.confirmados')
                ->with('info', 'Este lavado ya fue confirmado.');
        }

        $caja = $this->cajaService->getCajaActiva();
        if (! $caja) {
            return back()->with('error_caja', true)->withInput();
        }

        $conservados = $lavado->trabajadores()->pluck('trabajadores.id')->all();

        $request->validate(array_merge($this->clienteRules(), $this->pagoService->reglas(), [
            'tipo_vehiculo_id' => ['required', 'integer', 'exists:tipos_vehiculo,id'],
            'fecha' => ['required', 'date'],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia($conservados)],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'servicios' => ['nullable', 'array'],
            'servicios.*.servicio_id' => ['required', 'integer', 'exists:servicios,id', 'distinct'],
            'servicios.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
            'precio' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'total' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al lavado.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al lavado.',
            'foto.image' => 'El archivo debe ser una imagen válida.',
            'foto.max' => 'La imagen no puede superar 5 MB.',
        ]));

        $calculo = $this->calcularPrecioBase($request);
        $precioBase = $this->precioBasePara($lavado, $request, $calculo);
        $this->totalesService->validarCabecera((float) $request->total, $precioBase);

        $lineasPago = $this->pagoService->validar($request, (float) $request->total);

        // La confirmación solo completa campos vacíos; la placa no cambia.
        try {
            DB::transaction(function () use ($request, $caja, $lavado, $lineasPago, $calculo, $precioBase) {
                $identidad = $this->ticketIdentidad->resolverConfirmacion($request, $lavado->cliente, $lavado->vehiculo);

                $cliente = $identidad['cliente'];
                $vehiculo = $identidad['vehiculo'];

                $foto = $lavado->foto;
                if ($request->hasFile('foto')) {
                    // Eliminar imagen anterior
                    if ($lavado->foto) {
                        if (str_starts_with($lavado->foto, 'http')) {
                            $parts = explode('/', $lavado->foto);
                            $filename = end($parts);
                            $publicId = pathinfo($filename, PATHINFO_FILENAME);
                            try {
                                Cloudinary::uploadApi()->destroy($publicId);
                            } catch (\Exception $e) {
                            }
                        } elseif (Storage::disk('public')->exists($lavado->foto)) {
                            Storage::disk('public')->delete($lavado->foto);
                        }
                    }
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                app(AuditService::class)->anotarAccion('confirmar');

                // Cierre de la orden de atención: el pago confirma el fin
                // y persiste la duración en minutos.
                $tiempos = app(TiempoAtencionService::class);
                $inicioAtencion = $lavado->atencion_inicio_at ?? $lavado->created_at ?? now();
                $cierre = $tiempos->datosFinalizacion($inicioAtencion);

                $lavado->update([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'tipo_vehiculo_id' => $request->tipo_vehiculo_id,
                    'fecha' => $request->fecha,
                    'precio' => $precioBase,
                    'total' => $request->total,
                    'foto' => $foto,
                    'estado' => 'confirmado',
                    'caja_id' => $caja->id,
                    'atencion_inicio_at' => $inicioAtencion,
                    'atencion_fin_at' => $cierre['atencion_fin_at'],
                    'tiempo_atencion_minutos' => $cierre['tiempo_atencion_minutos'],
                ]);

                $this->pagoService->guardarLineas($lavado, $lineasPago, auth()->id(), $caja->id);

                $lavado->trabajadores()->sync($request->trabajadores_ids);
                $lavado->servicios()->sync($calculo['servicios']['lineas']);
            });

            return redirect()->route('lavados.index')
                ->with('success', 'Lavado confirmado correctamente.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo confirmar el lavado. Intente nuevamente.');
        }
    }

    public function create(): View
    {
        $tiposVehiculo = TipoVehiculo::all();
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario();

        $idsOld = collect(old('servicios', []))
            ->pluck('servicio_id')
            ->filter()
            ->unique()
            ->values();

        $catalogoServicios = Servicio::whereIn('id', $idsOld)
            ->get(['id', 'nombre', 'precio', 'por_unidad'])
            ->map(fn ($s) => [
                'id' => $s->id,
                'nombre' => $s->nombre,
                'precio' => (float) $s->precio,
                'por_unidad' => (bool) $s->por_unidad,
            ])
            ->values();

        return view('lavados.create', compact('tiposVehiculo', 'trabajadores', 'trabajadoresSinAsistencia', 'catalogoServicios'));
    }

    public function buscarServicios(Request $request): JsonResponse
    {
        $q = $request->get('q', '');

        $servicios = Servicio::where('nombre', 'like', '%'.$q.'%')
            ->select('id', 'nombre', 'precio', 'por_unidad')
            ->limit(10)
            ->get();

        return response()->json($servicios);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        $request->validate(array_merge($this->clienteRules(), [
            'tipo_vehiculo_id' => ['required', 'integer', 'exists:tipos_vehiculo,id'],
            'fecha' => ['required', 'date'],
            'nivel_suciedad' => ['nullable', 'string', Rule::in(array_keys(Lavado::SUCIEDAD))],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia([])],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'servicios' => ['nullable', 'array'],
            'servicios.*.servicio_id' => ['required', 'integer', 'exists:servicios,id', 'distinct'],
            'servicios.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]), array_merge($this->mensajesCliente(), [
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al lavado.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al lavado.',
            'foto.image' => 'El archivo debe ser una imagen válida.',
            'foto.max' => 'La imagen no puede superar 5 MB.',
        ]));

        // Guardia de servidor: si la placa ya existe, se usa al dueño actual y
        // se rechazan datos que no coincidan. Debe ejecutarse ANTES del try
        // para que la ValidationException no la capture el catch genérico.
        $dueno = $this->clienteVehiculoService->duenoVerificado($request);

        $lavado = null;
        try {
            DB::transaction(function () use ($request, &$lavado, $dueno) {
                $cliente = $dueno
                    ? $this->clienteVehiculoService->completarCliente($dueno, $request)
                    : $this->clienteVehiculoService->obtenerCliente($request);

                $vehiculo = $this->clienteVehiculoService->obtenerVehiculo($request->placa, $cliente->id, true);

                $foto = null;
                if ($request->hasFile('foto')) {
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                // Calcular precio server-side: precio tipo vehículo + servicios
                // (precio unitario × cantidad en los servicios `por_unidad`).
                $tipoVehiculo = TipoVehiculo::findOrFail($request->tipo_vehiculo_id);
                $servicios = $this->prepararServicios($request);
                $precio = (float) $tipoVehiculo->precio + $servicios['total'];

                $lavado = Lavado::create([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'tipo_vehiculo_id' => $request->tipo_vehiculo_id,
                    'fecha' => $request->fecha,
                    'nivel_suciedad' => $request->input('nivel_suciedad', 'normal'),
                    'precio' => $precio,
                    'total' => $precio,
                    'foto' => $foto,
                    'user_id' => auth()->id(),
                    'estado' => 'pendiente',
                    'atencion_inicio_at' => now(),
                ]);

                $lavado->trabajadores()->sync($request->trabajadores_ids);
                $lavado->servicios()->sync($servicios['lineas']);
            });

            if ($lavado instanceof Lavado) {
                $this->guardarEstimacion($lavado);
            }

            return redirect()->route('lavados.index')
                ->with('success', 'Lavado registrado correctamente.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo registrar el lavado. Intente nuevamente.');
        }
    }

    public function show(Lavado $lavado): View
    {
        $lavado->load(['cliente', 'vehiculo', 'tipoVehiculo', 'user', 'trabajadores', 'servicios', 'pagos.metodoPago']);

        return view('lavados.show', compact('lavado'));
    }

    /**
     * Guarda la promesa de tiempo del ticket recién creado.
     *
     * Se calcula una sola vez, al registrar; si el ticket se edita después,
     * la promesa original no cambia. Un fallo del modelo no bloquea el alta.
     */
    private function guardarEstimacion(Lavado $lavado): void
    {
        try {
            $lavado->loadCount(['servicios', 'trabajadores']);
            $ahora = CarbonImmutable::now();

            $estimacion = app(TiempoEstimadoService::class)
                ->estimarLote(collect([$lavado]), $ahora)[$lavado->id] ?? null;

            if ($estimacion === null) {
                return;
            }

            $lavado->updateQuietly([
                'eta_estimado_minutos' => $estimacion->minutos,
                'eta_origen' => $estimacion->origen,
                'eta_estimado_at' => $ahora,
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function edit(Lavado $lavado): View
    {
        $lavado->load(['cliente', 'trabajadores', 'servicios']);
        $tiposVehiculo = TipoVehiculo::all();
        [$trabajadores, $trabajadoresSinAsistencia] = $this->trabajadoresParaFormulario($lavado->trabajadores);

        $serviciosExistentes = $this->serviciosParaEdicion($lavado);

        $lavadoMontos = $this->pagoService->resumen($lavado)['montos'];
        $resumenPagos = $this->pagoService->resumen($lavado);
        $metodosPago = $this->pagoService->metodosActivos();

        return view('lavados.edit', compact('lavado', 'tiposVehiculo', 'trabajadores', 'trabajadoresSinAsistencia', 'serviciosExistentes', 'lavadoMontos', 'metodosPago', 'resumenPagos'));
    }

    /**
     * Servicios con los que arranca la tabla del formulario de edición.
     *
     * Tras un error de validación manda `old('servicios')` —incluida una tabla
     * vacía—, para no revertir lo que el usuario acababa de editar. En una
     * carga normal se usan los servicios guardados en BD.
     *
     * @return array<int, array{id:int, nombre:string, precio:float, cantidad:int, por_unidad:bool}>
     */
    private function serviciosParaEdicion(Lavado $lavado): array
    {
        if (session()->hasOldInput()) {
            $lineas = old('servicios', []);
            $lineas = is_array($lineas) ? $lineas : [];
            $ids = collect($lineas)->pluck('servicio_id')->filter()->unique()->all();
            $catalogo = Servicio::whereIn('id', $ids)->get()->keyBy('id');

            return collect($lineas)
                ->filter(fn ($linea) => is_array($linea))
                ->map(function (array $linea) use ($catalogo) {
                    $servicio = $catalogo->get($linea['servicio_id'] ?? null);

                    if (! $servicio) {
                        return null;
                    }

                    return [
                        'id' => $servicio->id,
                        'nombre' => $servicio->nombre,
                        'precio' => (float) $servicio->precio,
                        'cantidad' => $servicio->por_unidad
                            ? max(1, (int) ($linea['cantidad'] ?? 1))
                            : 1,
                        'por_unidad' => (bool) $servicio->por_unidad,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        return $lavado->servicios->map(fn ($s) => [
            'id' => $s->id,
            'nombre' => $s->nombre,
            'precio' => (float) $s->precio,
            'cantidad' => (int) ($s->pivot->cantidad ?? 1),
            'por_unidad' => (bool) $s->por_unidad,
        ])->values()->all();
    }

    public function update(Request $request, Lavado $lavado): RedirectResponse
    {
        $this->normalizarPlacaRequest($request);

        $conservados = $lavado->trabajadores()->pluck('trabajadores.id')->all();

        $request->validate(array_merge($this->clienteRules(), $this->pagoService->reglas(), [
            'tipo_vehiculo_id' => ['required', 'integer', 'exists:tipos_vehiculo,id'],
            'fecha' => ['required', 'date'],
            'nivel_suciedad' => ['nullable', 'string', Rule::in(array_keys(Lavado::SUCIEDAD))],
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'trabajadores_ids' => ['required', 'array', 'min:1', new TrabajadoresConAsistencia($conservados)],
            'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
            'servicios' => ['nullable', 'array'],
            'servicios.*.servicio_id' => ['required', 'integer', 'exists:servicios,id', 'distinct'],
            'servicios.*.cantidad' => ['nullable', 'integer', 'min:1', 'max:99'],
            'precio' => ['required', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'total' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
        ]), array_merge($this->mensajesCliente(), [
            'trabajadores_ids.required' => 'Debe asignar al menos un trabajador al lavado.',
            'trabajadores_ids.min' => 'Debe asignar al menos un trabajador al lavado.',
            'foto.image' => 'El archivo debe ser una imagen válida.',
            'foto.max' => 'La imagen no puede superar 5 MB.',
        ]));

        // Fuera del try: sus mensajes específicos (p. ej. suma de pagos mixtos)
        // deben llegar como errores de validación visibles, no al catch genérico.
        $calculo = $this->calcularPrecioBase($request);
        $precioBase = $this->precioBasePara($lavado, $request, $calculo);
        $this->totalesService->validarCabecera((float) $request->total, $precioBase);

        $lineasPago = $this->pagoService->validar($request, (float) $request->total);

        // En pendiente se corrige la identidad; en confirmado se conserva la
        // identidad original y solo se actualizan los demás campos.
        try {
            DB::transaction(function () use ($request, $lavado, $lineasPago, $calculo, $precioBase) {
                $identidad = $lavado->estado === 'pendiente'
                    ? $this->ticketIdentidad->resolverEdicion($request, $lavado->cliente, $lavado->vehiculo)
                    : [
                        'cliente' => $lavado->cliente,
                        'vehiculo' => $this->ticketIdentidad->vehiculoParaTicket($request, $lavado->cliente, $lavado->vehiculo),
                    ];

                $cliente = $identidad['cliente'];
                $vehiculo = $identidad['vehiculo'];

                $foto = $lavado->foto;
                if ($request->hasFile('foto')) {
                    // Eliminar imagen anterior
                    if ($lavado->foto) {
                        if (str_starts_with($lavado->foto, 'http')) {
                            $parts = explode('/', $lavado->foto);
                            $filename = end($parts);
                            $publicId = pathinfo($filename, PATHINFO_FILENAME);
                            try {
                                Cloudinary::uploadApi()->destroy($publicId);
                            } catch (\Exception $e) {
                            }
                        } elseif (Storage::disk('public')->exists($lavado->foto)) {
                            Storage::disk('public')->delete($lavado->foto);
                        }
                    }
                    $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
                    $foto = $result['secure_url'];
                }

                $lavado->update([
                    'cliente_id' => $cliente->id,
                    'vehiculo_id' => $vehiculo->placa,
                    'tipo_vehiculo_id' => $request->tipo_vehiculo_id,
                    'fecha' => $request->fecha,
                    'nivel_suciedad' => $request->input('nivel_suciedad', $lavado->nivel_suciedad ?? 'normal'),
                    'precio' => $precioBase,
                    'total' => $request->total,
                    'foto' => $foto,
                ]);

                $this->pagoService->guardarLineas($lavado, $lineasPago, auth()->id(), $lavado->caja_id);

                $lavado->trabajadores()->sync($request->trabajadores_ids);
                $lavado->servicios()->sync($calculo['servicios']['lineas']);
            });

            if ($lavado->estado === 'pendiente') {
                return redirect()->route('lavados.confirmar', $lavado)
                    ->with('success', 'Lavado actualizado correctamente.');
            }

            return redirect()->route('lavados.show', $lavado)
                ->with('success', 'Lavado actualizado correctamente.');
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()
                ->with('error', 'No se pudo actualizar el lavado. Intente nuevamente.');
        }
    }

    public function destroy(Lavado $lavado): RedirectResponse
    {
        try {
            DB::transaction(function () use ($lavado) {
                $lavado->pagos()->delete();
                $lavado->delete();
            });

            // La foto se elimina solo cuando el registro ya se borró: si el
            // borrado falla, el lavado conserva su imagen.
            if ($lavado->foto) {
                if (str_starts_with($lavado->foto, 'http')) {
                    $parts = explode('/', $lavado->foto);
                    $filename = end($parts);
                    $publicId = pathinfo($filename, PATHINFO_FILENAME);
                    try {
                        Cloudinary::uploadApi()->destroy($publicId);
                    } catch (\Exception $e) {
                    }
                } elseif (Storage::disk('public')->exists($lavado->foto)) {
                    Storage::disk('public')->delete($lavado->foto);
                }
            }

            return redirect()->route('lavados.index')
                ->with('success', 'Lavado eliminado correctamente.');
        } catch (\Throwable $e) {
            if ($e instanceof QueryException && EliminacionBloqueada::esViolacionDeVinculos($e)) {
                return EliminacionBloqueada::redirigir(
                    route('lavados.index'),
                    'No se puede eliminar el lavado porque tiene información vinculada en otros módulos.'
                );
            }

            report($e);

            return redirect()->route('lavados.index')
                ->with('error', 'No se pudo eliminar el lavado. Intente nuevamente.');
        }
    }

    public function ticket(Lavado $lavado): View
    {
        $lavado->load(['cliente', 'vehiculo', 'tipoVehiculo', 'user', 'trabajadores', 'servicios', 'pagos.metodoPago']);

        return view('lavados.ticket', compact('lavado'));
    }
}
