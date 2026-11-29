# Roadmap: mejora responsive y sistema visual del panel

**Origen:** `docs/auditoria-responsive.md` (hallazgos H-01 a H-14) y `docs/auditoria-responsive-inventario.md`
**Alcance:** panel interno (89 vistas) + navegación. El sitio público queda fuera salvo el ajuste de 320 px.
**Objetivo:** que el panel sea operable con una mano a 360–430 px, sin paneo horizontal, sin menús que tapen contenido y sin pérdida de acciones, manteniendo el escritorio igual o mejor.

---

## 0. Definición de terminado (DoD global)

Una fase se considera cerrada cuando cumple **todo** esto:

1. **Cero paneo horizontal de página.** Para cada ruta tocada, a 320, 390 y 768 px: `document.querySelector('main').scrollWidth === main.clientWidth` (±1 px). El único scroll horizontal permitido es el interno de una tabla o un scroller declarado.
2. **Ninguna acción inalcanzable.** Todo botón/enlace visible en escritorio es alcanzable sin desplazar la página lateralmente.
3. **Sin superposiciones.** La barra inferior, los *drop-ups* y los modales no se dibujan sobre texto ni entre sí.
4. **Áreas táctiles ≥ 44×44 px** en acciones primarias y de navegación móvil.
5. **Contraste AA.** Ningún texto normal por debajo de 4,5:1 en claro ni en oscuro.
6. **Sin fugas de tema.** Cero tokens `*-dark` usados sin el prefijo `dark:`.
7. **Suite en verde.** `composer run test` y `npm run test` pasan; `npm run build` compila; `vendor/bin/pint` aplicado.
8. **Guía actualizada.** Si la tarea cambia un patrón, se actualiza la guía correspondiente (`.kiro/reajuste-listados.md` o `docs/guia-estilo-ui-ux.md`).

**Matriz de viewports para QA manual:** 320 (mínimo), 360 (Android común), 390 (iPhone moderno), 430 (iPhone Max), 768 (tablet), 1024 (corte sidebar), 1440 y 1920 (escritorio).

---

## 1. Vista general del roadmap

| Fase | Objetivo | Duración estimada | Entregable verificable |
| :--- | :--- | ---: | :--- |
| **F0 · Saneamiento** | Quitar los fallos funcionales de una tarde | 1 día | Reportes sin paneo, menús que cierran, marca correcta, fugas de tema corregidas |
| **F1 · Navegación móvil** | Barra inferior usable y sin duplicación de código | 2 días | 4 accesos + hoja "Más", `h-dvh`, safe-area, spec enmendada |
| **F2 · Listados** | Patrón único tabla/cards en los 12 listados críticos | 5 días | Tablas legibles en móvil sin desplazamiento de página |
| **F3 · Cabeceras y formularios** | Estandarizar cabecera, padding y ancho | 3 días | Cero cabeceras comprimidas; contenido centrado en 1920 px |
| **F4 · Accesibilidad y QA** | Cerrar touch, modales, contraste e impresión | 2–3 días | Checklist accesible + regresión visual automatizada |

**Total:** ~13–14 días de un desarrollador. **MVP recomendado (F0 + F1): 3 días** y elimina los cuatro bloqueadores.

**Regla de entrega:** una rama/PR por fase y, dentro de F2, un PR por módulo. Cada PR debe incluir capturas a 390 px antes/después.

---

## 2. Backlog priorizado

| ID | Tarea | Fase | Prioridad | Esfuerzo | Depende de |
| :--- | :--- | :---: | :---: | ---: | :--- |
| T-01 | Marca en títulos y tickets (`APP_NAME`) | F0 | P0 | 30 min | — |
| T-02 | Drop-ups: quitar persistencia, cerrar fuera/Escape/scroll, acotar al viewport | F0 | P0 | 2 h | — |
| T-03 | Cabecera y acciones de los 12 reportes con `flex-wrap` | F0 | P0 | 3 h | — |
| T-04 | `min-w-0` en `<fieldset>` de cambio de aceite | F0 | P0 | 20 min | — |
| T-05 | Reemplazar 57 fugas `text-text-secondary-dark` | F0 | P1 | 1 h | — |
| T-06 | `overflow-hidden` → `overflow-x-auto`; wrappers faltantes | F0 | P1 | 40 min | — |
| T-07 | Eliminar `welcome.blade.php` y limpiar restos | F0 | P2 | 10 min | — |
| T-08 | Extraer navegación a una sola fuente de datos | F1 | P1 | 4 h | T-02 |
| T-09 | Barra inferior 4 accesos + "Más" | F1 | P0 | 6 h | T-08 |
| T-10 | Hoja inferior "Más" accesible | F1 | P1 | 4 h | T-09 |
| T-11 | `h-dvh` + `safe-area-inset-bottom` | F1 | P1 | 1 h | T-09 |
| T-12 | Enmendar spec `responsive-layout` (Requisito 3.3) | F1 | P1 | 30 min | T-09 |
| T-13 | Tests de navegación | F1 | P1 | 2 h | T-08, T-09 |
| T-14 | Crear patrón "tabla + cards móvil" | F2 | P0 | 6 h | F1 |
| T-15 | Migrar Productos (10 columnas) | F2 | P0 | 5 h | T-14 |
| T-16 | Migrar Compras (9 columnas) | F2 | P0 | 5 h | T-14 |
| T-17 | Migrar Ventas (7 columnas) | F2 | P0 | 4 h | T-14 |
| T-18 | Migrar Lavados y Cambio de aceite | F2 | P1 | 6 h | T-14 |
| T-19 | Migrar Usuarios, Trabajadores, Clientes, Vehículos | F2 | P1 | 6 h | T-14 |
| T-20 | Migrar Reportes (12 vistas + IA) | F2 | P1 | 8 h | T-03, T-14 |
| T-21 | Paginación compacta en móvil | F2 | P2 | 2 h | T-14 |
| T-22 | Actualizar guías de listados | F2 | P1 | 1 h | T-15…T-20 |
| T-23 | Componente `x-page-header` | F3 | P1 | 4 h | — |
| T-24 | Padding de página responsive (86 wrappers) | F3 | P1 | 2 h | T-23 |
| T-25 | Formularios largos a 2 columnas en escritorio | F3 | P2 | 6 h | — |
| T-26 | Contenedor `max-w-[1440px]` en el layout | F3 | P2 | 1 h | — |
| T-27 | Barras de filtros responsive | F3 | P2 | 3 h | — |
| T-28 | Acciones de tabla con área táctil 44 px | F4 | P1 | 4 h | T-14 |
| T-29 | Modales: bloquear `main`, `max-h-[85dvh]` | F4 | P1 | 2 h | — |
| T-30 | Auditoría de contraste claro/oscuro | F4 | P1 | 3 h | T-05 |
| T-31 | Unificar impresión en `app.css` | F4 | P2 | 2 h | — |
| T-32 | Regresión visual automatizada (Playwright) | F4 | P2 | 6 h | F2 |
| T-33 | Revisión de vistas restantes (auth, cuenta, público 320) | F4 | P2 | 3 h | — |

---

## 3. Fase 0 — Saneamiento (1 día)

Objetivo: cerrar los fallos que hoy impiden usar el panel en móvil, sin refactorizar.

- [ ] **T-01 · Marca en títulos y tickets** (30 min)
  - `APP_NAME="Carwash El Chinito"` en `.env` y `.env.example`; fallback en `config/app.php`.
  - Verificar que `config('app.name')` se usa en `layouts/app`, `layouts/auth` y los 3 tickets.
  - **Aceptación:** pestaña, cabecera del sidebar, login y ticket impreso muestran la marca; ningún "Laravel" visible.

- [ ] **T-02 · Drop-ups** (2 h)
  - Quitar `data-persistent` de las 6 apariciones en `layouts/app.blade.php`.
  - `app.js`: cerrar siempre al hacer clic fuera; cerrar con `Escape` y al hacer scroll; una sola tecla abierta a la vez.
  - Añadir `max-w-[calc(100vw-2rem)]` y anclaje `left-0`/`right-0` según la posición del ítem.
  - **Aceptación:** al entrar a `/ventas` no aparece ningún menú abierto; abrir/tocar fuera cierra; ningún menú sobresale del viewport a 320 px.

- [ ] **T-03 · Acciones de reportes** (3 h)
  - `reportes/partials/acciones.blade.php`: `flex flex-wrap gap-2`, botones `w-full sm:w-auto`.
  - Cabeceras de los 12 reportes: `flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between` y `min-w-0` en el bloque de título.
  - **Aceptación:** a 320 px, `main.scrollWidth === clientWidth` en los 12 reportes; "Exportar CSV"/"PDF" visibles.

- [ ] **T-04 · Fieldset de cambio de aceite** (20 min)
  - `cambio-aceite/create.blade.php:102`: añadir `min-w-0`.
  - **Aceptación:** `/cambio-aceite/create` deja de panear 132 px a 390 y 320.

- [ ] **T-05 · Fugas de tema** (1 h)
  - Reemplazar las 57 apariciones de `text-text-secondary-dark` (sin `dark:`) por `text-secondary` en las 13 vistas listadas en la auditoría.
  - **Aceptación:** búsqueda `class="[^"]*text-text-secondary-dark` sin `dark:` devuelve 0; modal de Clientes legible en claro.

- [ ] **T-06 · Scroll y wrappers de tabla** (40 min)
  - `lavados/show.blade.php:99`: `overflow-hidden` → `overflow-x-auto` (o mover el scroll al contenedor interno).
  - `auditoria/acciones/show.blade.php:48,66`: envolver cada tabla en `overflow-x-auto`.
  - **Aceptación:** ninguna columna se recorta y el scroll horizontal funciona dentro de la tarjeta.

- [ ] **T-07 · Limpieza** (10 min)
  - Eliminar `resources/views/welcome.blade.php`; confirmar que no hay referencias.
  - **Aceptación:** `php artisan route:list` sin errores y suite verde.

**Checkpoint F0:** recorrer las 12 rutas de reportes + ventas + cambio-aceite/create a 320/390 y adjuntar capturas. No continuar si queda paneo.

---

## 4. Fase 1 — Navegación móvil (2 días)

- [ ] **T-08 · Fuente única de navegación** (4 h)
  - Crear `config/navegacion.php` (o `app/Support/NavegacionPanel.php`) con grupos: id, etiqueta, ruta, permisos, icono, hijos.
  - Sustituir las dos copias actuales (sidebar ~320 líneas y barra ~320 líneas) por un componente `x-nav-item` que reciba el grupo.
  - Mantener exactamente los mismos permisos y rutas actuales (no cambiar RBAC).
  - **Aceptación:** `layouts/app.blade.php` baja de ~720 a <400 líneas; mismos enlaces y estados activos que antes.

- [ ] **T-09 · Barra inferior 4 + "Más"** (6 h)
  - Accesos primarios: **Dashboard, Ventas, Caja, Más**. Si el rol no tiene Ventas o Caja, se completan con las siguientes disponibles (nunca menos de 3).
  - Etiquetas de una línea (`truncate`), iconos 24 px, área táctil 44 px.
  - **Aceptación:** la barra mide 64–72 px de alto y **ninguna etiqueta se parte ni se superpone** a 320/360/390; máximo 5 elementos.

- [ ] **T-10 · Hoja "Más"** (4 h)
  - Hoja inferior (`fixed inset-x-0 bottom-0 rounded-t-2xl max-h-[70dvh] overflow-y-auto`) con todos los grupos, sección de tema y cerrar sesión.
  - `role="dialog"`, `aria-modal`, `aria-labelledby`, foco inicial, trampa de foco, `Escape`, cierre al tocar overlay.
  - **Aceptación:** navegable solo con teclado; el foco vuelve al botón "Más"; no deja scroll de fondo.

- [ ] **T-11 · Viewport y safe-area** (1 h)
  - `body` → `min-h-dvh`; barra con `padding-bottom: env(safe-area-inset-bottom)`; `main` con `pb-[calc(4.5rem+env(safe-area-inset-bottom))]`.
  - **Aceptación:** en iOS simulado, la barra no queda bajo el indicador de inicio y el contenido no se oculta.

- [ ] **T-12 · Enmendar el spec** (30 min)
  - `.kiro/specs/responsive-layout/requirements.md` R3.3: "los accesos primarios, no todos"; documentar la hoja "Más".
  - **Aceptación:** spec coherente con la implementación.

- [ ] **T-13 · Tests de navegación** (2 h)
  - `tests/Feature/LayoutTest.php`: la barra móvil renderiza ≤5 ítems; la hoja contiene los grupos restantes; `aria-label`s intactos; enlaces sin duplicados.
  - `tests/js/navegacion.property.test.js` (Vitest): función pura que arma los 4 accesos a partir de los grupos disponibles; 100 iteraciones con `fast-check` (nunca duplica, nunca deja menos de 3, respeta permisos).
  - **Aceptación:** tests verdes y propiedad etiquetada `// Feature: mejora-responsive-panel, Property 1`.

**Checkpoint F1:** captura de la barra en las 9 rutas principales a 320/390 + prueba de teclado en la hoja.

---

## 5. Fase 2 — Listados (5 días)

Patrón objetivo por módulo:

- `≥ md`: tabla actual (misma información y acciones).
- `< md`: una tarjeta por registro con: identificador principal, 2–3 datos clave, badge de estado y acciones en iconos.
- Nunca duplicar la lógica de datos: mismo `@foreach` y mismos permisos.

- [ ] **T-14 · Patrón reutilizable** (6 h)
  - `resources/views/components/tabla-responsive.blade.php` + `resources/views/components/lista-movil.blade.php`, o partial por módulo `modulo/partials/card.blade.php` con un contrato documentado.
  - Regla de columnas: `px-3 py-3 md:px-6 md:py-8`, `whitespace-normal md:whitespace-nowrap`, secundarias con `hidden md:table-cell`.
  - **Aceptación:** un módulo piloto (Productos) queda migrado y sirve de referencia.

- [ ] **T-15 · Productos** (5 h) — 10 columnas, 5,1×. Incluye stock, destino, badges y 4 acciones.
- [ ] **T-16 · Compras** (5 h) — 9 columnas, 4,4×; incluye estado recibida/anulada.
- [ ] **T-17 · Ventas** (4 h) — 7 columnas, 3,2×; conservar "Ver", "Ticket", "Eliminar".
- [ ] **T-18 · Lavados y Cambio de aceite** (6 h) — index, pendientes y confirmados; foto en miniatura.
- [ ] **T-19 · Clientes, Vehículos, Usuarios, Trabajadores** (6 h) — 3–5 columnas; acciones con `aria-label`.
- [ ] **T-20 · Reportes + IA** (8 h) — 12 vistas; tablas de agregados y detalle paginado; el detalle conserva scroll interno, los agregados pasan a cards en móvil.
- [ ] **T-21 · Paginación** (2 h) — contenedor `overflow-x-auto` o variante compacta; no romper `$items->links()`.
- [ ] **T-22 · Guías** (1 h) — `.kiro/reajuste-listados.md` y `docs/guia-estilo-ui-ux.md §6.3`: distinguir móvil (`py-4`) y escritorio (`py-8`); documentar el patrón cards.

**Criterio de aceptación por módulo:**

1. A 390 px no hay paneo de página.
2. La tarjeta muestra los datos que un operador necesita para decidir (no todos).
3. Acciones destructivas mantienen `data-confirm` y `aria-label`.
4. Búsqueda/filtros siguen funcionando.
5. El listado de escritorio no cambia visualmente salvo el padding.
6. `composer run test` verde tras cada módulo.

**Checkpoint F2:** los 10 módulos migrados y una tabla comparativa "antes/después" del factor de scroll a 390 px.

---

## 6. Fase 3 — Cabeceras y formularios (3 días)

- [ ] **T-23 · `x-page-header`** (4 h)
  - Props: `title`, `subtitle`, `actions` (slot). Layout: `flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between`.
  - Migrar las cabeceras de listados, formularios y reportes.
  - **Aceptación:** ninguna cabecera con 2+ acciones se comprime a 320 px; el H1 nunca se parte.

- [ ] **T-24 · Padding responsive** (2 h)
  - Reemplazar los 86 wrappers `<div class="p-6">` por `p-4 sm:p-6` (solo wrappers de página, no tarjetas internas).
  - **Aceptación:** a 320 px el contenido gana 16 px por lado; ninguna tarjeta interna cambia.

- [ ] **T-25 · Formularios largos** (6 h)
  - Vehículos, trabajadores, compras, contenido web, servicios: `grid grid-cols-1 sm:grid-cols-2 gap-4` por secciones, campos de texto completo a 2 columnas.
  - Mantener una columna en móvil (`max-w-lg` en escritorio se conserva para formularios simples).
  - **Aceptación:** en 1440 px el formulario no queda como una tira de 512 px; en móvil sigue siendo una columna.

- [ ] **T-26 · Ancho máximo** (1 h)
  - Contenedor de página `mx-auto w-full max-w-[1440px]` en el layout o clase `page-container`.
  - **Aceptación:** en 1920 px el contenido está centrado y las tablas no se estiran sin límite; Caja y el resto se ven iguales.

- [ ] **T-27 · Filtros** (3 h)
  - `grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3` con `w-full` en inputs/selects; botones `w-full sm:w-auto`.
  - **Aceptación:** filtros de Compras/Reportes/Productos sin desborde a 320 px.

---

## 7. Fase 4 — Accesibilidad, pulido y QA (2–3 días)

- [ ] **T-28 · Áreas táctiles** (4 h)
  - Acciones de tabla: icono 40–44 px con `aria-label`; o menú "⋯" por fila en móvil.
  - **Aceptación:** todos los controles interactivos ≥ 44 px de alto en `< md`; no hay dos acciones a menos de 8 px.

- [ ] **T-29 · Modales** (2 h)
  - Bloquear el scroll real (`main`), `max-h-[85dvh] overflow-y-auto`, `pb` con safe-area, `scrollbar-gutter: stable`.
  - **Aceptación:** abrir/cerrar un modal no mueve el fondo en iOS/Android; el pie siempre es visible.

- [ ] **T-30 · Contraste** (3 h)
  - Medir pares texto/fondo en claro y oscuro (badges, placeholders, `text-secondary`, estados); corregir los que no lleguen a 4,5:1 (3:1 para texto grande).
  - **Aceptación:** informe con tabla par/ratio y 0 fallos AA en las 12 pantallas de la matriz.

- [ ] **T-31 · Impresión** (2 h)
  - Mover los `@media print` de los 3 tickets a `app.css`; verificar que sidebar y barra siguen ocultos.
  - **Aceptación:** ticket y reportes imprimen igual que hoy; sin `<style>` inline.

- [ ] **T-32 · Regresión visual** (6 h, opcional)
  - Playwright + capturas en 390/768/1440 de 15 rutas; comparación contra baseline.
  - **Aceptación:** CI falla si aparece paneo horizontal o un snapshot cambia sin actualización explícita.

- [ ] **T-33 · Vistas restantes** (3 h)
  - Auth, cuenta cliente y sitio público a 320 px (header de 128 px y logo `text-xl`).
  - **Aceptación:** sin desbordes ni solapamientos en las 6 páginas revisadas.

---

## 8. Dependencias y orden crítico

```
F0 (independiente)
 └─ T-02 ── T-08 ── T-09 ── T-10 ── T-11
                     └─ T-12
                     └─ T-13
F1 ── T-14 ── T-15 ── T-16 ── T-17 ── T-18 ── T-19 ── T-20 ── T-21 ── T-22
F0.T-03 ────────────────────────────────┘ (T-20)
F3 (T-23 y T-24 pueden ir en paralelo tras F1)
F4 (tras F2; T-29 y T-30 pueden adelantarse)
```

- **No empezar F2 antes de F1:** el patrón de listados necesita el nuevo `main` con `dvh` y safe-area para medir bien.
- **T-03 y T-04 son independientes:** pueden ir en el primer PR junto con F0.
- **T-30 (contraste) depende de T-05:** primero eliminar las fugas de token.

---

## 9. Riesgos y mitigaciones

| Riesgo | Prob. | Impacto | Mitigación |
| :--- | :---: | :---: | :--- |
| Romper el JS de tablas dinámicas (ventas, compras, lavados) al tocar el markup | Media | Alto | No cambiar `id`, `data-*` ni `name`; migrar solo presentación; probar crear/editar en cada módulo |
| Duplicar markup y que las tarjetas se desincronicen de la tabla | Media | Medio | Un único `@foreach` y un partial de fila; test de humo por módulo |
| Quedarse sin accesos en la barra por roles | Baja | Medio | Función de agrupación con test de propiedad; fallback a los primeros permisos disponibles |
| Regresión visual en escritorio | Media | Medio | Los cambios móviles van con `md:`; capturas 1440 antes/después |
| Crecimiento del alcance ("ya que estamos, rediseñamos") | Alta | Medio | Fuera de alcance explícito (sección 11); cualquier extra va a backlog aparte |
| Pruebas E2E lentas o frágiles | Media | Bajo | Empezar con 15 rutas y solo 3 viewports; marcar T-32 como opcional |

---

## 10. Plan de pruebas

**Por fase:**

- **F0:** `composer run test`; recorrido manual de las 12 rutas de reportes a 320/390; verificación de que los tickets imprimen la marca.
- **F1:** `composer run test` + `npm run test`; teclado (Tab/Shift+Tab/Escape) en la hoja "Más"; capturas de la barra.
- **F2:** por módulo, `composer run test`; smoke manual de crear/editar/eliminar; medición de `main.scrollWidth` a 390.
- **F3:** capturas 320/1440 de 15 formularios y listados.
- **F4:** Lighthouse (accesibilidad ≥ 95 en 5 rutas), contraste y snapshots.

**Medición repetible (script temporal, no commitear):** cargar la ruta en un iframe de 390 px y comparar `main.scrollWidth` con `main.clientWidth`, igual que en la auditoría. Si se adopta T-32, esta medición pasa a Playwright.

**Tests permanentes a añadir:**

- `tests/Feature/LayoutTest.php`: ítems de la barra, ARIA, enlaces sin duplicados.
- `tests/js/navegacion.property.test.js`: agrupación de accesos (100 iteraciones).
- Opcional: `tests/Feature/ResponsiveMarkupTest.php` que verifique que las vistas críticas ya no contienen `data-persistent` ni `text-text-secondary-dark` sin `dark:`.

---

## 11. Fuera de alcance

- Rediseño de identidad visual o cambio de paleta (los tokens actuales se mantienen).
- Rediseño del sitio público (solo el ajuste de 320 px de T-33).
- Modo oscuro automático por horario, animaciones nuevas o microinteracciones.
- Cambios de lógica de negocio, permisos, consultas o reportes.
- Reescritura a un framework de componentes (Vue/React/Livewire).

---

## 12. Checklist por vista (para QA)

Copiar en cada PR de F2/F3:

```
Vista: ______________________  Viewport: 320 / 390 / 430 / 768 / 1024 / 1440
[ ] main.scrollWidth === main.clientWidth
[ ] Ninguna acción queda fuera de pantalla
[ ] Barra inferior no tapa contenido ni botones
[ ] Cabecera legible (H1 en una línea o partido con criterio)
[ ] Tabla: scroll interno o cards; ninguna columna recortada
[ ] Acciones ≥ 44 px y con aria-label
[ ] Modales: foco, Escape, pie visible
[ ] Claro y oscuro sin fugas de token
[ ] Teclado: recorrido completo sin trampas
[ ] Capturas antes/después adjuntas
```

---

## 13. Próximo paso sugerido

1. Aprobar este roadmap y el alcance de la sección 11.
2. Ejecutar **F0** en una sola rama (1 día) y validar con capturas.
3. Decidir si F1 se hace con barra "4 + Más" (recomendado) o con menú hamburguesa (más conservador).
4. Recién entonces promover el plan a `.kiro/specs/mejora-responsive-panel/` con `requirements.md` y `design.md` si se quiere trazabilidad formal.
