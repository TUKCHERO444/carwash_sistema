<?php

namespace App\Http\Controllers;

use App\Models\MetodoPago;
use App\Services\AuditService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MetodoPagoController extends Controller
{
    /**
     * Listado de métodos de pago con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $metodosPago = $this->aplicarFiltros(MetodoPago::query(), $request)
            ->orderBy('orden')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return view('metodos-pago.index', compact('metodosPago'));
    }

    /**
     * Búsqueda AJAX del listado de métodos de pago.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(MetodoPago::query(), $request);
        $total = (clone $query)->count();

        $metodosPago = $query->orderBy('orden')->orderBy('id')->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $metodosPago->count(),
            'truncado' => $total > $metodosPago->count(),
            'html' => view('metodos-pago.partials.filas', compact('metodosPago'))->render(),
            'html_tarjetas' => view('metodos-pago.partials.tarjetas', compact('metodosPago'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'activo' => ['nullable', 'in:0,1'],
            'es_efectivo' => ['nullable', 'in:0,1'],
            'uso' => ['nullable', 'in:con_uso,sin_uso'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('nombre', 'like', $like)
                        ->orWhere('codigo', 'like', $like);
                });
            })
            ->when($request->filled('activo'),
                fn (Builder $q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->filled('es_efectivo'),
                fn (Builder $q) => $q->where('es_efectivo', $request->boolean('es_efectivo')))
            ->when($request->input('uso') === 'con_uso',
                fn (Builder $q) => $q->has('pagos'))
            ->when($request->input('uso') === 'sin_uso',
                fn (Builder $q) => $q->doesntHave('pagos'));
    }

    /**
     * Show the form for creating a new método de pago.
     */
    public function create(): View
    {
        return view('metodos-pago.create');
    }

    /**
     * Store a newly created método de pago in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', 'unique:metodos_pago,codigo'],
            'nombre' => ['required', 'string', 'max:50'],
            'activo' => ['nullable', 'boolean'],
            'es_efectivo' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($request) {
            $metodo = MetodoPago::create([
                'codigo' => MetodoPago::normalizarCodigo($request->codigo),
                'nombre' => $request->nombre,
                'activo' => $request->boolean('activo'),
                'es_efectivo' => $request->boolean('es_efectivo'),
                'orden' => $request->input('orden', 0),
            ]);

            if ($metodo->es_efectivo) {
                MetodoPago::where('id', '!=', $metodo->id)->update(['es_efectivo' => false]);
            }
        });

        return redirect()->route('metodos-pago.index')
            ->with('success', 'Método de pago creado correctamente.');
    }

    /**
     * Show the form for editing an existing método de pago.
     */
    public function edit(MetodoPago $metodoPago): View
    {
        return view('metodos-pago.edit', compact('metodoPago'));
    }

    /**
     * Update the specified método de pago in the database.
     */
    public function update(Request $request, MetodoPago $metodoPago): RedirectResponse
    {
        $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/', Rule::unique('metodos_pago', 'codigo')->ignore($metodoPago->id)],
            'nombre' => ['required', 'string', 'max:50'],
            'activo' => ['nullable', 'boolean'],
            'es_efectivo' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($request, $metodoPago) {
            $metodoPago->update([
                'codigo' => MetodoPago::normalizarCodigo($request->codigo),
                'nombre' => $request->nombre,
                'activo' => $request->boolean('activo'),
                'es_efectivo' => $request->boolean('es_efectivo'),
                'orden' => $request->input('orden', 0),
            ]);

            if ($metodoPago->es_efectivo) {
                MetodoPago::where('id', '!=', $metodoPago->id)->update(['es_efectivo' => false]);
            }
        });

        return redirect()->route('metodos-pago.index')
            ->with('success', 'Método de pago actualizado correctamente.');
    }

    /**
     * Alterna el estado activo de un método de pago vía AJAX.
     */
    public function toggleStatus(MetodoPago $metodoPago): JsonResponse
    {
        try {
            app(AuditService::class)->anotarAccion('toggle estado');

            $metodoPago->activo = ! $metodoPago->activo;
            $metodoPago->save();

            return response()->json([
                'success' => true,
                'activo' => (bool) $metodoPago->activo,
                'message' => 'Estado actualizado correctamente.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el estado.',
            ], 500);
        }
    }

    /**
     * Remove the specified método de pago from the database.
     * Blocked if the método has associated pagos.
     */
    public function destroy(MetodoPago $metodoPago): RedirectResponse
    {
        if ($metodoPago->pagos()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('metodos-pago.index'),
                'No se puede eliminar el método de pago porque tiene pagos asociados. Desactívelo en su lugar.'
            );
        }

        if ($metodoPago->conciliaciones()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('metodos-pago.index'),
                'No se puede eliminar el método de pago porque tiene conciliaciones de caja asociadas. Desactívelo en su lugar.'
            );
        }

        $metodoPago->delete();

        return redirect()->route('metodos-pago.index')
            ->with('success', 'Método de pago eliminado correctamente.');
    }
}
