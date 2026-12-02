<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\EgresoCaja;
use App\Models\MetodoPago;
use App\Models\Trabajador;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CajaService;
use App\Support\FiltrosListado;
use App\Support\Limites;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService
    ) {}

    /**
     * Muestra la caja general al Administrador o el panel operativo al resto.
     *
     * El resumen completo solo se calcula y se carga con `ver-resumen-caja`.
     * Los demás roles reciben únicamente estado y totales, sin detalles de
     * ingresos, métodos de pago, balance ni arqueo.
     */
    public function index(): View
    {
        $caja = $this->cajaService->getCajaActiva();
        $categoriasGasto = EgresoCaja::categoriasManuales();
        $puedeRegistrarEgreso = auth()->user()->can('registrar-egresos-caja');
        $trabajadores = ($caja && $puedeRegistrarEgreso)
            ? Trabajador::orderBy('nombre')->get(['id', 'nombre', 'apellido_paterno', 'apellido_materno'])
            : collect();

        if (auth()->user()->can('ver-resumen-caja')) {
            if ($caja) {
                $caja->load([
                    'ventas.pagos.metodoPago',
                    'cambioAceites.pagos.metodoPago',
                    'lavados' => fn ($q) => $q->where('estado', 'confirmado')->with('pagos.metodoPago'),
                    'egresos',
                ]);
            }

            $resumen = $caja ? $this->cajaService->calcularResumen($caja) : null;
            $nombresMetodos = MetodoPago::pluck('nombre', 'codigo')->all();

            return view('caja.panel', compact(
                'caja',
                'resumen',
                'categoriasGasto',
                'trabajadores',
                'nombresMetodos',
                'puedeRegistrarEgreso'
            ));
        }

        $resumen = $caja ? $this->cajaService->calcularTotales($caja) : null;

        return view('caja.panel-operativo', compact(
            'caja',
            'resumen',
            'categoriasGasto',
            'trabajadores',
            'puedeRegistrarEgreso'
        ));
    }

    /**
     * Abre una nueva caja con el monto inicial indicado.
     */
    public function abrir(Request $request): RedirectResponse
    {
        $request->validate([
            'monto_inicial' => ['required', 'numeric', 'gt:0', 'max:'.CajaService::LIMITE_MONTO_CAJA],
        ], [
            'monto_inicial.max' => 'El monto inicial no puede superar los S/ '
                .number_format(CajaService::LIMITE_MONTO_CAJA, 2).'.',
        ]);

        // Verificar si ya existe una caja abierta antes de intentar abrir
        if ($this->cajaService->getCajaActiva()) {
            return back()->with('error', 'Ya existe una caja abierta.')->withInput();
        }

        try {
            app(AuditService::class)->anotarAccion('abrir caja');

            $this->cajaService->abrirCaja(
                (float) $request->monto_inicial,
                auth()->id()
            );

            return redirect()->route('caja.index')
                ->with('success', 'Caja abierta correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Muestra la pantalla de cierre y arqueo.
     *
     * Si el usuario no tiene `ver-resumen-caja` (vendedor), la pantalla es
     * ciega: no expone esperado, totales ni diferencia.
     */
    public function formCerrar(): View|RedirectResponse
    {
        $caja = $this->cajaService->getCajaActiva();

        if (! $caja) {
            return redirect()->route('caja.index')->with('error', 'No hay caja activa.');
        }

        $verEsperado = auth()->user()->can('ver-resumen-caja');
        $caja->loadMissing('conteoUser');

        return view('caja.cerrar', [
            'caja' => $caja,
            'verEsperado' => $verEsperado,
            'esperado' => $verEsperado ? $this->cajaService->calcularEfectivoEsperado($caja) : null,
            'esperadoPorMetodo' => $verEsperado ? $this->cajaService->calcularEsperadoPorMetodo($caja) : [],
            'conteoDeclarado' => $caja->conteo_user_id !== null ? (float) $caja->conteo_declarado : null,
            'conteoUser' => $caja->conteoUser,
            'pideObservacion' => (bool) session('caja_observacion_requerida', false),
        ]);
    }

    /**
     * Cierra la caja activa con arqueo previo obligatorio.
     *
     * El esperado lo calcula el sistema; el responsable ingresa el contado y
     * la diferencia es automática. Con diferencia se exige observación.
     *
     * El vendedor cierra en modo ciego: declara el conteo (se congela en el
     * servidor) y, si no coincide, el sistema le pide una observación sin
     * revelar montos. El administrador conserva esperado y diferencia.
     */
    public function cerrar(Request $request): RedirectResponse
    {
        $caja = $this->cajaService->getCajaActiva();

        if (! $caja) {
            return redirect()->route('caja.index')
                ->with('error', 'No hay caja activa.');
        }

        if (! auth()->user()->can('ver-resumen-caja')) {
            return $this->cerrarCiego($request, $caja);
        }

        return $this->cerrarAdministrativo($request, $caja);
    }

    /**
     * Registra la conciliación digital de una caja cerrada pendiente.
     */
    public function conciliar(Request $request, Caja $caja): RedirectResponse
    {
        $request->validate([
            'conciliacion' => ['required', 'array'],
            'conciliacion.*' => ['nullable', 'numeric', 'min:0', 'max:'.CajaService::LIMITE_MONTO_CAJA],
        ], [
            'conciliacion.required' => 'Debe registrar al menos un monto confirmado.',
        ]);

        try {
            app(AuditService::class)->anotarAccion('conciliar caja', Caja::class, $caja->id);

            $this->cajaService->conciliarCaja($caja, $request->input('conciliacion', []), auth()->id());

            return redirect()->route('caja.detalle', $caja->id)
                ->with('success', 'Conciliación registrada correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cierre ciego: el conteo se declara una sola vez y se congela.
     */
    private function cerrarCiego(Request $request, Caja $caja): RedirectResponse
    {
        if ($caja->conteo_user_id === null) {
            $request->validate([
                'efectivo_contado' => ['required', 'numeric', 'min:0', 'max:'.CajaService::LIMITE_MONTO_CAJA],
            ], [
                'efectivo_contado.max' => 'El efectivo contado no puede superar los S/ '
                    .number_format(CajaService::LIMITE_MONTO_CAJA, 2).'.',
            ]);

            try {
                app(AuditService::class)->anotarAccion('declarar conteo', Caja::class, $caja->id);

                $caja = $this->cajaService->registrarConteo(
                    $caja,
                    (float) $request->efectivo_contado,
                    auth()->id()
                );
            } catch (\Exception $e) {
                return back()->with('error', $e->getMessage())->withInput();
            }
        }

        $request->validate([
            'observacion_arqueo' => ['nullable', 'string', 'max:500'],
        ]);

        $contado = (float) $caja->conteo_declarado;
        $esperado = $this->cajaService->calcularEfectivoEsperado($caja);
        $observacion = trim((string) $request->observacion_arqueo);

        // Con diferencia se pide observación sin revelar el monto ni el sentido.
        if (round($contado - $esperado, 2) != 0.0 && $observacion === '') {
            return redirect()->route('caja.cerrar.form')
                ->with('caja_observacion_requerida', true);
        }

        try {
            app(AuditService::class)->anotarAccion('cerrar caja', Caja::class, $caja->id);

            $this->cajaService->cerrarConArqueo(
                $caja,
                null,
                $observacion === '' ? null : $observacion,
                auth()->id()
            );
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('caja.index')->with('success', 'Caja cerrada correctamente.');
    }

    /**
     * Cierre del administrador: esperado visible, diferencia en vivo y
     * conciliación digital opcional.
     */
    private function cerrarAdministrativo(Request $request, Caja $caja): RedirectResponse
    {
        $request->validate([
            'efectivo_contado' => ['required', 'numeric', 'min:0', 'max:'.CajaService::LIMITE_MONTO_CAJA],
            'observacion_arqueo' => ['nullable', 'string', 'max:500'],
            'conciliacion' => ['nullable', 'array'],
            'conciliacion.*' => ['nullable', 'numeric', 'min:0', 'max:'.CajaService::LIMITE_MONTO_CAJA],
        ], [
            'efectivo_contado.max' => 'El efectivo contado no puede superar los S/ '
                .number_format(CajaService::LIMITE_MONTO_CAJA, 2).'.',
        ]);

        $contado = round((float) $request->efectivo_contado, 2);
        $esperado = $this->cajaService->calcularEfectivoEsperado($caja);
        $observacion = trim((string) $request->observacion_arqueo);

        if (round($contado - $esperado, 2) != 0.0 && $observacion === '') {
            return back()
                ->withErrors(['observacion_arqueo' => 'Debe registrar una observación cuando existe diferencia en el arqueo.'])
                ->withInput();
        }

        try {
            app(AuditService::class)->anotarAccion('cerrar caja', Caja::class, $caja->id);

            $caja = $this->cajaService->cerrarConArqueo(
                $caja,
                $contado,
                $observacion === '' ? null : $observacion,
                auth()->id(),
                $request->input('conciliacion', [])
            );

            $mensaje = 'Caja cerrada correctamente.';
            if ((float) $caja->diferencia > 0) {
                $mensaje .= ' Sobrante de S/ '.number_format($caja->diferencia, 2).'.';
            } elseif ((float) $caja->diferencia < 0) {
                $mensaje .= ' Faltante de S/ '.number_format(abs((float) $caja->diferencia), 2).'.';
            }

            return redirect()->route('caja.index')->with('success', $mensaje);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Registra un egreso manual clasificado en la caja activa.
     *
     * La categoría es obligatoria y solo admite el catálogo manual (se
     * excluye compra_abastecimiento, reservada al flujo de Compras, para no
     * duplicar operaciones de mercadería). No toca inventario ni Kardex.
     */
    public function registrarEgreso(Request $request): RedirectResponse
    {
        $request->validate([
            'monto' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'descripcion' => ['required', 'string', 'max:500'],
            'tipo_pago' => ['required', 'in:efectivo,yape'],
            'categoria' => ['required', 'string', 'in:'.implode(',', array_keys(EgresoCaja::categoriasManuales()))],
            'trabajador_id' => ['nullable', 'integer', 'exists:trabajadores,id', 'required_if:categoria,pago_trabajador'],
        ], [
            'trabajador_id.required_if' => 'Seleccione el trabajador que recibe el pago.',
        ]);

        $caja = $this->cajaService->getCajaActiva();

        if (! $caja) {
            return redirect()->route('caja.index')
                ->with('error', 'No hay caja activa.');
        }

        try {
            app(AuditService::class)->anotarAccion('registrar egreso');

            $this->cajaService->registrarEgreso($caja, [
                'monto' => $request->monto,
                'descripcion' => $request->descripcion,
                'tipo_pago' => $request->tipo_pago,
                'categoria' => $request->categoria,
                'trabajador_id' => $request->categoria === 'pago_trabajador' ? $request->trabajador_id : null,
                'user_id' => auth()->id(),
            ]);

            return redirect()->route('caja.index')
                ->with('success', 'Egreso registrado correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Muestra el historial de cajas cerradas (solo Administrador).
     */
    public function historial(Request $request): View
    {
        $this->validarFiltrosHistorial($request);

        $cajas = FiltrosListado::orden(
            $this->aplicarFiltrosHistorial(Caja::cerrada()->with('user'), $request),
            $request->input('orden'),
            $this->ordenesHistorial(),
            'cierre_desc'
        )->paginate(10)->withQueryString();

        return view('caja.historial', [
            'cajas' => $cajas,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /**
     * Búsqueda AJAX del historial de cajas cerradas.
     */
    public function buscarHistorial(Request $request): JsonResponse
    {
        $this->validarFiltrosHistorial($request);

        $query = $this->aplicarFiltrosHistorial(Caja::cerrada()->with('user'), $request);

        $total = (clone $query)->count();

        $cajas = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenesHistorial(),
            'cierre_desc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $cajas->count(),
            'truncado' => $total > $cajas->count(),
            'html' => view('caja.partials.filas-historial', compact('cajas'))->render(),
        ]);
    }

    private function validarFiltrosHistorial(Request $request): void
    {
        $request->validate(array_merge([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'diferencia' => ['nullable', 'in:cuadrada,sobrante,faltante'],
            'conciliacion' => ['nullable', 'in:pendiente,conciliada,no_aplica'],
            'orden' => ['nullable', 'in:cierre_desc,cierre_asc'],
        ], FiltrosListado::reglasRango($request, 'monto_min', 'monto_max')));
    }

    private function aplicarFiltrosHistorial(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('observacion_arqueo', 'like', $like)
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like));
                });
            })
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($request->input('diferencia') === 'cuadrada',
                fn (Builder $q) => $q->where('diferencia', 0))
            ->when($request->input('diferencia') === 'sobrante',
                fn (Builder $q) => $q->where('diferencia', '>', 0))
            ->when($request->input('diferencia') === 'faltante',
                fn (Builder $q) => $q->where('diferencia', '<', 0))
            ->when($request->filled('conciliacion'),
                fn (Builder $q) => $q->where('conciliacion_estado', $request->input('conciliacion')))
            ->when($request->filled('monto_min'),
                fn (Builder $q) => $q->where('monto_inicial', '>=', $request->float('monto_min')))
            ->when($request->filled('monto_max'),
                fn (Builder $q) => $q->where('monto_inicial', '<=', $request->float('monto_max')));

        return FiltrosListado::rangoFechas($query, $request, 'fecha_cierre');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenesHistorial(): array
    {
        return [
            'cierre_desc' => fn (Builder $q) => $q->orderByDesc('fecha_cierre')->orderByDesc('id'),
            'cierre_asc' => fn (Builder $q) => $q->orderBy('fecha_cierre')->orderBy('id'),
        ];
    }

    /**
     * Muestra el detalle de una caja cerrada (solo Administrador).
     * Usa Route Model Binding para recibir la instancia de Caja.
     */
    public function detalle(Caja $caja): View
    {
        $caja->load('user', 'arqueoUser', 'conteoUser', 'egresos.user', 'ventas.pagos.metodoPago', 'cambioAceites.pagos.metodoPago');
        $caja->load(['lavados' => fn ($q) => $q->with('pagos.metodoPago')]);
        $caja->load(['conciliaciones.metodoPago', 'conciliaciones.user']);
        $resumen = $this->cajaService->calcularResumen($caja);
        $nombresMetodos = MetodoPago::pluck('nombre', 'codigo')->all();
        $esperadoPorMetodo = $caja->conciliacion_estado === 'pendiente'
            ? $this->cajaService->calcularEsperadoPorMetodo($caja)
            : [];

        return view('caja.detalle', compact('caja', 'resumen', 'nombresMetodos', 'esperadoPorMetodo'));
    }
}
