<?php

/*
|--------------------------------------------------------------------------
| Navegación del panel
|--------------------------------------------------------------------------
|
| Fuente única de los enlaces del panel interno. La consumen el sidebar de
| escritorio (components/nav-escritorio) y la barra móvil + drawer
| (components/nav-movil). Cada grupo puede declarar:
|
|   clave     Identificador estable (usado por el dropdown de escritorio).
|   etiqueta  Texto visible.
|   icono     Nombre del icono en components/nav-icono.
|   ruta      Nombre de ruta (solo grupos sin hijos).
|   activo    Ruta(s) que marcan el grupo como activo (routeIs).
|   permiso   Permiso requerido; acepta string o array (basta uno).
|   hijos     Enlaces internos, con su propio permiso/activo opcional.
|
| El orden de este array es el orden de la navegación.
|
*/

return [
    [
        'clave' => 'dashboard',
        'etiqueta' => 'Dashboard',
        'corto' => 'Dashboard',
        'ruta' => 'dashboard',
        'icono' => 'dashboard',
        'activo' => ['dashboard'],
        'permiso' => null,
    ],
    [
        'clave' => 'caja',
        'etiqueta' => 'Caja',
        'corto' => 'Caja',
        'ruta' => 'caja.index',
        'icono' => 'caja',
        'activo' => ['caja.*'],
        'permiso' => 'acceso-caja',
    ],
    [
        'clave' => 'ventas',
        'etiqueta' => 'Gestión de Ventas',
        'corto' => 'Ventas',
        'icono' => 'ventas',
        'activo' => ['ventas.*', 'lavados.*', 'cambio-aceite.*'],
        'permiso' => 'acceso-ventas',
        'hijos' => [
            ['etiqueta' => 'Ventas', 'ruta' => 'ventas.index', 'activo' => ['ventas.*']],
            ['etiqueta' => 'Lavados', 'ruta' => 'lavados.index', 'activo' => ['lavados.*']],
            ['etiqueta' => 'Cambio de Aceite', 'ruta' => 'cambio-aceite.index', 'activo' => ['cambio-aceite.*']],
        ],
    ],
    [
        'clave' => 'usuarios',
        'etiqueta' => 'Gestión de usuarios',
        'icono' => 'usuarios',
        'activo' => ['users.*', 'roles.*', 'trabajadores.*', 'asistencia.*'],
        'permiso' => ['acceso-usuarios', 'acceso-roles', 'acceso-trabajadores', 'acceso-asistencia'],
        'hijos' => [
            ['etiqueta' => 'Usuarios', 'ruta' => 'users.index', 'activo' => ['users.*'], 'permiso' => 'acceso-usuarios'],
            ['etiqueta' => 'Roles', 'ruta' => 'roles.index', 'activo' => ['roles.*'], 'permiso' => 'acceso-roles'],
            ['etiqueta' => 'Trabajadores', 'ruta' => 'trabajadores.index', 'activo' => ['trabajadores.*'], 'permiso' => 'acceso-trabajadores'],
            ['etiqueta' => 'Asistencia', 'ruta' => 'asistencia.index', 'activo' => ['asistencia.*'], 'permiso' => 'acceso-asistencia'],
        ],
    ],
    [
        'clave' => 'productos',
        'etiqueta' => 'Gestión de productos',
        'corto' => 'Productos',
        'icono' => 'productos',
        'activo' => ['productos.*', 'categorias.*', 'marcas.*'],
        'permiso' => 'acceso-inventario',
        'hijos' => [
            ['etiqueta' => 'Productos', 'ruta' => 'productos.index', 'activo' => ['productos.*']],
            ['etiqueta' => 'Categorías', 'ruta' => 'categorias.index', 'activo' => ['categorias.*']],
            ['etiqueta' => 'Marcas', 'ruta' => 'marcas.index', 'activo' => ['marcas.*']],
        ],
    ],
    [
        'clave' => 'administrativa',
        'etiqueta' => 'Gestión Administrativa',
        'icono' => 'administrativa',
        'activo' => [
            'tipos-vehiculo.*', 'vehiculos.*', 'metodos-pago.*', 'servicios.*',
            'clientes.*', 'proveedores.*', 'compras.*', 'ajustes.*',
        ],
        'permiso' => [
            'acceso-tipos-vehiculo', 'acceso-vehiculos', 'acceso-metodos-pago', 'acceso-servicios',
            'acceso-clientes', 'acceso-proveedores', 'acceso-compras', 'acceso-ajustes',
        ],
        'hijos' => [
            ['etiqueta' => 'Tipos de vehículo', 'ruta' => 'tipos-vehiculo.index', 'activo' => ['tipos-vehiculo.*'], 'permiso' => 'acceso-tipos-vehiculo'],
            ['etiqueta' => 'Servicios', 'ruta' => 'servicios.index', 'activo' => ['servicios.*'], 'permiso' => 'acceso-servicios'],
            ['etiqueta' => 'Clientes', 'ruta' => 'clientes.index', 'activo' => ['clientes.*'], 'permiso' => 'acceso-clientes'],
            ['etiqueta' => 'Vehículos', 'ruta' => 'vehiculos.index', 'activo' => ['vehiculos.*'], 'permiso' => 'acceso-vehiculos'],
            ['etiqueta' => 'Métodos de pago', 'ruta' => 'metodos-pago.index', 'activo' => ['metodos-pago.*'], 'permiso' => 'acceso-metodos-pago'],
            ['etiqueta' => 'Proveedores', 'ruta' => 'proveedores.index', 'activo' => ['proveedores.*'], 'permiso' => 'acceso-proveedores'],
            ['etiqueta' => 'Ajustes', 'ruta' => 'ajustes.index', 'activo' => ['ajustes.*'], 'permiso' => 'acceso-ajustes'],
            ['etiqueta' => 'Compras', 'ruta' => 'compras.index', 'activo' => ['compras.*'], 'permiso' => 'acceso-compras'],
        ],
    ],
    [
        'clave' => 'ia',
        'etiqueta' => 'IA operativa',
        'corto' => 'IA',
        'ruta' => 'ia.pronostico',
        'icono' => 'ia',
        'activo' => ['ia.*'],
        'permiso' => 'ver-ia',
    ],
    [
        'clave' => 'sitio-web',
        'etiqueta' => 'Sitio web',
        'icono' => 'sitio-web',
        'activo' => ['sitio-web.*', 'contenido-web.*'],
        'permiso' => ['ver-sitio-web', 'acceso-contenido-web'],
        'hijos' => [
            ['etiqueta' => 'Mi sitio', 'ruta' => 'sitio-web.index', 'activo' => ['sitio-web.index'], 'permiso' => ['ver-sitio-web', 'acceso-contenido-web']],
            ['etiqueta' => 'Identidad y contacto', 'ruta' => 'sitio-web.identidad', 'activo' => ['sitio-web.identidad'], 'permiso' => ['ver-sitio-web', 'acceso-contenido-web']],
            ['etiqueta' => 'Navegación y pie', 'ruta' => 'sitio-web.navegacion', 'activo' => ['sitio-web.navegacion'], 'permiso' => ['ver-sitio-web', 'acceso-contenido-web']],
            ['etiqueta' => 'Vitrina', 'ruta' => 'sitio-web.vitrina', 'activo' => ['sitio-web.vitrina'], 'permiso' => ['ver-sitio-web', 'acceso-contenido-web']],
            ['etiqueta' => 'Equipo', 'ruta' => 'sitio-web.equipo', 'activo' => ['sitio-web.equipo'], 'permiso' => ['ver-sitio-web', 'acceso-contenido-web']],
        ],
    ],
    [
        'clave' => 'auditoria',
        'etiqueta' => 'Auditoría',
        'icono' => 'auditoria',
        'activo' => ['kardex.*', 'auditoria.*', 'reportes.*'],
        'permiso' => ['acceso-auditoria', 'acceso-reportes'],
        'hijos' => [
            ['etiqueta' => 'Kardex', 'ruta' => 'kardex.index', 'activo' => ['kardex.*'], 'permiso' => 'acceso-auditoria'],
            ['etiqueta' => 'Acciones', 'ruta' => 'auditoria.acciones.index', 'activo' => ['auditoria.acciones.*'], 'permiso' => 'acceso-auditoria'],
            ['etiqueta' => 'Resumen de reportes', 'ruta' => 'reportes.index', 'activo' => ['reportes.*'], 'permiso' => 'acceso-reportes'],
        ],
    ],
];
