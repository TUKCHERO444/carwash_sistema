# Auditoría de diseño responsive y sistema visual

> **Estado:** auditoría previa a la implementación (26/11/2026). Las correcciones aplicadas y su verificación están en
> `docs/implementacion-mejora-responsive.md`. Este documento se conserva como línea base y evidencia del problema.

**Proyecto:** Carwash El Chinito — panel interno + sitio público
**Fecha:** 26/11/2026
**Alcance:** 182 archivos `.blade.php`, `resources/css`, `resources/js`, layout raíz y navegación
**Documentos de referencia revisados:** `.kiro/specs/responsive-layout/*`, `docs/guia-estilo-ui-ux.md`, `.kiro/guia-modo-oscuro.md`, `.kiro/reajuste-listados.md`

---

## 1. Resumen ejecutivo

El sistema es **funcional en escritorio** y tiene una base técnica correcta: Tailwind CSS 4 compilado con Vite (sin CDN), tokens semánticos de color, modo oscuro por clase, un layout único para todo el panel y un sitio público con identidad propia.

El problema no es "falta de Tailwind", es que **el panel se diseñó para escritorio y se adaptó al móvil solo con dos piezas** (ocultar el sidebar y mostrar una barra inferior). No hay un patrón responsive de contenido: tablas, cabeceras, formularios y menús conservan medidas de escritorio.

**Veredicto por dispositivo:**

| Contexto | Estado | Comentario |
| :--- | :--- | :--- |
| Escritorio ≥ 1280 px | Aceptable | Sólido y consistente, pero sin ancho máximo: en 1920/2560 px todo se estira |
| Laptop 1024–1279 px | Aceptable | Sidebar visible, contenido correcto |
| Tablet 640–1023 px | Regular | Barra inferior con 9 ítems; tablas de 3–5× el ancho |
| Móvil 360–430 px | **Deficiente** | Fallos funcionales: botones fuera de pantalla, menús que no se cierran, etiquetas superpuestas |
| Móvil ≤ 320 px | **Roto** | Paneo horizontal de hasta 309 px en reportes |

**Los cuatro bloqueadores que hay que resolver primero:**

1. **La barra inferior móvil no cabe.** Tiene 9 ítems (Dashboard, Caja, Ventas, Usuarios, Productos, Gestión Adm., Sitio web, Auditoría, Tema) en 375–390 px: 42–49 px por ítem. Las etiquetas de 10 px se parten en 2–3 líneas y miden 90–105 px dentro de una barra de 77 px, así que **se desbordan y se superponen con los iconos y con el contenido**. Es el defecto más visible de todo el sistema.
2. **Los submenús móviles quedan abiertos permanentemente.** En cualquier ruta activa el *drop-up* se abre solo y no se cierra al tocar fuera (`data-persistent`), tapando el contenido. Además está centrado respecto al ítem, no al viewport: en los ítems de la derecha se sale 20 px de la pantalla.
3. **Reportes hace paneo horizontal de toda la página.** En `/reportes/operativo`, `/reportes/ingresos` y `/reportes/inventario` el bloque de acciones (Reportes · Imprimir · CSV · PDF) mide 601–620 px: los botones **Exportar CSV** y **Exportar PDF quedan fuera de la pantalla** y solo se alcanzan arrastrando la página lateralmente. Medido: 239–245 px de desborde a 390 px y hasta 309 px a 320 px.
4. **Las tablas de inventario y compras son inutilizables en móvil.** Productos tiene 10 columnas y mide **1645 px** dentro de un contenedor de 325 px (**5,1×**); Compras 1423 px (**4,4×**); Ventas 1051 px (**3,2×**). El scroll horizontal existe, pero encontrar un dato obliga a arrastrar varias pantallas por fila.

**Causas raíz (no son 182 problemas distintos):**

- **47 de las 89 vistas del panel no tienen NI UN prefijo responsive**; **71 tienen 3 o menos**. El layout base es de una columna fija y nadie lo revisó a 390 px.
- **86 wrappers de página usan `p-6` fijo** y ninguno usa padding responsive (`p-4 sm:p-6`); el único del proyecto está dentro del calendario de Asistencia. A 320 px son 48 px de padding (15 % del ancho).
- Las cabeceras de página son `flex items-center justify-between` sin `flex-wrap` ni variante móvil; con 3–4 acciones no caben.
- El sistema de tablas es "una tabla de escritorio con scroll": `393` celdas con `whitespace-nowrap`, `416` celdas con `py-8` y `414` cabeceras con `py-6`. La densidad táctil que fijó `.kiro/reajuste-listados.md` se aplicó también al móvil, donde multiplica el ancho y el alto.
- El "responsive" se resolvió por vista y por parche: no existe un componente de tabla, de cabecera ni de listado móvil reutilizable.

---

## 2. Metodología

### 2.1 Análisis estático (182 vistas)

Se midió cada archivo: prefijos responsive (`sm:` `md:` `lg:` `xl:` `2xl:`), `<table>`, `overflow-x-auto`, `overflow-hidden`, `whitespace-nowrap`, `min-w-*`, anchos fijos `w-[...]`, `p-6`, `<script>` inline y `@vite`. El inventario completo está en **`docs/auditoria-responsive-inventario.md`**.

Totales del panel:

| Métrica | Valor |
| :--- | ---: |
| Archivos `.blade.php` | 182 |
| Vistas del panel (`@extends('layouts.app')`) | 89 |
| Vistas del panel con **0** prefijos responsive | 47 |
| Vistas del panel con **≤ 3** prefijos | 71 |
| Prefijos `sm:` / `md:` / `lg:` en todo el proyecto | 355 / 40 / 107 |
| Vistas con `<table>` | 90 |
| Tablas sin `overflow-x-auto` | 19 (17 son PDF/ticket; 2 reales) |
| Celdas con `whitespace-nowrap` | 393 |
| Celdas con `py-8` / cabeceras con `py-6` | 416 / 414 |
| Wrappers de página con `p-6` fijo | 86 (ninguno con variante responsive) |
| Vistas que limitan ancho con `max-w-7xl` | 3 (todas de Caja) |
| Fugas de tema: `text-text-secondary-dark` sin `dark:` | 57 en 13 vistas |

### 2.2 Verificación en navegador

Se levantó la aplicación (`php artisan serve`), se inició sesión como administrador y se cargó cada vista dentro de un iframe de 320 px, 390 px y 768 px para medir:

- `main.scrollWidth` vs `main.clientWidth` (¿la página entera panea?),
- ancho de cada `<table>` vs su contenedor (factor de scroll),
- elementos cuyo borde derecho excede el viewport,
- geometría real de la barra inferior (ítems, alto, desborde de etiquetas).

Capturas de evidencia en `docs/auditoria-responsive/`:

![Dashboard a 390 px: barra inferior con 9 ítems y etiquetas partidas](auditoria-responsive/01-dashboard-390.jpeg)

![Ventas a 390 px: tabla de 3,2x y submenú abierto sobre el contenido](auditoria-responsive/02-ventas-390.jpeg)

![Reporte operativo a 390 px: Exportar CSV y PDF fuera de pantalla](auditoria-responsive/03-reporte-operativo-390.jpeg)

### 2.3 Alcance no cubierto

- No se probó en dispositivos físicos ni Safari iOS (sí se razonó sobre `safe-area-inset` y `100vh`).
- No se midió contraste con herramienta automática; el dato de contraste es calculado sobre los hex del tema.
- Los PDF (`reportes/pdf/*`) y tickets se revisaron como flujo de impresión, no como pantalla.

---

## 3. Arquitectura visual actual

### 3.1 Dos sistemas de estilos conviviendo

| Sistema | Archivo | Alcance | Estado |
| :--- | :--- | :--- | :--- |
| Panel interno | `resources/css/app.css` | `@theme` + `@layer components` + variante `dark` | Coherente en tokens, débil en responsive |
| Sitio público | `resources/css/publica/publica.css` | Variables `--cw-*`, clases `.cw-*`, animaciones | **El más maduro del proyecto** |

`app.css` define tokens de color (`--color-background-dark`, `--color-surface-dark`, etc.) y 8 clases semánticas (`bg-surface`, `text-primary`, `text-secondary`, `border-main`, `divide-main`, `input-main`, `input-error`, `label-main`). Es una buena base: **el problema no está en los tokens, está en el layout y en las medidas**.

`publica.css` añade scrollers con *snap*, menú móvil, chatbot, WhatsApp flotante y animaciones con `prefers-reduced-motion`. En las mediciones, **el sitio público no panea a 390 px en ninguna de sus 5 páginas principales**. Es el patrón a replicar.

### 3.2 Estructura del layout

```
body (flex, h-screen, overflow-hidden)
├── aside.hidden.lg:flex.w-64        → sidebar escritorio (9 grupos, submenús)
├── main.flex-1.overflow-y-auto      → @yield('content') + pb-[77px]
└── nav.lg:hidden.fixed.bottom-0     → barra inferior (9 ítems) + drop-ups
```

Observaciones estructurales:

- El scroll vive en `<main>`, no en `<body>`. Esto es correcto para el sidebar fijo, pero **rompe el bloqueo de scroll de los modales**: `modal.js` hace `document.body.style.overflow = 'hidden'`, y el `body` ya es `overflow-hidden`; el `<main>` sigue scrolleando por detrás del overlay táctil.
- `h-screen` (100vh) no contempla las barras dinámicas de los navegadores móviles; `h-dvh` es lo correcto.
- `pb-[77px]` coincide exactamente con el alto de la barra, pero **no reserva `env(safe-area-inset-bottom)`**: en iPhone con indicador de inicio, la barra queda parcialmente bajo el gesto del sistema.
- El `<title>` es `config('app.name')` y `APP_NAME=Laravel`: **todas las pestañas dicen "Laravel"**.

### 3.3 Navegación: el diseño no escala

El spec `.kiro/specs/responsive-layout/requirements.md` (Requisito 3.3) exige **paridad funcional** entre sidebar y barra inferior. Esa decisión, correcta en 2023, es la que rompe el móvil hoy: el sidebar tiene **8 accesos de primer nivel + tema = 9**, y una barra inferior debe tener 4–5 como máximo.

Medición real a 390 px (`layouts/app.blade.php`, líneas 358–677):

| Ítem | Ancho | Alto del contenido | Alto de barra |
| :--- | ---: | ---: | ---: |
| Dashboard | 49 px | 59 px | 77 px |
| Caja | 42 px | 59 px | 77 px |
| Ventas (con chevron) | 42 px | 75 px | 77 px |
| Gestión de usuarios | 42 px | **105 px** | 77 px |
| Gestión de productos | 46 px | **105 px** | 77 px |
| Gestión Adm. | 42 px | **90 px** | 77 px |
| Sitio web | 42 px | 75 px | 77 px |
| Auditoría | 42 px | 75 px | 77 px |
| Tema | 42 px | 59 px | 77 px |

Con `items-center` y sin `overflow-hidden`, los ítems de 90–105 px **se salen 7–14 px por arriba y por abajo** de la barra: el texto se dibuja sobre el contenido de la página (ver captura 01).

Y el submenú:

- `data-persistent` (líneas 401, 440, 492, 531, 611, 639) hace que `app.js:39` **nunca lo cierre al tocar fuera**.
- `absolute bottom-[77px] left-1/2 -translate-x-1/2 min-w-max` centra el menú respecto al ítem; en el ítem "Auditoría" (derecha) el menú termina en `x=410` con viewport de 390 px → 20 px recortados.

---

## 4. Mapa por módulos

Estado según riesgo estático + verificación runtime. "Vistas" cuenta archivos del módulo (incluye create/edit/show/partials).

| Módulo | Vistas | Estado móvil | Problemas dominantes |
| :--- | ---: | :--- | :--- |
| **Dashboard** | 1 | Regular | KPIs pasan de 4 columnas a 1 en móvil (correcto) pero 10 tarjetas KPI seguidas = scroll largo; gráficos `h-72` fijos; sin `max-w`, en 2560 px las tarjetas se estiran |
| **Ventas** | 5 | Deficiente | Tabla de 7 columnas 3,2×; tabla de detalle de 5 columnas en `create`; cabecera título+botón sin wrap; ticket correcto |
| **Lavados** | 8 | Deficiente | `index`/`pendientes`/`confirmados` con 0 prefijos y 6 columnas; `show` usa `overflow-hidden` en el contenedor de tabla (rompe el scroll, anti-patrón §12.4 de la guía); `create` pan 27 px |
| **Cambio de aceite** | 8 | Deficiente | `create` pan **132 px** por `<fieldset>` con `min-inline-size:min-content`; `index`/`pendientes`/`confirmados` 6 columnas sin responsive; `confirmar` usa `py-3` mientras el resto usa `py-6/py-8` |
| **Caja** | 6 | Regular | `panel` y `detalle` sí tienen `max-w-7xl` y rejillas responsive (lo mejor del panel); la cabecera con 3 botones (Historial · Registrar egreso · Cerrar) se comprime en 390 px; `historial` con 0 prefijos y 7 columnas |
| **Productos / Categorías / Marcas** | 11 | Deficiente | **Productos: 10 columnas, 1645 px (5,1×)** y 4 acciones por fila; filtros de productos sí son responsive; categorías/marcas con 0 prefijos |
| **Compras / Proveedores / Ajustes / Kardex** | 12 | Deficiente | **Compras 9 columnas, 1423 px (4,4×)**; filtros con selects que desbordan 32 px; proveedores con 0 prefijos; Kardex con 4 prefijos pero tabla de 4–5 columnas |
| **Clientes / Vehículos / Tipos** | 9 | Regular | Clientes 3 columnas (1,9×) pero 3 botones por fila; vehículos 6 columnas (2,2×); formularios de vehículos/tipos con 0 prefijos |
| **Servicios / Métodos de pago** | 6 | Deficiente | `index` de ambos con 0 prefijos; `create`/`edit` de servicios con formularios largos de una columna (funcionan, pero sin jerarquía visual) |
| **Usuarios / Roles / Trabajadores / Asistencia** | 9 | Regular | Asistencia es la vista **mejor resuelta** (calendario responsive, modal con rejilla, `p-4 sm:p-6`); usuarios/trabajadores 5 columnas (2,5×) |
| **Reportes / Auditoría / IA** | 50 (13 PDF) | **Deficiente** | **Paneo horizontal de 226–309 px** por el bloque de acciones; tablas de 5–8 columnas (IA: 917 px); `reportes/operativo` 5 tablas de 325–559 px; `auditoria/acciones/show` sin `overflow-x-auto` |
| **Sitio web (contenido)** | 1 | Regular | Rejillas `md:grid-cols-2` correctas; formulario largo sin navegación por secciones |
| **Sitio público** | 24 | **Bueno** | Sin paneo a 390 px; header móvil con menú desplegable; pendiente: header de 128 px de alto en móvil y logo de 20 px en 320 px |
| **Cuenta cliente** | 11 | Regular | `carrito` y `vehiculos` con tablas 2×; panel y registro de una columna correctos |
| **Auth** | 1 (+ layout) | Correcto | `layouts/auth` `max-w-md px-6`; pero sin marca, sin logo, sin enlace de recuperación en el login del panel |
| **Tickets / PDF** | 17 (incluidos arriba) | N/A | Pensados para impresión; correctos. Duplican reglas `@media print` en `<style>` inline |

Resumen del riesgo estático (`docs/auditoria-responsive-inventario.md`):

| Riesgo | Vistas |
| :--- | ---: |
| Alto | 36 |
| Medio | 31 |
| Bajo | 34 |
| OK | 12 |
| N/A (PDF/ticket/layout/parcial) | 69 |

---

## 5. Hallazgos priorizados

### P0 — Bloqueadores funcionales

#### H-01 · Barra inferior saturada (todas las vistas, < 1024 px)

- **Evidencia:** 9 ítems, 42–49 px cada uno, contenido de 90–105 px en barra de 77 px.
- **Archivo:** `resources/views/layouts/app.blade.php:358-677`.
- **Causa:** paridad 1:1 con el sidebar exigida por `responsive-layout` + etiquetas largas (`Gestión de usuarios`, `Gestión de productos`) a `text-[10px]`.
- **Impacto:** etiquetas ilegibles y superpuestas; errores de toque entre ítems.
- **Fix recomendado:** barra de **4 accesos + "Más"**: `Dashboard`, `Ventas`, `Caja`, `Más`. El botón "Más" abre una hoja inferior (`fixed inset-x-0 bottom-0 rounded-t-2xl max-h-[70dvh] overflow-y-auto`) con el resto de secciones y el toggle de tema. Etiquetas de una línea (`truncate`, `max-w-full`), iconos de 24 px, área táctil mínima 44 px.

#### H-02 · Submenús persistentes que tapan el contenido

- **Evidencia:** captura 02; `/reportes` y `/auditoria/acciones` con enlaces a `x=410` en viewport 390.
- **Archivos:** `layouts/app.blade.php:400-419` y equivalentes; `resources/js/app.js:31-45`.
- **Causa:** `data-persistent` se emite cuando la ruta está activa y el handler de clic-fuera lo respeta.
- **Fix:** quitar `data-persistent`; cerrar al cambiar de ruta, al hacer scroll y con `Escape`; limitar `max-w-[calc(100vw-2rem)]`; posicionar con `left-0`/`right-0` según el ítem, no `left-1/2` ciego.

#### H-03 · Paneo horizontal de la página en Reportes

- **Evidencia:** `main.scrollWidth` 614 / 601 / 620 px con viewport 375–390; Exportar CSV y PDF fuera de pantalla.
- **Archivos:** `resources/views/reportes/partials/acciones.blade.php:2` (incluido por los 12 reportes: caja, cambio-aceite, clientes, compras-proveedor, ingresos, inventario, kardex, lavados, operativo, personal, vehiculo y ventas) + cabeceras `flex items-center justify-between` de cada reporte.
- **Causa:** contenedor `flex items-center gap-2` con 4 botones sin `flex-wrap`; el padre no cede.
- **Fix:** en cabecera `flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between`; en acciones `flex flex-wrap gap-2` y botones `w-full sm:w-auto` o solo icono + `aria-label` en móvil. Añadir `min-w-0` al bloque de texto.

#### H-04 · Tablas de 3–5× el ancho del móvil

- **Evidencia:** Productos 1645 px en 325 (5,1×), Compras 1423 (4,4×), Ventas 1051 (3,2×), Usuarios/Trabajadores 845 (2,5×).
- **Causa:** 6–10 columnas + `whitespace-nowrap` + `px-6 py-8` por celda.
- **Fix estructural:** patrón dual:
  1. `md:` y arriba: tabla actual.
  2. `< md`: lista de tarjetas (una por registro) con 3 datos clave + acciones, generada desde el mismo `@foreach`.
  - Alternativa rápida: `px-3 py-3 md:px-6 md:py-8`, `whitespace-normal md:whitespace-nowrap` y ocultar columnas secundarias con `hidden md:table-cell`.

### P1 — Problemas graves de usabilidad

#### H-05 · Cabeceras de página que no colapsan

- **Evidencia:** solo **25** usos de `flex-wrap` en 182 vistas; decenas de `flex items-center justify-between mb-6` con 2–4 acciones.
- **Ejemplos:** `ventas/index:21`, `productos/create:19`, `caja/panel:5`, `ajustes/show:19`, `compras/show:19`, `contenido-web/edit:22`.
- **Impacto:** en 390 px el título se parte ("Reporte / operativo") o los botones se comprimen hasta perder el texto.
- **Fix:** estandarizar `flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between` y `w-full sm:w-auto` en las acciones.

#### H-06 · Densidad táctil sobredimensionada

- **Evidencia:** 416 `py-8` + 414 `py-6` + 393 `whitespace-nowrap`; 10 filas por página.
- **Causa:** `.kiro/reajuste-listados.md` y `docs/guia-estilo-ui-ux.md §6.3` fijan `py-8` sin distinguir dispositivo.
- **Impacto:** cada fila mide ~72 px; 10 filas + cabecera ≈ 800 px de scroll vertical, y el ancho crece por los paddings.
- **Fix:** actualizar la guía a `py-4 md:py-8` en celdas y `py-4 md:py-6` en cabeceras. En móvil, fila de tarjeta con 2 líneas (principal + metadatos).

#### H-07 · 47 vistas del panel sin ninguna adaptación

- Lista completa en el anexo. Las más críticas por tráfico: `ventas/index`, `lavados/index`, `cambio-aceite/index`, `productos/create|edit`, `clientes/create|edit`, `users/index`, `trabajadores/index`, `vehiculos/create|edit`, `compras/index`.
- La mayoría son formularios de una columna que **funcionan** en móvil; el riesgo real son los listados y las cabeceras. No hay que rehacerlos todos: hay que aplicar un patrón común.

#### H-08 · Fugas de modo oscuro (contraste)

- **Evidencia:** **57** ocurrencias de `text-text-secondary-dark` **sin** prefijo `dark:` en 13 vistas (`#94a3b8` sobre blanco ≈ 2,6:1; WCAG AA exige 4,5:1).
- **Ejemplos:** `clientes/index.blade.php:119,123,127` (modal de lavados), `cambio-aceite/edit.blade.php:91,112,134`, `cambio-aceite/confirmar.blade.php:119,149,164`.
- **Causa:** se copió el token de modo oscuro en lugar de la clase semántica.
- **Fix:** reemplazar por `text-secondary` (que ya resuelve claro/oscuro).

#### H-09 · Desborde por `<fieldset>` en Cambio de aceite

- **Evidencia:** `/cambio-aceite/create` desborda **132 px** a 390 (507 vs 375).
- **Causa:** `fieldset` (`cambio-aceite/create.blade.php:102`) conserva `min-inline-size: min-content`; la tabla de detalle interna eleva el mínimo del bloque.
- **Fix:** `class="min-w-0 transition-opacity disabled:opacity-60"`. Aplicar el mismo criterio en cualquier `fieldset`/`grid` con contenido ancho.

### P2 — Consistencia y acabado

#### H-10 · Sin ancho máximo de contenido en escritorio

- Solo `caja/panel`, `caja/detalle` y `caja/historial` usan `max-w-7xl`.
- En 1920 px, `ventas/index` y `productos/index` ocupan todo el ancho: las 10 columnas de productos se reparten ~190 px cada una; en 2560 px las 4 tarjetas del dashboard ocupan ~600 px cada una.
- **Fix:** contenedor común en el layout (`<div class="mx-auto w-full max-w-[1440px]">`) o clase `page-container` en `app.css`.

#### H-11 · Marca ausente en el panel y en los tickets

- `APP_NAME=Laravel` → pestaña, cabecera del sidebar y **tickets impresos** (`ventas/ticket.blade.php:34`, `lavados/ticket.blade.php`, `cambio-aceite/ticket.blade.php`) muestran "Laravel".
- El login del panel no tiene logo, nombre ni enlace de recuperación (`auth/login.blade.php`).
- **Fix:** `APP_NAME="Carwash El Chinito"` y cabecera de login con el mismo lenguaje del sitio público.

#### H-12 · Barra inferior y viewport móvil

- `h-screen` en `<body>` en lugar de `h-dvh`/`min-h-dvh`.
- Sin `env(safe-area-inset-bottom)` en la barra ni en `pb-[77px]`.
- **Fix:** `min-h-dvh` + `padding-bottom: calc(4.8125rem + env(safe-area-inset-bottom))`.

#### H-13 · Modales

- El componente `x-modal` está bien (overlay, `aria-modal`, focus trap, cierre con Escape).
- Pero `document.body.style.overflow='hidden'` no bloquea el scroll real (el scroll está en `<main>`).
- En móvil el panel se ancla abajo (`items-end`) con `pb-20` (80 px) y la barra mide 77 px: quedan **3 px** de holgura; con safe-area se solapan.
- **Fix:** bloquear `main` (`document.querySelector('main').style.overflow='hidden'`) y usar `max-h-[85dvh] overflow-y-auto` en el panel con `pb-[calc(5rem+env(safe-area-inset-bottom))]`.

#### H-14 · Áreas táctiles pequeñas

- Acciones de tabla: `px-3 py-1.5 text-xs` ≈ 28 px de alto (recomendado 44 px).
- Etiquetas de navegación: 10 px.
- **Fix:** en `< md`, acciones como iconos de 40×40 con `aria-label`, o menú "⋯" por fila.

### P3 — Deuda de código y limpieza

- `welcome.blade.php` (82 KB, 278 líneas) es el boilerplate de Laravel y no está enrutado: eliminar.
- `lavados/show.blade.php:99` usa `overflow-hidden` en el contenedor de tabla (anti-patrón explícito de la guía).
- `auditoria/acciones/show.blade.php:48,66` tiene tablas sin `overflow-x-auto`.
- Reglas `@media print` duplicadas en `<style>` inline en 3 tickets; mover a `app.css`.
- Padding de tablas inconsistente: `py-3` en `confirmar`, `py-6` en reportes, `py-8` en listados.
- `text-[10px]` usado en 18 lugares, a veces para datos y no solo para micro-badges.

---

## 6. Mediciones runtime (evidencia)

Viewport 390 × 844, sesión de administrador. `pan` = desplazamiento horizontal de `<main>`; `tabla` = ancho de tabla / ancho del contenedor.

| Vista | pan (px) | tabla | Observación |
| :--- | ---: | ---: | :--- |
| `/dashboard` | 0 | — | Correcto; barra saturada |
| `/ventas` | 0 | 3,2× | Tabla 1051 px |
| `/ventas/create` | 0 | 1,7× | Scroll interno correcto |
| `/ventas/60` | 0 | 1,6× | — |
| `/lavados` | 7 | 2,0× | Leve paneo |
| `/lavados/create` | 27 | — | Paneo por elemento ancho |
| `/caja` | 0 | — | Cabecera comprimida |
| `/caja/historial` | 0 | 2,2× | — |
| `/cambio-aceite` | 12 | 1,9× | Leve paneo |
| `/cambio-aceite/create` | **132** | — | `fieldset` sin `min-w-0` |
| `/productos` | 0 | **5,1×** | 1645 px, 10 columnas |
| `/compras` | 32 | **4,4×** | 1423 px, 9 columnas |
| `/compras/create` | 0 | 1,9× | — |
| `/clientes` | 0 | 1,9× | 3 acciones por fila |
| `/vehiculos` | 0 | 2,2× | — |
| `/trabajadores` | 0 | 2,5× | — |
| `/users` | 0 | 2,5× | — |
| `/reportes/operativo` | **239** | 1,7× | Acciones fuera de pantalla |
| `/reportes/ingresos` | **226** | 2,3× | Idem |
| `/reportes/inventario` | **245** | 2,3× | Idem |
| `/ia/pronostico` | 0 | 2,8× | Tabla de 8 columnas (917 px) |
| `/auditoria/acciones` | 0 | 1,8× | Submenú recortado 20 px |

A 320 px:

| Vista | pan (px) | tabla |
| :--- | ---: | ---: |
| `/reportes/operativo` | **309** | 2,2× |
| `/compras` | **102** | 5,6× |
| `/ventas` | 0 | 4,1× |
| `/ia/pronostico` | 0 | 3,6× |

A 768 px no hay paneo en ninguna vista medida; las tablas siguen scrolleando (1,0–2,0×). **El problema se concentra por debajo de 640 px**, que es justo el rango del móvil.

Sitio público a 390 px: `/`, `/nuestros-productos`, `/cotiza`, `/quienes-somos`, `/nuestras-marcas` → **pan 0**, sin tablas. Único punto a revisar: cabecera de 128 px de alto y logo `text-xl` en 320 px.

---

## 7. Alineación con las guías existentes

| Guía | Qué exige | Cumplimiento |
| :--- | :--- | :--- |
| `.kiro/specs/responsive-layout` | Sidebar ≥ 1024, barra inferior, paridad de enlaces, `pb` inferior | Cumple literalmente, **pero la paridad es la causa de H-01**. Hay que enmendar el requisito 3.3: "los accesos primarios, no todos" |
| `docs/guia-estilo-ui-ux.md §9` | Cabeceras `flex-col sm:flex-row`; buscadores `w-full sm:w-auto`; tablas con scroll, nunca recortar | **Incumplido** en la mayoría de cabeceras (H-05) y en `lavados/show` (recorta) |
| `docs/guia-estilo-ui-ux.md §6.3` | `th py-6`, `td py-8`, `overflow-x-auto`, 10/página | Cumple, pero **la regla no distingue móvil**: es la fuente de H-04/H-06 |
| `.kiro/reajuste-listados.md` | `py-8`, `overflow-x-auto`, listados condensados en Pendientes | Cumple en padding; los listados "Pendientes" no están condensados (6 columnas) |
| `.kiro/guia-modo-oscuro.md` | Todo componente declara par claro/oscuro | **57 fugas** de token oscuro sin `dark:` (H-08) |
| `docs/guia-estilo-ui-ux.md §10` | Foco visible, `aria-label`, `role="alert"`, modales accesibles | Bien: modales con focus trap, `aria-label` abundantes; falta tamaño táctil (H-14) |

**Conclusión:** la documentación describe un sistema de escritorio con scroll móvil. La auditoría recomienda **actualizar las guías**, no solo las vistas: si se corrige el código sin corregir la guía, el próximo módulo volverá a nacer roto.

---

## 8. Plan de acción recomendado

### Fase 0 — Correcciones de una tarde (impacto alto, riesgo bajo)

1. `APP_NAME` y títulos (H-11).
2. Quitar `data-persistent` y cerrar drop-ups al tocar fuera/scroll (H-02).
3. `flex-wrap` + `w-full sm:w-auto` en `reportes/partials/acciones.blade.php` y cabeceras de reportes (H-03).
4. `min-w-0` en `<fieldset>` de `cambio-aceite/create` (H-09).
5. Reemplazar las 57 fugas `text-text-secondary-dark` por `text-secondary` (H-08).
6. `overflow-hidden` → `overflow-x-auto` en `lavados/show` (P3).
7. Eliminar `welcome.blade.php`.

### Fase 1 — Navegación móvil (1–2 días)

- Rediseñar la barra inferior a **4 + "Más"** con hoja inferior.
- Agrupar la navegación en una sola estructura de datos (array en `AppServiceProvider` o componente `x-nav-items`) para no mantener dos copias de 300 líneas en `app.blade.php`.
- `h-dvh` + `safe-area-inset-bottom`.
- Enmendar `responsive-layout/requirements.md` (Requisito 3.3).

### Fase 2 — Patrón único de listado (3–4 días)

- Crear `resources/views/components/data-table.blade.php` + `x-mobile-card-list` (o un `@include` con `$columnas`).
- Migrar en orden de tráfico: Productos → Compras → Ventas → Lavados → Cambio de aceite → Usuarios/Trabajadores → Reportes.
- Regla de columnas: en `< md` mostrar 2–3 datos clave; el resto en la tarjeta expandible.
- Ajustar padding responsive (`px-3 py-3 md:px-6 md:py-8`).
- Actualizar `.kiro/reajuste-listados.md` y `docs/guia-estilo-ui-ux.md §6.3`.

### Fase 3 — Cabeceras y formularios (2–3 días)

- Estandarizar cabecera de página como componente (`x-page-header` con `title`, `subtitle`, `actions`).
- Formularios de dos columnas en desktop (`sm:grid-cols-2`) para los de 8+ campos (vehículos, trabajadores, compras, contenido web) y una columna en móvil; hoy todos son una columna incluso en 1920 px.
- Contenedor `max-w-[1440px]` en el layout.

### Fase 4 — Pulido y accesibilidad

- Contraste: revisar pares claro/oscuro con herramienta automática.
- Áreas táctiles de 44 px en acciones de tabla.
- Modales: bloquear `main`, `max-h-[85dvh]`.
- Unificar impresión en `app.css`.
- Pruebas visuales en CI (Playwright + snapshots a 390/768/1280) para evitar regresiones.

---

## 9. Anexos

- **Inventario completo de las 182 vistas:** `docs/auditoria-responsive-inventario.md`
- **Capturas:** `docs/auditoria-responsive/01-dashboard-390.jpeg`, `02-ventas-390.jpeg`, `03-reporte-operativo-390.jpeg`
- **Puntos de código citados:**
  - `resources/views/layouts/app.blade.php` (sidebar 29-350, main 353-355, barra inferior 358-677)
  - `resources/js/app.js` (dropdowns 17-45)
  - `resources/views/reportes/partials/acciones.blade.php`
  - `resources/views/cambio-aceite/create.blade.php:102`
  - `resources/views/lavados/show.blade.php:99`
  - `resources/css/app.css`, `resources/css/publica/publica.css`
