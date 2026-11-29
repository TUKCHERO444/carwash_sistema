<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Sitio\EquipoWeb;
use App\Models\TipoVehiculo;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class PaginaInicioController extends Controller
{
    /**
     * Muestra la página pública de inicio del sistema.
     *
     * Cada sección se enciende/apaga desde el panel de contenidos web.
     */
    public function index(): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('inicio');
        $bloques = $sitio->bloques('inicio');

        // Selección curada desde el panel; si está vacía, respaldo automático.
        $idsServicios = collect($pagina['bloques']['servicios']['datos']['seleccion'] ?? [])
            ->map(fn ($id) => (int) $id)->filter()->values();

        $servicios = $idsServicios->isNotEmpty()
            ? Servicio::web()->whereIn('id', $idsServicios)->get()->sortBy(fn (Servicio $s) => $idsServicios->search($s->id))->values()
            : Servicio::web()->take(3)->get();

        $idsProductos = collect($pagina['bloques']['productos']['datos']['seleccion'] ?? [])
            ->map(fn ($id) => (int) $id)->filter()->values();

        $productos = $idsProductos->isNotEmpty()
            ? Producto::where('activo', true)->whereIn('id', $idsProductos)->with('marca', 'categoria')->get()
                ->sortBy(fn (Producto $p) => $idsProductos->search($p->id))->values()
            : Producto::where('activo', true)->with('marca', 'categoria')->latest()->take(6)->get();

        $marcas = $sitio->marcasWeb()->take(12);
        $empresa = $sitio->empresa();

        return view('publica.inicio', compact('sitio', 'pagina', 'bloques', 'servicios', 'marcas', 'productos', 'empresa'));
    }

    /**
     * Sitemap público: solo páginas indexables y categorías con productos.
     */
    public function sitemap(): Response
    {
        $sitio = app(SitioWebService::class);

        $paginas = [
            ['slug' => 'inicio', 'url' => route('inicio')],
            ['slug' => 'servicios', 'url' => route('publica.servicios')],
            ['slug' => 'productos', 'url' => route('publica.productos')],
            ['slug' => 'marcas', 'url' => route('publica.marcas')],
            ['slug' => 'quienes-somos', 'url' => route('publica.quienes-somos')],
            ['slug' => 'cotiza', 'url' => route('publica.cotiza')],
            ['slug' => 'legal-terminos', 'url' => route('publica.terminos')],
            ['slug' => 'legal-privacidad', 'url' => route('publica.privacidad')],
            ['slug' => 'legal-reclamaciones', 'url' => route('publica.reclamaciones')],
        ];

        $urls = [];

        foreach ($paginas as $pagina) {
            if (($sitio->pagina($pagina['slug'])['seo']['robots'] ?? 'index') === 'index') {
                $urls[] = $pagina['url'];
            }
        }

        $categorias = Categoria::query()
            ->where('visible_web', true)
            ->whereHas('productos', fn (Builder $q) => $q->where('activo', true))
            ->pluck('slug');

        foreach ($categorias as $slug) {
            $urls[] = route('publica.productos.categoria', $slug);
        }

        return response()
            ->view('publica.sitemap', ['urls' => array_values(array_unique($urls))])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Muestra la página pública de servicios (servicios reales publicados).
     *
     * FUTURO: cada bloque de datos de abajo se reemplazará por una consulta
     * real a BD (categorías de servicios visibles en la web, con imagen
     * subida desde el panel). Hoy se entregan valores por defecto para
     * maquetar la página; la vista ya está preparada para recibirlos.
     */
    public function servicios(): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('servicios');
        $servicios = Servicio::web()->get();
        $empresa = $sitio->empresa();

        // Catálogo mínimo para la calculadora pública de tiempo de atención.
        $tiposVehiculo = TipoVehiculo::query()->orderBy('nombre')->get(['id', 'nombre']);

        return view('publica.servicios', compact('sitio', 'pagina', 'servicios', 'empresa', 'tiposVehiculo'));
    }

    /**
     * Muestra la página pública de productos (mosaico de categorías con
     * productos activos, ordenadas por nombre).
     *
     * Si llega `?marca={id}` se muestra el listado de productos de esa marca
     * (en todas las categorías), que es a donde llevan los logos de marcas.
     */
    public function productos(Request $request): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('productos');
        $empresa = $sitio->empresa();

        $marcaId = (int) $request->query('marca', 0);
        $marca = $marcaId > 0 ? Marca::query()->find($marcaId) : null;

        if ($marca) {
            return $this->productosPorMarca($request, $marca, $sitio, $empresa);
        }

        $categorias = Categoria::whereHas('productos', function (Builder $q) {
            $q->where('activo', true);
        })
            ->withCount(['productos as activos_count' => function (Builder $q) {
                $q->where('activo', true);
            }])
            // Productos activos ordenados con foto primero: se usan para la
            // imagen de portada del tile (mosaico), con respaldo en gradiente.
            ->with(['productos' => function (HasMany $q) {
                $q->where('activo', true)->orderByRaw('foto IS NULL');
            }])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        $categorias_productos = $categorias->map(function (Categoria $categoria) use ($sitio) {
            return [
                'slug' => $categoria->slug,
                'nombre' => $categoria->nombre,
                'descripcion' => $categoria->descripcion,
                'icono' => $categoria->icono ?: $this->iconoParaCategoria($categoria->slug),
                'imagen' => $sitio->imagen($categoria->imagen)
                    ?? optional($categoria->productos->first())?->foto_url,
            ];
        })->values()->all();

        return view('publica.productos', compact('sitio', 'pagina', 'categorias_productos', 'empresa'));
    }

    /**
     * Listado de productos activos de una marca, con los mismos filtros de la
     * vista por categoría (orden alfabético, stock y búsqueda).
     */
    protected function productosPorMarca(
        Request $request,
        Marca $marca,
        SitioWebService $sitio,
        array $empresa
    ): View {
        $letra = $request->query('letra', '');
        $stock = $request->query('stock', '');
        $q = trim((string) $request->query('q', ''));

        if (! in_array($letra, ['asc', 'desc'], true)) {
            $letra = '';
        }
        if (! in_array($stock, ['mayor', 'menor'], true)) {
            $stock = '';
        }

        $productos = Producto::query()
            ->where('activo', true)
            ->where('marca_id', $marca->id)
            ->with(['marca', 'categoria'])
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $sub) use ($q) {
                    $sub->where('productos.nombre', 'like', "%{$q}%")
                        ->orWhereHas('categoria', fn (Builder $b) => $b->where('nombre', 'like', "%{$q}%"));
                });
            })
            ->when($letra !== '', fn (Builder $query) => $query->orderBy('productos.nombre', $letra))
            ->when($stock === 'mayor', fn (Builder $query) => $query->orderBy('productos.stock', 'desc'))
            ->when($stock === 'menor', fn (Builder $query) => $query->orderBy('productos.stock', 'asc'))
            ->when($letra === '' && $stock === '', fn (Builder $query) => $query->orderBy('productos.nombre', 'asc'))
            ->paginate(20)
            ->withQueryString();

        $totalMarca = Producto::query()
            ->where('activo', true)
            ->where('marca_id', $marca->id)
            ->count();

        return view(
            'publica.productos-marca',
            [
                'sitio' => $sitio,
                'pagina' => $sitio->pagina('productos'),
                'empresa' => $empresa,
                'marca' => $marca,
                'productos' => $productos,
                'totalMarca' => $totalMarca,
                'letra' => $letra,
                'stock' => $stock,
                'q' => $q,
            ]
        );
    }

    /**
     * Búsqueda pública del navbar.
     *
     * Devuelve JSON (hasta 6 productos y 6 servicios) para el panel dinámico
     * y, sin JavaScript, la vista HTML de resultados.
     */
    public function buscar(Request $request): JsonResponse|View
    {
        $termino = trim((string) $request->query('q', ''));
        $termino = mb_substr(preg_replace('/\s+/', ' ', $termino) ?? '', 0, 80);

        $esJson = $request->expectsJson();

        if (mb_strlen($termino) < 2) {
            return $esJson
                ? response()->json(['q' => $termino, 'productos' => [], 'servicios' => []])
                : view('publica.busqueda', [
                    'termino' => $termino,
                    'productos' => collect(),
                    'servicios' => collect(),
                ]);
        }

        // LIKE seguro: neutraliza los comodines que el usuario pudiera escribir.
        $like = '%'.addcslashes($termino, '%_\\').'%';

        $productos = Producto::query()
            ->where('activo', true)
            ->where('nombre', 'like', $like)
            ->with(['categoria', 'marca'])
            ->orderBy('nombre')
            ->limit(24)
            ->get();

        $servicios = Servicio::web()
            ->where('nombre', 'like', $like)
            ->limit(24)
            ->get();

        if ($esJson) {
            return response()->json([
                'q' => $termino,
                'productos' => $productos->take(6)->map(function (Producto $producto) {
                    return [
                        'id' => $producto->id,
                        'nombre' => $producto->nombre,
                        'detalle' => $producto->marca?->nombre ?? $producto->categoria?->nombre,
                        'precio' => is_null($producto->precio_venta)
                            ? 'Consultar'
                            : 'S/ '.number_format((float) $producto->precio_venta, 2),
                        'imagen' => $this->miniaturaBusqueda($producto->fotoUrl),
                        'url' => $producto->categoria
                            ? route('publica.productos.detalle', [
                                'categoria' => $producto->categoria,
                                'producto' => $producto,
                            ])
                            : route('publica.productos'),
                        'tipo' => 'producto',
                    ];
                })->values(),
                'servicios' => $servicios->take(6)->map(function (Servicio $servicio) {
                    return [
                        'id' => $servicio->id,
                        'nombre' => $servicio->nombre,
                        'detalle' => 'Servicio',
                        'precio' => 'S/ '.number_format((float) $servicio->precio, 2),
                        'imagen' => $this->miniaturaBusqueda($servicio->imagen),
                        'url' => route('publica.servicios', ['servicio' => $servicio->id]),
                        'tipo' => 'servicio',
                    ];
                })->values(),
            ]);
        }

        return view('publica.busqueda', compact('termino', 'productos', 'servicios'));
    }

    /**
     * Miniatura cuadrada para los resultados de búsqueda.
     */
    protected function miniaturaBusqueda(?string $url): ?string
    {
        if ($url && str_starts_with($url, 'https://res.cloudinary.com/')) {
            return str_replace('/image/upload/', '/image/upload/c_fill,w_120,h_120,q_auto,f_auto/', $url);
        }

        return $url;
    }

    /**
     * Deriva el ícono del mosaico a partir del slug de la categoría.
     */
    protected function iconoParaCategoria(string $slug): string
    {
        return match (true) {
            str_contains($slug, 'aceite'),
            str_contains($slug, 'lubricante'),
            str_contains($slug, 'liquido') => 'lavado',
            str_contains($slug, 'filtro'),
            str_contains($slug, 'bateria'),
            str_contains($slug, 'electrico') => 'ceramico',
            str_contains($slug, 'freno') => 'descontaminado',
            str_contains($slug, 'neumatico') => 'limpiadores',
            str_contains($slug, 'suspension'),
            str_contains($slug, 'correa'),
            str_contains($slug, 'cadena') => 'carroceria',
            default => 'ceramico',
        };
    }

    /**
     * Muestra la página pública "¿Quiénes somos?" (misión, visión y valores).
     *
     * FUTURO: cada bloque de datos de abajo se reemplazará por contenido
     * editable desde el panel (editor de contenidos). Hoy se entregan valores
     * por defecto para maquetar la página; la vista ya está preparada para
     * recibirlos.
     */
    public function quienesSomos(): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('quienes-somos');
        $mv = $pagina['mision_vision'] ?? [];
        $valores = $pagina['valores']['items'] ?? [];

        $equipo = EquipoWeb::query()
            ->where('visible', true)
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->map(fn (EquipoWeb $persona) => [
                'nombre' => $persona->nombre,
                'rol' => $persona->rol,
                'detalle' => $persona->detalle,
                'foto' => $persona->foto,
                'icono' => $persona->icono ?: 'agua',
            ])->all();

        if ($equipo === []) {
            $equipo = SitioDefaults::equipo();
        }

        $empresa = $sitio->empresa();

        return view('publica.quienes-somos', compact('sitio', 'pagina', 'mv', 'valores', 'equipo', 'empresa'));
    }

    /**
     * Muestra la página pública de marcas con las que trabajamos.
     *
     * Se renderiza la curaduría del panel cuando existe; si está vacía,
     * todas las marcas ordenadas por nombre.
     */
    public function marcas(): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('marcas');
        $marcas = $sitio->marcasWeb();
        $empresa = $sitio->empresa();

        return view('publica.marcas', compact('sitio', 'pagina', 'marcas', 'empresa'));
    }

    /**
     * Página legal: términos y condiciones del sitio y de la compra/venta.
     */
    public function terminos(): View
    {
        return $this->paginaLegal('legal-terminos', 'publica.legal.terminos');
    }

    /**
     * Página legal: privacidad, datos personales y cookies.
     */
    public function privacidad(): View
    {
        return $this->paginaLegal('legal-privacidad', 'publica.legal.privacidad');
    }

    /**
     * Página legal: libro de reclamaciones y canales para registrar uno.
     */
    public function reclamaciones(): View
    {
        return $this->paginaLegal('legal-reclamaciones', 'publica.legal.reclamaciones');
    }

    private function paginaLegal(string $slug, string $vista): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina($slug);
        $empresa = $sitio->empresa();

        return view($vista, compact('sitio', 'pagina', 'empresa'));
    }

    /**
     * Muestra la página pública "Cotiza con nosotros" (formulario de contacto).
     *
     * El tema de referencia es una página con header centrado (título +
     * descripción) seguido de un formulario de contacto con los campos
     * nombre, celular y mensaje.
     *
     * FUTURO: guardar el mensaje en BD (MensajeContacto) o enviarlo por email
     * / WhatsApp. Hoy el formulario maqueta la interfaz (action="#").
     */
    public function cotiza(): View
    {
        $sitio = app(SitioWebService::class);
        $pagina = $sitio->pagina('cotiza');
        $empresa = $sitio->empresa();

        return view('publica.cotiza', compact('sitio', 'pagina', 'empresa'));
    }

    /**
     * Recibe el formulario "Cuéntanos sobre tu auto" y abre WhatsApp con el
     * mensaje del cliente ya redactado. No persiste datos: el envío final lo
     * confirma el usuario dentro de WhatsApp.
     *
     * El número se configura desde `CARWASH_WHATSAPP_COTIZACION` (con
     * `CARWASH_WHATSAPP` como respaldo) en el archivo `.env`.
     */
    public function enviarCotizacion(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'celular' => ['required', 'string', 'max:20'],
            'mensaje' => ['required', 'string', 'max:2000'],
        ], [
            'nombre.required' => 'Escribe tu nombre.',
            'nombre.max' => 'El nombre no puede superar los 100 caracteres.',
            'celular.required' => 'Escribe tu celular.',
            'celular.max' => 'El celular no puede superar los 20 caracteres.',
            'mensaje.required' => 'Cuéntanos qué necesitas para tu auto.',
            'mensaje.max' => 'El mensaje no puede superar los 2000 caracteres.',
        ]);

        $numeroConfigurado = app(SitioWebService::class)->whatsapp(cotizacion: true);

        if ($numeroConfigurado === '') {
            $numeroConfigurado = trim((string) config('carwash.telefono_whatsapp'));
        }

        $numero = preg_replace('/\D+/', '', $numeroConfigurado);

        // Un número peruano válido tiene 11 dígitos (51 + 9 dígitos); se exige
        // un mínimo de 8 para no bloquear números extranjeros razonables.
        if (strlen($numero) < 8) {
            return back()
                ->withInput()
                ->with('error', 'El canal de WhatsApp no está configurado. Escríbenos desde el botón flotante.');
        }

        $lineas = [
            '*Nueva solicitud de cotización — '.app(SitioWebService::class)->empresa()['nombre'].'*',
            '',
            'Nombre: '.trim($datos['nombre']),
            'Celular: '.trim($datos['celular']),
            '',
            'Mensaje:',
            trim($datos['mensaje']),
            '',
            'Enviado desde el formulario de la web.',
        ];

        $texto = implode("\n", $lineas);

        // Una solicitud por visitante cada N horas (12 por defecto). Solo se
        // consume la cuota cuando el envío es válido y hay número configurado.
        $claveLimite = 'cotiza-whatsapp:'.sha1((string) $request->ip());
        $horasLimite = max(1, (int) config('carwash.cotiza_limite_horas', 12));

        if (RateLimiter::tooManyAttempts($claveLimite, 1)) {
            return back()
                ->withInput()
                ->with('error', 'Ya enviaste una solicitud de cotización. Podrás enviar otra en '
                    .$this->esperaHumana(RateLimiter::availableIn($claveLimite)).'.');
        }

        RateLimiter::hit($claveLimite, $horasLimite * 3600);

        return redirect()->away(
            'https://wa.me/'.$numero.'?text='.rawurlencode($texto)
        );
    }

    /**
     * Convierte los segundos restantes del límite en un texto legible
     * ("11 h 59 min", "45 min").
     */
    private function esperaHumana(int $segundos): string
    {
        $totalMinutos = max(1, (int) ceil($segundos / 60));
        $horas = intdiv($totalMinutos, 60);
        $minutos = $totalMinutos % 60;

        if ($horas > 0) {
            return $horas.' h'.($minutos > 0 ? ' '.$minutos.' min' : '');
        }

        return $minutos.' min';
    }

    /**
     * Muestra los productos reales de una categoría (vista filtrada).
     *
     * Enlaza la gestión de inventario con la web: cada categoría del panel
     * que tenga al menos un producto activo se publica en el dropdown del
     * navbar. Esta vista replica el "collection" del tema de referencia
     * (breadcrumb, h1, contador y grid de cards de producto con estado de
     * stock).
     *
     * Soporta filtros que actúan en conjunto o por separado:
     *   - letra=asc|desc      : orden alfabético A→Z / Z→A
     *   - stock=mayor|menor   : orden por cantidad disponible en stock
     *   - q=texto              : búsqueda dinámica por nombre, categoría o marca
     * La paginación es de 20 productos y conserva los filtros activos.
     */
    public function productosCategoria(Categoria $categoria, Request $request): View
    {
        $letra = $request->query('letra', '');
        $stock = $request->query('stock', '');
        $q = trim((string) $request->query('q', ''));

        if (! in_array($letra, ['asc', 'desc'], true)) {
            $letra = '';
        }
        if (! in_array($stock, ['mayor', 'menor'], true)) {
            $stock = '';
        }

        $productos = $categoria->productos()
            ->where('activo', true)
            ->with('marca')
            ->when($q !== '', function (Builder $query) use ($q) {
                $query->where(function (Builder $sub) use ($q) {
                    $sub->where('productos.nombre', 'like', "%{$q}%")
                        ->orWhereHas('marca', fn (Builder $b) => $b->where('nombre', 'like', "%{$q}%"))
                        ->orWhereHas('categoria', fn (Builder $b) => $b->where('nombre', 'like', "%{$q}%"));
                });
            })
            ->when($letra !== '', fn (Builder $query) => $query->orderBy('productos.nombre', $letra))
            ->when($stock === 'mayor', fn (Builder $query) => $query->orderBy('productos.stock', 'desc'))
            ->when($stock === 'menor', fn (Builder $query) => $query->orderBy('productos.stock', 'asc'))
            ->when($letra === '' && $stock === '', fn (Builder $query) => $query->orderBy('productos.nombre', 'asc'))
            ->paginate(20)
            ->withQueryString();

        $totalCategoria = $categoria->productos()->where('activo', true)->count();

        $sitio = app(SitioWebService::class);
        $empresa = $sitio->empresa();

        return view('publica.productos-categoria', [
            'sitio' => $sitio,
            'pagina' => $sitio->pagina('productos'),
            'categoria' => $categoria,
            'productos' => $productos,
            'totalCategoria' => $totalCategoria,
            'letra' => $letra,
            'stock' => $stock,
            'q' => $q,
            'empresa' => $empresa,
        ]);
    }

    /**
     * Muestra la página pública de detalle de un producto de una categoría.
     *
     * Replica el "product page" del tema de referencia: galería (imagen),
     * breadcrumb, marca, título, descripción, precio, stock disponible y
     * botón para agregar al carrito. Solo se publica un producto activo
     * dentro de su propia categoría.
     */
    public function productoDetalle(Categoria $categoria, Producto $producto): View
    {
        abort_unless($producto->activo && $producto->categoria_id === $categoria->id, 404);

        $producto->load('marca');

        $relacionados = $categoria->productos()
            ->where('activo', true)
            ->whereKeyNot($producto->id)
            ->with('marca')
            ->orderBy('nombre')
            ->limit(4)
            ->get();

        // El carrito no reserva stock, pero el tope de "agregar" sí descuenta
        // lo que el cliente ya tiene en su carrito para no ofrecer una
        // cantidad que el servidor rechazará.
        $stockDisponible = max(0, (int) $producto->stock);
        $enCarrito = (int) (auth()->user()?->carrito?->items()
            ->where('producto_id', $producto->id)
            ->sum('cantidad') ?? 0);
        $disponibleParaAgregar = max(0, $stockDisponible - $enCarrito);

        $empresa = app(SitioWebService::class)->empresa();

        return view('publica.producto-detalle', compact(
            'categoria',
            'producto',
            'relacionados',
            'empresa',
            'stockDisponible',
            'enCarrito',
            'disponibleParaAgregar'
        ));
    }
}
