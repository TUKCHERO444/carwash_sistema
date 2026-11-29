<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Vehiculo;
use App\Services\DniApiService;
use App\Services\VehiculoApiService;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class VehiculoController extends Controller
{
    /**
     * Regla de placa: 6-7 caracteres alfanuméricos y opcional guion medio.
     */
    private const PLACA_RULE = 'regex:/^[A-Z0-9-]{6,7}$/i';

    public function __construct(
        private VehiculoApiService $vehiculoApiService,
        private DniApiService $dniApiService,
    ) {}

    /**
     * Solo letras (con acentos españoles y ñ) y espacios internos simples.
     * Rechaza números, símbolos y espacios dobles.
     */
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    /**
     * Letras, números y espacios internos simples. Rechaza símbolos.
     */
    private const ALFANUMERICO_RULE = 'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    /**
     * Alfanumérico para campos que pueden contener guiones/códigos
     * (serie, motor) además de letras, números y espacios.
     */
    private const CODIGO_RULE = 'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ -]+$/u';

    /**
     * Listado de vehículos con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $vehiculos = FiltrosListado::orden(
            $this->aplicarFiltros(Vehiculo::with('cliente'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'placa_asc'
        )->paginate(10)->withQueryString();

        return view('vehiculos.index', [
            'vehiculos' => $vehiculos,
            'marcas' => $this->marcas(),
        ]);
    }

    /**
     * Búsqueda AJAX del listado de vehículos.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Vehiculo::with('cliente'), $request);
        $total = (clone $query)->count();

        $vehiculos = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'placa_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $vehiculos->count(),
            'truncado' => $total > $vehiculos->count(),
            'html' => view('vehiculos.partials.filas', compact('vehiculos'))->render(),
            'html_tarjetas' => view('vehiculos.partials.tarjetas', compact('vehiculos'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'marca' => ['nullable', 'string', 'max:100'],
            'lavados' => ['nullable', 'in:con_lavados,sin_lavados'],
            'cambios' => ['nullable', 'in:con_cambios,sin_cambios'],
            'orden' => ['nullable', 'in:placa_asc,placa_desc,recientes,antiguos'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $placa = strtoupper((string) preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            Vehiculo::normalizarPlaca($q)
        ));

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like, $placa) {
                $sub->where(function (Builder $grupo) use ($like, $placa) {
                    $grupo->where('vin', 'like', $like)
                        ->orWhere('marca', 'like', $like)
                        ->orWhere('modelo', 'like', $like)
                        ->orWhere('serie', 'like', $like)
                        ->orWhereHas('cliente', function (Builder $cliente) use ($like) {
                            $cliente->where('nombre', 'like', $like)
                                ->orWhere('apellido_paterno', 'like', $like)
                                ->orWhere('apellido_materno', 'like', $like)
                                ->orWhere('dni', 'like', $like);
                        });

                    if ($placa !== '') {
                        $grupo->orWhereRaw(
                            "REPLACE(UPPER(placa), '-', '') LIKE ?",
                            ['%'.$placa.'%']
                        );
                    }
                });
            })
            ->when($request->filled('marca'),
                fn (Builder $q) => $q->where('marca', $request->string('marca')->toString()))
            ->when($request->input('lavados') === 'con_lavados',
                fn (Builder $q) => $q->has('lavados'))
            ->when($request->input('lavados') === 'sin_lavados',
                fn (Builder $q) => $q->doesntHave('lavados'))
            ->when($request->input('cambios') === 'con_cambios',
                fn (Builder $q) => $q->has('cambioAceites'))
            ->when($request->input('cambios') === 'sin_cambios',
                fn (Builder $q) => $q->doesntHave('cambioAceites'));

        return $query;
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'placa_asc' => fn (Builder $q) => $q->orderBy('placa'),
            'placa_desc' => fn (Builder $q) => $q->orderByDesc('placa'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderBy('placa'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('placa'),
        ];
    }

    /**
     * Catálogo dinámico de marcas registradas en vehículos.
     *
     * @return Collection<int, string>
     */
    private function marcas()
    {
        return Vehiculo::query()
            ->whereNotNull('marca')
            ->where('marca', '!=', '')
            ->distinct()
            ->orderBy('marca')
            ->pluck('marca');
    }

    /**
     * Show the form for creating a new vehículo.
     */
    public function create(): View
    {
        return view('vehiculos.create');
    }

    /**
     * Store a newly created vehículo in the database.
     *
     * El dueño se resuelve desde el formulario (DNI + nombre): si el DNI ya
     * existe se reutiliza ese cliente y, si no, se registra uno nuevo. Es el
     * mismo flujo manual de los tickets de lavado y cambio de aceite, donde el
     * cliente no se elige de una lista sino que se identifica por sus datos.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate($this->reglasVehiculo());

        $cliente = $this->resolverCliente($request);

        Vehiculo::create([
            'placa' => Vehiculo::normalizarPlaca($request->placa),
            'cliente_id' => $cliente->id,
            'marca' => $request->marca,
            'modelo' => $request->modelo,
            'serie' => $request->serie,
            'color' => $request->color,
            'motor' => $request->motor,
            'vin' => $request->vin,
        ]);

        return redirect()->route('vehiculos.index')
            ->with('success', 'Vehículo creado correctamente.');
    }

    /**
     * Show the form for editing an existing vehículo.
     */
    public function edit(Vehiculo $vehiculo): View
    {
        $vehiculo->loadMissing('cliente');

        return view('vehiculos.edit', compact('vehiculo'));
    }

    /**
     * Update the specified vehículo in the database.
     */
    public function update(Request $request, Vehiculo $vehiculo): RedirectResponse
    {
        $request->validate($this->reglasVehiculo($vehiculo));

        $cliente = $this->resolverCliente($request, $vehiculo->cliente);

        $vehiculo->update([
            'placa' => Vehiculo::normalizarPlaca($request->placa),
            'cliente_id' => $cliente->id,
            'marca' => $request->marca,
            'modelo' => $request->modelo,
            'serie' => $request->serie,
            'color' => $request->color,
            'motor' => $request->motor,
            'vin' => $request->vin,
        ]);

        return redirect()->route('vehiculos.index')
            ->with('success', 'Vehículo actualizado correctamente.');
    }

    /**
     * Reglas de validación compartidas por store() y update().
     * El cliente se identifica por DNI/nombre (no por id de una lista).
     */
    private function reglasVehiculo(?Vehiculo $vehiculo = null): array
    {
        $uniquePlaca = $vehiculo
            ? 'unique:vehiculos,placa,'.$vehiculo->placa.',placa'
            : 'unique:vehiculos,placa';

        $uniqueVin = $vehiculo
            ? 'unique:vehiculos,vin,'.$vehiculo->placa.',placa'
            : 'unique:vehiculos,vin';

        return [
            'placa' => ['required', 'string', 'max:7', $uniquePlaca, self::ALFANUMERICO_RULE],
            'dni' => ['nullable', 'string', 'digits:8', 'regex:/^[0-9]{8}$/'],
            'nombre' => ['required', 'string', 'max:100', self::SOLO_LETRAS_RULE],
            'telefono' => ['nullable', 'string', 'digits:9', 'regex:/^[0-9]{9}$/'],
            'marca' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'modelo' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'serie' => ['nullable', 'string', 'max:100', self::CODIGO_RULE],
            'color' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'motor' => ['nullable', 'string', 'max:100', self::CODIGO_RULE],
            'vin' => ['nullable', 'string', 'max:100', $uniqueVin, self::CODIGO_RULE],
        ];
    }

    /**
     * Resuelve el dueño del vehículo a partir de los datos del formulario:
     * - Si el DNI ya está registrado, se reutiliza ese cliente (y se completan
     *   su nombre/teléfono con lo indicado).
     * - Si el DNI no existe o no se indicó, se crea un cliente nuevo.
     * - En edición, si no hay DNI, se actualiza el cliente actual del vehículo
     *   para no duplicar registros en cada guardado.
     */
    private function resolverCliente(Request $request, ?Cliente $clienteActual = null): Cliente
    {
        $dni = $request->filled('dni') ? $request->string('dni')->toString() : null;

        $datos = array_filter([
            'nombre' => $request->input('nombre'),
            'telefono' => $request->input('telefono'),
        ], fn ($valor) => $valor !== null && $valor !== '');

        if ($dni !== null) {
            $cliente = Cliente::where('dni', $dni)->first();

            if ($cliente) {
                $cliente->update($datos);

                return $cliente;
            }

            return Cliente::create($datos + ['dni' => $dni]);
        }

        if ($clienteActual !== null) {
            $clienteActual->update($datos);

            return $clienteActual;
        }

        return Cliente::create($datos);
    }

    /**
     * Consulta los datos de una persona por DNI para el formulario de vehículos.
     *
     * Primero busca un cliente registrado; si no existe, consulta la API de DNI.
     * Devuelve `registrado: true` cuando el cliente ya está en el sistema.
     */
    public function consultarDni(Request $request): JsonResponse
    {
        $request->validate([
            'dni' => ['required', 'string', 'digits:8', 'regex:/^[0-9]{8}$/'],
        ]);

        $cliente = Cliente::where('dni', $request->dni)->first();

        if ($cliente) {
            return response()->json([
                'success' => true,
                'data' => [
                    'numero' => $cliente->dni,
                    'nombres' => $cliente->nombre,
                    'apellido_paterno' => $cliente->apellido_paterno,
                    'apellido_materno' => $cliente->apellido_materno,
                    'nombre_completo' => $cliente->nombre_completo,
                    'telefono' => $cliente->telefono,
                    'registrado' => true,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->dniApiService->buscarPorDni($request->dni),
        ]);
    }

    /**
     * Remove the specified vehículo from the database.
     */
    public function destroy(Vehiculo $vehiculo): RedirectResponse
    {
        $vehiculo->delete();

        return redirect()->route('vehiculos.index')
            ->with('success', 'Vehículo eliminado correctamente.');
    }

    /**
     * Consulta los datos del vehículo por placa para autocompletar el formulario.
     *
     * Prioriza los datos locales si la placa ya está registrada; de lo contrario,
     * consulta la API vehicular. Si la API no responde, devuelve success true con
     * solo la placa (nada que autocompletar), sin bloquear el flujo.
     */
    public function consultarPlaca(Request $request): JsonResponse
    {
        $request->validate([
            'placa' => ['required', 'string', 'max:7', self::PLACA_RULE],
        ]);

        $placa = Vehiculo::normalizarPlaca($request->placa);

        $vehiculo = Vehiculo::where('placa', $placa)->first();

        if ($vehiculo) {
            return response()->json([
                'success' => true,
                'data' => [
                    'placa' => $vehiculo->placa,
                    'marca' => $vehiculo->marca,
                    'modelo' => $vehiculo->modelo,
                    'serie' => $vehiculo->serie,
                    'color' => $vehiculo->color,
                    'motor' => $vehiculo->motor,
                    'vin' => $vehiculo->vin,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => array_merge(
                ['placa' => $placa],
                $this->vehiculoApiService->buscarPorPlaca($placa)
            ),
        ]);
    }
}
