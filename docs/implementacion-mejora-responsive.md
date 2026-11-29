# Implementación de la mejora responsive

**Fecha:** 26/11/2026
**Base:** `docs/auditoria-responsive.md` (línea base) y `docs/roadmap-mejora-responsive.md`
**Spec:** `.kiro/specs/mejora-responsive-panel/`

## 1. Resultado

Se ejecutaron las cinco fases del roadmap. El panel deja de panear en todas las rutas medidas, la navegación móvil cabe en 320 px y los listados operativos se leen como tarjetas sin arrastrar tablas de cinco pantallas.

| Métrica | Antes | Después |
| :--- | :--- | :--- |
| Ítems de la barra inferior | 9 (42–49 px cada uno) | **4** (3 accesos + Menú, ~98 px cada uno a 390) |
| Alto del contenido de la barra | 59–105 px en barra de 77 | **64 px exactos en barra de 64** |
| Paneo de página en reportes a 390 | 226–245 px | **0** |
| Paneo de página en reportes a 320 | 309 px | **0** |
| Paneo en Compras a 390 / 320 | 32 / 102 px | **0 / 0** |
| Paneo en Cambio de aceite/create a 390 | 132 px | **0** |
| Tabla de Productos en móvil | 1645 px visibles con scroll | **oculta; 10 tarjetas** |
| Fugas `text-text-secondary-dark` | 57 en 13 vistas | **0** |
| `data-persistent` (menús que no cerraban) | 6 | **0** |
| Padding de celda en móvil | 24 px horizontal / 32 vertical | **16 / 16** |
| Ancho de página | `p-6` fijo | `p-4 sm:p-6` |

Verificación de breakpoints (Productos):

| Viewport | Tarjetas | Tabla | Barra inferior | Sidebar |
| ---: | :---: | :---: | :---: | :---: |
| 390 | visible | oculta | visible | oculta |
| 768 | oculta | visible | visible | oculta |
| 1024 | oculta | visible | oculta | visible |
| 1440 | oculta | visible | oculta | visible |

## 2. Cambios por fase

### F0 · Saneamiento

- `APP_NAME="Carwash El Chinito"` en `.env`, `.env.example` y fallback de `config/app.php`.
- `app.js`: los submenús se cierran al hacer clic fuera, con `Escape` y al hacer scroll; se eliminó la excepción `data-persistent`.
- Reportes: acciones con `flex-wrap` y cabeceras en columna por debajo de `sm`.
- `cambio-aceite/create`: `min-w-0` en el `<fieldset>` (elimina el desborde de 132 px).
- 57 tokens de modo oscuro reemplazados por `text-secondary`.
- `lavados/show`: `overflow-hidden` → `overflow-x-auto`; tablas de auditoría envueltas.
- Eliminado `resources/views/welcome.blade.php`.

### F1 · Navegación móvil

- `config/navegacion.php`: fuente única de grupos, rutas, permisos, iconos y etiquetas cortas.
- `components/nav-icono.blade.php`, `components/nav-escritorio.blade.php`, `components/nav-movil.blade.php`.
- Barra inferior con Dashboard, Ventas, Caja y Menú (se adapta si faltan permisos).
- Drawer accesible: `role="dialog"`, `aria-modal`, `<details>` por grupo, foco atrapado, `Escape`, overlay, scroll de `main` bloqueado y cierre al pasar a escritorio.
- `resources/js/nav-movil.js` registrado en `vite.config.js` y cargado desde el layout.
- Layout: `h-dvh`, `pb-[calc(4rem+env(safe-area-inset-bottom))]`.
- `layouts/app.blade.php` pasó de ~48 KB a ~7 KB (la navegación vive en componentes).
- `tests/Feature/NavegacionMovilTest.php` (4 pruebas).

### F2 · Listados

- Componentes `x-lista-movil` y `x-tarjeta-fila`.
- Tarjetas para: productos, compras, ventas, clientes, vehículos, usuarios, trabajadores, proveedores, lavados y cambio de aceite (index y confirmados), más las colas de pendientes.
- Tabla oculta con `max-md:hidden`; tarjetas visibles por debajo de `md`.
- Búsqueda AJAX de productos actualiza tabla y tarjetas (`buildCard`).
- Hooks JS compartidos entre tabla y tarjeta: `toggle-status.js`, `users/toggle.js`, `trabajadores/index.js`, `stock-modal.js`.
- Celdas compactadas en todas las tablas del panel.

### F3 · Cabeceras, formularios y densidad

- 82 cabeceras de página pasaron a `flex-col sm:flex-row`.
- 85 wrappers de página a `p-4 sm:p-6`.
- Vehículos, trabajadores y servicios: contenedor `max-w-3xl` y rejilla `sm:grid-cols-2`.
- Filtros de compras a ancho completo en móvil.

### F4 · Accesibilidad y cierre

- Acciones de tarjeta con `min-h-11` (44 px).
- Modales: `max-h-[85dvh]` con scroll interno y bloqueo del scroll de `main`.
- Reglas de impresión del ticket de venta movidas a `app.css`.
- `app.css` normalizado a UTF-8 (tenía un byte ANSI que rompía la codificación).
- Guías y specs actualizadas.

## 3. Archivos principales

**Nuevos**

- `config/navegacion.php`
- `resources/views/components/nav-icono.blade.php`
- `resources/views/components/nav-escritorio.blade.php`
- `resources/views/components/nav-movil.blade.php`
- `resources/views/components/lista-movil.blade.php`
- `resources/views/components/tarjeta-fila.blade.php`
- `resources/views/{productos,compras,ventas,clientes,vehiculos,users,trabajadores,proveedores,lavados,cambio-aceite}/partials/card*.blade.php`
- `resources/js/nav-movil.js`
- `tests/Feature/NavegacionMovilTest.php`
- `.kiro/specs/mejora-responsive-panel/`

**Modificados (selección)**

- `resources/views/layouts/app.blade.php`
- `resources/js/app.js`, `modal.js`, `stock-modal.js`, `toggle-status.js`, `users/toggle.js`, `trabajadores/index.js`, `productos/index.js`
- `resources/css/app.css`, `vite.config.js`, `config/app.php`, `.env`, `.env.example`
- `resources/views/reportes/partials/acciones.blade.php` y cabeceras de reportes
- Vistas de listados y formularios del panel (padding, cabeceras, tarjetas)
- `.kiro/specs/responsive-layout/{requirements,design}.md`, `.kiro/reajuste-listados.md`, `docs/guia-estilo-ui-ux.md`

## 4. Validación (primera iteración)

- `composer run test`: suite completa en verde (1086 pruebas).
- `npm run test`: 145 pruebas JS en verde.
- `npm run build`: compila sin errores.
- Medición con iframe a 320/390/768: `main.scrollWidth === main.clientWidth` en dashboard, ventas, productos, compras, clientes, cambio-aceite/create y los tres reportes medidos; 0 paneo.
- Drawer verificado a 390: 320 px de ancho, overlay activo, `main` bloqueado, foco dentro, `aria-expanded="true"`; cierre con `Escape` y overlay.
- Tarjetas verificadas: 10 por página, tabla con `display: none`, acciones de 40 → 44 px.

## 5. Iteración 2 — catálogos de gestión (26/11/2026)

Tras la revisión del patrón se aplicó la **Opción A**: unificar todos los listados con acciones de escritura.

| Módulo | Ratio previo a 390 | Ahora |
| --- | ---: | --- |
| Servicios | 2,79× | 10 tarjetas, tabla oculta |
| Marcas | 1,80× | 10 tarjetas, tabla oculta |
| Categorías | 1,76× | 8 tarjetas, tabla oculta |
| Tipos de vehículo | 1,57× | 10 tarjetas, tabla oculta |
| Métodos de pago | 1,53× | 3 tarjetas, tabla oculta |
| Roles | 1,28× | 3 tarjetas, tabla oculta |

- Nuevos partials: `tipos-vehiculo`, `metodos-pago`, `servicios`, `roles`, `categorias` y `marcas` (`partials/card.blade.php`).
- **AJAX:** `CategoriaController@buscar` y `MarcaController@buscar` devuelven `html_tarjetas`; `utils/buscador-lista.js` acepta `tarjetasId`, sincroniza ambos contenedores, oculta las tarjetas sin resultados y las restaura al vaciar el campo.
- Servicios conserva el toggle de estado: la tarjeta lleva `data-fila` y `data-badge`, por lo que el badge se actualiza igual que en la tabla.
- Roles protegido (Administrador) se muestra como badge "Protegido" y sin acciones de edición/eliminación.
- Verificado a 390 px: los seis módulos muestran tarjetas, ocultan la tabla y no producen paneo. Búsqueda de Categorías y Marcas probada con resultados, sin resultados y restauración.
- Se corrigió además la única cabecera de listado que quedaba fija (**Historial de Cajas**) y los paddings pendientes de Caja (panel, detalle, panel operativo) y Pronóstico IA.

Con esta iteración, las tablas quedan reservadas a consulta/auditoría: Kardex, Historial de cajas, Auditoría, Reportes, Ajustes de inventario y Devoluciones.

## 6. Validación (actualizada)

- `php artisan test`: suite completa en verde.
- `npm run test`: 145 pruebas JS en verde.
- `npm run build`: compila sin errores.
- Medición a 390 px: 0 paneo en los 20 listados migrados; tarjetas visibles y tabla oculta por debajo de `md`.

## 7. Decisiones y pendientes

- **Ancho de escritorio:** se mantiene sin límite por decisión del negocio; no se aplicó `max-w-[1440px]`.
- **Tablas de consulta:** kardex, historial de caja, devoluciones, ajustes, roles y reportes conservan scroll interno compacto en lugar de tarjetas, porque no son pantallas de decisión.
- **Vistas no enrutadas:** `lavados/index` y `cambio-aceite/index` no se renderizan (el índice real usa `pendientes`); se migraron igual para el futuro.
- **Capturas:** el entorno de navegador dejó de permitir capturas al final del trabajo; la evidencia nueva es numérica (tablas de este documento). Las capturas de la línea base siguen en `docs/auditoria-responsive/`.
- **Regresión visual automatizada:** no se añadió Playwright por decisión de no sumar dependencias.
