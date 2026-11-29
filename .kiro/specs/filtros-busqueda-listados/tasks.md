# Plan de Implementación — Filtros y búsqueda en listados

## Descripción general

Implementa el patrón de filtros y búsqueda del listado de Productos en los 23 listados del panel, en cinco olas de implementación (1–5) después de una fundación (Ola 0). La Ola 0 construye la base reutilizable (helper PHP, helper JS, partials y pruebas). Las olas 1–4 aplican el patrón módulo por módulo, priorizando dinero, atención e inventario. La Ola 5 cierra con documentación, suite completa y revisión de rendimiento.

Cada tarea referencia los requisitos de `requirements.md`. Las pruebas son obligatorias, no opcionales: sin ellas la tarea no se considera terminada. Los checkpoints permiten validar antes de avanzar.

> **Estado (28/11/2026):** Olas 0 a 5 completadas y verificadas.

## Convenciones

- `[ ]` pendiente; `[x]` terminado.
- Los nombres de ruta siguen `<modulo>.buscar`.
- La ruta `buscar` va **antes** del `Route::resource` y dentro del mismo grupo de permisos.
- Los listados de consulta (Kardex, Caja, Auditoría, Ajustes, Devoluciones) devuelven solo `html`; los de gestión devuelven `html` y `html_tarjetas`.
- Toda vista con JS debe registrar el módulo en `vite.config.js` y cargarlo con `@vite`.
- Cada tarea de módulo incluye feature tests y, cuando aplique, property tests.
- Etiqueta de property test: `// Feature: filtros-busqueda-listados, Property N: <descripción>`.

---

## Tareas

### Ola 0 — Fundación

- [x] 1. Crear el helper PHP `App\Support\FiltrosListado`
  - Crear `app/Support/FiltrosListado.php` con `texto()`, `like()`, `rangoFechas()` y `orden()`.
  - `texto()`: trim, colapsar espacios, máximo 80 caracteres.
  - `like()`: neutralizar `%` y `_` sin depender de `ESCAPE`.
  - `rangoFechas()`: interpretar fechas en `America/Lima`; `desde` inclusivo; `hasta` inclusivo con intervalo semiabierto para `datetime`.
  - `orden()`: mapa whitelist con default; valor desconocido usa el default.
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 3.6, 3.7, 3.14_

  - [x] 1.1 Test unitario del helper
    - Crear `tests/Feature/FiltrosListadoTest.php`.
    - Cubrir normalización, comodines, límites de fecha, orden desconocido y default.
    - **Property 1: Normalización del texto de búsqueda**
    - **Property 2: Neutralización de comodines**
    - **Property 3: Límites inclusivos de fecha**
    - **Property 4: Orden whitelist**
    - _Requirements: 1.1–1.5_

- [x] 2. Crear el helper JS `resources/js/utils/buscador-listado.js`
  - Exportar `construirUrlBusqueda(endpoint, q, filtros)` y `leerFiltros(form)`.
  - Exportar `initBuscadorListado({ inputId, formId, tbodyId, tarjetasId, contenedorId, sinResultadosId, infoId, paginacionId, url })`.
  - Debounce 400 ms, `AbortController`, restauración del HTML original al vaciar, contador con `truncado` y estado sin resultados.
  - Enganchar `data-auto-submit` y sincronizar el hidden `q`.
  - _Requirements: 1.6, 1.7, 2.1, 2.2, 2.3, 2.4, 2.7, 2.8, 2.9, 2.10, 2.11_

  - [x] 2.1 Tests JS de propiedades
    - Crear `tests/js/utils/buscador-listado.property.test.js` con `fast-check`.
    - **Property 5: Constructor de URL**
    - Verificar exclusión de `q` duplicado y `page`, y round-trip de valores con espacios/acentos.
    - _Requirements: 1.6, 2.1, 2.4_

- [x] 3. Crear partials globales
  - Crear `resources/views/partials/filtros-activos.blade.php` con chips removibles y “Limpiar todo”.
  - Diccionario de etiquetas por parámetro; parámetros desconocidos muestran la clave.
  - Asegurar `aria-label` por chip y clases de modo oscuro.
  - _Requirements: 2.5, 2.6, 2.13_

- [x] 4. Documentar parámetros y convenciones
  - Actualizar `docs/plan-filtros-busqueda-listados.md` con el estado “fundación implementada”.
  - Agregar el diccionario de parámetros al `design.md` si cambia.
  - Enlazar este spec desde `.kiro/reajuste-listados.md`.
  - _Requirements: 24.6, 24.7_

- [x] 5. Checkpoint Ola 0
  - Ejecutar `composer run test`, `npm run test`, `vendor/bin/pint`.
  - Verificar que las suites existentes (`ProductoFiltrosTest`, `BuscadorCategoriasMarcasTest`, `PublicaProductosFiltrosPropertyTest`, `tests/js/productos/filtros.property.test.js`) sigan en verde.
  - Resultado: 1164 tests PHP y 173 tests JS en verde; Pint sin cambios.
  - _Requirements: 4.6, 4.7, 4.8, 24.8, 24.9_

---

### Ola 1 — Dinero y atención

- [x] 6. Ventas
  - [x] 6.1 Controlador: `validarFiltros()` + `aplicarFiltros()` con `q`, `desde`, `hasta`, `usuario_id`, `metodo_pago`, `total_min`, `total_max`, `con`.
  - [x] 6.2 `index()`: `with(['user', 'pagos.metodoPago'])`, `paginate(10)->withQueryString()`, orden whitelist.
  - [x] 6.3 `buscar()`: `total` real, `mostrados`, `truncado`, `html`, `html_tarjetas`.
  - [x] 6.4 Ruta `ventas/buscar` antes del resource, dentro de `acceso-ventas`.
  - [x] 6.5 Vista: buscador + filtros en el mismo form, chips, contador, tres estados vacíos, partials `filas`/`tarjetas`.
  - [x] 6.6 JS `resources/js/ventas/index.js` + `vite.config.js` + `@vite`.
  - [x] 6.7 Tests: `tests/Feature/VentaFiltrosTest.php` (cada filtro, combinación, desconocidos, fechas, paginación, AJAX, 403) y `VentaFiltrosPropertyTest.php`.
  - _Requirements: 5.1–5.12, 2, 3, 4_

- [x] 7. Lavados confirmados
  - [x] 7.1 Controlador: filtros `q`, `desde`, `hasta`, `tipo_vehiculo_id`, `nivel_suciedad`, `trabajador_id`, `servicio_id`, `metodo_pago`, `usuario_id`, `total_min`, `total_max`.
  - [x] 7.2 Mantener scope `confirmados()` y orden por `atencion_fin_at`; orden whitelist.
  - [x] 7.3 `buscar()` con HTML de filas y tarjetas; ruta `lavados/buscar` antes del resource.
  - [x] 7.4 Vista y JS con búsqueda por placa/cliente/`#id`; hidden `vista=confirmados` en el formulario.
  - [x] 7.5 Tests `LavadoFiltrosTest.php`: tipo, suciedad, trabajador, servicio, método, fechas, `vista=confirmados`, AJAX, 403.
  - _Requirements: 6.1–6.11, 2, 3, 4_

- [x] 8. Cambio de aceite confirmados
  - [x] 8.1 Controlador: filtros `q`, `desde`, `hasta`, `trabajador_id`, `producto_id`, `metodo_pago`, `usuario_id`, `total_min`, `total_max`.
  - [x] 8.2 Mantener scope `confirmados()` y orden por atención; orden whitelist.
  - [x] 8.3 `buscar()` con HTML de filas y tarjetas; ruta `cambio-aceite/buscar` antes del resource.
  - [x] 8.4 Vista y JS con búsqueda por placa/cliente/descripción/producto; hidden `vista=confirmados` en el formulario.
  - [x] 8.5 Tests `CambioAceiteFiltrosTest.php`: trabajador, producto, método, fechas, `vista=confirmados`, AJAX, 403.
  - _Requirements: 7.1–7.10, 2, 3, 4_

- [x] 9. Lavados pendientes
  - [x] 9.1 Controlador: filtros `q`, `tipo_vehiculo_id`, `nivel_suciedad`, `trabajador_id`, sin fechas/montos por defecto y sin filtro de entrega.
  - [x] 9.2 Mantener scope `pendientes()` y orden de cola.
  - [x] 9.3 `buscar()` con HTML de filas y tarjetas; ruta `lavados/buscar` reutilizada.
  - [x] 9.4 Vista y JS: búsqueda por placa/cliente, chips, contador y hidden `vista=pendientes`.
  - [x] 9.5 Tests `LavadoFiltrosTest.php`: placa, tipo, suciedad, cola, `vista=pendientes` por defecto, AJAX, 403.
  - _Requirements: 8.1–8.9, 2, 3, 4_

- [x] 10. Cambio de aceite pendientes
  - [x] 10.1 Controlador: filtros `q`, `trabajador_id`, `eta`; sin fechas/montos por defecto.
  - [x] 10.2 Mantener scope `pendientes()` y orden de cola; `eta=vencido`.
  - [x] 10.3 `buscar()` con HTML de filas y tarjetas; ruta `cambio-aceite/buscar` reutilizada.
  - [x] 10.4 Vista y JS: búsqueda por placa/cliente y hidden `vista=pendientes`.
  - [x] 10.5 Tests `CambioAceiteFiltrosTest.php`: placa, trabajador, ETA, `vista=pendientes` por defecto, AJAX, 403.
  - _Requirements: 9.1–9.8, 2, 3, 4_

- [x] 11. Caja historial
  - [x] 11.1 Controlador: filtros `q`, `desde`, `hasta`, `usuario_id`, `diferencia`, `monto_min`, `monto_max`, orden.
  - [x] 11.2 Mantener scope `cerrada()`; fechas sobre `fecha_cierre`; no filtrar por balance calculado.
  - [x] 11.3 `buscar()` solo `html`; ruta `caja/historial/buscar` antes de `caja/{caja}`.
  - [x] 11.4 Vista: buscador, filtros, chips, contador, estados vacíos; sin tarjetas.
  - [x] 11.5 JS `resources/js/caja/historial.js` + Vite + `@vite`.
  - [x] 11.6 Tests `CajaHistorialFiltrosTest.php`: fechas, usuario, diferencia, montos, AJAX, 403.
  - _Requirements: 10.1–10.10, 2, 3, 4_

- [x] 12. Checkpoint Ola 1
  - Ejecutar suites y Pint.
  - Verificar manualmente búsqueda por placa en pendientes y por correlativo en ventas.
  - Revisar que la cola no se haya vuelto lenta ni con filtros por defecto.
  - Resultado: 1193 tests PHP y 178 tests JS en verde; `npm run build` y Pint correctos.
  - _Requirements: 4.6–4.8, 24.9_

---

### Ola 2 — Compras e inventario

- [x] 13. Compras
  - [x] 13.1 Controlador: `q`, `estado`, `proveedor_id`, `desde`, `hasta`, `usuario_id`, `total_min`, `total_max`, `con`, `orden`.
  - [x] 13.2 Búsqueda por correlativo, documento, proveedor y RUC; `con=egreso|sin_egreso`.
  - [x] 13.3 `buscar()` con HTML de filas y tarjetas; ruta `compras/buscar`.
  - [x] 13.4 Vista y JS con filtros y chips.
  - [x] 13.5 Tests `CompraFiltrosTest.php`: estado, proveedor, fechas, documento, egreso, AJAX, 403.
  - _Requirements: 11.1–11.10, 2, 3, 4_

- [x] 14. Kardex
  - [x] 14.1 Controlador: `q`, `producto_id`, `tipo`, `fuente`, `origen_id`, `usuario_id`, `desde`, `hasta`, `orden`.
  - [x] 14.2 Validar `fuente` contra `KardexService::FUENTES`; `tipo` entrada/salida.
  - [x] 14.3 `buscar()` solo `html`; conservar tabla compacta sin tarjetas.
  - [x] 14.4 Vista y JS; se conserva el select de producto y se agrega `q` por producto/origen (el catálogo actual no exige reemplazarlo).
  - [x] 14.5 Tests `KardexFiltrosTest.php`: producto, tipo, fuente, origen, usuario, fechas, AJAX, 403.
  - _Requirements: 12.1–12.9, 2, 3, 4_

- [x] 15. Ajustes de inventario
  - [x] 15.1 Controlador: `q`, `tipo`, `desde`, `hasta`, `usuario_id`, `producto_id`, `orden`.
  - [x] 15.2 Validar `tipo` contra `AjusteInventario::TIPOS`; la vista lee la constante.
  - [x] 15.3 `buscar()` solo `html`; ruta `ajustes/buscar`.
  - [x] 15.4 Vista y JS.
  - [x] 15.5 Tests `AjusteFiltrosTest.php`: tipo, fechas, usuario, producto, AJAX, 403.
  - _Requirements: 13.1–13.8, 2, 3, 4_

- [x] 16. Devoluciones
  - [x] 16.1 Controlador: `q`, `tipo`, `desde`, `hasta`, `usuario_id`, `venta`, `producto_id`, `total_min`, `total_max`, `orden`.
  - [x] 16.2 Búsqueda por correlativo, venta, motivo y producto; `whereHas('venta')`.
  - [x] 16.3 `buscar()` solo `html`; ruta `devoluciones/buscar`.
  - [x] 16.4 Vista y JS.
  - [x] 16.5 Tests `DevolucionFiltrosTest.php`: tipo, venta, producto, fechas, montos, AJAX, 403.
  - _Requirements: 14.1–14.10, 2, 3, 4_

- [x] 17. Productos (extensiones)
  - [x] 17.1 Agregar `marca_id` a filtros y columna Marca en tabla/tarjeta.
  - [x] 17.2 Agregar `orden`, `foto` (`con_foto`/`sin_foto`) y `precio_incoherente`.
  - [x] 17.3 Corregir `total` real, `mostrados` y `truncado` en `productos.buscar`.
  - [x] 17.4 Agregar “Limpiar filtros” y chips.
  - [x] 17.5 Unificar `sin_stock` (`stock <= 0`) con `estaAgotado()`.
  - [x] 17.6 Reemplazar `onsubmit="confirm(...)"` por `data-confirm` en filas AJAX.
  - [x] 17.7 Tests en `ProductoFiltrosOla2Test.php`: marca, orden, foto, precio incoherente, total real, chips y `data-confirm`.
  - _Requirements: 15.1–15.10, 2, 3, 4_

- [x] 18. Checkpoint Ola 2
  - Suites + Pint.
  - Verificar que el stock bajo y “sin stock” coincidan con los badges.
  - Revisar rendimiento de Kardex con 10 filas y eager loading.
  - Resultado: 1231 tests PHP y 178 tests JS en verde; `npm run build`, `view:cache` y Pint correctos. Se añadieron 38 tests de feature para la ola.
  - _Requirements: 4.6–4.8, 24.9_

---

### Ola 3 — Maestros

- [x] 19. Clientes
  - [x] 19.1 Controlador: `q`, `con_vehiculos`, `con_cuenta`, `lavados`, `desde`, `hasta`, `orden`.
  - [x] 19.2 Búsqueda por DNI, nombre, apellidos, teléfono y placa; tokens para nombre completo.
  - [x] 19.3 `buscar()` con HTML de filas y tarjetas; ruta `clientes/buscar`.
  - [x] 19.4 Vista y JS; normalizar DNI/teléfono con `DataNormalizer`.
  - [x] 19.5 Tests `ClienteFiltrosTest.php`: DNI, nombre, teléfono, placa, con/sin vehículos, cuenta, lavados, AJAX, 403.
  - _Requirements: 16.1–16.10, 2, 3, 4_

- [x] 20. Vehículos
  - [x] 20.1 Controlador: `q`, `marca`, `con_historial`, `sin_vin`, `orden`.
  - [x] 20.2 Búsqueda por placa normalizada, VIN, marca, modelo, serie y cliente; relaciones `lavados()` y `cambioAceites()` agregadas a `Vehiculo`.
  - [x] 20.3 `buscar()` con HTML de filas y tarjetas; ruta `vehiculos/buscar`.
  - [x] 20.4 Vista y JS; catálogo dinámico de marcas.
  - [x] 20.5 Tests `VehiculoFiltrosTest.php`: placa con guiones/espacios, VIN, marca, cliente, historial, sin VIN, AJAX, 403.
  - _Requirements: 17.1–17.10, 2, 3, 4_

- [x] 21. Trabajadores
  - [x] 21.1 Controlador: `q`, `estado`, `asistencia`, `pago_min`, `pago_max`, `orden`.
  - [x] 21.2 Búsqueda por DNI/nombre/apellidos; asistencia de hoy con zona horaria de la app.
  - [x] 21.3 `buscar()` con HTML de filas y tarjetas; ruta `trabajadores/buscar`.
  - [x] 21.4 Vista y JS; `data-trabajador-id` conservado en badge y botón (también en filas AJAX).
  - [x] 21.5 Tests `TrabajadorFiltrosTest.php`: DNI, nombre, estado, asistencia, pago, AJAX, 403.
  - _Requirements: 18.1–18.10, 2, 3, 4_

- [x] 22. Proveedores
  - [x] 22.1 Controlador: `q`, `estado`, `con_compras`, `condicion`, `orden`.
  - [x] 22.2 Búsqueda por RUC, razón social y dirección; estado `1`/`0`.
  - [x] 22.3 `buscar()` con HTML de filas y tarjetas; ruta `proveedores/buscar`.
  - [x] 22.4 Vista y JS.
  - [x] 22.5 Tests `ProveedorFiltrosTest.php`: RUC, razón social, estado, con/sin compras, condición, AJAX, 403.
  - _Requirements: 19.1–19.9, 2, 3, 4_

- [x] 23. Servicios
  - [x] 23.1 Controlador: `q`, `activo`, `por_unidad`, `precio_min`, `precio_max`, `uso`, `orden`.
  - [x] 23.2 Búsqueda por nombre/descripción; orden por `orden` y nombre.
  - [x] 23.3 `buscar()` con HTML de filas y tarjetas; ruta `servicios/buscar`.
  - [x] 23.4 Vista y JS.
  - [x] 23.5 Tests `ServicioFiltrosTest.php`: nombre, activo, por unidad, precio, uso, AJAX, 403.
  - _Requirements: 20.1–20.9, 2, 3, 4_

- [x] 24. Checkpoint Ola 3
  - Suites + Pint.
  - Verificar búsqueda por placa con y sin guiones y por DNI con ceros iniciales.
  - Revisar privacidad: DNI/teléfono solo dentro del panel autorizado.
  - Resultado: 1266 tests PHP y 178 tests JS en verde; `npm run build`, `view:cache` y Pint correctos. Se añadieron 35 tests de feature para la ola.
  - _Requirements: 4.6–4.8, 16.10, 24.9_

---

### Ola 4 — Accesos y catálogos

- [x] 25. Auditoría
  - [x] 25.1 Exponer `usuario_id` en la vista con `<select>`.
  - [x] 25.2 Corregir el `for` y el texto del campo de registro (“Id del registro”).
  - [x] 25.3 `paginate(10)->withQueryString()`; orden fecha desc/asc.
  - [x] 25.4 Mantener la tabla de consulta sin tarjetas y sin búsqueda JSON.
  - [x] 25.5 Tests `AuditoriaFiltrosTest.php`: módulo, acción, usuario, registro, fechas, paginación, 403.
  - _Requirements: 21.1–21.8, 2, 3, 4_

- [x] 26. Usuarios
  - [x] 26.1 Controlador: `q`, `rol`, `estado`, `email_verificado`, `bloqueado`, `orden`.
  - [x] 26.2 Búsqueda por nombre/email; nunca password; `whereHas('roles')`.
  - [x] 26.3 `buscar()` con HTML de filas y tarjetas; ruta `users/buscar`.
  - [x] 26.4 Vista y JS.
  - [x] 26.5 Tests `UserFiltrosTest.php`: nombre, email, rol, estado, verificación, bloqueo, AJAX, 403.
  - _Requirements: 22.1–22.10, 2, 3, 4_

- [x] 27. Catálogos menores
  - [x] 27.1 Roles: `q` (nombre o permiso) y `protegido`; `whereHas('permissions')`; sin paginación.
  - [x] 27.2 Métodos de pago: `q`, `activo`, `es_efectivo`, `uso`; `withQueryString()`.
  - [x] 27.3 Tipos de vehículo: `q`, `precio_min`, `precio_max`, `uso`; `withQueryString()`.
  - [x] 27.4 Categorías: `q`, `visible_web`, `productos`, `orden`; `categorias.buscar` aplica filtros y devuelve `html_tarjetas`.
  - [x] 27.5 Marcas: `q`, `visible_web`, `productos`, `orden`; `marcas.buscar` aplica filtros y devuelve `html_tarjetas`.
  - [x] 27.6 `withCount('productos')` reemplaza a `contador_productos` para mostrar, filtrar y ordenar.
  - [x] 27.7 Tests `CatalogoFiltrosTest.php`: roles, métodos, tipos, categorías, marcas, AJAX, 403. Se agregaron endpoints AJAX también a roles, métodos y tipos.
  - _Requirements: 23.1–23.8, 2, 3, 4_

- [x] 28. Checkpoint Ola 4
  - Suites + Pint.
  - Verificar consistencia visual de filtros en catálogos pequeños.
  - Revisar que Categorías/Marcas actualicen tabla y tarjetas al buscar.
  - Resultado: 1289 tests PHP y 178 tests JS en verde; `npm run build`, `view:cache` y Pint correctos. Se añadieron 23 tests de feature para la ola.
  - _Requirements: 4.6–4.8, 23.7, 24.9_

---

### Ola 5 — Cierre

- [x] 29. Documentación
  - [x] 29.1 Actualizar `docs/plan-filtros-busqueda-listados.md` con el estado final por ola.
  - [x] 29.2 Actualizar `.kiro/reajuste-listados.md` con el enlace al spec y las convenciones de filtros.
  - [x] 29.3 Documentar el diccionario final de parámetros y los filtros por módulo (Anexos A/B y fichas por módulo del plan).
  - _Requirements: 24.6, 24.7_

- [x] 30. Verificación final
  - [x] 30.1 Ejecutar `composer run test`: 1293 tests en verde.
  - [x] 30.2 Ejecutar `npm run test`: 178 tests en verde.
  - [x] 30.3 Ejecutar `vendor/bin/pint`: sin cambios.
  - [x] 30.4 Ejecutar `npm run build` y verificar que cada módulo JS esté en `vite.config.js` (20/20 en manifest y `@vite`).
  - [x] 30.5 Revisar a 390 px: filtros en una columna, chips con wrap, tabla con `overflow-x-auto`, tarjetas `md:hidden` y tabla `max-md:hidden` en las 22 vistas.
  - [x] 30.6 Revisar N+1: `ListadoConsultasTest` usa `DB::listen` en Ventas, Lavados y Kardex con 10 filas.
  - [x] 30.7 Verificar permisos 403 en cada endpoint `buscar`: `BuscarPermisosTest` cubre los 20 endpoints del panel.
  - _Requirements: 2.13, 4.3, 4.6–4.8, 24.9_

- [x] 31. Checkpoint final
  - Revisar que no queden hallazgos abiertos del plan (H-01 a H-15) sin decisión: todos resueltos, mitigados o fuera de alcance documentados.
  - Confirmar que no se introdujeron migraciones ni cambios de esquema.
  - Confirmar que los módulos fuera de alcance no fueron modificados.
  - Resultado: suite PHP 1293 tests, suite JS 178 tests, build y Pint correctos; sin migraciones nuevas.
  - _Requirements: 24.8, 24.9; Out of Scope_

---

## Riesgos y mitigaciones

| Riesgo | Mitigación |
| --- | --- |
| Sobre-filtrar la cola de pendientes | Máximo 3 filtros + búsqueda por placa; sin fechas/montos por defecto. |
| Consultas lentas por `LIKE '%texto%'` | Debounce, límite 20, índices en FK/fechas; evaluar FULLTEXT si crece. |
| Filtros perdidos al paginar | `withQueryString()` obligatorio en cada módulo. |
| Divergencia tabla/tarjeta | Partials únicos consumidos por `index` y `buscar`. |
| Duplicados por relaciones | `whereHas`/`has`, nunca `join` manual. |
| Pérdida de `q` al cambiar un filtro | `q` dentro del form o hidden sincronizado. |
| Regresión por Vite | Cada módulo en `vite.config.js` y `@vite`. |
| Exposición de datos personales | Permisos de ruta; no loguear `q` con DNI/teléfono/email. |
| Fechas desfasadas | `America/Lima`, `CarbonImmutable::today()`, validación `Y-m-d`. |

---

## Notas

- Las tareas de prueba no son opcionales: un módulo sin tests no se considera terminado.
- Los checkpoints de ola deben ejecutarse antes de iniciar la siguiente.
- No se agregan permisos nuevos; se reutilizan los existentes.
- No se modifican los módulos de la sección “Out of Scope”.
- Si un módulo requiere un campo nuevo (cliente en ventas, correlativo en tickets), se abre un spec separado y no se mezcla con esta funcionalidad.
