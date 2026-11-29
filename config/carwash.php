<?php

/*
|--------------------------------------------------------------------------
| Configuración del negocio — sitio público
|--------------------------------------------------------------------------
|
| Datos de identidad y contacto del negocio usados en la página pública
| (cabecera, pie, WhatsApp, redes sociales). Valores por defecto de
| Carwash El Chinito.
|
| FUTURO: estas mismas claves serán editables desde el panel de
| contenidos/personalización (se persistirán en BD y se inyectarán
| aquí o directamente a las vistas). Mientras tanto, centralizar
| aquí evita valores dispersos en las plantillas.
*/

return [

    'nombre' => 'Carwash El Chinito',

    'telefono' => env('CARWASH_TELEFONO', '953 375 434'),

    // Número para el botón flotante de WhatsApp (sin "+", con código de país).
    'telefono_whatsapp' => env('CARWASH_WHATSAPP', '51953375434'),

    // Número que recibe el formulario "Cuéntanos sobre tu auto" (cotizaciones).
    // Si no se define, usa el mismo número del botón flotante.
    'whatsapp_cotizacion' => env(
        'CARWASH_WHATSAPP_COTIZACION',
        env('CARWASH_WHATSAPP', '51953375434')
    ),

    // Ventana mínima entre solicitudes de cotización (por visitante/IP).
    'cotiza_limite_horas' => max(1, (int) env('CARWASH_COTIZA_LIMITE_HORAS', 12)),

    'email' => env('CARWASH_EMAIL', 'contacto@carwashelchinito.com'),

    'direccion' => env('CARWASH_DIRECCION', 'Prol. Av. Bolognesi Lote 07, Prj. Los ARENALES. CHICLAYO'),

    // Horario estándar: todos los días, con cierres excepcionales posibles.
    // Las horas estructuradas se usan para calcular si el local está dentro
    // del horario (el chatbot las combina con el estado de la caja).
    'horario' => env('CARWASH_HORARIO', 'Todos los días · 7:00 a.m. – 6:00 p.m.'),
    'horario_apertura' => env('CARWASH_HORARIO_APERTURA', '07:00'),
    'horario_cierre' => env('CARWASH_HORARIO_CIERRE', '18:00'),

    // Tope de cordura para el precio de lavado cargado en `tipos_vehiculo`.
    // Si un registro supera este monto, se asume que es un dato erróneo
    // (p. ej. el valor del vehículo) y el chatbot no lo cita: pide confirmar
    // por WhatsApp. Con precios reales de lavado (decenas de soles) nunca
    // se activa.
    'lavado_precio_maximo' => (float) env('CARWASH_LAVADO_PRECIO_MAXIMO', 1000),

    // Redes sociales (url) — futuras desde panel
    'redes' => [
        'facebook' => 'https://facebook.com/carwashelchinito',
        'instagram' => 'https://instagram.com/carwashelchinito',
        'youtube' => 'https://youtube.com/@carwashelchinito',
        'tiktok' => 'https://tiktok.com/@carwashelchinito',
    ],

    // Enlaces útiles del pie de página
    'enlaces' => [
        'preguntas-frecuentes' => '#',
        'servicios-empresas' => '#',
        'terminos' => '#',
        'politica-cookies' => '#',
        'libro-reclamaciones' => '#',
    ],

    // Imágenes ilustrativas de "¿Quiénes somos?" (misión y visión).
    // Viven en Cloudinary; la vista les aplica la escala de entrega.
    // FUTURO: reemplazables desde el panel de contenidos.
    'quienes_somos' => [
        'imagen_mision' => env(
            'CARWASH_IMG_MISION',
            'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795810475/carwash/servicios/detallado/detallado-de-interior.jpg'
        ),
        'imagen_vision' => env(
            'CARWASH_IMG_VISION',
            'https://res.cloudinary.com/drm3cfpnm/image/upload/v1795810490/carwash/servicios/detallado/pulido-de-faros.jpg'
        ),
    ],

];
