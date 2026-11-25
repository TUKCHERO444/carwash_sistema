<?php

/*
|--------------------------------------------------------------------------
| IA operativa (ETA y pronóstico de demanda)
|--------------------------------------------------------------------------
|
| Parámetros de los dos modelos del módulo. No hay dependencias externas:
| todo se calcula en PHP con los datos del propio sistema.
|
| `eta.tabla_base` es el último nivel del fallback (cuando aún no hay
| historia suficiente). Sus claves son ids de `tipos_vehiculo`; `default`
| cubre cualquier id desconocido o nulo.
|
| El tope de `minutos_turno` y `utilizacion` se usan para traducir el
| pronóstico de atenciones a personal sugerido.
|
*/

return [

    // Interruptor general del módulo. En false, los endpoints responden con
    // la estimación base y la pantalla de pronóstico muestra su estado vacío.
    'activo' => (bool) env('IA_ACTIVO', true),

    'eta' => [
        // Regularización ridge. Con p pequeño estabiliza la colinealidad
        // entre precio, tipo de vehículo y cantidad de servicios.
        'lambda' => 1.0,

        // Umbrales de la escalera de fallback (ver documento maestro §6.7).
        'min_muestras_modelo' => 200,
        'min_muestras_limitado' => 40,
        'min_muestras_media' => 15,

        // Recorte de outliers: una orden abierta toda la noche no es una
        // atención representativa.
        'percentil_recorte' => 0.99,

        'cache_segundos' => 600,

        // Cortes de los bloques horarios: 7-10, 10-13, 13-16 y 16-20.
        'bloques_horarios' => [7, 10, 13, 16],

        // Estimación sin historia (minutos). Claves = id de tipo de vehículo.
        'tabla_base' => [
            'default' => 40,
            1 => 30,
            2 => 35,
            3 => 45,
            4 => 50,
        ],

        // Restricciones de signo por dominio: más servicios, más cola y mayor
        // precio no pueden reducir el tiempo; más personal no puede aumentarlo.
        'restricciones_signo' => [
            'n_servicios' => 1,
            'precio' => 1,
            'cola' => 1,
            'finde' => 1,
            'personal' => -1,
        ],
    ],

    'demanda' => [
        'horizonte' => 7,
        'estacionalidad' => 7,

        // Por debajo de este mínimo no se estima estacionalidad: se usa
        // media móvil y se declara en la interfaz.
        'min_semanas_modelo' => 6,

        'cache_segundos' => 1800,

        // Traducción a personal: utilización realista y minutos por turno.
        'utilizacion' => 0.75,
        'minutos_turno' => 480,

        // Feriados peruanos relevantes (formato m-d, sin año).
        'feriados' => [
            '01-01', // Año Nuevo
            '05-01', // Día del Trabajo
            '06-29', // San Pedro y San Pablo
            '07-28', // Fiestas Patrias
            '07-29', // Fiestas Patrias
            '08-30', // Santa Rosa
            '10-08', // Combate de Angamos
            '11-01', // Todos los Santos
            '12-08', // Inmaculada Concepción
            '12-25', // Navidad
        ],

        // Semilla fija para que el bootstrap sea reproducible.
        'semilla_bootstrap' => 20261125,
    ],

    'publico' => [
        // Se aplica literal en la ruta (sobrevive a route:cache).
        'throttle' => '30,1',
        'max_servicios' => 6,
    ],

    /*
    |----------------------------------------------------------------------
    | Datos de demostración (solo local/testing)
    |----------------------------------------------------------------------
    | Parámetros del seeder HistorialIaSeeder. Permiten generar una historia
    | más corta en pruebas sin cambiar el código.
    */
    'demo' => [
        'dias' => (int) env('IA_SEED_DIAS', 300),
        'base_diaria' => (int) env('IA_SEED_BASE_DIARIA', 8),
        'clientes_minimos' => (int) env('IA_SEED_CLIENTES', 90),
        'semilla' => (int) env('IA_SEED_SEMILLA', 20261125),
    ],
];
