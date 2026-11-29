<?php

namespace App\Http\Controllers\Sitio;

use App\Http\Controllers\Controller;
use App\Models\Sitio\EquipoWeb;
use App\Models\Trabajador;
use App\Services\Sitio\BloqueRegistry;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SitioWebEquipoController extends Controller
{
    /**
     * Listado y formulario del equipo visible en "Quiénes somos".
     */
    public function index(): View
    {
        $equipo = EquipoWeb::orderBy('orden')->orderBy('id')->get();

        // Solo trabajadores activos que aún no estén vinculados a la web.
        $trabajadores = Trabajador::query()
            ->where('estado', true)
            ->whereNotIn('id', $equipo->pluck('trabajador_id')->filter()->all())
            ->orderBy('apellido_paterno')
            ->orderBy('apellido_materno')
            ->orderBy('nombre')
            ->get();

        return view('sitio-web.equipo', [
            'equipo' => $equipo,
            'trabajadores' => $trabajadores,
            'iconos' => BloqueRegistry::iconos(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $datos['orden'] = (int) (EquipoWeb::max('orden') ?? 0) + 1;

        EquipoWeb::create($datos);

        return back()->with('success', 'Persona agregada al equipo de la web.');
    }

    public function update(Request $request, EquipoWeb $equipo): RedirectResponse
    {
        $equipo->update($this->validar($request, $equipo));

        return back()->with('success', 'Persona actualizada.');
    }

    public function destroy(EquipoWeb $equipo): RedirectResponse
    {
        $equipo->delete();

        return back()->with('success', 'Persona retirada del equipo de la web.');
    }

    public function reordenar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:equipo_web,id'],
        ]);

        foreach ($datos['ids'] as $posicion => $id) {
            EquipoWeb::whereKey($id)->update(['orden' => $posicion]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Validación y subida opcional de la foto.
     */
    private function validar(Request $request, ?EquipoWeb $equipo = null): array
    {
        $datos = $request->validate([
            'trabajador_id' => [
                'nullable',
                'integer',
                Rule::exists('trabajadores', 'id'),
            ],
            'nombre' => ['required_without:trabajador_id', 'nullable', 'string', 'max:80'],
            'rol' => ['required', 'string', 'max:80'],
            'detalle' => ['nullable', 'string', 'max:300'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'foto_url' => ['nullable', 'string', 'max:500'],
            'icono' => ['nullable', 'string', 'max:30'],
            'visible' => ['sometimes', 'boolean'],
        ]);

        $trabajador = null;

        if (filled($datos['trabajador_id'] ?? null)) {
            $trabajador = Trabajador::query()
                ->whereKey($datos['trabajador_id'])
                ->first();

            // Un vínculo existente puede editarse aunque el trabajador ya no
            // esté activo; para uno nuevo se exige que esté activo.
            $mismoVinculo = $equipo !== null
                && (int) $equipo->trabajador_id === (int) $trabajador?->id;

            if ($trabajador === null || (! $trabajador->estado && ! $mismoVinculo)) {
                throw ValidationException::withMessages([
                    'trabajador_id' => 'Selecciona un trabajador activo para vincularlo a la web.',
                ]);
            }

            $duplicado = EquipoWeb::query()
                ->where('trabajador_id', $trabajador->id)
                ->when($equipo !== null, fn ($query) => $query->whereKeyNot($equipo->id))
                ->exists();

            if ($duplicado) {
                throw ValidationException::withMessages([
                    'trabajador_id' => 'Ese trabajador ya forma parte del equipo de la web.',
                ]);
            }
        }

        $datos['trabajador_id'] = $trabajador?->id;
        $datos['nombre'] = trim((string) ($datos['nombre'] ?? ''));

        if ($datos['nombre'] === '' && $trabajador !== null) {
            $datos['nombre'] = $trabajador->nombre_completo;
        }

        if ($request->hasFile('foto')) {
            $resultado = Cloudinary::uploadApi()->upload(
                $request->file('foto')->getRealPath()
            );
            $datos['foto'] = $resultado['secure_url'];
        } elseif (filled($datos['foto_url'] ?? null)) {
            $datos['foto'] = $datos['foto_url'];
        } elseif ($trabajador !== null) {
            $datos['foto'] = $trabajador->foto_url;
        } else {
            $datos['foto'] = null;
        }

        unset($datos['foto_url']);

        $datos['visible'] = (bool) ($datos['visible'] ?? false);
        $datos['icono'] = array_key_exists((string) ($datos['icono'] ?? ''), BloqueRegistry::iconos())
            ? $datos['icono']
            : 'check';

        return $datos;
    }
}
