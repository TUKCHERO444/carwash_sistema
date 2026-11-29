# Plan de Implementación — Mejora responsive del panel

## Descripción general

Ejecuta el roadmap `docs/roadmap-mejora-responsive.md` en cinco fases: saneamiento (F0), navegación móvil (F1), listados (F2), cabeceras/formularios (F3) y accesibilidad/pulido (F4). Cada tarea referencia los requisitos de `requirements.md` y se valida con medición a 320/390/768 px más la suite de pruebas.

## Tareas

- [x] 1. F0 · Saneamiento
  - [x] 1.1 `APP_NAME="Carwash El Chinito"` en `.env`, `.env.example` y fallback de `config/app.php`. _Requirements: 1.6_
  - [x] 1.2 Cerrar submenús al hacer clic fuera, con `Escape` y al hacer scroll; eliminar `data-persistent` del layout. _Requirements: 1.2_
  - [x] 1.3 Acciones de reportes con `flex-wrap`; cabeceras de reportes en columna por debajo de `sm`. _Requirements: 1.1, 4.1_
  - [x] 1.4 `min-w-0` en el `<fieldset>` de `cambio-aceite/create`. _Requirements: 1.3_
  - [x] 1.5 57 fugas de `text-text-secondary-dark` reemplazadas por `text-secondary` (13 vistas). _Requirements: 1.4_
  - [x] 1.6 `overflow-hidden` → `overflow-x-auto` en `lavados/show`; wrappers en `auditoria/acciones/show`. _Requirements: 1.5_
  - [x] 1.7 Eliminar `resources/views/welcome.blade.php`. _Requirements: 6_

- [x] 2. F1 · Navegación móvil
  - [x] 2.1 `config/navegacion.php` con grupos, permisos, rutas, iconos y etiquetas cortas. _Requirements: 2.5_
  - [x] 2.2 `components/nav-icono.blade.php` con el set de iconos del panel. _Requirements: 2.5_
  - [x] 2.3 `components/nav-escritorio.blade.php` (sidebar desde configuración). _Requirements: 2.5_
  - [x] 2.4 `components/nav-movil.blade.php`: barra de hasta 3 accesos + Menú y drawer con `<details>`, tema y logout. _Requirements: 2.1, 2.2, 2.3_
  - [x] 2.5 `resources/js/nav-movil.js`: apertura, foco, Escape, overlay, bloqueo de `main` y cierre al pasar a escritorio. _Requirements: 2.3_
  - [x] 2.6 Layout: `h-dvh`, padding inferior con safe-area, `@vite` del módulo y entrada en `vite.config.js`. _Requirements: 2.4_
  - [x] 2.7 `tests/Feature/NavegacionMovilTest.php`: ≤4 ítems, drawer completo, sin `data-persistent`, ARIA. _Requirements: 2.1–2.3_
  - [x] 2.8 Enmendar `.kiro/specs/responsive-layout` (Requisito 3.3, Property 4, content area). _Requirements: 6.1_

- [x] 3. F2 · Listados
  - [x] 3.1 `components/lista-movil.blade.php` y `components/tarjeta-fila.blade.php`. _Requirements: 3.1, 3.2_
  - [x] 3.2 Partials de tarjeta para productos, compras, ventas, clientes, vehículos, usuarios, trabajadores, proveedores, lavados y cambio de aceite. _Requirements: 3.1, 3.2_
  - [x] 3.3 Tabla oculta en móvil con `max-md:hidden` y tarjetas visibles por debajo de `md`. _Requirements: 3.1_
  - [x] 3.4 Hooks JS compartidos: `toggle-status.js`, `users/toggle.js`, `trabajadores/index.js`, `stock-modal.js`. _Requirements: 3.3_
  - [x] 3.5 Búsqueda AJAX de productos actualiza tabla y tarjetas (incluye `buildCard`). _Requirements: 3.3_
  - [x] 3.6 Compactar celdas de todas las tablas (`py-4 md:py-8`). _Requirements: 4.3_
  - [x] 3.7 Actualizar `.kiro/reajuste-listados.md` y `docs/guia-estilo-ui-ux.md §6.3`. _Requirements: 6.2_

- [x] 4. F3 · Cabeceras, formularios y densidad
  - [x] 4.1 Cabeceras `flex-col sm:flex-row` en listados, formularios y reportes. _Requirements: 4.1_
  - [x] 4.2 Padding de página `p-4 sm:p-6` en las vistas del panel. _Requirements: 4.2_
  - [x] 4.3 Formularios largos (vehículos, trabajadores, servicios) a dos columnas desde `sm` con `max-w-3xl`. _Requirements: 4.4_
  - [x] 4.4 Filtros de compras con `w-full` en móvil. _Requirements: 4.5_
  - [x] 4.5 Ancho de escritorio sin límite (decisión del negocio); se documenta como criterio. _Requirements: 4_

- [x] 5. F4 · Accesibilidad, modales y cierre
  - [x] 5.1 Acciones de tarjeta con `min-h-11` (44 px). _Requirements: 5.1_
  - [x] 5.2 Modales con `max-h-[85dvh]`, scroll interno y bloqueo del scroll de `main`. _Requirements: 5.2_
  - [x] 5.3 Reglas de impresión del ticket de venta movidas a `app.css`; `app.css` normalizado a UTF-8. _Requirements: 5_
  - [x] 5.4 Verificación de contraste de las fugas de tema corregidas. _Requirements: 5.4_
  - [x] 5.5 Medición final y capturas/registro en `docs/implementacion-mejora-responsive.md`. _Requirements: 6.4_
  - [x] 5.6 `composer run test`, `npm run test` y `npm run build` en verde. _Requirements: 3.3, 5_

- [x] 6. Iteración 2 · Catálogos de gestión (decisión: Opción A)
  - [x] 6.1 Tarjetas para Tipos de vehículo, Métodos de pago, Servicios y Roles. _Requirements: 3.1, 3.2_
  - [x] 6.2 Tarjetas para Categorías y Marcas. _Requirements: 3.1, 3.2_
  - [x] 6.3 Endpoints `categorias.buscar` y `marcas.buscar` devuelven `html_tarjetas`. _Requirements: 3.3_
  - [x] 6.4 `utils/buscador-lista.js` sincroniza tabla y tarjetas, y restaura ambas al limpiar la búsqueda. _Requirements: 3.3_
  - [x] 6.5 Regla de decisión documentada en las guías y verificación a 390 px de los seis módulos. _Requirements: 6.2, 6.3_

## Checkpoints

1. **F0**: los doce reportes dejan de panear y los menús se cierran.
2. **F1**: barra de 4 elementos y drawer operable a 320/390 px.
3. **F2**: diez módulos con tarjetas y tabla, sin paneo.
4. **F3**: cero cabeceras comprimidas; formularios largos a dos columnas.
5. **F4**: suite completa verde, modales y touch cerrados.

## Notas

- Las vistas `lavados/index` y `cambio-aceite/index` no están enrutadas (el índice real renderiza `pendientes`); se migraron igual para cuando se usen.
- Las tablas de consulta (kardex, historial de caja, reportes) conservan scroll interno: no son pantallas de decisión y las tarjetas añadirían ruido.
- No se añadieron dependencias de QA; la medición se hizo con un iframe temporal (eliminado del repositorio).
