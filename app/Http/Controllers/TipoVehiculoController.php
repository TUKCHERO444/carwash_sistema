<?php

namespace App\Http\Controllers;

use App\Models\TipoVehiculo;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TipoVehiculoController extends Controller
{
    /**
     * Regla de validación alfanumérica (letras, números y espacios;
     * rechaza símbolos).
     */
    private const ALFANUMERICO_RULE = 'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ ]+$/u';

    /**
     * Listado de tipos de vehículo con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $tiposVehiculo = $this->aplicarFiltros(TipoVehiculo::query(), $request)
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('tipos-vehiculo.index', compact('tiposVehiculo'));
    }

    /**
     * Búsqueda AJAX del listado de tipos de vehículo.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(TipoVehiculo::query(), $request);
        $total = (clone $query)->count();

        $tiposVehiculo = $query->orderBy('nombre')->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $tiposVehiculo->count(),
            'truncado' => $total > $tiposVehiculo->count(),
            'html' => view('tipos-vehiculo.partials.filas', compact('tiposVehiculo'))->render(),
            'html_tarjetas' => view('tipos-vehiculo.partials.tarjetas', compact('tiposVehiculo'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'uso' => ['nullable', 'in:con_uso,sin_uso'],
        ], FiltrosListado::reglasRango($request, 'precio_min', 'precio_max')));
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', fn (Builder $sub) => $sub->where('nombre', 'like', $like))
            ->when($request->filled('precio_min'),
                fn (Builder $q) => $q->where('precio', '>=', $request->float('precio_min')))
            ->when($request->filled('precio_max'),
                fn (Builder $q) => $q->where('precio', '<=', $request->float('precio_max')))
            ->when($request->input('uso') === 'con_uso',
                fn (Builder $q) => $q->has('lavados'))
            ->when($request->input('uso') === 'sin_uso',
                fn (Builder $q) => $q->doesntHave('lavados'));
    }

    /**
     * Show the form for creating a new tipo de vehículo.
     */
    public function create(): View
    {
        return view('tipos-vehiculo.create');
    }

    /**
     * Store a newly created tipo de vehículo in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:30', self::ALFANUMERICO_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
        ]);

        TipoVehiculo::create($request->only('nombre', 'descripcion', 'precio'));

        return redirect()->route('tipos-vehiculo.index')
            ->with('success', 'Tipo de vehículo creado correctamente.');
    }

    /**
     * Show the form for editing an existing tipo de vehículo.
     */
    public function edit(TipoVehiculo $tipoVehiculo): View
    {
        return view('tipos-vehiculo.edit', compact('tipoVehiculo'));
    }

    /**
     * Update the specified tipo de vehículo in the database.
     */
    public function update(Request $request, TipoVehiculo $tipoVehiculo): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:30', self::ALFANUMERICO_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
        ]);

        $tipoVehiculo->update($request->only('nombre', 'descripcion', 'precio'));

        return redirect()->route('tipos-vehiculo.index')
            ->with('success', 'Tipo de vehículo actualizado correctamente.');
    }

    /**
     * Remove the specified tipo de vehículo from the database.
     * Blocked if the tipo tiene lavados asociados.
     */
    public function destroy(TipoVehiculo $tipoVehiculo): RedirectResponse
    {
        if ($tipoVehiculo->lavados()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('tipos-vehiculo.index'),
                'No se puede eliminar el tipo de vehículo porque tiene lavados asociados.'
            );
        }

        $tipoVehiculo->delete();

        return redirect()->route('tipos-vehiculo.index')
            ->with('success', 'Tipo de vehículo eliminado correctamente.');
    }
}
