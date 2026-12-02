<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Vehiculo;
use App\Services\ClienteConsultaService;
use App\Services\DataNormalizer;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    /**
     * Solo letras (con acentos españoles y ñ) y espacios internos simples.
     * Rechaza números, símbolos y espacios dobles.
     */
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    public function __construct(
        private ClienteConsultaService $consultaService,
        private DataNormalizer $normalizer,
    ) {}

    /**
     * Muestra la lista paginada de clientes con filtros.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $clientes = FiltrosListado::orden(
            $this->aplicarFiltros(Cliente::query()->with('customerLink.user'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'alfabetico'
        )->paginate(10)->withQueryString();

        $cuentasWebCount = Cliente::query()->has('customerLink')->count();

        return view('clientes.index', compact('clientes', 'cuentasWebCount'));
    }

    /**
     * Búsqueda AJAX del listado de clientes.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Cliente::query()->with('customerLink.user'), $request);
        $total = (clone $query)->count();

        $clientes = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'alfabetico'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $clientes->count(),
            'truncado' => $total > $clientes->count(),
            'html' => view('clientes.partials.filas', compact('clientes'))->render(),
            'html_tarjetas' => view('clientes.partials.tarjetas', compact('clientes'))->render(),
        ]);
    }

    /**
     * Listado de cuentas web (usuarios con rol Cliente) vinculadas a una ficha.
     * Es una vista de consulta: la gestión de cuenta se hará en una fase
     * posterior; aquí solo se muestra el estado y se enlaza a la ficha.
     */
    public function cuentasWeb(Request $request): View
    {
        $this->validarFiltrosCuentasWeb($request);

        $cuentas = FiltrosListado::orden(
            $this->aplicarFiltrosCuentasWeb(
                Cliente::query()
                    ->with(['customerLink.user.socialIdentities'])
                    ->has('customerLink'),
                $request
            ),
            $request->input('orden'),
            $this->ordenesCuentasWeb(),
            'alfabetico'
        )->paginate(10)->withQueryString();

        $resumen = $this->resumenCuentasWeb();

        return view('clientes.cuentas-web', [
            'cuentas' => $cuentas,
            'resumen' => $resumen,
            'cuentasWebCount' => $resumen['total'],
        ]);
    }

    private function validarFiltrosCuentasWeb(Request $request): void
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:activa,pendiente,inactiva,bloqueada'],
            'orden' => ['nullable', 'in:alfabetico,nombre_desc,recientes,antiguos'],
        ]);
    }

    private function aplicarFiltrosCuentasWeb(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $grupo) use ($like) {
                    $grupo->where('dni', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('apellido_paterno', 'like', $like)
                        ->orWhere('apellido_materno', 'like', $like)
                        ->orWhereHas('customerLink.user', fn (Builder $user) => $user->where('email', 'like', $like));
                });
            })
            ->when($request->filled('estado'),
                fn (Builder $q) => $q->whereHas(
                    'customerLink.user',
                    fn (Builder $user) => $user->estadoCuentaWeb($request->string('estado')->toString())
                ));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenesCuentasWeb(): array
    {
        return [
            'alfabetico' => fn (Builder $q) => $q->orderBy('apellido_paterno')->orderBy('nombre')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('apellido_paterno')->orderByDesc('nombre')->orderByDesc('id'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
        ];
    }

    /**
     * @return array{total:int,activas:int,pendientes:int,inactivas:int,bloqueadas:int}
     */
    private function resumenCuentasWeb(): array
    {
        $base = Cliente::query()->has('customerLink');

        return [
            'total' => (clone $base)->count(),
            'activas' => (clone $base)->whereHas('customerLink.user', fn (Builder $q) => $q->estadoCuentaWeb('activa'))->count(),
            'pendientes' => (clone $base)->whereHas('customerLink.user', fn (Builder $q) => $q->estadoCuentaWeb('pendiente'))->count(),
            'inactivas' => (clone $base)->whereHas('customerLink.user', fn (Builder $q) => $q->estadoCuentaWeb('inactiva'))->count(),
            'bloqueadas' => (clone $base)->whereHas('customerLink.user', fn (Builder $q) => $q->estadoCuentaWeb('bloqueada'))->count(),
        ];
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'con_vehiculos' => ['nullable', 'in:con_vehiculos,sin_vehiculos'],
            'con_cuenta' => ['nullable', 'in:con_cuenta,sin_cuenta'],
            'lavados' => ['nullable', 'in:con_lavados,sin_lavados'],
            'cambios' => ['nullable', 'in:con_cambios,sin_cambios'],
            'orden' => ['nullable', 'in:alfabetico,nombre_desc,recientes,antiguos'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $tokens = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $placa = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $q));
        $dni = $this->normalizer->normalizarDni($q);
        $telefono = $this->normalizer->normalizarTelefono($q);

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like, $tokens, $placa, $dni, $telefono) {
                $sub->where(function (Builder $grupo) use ($like, $tokens, $placa, $dni, $telefono) {
                    $grupo->where('dni', 'like', $like)
                        ->orWhere('telefono', 'like', $like);

                    if ($dni !== null) {
                        $grupo->orWhere('dni', $dni);
                    }

                    if ($telefono !== null) {
                        $grupo->orWhere('telefono', $telefono);
                    }

                    if ($placa !== '') {
                        $grupo->orWhereHas('vehiculos', fn (Builder $vehiculo) => $vehiculo->whereRaw(
                            "REPLACE(UPPER(vehiculos.placa), '-', '') LIKE ?",
                            ['%'.$placa.'%']
                        ));
                    }

                    // Nombre completo: cada token debe coincidir en alguno de
                    // los campos de nombre/apellidos (mismo closure).
                    $grupo->orWhere(function (Builder $nombre) use ($tokens) {
                        foreach ($tokens as $token) {
                            $nombre->where(function (Builder $campo) use ($token) {
                                $patron = '%'.$token.'%';
                                $campo->where('nombre', 'like', $patron)
                                    ->orWhere('apellido_paterno', 'like', $patron)
                                    ->orWhere('apellido_materno', 'like', $patron);
                            });
                        }
                    });
                });
            })
            ->when($request->input('con_vehiculos') === 'con_vehiculos',
                fn (Builder $q) => $q->has('vehiculos'))
            ->when($request->input('con_vehiculos') === 'sin_vehiculos',
                fn (Builder $q) => $q->doesntHave('vehiculos'))
            ->when($request->input('con_cuenta') === 'con_cuenta',
                fn (Builder $q) => $q->has('customerLink'))
            ->when($request->input('con_cuenta') === 'sin_cuenta',
                fn (Builder $q) => $q->doesntHave('customerLink'))
            ->when($request->input('lavados') === 'con_lavados',
                fn (Builder $q) => $q->has('lavados'))
            ->when($request->input('lavados') === 'sin_lavados',
                fn (Builder $q) => $q->doesntHave('lavados'))
            ->when($request->input('cambios') === 'con_cambios',
                fn (Builder $q) => $q->has('cambioAceites'))
            ->when($request->input('cambios') === 'sin_cambios',
                fn (Builder $q) => $q->doesntHave('cambioAceites'));

        return FiltrosListado::rangoFechas($query, $request, 'created_at');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'alfabetico' => fn (Builder $q) => $q->orderBy('apellido_paterno')->orderBy('nombre')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('apellido_paterno')->orderByDesc('nombre')->orderByDesc('id'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
        ];
    }

    /**
     * Muestra el formulario de creación.
     */
    public function create(): View
    {
        return view('clientes.create');
    }

    /**
     * Valida y persiste un nuevo cliente.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate($this->validationRules());

        Cliente::create($this->datosCliente($request));

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente creado correctamente.');
    }

    /**
     * Muestra el formulario de edición con datos precargados.
     * Usa Route Model Binding: Cliente $cliente
     */
    public function edit(Cliente $cliente): View
    {
        return view('clientes.edit', compact('cliente'));
    }

    /**
     * Valida y actualiza un cliente existente.
     */
    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        if ($cliente->esGenerico()) {
            return back()->with('error', 'El cliente genérico no se puede modificar.');
        }

        $request->validate($this->validationRules($cliente));

        $cliente->update($this->datosCliente($request));

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente actualizado correctamente.');
    }

    /**
     * Reglas de validación compartidas por store() y update().
     *
     * Solo el nombre es obligatorio. DNI, apellidos y teléfono son opcionales
     * (el DNI ya es nullable en BD). La placa se elimina de clientes y se
     * gestiona ahora a través de vehículos.
     *
     * En update(), el DNI se excluye a sí mismo de la comprobación unique.
     */
    private function datosCliente(Request $request): array
    {
        return [
            'dni' => $this->normalizer->normalizarDni($request->input('dni')),
            'nombre' => $this->normalizer->normalizarNombre($request->input('nombre')),
            'apellido_paterno' => $this->normalizer->normalizarNombre($request->input('apellido_paterno')),
            'apellido_materno' => $this->normalizer->normalizarNombre($request->input('apellido_materno')),
            'telefono' => $this->normalizer->normalizarTelefono($request->input('telefono')),
        ];
    }

    private function validationRules(?Cliente $cliente = null): array
    {
        $uniqueDni = $cliente
            ? 'unique:clientes,dni,'.$cliente->id
            : 'unique:clientes,dni';

        return [
            'dni' => ['nullable', 'string', 'digits:8', 'regex:/^[0-9]{8}$/', $uniqueDni],
            'nombre' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_paterno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_materno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'telefono' => ['nullable', 'string', 'digits:9', 'regex:/^[0-9]{9}$/'],
        ];
    }

    /**
     * Elimina un cliente si no tiene registros asociados.
     *
     * Checks independientes (en orden):
     *   1. $cliente->lavados()->exists()   → redirect + flash 'error'
     *   2. $cliente->vehiculos()->exists() → redirect + flash 'error'
     *   3. $cliente->cambioAceites()->exists() → redirect + flash 'error'
     *   Si ninguno aplica → delete() + redirect + flash 'success'
     */
    public function destroy(Cliente $cliente): RedirectResponse
    {
        if ($cliente->esGenerico()) {
            return redirect()->route('clientes.index')
                ->with('error', 'El cliente genérico no se puede eliminar.');
        }

        if ($cliente->ventas()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('clientes.index'),
                'No se puede eliminar el cliente porque tiene ventas asociadas.'
            );
        }

        if ($cliente->lavados()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('clientes.index'),
                'No se puede eliminar el cliente porque tiene lavados asociados.'
            );
        }

        if ($cliente->vehiculos()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('clientes.index'),
                'No se puede eliminar el cliente porque tiene vehículos asociados.'
            );
        }

        if ($cliente->cambioAceites()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('clientes.index'),
                'No se puede eliminar el cliente porque tiene cambios de aceite asociados.'
            );
        }

        $cliente->delete();

        return redirect()->route('clientes.index')
            ->with('success', 'Cliente eliminado correctamente.');
    }

    /**
     * Busca el vehículo por placa y devuelve los datos del cliente asociado
     * y sus conteos de servicios (usa vehiculos, no clientes.placa).
     */
    public function buscarPorPlaca(Request $request): JsonResponse
    {
        $placa = $request->get('placa');

        if (! $placa) {
            return response()->json(['success' => false, 'error' => 'Placa no proporcionada'], 400);
        }

        $placa = Vehiculo::normalizarPlaca($placa);

        $vehiculo = Vehiculo::with('cliente')->where('placa', $placa)->first();

        if (! $vehiculo || ! $vehiculo->cliente) {
            return response()->json(['success' => false]);
        }

        $cliente = $vehiculo->cliente;

        return response()->json([
            'success' => true,
            'cliente' => [
                'id' => $cliente->id,
                'placa' => $vehiculo->placa,
                'nombre' => $cliente->nombre,
                'nombre_completo' => $cliente->nombre_completo,
                'apellido_paterno' => $cliente->apellido_paterno,
                'apellido_materno' => $cliente->apellido_materno,
                'dni' => $cliente->dni,
                'telefono' => $cliente->telefono,
                'lavados_count' => $cliente->lavados()->count(),
                'cambios_aceite_count' => $cliente->cambioAceites()->count(),
            ],
            'vehiculo' => [
                'placa' => $vehiculo->placa,
                'marca' => $vehiculo->marca,
                'modelo' => $vehiculo->modelo,
                'color' => $vehiculo->color,
                'motor' => $vehiculo->motor,
            ],
        ]);
    }

    /**
     * Resumen de lavados confirmados de un cliente para el modal de
     * frecuencia en el listado. Solo lectura: agregados sobre los registros
     * existentes (sin cargar el historial completo, sin contadores manuales).
     */
    public function resumenLavados(Cliente $cliente): JsonResponse
    {
        $confirmados = $cliente->lavados()->confirmados();

        $total = (clone $confirmados)->count();

        $ultimo = (clone $confirmados)
            ->with(['vehiculo:placa,marca,modelo', 'tipoVehiculo:id,nombre'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        $vehiculos = (clone $confirmados)
            ->whereNotNull('vehiculo_id')
            ->selectRaw('vehiculo_id as placa, COUNT(*) as lavados')
            ->groupBy('vehiculo_id')
            ->orderByDesc('lavados')
            ->get()
            ->map(fn ($fila) => [
                'placa' => (string) $fila->placa,
                'lavados' => (int) $fila->lavados,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'cliente' => [
                'id' => $cliente->id,
                'nombre_completo' => $cliente->nombre_completo,
                'dni' => $cliente->dni,
                'telefono' => $cliente->telefono,
            ],
            'resumen' => [
                'total_lavados' => $total,
                'ultimo_lavado' => $ultimo ? [
                    'fecha' => $ultimo->fecha?->format('d/m/Y'),
                    'placa' => $ultimo->vehiculo?->placa,
                    'tipo_vehiculo' => $ultimo->tipoVehiculo?->nombre,
                ] : null,
                'vehiculos' => $vehiculos,
            ],
        ]);
    }

    /**
     * Resumen de cambios de aceite confirmados de un cliente para el modal de
     * frecuencia en el listado. Solo lectura: agregados sobre los registros
     * existentes (sin cargar el historial completo, sin contadores manuales).
     */
    public function resumenCambiosAceite(Cliente $cliente): JsonResponse
    {
        $confirmados = $cliente->cambioAceites()->confirmados();

        $total = (clone $confirmados)->count();

        $ultimo = (clone $confirmados)
            ->with(['vehiculo:placa,marca,modelo'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        $vehiculos = (clone $confirmados)
            ->whereNotNull('vehiculo_id')
            ->selectRaw('vehiculo_id as placa, COUNT(*) as cambios')
            ->groupBy('vehiculo_id')
            ->orderByDesc('cambios')
            ->get()
            ->map(fn ($fila) => [
                'placa' => (string) $fila->placa,
                'cambios' => (int) $fila->cambios,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'cliente' => [
                'id' => $cliente->id,
                'nombre_completo' => $cliente->nombre_completo,
                'dni' => $cliente->dni,
                'telefono' => $cliente->telefono,
            ],
            'resumen' => [
                'total_cambios' => $total,
                'ultimo_cambio' => $ultimo ? [
                    'fecha' => $ultimo->fecha?->format('d/m/Y'),
                    'placa' => $ultimo->vehiculo?->placa,
                    'descripcion' => $ultimo->descripcion,
                ] : null,
                'vehiculos' => $vehiculos,
            ],
        ]);
    }

    /**
     * Consulta los datos de la persona por DNI para autocompletar el formulario.
     *
     * Prioriza los datos locales si el DNI ya está registrado; de lo contrario,
     * consulta la API de DNI. Si la API no responde, devuelve success true sin
     * datos (nada que autocompletar), sin bloquear el flujo.
     */
    public function consultarDni(Request $request): JsonResponse
    {
        $request->validate([
            'dni' => ['required', 'string', 'digits:8', 'regex:/^[0-9]{8}$/'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->consultaService->porDni((string) $request->dni),
        ]);
    }
}
