<?php

namespace App\Services\Sitio;

use App\Models\Marca;
use App\Models\Sitio\SitioAjuste;
use App\Models\Sitio\SitioPagina;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Lectura del sitio publicado (y del borrador en modo vista previa).
 *
 * - Los documentos se cachean por página y versión; publicar invalida la
 *   versión anterior.
 * - Si una página no tiene documento, se usan los defaults, que son espejo
 *   del sitio actual: la web nunca deja de funcionar.
 */
class SitioWebService
{
    /** @var array<string, SitioPagina|null> */
    private array $paginas = [];

    private ?array $ajustes = null;

    private bool $preview = false;

    /**
     * Activa la lectura de borradores (vista previa del panel).
     */
    public function activarPreview(bool $activo = true): void
    {
        $this->preview = $activo;
    }

    public function enPreview(): bool
    {
        return $this->preview;
    }

    /**
     * Documento de una página, ya mezclado con los defaults.
     */
    public function pagina(string $slug): array
    {
        $defecto = SitioDefaults::pagina($slug);
        $modelo = $this->modelo($slug);

        if ($modelo === null) {
            return $defecto;
        }

        if ($this->preview) {
            return $this->mezclar($defecto, $modelo->borrador ?? $modelo->publicado ?? []);
        }

        $version = (int) $modelo->version;

        return Cache::remember(
            "sitio:{$slug}:v{$version}",
            now()->addDays(7),
            fn () => $this->mezclar($defecto, $modelo->publicado ?? [])
        );
    }

    /**
     * Documento en edición (borrador), sin caché.
     */
    public function borrador(string $slug): array
    {
        $defecto = SitioDefaults::pagina($slug);
        $modelo = $this->modelo($slug);

        if ($modelo === null) {
            return $defecto;
        }

        return $this->mezclar($defecto, $modelo->borrador ?? $modelo->publicado ?? []);
    }

    public function modelo(string $slug): ?SitioPagina
    {
        if (! array_key_exists($slug, $this->paginas)) {
            try {
                $this->paginas[$slug] = SitioPagina::where('slug', $slug)->first();
            } catch (\Throwable) {
                $this->paginas[$slug] = null;
            }
        }

        return $this->paginas[$slug];
    }

    /**
     * Bloques visibles de una página, en su orden guardado.
     */
    public function bloques(string $slug): array
    {
        $documento = $this->pagina($slug);
        $bloques = $documento['bloques'] ?? [];
        $orden = $documento['orden'] ?? array_keys($bloques);
        $visibles = [];

        foreach ($orden as $clave) {
            $bloque = $bloques[$clave] ?? null;

            if (is_array($bloque) && ($bloque['visible'] ?? true)) {
                $visibles[] = ['clave' => $clave] + $bloque;
            }
        }

        return $visibles;
    }

    public function bloque(string $slug, string $clave): ?array
    {
        $bloque = $this->pagina($slug)['bloques'][$clave] ?? null;

        return is_array($bloque) ? ['clave' => $clave] + $bloque : null;
    }

    /**
     * Ajustes globales publicados (o borrador en preview).
     */
    public function ajustes(): array
    {
        if ($this->ajustes !== null) {
            return $this->ajustes;
        }

        $defecto = SitioDefaults::ajustes();

        try {
            $filas = SitioAjuste::all()->keyBy('clave');
        } catch (\Throwable) {
            $filas = collect();
        }

        $resultado = [];

        foreach ($defecto as $clave => $valor) {
            $fila = $filas->get($clave);
            $datos = $this->preview
                ? ($fila?->borrador ?? $fila?->valor ?? [])
                : ($fila?->valor ?? []);

            $resultado[$clave] = $this->mezclar($valor, is_array($datos) ? $datos : []);
        }

        return $this->ajustes = $this->normalizarIdentidad($resultado);
    }

    /**
     * Ajustes en edición (borrador), para las pantallas del panel.
     */
    public function ajustesPanel(): array
    {
        $defecto = SitioDefaults::ajustes();

        try {
            $filas = SitioAjuste::all()->keyBy('clave');
        } catch (\Throwable) {
            $filas = collect();
        }

        $resultado = [];

        foreach ($defecto as $clave => $valor) {
            $fila = $filas->get($clave);
            $datos = $fila?->borrador ?? $fila?->valor ?? [];
            $resultado[$clave] = $this->mezclar($valor, is_array($datos) ? $datos : []);
        }

        return $this->normalizarIdentidad($resultado);
    }

    /**
     * Reemplaza los valores locales históricos del logo/favicon por las URLs
     * de Cloudinary por defecto. Así la identidad carga aunque la base conserve
     * rutas de `public/` que no existen en el despliegue.
     */
    private function normalizarIdentidad(array $ajustes): array
    {
        $identidad = (array) ($ajustes['identidad'] ?? []);

        if (SitioDefaults::esLogoLegado($identidad['logo'] ?? null)) {
            $ajustes['identidad']['logo'] = SitioDefaults::LOGO_URL;
        }

        if (SitioDefaults::esFaviconLegado($identidad['favicon'] ?? null)) {
            $ajustes['identidad']['favicon'] = SitioDefaults::FAVICON_URL;
        }

        return $ajustes;
    }

    public function ajuste(string $grupo, ?string $clave = null, mixed $default = null): mixed
    {
        $datos = $this->ajustes()[$grupo] ?? [];

        if ($clave === null) {
            return $datos;
        }

        return $datos[$clave] ?? $default;
    }

    /**
     * Columnas del pie editables por el usuario (excluye la columna legal
     * fija del sistema).
     */
    public function columnasPieEditables(bool $borrador = false): array
    {
        $ajustes = $borrador ? $this->ajustesPanel() : $this->ajustes();
        $columnas = $ajustes['pie']['columnas'] ?? [];

        return $this->filtrarColumnasPie($columnas);
    }

    /**
     * Columnas del pie que se renderizan en la web: editables + legal fija.
     */
    public function columnasPie(): array
    {
        $columnas = $this->columnasPieEditables();
        $columnas[] = SitioDefaults::columnaLegal();

        return $columnas;
    }

    /**
     * @param  array<int,array<string,mixed>>  $columnas
     * @return array<int,array<string,mixed>>
     */
    private function filtrarColumnasPie(array $columnas): array
    {
        $rutasFijas = array_column(SitioDefaults::enlacesLegales(), 'valor');
        $resultado = [];

        foreach ($columnas as $columna) {
            $titulo = mb_strtolower(trim((string) ($columna['titulo'] ?? '')));

            if ($titulo === 'legal') {
                continue;
            }

            $enlaces = array_values(array_filter(
                $columna['enlaces'] ?? [],
                fn (array $enlace): bool => ! in_array($enlace['valor'] ?? null, $rutasFijas, true)
            ));

            if ($enlaces === []) {
                continue;
            }

            $columna['enlaces'] = $enlaces;
            $resultado[] = $columna;
        }

        return $resultado;
    }

    /**
     * Datos del negocio combinados (compatibilidad con vistas que reciben
     * `$empresa`).
     */
    public function empresa(): array
    {
        $ajustes = $this->ajustes();
        $identidad = $ajustes['identidad'];
        $contacto = $ajustes['contacto'];
        $horario = $ajustes['horario'];

        return array_merge(config('carwash'), [
            'nombre' => $identidad['nombre'],
            'razon_social' => $identidad['razon_social'],
            'ruc' => $identidad['ruc'],
            'tagline' => $identidad['tagline'],
            'logo' => $identidad['logo'],
            'redes' => $identidad['redes'],
            'telefono' => $contacto['telefono'],
            'telefono_whatsapp' => $contacto['whatsapp'],
            'whatsapp_cotizacion' => $contacto['whatsapp_cotizacion'],
            'email' => $contacto['email'],
            'direccion' => $contacto['direccion'],
            'horario' => $this->horarioTexto(),
            'quienes_somos' => [
                'imagen_mision' => $this->pagina('quienes-somos')['mision_vision']['imagen_mision'] ?? null,
                'imagen_vision' => $this->pagina('quienes-somos')['mision_vision']['imagen_vision'] ?? null,
            ],
        ]);
    }

    /**
     * Número de WhatsApp sin símbolos (51 + 9 dígitos).
     */
    public function whatsapp(bool $cotizacion = false): string
    {
        $contacto = $this->ajuste('contacto');

        $numero = $cotizacion
            ? ($contacto['whatsapp_cotizacion'] ?: $contacto['whatsapp'])
            : $contacto['whatsapp'];

        return preg_replace('/\D+/', '', (string) $numero) ?? '';
    }

    /**
     * URL de WhatsApp con mensaje precargado.
     */
    public function whatsappUrl(?string $mensaje = null, bool $cotizacion = false): string
    {
        $numero = $this->whatsapp($cotizacion);

        if ($numero === '') {
            return '';
        }

        $texto = $mensaje ?? ($cotizacion
            ? $this->ajuste('contacto', 'mensaje_cotizacion', '')
            : $this->ajuste('contacto', 'mensaje_whatsapp', ''));

        return 'https://wa.me/'.$numero.($texto !== '' ? '?text='.rawurlencode($texto) : '');
    }

    /**
     * Resuelve un enlace configurado en el panel.
     *
     * @param  array{tipo?:string,valor?:string}|null  $enlace
     */
    public function urlEnlace(?array $enlace): string
    {
        $tipo = $enlace['tipo'] ?? 'ruta';
        $valor = trim((string) ($enlace['valor'] ?? ''));

        return match ($tipo) {
            'ruta' => $valor !== '' && Route::has($valor) ? route($valor) : '#',
            'whatsapp' => $this->whatsappUrl($valor !== '' ? $valor : null) ?: '#',
            'url' => filter_var($valor, FILTER_VALIDATE_URL) ? $valor : '#',
            'ancla' => $valor !== '' ? '#'.ltrim($valor, '#') : '#',
            default => '#',
        };
    }

    /**
     * Normaliza una URL de imagen y aplica transformaciones de Cloudinary.
     */
    public function imagen(?string $url, string $transform = 'c_scale,w_900,q_auto,f_auto'): ?string
    {
        if (! $url) {
            return null;
        }

        if (str_starts_with($url, 'https://res.cloudinary.com/') && $transform !== '') {
            return str_replace('/image/upload/', '/image/upload/'.$transform.'/', $url);
        }

        return $url;
    }

    /**
     * Texto público del horario: el personalizado o uno generado desde los días.
     */
    public function horarioTexto(): string
    {
        $horario = $this->ajuste('horario');
        $texto = trim((string) ($horario['texto'] ?? ''));

        if ($texto !== '') {
            return $texto;
        }

        $nombres = [
            'lunes' => 'Lun', 'martes' => 'Mar', 'miercoles' => 'Mié',
            'jueves' => 'Jue', 'viernes' => 'Vie', 'sabado' => 'Sáb', 'domingo' => 'Dom',
        ];

        $abiertos = [];

        foreach ($horario['dias'] ?? [] as $dia => $config) {
            if (! empty($config['abierto'])) {
                $abiertos[] = $nombres[$dia] ?? $dia;
            }
        }

        if ($abiertos === []) {
            return 'Cerrado temporalmente';
        }

        $primero = reset($horario['dias']);
        $desde = $primero['desde'] ?? '07:00';
        $hasta = $primero['hasta'] ?? '18:00';

        return implode('–', [$abiertos[0], end($abiertos)])
            .' · '.self::hora12($desde).' – '.self::hora12($hasta);
    }

    /**
     * ¿El local está dentro del horario de atención ahora (America/Lima)?
     */
    public function estaAbierto(): bool
    {
        $ahora = now();
        $dias = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado'];
        $dia = $dias[(int) $ahora->dayOfWeek];
        $config = $this->ajuste('horario', 'dias', [])[$dia] ?? null;

        if (! $config || empty($config['abierto'])) {
            return false;
        }

        $hora = $ahora->format('H:i');

        return $hora >= ($config['desde'] ?? '00:00') && $hora <= ($config['hasta'] ?? '23:59');
    }

    /**
     * Marcas visibles en la web, ordenadas según el panel.
     */
    public function marcasWeb()
    {
        try {
            return Marca::query()
                ->where('visible_web', true)
                ->orderBy('orden')
                ->orderBy('nombre')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Extrae el ID de un enlace de YouTube (watch, youtu.be, embed, shorts o
     * live). Devuelve null si no es válido.
     */
    public function youtubeId(?string $url = null): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        $partes = parse_url($url);

        if ($partes === false || empty($partes['host'])) {
            return null;
        }

        $host = strtolower($partes['host']);
        $path = $partes['path'] ?? '';
        $id = '';

        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($partes['query'] ?? '', $query);
                $id = (string) ($query['v'] ?? '');
            } elseif (preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})~', $path, $coincidencias) === 1) {
                $id = $coincidencias[1];
            }
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) === 1 ? $id : null;
    }

    /**
     * Invalida la caché de una página publicada.
     */
    public function olvidarCache(?string $slug = null, int $version = 0): void
    {
        if ($slug !== null) {
            Cache::forget("sitio:{$slug}:v".max(0, $version));
        }

        $this->paginas = [];
        $this->ajustes = null;
    }

    /**
     * Mezcla recursiva: los datos pisan a los defaults solo cuando existen.
     */
    public function mezclar(array $base, array $datos): array
    {
        foreach ($datos as $clave => $valor) {
            if (is_array($valor) && isset($base[$clave]) && is_array($base[$clave])) {
                $base[$clave] = $this->mezclar($base[$clave], $valor);
            } else {
                $base[$clave] = $valor;
            }
        }

        return $base;
    }

    private static function hora12(string $hora): string
    {
        [$h, $m] = array_pad(explode(':', $hora), 2, '00');
        $h = (int) $h;

        return sprintf('%d:%s %s', $h % 12 === 0 ? 12 : $h % 12, $m, $h < 12 ? 'a.m.' : 'p.m.');
    }
}
