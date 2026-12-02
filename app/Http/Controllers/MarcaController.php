<?php

namespace App\Http\Controllers;

use App\Models\Marca;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MarcaController extends Controller
{
    /**
     * Regla de validación para el archivo de foto (patrón Cloudinary).
     */
    private const FOTO_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];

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
     * Listado de marcas con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $marcas = FiltrosListado::orden(
            $this->aplicarFiltros(Marca::withCount('productos'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->paginate(10)->withQueryString();

        return view('marcas.index', compact('marcas'));
    }

    /**
     * Búsqueda AJAX de marcas; aplica los mismos filtros del listado.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $marcas = FiltrosListado::orden(
            $this->aplicarFiltros(Marca::withCount('productos'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->get();

        return response()->json([
            'success' => true,
            'total' => $marcas->count(),
            'mostrados' => $marcas->count(),
            'truncado' => false,
            'html' => view('marcas.partials.filas', compact('marcas'))->render(),
            'html_tarjetas' => view('marcas.partials.tarjetas', compact('marcas'))->render(),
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
     * Show the form for creating a new marca.
     */
    public function create(): View
    {
        return view('marcas.create');
    }

    /**
     * Store a newly created marca in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:marcas,nombre', self::SOLO_LETRAS_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'foto' => self::FOTO_RULES,
        ]);

        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $fotoUrl = $result['secure_url'];
        }

        Marca::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'foto' => $fotoUrl,
        ]);

        return redirect()->route('marcas.index')
            ->with('success', 'Marca creada correctamente.');
    }

    /**
     * Show the form for editing an existing marca.
     */
    public function edit(Marca $marca): View
    {
        return view('marcas.edit', compact('marca'));
    }

    /**
     * Update the specified marca in the database.
     */
    public function update(Request $request, Marca $marca): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:marcas,nombre,'.$marca->id, self::SOLO_LETRAS_RULE],
            'descripcion' => ['nullable', 'string', 'max:100', self::ALFANUMERICO_RULE],
            'foto' => self::FOTO_RULES,
        ]);

        $data = [
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
        ];

        if ($request->hasFile('foto')) {
            // Eliminar imagen anterior
            $this->eliminarFoto($marca);

            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $data['foto'] = $result['secure_url'];
        }
        // Si no hay imagen nueva, no se incluye 'foto' en $data → se conserva la anterior

        $marca->update($data);

        return redirect()->route('marcas.index')
            ->with('success', 'Marca actualizada correctamente.');
    }

    /**
     * Remove the specified marca from the database.
     * Rejects deletion if the marca has products assigned.
     */
    public function destroy(Marca $marca): RedirectResponse
    {
        if ($marca->productos()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('marcas.index'),
                'No se puede eliminar la marca porque tiene productos asignados.'
            );
        }

        // Eliminar imagen fuera del borrado: las operaciones de archivo no se pueden revertir.
        $this->eliminarFoto($marca);

        $marca->delete();

        return redirect()->route('marcas.index')
            ->with('success', 'Marca eliminada correctamente.');
    }

    /**
     * Elimina la foto de la marca de Cloudinary (o del disco público si es
     * una ruta local). Hace lo mismo que el patrón aplicado en ProductoController.
     */
    private function eliminarFoto(Marca $marca): void
    {
        if (! $marca->foto) {
            return;
        }

        if (str_starts_with($marca->foto, 'http')) {
            // Extraer public_id de la URL de Cloudinary
            $parts = explode('/', $marca->foto);
            $filename = end($parts);
            $publicId = pathinfo($filename, PATHINFO_FILENAME);
            try {
                Cloudinary::uploadApi()->destroy($publicId);
            } catch (\Exception $e) {
                // Opcional: loguear error si no se pudo borrar de Cloudinary
            }
        } elseif (Storage::disk('public')->exists($marca->foto)) {
            Storage::disk('public')->delete($marca->foto);
        }
    }
}
