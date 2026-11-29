# Plan de implementación — `sitio-web-editor`

## Fase 0 — Fundaciones

- [x] Migración `sitio_paginas`, `sitio_versiones`, `sitio_medios`, `sitio_ajustes` y `equipo_web`.
- [x] Columnas `visible_web`, `orden`, `icono`, `imagen` en categorías; `visible_web`, `orden` en marcas.
- [x] Modelos en `app/Models/Sitio/*`.
- [x] `SitioDefaults` con el contenido actual del sitio.
- [x] `SitioWebService`, `SitioBorradorService`, `PublicadorService`, `BloqueRegistry`, `SanitizadorContenido`.
- [x] `SitioWebSeeder` idempotente y registro en `DatabaseSeeder`.
- [x] Permisos `ver-sitio-web`, `editar-sitio-web`, `publicar-sitio-web`.
- [x] Vista previa firmada y `noindex`.

## Fase 1 — Mi sitio + identidad

- [x] Dashboard con estado, checklist y tarjetas por página.
- [x] Identidad, contacto, WhatsApp, dirección, redes, logo y favicon.
- [x] Horario por día y texto público.
- [x] Header, footer, botón flotante, chatbot, cotiza y legales leyendo del panel.
- [x] Ajustes con borrador y publicación.

## Fase 2 — Editor de inicio

- [x] Editor de tres columnas con iframe.
- [x] Bloques: portada, marcas, servicios, franja, productos, video y sellos.
- [x] Arrastre y botones para ordenar; visibilidad.
- [x] Autoguardado, publicar, descartar, historial y restaurar.
- [x] Vista previa que se recarga al guardar y bloquea navegación.
- [x] Refactor de `publica/inicio.blade.php` a partials por bloque.

## Fase 3 — Vitrina

- [x] Selección y orden de servicios (3) y productos (6) destacados.
- [x] Categorías: visibilidad, orden, ícono e imagen.
- [x] Marcas: visibilidad y orden.
- [x] Respaldo automático cuando no hay selección.

## Fase 4 — Quiénes somos

- [x] Historia, misión/visión, imágenes, cita, valores y encabezados del equipo.
- [x] `equipo_web` con CRUD, foto, ícono, visibilidad y orden.
- [x] Respaldo con el equipo inicial si la tabla está vacía.

## Fase 5 — Legales, SEO y calidad

- [x] Editor legal con HTML sanitizado y variables.
- [x] Cargar texto base del sistema y restaurarlo.
- [x] SEO por página (título, descripción, imagen, robots) y vista previa.
- [x] Open Graph, canonical y `noindex` en previews.
- [x] `sitemap.xml` y `robots.txt` con referencia al sitemap.
- [x] Checklist de calidad en el dashboard.

## Retiro del módulo anterior

- [x] Eliminar el controlador, la vista, el JS y la entrada de Vite de `contenido-web`.
- [x] Quitar el enlace “Contenido (versión anterior)” del menú.
- [x] Redirigir `GET /contenido-web` a `/sitio-web` y retirar el `PUT`.
- [x] Eliminar sus tests y reemplazarlos por `ContenidoWebRetiradoTest`.
- [x] Eliminar la tabla legada: migración de importación + `drop` y limpieza de modelo/servicio/auditoría.
- [x] Verificar que `Schema::hasTable('contenido_web')` sea falso en instalaciones nuevas.

## Enlaces legales fijos

- [x] La columna “Legal” del pie se genera desde `SitioDefaults::enlacesLegales()`.
- [x] El editor no muestra ni permite editar los route names legales (`publica.terminos`, `publica.privacidad`, `publica.reclamaciones`).
- [x] La web siempre renderiza los tres enlaces legales, aunque el JSON guardado esté vacío o manipulado.
- [x] Los demás enlaces del pie siguen siendo editables.

## Selector de destinos

- [x] Menú y pie usan un `<select>` de páginas (`BloqueRegistry::destinosEditables()`), no un campo de route name.
- [x] El JS sincroniza el destino con un input oculto y muestra el campo adecuado (página, WhatsApp, URL o sección).
- [x] El controlador descarta destinos inválidos y URLs que no sean http(s).
- [x] Se conserva el submenú de Productos al guardar el menú.

## Pruebas y verificación

- [x] `tests/Feature/SitioWeb/SitioWebTest.php`.
- [x] `tests/Feature/SitioWeb/SitioWebPropertyTest.php`.
- [x] Suite completa de PHPUnit en verde.
- [x] `npm run test` y `npm run build`.
- [x] Pint.

## Pendiente / futuras iteraciones

- [ ] Programar publicaciones y modo mantenimiento (fase 6).
- [ ] Roles “Editor web” y “Publicador” preconfigurados.
- [ ] Miniaturas reales de cada página en el dashboard.
- [ ] Redirecciones 301 al renombrar páginas.
- [ ] Cambio de colores de marca con verificación de contraste.
