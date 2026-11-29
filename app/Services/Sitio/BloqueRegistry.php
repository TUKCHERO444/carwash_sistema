<?php

namespace App\Services\Sitio;

/**
 * Catálogo de bloques aprobados del sitio.
 *
 * El panel no permite maquetación libre: solo estos bloques, con estos
 * campos. Así el diseño público se mantiene consistente y accesible.
 *
 * Feature: sitio-web-editor.
 */
class BloqueRegistry
{
    /**
     * Bloques disponibles en la portada, en el orden sugerido.
     */
    public static function inicio(): array
    {
        return [
            'hero' => [
                'etiqueta' => 'Portada',
                'descripcion' => 'La primera pantalla que ve el visitante.',
                'icono' => 'portada',
                'max' => 1,
                'campos' => [
                    'fondo_tipo' => ['tipo' => 'select', 'etiqueta' => 'Tipo de fondo', 'opciones' => ['video' => 'Video', 'imagen' => 'Imagen']],
                    'fondo_url' => ['tipo' => 'media', 'etiqueta' => 'Fondo', 'ayuda' => 'Video MP4 o imagen horizontal. Se reproduce sin sonido.'],
                    'fondo_poster' => ['tipo' => 'media', 'etiqueta' => 'Imagen de respaldo', 'ayuda' => 'Opcional: se muestra mientras carga el video o si el visitante prefiere no reproducirlo.'],
                    'distintivo' => ['tipo' => 'texto', 'etiqueta' => 'Frase superior', 'max' => 70],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 60, 'requerido' => true],
                    'titulo_resaltado' => ['tipo' => 'texto', 'etiqueta' => 'Parte destacada del título', 'max' => 60, 'ayuda' => 'Se muestra en color cyan debajo del título.'],
                    'subtitulo' => ['tipo' => 'textoLargo', 'etiqueta' => 'Subtítulo', 'max' => 200],
                    'boton_1_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón principal', 'max' => 40],
                    'boton_1' => ['tipo' => 'enlace', 'etiqueta' => 'Destino del botón principal'],
                    'boton_2_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón secundario', 'max' => 40],
                    'boton_2' => ['tipo' => 'enlace', 'etiqueta' => 'Destino del botón secundario'],
                ],
            ],
            'marcas' => [
                'etiqueta' => 'Marcas',
                'descripcion' => 'Fila de logos de las marcas visibles.',
                'icono' => 'marcas',
                'max' => 1,
                'campos' => [
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 120],
                ],
                'ayuda' => 'Las marcas se eligen y ordenan en la pantalla de Marcas.',
            ],
            'servicios' => [
                'etiqueta' => 'Servicios destacados',
                'descripcion' => 'Hasta 3 servicios con su foto y descripción.',
                'icono' => 'servicios',
                'max' => 1,
                'campos' => [
                    'eyebrow' => ['tipo' => 'texto', 'etiqueta' => 'Frase pequeña', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80],
                    'intro' => ['tipo' => 'textoLargo', 'etiqueta' => 'Introducción', 'max' => 160],
                    'seleccion' => ['tipo' => 'referencia', 'etiqueta' => 'Servicios en la portada', 'entidad' => 'servicios', 'max' => 3, 'ayuda' => 'Si no eliges ninguno, se muestran los primeros servicios activos.'],
                ],
            ],
            'franja' => [
                'etiqueta' => 'Franja de invitación',
                'descripcion' => 'Banda oscura con video de fondo y botones.',
                'icono' => 'franja',
                'max' => 1,
                'campos' => [
                    'fondo_url' => ['tipo' => 'media', 'etiqueta' => 'Fondo', 'ayuda' => 'Video MP4 o imagen horizontal.'],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80],
                    'texto' => ['tipo' => 'textoLargo', 'etiqueta' => 'Texto', 'max' => 200],
                    'boton_1_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón 1', 'max' => 40],
                    'boton_1' => ['tipo' => 'enlace', 'etiqueta' => 'Destino del botón 1'],
                    'boton_2_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón 2', 'max' => 40],
                    'boton_2' => ['tipo' => 'enlace', 'etiqueta' => 'Destino del botón 2'],
                    'boton_3_texto' => ['tipo' => 'texto', 'etiqueta' => 'Texto del botón 3', 'max' => 40],
                    'boton_3' => ['tipo' => 'enlace', 'etiqueta' => 'Destino del botón 3'],
                ],
            ],
            'productos' => [
                'etiqueta' => 'Productos destacados',
                'descripcion' => 'Hasta 6 productos recomendados.',
                'icono' => 'productos',
                'max' => 1,
                'campos' => [
                    'eyebrow' => ['tipo' => 'texto', 'etiqueta' => 'Frase pequeña', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 80],
                    'seleccion' => ['tipo' => 'referencia', 'etiqueta' => 'Productos en la portada', 'entidad' => 'productos', 'max' => 6, 'ayuda' => 'Si no eliges ninguno, se muestran los últimos productos activos.'],
                ],
            ],
            'video' => [
                'etiqueta' => 'Nuestro trabajo',
                'descripcion' => 'Video de YouTube con miniatura automática.',
                'icono' => 'video',
                'max' => 1,
                'campos' => [
                    'eyebrow' => ['tipo' => 'texto', 'etiqueta' => 'Frase pequeña', 'max' => 40],
                    'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 100],
                    'url' => ['tipo' => 'texto', 'etiqueta' => 'Enlace de YouTube', 'max' => 255, 'ayuda' => 'Acepta watch, youtu.be, shorts o embed.'],
                ],
            ],
            'sellos' => [
                'etiqueta' => 'Sellos de confianza',
                'descripcion' => 'Fila de íconos con beneficios (atención, calidad, pagos).',
                'icono' => 'sellos',
                'max' => 1,
                'campos' => [
                    'items' => [
                        'tipo' => 'lista',
                        'etiqueta' => 'Sellos',
                        'max' => 6,
                        'campos' => [
                            'icono' => ['tipo' => 'icono', 'etiqueta' => 'Ícono'],
                            'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 50],
                            'detalle' => ['tipo' => 'texto', 'etiqueta' => 'Detalle', 'max' => 80],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function definicion(string $tipo): ?array
    {
        return self::inicio()[$tipo] ?? null;
    }

    public static function tipoValido(string $tipo): bool
    {
        return isset(self::inicio()[$tipo]);
    }

    /**
     * Íconos permitidos en el panel (se dibujan con el partial público).
     */
    public static function iconos(): array
    {
        return [
            'chat' => 'Atención',
            'check' => 'Calidad',
            'card' => 'Pagos',
            'clock' => 'Tiempo',
            'shield' => 'Garantía',
            'sparkles' => 'Brillo',
            'wrench' => 'Servicio',
            'water' => 'Agua',
            'oil' => 'Aceite',
            'car' => 'Auto',
            'star' => 'Estrella',
            'heart' => 'Cercanía',
        ];
    }

    /**
     * Destinos editables para el menú y el pie. Las páginas legales quedan
     * fuera: su columna se genera fija en el pie.
     *
     * @return array<string,string>
     */
    public static function destinosEditables(): array
    {
        return array_diff_key(self::destinos(), array_flip([
            'publica.terminos',
            'publica.privacidad',
            'publica.reclamaciones',
        ]));
    }

    /**
     * Destinos sugeridos para los botones y enlaces del sitio.
     */
    public static function destinos(): array
    {
        return [
            'inicio' => 'Inicio',
            'publica.servicios' => 'Servicios',
            'publica.productos' => 'Productos',
            'publica.marcas' => 'Marcas',
            'publica.quienes-somos' => '¿Quiénes somos?',
            'publica.cotiza' => 'Contacto / Cotiza',
            'publica.buscar' => 'Buscador',
            'publica.terminos' => 'Términos y condiciones',
            'publica.privacidad' => 'Privacidad y cookies',
            'publica.reclamaciones' => 'Libro de reclamaciones',
        ];
    }
}
