<?php

namespace App\Http\Controllers;

use App\Models\MovimientoKardex;
use App\Models\Producto;
use App\Models\User;
use App\Services\KardexService;
use App\Support\FiltrosListado;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KardexController extends Controller
{
    /**
     * Listado paginado de movimientos de Kardex con filtros.
     */
    public function index(Request $request): View
    {
        $this->validarFiltros($request);

        $tipo = $request->string('tipo')->toString();

        $filtros = [
            'q' => FiltrosListado::texto($request),
            'producto_id' => $request->get('producto_id'),
            'tipo' => $tipo,
            'fuente' => $this->fuenteValida($request->get('fuente'), $tipo),
            'origen_id' => trim((string) $request->get('origen_id')),
            'usuario_id' => $request->get('usuario_id'),
            'desde' => $request->get('desde'),
            'hasta' => $request->get('hasta'),
            'orden' => $request->input('orden', 'fecha_desc'),
        ];

        $movimientos = FiltrosListado::orden(
            $this->aplicarFiltros(MovimientoKardex::with(['producto', 'usuario']), $request),
            $request->input('orden'),
            $this->ordenes(),
            'fecha_desc'
        )->paginate(10)->withQueryString();

        return view('kardex.index', [
            'movimientos' => $movimientos,
            'productos' => Producto::orderBy('nombre')->pluck('nombre', 'id'),
            'usuarios' => User::orderBy('name')->pluck('name', 'id'),
            'fuentes' => KardexService::fuentesParaTipo($tipo),
            'filtros' => $filtros,
        ]);
    }

    /**
     * Búsqueda AJAX del Kardex (solo tabla, sin tarjetas).
     */
    public function buscar(Request $request): JsonResponse
    {
        $this->validarFiltros($request);

        $query = $this->aplicarFiltros(MovimientoKardex::with(['producto', 'usuario']), $request);
        $total = (clone $query)->count();

        $movimientos = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'fecha_desc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $movimientos->count(),
            'truncado' => $total > $movimientos->count(),
            'html' => view('kardex.partials.filas', compact('movimientos'))->render(),
        ]);
    }

    private function validarFiltros(Request $request): void
    {
        $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'producto_id' => ['nullable', 'integer', 'min:1'],
            'tipo' => ['nullable', 'in:entrada,salida'],
            'fuente' => ['nullable', 'string', 'max:40'],
            'usuario_id' => ['nullable', 'integer', 'min:1'],
            'orden' => ['nullable', 'in:fecha_desc,fecha_asc'],
        ]);
    }

    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);
        $tipo = $request->string('tipo')->toString();
        $fuente = $this->fuenteValida($request->get('fuente'), $tipo);

        $query = $query
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('origen_id', 'like', $like)
                        ->orWhereHas('producto', fn (Builder $producto) => $producto->where('nombre', 'like', $like));
                });
            })
            ->when($request->filled('producto_id'),
                fn (Builder $q) => $q->where('producto_id', $request->integer('producto_id')))
            ->when($request->filled('tipo'),
                fn (Builder $q) => $q->where('tipo', $request->string('tipo')->toString()))
            ->when($fuente !== '',
                fn (Builder $q) => $q->where('fuente', $fuente))
            ->when($request->filled('origen_id'),
                fn (Builder $q) => $q->where('origen_id', 'like', '%'.trim((string) $request->get('origen_id')).'%'))
            ->when($request->filled('usuario_id'),
                fn (Builder $q) => $q->where('usuario_id', $request->integer('usuario_id')));

        return FiltrosListado::rangoFechas($query, $request, 'fecha_movimiento');
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'fecha_desc' => fn (Builder $q) => $q->orderByDesc('fecha_movimiento')->orderByDesc('id'),
            'fecha_asc' => fn (Builder $q) => $q->orderBy('fecha_movimiento')->orderBy('id'),
        ];
    }

    /**
     * Normaliza el filtro de fuente: una URL con una fuente desconocida o de una
     * versión anterior se trata como "sin filtro" en lugar de romper el listado.
     */
    private function fuenteValida(?string $fuente, string $tipo = ''): string
    {
        $fuente = (string) $fuente;

        if (! in_array($fuente, KardexService::fuentesValidas(), true)) {
            return '';
        }

        if ($tipo !== '') {
            $permitidas = KardexService::FUENTES_POR_TIPO[$tipo] ?? [];

            if (! in_array($fuente, $permitidas, true)) {
                return '';
            }
        }

        return $fuente;
    }

    /**
     * Histórico de movimientos filtrado por un producto con su saldo actual.
     */
    public function porProducto(Producto $producto): View
    {
        $movimientos = MovimientoKardex::with('usuario')
            ->where('producto_id', $producto->id)
            ->latest('fecha_movimiento')
            ->paginate(10);

        return view('kardex.por-producto', compact('producto', 'movimientos'));
    }
}
