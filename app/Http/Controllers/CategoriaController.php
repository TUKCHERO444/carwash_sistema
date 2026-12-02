<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CategoriaController extends Controller
{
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
     * Listado de categorías con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $categorias = FiltrosListado::orden(
            $this->aplicarFiltros(Categoria::withCount('productos'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->get();

        return view('categorias.index', compact('categorias'));
    }

    /**
     * Búsqueda AJAX de categorías; aplica los mismos filtros del listado.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $categorias = FiltrosListado::orden(
            $this->aplicarFiltros(Categoria::withCount('productos'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->get();

        return response()->json([
            'success' => true,
            'total' => $categorias->count(),
            'mostrados' => $categorias->count(),
            'truncado' => false,
            'html' => view('categorias.partials.filas', compact('categorias'))->render(),
            'html_tarjetas' => view('categorias.partials.tarjetas', compact('categorias'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'visible_web' => ['nullable', 'in:0,1'],
            'productos' => ['nullable', 'in:con_productos,sin_productos'],
            'orden' => ['nullable', 'in:nombre_asc,nombre_desc,productos_desc,productos_asc'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', fn (Builder $sub) => $sub->where('nombre', 'like', $like))
            ->when($request->filled('visible_web'),
                fn (Builder $q) => $q->where('visible_web', $request->boolean('visible_web')))
            ->when($request->input('productos') === 'con_productos',
                fn (Builder $q) => $q->has('productos'))
            ->when($request->input('productos') === 'sin_productos',
                fn (Builder $q) => $q->doesntHave('productos'));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'nombre_asc' => fn (Builder $q) => $q->orderBy('nombre'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('nombre'),
            'productos_desc' => fn (Builder $q) => $q->orderByDesc('productos_count')->orderBy('nombre'),
            'productos_asc' => fn (Builder $q) => $q->orderBy('productos_count')->orderBy('nombre'),
        ];
    }

    /**
     * Show the form for creating a new categoria.
     */
    public function create(): View
    {
        return view('categorias.create');
    }

    /**
     * Store a newly created categoria in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:categorias,nombre', self::SOLO_LETRAS_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
        ]);

        Categoria::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'contador_productos' => 0,
        ]);

        return redirect()->route('categorias.index')
            ->with('success', 'Categoría creada correctamente.');
    }

    /**
     * Show the form for editing an existing categoria.
     */
    public function edit(Categoria $categoria): View
    {
        return view('categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified categoria in the database.
     */
    public function update(Request $request, Categoria $categoria): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:categorias,nombre,'.$categoria->id, self::SOLO_LETRAS_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
        ]);

        $categoria->update([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
        ]);

        return redirect()->route('categorias.index')
            ->with('success', 'Categoría actualizada correctamente.');
    }

    /**
     * Remove the specified categoria from the database.
     * Rejects deletion if the categoria has products assigned.
     */
    public function destroy(Categoria $categoria): RedirectResponse
    {
        if ($categoria->productos()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('categorias.index'),
                'No se puede eliminar la categoría porque tiene productos asignados.'
            );
        }

        $categoria->delete();

        return redirect()->route('categorias.index')
            ->with('success', 'Categoría eliminada correctamente.');
    }
}
