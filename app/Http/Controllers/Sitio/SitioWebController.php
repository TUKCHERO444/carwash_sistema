<?php

namespace App\Http\Controllers\Sitio;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioMedio;
use App\Models\Sitio\SitioPagina;
use App\Services\Sitio\BloqueRegistry;
use App\Services\Sitio\PublicadorService;
use App\Services\Sitio\SitioBorradorService;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SitioWebController extends Controller
{
    public function __construct(
        private readonly SitioWebService $sitio,
        private readonly SitioBorradorService $borrador,
        private readonly PublicadorService $publicador,
    ) {}

    /**
     * Panel principal: estado del sitio, páginas y checklist de calidad.
     */
    public function index(): View
    {
        $paginas = collect(SitioDefaults::PAGINAS)->map(function (string $nombre, string $slug) {
            $modelo = SitioPagina::where('slug', $slug)->first();
            $cambios = $modelo !== null && $this->publicador->hayCambios($modelo);

            return [
                'slug' => $slug,
                'nombre' => $nombre,
                'estado' => $cambios ? 'borrador' : ($modelo?->publicado_en ? 'publicado' : 'sin_publicar'),
                'cambios' => $cambios,
                'publicado_en' => $modelo?->publicado_en,
                'version' => $modelo?->version ?? 0,
                'url' => route('sitio-web.pagina.edit', $slug),
            ];
        });

        $checklist = $this->checklist();
        $pendientes = collect($checklist)->where('ok', false)->count();

        return view('sitio-web.index', compact('paginas', 'checklist', 'pendientes'));
    }

    /**
     * Editor de una página con vista previa y bloques.
     */
    public function edit(string $pagina): View
    {
        $modelo = $this->modelo($pagina);
        $documento = $this->borrador->limpiarDocumento($pagina, $this->sitio->borrador($pagina));

        return view('sitio-web.editor', [
            'pagina' => $modelo,
            'documento' => $documento,
            'bloquesDef' => BloqueRegistry::inicio(),
            'destinos' => BloqueRegistry::destinos(),
            'iconos' => BloqueRegistry::iconos(),
            'catalogo' => $this->catalogo(),
            'previewUrl' => URL::temporarySignedRoute(
                'sitio-web.preview',
                now()->addHours(4),
                ['pagina' => $pagina]
            ),
            'historial' => $modelo->versiones()->take(8)->get(),
            'cambios' => $this->publicador->hayCambios($modelo),
        ]);
    }

    /**
     * Guarda el borrador completo enviado por el editor (autoguardado).
     */
    public function guardarBorrador(Request $request, string $pagina): JsonResponse
    {
        $valido = $request->validate([
            'documento' => ['required', 'array'],
            'updated_at' => ['nullable', 'string'],
        ]);

        $modelo = $this->modelo($pagina);

        if ($valido['updated_at'] ?? null) {
            $actual = $modelo->updated_at?->toIso8601String();

            if ($actual !== null && $actual !== $valido['updated_at']) {
                return response()->json([
                    'ok' => false,
                    'conflicto' => true,
                    'mensaje' => 'Alguien más guardó cambios. Recarga la página para continuar.',
                ], 409);
            }
        }

        $this->borrador->guardar($modelo, $valido['documento'], $request->user()?->id);
        $modelo->refresh();

        return response()->json([
            'ok' => true,
            'guardado_en' => now()->toIso8601String(),
            'updated_at' => $modelo->updated_at?->toIso8601String(),
            'cambios' => $this->publicador->hayCambios($modelo),
        ]);
    }

    /**
     * Reordena los bloques de la portada (accesibilidad por teclado).
     */
    public function reordenar(Request $request, string $pagina): JsonResponse
    {
        $valido = $request->validate([
            'claves' => ['required', 'array'],
            'claves.*' => ['string'],
        ]);

        $modelo = $this->modelo($pagina);
        $documento = $this->sitio->borrador($pagina);
        $bloques = $documento['bloques'] ?? [];
        $ordenados = [];

        foreach ($valido['claves'] as $clave) {
            if (isset($bloques[$clave]) && ! in_array($clave, $ordenados, true)) {
                $ordenados[] = $clave;
            }
        }

        foreach (array_keys($bloques) as $clave) {
            if (! in_array($clave, $ordenados, true)) {
                $ordenados[] = $clave;
            }
        }

        $documento['orden'] = $ordenados;
        $this->borrador->guardar($modelo, $documento, $request->user()?->id);

        return response()->json(['ok' => true]);
    }

    /**
     * Publica los cambios de la página.
     */
    public function publicar(Request $request, string $pagina): RedirectResponse
    {
        $modelo = $this->modelo($pagina);
        $this->publicador->publicar($modelo, $request->user()?->id);

        return redirect()
            ->route('sitio-web.pagina.edit', $pagina)
            ->with('success', 'Página publicada. Ya se ve en la web.');
    }

    /**
     * Descarta los cambios sin publicar.
     */
    public function descartar(string $pagina): RedirectResponse
    {
        $modelo = $this->modelo($pagina);
        $this->publicador->descartar($modelo);

        return redirect()
            ->route('sitio-web.pagina.edit', $pagina)
            ->with('success', 'Se descartaron los cambios sin publicar.');
    }

    /**
     * Restaura una versión como borrador.
     */
    public function restaurar(Request $request, string $pagina, int $version): RedirectResponse
    {
        $modelo = $this->modelo($pagina);
        $registro = $modelo->versiones()->where('version', $version)->firstOrFail();

        $this->publicador->restaurar($modelo, $registro, $request->user()?->id);

        return redirect()
            ->route('sitio-web.pagina.edit', $pagina)
            ->with('success', 'Versión '.$version.' restaurada como borrador. Revísala y publica.');
    }

    /**
     * Historial de versiones de una página.
     */
    public function historial(string $pagina): View
    {
        $modelo = $this->modelo($pagina);

        return view('sitio-web.historial', [
            'pagina' => $modelo,
            'versiones' => $modelo->versiones()->with('pagina')->take(30)->get(),
        ]);
    }

    /**
     * Publica todas las páginas y ajustes con cambios pendientes.
     */
    public function publicarTodo(Request $request): RedirectResponse
    {
        $publicadas = 0;

        foreach (SitioPagina::all() as $modelo) {
            if ($this->publicador->hayCambios($modelo)) {
                $this->publicador->publicar($modelo, $request->user()?->id);
                $publicadas++;
            }
        }

        foreach (SitioAjuste::all() as $ajuste) {
            if ($ajuste->borrador !== null && $ajuste->borrador !== $ajuste->valor) {
                $this->publicador->publicarAjuste($ajuste->clave, $request->user()?->id);
            }
        }

        return redirect()
            ->route('sitio-web.index')
            ->with('success', $publicadas > 0
                ? 'Se publicaron '.$publicadas.' página(s) con cambios.'
                : 'No había páginas pendientes. Los ajustes se publicaron.');
    }

    /**
     * Devuelve el texto legal base del sistema para cargarlo en el editor.
     */
    public function textoBase(string $pagina): JsonResponse
    {
        abort_unless(str_starts_with($pagina, 'legal-'), 404);

        $sitio = app(SitioWebService::class);
        $empresa = $sitio->empresa();
        $defecto = SitioDefaults::pagina($pagina);

        $vista = match ($pagina) {
            'legal-terminos' => 'publica.legal.terminos',
            'legal-privacidad' => 'publica.legal.privacidad',
            'legal-reclamaciones' => 'publica.legal.reclamaciones',
            default => null,
        };

        abort_if($vista === null, 404);

        $html = view($vista, [
            'empresa' => $empresa,
            'pagina' => $defecto,
            'sitio' => $sitio,
        ])->render();

        if (preg_match('~<article[^>]*>(.*?)</article>~s', $html, $coincidencia) !== 1) {
            return response()->json(['contenido' => '']);
        }

        $valores = [
            '{{negocio}}' => $empresa['nombre'] ?? '',
            '{{razon_social}}' => $empresa['razon_social'] ?? '',
            '{{ruc}}' => $empresa['ruc'] ?? '',
            '{{email}}' => $empresa['email'] ?? '',
            '{{telefono}}' => $empresa['telefono'] ?? '',
            '{{direccion}}' => $empresa['direccion'] ?? '',
            '{{horario}}' => $sitio->horarioTexto(),
        ];

        $contenido = $coincidencia[1];

        foreach ($valores as $variable => $valor) {
            if ($valor !== '') {
                $contenido = str_replace([e($valor), $valor], $variable, $contenido);
            }
        }

        return response()->json(['contenido' => trim($contenido)]);
    }

    /**
     * Subida de imágenes y videos a la biblioteca (Cloudinary).
     */
    public function subirMedio(Request $request): JsonResponse
    {
        $request->validate([
            'tipo' => ['nullable', 'in:logo,favicon'],
            'alt' => ['nullable', 'string', 'max:160'],
        ]);

        $tipo = $request->input('tipo');

        if ($tipo === 'logo') {
            $valido = $request->validate([
                'archivo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            ], [
                'archivo.max' => 'El logo no puede superar los 2 MB.',
                'archivo.mimes' => 'El logo debe ser PNG, JPG o WebP.',
            ]);
        } elseif ($tipo === 'favicon') {
            $valido = $request->validate([
                'archivo' => ['required', 'file', 'mimes:png', 'max:512'],
            ], [
                'archivo.max' => 'El favicon no puede superar los 512 KB.',
                'archivo.mimes' => 'El favicon debe ser un PNG.',
            ]);
        } else {
            $valido = $request->validate([
                'archivo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4', 'max:20480'],
            ]);
        }

        $archivo = $valido['archivo'];

        if ($tipo !== null) {
            $info = @getimagesize($archivo->getRealPath());

            if (! is_array($info)) {
                throw ValidationException::withMessages([
                    'archivo' => 'El archivo no es una imagen válida.',
                ]);
            }

            [$ancho, $alto] = $info;

            if ($tipo === 'logo' && ($ancho < 100 || $alto < 40 || $ancho > 4000 || $alto > 4000)) {
                throw ValidationException::withMessages([
                    'archivo' => 'El logo debe medir entre 100×40 y 4000×4000 px.',
                ]);
            }

            if ($tipo === 'favicon' && ($ancho !== $alto || $ancho < 32 || $ancho > 1024)) {
                throw ValidationException::withMessages([
                    'archivo' => 'El favicon debe ser cuadrado, entre 32×32 y 1024×1024 px.',
                ]);
            }
        }

        $esVideo = str_starts_with((string) $archivo->getMimeType(), 'video/');

        $resultado = Cloudinary::uploadApi()->upload(
            $archivo->getRealPath(),
            ['resource_type' => $esVideo ? 'video' : 'image']
        );

        $medio = SitioMedio::create([
            'disco' => 'cloudinary',
            'url' => $resultado['secure_url'],
            'public_id' => $resultado['public_id'] ?? null,
            'alt' => $valido['alt'] ?? null,
            'ancho' => $resultado['width'] ?? null,
            'alto' => $resultado['height'] ?? null,
            'mime' => $resultado['format'] ?? $archivo->getMimeType(),
            'bytes' => $resultado['bytes'] ?? $archivo->getSize(),
            'subido_por' => $request->user()?->id,
        ]);

        return response()->json([
            'ok' => true,
            'url' => $medio->url,
            'alt' => $medio->alt,
            'tipo' => $tipo ?? ($esVideo ? 'video' : 'imagen'),
        ]);
    }

    /**
     * Modelo de página (crea el registro la primera vez).
     */
    private function modelo(string $slug): SitioPagina
    {
        abort_unless(array_key_exists($slug, SitioDefaults::PAGINAS), 404);

        return SitioPagina::firstOrCreate(
            ['slug' => $slug],
            ['nombre' => SitioDefaults::PAGINAS[$slug]]
        );
    }

    /**
     * Catálogo para los selectores de servicios y productos.
     */
    private function catalogo(): array
    {
        return [
            'servicios' => Servicio::web()->get(['id', 'nombre', 'precio', 'imagen'])
                ->map(fn (Servicio $s) => [
                    'id' => $s->id,
                    'nombre' => $s->nombre,
                    'detalle' => 'S/ '.number_format((float) $s->precio, 2),
                    'imagen' => $this->sitio->imagen($s->imagen, 'c_fill,w_120,h_120,q_auto,f_auto'),
                ])->values()->all(),
            'productos' => Producto::query()
                ->where('activo', true)
                ->with('marca:id,nombre')
                ->orderBy('nombre')
                ->limit(200)
                ->get(['id', 'nombre', 'precio_venta', 'foto', 'marca_id'])
                ->map(fn (Producto $p) => [
                    'id' => $p->id,
                    'nombre' => $p->nombre,
                    'detalle' => $p->marca?->nombre ?? 'Sin marca',
                    'imagen' => $this->sitio->imagen($p->foto_url, 'c_fill,w_120,h_120,q_auto,f_auto'),
                ])->values()->all(),
        ];
    }

    /**
     * Checklist de calidad del sitio (no bloqueante).
     */
    private function checklist(): array
    {
        $empresa = $this->sitio->empresa();
        $inicio = $this->sitio->pagina('inicio');
        $hero = $inicio['bloques']['hero']['datos'] ?? [];
        $video = $inicio['bloques']['video']['datos'] ?? [];
        $seo = $inicio['seo'] ?? [];

        $youtube = $this->sitio->youtubeId($video['url'] ?? null);

        $items = [
            [
                'etiqueta' => 'Datos del negocio completos',
                'detalle' => 'Nombre, teléfono, WhatsApp, correo y dirección.',
                'ok' => filled($empresa['nombre']) && filled($empresa['telefono']) && filled($empresa['telefono_whatsapp']) && filled($empresa['email']) && filled($empresa['direccion']),
                'url' => route('sitio-web.identidad'),
            ],
            [
                'etiqueta' => 'Logo propio',
                'detalle' => 'Reemplaza el logo por defecto por el del negocio.',
                'ok' => filled($this->sitio->ajuste('identidad', 'logo')),
                'url' => route('sitio-web.identidad'),
            ],
            [
                'etiqueta' => 'Portada configurada',
                'detalle' => 'La portada tiene título y fondo.',
                'ok' => filled($hero['titulo'] ?? null) && filled($hero['fondo_url'] ?? null),
                'url' => route('sitio-web.pagina.edit', 'inicio'),
            ],
            [
                'etiqueta' => 'Al menos 3 servicios con foto',
                'detalle' => 'Mejoran la portada y la página de servicios.',
                'ok' => Servicio::web()->whereNotNull('imagen')->count() >= 3,
                'url' => route('servicios.index'),
            ],
            [
                'etiqueta' => 'Productos activos',
                'detalle' => 'El catálogo público necesita al menos un producto.',
                'ok' => Producto::where('activo', true)->exists(),
                'url' => route('productos.index'),
            ],
            [
                'etiqueta' => 'Video de "Nuestro trabajo"',
                'detalle' => 'Un enlace válido de YouTube.',
                'ok' => $youtube !== null,
                'url' => route('sitio-web.pagina.edit', 'inicio'),
            ],
            [
                'etiqueta' => 'SEO de la portada',
                'detalle' => 'Título y descripción para Google.',
                'ok' => filled($seo['titulo'] ?? null) && filled($seo['descripcion'] ?? null),
                'url' => route('sitio-web.pagina.edit', 'inicio'),
            ],
            [
                'etiqueta' => 'Legales revisados',
                'detalle' => 'Términos, privacidad y libro de reclamaciones.',
                'ok' => $this->sitio->pagina('legal-terminos')['actualizado_en'] !== null,
                'url' => route('sitio-web.pagina.edit', 'legal-terminos'),
            ],
        ];

        return $items;
    }
}
