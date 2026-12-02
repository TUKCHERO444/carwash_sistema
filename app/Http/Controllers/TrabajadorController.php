<?php

namespace App\Http\Controllers;

use App\Models\EgresoCaja;
use App\Models\Trabajador;
use App\Services\AuditService;
use App\Services\DniApiService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrabajadorController extends Controller
{
    /**
     * Regla de validación "solo letras" (admite acentos, ü y ñ;
     * espacios simples entre palabras). Rechaza números y símbolos.
     */
    private const SOLO_LETRAS_RULE = 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)*$/u';

    public function __construct(
        private DniApiService $dniApiService,
    ) {}

    /**
     * Listado de trabajadores con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $trabajadores = FiltrosListado::orden(
            $this->aplicarFiltros(Trabajador::query(), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->paginate(10)->withQueryString();

        return view('trabajadores.index', compact('trabajadores'));
    }

    /**
     * Búsqueda AJAX del listado de trabajadores.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Trabajador::query(), $request);
        $total = (clone $query)->count();

        $trabajadores = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $trabajadores->count(),
            'truncado' => $total > $trabajadores->count(),
            'html' => view('trabajadores.partials.filas', compact('trabajadores'))->render(),
            'html_tarjetas' => view('trabajadores.partials.tarjetas', compact('trabajadores'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate(array_merge([
            'estado' => ['nullable', 'in:activo,inactivo'],
            'asistencia' => ['nullable', 'in:hoy,sin_asistencia_hoy'],
            'orden' => ['nullable', 'in:nombre_asc,nombre_desc,recientes,antiguos'],
        ], FiltrosListado::reglasRango($request, 'pago_min', 'pago_max')));
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $tokens = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $hoy = today()->toDateString();

        return $query
            ->when($q !== '', function (Builder $sub) use ($like, $tokens) {
                $sub->where(function (Builder $grupo) use ($like, $tokens) {
                    $grupo->where('dni', 'like', $like)
                        ->orWhere(function (Builder $nombre) use ($tokens) {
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
            ->when($request->input('estado') === 'activo', fn (Builder $q) => $q->where('estado', true))
            ->when($request->input('estado') === 'inactivo', fn (Builder $q) => $q->where('estado', false))
            ->when($request->input('asistencia') === 'hoy',
                fn (Builder $q) => $q->whereHas('asistencias',
                    fn (Builder $asistencia) => $asistencia->whereDate('fecha', $hoy)))
            ->when($request->input('asistencia') === 'sin_asistencia_hoy',
                fn (Builder $q) => $q->whereDoesntHave('asistencias',
                    fn (Builder $asistencia) => $asistencia->whereDate('fecha', $hoy)))
            ->when($request->filled('pago_min'),
                fn (Builder $q) => $q->where('pago_diario', '>=', $request->float('pago_min')))
            ->when($request->filled('pago_max'),
                fn (Builder $q) => $q->where('pago_diario', '<=', $request->float('pago_max')));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'nombre_asc' => fn (Builder $q) => $q->orderBy('nombre')->orderBy('apellido_paterno')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('nombre')->orderByDesc('apellido_paterno')->orderByDesc('id'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
        ];
    }

    /**
     * Show the form for creating a new trabajador.
     */
    public function create(): View
    {
        return view('trabajadores.create');
    }

    /**
     * Store a newly created trabajador in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTrabajador($request);

        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $fotoUrl = $result['secure_url'];
        }

        Trabajador::create([
            'dni' => $validated['dni'],
            'nombre' => $validated['nombre'],
            'apellido_paterno' => $validated['apellido_paterno'],
            'apellido_materno' => $validated['apellido_materno'],
            'foto' => $fotoUrl,
            'estado' => $request->boolean('estado'),
            'pago_diario' => $validated['pago_diario'],
        ]);

        return redirect()->route('trabajadores.index')
            ->with('success', 'Trabajador creado correctamente.');
    }

    /**
     * Show the form for editing an existing trabajador.
     */
    public function edit(Trabajador $trabajador): View
    {
        return view('trabajadores.edit', compact('trabajador'));
    }

    /**
     * Update the specified trabajador in the database.
     */
    public function update(Request $request, Trabajador $trabajador): RedirectResponse
    {
        $validated = $this->validateTrabajador($request, $trabajador);

        $data = [
            'dni' => $validated['dni'],
            'nombre' => $validated['nombre'],
            'apellido_paterno' => $validated['apellido_paterno'],
            'apellido_materno' => $validated['apellido_materno'],
            'pago_diario' => $validated['pago_diario'],
        ];

        if ($request->hasFile('foto')) {
            // Eliminar imagen anterior
            if ($trabajador->foto) {
                if (str_starts_with($trabajador->foto, 'http')) {
                    // Extraer public_id de la URL de Cloudinary
                    $parts = explode('/', $trabajador->foto);
                    $filename = end($parts);
                    $publicId = pathinfo($filename, PATHINFO_FILENAME);
                    try {
                        Cloudinary::uploadApi()->destroy($publicId);
                    } catch (\Exception $e) {
                        // Silencioso: no bloquea el flujo si falla el borrado remoto
                    }
                } elseif (Storage::disk('public')->exists($trabajador->foto)) {
                    Storage::disk('public')->delete($trabajador->foto);
                }
            }

            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $data['foto'] = $result['secure_url'];
        }
        // Si no hay imagen nueva, no se incluye 'foto' en $data → se conserva la URL anterior

        $trabajador->update($data);

        return redirect()->route('trabajadores.index')
            ->with('success', 'Trabajador actualizado correctamente.');
    }

    /**
     * Remove the specified trabajador from the database.
     * Deletion is blocked if the trabajador has related cambioAceites, lavados,
     * asistencias o egresos de caja (planilla).
     * Deletes the Cloudinary/local image only after the relation checks.
     */
    public function destroy(Trabajador $trabajador): RedirectResponse
    {
        if ($trabajador->cambioAceites()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('trabajadores.index'),
                'No se puede eliminar el trabajador porque tiene cambios de aceite asociados.'
            );
        }

        if ($trabajador->lavados()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('trabajadores.index'),
                'No se puede eliminar el trabajador porque tiene lavados asociados.'
            );
        }

        if ($trabajador->asistencias()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('trabajadores.index'),
                'No se puede eliminar el trabajador porque tiene asistencias registradas.'
            );
        }

        if (EgresoCaja::where('trabajador_id', $trabajador->id)->exists()) {
            return EliminacionBloqueada::redirigir(
                route('trabajadores.index'),
                'No se puede eliminar el trabajador porque tiene pagos o egresos de caja asociados.'
            );
        }

        if ($trabajador->foto) {
            if (str_starts_with($trabajador->foto, 'http')) {
                $parts = explode('/', $trabajador->foto);
                $filename = end($parts);
                $publicId = pathinfo($filename, PATHINFO_FILENAME);
                try {
                    Cloudinary::uploadApi()->destroy($publicId);
                } catch (\Exception $e) {
                    // Silencioso si no se encuentra o falla
                }
            } elseif (Storage::disk('public')->exists($trabajador->foto)) {
                Storage::disk('public')->delete($trabajador->foto);
            }
        }

        $trabajador->delete();

        return redirect()->route('trabajadores.index')
            ->with('success', 'Trabajador eliminado correctamente.');
    }

    /**
     * Toggle the active status of the specified trabajador.
     */
    public function toggleStatus(Trabajador $trabajador): JsonResponse
    {
        try {
            app(AuditService::class)->anotarAccion('toggle estado');

            $trabajador->estado = ! $trabajador->estado;
            $trabajador->save();

            return response()->json([
                'success' => true,
                'estado' => (bool) $trabajador->estado,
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
     * Reglas de validación compartidas por store() y update().
     * En update(), el DNI se excluye a sí mismo de la comprobación unique.
     */
    private function validateTrabajador(Request $request, ?Trabajador $trabajador = null): array
    {
        $uniqueDni = $trabajador
            ? 'unique:trabajadores,dni,'.$trabajador->id
            : 'unique:trabajadores,dni';

        return $request->validate([
            'dni' => ['required', 'string', 'digits:8', 'regex:/^[0-9]{8}$/', $uniqueDni],
            'nombre' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_paterno' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'apellido_materno' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'estado' => ['required', 'boolean'],
            'pago_diario' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
        ], [
            'pago_diario.required' => 'El pago diario es obligatorio.',
            'pago_diario.numeric' => 'El pago diario debe ser un número.',
            'pago_diario.gt' => 'El pago diario debe ser mayor que 0.',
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

        $trabajador = Trabajador::where('dni', $request->dni)->first();

        if ($trabajador) {
            return response()->json([
                'success' => true,
                'data' => [
                    'numero' => $trabajador->dni,
                    'nombres' => $trabajador->nombre,
                    'apellido_paterno' => $trabajador->apellido_paterno,
                    'apellido_materno' => $trabajador->apellido_materno,
                    'nombre_completo' => $trabajador->nombre_completo,
                ],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $this->dniApiService->buscarPorDni($request->dni),
        ]);
    }
}
