<?php

namespace App\Http\Controllers;

use App\Models\AjusteInventario;
use App\Models\Producto;
use App\Models\User;
use App\Services\AjusteInventarioService;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AjusteInventarioController extends Controller
{
    /**
     * Tipos válidos: catálogo único del modelo (incluye consumo interno).
     */
    private function tipos(): array
    {
        return AjusteInventario::TIPOS;
    }

    private const MENSAJES = [
        'tipo.required' => 'Debe seleccionar un tipo de ajuste.',
        'tipo.in' => 'El tipo de ajuste no es válido.',
        'lineas.required' => 'Debe agregar al menos un producto.',
        'lineas.min' => 'Debe agregar al menos un producto.',
        'lineas.*.producto_id.required' => 'Cada línea debe tener un producto.',
        'lineas.*.producto_id.exists' => 'Uno de los productos seleccionados no existe.',
        'lineas.*.producto_id.distinct' => 'El producto está repetido: cada producto admite una sola línea.',
        'lineas.*.cantidad.required' => 'Indique el stock final de cada producto.',
        'lineas.*.cantidad.integer' => 'El stock final debe ser un número entero.',
        'lineas.*.cantidad.min' => 'El stock final no puede ser negativo.',
        'lineas.*.cantidad.max' => 'El stock final no puede superar 99999 unidades.',
    ];

    /**
     * Listado de ajustes con filtros combinables.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $ajustes = FiltrosListado::orden(
            $this->aplicarFiltros(AjusteInventario::with('user'), $request),
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->paginate(10)->withQueryString();

        return view('ajustes.index', [
            'ajustes' => $ajustes,
            'tipos' => AjusteInventario::TIPOS,
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'productos' => Producto::orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    /**
     * Búsqueda AJAX del listado de ajustes (solo tabla).
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(AjusteInventario::with('user'), $request);
        $total = (clone $query)->count();

        $ajustes = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'recientes'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $ajustes->count(),
            'truncado' => $total > $ajustes->count(),
            'html' => view('ajustes.partials.filas', compact('ajustes'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'tipo' => ['nullable', 'string', 'max:30'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:recientes,antiguos'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $tipo = $request->string('tipo')->toString();

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('correlativo', 'like', $like)
                        ->orWhere('motivo', 'like', $like)
                        ->orWhere('observaciones', 'like', $like)
                        ->orWhereHas('productos', fn (Builder $producto) => $producto->where('nombre', 'like', $like));
                });
            })
            ->when(array_key_exists($tipo, AjusteInventario::TIPOS),
                fn (Builder $q) => $q->where('tipo', $tipo))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
            ->when($request->filled('producto_id'),
                fn (Builder $q) => $q->whereHas('productos',
                    fn (Builder $producto) => $producto->where('productos.id', $request->integer('producto_id'))));

        return FiltrosListado::rangoFechas($query, $request, 'created_at');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'recientes' => fn (Builder $q) => $q->orderByDesc('created_at')->orderByDesc('id'),
            'antiguos' => fn (Builder $q) => $q->orderBy('created_at')->orderBy('id'),
        ];
    }

    public function create(): View
    {
        $productos = Producto::where('activo', 1)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'stock', 'destino']);

        return view('ajustes.create', compact('productos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglas(), self::MENSAJES);

        if ($validated['tipo'] === 'consumo_interno') {
            $ids = collect($validated['lineas'])->pluck('producto_id')->map(fn ($id) => (int) $id);

            $invalidos = Producto::whereIn('id', $ids)
                ->get(['id', 'nombre', 'destino'])
                ->reject(fn (Producto $producto) => $producto->esConsumoInterno());

            if ($invalidos->isNotEmpty()) {
                return back()->withInput()->withErrors([
                    'lineas' => 'El consumo interno solo admite productos marcados con destino "Consumo interno". '
                        .'Producto(s) no válido(s): '.$invalidos->pluck('nombre')->implode(', ').'.',
                ]);
            }
        }

        if ($validated['tipo'] === 'consumo_interno' && trim((string) ($validated['motivo'] ?? '')) === '') {
            return back()->withInput()->withErrors([
                'motivo' => 'El motivo es obligatorio para el consumo interno.',
            ]);
        }

        try {
            $ajuste = app(AjusteInventarioService::class)->crear($validated, $request->user());

            return redirect()->route('ajustes.show', $ajuste)
                ->with('success', 'Ajuste registrado correctamente.');
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Error al registrar el ajuste: '.$e->getMessage());
        }
    }

    public function show(AjusteInventario $ajuste): View
    {
        $ajuste->load(['user', 'detalles.producto', 'movimientos']);

        // Un movimiento por producto dentro de este ajuste: se vinculan por
        // `origen_id = AJU-XXXX`, que es único por documento.
        $movimientosPorProducto = $ajuste->movimientos->keyBy('producto_id');

        return view('ajustes.show', compact('ajuste', 'movimientosPorProducto'));
    }

    /**
     * Reglas de validación.
     *
     * Todas las líneas usan el mismo campo `cantidad`, que representa el
     * **stock final** que debe quedar tras el ajuste (no una suma ni una
     * resta). El servidor calcula la diferencia contra el stock real. Por eso
     * el campo es obligatorio y no admite negativos, y el producto no puede
     * repetirse: dos líneas del mismo producto serían dos reemplazos
     * consecutivos.
     */
    private function reglas(): array
    {
        $tipos = implode(',', array_keys($this->tipos()));

        return [
            'tipo' => ['required', 'in:'.$tipos],
            'motivo' => ['nullable', 'string', 'max:500'],
            'observaciones' => ['nullable', 'string', 'max:500'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer', 'exists:productos,id', 'distinct'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:0', 'max:99999'],
        ];
    }
}
