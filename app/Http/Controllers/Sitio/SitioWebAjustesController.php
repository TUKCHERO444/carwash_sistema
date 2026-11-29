<?php

namespace App\Http\Controllers\Sitio;

use App\Http\Controllers\Controller;
use App\Models\Sitio\SitioAjuste;
use App\Services\Sitio\BloqueRegistry;
use App\Services\Sitio\PublicadorService;
use App\Services\Sitio\SanitizadorContenido;
use App\Services\Sitio\SitioDefaults;
use App\Services\Sitio\SitioWebService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SitioWebAjustesController extends Controller
{
    public const GRUPOS = ['identidad', 'contacto', 'horario', 'navegacion', 'pie', 'seo'];

    public function __construct(
        private readonly SitioWebService $sitio,
        private readonly SanitizadorContenido $sanitizador,
        private readonly PublicadorService $publicador,
    ) {}

    /**
     * Identidad, contacto y horario del negocio.
     */
    public function identidad(): View
    {
        return view('sitio-web.ajustes-identidad', [
            'ajustes' => $this->sitio->ajustesPanel(),
            'dias' => [
                'lunes' => 'Lunes', 'martes' => 'Martes', 'miercoles' => 'Miércoles',
                'jueves' => 'Jueves', 'viernes' => 'Viernes', 'sabado' => 'Sábado', 'domingo' => 'Domingo',
            ],
        ]);
    }

    /**
     * Navegación, pie de página y SEO global.
     */
    public function navegacion(): View
    {
        $ajustes = $this->sitio->ajustesPanel();
        $ajustes['pie']['columnas'] = $this->sitio->columnasPieEditables(true);

        return view('sitio-web.ajustes-navegacion', [
            'ajustes' => $ajustes,
            'destinos' => BloqueRegistry::destinosEditables(),
            'enlacesLegales' => SitioDefaults::enlacesLegales(),
        ]);
    }

    /**
     * Guarda el borrador de un grupo de ajustes.
     */
    public function guardar(Request $request, string $grupo): RedirectResponse
    {
        abort_unless(in_array($grupo, self::GRUPOS, true), 404);

        $datos = (array) $request->input('datos', []);
        $limpio = $this->limpiar($grupo, $datos);

        SitioAjuste::updateOrCreate(
            ['clave' => $grupo],
            ['borrador' => $limpio]
        );

        if ($request->input('accion') === 'publicar' && ! $request->user()?->can('publicar-sitio-web')) {
            return back()->with('error', 'Puedes guardar el borrador, pero no tienes permiso para publicar.');
        }

        if ($request->input('accion') === 'publicar') {
            $this->publicador->publicarAjuste($grupo, $request->user()?->id);

            return back()->with('success', 'Ajustes publicados en la web.');
        }

        return back()->with('success', 'Cambios guardados como borrador. Pulsa "Publicar" para aplicarlos a la web.');
    }

    /**
     * Publica el borrador de un grupo.
     */
    public function publicar(Request $request, string $grupo): RedirectResponse
    {
        abort_unless(in_array($grupo, self::GRUPOS, true), 404);

        $this->publicador->publicarAjuste($grupo, $request->user()?->id);

        return back()->with('success', 'Ajustes publicados en la web.');
    }

    /**
     * Limpieza por grupo (sin datos desconocidos).
     */
    private function limpiar(string $grupo, array $datos): array
    {
        return match ($grupo) {
            'identidad' => [
                'nombre' => $this->sanitizador->texto($datos['nombre'] ?? '', 80),
                'razon_social' => $this->sanitizador->texto($datos['razon_social'] ?? '', 120),
                'ruc' => $this->sanitizador->texto($datos['ruc'] ?? '', 20),
                'tagline' => $this->sanitizador->texto($datos['tagline'] ?? '', 60),
                'logo' => $this->sanitizador->url($datos['logo'] ?? null),
                'favicon' => $this->sanitizador->url($datos['favicon'] ?? null),
                'redes' => $this->limpiarRedes($datos['redes'] ?? []),
            ],
            'contacto' => [
                'telefono' => $this->sanitizador->texto($datos['telefono'] ?? '', 30),
                'whatsapp' => $this->sanitizador->texto($datos['whatsapp'] ?? '', 30),
                'whatsapp_cotizacion' => $this->sanitizador->texto($datos['whatsapp_cotizacion'] ?? '', 30),
                'email' => filter_var($datos['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: '',
                'direccion' => $this->sanitizador->texto($datos['direccion'] ?? '', 160),
                'mapa' => $this->sanitizador->url($datos['mapa'] ?? null),
                'mensaje_whatsapp' => $this->sanitizador->texto($datos['mensaje_whatsapp'] ?? '', 300),
                'mensaje_cotizacion' => $this->sanitizador->texto($datos['mensaje_cotizacion'] ?? '', 300),
            ],
            'horario' => [
                'texto' => $this->sanitizador->texto($datos['texto'] ?? '', 200),
                'dias' => $this->limpiarDias($datos['dias'] ?? []),
                'excepciones' => $this->limpiarExcepciones($datos['excepciones'] ?? []),
            ],
            'navegacion' => [
                'mostrar_categorias' => (bool) ($datos['mostrar_categorias'] ?? true),
                'enlaces' => $this->limpiarEnlaces($datos['enlaces'] ?? []),
            ],
            'pie' => [
                'frase' => $this->sanitizador->textoLargo($datos['frase'] ?? '', 400),
                'columnas' => $this->limpiarColumnas($datos['columnas'] ?? []),
            ],
            'seo' => [
                'titulo_sitio' => $this->sanitizador->texto($datos['titulo_sitio'] ?? '', 70),
                'descripcion' => $this->sanitizador->texto($datos['descripcion'] ?? '', 180),
                'imagen' => $this->sanitizador->url($datos['imagen'] ?? null),
            ],
        };
    }

    private function limpiarRedes(mixed $redes): array
    {
        $limpias = [];

        foreach ((array) $redes as $red => $url) {
            $red = preg_replace('/[^a-z]/', '', strtolower((string) $red)) ?? '';
            $url = $this->sanitizador->url(is_string($url) ? $url : null);

            if ($red !== '' && $url !== null) {
                $limpias[mb_substr($red, 0, 20)] = $url;
            }
        }

        return $limpias;
    }

    private function limpiarDias(mixed $dias): array
    {
        $limpios = [];
        $nombres = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

        foreach ($nombres as $dia) {
            $config = (array) (($dias[$dia] ?? []));
            $limpios[$dia] = [
                'abierto' => (bool) ($config['abierto'] ?? false),
                'desde' => preg_match('/^\d{2}:\d{2}$/', (string) ($config['desde'] ?? '')) ? $config['desde'] : '07:00',
                'hasta' => preg_match('/^\d{2}:\d{2}$/', (string) ($config['hasta'] ?? '')) ? $config['hasta'] : '18:00',
            ];
        }

        return $limpios;
    }

    private function limpiarExcepciones(mixed $excepciones): array
    {
        $limpias = [];

        foreach (array_slice((array) $excepciones, 0, 20) as $excepcion) {
            if (! is_array($excepcion)) {
                continue;
            }

            $fecha = $this->sanitizador->texto($excepcion['fecha'] ?? '', 10);

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) !== 1) {
                continue;
            }

            $limpias[] = [
                'fecha' => $fecha,
                'motivo' => $this->sanitizador->texto($excepcion['motivo'] ?? '', 100),
                'cerrado' => (bool) ($excepcion['cerrado'] ?? true),
            ];
        }

        return $limpias;
    }

    private function limpiarEnlaces(mixed $enlaces): array
    {
        $limpios = [];

        foreach (array_slice((array) $enlaces, 0, 10) as $enlace) {
            if (! is_array($enlace)) {
                continue;
            }

            $etiqueta = $this->sanitizador->texto($enlace['etiqueta'] ?? '', 40);
            $destino = in_array($enlace['destino'] ?? 'ruta', ['ruta', 'whatsapp', 'url', 'ancla'], true)
                ? $enlace['destino']
                : 'ruta';
            $valor = $this->sanitizador->texto(is_scalar($enlace['valor'] ?? null) ? (string) $enlace['valor'] : '', 300);

            if ($etiqueta === '' || ($valor === '' && $destino !== 'whatsapp')) {
                continue;
            }

            if ($destino === 'ruta' && ! array_key_exists($valor, BloqueRegistry::destinosEditables())) {
                continue;
            }

            if ($destino === 'url' && filter_var($valor, FILTER_VALIDATE_URL) === false) {
                continue;
            }

            $limpios[] = [
                'etiqueta' => $etiqueta,
                'destino' => $destino,
                'valor' => $valor,
                'visible' => (bool) ($enlace['visible'] ?? true),
                'submenu' => ($destino === 'ruta' && $valor === 'publica.productos')
                    ? 'categorias'
                    : null,
            ];
        }

        return $limpios;
    }

    private function limpiarColumnas(mixed $columnas): array
    {
        $limpias = [];

        foreach (array_slice((array) $columnas, 0, 3) as $columna) {
            if (! is_array($columna)) {
                continue;
            }

            $limpias[] = [
                'titulo' => $this->sanitizador->texto($columna['titulo'] ?? '', 40),
                'enlaces' => $this->limpiarEnlaces($columna['enlaces'] ?? []),
            ];
        }

        return $limpias;
    }
}
