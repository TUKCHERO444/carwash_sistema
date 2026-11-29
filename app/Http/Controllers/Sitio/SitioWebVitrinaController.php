<?php

namespace App\Http\Controllers\Sitio;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Marca;
use App\Services\Sitio\BloqueRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SitioWebVitrinaController extends Controller
{
    /**
     * Vitrina: categorías del mosaico y marcas visibles.
     */
    public function index(): View
    {
        $categorias = Categoria::query()
            ->withCount(['productos as activos_count' => fn ($q) => $q->where('activo', true)])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $marcas = Marca::query()
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return view('sitio-web.vitrina', [
            'categorias' => $categorias,
            'marcas' => $marcas,
            'iconos' => BloqueRegistry::iconos(),
        ]);
    }

    /**
     * Actualiza visibilidad, ícono, imagen u orden de una categoría.
     */
    public function categoria(Request $request, Categoria $categoria): JsonResponse
    {
        $datos = $request->validate([
            'visible_web' => ['sometimes', 'boolean'],
            'icono' => ['nullable', 'string', 'max:30'],
            'imagen' => ['nullable', 'string', 'max:500'],
            'orden' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (array_key_exists('icono', $datos) && $datos['icono'] !== null) {
            abort_unless(array_key_exists($datos['icono'], BloqueRegistry::iconos()), 422);
        }

        if (array_key_exists('imagen', $datos) && $datos['imagen'] !== null && ! str_starts_with((string) $datos['imagen'], 'http') && ! str_starts_with((string) $datos['imagen'], '/')) {
            abort(422, 'La imagen no es válida.');
        }

        $categoria->fill($datos)->save();

        return response()->json(['ok' => true, 'visible_web' => (bool) $categoria->visible_web]);
    }

    /**
     * Reordena las categorías del mosaico.
     */
    public function reordenarCategorias(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:categorias,id'],
        ]);

        foreach ($datos['ids'] as $posicion => $id) {
            Categoria::whereKey($id)->update(['orden' => $posicion]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Actualiza visibilidad u orden de una marca.
     */
    public function marca(Request $request, Marca $marca): JsonResponse
    {
        $datos = $request->validate([
            'visible_web' => ['sometimes', 'boolean'],
            'orden' => ['sometimes', 'integer', 'min:0'],
        ]);

        $marca->fill($datos)->save();

        return response()->json(['ok' => true, 'visible_web' => (bool) $marca->visible_web]);
    }

    /**
     * Reordena las marcas visibles.
     */
    public function reordenarMarcas(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:marcas,id'],
        ]);

        foreach ($datos['ids'] as $posicion => $id) {
            Marca::whereKey($id)->update(['orden' => $posicion]);
        }

        return response()->json(['ok' => true]);
    }
}
