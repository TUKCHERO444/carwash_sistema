<?php

namespace App\Services\Sitio;

use App\Models\Sitio\SitioPagina;
use Illuminate\Support\Carbon;

/**
 * Validación y guardado del borrador de una página.
 */
class SitioBorradorService
{
    public function __construct(
        private readonly SanitizadorContenido $sanitizador,
        private readonly SitioWebService $sitio,
    ) {}

    /**
     * Guarda el documento enviado por el editor tras limpiarlo.
     */
    public function guardar(SitioPagina $pagina, array $documento, ?int $userId = null): SitioPagina
    {
        $pagina->borrador = $this->limpiarDocumento($pagina->slug, $documento);
        $pagina->updated_by = $userId;
        $pagina->save();

        $this->sitio->olvidarCache($pagina->slug, (int) $pagina->version);

        return $pagina;
    }

    /**
     * Devuelve un documento seguro y con la estructura esperada.
     */
    public function limpiarDocumento(string $slug, array $documento): array
    {
        $limpio = [];
        $limpio['seo'] = $this->limpiarSeo($documento['seo'] ?? []);
        $bloques = $this->limpiarBloques($documento['bloques'] ?? []);

        $limpio += match ($slug) {
            'inicio' => [
                'bloques' => $bloques,
                'orden' => $this->limpiarOrden($documento['orden'] ?? [], $bloques),
            ],
            'servicios' => [
                'cabecera' => $this->limpiarCabecera($documento['cabecera'] ?? []),
                'seccion' => $this->limpiarSeccion($documento['seccion'] ?? []),
                'vacio' => $this->sanitizador->texto($documento['vacio'] ?? '', 160),
            ],
            'productos' => [
                'cabecera' => $this->limpiarCabecera($documento['cabecera'] ?? []),
                'mosaico' => ['visible' => (bool) ($documento['mosaico']['visible'] ?? true)],
                'vacio' => $this->sanitizador->texto($documento['vacio'] ?? '', 160),
            ],
            'marcas' => [
                'cabecera' => $this->limpiarCabecera($documento['cabecera'] ?? []),
                'vacio' => $this->sanitizador->texto($documento['vacio'] ?? '', 160),
            ],
            'quienes-somos' => [
                'cabecera' => $this->limpiarCabecera($documento['cabecera'] ?? []),
                'historia' => $this->limpiarHistoria($documento['historia'] ?? []),
                'mision_vision' => $this->limpiarMisionVision($documento['mision_vision'] ?? []),
                'valores' => $this->limpiarValores($documento['valores'] ?? []),
                'equipo' => $this->limpiarEquipo($documento['equipo'] ?? []),
            ],
            'cotiza' => [
                'cabecera' => $this->limpiarCabecera($documento['cabecera'] ?? []),
                'formulario' => [
                    'titulo' => $this->sanitizador->texto($documento['formulario']['titulo'] ?? '', 90),
                    'intro' => $this->sanitizador->textoLargo($documento['formulario']['intro'] ?? '', 400),
                    'boton' => $this->sanitizador->texto($documento['formulario']['boton'] ?? '', 50),
                    'nota' => $this->sanitizador->texto($documento['formulario']['nota'] ?? '', 240),
                ],
            ],
            'legal-terminos', 'legal-privacidad', 'legal-reclamaciones' => [
                'titulo' => $this->sanitizador->texto($documento['titulo'] ?? '', 100),
                'contenido' => $this->sanitizador->html($documento['contenido'] ?? null),
                'actualizado_en' => $this->limpiarFecha($documento['actualizado_en'] ?? null),
            ],
            default => [],
        };

        return $limpio;
    }

    private function limpiarSeo(array $seo): array
    {
        $robots = in_array($seo['robots'] ?? 'index', ['index', 'noindex'], true) ? $seo['robots'] : 'index';

        return [
            'titulo' => $this->sanitizador->texto($seo['titulo'] ?? '', 70),
            'descripcion' => $this->sanitizador->texto($seo['descripcion'] ?? '', 180),
            'imagen' => $this->sanitizador->url($seo['imagen'] ?? null),
            'robots' => $robots,
        ];
    }

    private function limpiarCabecera(array $cabecera): array
    {
        return [
            'h1' => $this->sanitizador->texto($cabecera['h1'] ?? '', 100),
            'intro' => $this->sanitizador->textoLargo($cabecera['intro'] ?? '', 600),
        ];
    }

    private function limpiarSeccion(array $seccion): array
    {
        return [
            'eyebrow' => $this->sanitizador->texto($seccion['eyebrow'] ?? '', 60),
            'titulo' => $this->sanitizador->texto($seccion['titulo'] ?? '', 120),
            'intro' => $this->sanitizador->textoLargo($seccion['intro'] ?? '', 300),
        ];
    }

    /**
     * Bloques de la portada: solo tipos aprobados y campos conocidos.
     */
    private function limpiarBloques(array $bloques): array
    {
        $limpios = [];

        foreach (array_slice($bloques, 0, 12, true) as $clave => $bloque) {
            if (! is_array($bloque)) {
                continue;
            }

            $tipo = is_string($bloque['tipo'] ?? null) ? $bloque['tipo'] : (is_string($clave) ? $clave : '');
            $definicion = BloqueRegistry::definicion($tipo);

            if ($definicion === null || isset($limpios[$tipo])) {
                continue;
            }

            $datos = is_array($bloque['datos'] ?? null) ? $bloque['datos'] : [];

            $limpios[$tipo] = [
                'tipo' => $tipo,
                'visible' => (bool) ($bloque['visible'] ?? true),
                'datos' => $this->limpiarCampos($definicion['campos'], $datos),
            ];
        }

        return $limpios;
    }

    /**
     * Orden de bloques: solo claves existentes y sin duplicados.
     */
    private function limpiarOrden(mixed $orden, array $bloques): array
    {
        $limpio = [];

        foreach ((array) $orden as $clave) {
            if (is_string($clave) && isset($bloques[$clave]) && ! in_array($clave, $limpio, true)) {
                $limpio[] = $clave;
            }
        }

        foreach (array_keys($bloques) as $clave) {
            if (! in_array($clave, $limpio, true)) {
                $limpio[] = $clave;
            }
        }

        return $limpio;
    }

    /**
     * Limpia los campos según el tipo declarado en el registro.
     */
    private function limpiarCampos(array $campos, array $datos): array
    {
        $limpio = [];

        foreach ($campos as $clave => $campo) {
            $valor = $datos[$clave] ?? null;

            $limpio[$clave] = match ($campo['tipo']) {
                'texto' => $this->sanitizador->texto($valor, $campo['max'] ?? 200),
                'textoLargo' => $this->sanitizador->textoLargo($valor, $campo['max'] ?? 2000),
                'select' => array_key_exists((string) $valor, $campo['opciones'] ?? [])
                    ? (string) $valor
                    : (string) array_key_first($campo['opciones'] ?? ['video' => 'Video']),
                'media' => $this->sanitizador->url(is_string($valor) ? $valor : null),
                'icono' => array_key_exists((string) $valor, BloqueRegistry::iconos())
                    ? (string) $valor
                    : 'check',
                'enlace' => $this->limpiarEnlace($valor),
                'referencia' => $this->limpiarReferencia($valor, $campo['max'] ?? 6),
                'lista' => $this->limpiarLista($campo, $valor),
                default => $this->sanitizador->texto(is_scalar($valor) ? (string) $valor : null, 200),
            };
        }

        return $limpio;
    }

    private function limpiarEnlace(mixed $valor): array
    {
        $valor = is_array($valor) ? $valor : [];
        $tipo = in_array($valor['tipo'] ?? 'ruta', ['ruta', 'whatsapp', 'url', 'ancla'], true)
            ? $valor['tipo']
            : 'ruta';

        return [
            'tipo' => $tipo,
            'valor' => $this->sanitizador->texto(is_scalar($valor['valor'] ?? null) ? (string) $valor['valor'] : '', 500),
        ];
    }

    private function limpiarReferencia(mixed $valor, int $max): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $ids = [];

        foreach ($valor as $id) {
            $id = (int) $id;
            if ($id > 0 && ! in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return array_slice($ids, 0, $max);
    }

    private function limpiarLista(array $campo, mixed $valor): array
    {
        if (! is_array($valor)) {
            return [];
        }

        $items = [];

        foreach (array_slice($valor, 0, $campo['max'] ?? 10) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $items[] = $this->limpiarCampos($campo['campos'] ?? [], $item);
        }

        return $items;
    }

    private function limpiarHistoria(array $historia): array
    {
        $parrafos = [];

        foreach (array_slice((array) ($historia['parrafos'] ?? []), 0, 8) as $parrafo) {
            $texto = $this->sanitizador->textoLargo(is_string($parrafo) ? $parrafo : '', 1200);
            if ($texto !== '') {
                $parrafos[] = $texto;
            }
        }

        return [
            'eyebrow' => $this->sanitizador->texto($historia['eyebrow'] ?? '', 60),
            'titulo' => $this->sanitizador->texto($historia['titulo'] ?? '', 120),
            'parrafos' => $parrafos,
        ];
    }

    private function limpiarMisionVision(array $datos): array
    {
        return [
            'eyebrow' => $this->sanitizador->texto($datos['eyebrow'] ?? '', 60),
            'titulo' => $this->sanitizador->texto($datos['titulo'] ?? '', 120),
            'intro' => $this->sanitizador->textoLargo($datos['intro'] ?? '', 400),
            'imagen_mision' => $this->sanitizador->url($datos['imagen_mision'] ?? null),
            'texto_mision' => $this->sanitizador->textoLargo($datos['texto_mision'] ?? '', 800),
            'imagen_vision' => $this->sanitizador->url($datos['imagen_vision'] ?? null),
            'texto_vision' => $this->sanitizador->textoLargo($datos['texto_vision'] ?? '', 800),
            'cita' => $this->sanitizador->texto($datos['cita'] ?? '', 200),
        ];
    }

    private function limpiarValores(array $datos): array
    {
        $items = [];

        foreach (array_slice((array) ($datos['items'] ?? []), 0, 8) as $item) {
            if (! is_array($item)) {
                continue;
            }

            $items[] = [
                'icono' => array_key_exists((string) ($item['icono'] ?? ''), BloqueRegistry::iconos()) ? (string) $item['icono'] : 'check',
                'titulo' => $this->sanitizador->texto($item['titulo'] ?? '', 60),
                'detalle' => $this->sanitizador->texto($item['detalle'] ?? '', 160),
            ];
        }

        return [
            'eyebrow' => $this->sanitizador->texto($datos['eyebrow'] ?? '', 60),
            'titulo' => $this->sanitizador->texto($datos['titulo'] ?? '', 120),
            'intro' => $this->sanitizador->textoLargo($datos['intro'] ?? '', 400),
            'items' => $items,
        ];
    }

    private function limpiarEquipo(array $datos): array
    {
        return [
            'eyebrow' => $this->sanitizador->texto($datos['eyebrow'] ?? '', 60),
            'titulo' => $this->sanitizador->texto($datos['titulo'] ?? '', 120),
            'intro' => $this->sanitizador->textoLargo($datos['intro'] ?? '', 400),
            'mostrar' => (bool) ($datos['mostrar'] ?? true),
        ];
    }

    private function limpiarFecha(mixed $fecha): ?string
    {
        if (! is_string($fecha) || trim($fecha) === '') {
            return null;
        }

        try {
            return Carbon::parse($fecha)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
