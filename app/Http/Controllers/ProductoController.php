<?php

namespace App\Http\Controllers;

use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\DetalleCompra;
use App\Models\DetalleDevolucionVenta;
use App\Models\Marca;
use App\Models\Producto;
use App\Services\AuditService;
use App\Services\KardexService;
use App\Support\EliminacionBloqueada;
use App\Support\FiltrosListado;
use App\Support\Limites;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductoController extends Controller
{
    public function __construct(private KardexService $kardexService) {}

    /**
     * Regla de validación alfanumérica para la descripción.
     * Admite letras, números y espacios; rechaza símbolos.
     */
    private const DESCRIPCION_RULES = [
        'nullable',
        'string',
        'max:100',
        'regex:/^[A-Za-z0-9áéíóúÁÉÍÓÚñÑüÜ%+\-.,()\/& ]+$/u',
    ];

    /**
     * Nombre visible del producto.
     *
     * Se permite cualquier carácter imprimible salvo los metacaracteres que
     * permiten inyectar HTML/JS (`<`, `>`, comillas y backtick) y los
     * caracteres de control. El escape en el frontend sigue siendo la defensa
     * principal; esta regla evita que un payload XSS llegue a almacenarse.
     */
    private const NOMBRE_RULE = 'regex:/^[^<>"\'`\x00-\x1F\x7F]+$/u';

    private const MENSAJES = [
        'nombre.regex' => 'El nombre del producto contiene caracteres no permitidos.',
    ];

    /**
     * Reglas de precio de compra y venta.
     *
     * `precio_compra` es opcional: sin una compra registrada el costo real es
     * desconocido y se representa con 0, no con null, porque la columna es NOT NULL
     * y el reporte de inventario la usa en aritmética.
     *
     * `precio_venta` solo aplica a productos comercializables. Un producto de
     * consumo interno no se vende, así que no lleva precio de venta (se guarda
     * NULL y el listado lo muestra como "-").
     *
     * La regla de margen solo aplica cuando hay un costo conocido: con
     * `precio_compra` en 0 basta con que el precio de venta sea positivo.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array<int, string>>
     */
    private function reglasPrecio(array $data): array
    {
        $precioCompra = (float) ($data['precio_compra'] ?? 0);

        if (($data['destino'] ?? 'comercial') === 'consumo_interno') {
            return [
                'precio_compra' => ['nullable', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
                'precio_venta' => ['nullable', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2],
            ];
        }

        $precioVenta = ['required', 'numeric', 'gt:0', 'max:'.Limites::DECIMAL_10_2];

        if ($precioCompra > 0) {
            $precioVenta[] = 'gt:precio_compra';
        }

        return [
            'precio_compra' => ['nullable', 'numeric', 'min:0', 'max:'.Limites::DECIMAL_10_2],
            'precio_venta' => $precioVenta,
        ];
    }

    /**
     * Display a paginated listing of productos.
     *
     * Admite filtros combinables por categoría, estado (activo/inactivo),
     * destino y cantidad de stock. Los catálogos de los combos se leen de la
     * base de datos y del modelo para que se actualicen solos cuando cambien
     * esos datos.
     */
    public function index(Request $request): View
    {
        $productos = FiltrosListado::orden(
            $this->aplicarFiltros(Producto::with(['categoria', 'marca']), $request),
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->paginate(10)->withQueryString();

        $categorias = Categoria::orderBy('nombre')->pluck('nombre', 'id');
        $marcas = Marca::orderBy('nombre')->pluck('nombre', 'id');
        $estados = Producto::ESTADOS;
        $destinos = Producto::DESTINOS;
        $filtrosStock = Producto::FILTROS_STOCK;

        return view('productos.index', compact(
            'productos',
            'categorias',
            'marcas',
            'estados',
            'destinos',
            'filtrosStock'
        ));
    }

    /**
     * Aplica los filtros del listado sobre la consulta de productos.
     *
     * Los valores llegan por query string desde el formulario GET del listado.
     * Se ignoran los filtros vacíos o con valores desconocidos, de modo que un
     * parámetro manipulado no altere el resultado de forma inesperada.
     *
     * @param  Builder<Producto>  $query
     * @return Builder<Producto>
     */
    private function aplicarFiltros(Builder $query, Request $request): Builder
    {
        $categoriaId = $request->integer('categoria_id');
        $marcaId = $request->integer('marca_id');
        $estado = $request->string('estado')->toString();
        $destino = $request->string('destino')->toString();
        $stock = $request->string('stock')->toString();
        $foto = $request->string('foto')->toString();
        $precioIncoherente = $request->string('precio_incoherente')->toString();

        return $query
            ->when($request->filled('categoria_id') && $categoriaId > 0,
                fn (Builder $q) => $q->where('categoria_id', $categoriaId))
            ->when($request->filled('marca_id') && $marcaId > 0,
                fn (Builder $q) => $q->where('marca_id', $marcaId))
            ->when(array_key_exists($estado, Producto::ESTADOS),
                fn (Builder $q) => $q->where('activo', $estado === 'activo'))
            ->when(array_key_exists($destino, Producto::DESTINOS),
                fn (Builder $q) => $q->where('destino', $destino))
            ->when(array_key_exists($stock, Producto::FILTROS_STOCK),
                fn (Builder $q) => $q->conStock($stock))
            ->when($foto === 'con_foto',
                fn (Builder $q) => $q->whereNotNull('foto')->where('foto', '!=', ''))
            ->when($foto === 'sin_foto',
                fn (Builder $q) => $q->where(function (Builder $sub) {
                    $sub->whereNull('foto')->orWhere('foto', '');
                }))
            ->when($precioIncoherente === '1',
                fn (Builder $q) => $q->whereColumn('precio_compra', '>', 'precio_venta')
                    ->where('precio_compra', '>', 0)
                    ->whereNotNull('precio_venta')
                    ->where('precio_venta', '>', 0))
            ->when($precioIncoherente === 'coherente',
                fn (Builder $q) => $q->where(function (Builder $coherente) {
                    $coherente->whereNull('precio_venta')
                        ->orWhere('precio_venta', '<=', 0)
                        ->orWhere('precio_compra', '<=', 0)
                        ->orWhereColumn('precio_compra', '<=', 'precio_venta');
                }));
    }

    /**
     * @return array<string, callable(Builder): Builder>
     */
    private function ordenes(): array
    {
        return [
            'nombre_asc' => fn (Builder $q) => $q->orderBy('nombre')->orderBy('id'),
            'nombre_desc' => fn (Builder $q) => $q->orderByDesc('nombre')->orderByDesc('id'),
            'stock_asc' => fn (Builder $q) => $q->orderBy('stock')->orderBy('id'),
            'stock_desc' => fn (Builder $q) => $q->orderByDesc('stock')->orderByDesc('id'),
            'precio_asc' => fn (Builder $q) => $q->orderBy('precio_venta')->orderBy('id'),
            'precio_desc' => fn (Builder $q) => $q->orderByDesc('precio_venta')->orderByDesc('id'),
        ];
    }

    /**
     * Búsqueda dinámica de productos por nombre (AJAX).
     * Devuelve un JSON con los productos que coinciden con el término buscado
     * y con los filtros activos del listado.
     */
    public function buscar(Request $request): JsonResponse
    {
        $q = FiltrosListado::texto($request);
        $like = FiltrosListado::like($q);

        $query = $this->aplicarFiltros(Producto::with(['categoria', 'marca']), $request)
            ->when($q !== '', function (Builder $sub) use ($like) {
                $sub->where(function (Builder $texto) use ($like) {
                    $texto->where('nombre', 'like', $like)
                        ->orWhere('descripcion', 'like', $like);
                });
            });

        $total = (clone $query)->count();

        $productos = FiltrosListado::orden(
            $query,
            $request->input('orden'),
            $this->ordenes(),
            'nombre_asc'
        )->limit(20)->get();

        return response()->json([
            'success' => true,
            'total' => $total,
            'mostrados' => $productos->count(),
            'truncado' => $total > $productos->count(),
            'productos' => $productos->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'descripcion' => $p->descripcion,
                'categoria' => $p->categoria?->nombre ?? '—',
                'marca' => $p->marca?->nombre ?? '—',
                'destino' => Producto::etiquetaDestino($p->destino ?? 'comercial'),
                'precio_compra' => number_format($p->precio_compra, 2),
                'precio_venta' => $p->precio_venta === null ? '-' : number_format($p->precio_venta, 2),
                'precio_incoherente' => $p->precio_incoherente,
                'stock' => $p->stock,
                'inventario' => $p->inventario,
                'stock_bajo' => $p->esta_en_alerta,
                'sin_stock' => $p->estaAgotado(),
                'activo' => (bool) $p->activo,
                'foto' => $p->foto_url,
                'edit_url' => route('productos.edit', $p),
                'toggle_url' => route('productos.toggleStatus', $p),
                'stock_url' => route('productos.updateStock', $p),
                'destroy_url' => route('productos.destroy', $p),
            ]),
        ]);
    }

    /**
     * Show the form for creating a new producto.
     */
    public function create(): View
    {
        $categorias = Categoria::orderBy('nombre')->get();
        $marcas = Marca::orderBy('nombre')->get();

        return view('productos.create', compact('categorias', 'marcas'));
    }

    /**
     * Store a newly created producto in the database.
     *
     * El producto entra al catálogo con cero existencias y sin movimiento de Kardex:
     * un producto que se acaba de definir no recibió mercadería. Reponer sus
     * existencias es una operación de inventario, registrada en el Kardex.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(
            array_merge([
                'nombre' => ['required', 'string', 'max:150', self::NOMBRE_RULE],
                'descripcion' => self::DESCRIPCION_RULES,
                'activo' => ['nullable', 'boolean'],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
                'marca_id' => ['required', 'integer', 'exists:marcas,id'],
                'destino' => ['nullable', 'string', 'in:comercial,consumo_interno'],
            ], $this->reglasPrecio($request->all())),
            self::MENSAJES + [
                'precio_venta.gt' => 'El precio de venta debe ser mayor al precio de compra.',
            ]
        );

        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $fotoUrl = $result['secure_url'];
        }

        DB::transaction(function () use ($validated, $fotoUrl, $request) {
            $destino = $validated['destino'] ?? 'comercial';

            $producto = Producto::create([
                'nombre' => $validated['nombre'],
                'descripcion' => $validated['descripcion'] ?? null,
                'precio_compra' => (float) ($validated['precio_compra'] ?? 0),
                'precio_venta' => $destino === 'consumo_interno' ? null : $validated['precio_venta'],
                'stock' => 0,
                'inventario' => 0,
                'activo' => $request->boolean('activo', true),
                'foto' => $fotoUrl,
                'categoria_id' => $validated['categoria_id'],
                'marca_id' => $validated['marca_id'],
                'destino' => $destino,
                'precio_incoherente' => false,
            ]);

            Categoria::find($validated['categoria_id'])->increment('contador_productos');
        });

        return redirect()->route('productos.index')
            ->with('success', 'Producto creado correctamente.');
    }

    /**
     * Show the form for editing an existing producto.
     */
    public function edit(Producto $producto): View
    {
        $categorias = Categoria::orderBy('nombre')->get();
        $marcas = Marca::orderBy('nombre')->get();

        return view('productos.edit', compact('producto', 'categorias', 'marcas'));
    }

    /**
     * Update the specified producto in the database.
     *
     * `stock` e `inventario` quedan fuera de propósito a propósito: la existencia es el
     * resultado de las operaciones de inventario registradas por el sistema, no un dato
     * que se edite a mano. Cualquier valor recibido en esos campos se ignora.
     */
    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $validated = $request->validate(
            array_merge([
                'nombre' => ['required', 'string', 'max:150', self::NOMBRE_RULE],
                'descripcion' => self::DESCRIPCION_RULES,
                'activo' => ['nullable', 'boolean'],
                'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
                'marca_id' => ['required', 'integer', 'exists:marcas,id'],
                'destino' => ['nullable', 'string', 'in:comercial,consumo_interno'],
            ], $this->reglasPrecio($request->all())),
            self::MENSAJES + [
                'precio_venta.gt' => 'El precio de venta debe ser mayor al precio de compra.',
            ]
        );

        $destino = $validated['destino'] ?? $producto->destino ?? 'comercial';
        $esConsumoInterno = $destino === 'consumo_interno';

        $data = [
            'nombre' => $validated['nombre'],
            'descripcion' => $validated['descripcion'] ?? null,
            'precio_compra' => (float) ($validated['precio_compra'] ?? 0),
            'precio_venta' => $esConsumoInterno ? null : $validated['precio_venta'],
            'categoria_id' => $validated['categoria_id'],
            'marca_id' => $validated['marca_id'],
            'destino' => $destino,
        ];

        if ($esConsumoInterno) {
            $data['precio_incoherente'] = false;
        }

        if ($request->hasFile('foto')) {
            // Eliminar imagen anterior
            if ($producto->foto) {
                if (str_starts_with($producto->foto, 'http')) {
                    // Extraer public_id de la URL de Cloudinary
                    $parts = explode('/', $producto->foto);
                    $filename = end($parts);
                    $publicId = pathinfo($filename, PATHINFO_FILENAME);
                    try {
                        Cloudinary::uploadApi()->destroy($publicId);
                    } catch (\Exception $e) {
                        // Opcional: loguear error si no se pudo borrar de Cloudinary
                    }
                } elseif (Storage::disk('public')->exists($producto->foto)) {
                    Storage::disk('public')->delete($producto->foto);
                }
            }

            $result = Cloudinary::uploadApi()->upload($request->file('foto')->getRealPath());
            $data['foto'] = $result['secure_url'];
        }
        // Si no hay imagen nueva, no se incluye 'foto' en $data → se conserva la ruta anterior

        DB::transaction(function () use ($producto, $data, $validated) {
            $categoria_id_anterior = $producto->categoria_id;
            $categoria_id_nueva = $validated['categoria_id'];

            $producto->update($data);

            if ($categoria_id_anterior !== $categoria_id_nueva) {
                Categoria::find($categoria_id_anterior)->decrement('contador_productos');
                Categoria::find($categoria_id_nueva)->increment('contador_productos');
            }
        });

        return redirect()->route('productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Update only the stock (and inventario) of the specified producto.
     * Accepts a JSON request with `cantidad_adicional` and returns a JSON response.
     */
    public function updateStock(Request $request, Producto $producto): JsonResponse
    {
        $validated = $request->validate([
            'cantidad_adicional' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        try {
            $stockAntes = $producto->stock;
            $nuevoStock = $producto->stock + $validated['cantidad_adicional'];

            DB::transaction(function () use ($producto, $nuevoStock, $stockAntes, $validated) {
                $correlativo = $this->kardexService->siguienteCorrelativoInventario();

                app(AuditService::class)->anotarAccion('ajustar stock');

                $producto->stock = $nuevoStock;
                $producto->inventario = $nuevoStock;
                $producto->save();

                $this->kardexService->registrarEntrada(
                    $producto,
                    (int) $validated['cantidad_adicional'],
                    $stockAntes,
                    'inventario',
                    $correlativo
                );
            });

            return response()->json([
                'success' => true,
                'nuevo_stock' => $nuevoStock,
                'nuevo_inventario' => $producto->inventario,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el stock. Intente nuevamente.',
            ], 500);
        }
    }

    /**
     * Toggle the active status of the specified producto.
     */
    public function toggleStatus(Producto $producto): JsonResponse
    {
        try {
            app(AuditService::class)->anotarAccion('toggle estado');

            $producto->activo = ! $producto->activo;
            $producto->save();

            return response()->json([
                'success' => true,
                'activo' => (bool) $producto->activo,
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
     * Elimina un producto solo si no tiene registros vinculados.
     *
     * Las claves foráneas `restrict` (ventas, compras, kardex, ajustes,
     * devoluciones y carrito) impiden el borrado; se comprueban antes para
     * avisar con el modal global en lugar de mostrar la excepción de la BD.
     * La foto se elimina después de borrar el registro para no perderla si el
     * borrado falla.
     */
    public function destroy(Producto $producto): RedirectResponse
    {
        if ($this->tieneVinculos($producto)) {
            return EliminacionBloqueada::redirigir(
                route('productos.index'),
                'No se puede eliminar el producto "'.$producto->nombre.'" porque tiene ventas, compras, cambios de aceite o movimientos de inventario asociados. Puedes inactivarlo en su lugar.'
            );
        }

        DB::transaction(function () use ($producto) {
            if ($producto->categoria_id !== null) {
                Categoria::find($producto->categoria_id)?->decrement('contador_productos');
            }

            $producto->delete();
        });

        $this->eliminarFoto($producto);

        return redirect()->route('productos.index')
            ->with('success', 'Producto eliminado correctamente.');
    }

    /**
     * Indica si el producto ya participa en algún movimiento del sistema.
     */
    private function tieneVinculos(Producto $producto): bool
    {
        return $producto->ventas()->exists()
            || $producto->cambioAceites()->exists()
            || $producto->movimientos()->exists()
            || $producto->ajustes()->exists()
            || DetalleCompra::where('producto_id', $producto->id)->exists()
            || CarritoItem::where('producto_id', $producto->id)->exists()
            || DetalleDevolucionVenta::where('producto_id', $producto->id)->exists();
    }

    /**
     * Elimina la foto del producto de Cloudinary o del disco público.
     * Se ejecuta fuera de la transacción porque las operaciones de archivo no
     * se pueden revertir.
     */
    private function eliminarFoto(Producto $producto): void
    {
        if (! $producto->foto) {
            return;
        }

        if (str_starts_with($producto->foto, 'http')) {
            $parts = explode('/', $producto->foto);
            $filename = end($parts);
            $publicId = pathinfo($filename, PATHINFO_FILENAME);

            try {
                Cloudinary::uploadApi()->destroy($publicId);
            } catch (\Exception $e) {
                // Silencioso si no se encuentra o falla
            }

            return;
        }

        if (Storage::disk('public')->exists($producto->foto)) {
            Storage::disk('public')->delete($producto->foto);
        }
    }
}
