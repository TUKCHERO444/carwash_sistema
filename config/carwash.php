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

    'telefono' => env('CARWASH_TELEFONO', '955 555 555'),

    // Número para el botón flotante de WhatsApp (sin "+", con código de país).
    'telefono_whatsapp' => env('CARWASH_WHATSAPP', '51932378981'),

    'email' => env('CARWASH_EMAIL', 'contacto@carwashelchinito.com'),

    'direccion' => env('CARWASH_DIRECCION', 'Chaclacayo, Lima, Perú'),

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

];
