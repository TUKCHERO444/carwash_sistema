<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use App\Services\AuditService;
use App\Services\RucApiService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    /**
     * RUC peruano: exactamente 11 dígitos numéricos, sin letras ni símbolos.
     */
    private const RUC_RULE = 'digits:11';

    /**
     * Prefijo obligatorio del RUC de proveedor. Solo se aceptan RUC de
     * persona jurídica (empresas), que en SUNAT empiezan con `20`.
     */
    private const RUC_PREFIJO = '20';

    /**
     * Razón social: letras, números, espacios y los signos habituales de una
     * denominação social (puntos, comas, paréntesis, ampersand, guiones, barras).
     */
    private const RAZON_SOCIAL_RULE = 'regex:/^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ .,&()\'"\-\/+]+$/u';

    /**
     * Dirección: letras, números, espacios y signos habituales de una dirección
     * SUNAT (puntos, comas, numeral, paréntesis, ampersand, guiones, barras).
     */
    private const DIRECCION_RULE = 'regex:~^[A-Za-z0-9ÁÉÍÓÚÜÑáéíóúüñ .,#/()&°º\'"-]+$~u';

    /**
     * Mensajes de validación en español.
     */
    private const MENSAJES = [
        'ruc.required' => 'El RUC es obligatorio.',
        'ruc.digits' => 'El RUC debe tener exactamente 11 dígitos numéricos.',
        'ruc.starts_with' => 'El RUC debe empezar con '.self::RUC_PREFIJO.'.',
        'ruc.unique' => 'Ya existe un proveedor registrado con este RUC.',
        'razon_social.required' => 'La razón social es obligatoria.',
        'razon_social.regex' => 'La razón social solo admite letras, números y signos básicos.',
        'estado.required' => 'El estado es obligatorio.',
        'estado.in' => 'El estado debe ser 1 (activo) u 0 (inactivo).',
    ];

    /**
     * Reglas de validación compartidas entre store y update.
     *
     * @param  int|null  $ignoreId  Id a ignorar en la regla unique (update).
     */
    private function reglas(?int $ignoreId = null): array
    {
        $unicidad = $ignoreId
            ? 'unique:proveedores,ruc,'.$ignoreId
            : 'unique:proveedores,ruc';

        return [
            'ruc' => ['required', 'string', self::RUC_RULE, 'starts_with:'.self::RUC_PREFIJO, $unicidad],
            'razon_social' => ['required', 'string', 'max:150', self::RAZON_SOCIAL_RULE],
            'direccion' => ['nullable', 'string', 'max:200', self::DIRECCION_RULE],
            'estado_tributario' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u'],
            'condicion' => ['nullable', 'string', 'max:100'],
            'estado' => ['required', 'size:1', 'in:0,1'],
        ];
    }

    /**
     * Listado de proveedores con filtros y búsqueda.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $proveedores = FiltrosListado::orden(
            $this->aplicarFiltros(Proveedor::query(), $request),
            $request->input('orden'),
            $this->ordenes(),
            'razon_social_asc'
        )->paginate(10)->withQueryString();

        return view('proveedores.index', compact('proveedores'));
    }

    /**
     * Búsqueda AJAX del listado de proveedores.
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(Proveedor::query(), $request);
        $total = (clone $query)->count();

        $proveedores = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'razon_social_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $proveedores->count(),
            'truncado' => $total > $proveedores->count(),
            'html' => view('proveedores.partials.filas', compact('proveedores'))->render(),
            'html_tarjetas' => view('proveedores.partials.tarjetas', compact('proveedores'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'estado' => ['nullable', 'in:0,1'],
            'con_compras' => ['nullable', 'in:con_compras,sin_compras'],
            'orden' => ['nullable', 'in:razon_social_asc,razon_social_desc,recientes,antiguos'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        return $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('ruc', 'like', $like)
                        ->orWhere('razon_social', 'like', $like)
                        ->orWhere('direccion', 'like', $like);
                });
            })
            ->when($request->filled('estado'),
                fn (Builder $q) => $q->where('estado', $request->integer('estado')))
            ->when($request->input('con_compras') === 'con_compras',
                fn (Builder $q) => $q->has('compras'))
            ->when($request->input('con_compras') === 'sin_compras',
                fn (Builder $q) => $q->doesntHave('compras'));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'razon_social_asc' => fn (Builder $q) => $q->orderBy('razon_social')->orderBy('id'),
            'razon_social_desc' => fn (Builder $q) => $q->orderByDesc('razon_social')->orderByDesc('id'),
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
        ];
    }

    /**
     * Show the form for creating a new proveedor.
     */
    public function create(): View
    {
        return view('proveedores.create');
    }

    /**
     * Store a newly created proveedor in the database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglas(), self::MENSAJES);

        Proveedor::create([
            'ruc' => $validated['ruc'],
            'razon_social' => $validated['razon_social'],
            'direccion' => $validated['direccion'] ?? null,
            'estado_tributario' => $validated['estado_tributario'] ?? null,
            'condicion' => $validated['condicion'] ?? null,
            'estado' => $validated['estado'],
        ]);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor creado correctamente.');
    }

    /**
     * Show the form for editing an existing proveedor.
     */
    public function edit(Proveedor $proveedor): View
    {
        return view('proveedores.edit', compact('proveedor'));
    }

    /**
     * Update the specified proveedor in the database.
     */
    public function update(Request $request, Proveedor $proveedor): RedirectResponse
    {
        $validated = $request->validate($this->reglas($proveedor->id), self::MENSAJES);

        $proveedor->update([
            'ruc' => $validated['ruc'],
            'razon_social' => $validated['razon_social'],
            'direccion' => $validated['direccion'] ?? null,
            'estado_tributario' => $validated['estado_tributario'] ?? null,
            'condicion' => $validated['condicion'] ?? null,
            'estado' => $validated['estado'],
        ]);

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor actualizado correctamente.');
    }

    /**
     * Consulta los datos de una empresa por RUC en api.json.pe.
     *
     * Es resiliente: si la API no está configurada o falla, devuelve
     * success=true con data vacío para que el formulario siga funcionando
     * y el usuario pueda completar los datos manualmente.
     */
    public function consultarRuc(Request $request, RucApiService $rucApiService): JsonResponse
    {
        $request->validate([
            'ruc' => ['required', 'string', 'digits:11'],
        ], [
            'ruc.required' => 'Ingrese el RUC a consultar.',
            'ruc.digits' => 'El RUC debe tener exactamente 11 dígitos.',
        ]);

        return response()->json([
            'success' => true,
            'data' => $rucApiService->buscarPorRuc($request->string('ruc')->toString()),
        ]);
    }

    /**
     * Alterna el estado activo/inactivo de un proveedor vía AJAX.
     *
     * Se mantiene la columna histórica `estado` (char 1), usada por compras y
     * reportes; el JSON expone `activo` para reutilizar el toggle compartido.
     */
    public function toggleStatus(Proveedor $proveedor): JsonResponse
    {
        try {
            app(AuditService::class)->anotarAccion('toggle estado');

            $proveedor->estado = $proveedor->estado === 1 ? 0 : 1;
            $proveedor->save();

            return response()->json([
                'success' => true,
                'activo' => $proveedor->estado === 1,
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
     * Remove the specified proveedor from the database.
     *
     * Una compra registrada mantiene el vínculo con el proveedor (FK
     * `restrict`): se bloquea el borrado con el aviso global.
     */
    public function destroy(Proveedor $proveedor): RedirectResponse
    {
        if ($proveedor->compras()->exists()) {
            return EliminacionBloqueada::redirigir(
                route('proveedores.index'),
                'No se puede eliminar el proveedor porque tiene compras registradas. Puedes desactivarlo en su lugar.'
            );
        }

        $proveedor->delete();

        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor eliminado correctamente.');
    }
}
