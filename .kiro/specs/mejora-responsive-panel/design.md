# Design Document — Mejora responsive del panel

## Overview

La mejora se apoya en tres piezas reutilizables y un conjunto de correcciones puntuales:

1. **Navegación única** (`config/navegacion.php`) consumida por el sidebar (`x-nav-escritorio`) y por la barra móvil + drawer (`x-nav-movil`).
2. **Listado dual** (`x-lista-movil` + `<x-tarjeta-fila>`) para que cada listado operativo tenga tabla en escritorio y tarjetas en móvil, sin duplicar la lógica de datos.
3. **Cabecera, padding y densidad responsive** aplicados de forma transversal.

Decisiones acordadas con el negocio (26/11/2026):

| Decisión | Elección |
| :--- | :--- |
| Navegación móvil | Barra de hasta 3 accesos + menú hamburguesa (drawer) |
| Listados | Tarjetas en móvil + tabla en escritorio |
| Alcance | Componentes nuevos y migración de todo el panel |
| Ancho de escritorio | Sin límite (se mantiene el actual) |
| Marca | "Carwash El Chinito" |
| Git | Sin commits ni ramas; cambios en el working tree |
| Datos | Base local actual, sin borrar ni resembrar |
| Dependencias | Ninguna nueva |
| Documentación | Guías y specs actualizadas |

## Architecture

### Navegación

```
config/navegacion.php
├── x-nav-escritorio   → <nav aria-label="Navegación principal"> (sidebar)
└── x-nav-movil        → barra inferior (3 + Menú) + <aside data-drawer="menu-movil">
```

Esquema de cada grupo:

```php
[
  'clave' => 'ventas',
  'etiqueta' => 'Gestión de Ventas',
  'corto' => 'Ventas',          // etiqueta de la barra inferior
  'icono' => 'ventas',          // components/nav-icono
  'ruta' => 'ventas.index',     // solo grupos sin hijos
  'activo' => ['ventas.*', 'lavados.*', 'cambio-aceite.*'],
  'permiso' => 'acceso-ventas', // string | array (Gate::any)
  'hijos' => [ ... ],
]
```

Los permisos se evalúan con `Gate::any`/`can`, por lo que el rol Administrador conserva su bypass (`Gate::before`). Un grupo con hijos se oculta si el usuario no puede ver ninguno.

### Listado dual

```blade
<x-lista-movil :items="$items" vista="modulo.partials.card" class="mb-4" />

<div class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto">
    <table class="min-w-full divide-y divide-main">...</table>
</div>
```

- `x-lista-movil` recorre el paginador, incluye el partial por registro y pasa `item`, `indice` y `extra`.
- `x-tarjeta-fila` estandariza: título, subtítulo, badge, `<dl>` de datos y fila de acciones.
- Se usa `max-md:hidden` (no `hidden md:block`) para que los buscadores AJAX puedan ocultar/mostrar la tabla con `classList` sin afectar el móvil.
- Los partials conservan los hooks de JS. Se adaptaron `toggle-status.js`, `users/toggle.js`, `trabajadores/index.js` y `stock-modal.js` para actualizar **todas** las representaciones (tabla y tarjeta), no solo `closest('tr')`.

### Navegación móvil

El drawer se implementa con `<details>` para los grupos (sin JS de acordeón) y `resources/js/nav-movil.js` para apertura, cierre, foco y scroll. Se registra como entrada de Vite y se carga en el `<head>` del layout.

### Estilos

- Celdas: `px-4 py-4 md:px-6 md:py-8` / cabeceras `px-4 py-4 md:px-6 md:py-6`.
- Página: `p-4 sm:p-6`; formularios largos `max-w-3xl` + `sm:grid-cols-2`.
- Layout: `h-dvh`, `pb-[calc(4rem+env(safe-area-inset-bottom))]`.
- Impresión: reglas de ticket movidas a `app.css`.
- Modales: `max-h-[85dvh] overflow-y-auto` y bloqueo de `main`.

## Correctness Properties

1. **Sin paneo**: para toda ruta del panel y viewport de 320/390/768 px, `main.scrollWidth === main.clientWidth` (±1 px).
2. **Barra acotada**: el número de elementos interactivos de `nav[aria-label="Navegación móvil"]` es ≤ 4 y ≥ 2.
3. **Paridad**: todo destino del sidebar existe en el drawer móvil.
4. **Sin fugas de tema**: no hay tokens `*-dark` sin el prefijo `dark:`.
5. **Acciones alcanzables**: toda acción visible en escritorio existe en la tarjeta móvil.
6. **Área táctil**: las acciones de tarjeta miden ≥ 44 px.

## Error Handling

| Escenario | Comportamiento |
| :--- | :--- |
| Usuario sin permisos para un grupo | El grupo y sus hijos no se renderizan; la barra conserva Dashboard y Menú |
| Listado vacío | `x-lista-movil` muestra el mensaje vacío con el mismo estilo que la tabla |
| Búsqueda AJAX sin resultados | Se ocultan tabla y tarjetas y se muestra el aviso existente |
| Ambos diálogos abiertos (drawer + modal) | Cada uno restaura el scroll al cerrarse; el último cierre libera `main` |
| Viewport cambia a escritorio con el drawer abierto | `matchMedia` lo cierra |

## Testing Strategy

- **PHPUnit**: `LayoutTest` (estructura base) y `NavegacionMovilTest` (≤4 ítems, drawer, sin `data-persistent`, ARIA).
- **Vitest**: suite existente de funciones puras; `productos/index.js` conserva sus exports.
- **Medición manual repetible**: iframe de 320/390/768 px que compara `main.scrollWidth` con `clientWidth`, cuenta tarjetas y verifica el display de la tabla.
- **Regresión**: `composer run test`, `npm run test`, `npm run build` y recorrido de las rutas migradas.
