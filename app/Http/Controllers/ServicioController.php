<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use App\Services\AuditService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ServicioController extends Controller
{
    /**
     * Regla de validación alfanumérica para el nombre (letras, números
     * y espacios; rechaza símbolos). Máximo 50 caracteres.
     */
    private const NOMBRE_RULES = [
        'required',
        'string',
        'max:50',
        'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ ]+$/u',
    ];

    /**
     * Regla de validación alfanumérica para la descripción.
     * Admite letras, números y espacios; rechaza símbolos.
     */
    private const DESCRIPCION_RULES = [
        'nullable',
        'string',
        'max:100',
        'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ ]+$/u',
    ];

    /**
     * Íconos disponibles para la tarjeta pública del servicio.
     */
    private const ICONOS = ['sparkles', 'shield', 'oil', 'layers', 'paint', 'wrench', 'droplets', 'car'];

    /**
     * Reglas de validación compartidas por store() y update().
     */
    private function reglas(): array
    {
        return [
            'nombre' => self::NOMBRE_RULES,
            'descripcion' => self::DESCRIPCION_RULES,
            'precio' => ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            'por_unidad' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'orden' => ['nullable', 'integer', 'min:0'],
            'icono' => ['nullable', 'string', Rule::in(self::ICONOS)],
            'imagen' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    /**
     * Muestra la lista paginada de servicios con filtros.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $servicios = FiltrosListado::orden(
            $this->aplicarFiltros(Servicio::query(), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->paginate(10)->withQueryString();

        return view('servicios.index', compact('servicios'));
    }

    /**
     * Búsqueda AJAX del listado de servicios.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Servicio::query(), $request);
        $total = (clone $query)->count();

        $servicios = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $servicios->count(),
            'truncado' => $total > $servicios->count(),
            'html' => view('servicios.partials.filas', compact('servicios'))->render(),
            'html_tarjetas' => view('servicios.partials.tarjetas', compact('servicios'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'activo' => ['nullable', 'in:0,1'],
            'por_unidad' => ['nullable', 'in:0,1'],
            'uso' => ['nullable', 'in:con_uso,sin_uso'],
            'orden' => ['nullable', 'in:nombre_asc,nombre_desc,precio_asc,precio_desc'],
        ], FiltrosListado::reglasRango($request, 'precio_min', 'precio_max')));
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('nombre', 'like', $like)
                        ->orWhere('descripcion', 'like', $like);
                });
            })
            ->when($request->filled('activo'),
                fn (Builder $q) => $q->where('activo', $request->boolean('activo')))
            ->when($request->filled('por_unidad'),
                fn (Builder $q) => $q->where('por_unidad', $request->boolean('por_unidad')))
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
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'nombre_asc' => fn (Builder $q) => $q->orderBy('nombre')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('nombre')->orderByDesc('id'),
            'precio_asc' => fn (Builder $q) => $q->orderBy('precio')->orderBy('id'),
            'precio_desc' => fn (Builder $q) => $q->orderByDesc('precio')->orderByDesc('id'),
        ];
    }

    /**
     * Muestra el formulario de creación.
     */
    public function create(): View
    {
        return view('servicios.create', ['iconos' => self::ICONOS]);
    }

    /**
     * Valida y persiste un nuevo servicio.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglas());

        $data = $request->only('nombre', 'descripcion', 'precio');
        $data['por_unidad'] = $request->boolean('por_unidad');
        $data['activo'] = $request->boolean('activo', true);
        $data['orden'] = (int) ($validated['orden'] ?? 0);
        $data['icono'] = $validated['icono'] ?? 'sparkles';

        if ($request->hasFile('imagen')) {
            $result = Cloudinary::uploadApi()->upload($request->file('imagen')->getRealPath());
            $data['imagen'] = $result['secure_url'];
        }

        Servicio::create($data);

        return redirect()->route('servicios.index')
            ->with('success', 'Servicio creado correctamente.');
    }

    /**
     * Muestra el formulario de edición con datos precargados.
     * Usa Route Model Binding: Servicio $servicio
     */
    public function edit(Servicio $servicio): View
    {
        return view('servicios.edit', ['servicio' => $servicio, 'iconos' => self::ICONOS]);
    }

    /**
     * Valida y actualiza un servicio existente.
     */
    public function update(Request $request, Servicio $servicio): RedirectResponse
    {
        $validated = $request->validate($this->reglas());

        $data = $request->only('nombre', 'descripcion', 'precio');
        $data['por_unidad'] = $request->boolean('por_unidad');
        $data['activo'] = $request->boolean('activo', (bool) $servicio->activo);
        $data['orden'] = (int) ($validated['orden'] ?? 0);
        $data['icono'] = $validated['icono'] ?? $servicio->icono;

        if ($request->hasFile('imagen')) {
            if ($servicio->imagen) {
                $this->destruirImagen($servicio->imagen);
            }

            $result = Cloudinary::uploadApi()->upload($request->file('imagen')->getRealPath());
            $data['imagen'] = $result['secure_url'];
        }

        $servicio->update($data);

        return redirect()->route('servicios.index')
            ->with('success', 'Servicio actualizado correctamente.');
    }

    /**
     * Alterna el estado activo de un servicio vía AJAX.
     */
    public function toggleStatus(Servicio $servicio): JsonResponse
    {
        try {
            app(AuditService::class)->anotarAccion('toggle estado');

            $servicio->activo = ! $servicio->activo;
            $servicio->save();

            return response()->json([
                'success' => true,
                'activo' => (bool) $servicio->activo,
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
     * Elimina un servicio si no tiene lavados asociados.
     * La imagen se destruye en Cloudinary solo después de confirmar que el
     * registro puede borrarse.
     */
    public function destroy(Servicio $servicio): RedirectResponse
    {
        if ($servicio->lavados()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('servicios.index'),
                'No se puede eliminar el servicio porque tiene lavados asociados.'
            );
        }

        if ($servicio->imagen) {
            $this->destruirImagen($servicio->imagen);
        }

        $servicio->delete();

        return redirect()->route('servicios.index')
            ->with('success', 'Servicio eliminado correctamente.');
    }

    /**
     * Elimina la imagen del servicio, ya sea en Cloudinary o en disco público.
     */
    private function destruirImagen(string $imagen): void
    {
        if (str_starts_with($imagen, 'http')) {
            $parts = explode('/', $imagen);
            $filename = end($parts);
            $publicId = pathinfo($filename, PATHINFO_FILENAME);
            try {
                Cloudinary::uploadApi()->destroy($publicId);
            } catch (\Exception $e) {
                // Silencioso: no bloquea el CRUD si el archivo no existe.
            }
        } elseif (Storage::disk('public')->exists($imagen)) {
            Storage::disk('public')->delete($imagen);
        }
    }
}
