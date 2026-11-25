<?php

namespace App\Http\Controllers;

use App\Models\AjusteInventario;
use App\Models\Producto;
use App\Services\AjusteInventarioService;
use Illuminate\Contracts\View\View;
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
     * Listado de ajustes con filtros por tipo y fecha.
     */
    public function index(Request $request): View
    {
        $ajustes = AjusteInventario::query()
            ->with('user')
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('ajustes.index', compact('ajustes'));
    }

    public function create(): View
    {
        $productos = Producto::where('activo', 1)->orderBy('nombre')->get(['id', 'nombre', 'stock']);

        return view('ajustes.create', compact('productos'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->reglas(), self::MENSAJES);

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
