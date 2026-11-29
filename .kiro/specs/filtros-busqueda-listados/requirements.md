# Requirements Document — Filtros y búsqueda en listados

## Introduction

El panel operativo tiene 23 listados con tabla. Solo Productos, Categorías y Marcas tienen búsqueda dinámica, y solo Productos, Compras, Ajustes, Kardex y Auditoría tienen filtros. Los listados de mayor volumen —Ventas, Lavados, Cambio de aceite, Kardex, Devoluciones y Caja— se recorren hoy con paginación de 10 en 10 sin forma de localizar un registro por identificador, fecha, usuario, método de pago o estado.

Esta funcionalidad extrae el patrón ya probado del listado de Productos —filtros combinables por query string, auto-envío, búsqueda AJAX con debounce, contador, estados vacíos, tabla + tarjetas y paginación que conserva filtros— y lo aplica a todos los listados donde el volumen o la operación lo justifican. Incluye helpers reutilizables, un contrato único de búsqueda, fichas por módulo, pruebas de ejemplo y de propiedades, y un plan de implementación por olas.

El documento de análisis que origina este spec es `docs/plan-filtros-busqueda-listados.md`. Las decisiones de responsive y tarjetas se rigen por `.kiro/reajuste-listados.md` y `.kiro/specs/mejora-responsive-panel`.

## Glossary

- **Listado**: vista de índice que muestra una colección paginada de registros.
- **Filtro combinable**: parámetro de query string que restringe la colección y puede convivir con otros filtros.
- **Búsqueda dinámica**: búsqueda por texto (`q`) con debounce que actualiza la tabla y las tarjetas sin recargar la página.
- **Query string**: estado visible del listado en la URL; es compartible y sobrevive al botón “atrás”.
- **`q`**: parámetro de texto libre. Se normaliza (trim, espacios colapsados, máximo 80 caracteres).
- **`FiltrosListado`**: helper PHP `App\Support\FiltrosListado` con `texto()`, `like()`, `rangoFechas()` y `orden()`.
- **`buscador-listado.js`**: helper JS reutilizable que combina `q` con los filtros activos y actualiza la UI.
- **`aplicarFiltros()`**: método privado del controlador que aplica todos los filtros; se comparte entre `index()` y `buscar()`.
- **`buscar()`**: endpoint AJAX del listado. Devuelve filas/tarjetas renderizadas o un estado sin resultados.
- **`total`**: cantidad real de coincidencias, antes del límite de 20.
- **`mostrados`**: cantidad de registros incluidos en la respuesta AJAX.
- **`truncado`**: indicador booleano de que `total > mostrados`.
- **`withQueryString()`**: método de paginación que conserva los filtros en los enlaces de página.
- **Estado vacío**: mensaje diferenciado para “no hay datos”, “los filtros no coinciden” y “la búsqueda no encontró”.
- **Tarjeta de fila**: representación móvil de un registro mediante `x-tarjeta-fila`.
- **Listado de consulta**: listado sin acciones de escritura (Kardex, Caja historial, Auditoría, Ajustes, Devoluciones). No usa tarjetas, pero sí filtros.
- **Listado de gestión**: listado con acciones de escritura (crear, editar, activar, eliminar). Usa tabla + tarjetas.
- **Zona horaria de la app**: `America/Lima`, configurada en `config/app.php`.
- **Whitelist**: lista cerrada de valores admitidos para un parámetro; cualquier otro valor se ignora.
- **Eager loading**: carga anticipada de relaciones con `with()` para evitar N+1.

## Resumen de requisitos

| Requisito | Contenido | Ola | Prioridad |
| ---: | --- | ---: | --- |
| 1 | Fundación reutilizable | 0 | P0 |
| 2 | Contrato de experiencia | 0 | P0 |
| 3 | Seguridad, validación y rendimiento | 0 | P0 |
| 4 | Rutas, permisos, Vite y pruebas | 0 | P0 |
| 5 | Ventas | 1 | P0 |
| 6 | Lavados confirmados | 1 | P0 |
| 7 | Cambio de aceite confirmados | 1 | P0 |
| 8 | Lavados pendientes | 1 | P0 |
| 9 | Cambio de aceite pendientes | 1 | P0 |
| 10 | Caja historial | 1 | P0 |
| 11 | Compras | 2 | P1 |
| 12 | Kardex | 2 | P1 |
| 13 | Ajustes de inventario | 2 | P1 |
| 14 | Devoluciones | 2 | P1 |
| 15 | Productos (extensiones) | 2 | P1 |
| 16 | Clientes | 3 | P1 |
| 17 | Vehículos | 3 | P1 |
| 18 | Trabajadores | 3 | P2 |
| 19 | Proveedores | 3 | P2 |
| 20 | Servicios | 3 | P2 |
| 21 | Auditoría | 4 | P2 |
| 22 | Usuarios | 4 | P2 |
| 23 | Catálogos menores | 4 | P3 |
| 24 | Pruebas, documentación y no regresión | 5 | P0 |

---

## Requirements

### Requirement 1: Fundación reutilizable de filtros y búsqueda

**User Story:** Como desarrollador, quiero helpers y componentes únicos para filtros y búsqueda, para implementar 23 listados sin duplicar lógica ni divergir en comportamiento.

#### Acceptance Criteria

1. THE Sistema SHALL incluir `app/Support/FiltrosListado.php` con los métodos estáticos `texto()`, `like()`, `rangoFechas()` y `orden()`.
2. WHEN `FiltrosListado::texto()` recibe un valor, THE helper SHALL aplicar `trim`, colapsar espacios consecutivos y limitar el resultado a 80 caracteres.
3. WHEN `FiltrosListado::like()` recibe un texto, THE helper SHALL neutralizar los comodines `%` y `_` antes de construir el patrón `LIKE`.
4. WHEN `FiltrosListado::rangoFechas()` recibe `desde` y/o `hasta`, THE helper SHALL interpretarlos en la zona horaria de la app, incluir el día `desde` completo y excluir el día siguiente a `hasta` (intervalo semiabierto) cuando la columna sea `datetime`.
5. WHEN `FiltrosListado::orden()` recibe un valor desconocido o vacío, THE helper SHALL aplicar el orden por defecto definido en el mapa whitelist.
6. THE Sistema SHALL incluir `resources/js/utils/buscador-listado.js` con las funciones exportadas `construirUrlBusqueda()` e `initBuscadorListado()`.
7. THE `buscador-listado.js` SHALL aplicar debounce de 400 ms, cancelar la petición anterior con `AbortController`, restaurar el HTML original al vaciar el campo y actualizar tabla, tarjetas, contador y estados vacíos.
8. THE Sistema SHALL incluir `resources/views/partials/filtros-activos.blade.php`, que renderiza un chip removible por filtro activo y un enlace “Limpiar todo”.
9. THE fundación SHALL NOT requerir migraciones de esquema; cualquier módulo que necesite datos nuevos (por ejemplo, cliente en ventas o correlativo en tickets) SHALL tratarse en un spec separado.

---

### Requirement 2: Contrato de experiencia de búsqueda y filtros

**User Story:** Como operador, quiero encontrar un registro con una combinación de texto y filtros, y entender por qué un listado está vacío, para trabajar sin recorrer páginas ni adivinar.

#### Acceptance Criteria

1. THE Listado SHALL incluir un `<input type="search">` y un formulario `GET` con los filtros; el texto `q` SHALL formar parte del mismo formulario o sincronizarse con un campo oculto para no perderse al cambiar un filtro.
2. WHEN el usuario cambia un `<select>` de filtro, THE formulario SHALL enviarse automáticamente si es válido (`data-auto-submit`).
3. WHEN el usuario escribe en el buscador, THE JS SHALL esperar 400 ms desde la última tecla antes de consultar.
4. THE Listado SHALL conservar su estado en la URL y SHALL NOT usar `localStorage` ni estado de sesión para filtros.
5. WHEN existe al menos un filtro activo, THE Listado SHALL mostrar un enlace “Limpiar filtros” que vuelve a la ruta del listado sin parámetros.
6. WHEN existen tres o más filtros activos, THE Listado SHALL mostrar chips removibles con el nombre y valor de cada filtro.
7. THE Listado SHALL mostrar un contador: en servidor “Mostrando X–Y de Z”; en búsqueda AJAX “N resultados para «texto»”.
8. WHEN la búsqueda AJAX se trunca por el límite de 20, THE contador SHALL indicar “Mostrando 20 de N”.
9. THE Listado SHALL distinguir tres estados vacíos: “No hay registros”, “No hay coincidencias con los filtros” y “No se encontraron resultados para la búsqueda”.
10. THE Listado SHALL paginar de 10 en 10 y SHALL usar `withQueryString()` para conservar todos los filtros en los enlaces de página.
11. THE Listado SHALL actualizar tabla y tarjetas con el mismo conjunto de registros cuando el módulo tenga ambas representaciones.
12. THE Listado SHALL mantener los hooks de JavaScript existentes (`data-confirm`, `data-toggle-status`, `data-stock-btn`, `data-requiere-caja`, `data-badge`, `data-stock-value`, `data-user-id`, `data-trabajador-id`) en tabla y tarjeta.
13. THE Listado SHALL cumplir accesibilidad y modo oscuro: `<label for>` o `aria-label` en cada control, `aria-live="polite"` en el contador, acciones de tarjeta de al menos 44 px y clases semánticas (`input-main`, `border-main`, `bg-surface`, `text-primary`, `text-secondary`).
14. THE Listado SHALL NOT incluir bloques `<script>` de comportamiento; solo se admite la inicialización de datos (`window.x = @json(...)`) antes de `@vite`.

---

### Requirement 3: Seguridad, validación y rendimiento

**User Story:** Como responsable del sistema, quiero que los filtros no permitan manipular consultas ni expongan datos, y que los listados sigan siendo rápidos al crecer.

#### Acceptance Criteria

1. WHEN un filtro de enumeración recibe un valor fuera de su catálogo, THE controlador SHALL ignorarlo (comportamiento “sin filtro”) y SHALL NOT devolver un error 500.
2. WHEN un filtro de clave foránea recibe un valor no numérico o menor o igual a cero, THE controlador SHALL ignorarlo.
3. WHEN un filtro de fecha recibe un formato distinto de `Y-m-d`, THE controlador SHALL rechazar la petición con un error de validación.
4. WHEN se reciben `desde` y `hasta`, THE controlador SHALL validar que `hasta` sea mayor o igual que `desde`.
5. WHEN se reciben `*_min` y `*_max`, THE controlador SHALL validar que sean numéricos, no negativos y que `min` no supere a `max`.
6. THE controlador SHALL construir los patrones `LIKE` con `FiltrosListado::like()` y SHALL NOT interpolar el texto del usuario directamente en SQL crudo.
7. THE controlador SHALL aplicar `orden` mediante un mapa whitelist y SHALL NOT pasar el valor de la URL directamente a `orderBy()`.
8. THE controlador SHALL usar `whereHas()`/`has()`/`doesntHave()` para filtros relacionales y SHALL NOT usar `join` manual cuando pueda producir filas duplicadas.
9. THE controlador SHALL cargar con `with()` las relaciones que la vista consume, para evitar N+1.
10. THE endpoint `buscar()` SHALL limitar la respuesta a 20 registros y SHALL calcular `total` con un `count()` previo al límite.
11. THE listados con volumen alto SHALL tener índices en las columnas de filtro y fecha indicadas en el diseño (por ejemplo, `ventas(created_at)`, `lavados(estado, fecha)`, `movimientos_kardex(fecha_movimiento)`).
12. THE endpoint `buscar()` SHALL declararse dentro del mismo grupo de permisos que `index()` y SHALL responder 403 a un usuario sin permiso.
13. THE listados de Clientes, Usuarios y Auditoría SHALL NOT incluir DNI, teléfono, email ni IP en la query string de búsqueda compartida ni en logs de aplicación.
14. THE filtros de fecha SHALL construirse con `now()`/`CarbonImmutable::today()` de la app y SHALL NOT depender de la hora del servidor ni de `date()` crudo.
15. WHEN un listado usa tarjetas de consulta (Kardex, Caja, Auditoría, Ajustes, Devoluciones), THE respuesta AJAX SHALL omitir `html_tarjetas` y el JS SHALL funcionar sin ese contenedor.

---

### Requirement 4: Integración de rutas, permisos, Vite y pruebas

**User Story:** Como desarrollador, quiero que cada módulo siga las convenciones del proyecto, para que los filtros funcionen igual en desarrollo y en producción.

#### Acceptance Criteria

1. THE Sistema SHALL registrar cada endpoint de búsqueda como `GET <modulo>/buscar` con nombre `<modulo>.buscar`, antes del `Route::resource` del mismo prefijo.
2. THE endpoint `buscar()` SHALL estar dentro del mismo grupo `permission:` que el listado correspondiente.
3. THE módulo JS de cada listado SHALL agregarse al array `input` de `vite.config.js` y cargarse con `@vite()` al final del `@section('content')`.
4. THE vistas SHALL reutilizar partials de filas y tarjetas (`<modulo>/partials/filas.blade.php`, `<modulo>/partials/tarjetas.blade.php`) para que `index()` y `buscar()` rendericen el mismo markup.
5. WHEN se agrega o modifica un filtro, THE desarrollador SHALL agregar pruebas de ejemplo y de propiedades según el diseño.
6. THE suite `composer run test` SHALL pasar después de cada ola.
7. THE suite `npm run test` SHALL pasar cuando se modifique JavaScript.
8. THE código SHALL pasar `vendor/bin/pint` sin cambios pendientes.

---

### Requirement 5: Ventas

**User Story:** Como administrador o cajero, quiero encontrar una venta por correlativo, fecha, usuario, método de pago, monto o devolución, para cuadrar caja y atender reclamos.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /ventas`, THE controlador SHALL aceptar los parámetros `q`, `desde`, `hasta`, `usuario_id`, `metodo_pago`, `total_min`, `total_max`, `con` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir `correlativo`, `observacion` y el nombre del producto en `detalles.producto`, agrupando los `OR` en un closure.
3. WHEN se envían `desde`/`hasta`, THE filtro SHALL aplicarse sobre `created_at` con límites inclusivos.
4. WHEN se envía `usuario_id`, THE filtro SHALL aplicarse por igualdad.
5. WHEN se envía `metodo_pago`, THE filtro SHALL incluir las ventas que tengan al menos una línea de pago con ese código, incluidas las de pago mixto.
6. WHEN se envían `total_min`/`total_max`, THE filtro SHALL aplicarse sobre `total`.
7. WHEN se envía `con=devolucion` o `con=sin_devolucion`, THE filtro SHALL usar `has('devoluciones')` o `doesntHave('devoluciones')`.
8. THE orden SHALL admitir `recientes` (defecto), `antiguos`, `total_desc` y `total_asc`, con desempate por `id`.
9. THE endpoint `ventas.buscar` SHALL devolver `success`, `total`, `mostrados`, `truncado`, `html` y `html_tarjetas`.
10. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
11. THE listado SHALL conservar los filtros al paginar y SHALL mostrar los tres estados vacíos.
12. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 6: Lavados confirmados

**User Story:** Como operador, quiero encontrar lavados por placa, cliente, fecha, tipo de vehículo, trabajador, servicio o método de pago, para resolver consultas y medir productividad.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /lavados/confirmados`, THE controlador SHALL aceptar `q`, `desde`, `hasta`, `tipo_vehiculo_id`, `nivel_suciedad`, `trabajador_id`, `servicio_id`, `metodo_pago`, `usuario_id`, `total_min`, `total_max`, `orden` y el hidden `vista=confirmados`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir la placa del vehículo, el nombre/DNI del cliente y el `#id` del ticket.
3. THE filtro `tipo_vehiculo_id` SHALL aplicarse sobre `tipo_vehiculo_id`; el filtro `nivel_suciedad` SHALL validarse contra `Lavado::SUCIEDAD`.
4. THE filtro `trabajador_id` SHALL usar `whereHas('trabajadores')`; el filtro `servicio_id` SHALL usar `whereHas('servicios')`.
5. THE filtro `metodo_pago` SHALL usar `whereHas('pagos.metodoPago')`.
6. THE rango de fechas SHALL aplicarse sobre `fecha`; los totales sobre `total`.
7. THE orden SHALL admitir `recientes` (defecto: `atencion_fin_at DESC, created_at DESC, id DESC`), `antiguos`, `total_desc`, `total_asc` y `tiempo_desc`.
8. THE endpoint `lavados.buscar` SHALL devolver el contrato definido en el Requisito 5.9, SHALL respetar el scope `confirmados()` cuando la vista envíe `vista=confirmados` y SHALL aplicar `pendientes()` en caso contrario.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()` y conservar filtros.
10. THE listado SHALL actualizar tabla y tarjetas con el mismo conjunto.
11. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 7: Cambio de aceite confirmados

**User Story:** Como operador, quiero encontrar cambios de aceite por placa, cliente, fecha, trabajador, producto o método de pago, para responder consultas y analizar ventas.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /cambio-aceite/confirmados`, THE controlador SHALL aceptar `q`, `desde`, `hasta`, `trabajador_id`, `producto_id`, `metodo_pago`, `usuario_id`, `total_min`, `total_max`, `orden` y el hidden `vista=confirmados`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir placa, nombre/DNI del cliente, `descripcion` y nombre del producto utilizado.
3. THE filtro `trabajador_id` SHALL usar `whereHas('trabajadores')`; `producto_id` SHALL usar `whereHas('productos')`.
4. THE filtro `metodo_pago` SHALL usar `whereHas('pagos.metodoPago')`.
5. THE rango de fechas SHALL aplicarse sobre `fecha`; los totales sobre `total`.
6. THE orden SHALL admitir `recientes` (defecto: `atencion_fin_at DESC, created_at DESC, id DESC`), `antiguos`, `total_desc`, `total_asc` y `tiempo_desc`.
7. THE endpoint `cambio-aceite.buscar` SHALL devolver el contrato del Requisito 5.9, SHALL respetar el scope `confirmados()` cuando la vista envíe `vista=confirmados` y SHALL aplicar `pendientes()` en caso contrario.
8. THE listado SHALL paginar de 10 en 10 con `withQueryString()` y conservar filtros.
9. THE listado SHALL actualizar tabla y tarjetas con el mismo conjunto.
10. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 8: Lavados pendientes

**User Story:** Como operador de mostrador, quiero localizar un lavado pendiente por placa o cliente sin recorrer la cola, para responder “¿ya está listo?” sin frenar la atención.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /lavados`, THE controlador SHALL aceptar `q`, `tipo_vehiculo_id`, `nivel_suciedad`, `trabajador_id`, `orden` y el hidden `vista=pendientes`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir placa y nombre/DNI del cliente.
3. THE listado SHALL mantener el scope `pendientes()` y el orden de cola por defecto (`created_at DESC, id DESC`).
4. THE listado de lavados pendientes SHALL NOT exponer el filtro `eta`.
5. THE listado SHALL NOT aplicar un rango de fechas por defecto ni un rango de montos; la cola debe permanecer corta y accionable.
6. THE estimación de entrega SHALL calcularse sobre la colección ya filtrada y paginada, sin alterar el orden ni perder registros.
7. THE endpoint `lavados.buscar` SHALL respetar el scope `pendientes()` cuando la vista envíe `vista=pendientes` (valor por defecto) y devolver tabla y tarjetas.
8. THE listado SHALL paginar de 10 en 10 y conservar filtros.
9. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 9: Cambio de aceite pendientes

**User Story:** Como operador, quiero localizar un cambio de aceite pendiente por placa o cliente, para informar el estado del servicio.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /cambio-aceite`, THE controlador SHALL aceptar `q`, `trabajador_id`, `eta`, `orden` y el hidden `vista=pendientes`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir placa y nombre/DNI del cliente.
3. THE listado SHALL mantener el scope `pendientes()` y el orden de cola por defecto.
4. THE filtro `eta` SHALL admitir `en_curso` y `vencido`, con la misma semántica del Requisito 8.4.
5. THE listado SHALL NOT aplicar rango de fechas ni de montos por defecto.
6. THE endpoint `cambio-aceite.buscar` SHALL respetar el scope `pendientes()` cuando la vista envíe `vista=pendientes` (valor por defecto) y devolver tabla y tarjetas.
7. THE listado SHALL paginar de 10 en 10 y conservar filtros.
8. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 10: Caja historial

**User Story:** Como administrador, quiero filtrar las cajas cerradas por fecha, usuario y diferencia de arqueo, para detectar faltantes y cuadrar el efectivo.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /caja/historial`, THE controlador SHALL aceptar `q`, `desde`, `hasta`, `usuario_id`, `diferencia`, `monto_min`, `monto_max` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir el nombre del usuario y `observacion_arqueo` mediante `whereHas('user')` y columnas propias.
3. THE rango de fechas SHALL aplicarse sobre `fecha_cierre`; los montos sobre `monto_inicial` o `efectivo_contado`, según se documente en la vista.
4. THE filtro `diferencia` SHALL admitir `cuadrada` (`diferencia = 0`), `sobrante` (`> 0`) y `faltante` (`< 0`).
5. THE listado SHALL NOT filtrar por el balance final calculado, porque no está almacenado; solo por columnas persistidas.
6. THE orden SHALL admitir `cierre_desc` (defecto), `cierre_asc` y `diferencia_desc`.
7. THE endpoint `caja.historial.buscar` SHALL devolver solo `html` (sin `html_tarjetas`) y respetar el scope `cerrada()`.
8. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
9. THE listado SHALL estar protegido por el permiso `historial-caja`.
10. THE ruta `historial/buscar` SHALL declararse antes de `caja/{caja}` para evitar que `historial` se interprete como un id.

---

### Requirement 11: Compras

**User Story:** Como administrador, quiero encontrar compras por proveedor, documento, fecha, estado, usuario o egreso, para controlar abastecimiento y pagos.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /compras`, THE controlador SHALL aceptar `q`, `estado`, `proveedor_id`, `desde`, `hasta`, `usuario_id`, `total_min`, `total_max`, `con` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir `correlativo`, `tipo_documento`, `numero_documento`, razón social del proveedor y RUC.
3. THE filtros `estado` y `proveedor_id` SHALL conservar el comportamiento actual y validar sus valores.
4. THE rango de fechas SHALL aplicarse sobre `fecha`.
5. THE filtro `con` SHALL admitir `egreso` (`egreso_caja_id` no nulo) y `sin_egreso` (`egreso_caja_id` nulo).
6. THE rango de totales SHALL aplicarse sobre `total`.
7. THE orden SHALL admitir `fecha_desc` (defecto), `fecha_asc` y `total_desc`.
8. THE endpoint `compras.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-compras`.

---

### Requirement 12: Kardex

**User Story:** Como auditor, quiero buscar movimientos por producto, tipo, fuente, origen, usuario o fecha, para reconstruir la trazabilidad de una existencia.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /kardex`, THE controlador SHALL aceptar `q`, `producto_id`, `tipo`, `fuente`, `origen_id`, `usuario_id`, `desde`, `hasta` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir el nombre del producto y `origen_id`.
3. THE filtro `tipo` SHALL admitir `entrada` y `salida`.
4. THE filtro `fuente` SHALL validarse contra `KardexService::FUENTES` y conservar el comportamiento actual.
5. THE rango de fechas SHALL aplicarse sobre `fecha_movimiento`.
6. THE orden SHALL admitir `fecha_desc` (defecto) y `fecha_asc`.
7. THE endpoint `kardex.buscar` SHALL devolver solo `html` (listado de consulta, sin tarjetas).
8. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
9. THE listado SHALL estar protegido por el permiso `acceso-auditoria`.

---

### Requirement 13: Ajustes de inventario

**User Story:** Como administrador de inventario, quiero encontrar ajustes por tipo, fecha, usuario, motivo o producto, para auditar pérdidas y correcciones.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /ajustes`, THE controlador SHALL aceptar `q`, `tipo`, `desde`, `hasta`, `usuario_id`, `producto_id` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir `correlativo`, `motivo`, `observaciones` y nombre del producto (`whereHas('productos')`).
3. THE filtro `tipo` SHALL validarse contra `AjusteInventario::TIPOS`; la vista SHALL leer las opciones de esa constante y SHALL NOT hardcodearlas.
4. THE rango de fechas SHALL aplicarse sobre `created_at`.
5. THE orden SHALL admitir `recientes` (defecto) y `antiguos`.
6. THE endpoint `ajustes.buscar` SHALL devolver solo `html` (sin tarjetas).
7. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
8. THE listado SHALL estar protegido por el permiso `acceso-ajustes`.

---

### Requirement 14: Devoluciones

**User Story:** Como administrador, quiero encontrar devoluciones por venta, producto, tipo, fecha, usuario o monto, para controlar el impacto financiero.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /devoluciones`, THE controlador SHALL aceptar `q`, `tipo`, `desde`, `hasta`, `usuario_id`, `venta`, `producto_id`, `total_min`, `total_max` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir el correlativo de la devolución, el correlativo de la venta original, el motivo y el nombre del producto.
3. THE filtro `tipo` SHALL admitir `devolucion` y `cambio`.
4. THE filtro `venta` SHALL permitir buscar por correlativo de venta y SHALL usar `whereHas('venta')`.
5. THE filtro `producto_id` SHALL usar `whereHas('detalles')` o la relación equivalente.
6. THE rango de fechas SHALL aplicarse sobre `created_at`; los montos sobre `total_devuelto`.
7. THE orden SHALL admitir `recientes` (defecto), `antiguos` y `total_desc`.
8. THE endpoint `devoluciones.buscar` SHALL devolver solo `html` (sin tarjetas).
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-ventas`.

---

### Requirement 15: Productos (extensiones del modelo de referencia)

**User Story:** Como administrador de inventario, quiero filtrar productos por marca, ordenar por stock o precio, limpiar filtros y detectar precios incoherentes, para completar el listado que sirve de modelo.

#### Acceptance Criteria

1. THE listado `productos.index` SHALL conservar los filtros actuales `categoria_id`, `estado`, `destino` y `stock`, y la búsqueda por nombre.
2. THE listado SHALL agregar el filtro `marca_id` y la columna Marca en tabla y tarjeta.
3. THE listado SHALL agregar `orden` con `nombre_asc` (defecto), `nombre_desc`, `stock_asc`, `stock_desc`, `precio_asc` y `precio_desc`.
4. THE listado SHALL agregar los filtros `foto` (`con_foto`: `foto` no nula y no vacía; `sin_foto`: nula o vacía) y `precio_incoherente` (`1`).
5. THE filtro `precio_incoherente` SHALL evaluarse con `whereColumn('precio_compra', '>', 'precio_venta')` y `precio_compra > 0` y `precio_venta > 0`, no con la columna booleana almacenada.
6. THE búsqueda AJAX SHALL devolver `total` real (antes del límite de 20), `mostrados` y `truncado`.
7. THE listado SHALL mostrar “Limpiar filtros” y chips de filtros activos.
8. THE listado SHALL corregir la inconsistencia entre `scopeConStock('sin_stock')` (`stock <= 0`) y `estaAgotado()` (`stock === 0`) para que badge y filtro usen el mismo criterio.
9. THE filas AJAX SHALL usar `data-confirm` en lugar de `onsubmit="confirm(...)"`.
10. THE endpoint `productos.buscar` SHALL respetar todos los filtros nuevos.

---

### Requirement 16: Clientes

**User Story:** Como recepcionista, quiero encontrar clientes por DNI, nombre, teléfono o placa, y segmentar por vehículos, cuenta web o lavados, para atender sin pedir datos repetidos.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /clientes`, THE controlador SHALL aceptar `q`, `con_vehiculos`, `con_cuenta`, `lavados`, `desde`, `hasta` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir DNI, nombre, apellidos, teléfono y placa de sus vehículos.
3. THE búsqueda por nombre completo SHALL dividir el texto en tokens y aplicar cada token a un grupo de columnas de nombre y apellidos, dentro de un closure.
4. THE filtro `con_vehiculos` SHALL usar `has('vehiculos')`/`doesntHave('vehiculos')`; `con_cuenta` SHALL usar `has('customerLink')`.
5. THE filtro `lavados` SHALL admitir `con_lavados` y `sin_lavados` mediante `has`/`doesntHave`.
6. THE rango de fechas SHALL aplicarse sobre `created_at` (fecha de alta).
7. THE orden SHALL admitir `alfabetico` (defecto por apellidos/nombre), `recientes` y `antiguos`.
8. THE endpoint `clientes.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-clientes` y SHALL NOT exponer DNI/teléfono fuera del panel autorizado.

---

### Requirement 17: Vehículos

**User Story:** Como recepcionista, quiero encontrar un vehículo por placa, VIN, marca, modelo o dueño, para abrir un ticket sin equivocarme de auto.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /vehiculos`, THE controlador SHALL aceptar `q`, `marca`, `con_historial`, `sin_vin` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir placa normalizada, VIN, marca, modelo, serie y nombre/DNI del cliente.
3. WHEN el texto parece una placa, THE controlador SHALL normalizarlo con `Vehiculo::normalizarPlaca()` antes de comparar.
4. THE filtro `marca` SHALL llenarse desde un catálogo dinámico (`distinct` de `vehiculos.marca`) y aplicarse por igualdad.
5. THE filtro `con_historial` SHALL admitir `con_historial` y `sin_historial` usando `has`/`doesntHave` sobre las relaciones `lavados()` y `cambioAceites()` del modelo `Vehiculo`; si no existen, SHALL agregarse como relaciones `hasMany`.
6. THE filtro `sin_vin` SHALL listar vehículos con `vin` nulo o vacío.
7. THE orden SHALL admitir `placa_asc` (defecto), `placa_desc` y `recientes`.
8. THE endpoint `vehiculos.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-vehiculos`.

---

### Requirement 18: Trabajadores

**User Story:** Como administrador, quiero encontrar trabajadores por DNI o nombre y filtrar por estado, asistencia de hoy o pago diario, para gestionar la planilla.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /trabajadores`, THE controlador SHALL aceptar `q`, `estado`, `asistencia`, `pago_min`, `pago_max` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir DNI, nombre y apellidos.
3. THE filtro `estado` SHALL admitir `activo` e `inactivo`.
4. THE filtro `asistencia` SHALL admitir `hoy` y `sin_asistencia_hoy`, comparando `asistencias.fecha` con `today()` en la zona horaria de la app.
5. THE rango `pago_min`/`pago_max` SHALL aplicarse sobre `pago_diario`.
6. THE orden SHALL admitir `nombre_asc` (defecto), `nombre_desc` y `recientes`.
7. THE endpoint `trabajadores.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
8. THE listado SHALL incluir `data-trabajador-id` en badge y botón de las filas renderizadas por AJAX.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-trabajadores`.

---

### Requirement 19: Proveedores

**User Story:** Como administrador, quiero encontrar proveedores por RUC o razón social y filtrar por estado o compras, para abastecer sin duplicar registros.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /proveedores`, THE controlador SHALL aceptar `q`, `estado`, `con_compras`, `condicion` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir RUC, razón social y dirección.
3. THE filtro `estado` SHALL admitir `1` (activo) y `0` (inactivo), respetando el `char(1)` de la tabla.
4. THE filtro `con_compras` SHALL admitir `con_compras` y `sin_compras` mediante `has`/`doesntHave`.
5. THE filtro `condicion` SHALL llenarse desde valores distintos existentes y aplicarse por igualdad.
6. THE orden SHALL admitir `razon_social_asc` (defecto) y `recientes`.
7. THE endpoint `proveedores.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
8. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
9. THE listado SHALL estar protegido por el permiso `acceso-proveedores`.

---

### Requirement 20: Servicios

**User Story:** Como administrador, quiero encontrar servicios por nombre o descripción y filtrar por estado, cobro por unidad, precio o uso, para mantener el catálogo alineado con la web.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /servicios`, THE controlador SHALL aceptar `q`, `activo`, `por_unidad`, `precio_min`, `precio_max`, `uso` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir nombre y descripción.
3. THE filtro `activo` SHALL admitir `1` y `0`; `por_unidad` SHALL admitir `1` y `0`.
4. THE rango `precio_min`/`precio_max` SHALL aplicarse sobre `precio`.
5. THE filtro `uso` SHALL admitir `con_uso` y `sin_uso` mediante `has('lavados')`.
6. THE orden SHALL admitir `orden_asc` (defecto: `orden`, luego `nombre`), `nombre_asc`, `precio_asc` y `precio_desc`.
7. THE endpoint `servicios.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
8. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
9. THE listado SHALL estar protegido por el permiso `acceso-servicios`.

---

### Requirement 21: Auditoría

**User Story:** Como auditor, quiero filtrar por usuario, módulo, acción, registro y fecha, para responder quién cambió qué y cuándo.

#### Acceptance Criteria

1. THE listado `auditoria.acciones.index` SHALL conservar los filtros `modulo`, `accion`, `registro_id`, `desde` y `hasta`.
2. THE vista SHALL exponer el filtro `usuario_id` que el controlador ya acepta, mediante un `<select>` de usuarios.
3. THE etiqueta del campo de registro SHALL decir “Id del registro” y su atributo `for` SHALL apuntar a `registro_id`, no a `usuario_id`.
4. THE listado SHALL paginar de 10 en 10 (hoy usa 15) y conservar filtros.
5. THE orden SHALL admitir `fecha_desc` (defecto) y `fecha_asc`.
6. THE listado SHALL NOT agregar búsqueda de texto libre sobre los JSON `datos_antes`/`datos_despues`.
7. THE listado SHALL mantenerse como tabla de consulta, sin tarjetas.
8. THE listado SHALL estar protegido por el permiso `acceso-auditoria`.

---

### Requirement 22: Usuarios

**User Story:** Como administrador, quiero encontrar usuarios por nombre o email y filtrar por rol, estado, verificación o bloqueo, para gestionar accesos.

#### Acceptance Criteria

1. WHEN el usuario accede a `GET /users`, THE controlador SHALL aceptar `q`, `rol`, `estado`, `email_verificado`, `bloqueado` y `orden`.
2. WHEN `q` tiene texto, THE búsqueda SHALL cubrir `name` y `email`; SHALL NOT buscar en `password`.
3. THE filtro `rol` SHALL usar `whereHas('roles')` contra el nombre del rol.
4. THE filtro `estado` SHALL admitir `activo` e `inactivo`.
5. THE filtro `email_verificado` SHALL admitir `1` y `0`.
6. THE filtro `bloqueado` SHALL listar usuarios con `locked_until` futuro.
7. THE orden SHALL admitir `nombre_asc` (defecto), `nombre_desc` y `ultimo_acceso_desc`.
8. THE endpoint `users.buscar` SHALL devolver tabla y tarjetas con el contrato del Requisito 5.9.
9. THE listado SHALL paginar de 10 en 10 con `withQueryString()`.
10. THE listado SHALL estar protegido por el permiso `acceso-usuarios`.

---

### Requirement 23: Catálogos menores (Roles, Métodos de pago, Tipos de vehículo, Categorías y Marcas)

**User Story:** Como administrador, quiero que los catálogos pequeños tengan el mismo lenguaje de búsqueda y filtros, para no cambiar de modelo mental entre módulos.

#### Acceptance Criteria

1. **Roles**: `GET /roles` SHALL aceptar `q` (nombre del rol o permiso) y `protegido`; SHALL usar `whereHas('permissions')`; no se pagina por volumen bajo.
2. **Métodos de pago**: `GET /metodos-pago` SHALL aceptar `q` (nombre/código), `activo`, `es_efectivo` y `uso` (`con_uso`/`sin_uso`); SHALL paginar con `withQueryString()`.
3. **Tipos de vehículo**: `GET /tipos-vehiculo` SHALL aceptar `q` (nombre), `precio_min`, `precio_max` y `uso`; SHALL paginar con `withQueryString()`.
4. **Categorías**: `GET /categorias` SHALL aceptar `q`, `visible_web`, `productos` (`con_productos`/`sin_productos`) y `orden`; el endpoint `categorias.buscar` SHALL aplicar los mismos filtros que el listado y devolver `html` y `html_tarjetas`.
5. **Marcas**: `GET /marcas` SHALL aceptar `q`, `visible_web`, `productos` (`con_productos`/`sin_productos`) y `orden`; el endpoint `marcas.buscar` SHALL aplicar los mismos filtros y devolver `html` y `html_tarjetas`.
6. THE conteo de productos por categoría/marca SHALL calcularse con `withCount('productos')` para filtrar y ordenar, en lugar de confiar en `categorias.contador_productos`.
7. THE catálogos con tarjetas SHALL actualizar tabla y tarjetas en la búsqueda AJAX.
8. THE listados SHALL conservar los permisos actuales (`acceso-roles`, `acceso-metodos-pago`, `acceso-tipos-vehiculo`, `acceso-inventario`).

---

### Requirement 24: Pruebas, documentación y no regresión

**User Story:** Como equipo, quiero que cada módulo tenga pruebas y que la documentación quede actualizada, para que la funcionalidad no se degrade con el crecimiento del sistema.

#### Acceptance Criteria

1. EACH módulo SHALL tener un feature test `<Modulo>FiltrosTest.php` que cubra: sin filtros, cada filtro por separado, combinación, valores desconocidos ignorados, paginación con filtros y permisos.
2. EACH módulo con búsqueda AJAX SHALL tener un test que verifique que `buscar()` respeta los filtros activos, devuelve `total` real y actualiza `html`/`html_tarjetas` (o solo `html` en listados de consulta).
3. THE suite SHALL incluir property tests para: constructor de URL, neutralización de comodines, ignorar enums desconocidos, subconjunto de resultados al combinar filtros, límites inclusivos de fecha, conservación de filtros en paginación y ausencia de duplicados con `whereHas`.
4. THE tests JS SHALL vivir en `tests/js/<modulo>/*.property.test.js` y SHALL usar `fast-check` con al menos 100 iteraciones.
5. EACH property test SHALL llevar el comentario `// Feature: filtros-busqueda-listados, Property N: <descripción>`.
6. THE documentación `docs/plan-filtros-busqueda-listados.md` SHALL actualizarse con el estado de implementación de cada ola.
7. THE guía `.kiro/reajuste-listados.md` SHALL enlazar este spec como complemento de filtros y búsqueda.
8. THE suite existente (`ProductoFiltrosTest`, `BuscadorCategoriasMarcasTest`, `PublicaProductosFiltrosPropertyTest`, `tests/js/productos/filtros.property.test.js`) SHALL seguir pasando.
9. THE comandos `composer run test`, `npm run test` y `vendor/bin/pint` SHALL ejecutarse antes del cierre de cada ola.

---

## Out of Scope

Los siguientes elementos no forman parte de esta funcionalidad y no deben implementarse como parte de ella:

1. **Reportes** (`reportes/*`): ya tienen su propio partial de filtros por rango de fechas y exportación CSV/PDF. Solo se admite unificar estilos visuales, no duplicar el buscador AJAX.
2. **Dashboard**: mantiene su selector de periodo (7/30/mes); no es un listado paginado.
3. **Asistencia**: mantiene su calendario y selector de fecha; no se agrega búsqueda de filas.
4. **IA / Pronóstico**: mantiene sus parámetros de modelo; no es un listado operativo.
5. **Sitio web** (`sitio-web/*`): editor, drag & drop, medios e historial; no se le aplica el buscador AJAX.
6. **Cuenta pública** (`cuenta/vehiculos`, `cuenta/carrito`): datos acotados al cliente autenticado; no se agrega búsqueda salvo necesidad futura.
7. **Tickets y vistas de detalle** (`show`, `ticket`, `detalle`): son registros únicos; no llevan filtros.
8. **Caja panel** (`caja.index`): es un panel operativo del turno; el historial es el que lleva filtros.
9. **Nuevos campos de esquema**: `cliente_id` en ventas, `correlativo` en lavados/cambios y cualquier migración de datos quedan fuera. Si el negocio los requiere, se abren specs independientes.
10. **Exportación CSV/PDF de listados filtrados**: no se agrega en esta fase; los reportes existentes ya exportan.
