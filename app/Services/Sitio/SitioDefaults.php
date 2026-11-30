<?php

namespace App\Services\Sitio;

/**
 * Contenido inicial de las páginas del sitio.
 *
 * Es el espejo exacto de la web actual: permite que la primera publicación
 * no cambie nada visualmente y que la web siga funcionando aunque no exista
 * ningún documento en base de datos.
 *
 * Feature: sitio-web-editor.
 */
class SitioDefaults
{
    /**
     * Identidad visual por defecto, servida desde Cloudinary.
     *
     * No se usan rutas locales (`/images/...`, `/favicon.ico`) porque los
     * archivos de `public/` no viajan en todos los despliegues; con estas URLs
     * el logo y el favicon cargan siempre, incluso en una base recién sembrada.
     */
    public const LOGO_URL = 'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795985668/carwash/identidad/logo-chinito.png';

    /**
     * Por defecto el favicon usa el mismo PNG que el logo del navbar (el que
     * está junto a la barra de búsqueda). El panel puede reemplazarlo por un
     * favicon propio desde Identidad y contacto.
     */
    public const FAVICON_URL = self::LOGO_URL;

    /**
     * ¿La URL corresponde al logo local usado antes de moverlo a Cloudinary?
     */
    public static function esLogoLegado(?string $url): bool
    {
        $url = (string) $url;

        return $url === ''
            || str_ends_with(parse_url($url, PHP_URL_PATH) ?: '', '/images/logo_chinito.png');
    }

    /**
     * ¿La URL corresponde al favicon local usado antes de moverlo a Cloudinary?
     */
    public static function esFaviconLegado(?string $url): bool
    {
        $url = (string) $url;

        return $url === ''
            || str_ends_with(parse_url($url, PHP_URL_PATH) ?: '', '/favicon.ico');
    }

    /**
     * Definición de cada página: slug => nombre visible en el panel.
     */
    public const PAGINAS = [
        'inicio' => 'Inicio',
        'servicios' => 'Servicios',
        'productos' => 'Productos',
        'marcas' => 'Marcas',
        'quienes-somos' => 'Quiénes somos',
        'cotiza' => 'Contacto',
        'legal-terminos' => 'Términos y condiciones',
        'legal-privacidad' => 'Privacidad y cookies',
        'legal-reclamaciones' => 'Libro de reclamaciones',
    ];

    /**
     * Documento inicial de una página (sin datos de BD).
     */
    public static function pagina(string $slug): array
    {
        $docs = [
            'inicio' => self::inicio(),
            'servicios' => self::servicios(),
            'productos' => self::productos(),
            'marcas' => self::marcas(),
            'quienes-somos' => self::quienesSomos(),
            'cotiza' => self::cotiza(),
            'legal-terminos' => self::legal('Términos y condiciones'),
            'legal-privacidad' => self::legal('Privacidad y cookies'),
            'legal-reclamaciones' => self::legal('Libro de reclamaciones'),
        ];

        return $docs[$slug] ?? ['seo' => self::seo(), 'bloques' => []];
    }

    /**
     * Ajustes globales iniciales (identidad, contacto, horario, navegación,
     * pie de página y SEO).
     */
    public static function ajustes(): array
    {
        $empresa = config('carwash');

        $dias = [
            'lunes' => true,
            'martes' => true,
            'miercoles' => true,
            'jueves' => true,
            'viernes' => true,
            'sabado' => true,
            'domingo' => true,
        ];

        $horarioDias = [];

        foreach ($dias as $dia => $abierto) {
            $horarioDias[$dia] = [
                'abierto' => $abierto,
                'desde' => $empresa['horario_apertura'] ?? '07:00',
                'hasta' => $empresa['horario_cierre'] ?? '18:00',
            ];
        }

        return [
            'identidad' => [
                'nombre' => $empresa['nombre'] ?? 'Carwash El Chinito',
                'razon_social' => $empresa['razon_social'] ?? 'Carwash El Chinito S.A.C.',
                'ruc' => $empresa['ruc'] ?? '',
                'tagline' => 'Cuidado automotriz',
                'logo' => self::LOGO_URL,
                'favicon' => self::FAVICON_URL,
                'redes' => $empresa['redes'] ?? [],
            ],
            'contacto' => [
                'telefono' => $empresa['telefono'] ?? '',
                'whatsapp' => $empresa['telefono_whatsapp'] ?? '',
                'whatsapp_cotizacion' => $empresa['whatsapp_cotizacion'] ?? '',
                'email' => $empresa['email'] ?? '',
                'direccion' => $empresa['direccion'] ?? '',
                'mapa' => '',
                'mensaje_whatsapp' => 'Hola, quiero información sobre sus servicios y productos.',
                'mensaje_cotizacion' => 'Hola, quiero información sobre el servicio ',
            ],
            'horario' => [
                'texto' => $empresa['horario'] ?? 'Todos los días · 7:00 a.m. – 6:00 p.m.',
                'dias' => $horarioDias,
                'excepciones' => [],
            ],
            'navegacion' => [
                'mostrar_categorias' => true,
                'enlaces' => [
                    ['etiqueta' => 'Inicio', 'destino' => 'ruta', 'valor' => 'inicio', 'visible' => true],
                    ['etiqueta' => 'Servicios', 'destino' => 'ruta', 'valor' => 'publica.servicios', 'visible' => true],
                    ['etiqueta' => 'Productos', 'destino' => 'ruta', 'valor' => 'publica.productos', 'visible' => true, 'submenu' => 'categorias'],
                    ['etiqueta' => 'Marcas', 'destino' => 'ruta', 'valor' => 'publica.marcas', 'visible' => true],
                    ['etiqueta' => '¿Quiénes somos?', 'destino' => 'ruta', 'valor' => 'publica.quienes-somos', 'visible' => true],
                    ['etiqueta' => 'Contacto', 'destino' => 'ruta', 'valor' => 'publica.cotiza', 'visible' => true],
                ],
            ],
            'pie' => [
                'frase' => 'Especialistas en el cuidado y estética automotriz: lavado especializado, detailing, cambio de aceite y productos de primeras marcas.',
                'columnas' => [
                    [
                        'titulo' => 'Navegación',
                        'enlaces' => [
                            ['etiqueta' => 'Inicio', 'destino' => 'ruta', 'valor' => 'inicio'],
                            ['etiqueta' => 'Servicios', 'destino' => 'ruta', 'valor' => 'publica.servicios'],
                            ['etiqueta' => 'Productos', 'destino' => 'ruta', 'valor' => 'publica.productos'],
                            ['etiqueta' => 'Marcas', 'destino' => 'ruta', 'valor' => 'publica.marcas'],
                            ['etiqueta' => '¿Quiénes somos?', 'destino' => 'ruta', 'valor' => 'publica.quienes-somos'],
                            ['etiqueta' => 'Cotiza con nosotros', 'destino' => 'ruta', 'valor' => 'publica.cotiza'],
                        ],
                    ],
                ],
            ],
            'seo' => [
                'titulo_sitio' => 'Carwash El Chinito — Cuidado automotriz de confianza',
                'descripcion' => 'Lavado especializado, detailing, cambio de aceite y productos para tu auto. Carwash El Chinito, cuidado automotriz de confianza.',
                'imagen' => null,
            ],
        ];
    }

    /**
     * SEO por defecto de una página nueva.
     */
    public static function seo(?string $titulo = null, ?string $descripcion = null): array
    {
        return [
            'titulo' => $titulo ?? 'Carwash El Chinito — Cuidado automotriz de confianza',
            'descripcion' => $descripcion ?? 'Lavado especializado, detailing, cambio de aceite y productos para tu auto.',
            'imagen' => null,
            'robots' => 'index',
        ];
    }

    /**
     * Enlaces legales fijos del sistema. No se editan desde el panel para
     * evitar que un cambio accidental rompa requisitos legales del sitio.
     *
     * @return array<int,array{etiqueta:string,destino:string,valor:string}>
     */
    public static function enlacesLegales(): array
    {
        return [
            ['etiqueta' => 'Términos y condiciones', 'destino' => 'ruta', 'valor' => 'publica.terminos'],
            ['etiqueta' => 'Privacidad y cookies', 'destino' => 'ruta', 'valor' => 'publica.privacidad'],
            ['etiqueta' => 'Libro de reclamaciones', 'destino' => 'ruta', 'valor' => 'publica.reclamaciones'],
        ];
    }

    /**
     * Columna "Legal" del pie, siempre generada por el sistema.
     */
    public static function columnaLegal(): array
    {
        return [
            'titulo' => 'Legal',
            'enlaces' => self::enlacesLegales(),
        ];
    }

    /**
     * Equipo inicial de la web (fallback si aún no hay personas cargadas).
     */
    public static function equipo(): array
    {
        return [
            [
                'nombre' => 'Isaac Muro',
                'rol' => 'Lavador y detallista',
                'detalle' => 'Lavado a mano, secado y acabado final. Revisa cada detalle antes de entregar el auto.',
                'foto' => 'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795812895/carwash/trabajadores/43470684.jpg',
                'icono' => 'agua',
            ],
            [
                'nombre' => 'Emmanuel Carrero',
                'rol' => 'Cambio de aceite',
                'detalle' => 'Cambio de aceite y filtros con productos originales, midiendo niveles y explicando lo que necesita tu motor.',
                'foto' => 'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795812896/carwash/trabajadores/90081578.jpg',
                'icono' => 'aceite',
            ],
            [
                'nombre' => 'Isabella Guardado',
                'rol' => 'Pulido y encerado',
                'detalle' => 'Pulido, encerado y protección de la pintura para recuperar el brillo y cuidar el color original.',
                'foto' => 'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795812897/carwash/trabajadores/45637935.jpg',
                'icono' => 'brillo',
            ],
            [
                'nombre' => 'Juan Diego Feliciano',
                'rol' => 'Detallado de interiores',
                'detalle' => 'Limpieza profunda de tapicería, cueros y plásticos, con acabados que se sienten como nuevos.',
                'foto' => 'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795812896/carwash/trabajadores/97905477.jpg',
                'icono' => 'interior',
            ],
        ];
    }

    private static function inicio(): array
    {
        return [
            'seo' => self::seo(
                'Carwash El Chinito — Cuidado automotriz de confianza',
                'Lavado especializado, detailing, cambio de aceite y productos para tu auto. Carwash El Chinito, cuidado automotriz de confianza.'
            ),
            'bloques' => [
                'hero' => [
                    'tipo' => 'hero',
                    'visible' => true,
                    'datos' => [
                        'fondo_tipo' => 'video',
                        'fondo_url' => 'https://videos.pexels.com/video-files/6159207/6159207-hd_1280_720_30fps.mp4',
                        'fondo_poster' => '',
                        'distintivo' => 'Brillo y cuidado profesional para tu vehículo',
                        'titulo' => 'Tu auto merece el mejor',
                        'titulo_resaltado' => 'carwash de la ciudad',
                        'subtitulo' => 'Lavado especializado, detailing, cambio de aceite y productos de primeras marcas. Cuidamos tu vehículo como si fuera nuestro.',
                        'boton_1_texto' => 'Reservar mi lavado',
                        'boton_1' => ['tipo' => 'whatsapp', 'valor' => 'Hola, quiero reservar un lavado.'],
                        'boton_2_texto' => 'Ver servicios',
                        'boton_2' => ['tipo' => 'ruta', 'valor' => 'publica.servicios'],
                    ],
                ],
                'marcas' => [
                    'tipo' => 'marcas',
                    'visible' => true,
                    'datos' => [
                        'titulo' => 'Trabajamos con las mejores marcas',
                    ],
                ],
                'servicios' => [
                    'tipo' => 'servicios',
                    'visible' => true,
                    'datos' => [
                        'eyebrow' => 'Nuestros servicios',
                        'titulo' => 'Cuidado completo para tu vehículo',
                        'intro' => 'Elige el servicio que buscas para proteger y resaltar a tu engreído.',
                        'seleccion' => [],
                    ],
                ],
                'franja' => [
                    'tipo' => 'franja',
                    'visible' => true,
                    'datos' => [
                        'fondo_url' => 'https://videos.pexels.com/video-files/4863282/4863282-hd_1280_720_30fps.mp4',
                        'titulo' => 'Tu auto merece lo mejor',
                        'texto' => 'Explora nuestros servicios y productos, o escríbenos por WhatsApp y te ayudamos a elegir lo ideal para tu vehículo.',
                        'boton_1_texto' => 'Ver servicios',
                        'boton_1' => ['tipo' => 'ruta', 'valor' => 'publica.servicios'],
                        'boton_2_texto' => 'Ver productos',
                        'boton_2' => ['tipo' => 'ruta', 'valor' => 'publica.productos'],
                        'boton_3_texto' => 'Escríbenos',
                        'boton_3' => ['tipo' => 'whatsapp', 'valor' => 'Hola, quiero información sobre sus servicios y productos.'],
                    ],
                ],
                'productos' => [
                    'tipo' => 'productos',
                    'visible' => true,
                    'datos' => [
                        'eyebrow' => 'Tienda',
                        'titulo' => 'Te recomendamos',
                        'seleccion' => [],
                    ],
                ],
                'video' => [
                    'tipo' => 'video',
                    'visible' => true,
                    'datos' => [
                        'eyebrow' => 'Nuestro trabajo',
                        'titulo' => 'Dale un vistazo a nuestro último proyecto',
                        'url' => 'https://www.youtube.com/watch?v=gkvow_9Xl6A',
                    ],
                ],
                'sellos' => [
                    'tipo' => 'sellos',
                    'visible' => true,
                    'datos' => [
                        'items' => [
                            ['icono' => 'chat', 'titulo' => 'Atención al cliente', 'detalle' => 'Resolvemos todas tus dudas'],
                            ['icono' => 'check', 'titulo' => 'Calidad garantizada', 'detalle' => 'Productos de primeras marcas'],
                            ['icono' => 'card', 'titulo' => 'Pagos seguros', 'detalle' => 'Efectivo, Yape e Izipay'],
                            ['icono' => 'clock', 'titulo' => 'Servicio rápido', 'detalle' => 'Tu auto listo en el día'],
                        ],
                    ],
                ],
            ],
            'orden' => ['hero', 'marcas', 'servicios', 'franja', 'productos', 'video', 'sellos'],
        ];
    }

    private static function servicios(): array
    {
        return [
            'seo' => self::seo(
                'Servicios — Carwash El Chinito',
                'Lavado especializado, detailing, cambio de aceite, PPF y polarizados. Conoce todos los servicios de Carwash El Chinito.'
            ),
            'cabecera' => [
                'h1' => 'Nuestros servicios',
                'intro' => 'Cada servicio es realizado por especialistas y con productos de primeras marcas.',
            ],
            'seccion' => [
                'eyebrow' => 'Servicios',
                'titulo' => '¿Qué necesita tu auto?',
                'intro' => 'Elige el servicio que buscas para proteger y resaltar a tu engreído.',
            ],
            'vacio' => 'Aún no tenemos servicios disponibles.',
        ];
    }

    private static function productos(): array
    {
        return [
            'seo' => self::seo(
                'Productos — Carwash El Chinito',
                'Shampoos, ceras, selladores cerámicos, limpiadores y productos de detailing para tu auto.'
            ),
            'cabecera' => [
                'h1' => '¿Qué producto buscas para tu auto?',
                'intro' => 'Explora las colecciones y encuentra el producto ideal para proteger y lucir tu vehículo.',
            ],
            'mosaico' => [
                'visible' => true,
            ],
            'vacio' => 'Aún no tenemos categorías con productos disponibles.',
        ];
    }

    private static function marcas(): array
    {
        return [
            'seo' => self::seo(
                'Marcas — Carwash El Chinito',
                'Trabajamos con las mejores marcas de estética automotriz.'
            ),
            'cabecera' => [
                'h1' => 'Trabajamos con las mejores marcas',
                'intro' => 'Productos originales y equipos profesionales de primeras marcas para el cuidado de tu vehículo.',
            ],
            'vacio' => 'Aún no tenemos marcas registradas.',
        ];
    }

    private static function quienesSomos(): array
    {
        return [
            'seo' => self::seo(
                '¿Quiénes somos? — Carwash El Chinito',
                'Conoce la historia de Carwash El Chinito: nuestra misión, visión y los valores que guían el cuidado de tu auto.'
            ),
            'cabecera' => [
                'h1' => '¿Quiénes somos?',
                'intro' => 'Conoce la historia detrás de Carwash El Chinito y lo que nos motiva a cuidar tu vehículo.',
            ],
            'historia' => [
                'eyebrow' => 'Nuestra empresa',
                'titulo' => 'Una pasión por los vehículos',
                'parrafos' => [
                    'Carwash El Chinito es una empresa de estética automotriz, apasionada por los vehículos y en constante búsqueda de las nuevas tendencias internacionales, ofreciendo siempre las mejores opciones a nuestros clientes.',
                    'Nuestro objetivo es brindar una experiencia de excelencia, tanto en la aplicación como en la venta de los productos 100% originales que utilizamos en cada servicio, con un equipo experto y equipos de última generación, hasta la entrega de tu auto en óptimas condiciones.',
                    'Nos entusiasma destacar la belleza de cada vehículo y a la vez protegerlo para que se mantenga como nuevo, reflejando así la personalidad de nuestros clientes.',
                ],
            ],
            'mision_vision' => [
                'eyebrow' => 'Nuestra razón de ser',
                'titulo' => 'Misión y visión',
                'intro' => 'Dos ideas sostienen todo lo que hacemos: cómo trabajamos hoy y hacia dónde queremos llevar a Carwash El Chinito.',
                'imagen_mision' => config('carwash.quienes_somos.imagen_mision'),
                'texto_mision' => 'Brindar un servicio de estética automotriz de excelencia, cuidando cada vehículo con productos originales y un equipo especializado, para que nuestros clientes salgan siempre satisfechos de nuestro local.',
                'imagen_vision' => config('carwash.quienes_somos.imagen_vision'),
                'texto_vision' => 'Ser reconocidos como la lavandería y edición automotriz líder de la región, innovando constantemente en técnicas, equipos y productos de primer nivel.',
                'cita' => '“Cada vehículo que entra a nuestro local lo tratamos como si fuera nuestro.”',
            ],
            'valores' => [
                'eyebrow' => 'Lo que nos define',
                'titulo' => 'Nuestros valores',
                'intro' => 'Principios que guían cada lavado, cada pulido y cada atención a nuestro cliente.',
                'items' => [
                    ['icono' => 'check', 'titulo' => 'Calidad', 'detalle' => 'Productos originales y un acabado impecable en cada servicio.'],
                    ['icono' => 'shield', 'titulo' => 'Honestidad', 'detalle' => 'Precios claros y un trato transparente con cada cliente.'],
                    ['icono' => 'clock', 'titulo' => 'Puntualidad', 'detalle' => 'Cumplimos los plazos prometidos para que tu auto esté a tiempo.'],
                    ['icono' => 'chat', 'titulo' => 'Cercanía', 'detalle' => 'Atención personalizada y asesoría desde el primer momento.'],
                ],
            ],
            'equipo' => [
                'eyebrow' => 'Nuestro equipo',
                'titulo' => 'Las manos detrás del brillo',
                'intro' => 'Cuatro especialistas, un mismo estándar: tratar cada vehículo como si fuera propio. Conoce a quienes cuidan tu auto en cada visita.',
                'mostrar' => true,
            ],
        ];
    }

    private static function cotiza(): array
    {
        return [
            'seo' => self::seo(
                'Cotiza con nosotros — Carwash El Chinito',
                'Cuéntanos qué necesita tu auto y recibe una cotización rápida de Carwash El Chinito.'
            ),
            'cabecera' => [
                'h1' => 'Cotiza con nosotros',
                'intro' => 'En Carwash El Chinito entendemos que cada vehículo tiene su propia historia y que cada cliente tiene sus propios desafíos. Por eso estamos comprometidos a ofrecerte la mejor atención posible: si tienes alguna necesidad específica para tu auto, no dudes en escribirnos.',
            ],
            'formulario' => [
                'titulo' => 'Cuéntanos sobre tu auto',
                'intro' => 'Completa el formulario y te responderemos a la brevedad con una cotización sin compromiso.',
                'boton' => 'Enviar por WhatsApp',
                'nota' => 'Se abrirá WhatsApp con tu mensaje listo para enviar. No guardamos tus datos en la web.',
            ],
        ];
    }

    private static function legal(string $titulo): array
    {
        return [
            'seo' => self::seo($titulo.' — Carwash El Chinito'),
            'titulo' => $titulo,
            'contenido' => null,
            'actualizado_en' => null,
        ];
    }
}
