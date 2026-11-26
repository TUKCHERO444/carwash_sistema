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

        // Error real: se compara la promesa guardada contra el tiempo de cierre.
        'min_muestras_error' => 20,
        'umbral_deriva' => 0.20,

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

        // Restricciones de signo por dominio: más servicios, más cola, mayor
        // precio y más suciedad no pueden reducir el tiempo; más personal no
        // puede aumentarlo.
        'restricciones_signo' => [
            'n_servicios' => 1,
            'precio' => 1,
            'cola' => 1,
            'finde' => 1,
            'suciedad_normal' => 1,
            'suciedad_muy_sucio' => 1,
            'personal' => -1,
            'trabajadores_asignados' => -1,
            'carga_por_trabajador' => 1,
        ],

        // Niveles declarados en el ticket. El primero es la referencia del
        // one-hot; los demás generan columnas propias.
        'niveles_suciedad' => ['limpio', 'normal', 'muy_sucio'],
    ],

    'demanda' => [
        'horizonte' => 7,
        'estacionalidad' => 7,

        // Por debajo de este mínimo no se estima estacionalidad: se usa
        // media móvil y se declara en la interfaz.
        'min_semanas_modelo' => 6,

        'cache_segundos' => 1800,

        // Traducción a personal: utilización realista y minutos por turno.
        // Obsoletos desde la dotación por día: la fórmula vive en
        // `ia.personal` para que el panel y la columna "Personal" coincidan.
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

    /*
    |----------------------------------------------------------------------
    | Tiempos base por tipo de vehículo
    |----------------------------------------------------------------------
    | Minutos de atención con suciedad normal, antes de sumar servicios,
    | cola, fin de semana y suciedad extraordinaria. El orden de las reglas
    | importa: las más específicas van primero ("pickup doble" antes que
    | "pickup").
    |
    | Rangos investigados (lavado completo exterior + interior):
    |  - Moto: 10-20 min; hatchback/compacto: 25-40; sedán: 30-45;
    |    SUV/pickup: 40-60; SUV grande/van: 50-80.
    |  Fuentes: PROFECO (10 min-2 h según servicio), AutoRivet/CarsBibles
    |  (compactos 10-20, sedanes 15-30, SUV/camionetas 30-60), Brilloo
    |  (sedán 18, SUV 25, camioneta 32 min de bahía).
    */
    'vehiculos' => [
        'base' => [
            ['clave' => 'moto', 'minutos' => 15],
            ['clave' => 'hatchback', 'minutos' => 32],
            ['clave' => 'sedan compacto', 'minutos' => 35],
            ['clave' => 'crossover', 'minutos' => 38],
            ['clave' => 'sedan medio', 'minutos' => 40],
            ['clave' => 'station wagon', 'minutos' => 42],
            ['clave' => 'coupe', 'minutos' => 44],
            ['clave' => 'sedan ejecutivo', 'minutos' => 46],
            ['clave' => 'suv compacta', 'minutos' => 45],
            ['clave' => 'convertible', 'minutos' => 48],
            ['clave' => 'pickup doble', 'minutos' => 58],
            ['clave' => 'pickup', 'minutos' => 50],
            ['clave' => 'suv mediana', 'minutos' => 52],
            ['clave' => 'minivan', 'minutos' => 55],
            ['clave' => 'suv grande', 'minutos' => 60],
            ['clave' => 'van comercial', 'minutos' => 65],
        ],

        // Tipo no reconocido (catálogos personalizados).
        'fallback' => 40,

        // La suciedad no se puede observar desde el sistema: se modela como
        // variable latente. A veces un vehículo chico muy sucio supera a uno
        // grande limpio; eso es realista y el modelo debe convivir con ello.
        'suciedad' => [
            'limpio_hasta' => 0.55,   // 55 %: sin extra
            'normal_hasta' => 0.85,   // 30 %: +8 min
            'extra_normal' => 8,
            'extra_sucio_min' => 18,
            'extra_sucio_max' => 32,
        ],

        // Ruido normal del proceso (minutos).
        'variabilidad' => 5,

        // Mezcla de flota para la demo (pesos sobre 100).
        'flota' => [
            ['clave' => 'moto', 'peso' => 4],
            ['clave' => 'hatchback', 'peso' => 14],
            ['clave' => 'sedan compacto', 'peso' => 20],
            ['clave' => 'crossover', 'peso' => 10],
            ['clave' => 'sedan medio', 'peso' => 10],
            ['clave' => 'suv compacta', 'peso' => 10],
            ['clave' => 'suv mediana', 'peso' => 8],
            ['clave' => 'pickup simple', 'peso' => 6],
            ['clave' => 'pickup doble', 'peso' => 5],
            ['clave' => 'minivan', 'peso' => 5],
            ['clave' => 'suv grande', 'peso' => 4],
            ['clave' => 'van comercial', 'peso' => 4],
        ],
    ],

    /*
    |----------------------------------------------------------------------
    | Motor de cambios de aceite (modelo propio)
    |----------------------------------------------------------------------
    | Mismo núcleo matemático que ETA, pero separado: los cambios usan
    | productos (no servicios) y su distribución de duración es distinta.
    */
    'cambio' => [
        'lambda' => 1.0,
        'min_muestras_modelo' => 150,
        'min_muestras_limitado' => 40,
        'min_muestras_media' => 15,
        'percentil_recorte' => 0.99,
        'cache_segundos' => 600,
        'tabla_base' => ['default' => 50],
        'restricciones_signo' => [
            'n_productos' => 1,
            'total' => 1,
            'cola' => 1,
            'finde' => 1,
            'personal' => -1,
            'trabajadores_asignados' => -1,
            'carga_por_trabajador' => 1,
        ],
        'min_muestras_error' => 20,
        'umbral_deriva' => 0.20,
    ],

    /*
    |----------------------------------------------------------------------
    | Dotación de trabajadores por día
    |----------------------------------------------------------------------
    | Regla única para la columna "Personal" del pronóstico y la sección de
    | dotación. Un solo pool: todos los trabajadores rotan entre lavado y
    | cambio de aceite. El cálculo es demanda prevista × duración media
    | dividido por la capacidad efectiva de un trabajador.
    */
    'personal' => [
        'horas_jornada' => 12,
        'utilizacion' => 0.75,
        'min_semanas' => 6,
        'min_dias_acierto' => 28,
        'margen' => 1,
        'minimo' => 1,
        'maximo' => 99,
        'duracion_base' => 60,
        'dotacion_base' => 2,
        'dias_promedio' => 56,
        'dias_ventana_mae' => 28,
        'umbral_mae' => 1.0,
        'cache_segundos' => 1800,
        'umbral_deriva' => 0.20,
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
        'cambios_base_diaria' => (int) env('IA_SEED_CAMBIOS_DIARIA', 3),
        'clientes_minimos' => (int) env('IA_SEED_CLIENTES', 90),
        'semilla' => (int) env('IA_SEED_SEMILLA', 20261125),
    ],
];
