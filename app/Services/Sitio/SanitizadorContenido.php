<?php

namespace App\Services\Sitio;

/**
 * Limpieza y validación de contenido editable.
 *
 * El panel acepta texto plano en casi todos los campos; solo los legales
 * admiten HTML, que se filtra con una lista blanca estricta.
 */
class SanitizadorContenido
{
    private const ETIQUETAS_PERMITIDAS = '<p><br><strong><b><em><i><ul><ol><li><a><h2><h3><h4><blockquote><hr><table><thead><tbody><tr><th><td>';

    /**
     * Texto plano: sin etiquetas, sin caracteres de control y con tope.
     */
    public function texto(?string $valor, int $max = 500): string
    {
        $valor = strip_tags((string) $valor);
        $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $valor) ?? '';
        $valor = preg_replace('/\s+/u', ' ', $valor) ?? '';

        return mb_substr(trim($valor), 0, $max);
    }

    /**
     * Texto con saltos de línea (párrafos), sin etiquetas.
     */
    public function textoLargo(?string $valor, int $max = 2000): string
    {
        $valor = strip_tags((string) $valor);
        $valor = str_replace(["\r\n", "\r"], "\n", $valor);
        $valor = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $valor) ?? '';

        return mb_substr(trim($valor), 0, $max);
    }

    /**
     * HTML controlado para legales e institucional.
     */
    public function html(?string $valor, int $max = 120000): string
    {
        $valor = mb_substr((string) $valor, 0, $max);
        $valor = strip_tags($valor, self::ETIQUETAS_PERMITIDAS);

        // Atributos peligrosos.
        $valor = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $valor) ?? '';
        $valor = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $valor) ?? '';

        // Enlaces: solo http(s), mailto, tel o anclas.
        $valor = preg_replace_callback('/<a\b([^>]*)>/i', function (array $m): string {
            $atributos = $m[1];
            if (! preg_match('/href\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $atributos, $href)) {
                return '<a>';
            }

            $url = $href[2] ?: ($href[3] ?: ($href[4] ?? ''));
            $segura = preg_match('~^(https?://|mailto:|tel:|#|/)~i', trim($url)) === 1;

            return $segura ? '<a href="'.e($url).'" rel="noopener noreferrer" target="_blank">' : '<a>';
        }, $valor) ?? '';

        // Etiquetas de estructura sin atributos raros.
        $valor = preg_replace('/<(p|br|strong|b|em|i|ul|ol|li|h2|h3|h4|blockquote|hr|table|thead|tbody|tr|th|td)\b[^>]*>/i', '<$1>', $valor) ?? '';

        return trim($valor);
    }

    /**
     * URL permitida: http(s), ruta local o Cloudinary.
     */
    public function url(?string $valor, int $max = 500): ?string
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        $valor = mb_substr($valor, 0, $max);

        if (str_starts_with($valor, '/') && ! str_starts_with($valor, '//')) {
            return $valor;
        }

        return preg_match('~^https?://~i', $valor) === 1 ? $valor : null;
    }

    /**
     * Entero dentro de rango.
     */
    public function entero(mixed $valor, int $min = 0, int $max = 999999): int
    {
        return max($min, min($max, (int) $valor));
    }
}
