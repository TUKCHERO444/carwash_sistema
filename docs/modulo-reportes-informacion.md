# Módulo de reportes: qué información muestra cada reporte

Documento de referencia que detalla, módulo por módulo, qué se muestra en cada
reporte del sistema. Útil para soporte y para validar que lo que se ve en
pantalla coincide con lo que se exporta.

## Elementos comunes a todos los reportes

- **Acceso:** menú lateral *Gestión Administrativa → Reportes*. Requiere el
  permiso RBAC `acceso-reportes` (solo el rol Administrador por defecto).
- **Índice:** `GET /reportes` (`reportes.index`) — cuadrícula de 9 tarjetas,
  una por reporte, con título y descripción.
- **Rango de fechas:** todos los reportes reciben `desde`/`hasta` (`Y-m-d`).
  Si no se envían, por defecto se usan los **últimos 30 días** (hoy incluido).
  La etiqueta del rango aplicado se muestra en la cabecera.
- **Filtros contextuales:** cada reporte añade selects propios debajo del rango
  (por ejemplo vehículo, servicio, trabajador, producto, categoría...). Siempre
  con opción "Todos" y botones **Filtrar** y **Limpiar**.
- **Acciones:** todos los reportes tienen los botones **Imprimir**
  (`window.print()`), **Exportar CSV** (añade `?export=csv` a la URL actual) y
  **Exportar PDF** (añade `?export=pdf`).
- **Formato CSV:** BOM UTF-8, separador de campos `;` (compatible Excel es-PE),
  fila de cabecera, sin paginación (detalle completo) y nombre de archivo
  descriptivo (`reporte-<modulo>-<fecha>.csv`).
- **Exportación PDF:** descarga A4 vertical (`application/pdf`) generada con
  dompdf desde `resources/views/reportes/pdf/*`. Replica los KPIs, agregados y
  el **detalle completo** (sin paginar) del reporte con los filtros aplicados.
  No incluye gráficos; el nombre de archivo es `reporte-<modulo>-<fecha>.pdf`.
- **Universo de datos:** solo se consideran operaciones **confirmadas**
  (lavados, cambios de aceite y ventas); los registros `pendiente` quedan
  excluidos de todos los cálculos.
- **Zona horaria:** todos los períodos se calculan en hora de Perú
  (`America/Lima`); las comparaciones de día usan el criterio: ventas →
  `created_at`, lavados → `fecha`, cambio de aceite → `created_at`.
- **Formato monetario:** todos los importes se muestran en S/ con 2 decimales.

---

## 1. Reporte de ingresos — `GET /reportes/ingresos` (`reportes.ingresos`)

Filtros: solo rango de fechas.

**KPIs (4 tarjetas):**
- Ingreso total (S/).
- Operaciones.
- Ticket promedio (S/).
- Por método de pago: Efectivo, Yape e Izipay (S/). El caso `mixto` se
  consolida repartiendo sus montos parciales entre los tres métodos.

**Desglose por fuente (3 tarjetas):** Ventas, Lavados y Cambio de aceite,
cada una con su subtotal del rango.

**Gráficos (Chart.js):**
- Barras **agrupadas** de ingresos diarios por fuente (Ventas / Lavados /
  Cambio de aceite), mismo tratamiento que «Atenciones por día» del resumen
  operativo: cada fuente se compara día a día (no se apila). La leyenda
  muestra el total del rango por fuente y el tooltip agrega el total del día.
- Dona de distribución por método de pago.

**Tabla "Días de mayor ingreso" (top N = 10 del rango):**
columnas `Fecha | Ventas | Lavados | Cambio de aceite | Total | Actividad dominante`.
La actividad dominante marca un badge (Ventas, Lavados o Cambio de aceite)
cuando una sola fuente representa ≥ 50 % del día; si no, muestra "Mixto".

**CSV:** serie diaria del rango: `fecha;ventas;lavados;cambio_aceite;total`.

---

## 2. Reporte de ventas — `GET /reportes/ventas` (`reportes.ventas`)

Filtros: rango, **Usuario** (`user_id`), **Método de pago** (Efectivo, Yape,
Izipay, Mixto) y **Correlativo** (búsqueda parcial por texto).

**KPIs (3):** Ingreso total, Operaciones y Ticket promedio.

**Tabla "Por usuario":** `Usuario | Ventas | Total`.

**Tabla "Por método de pago":** `Método | Operaciones | Total`.

**Tabla "Detalle" (paginada de 10 en 10 vía AJAX):**
`Correlativo | Fecha | Usuario | Método | Total`. Endpoint:
`GET /reportes/ventas/seccion/detalle`.

**CSV:** `id;correlativo;fecha;usuario;metodo_pago;total`.

---

## 3. Reporte de lavados — `GET /reportes/lavados` (`reportes.lavados`)

Filtros: rango, **Vehículo** (`tipo_vehiculo_id`), **Servicio** (`servicio_id`) y
**Trabajador** (`trabajador_id`).

**KPIs (3):** Ingreso total, Lavados confirmados y Ticket promedio.

Las cuatro tablas de este reporte (Por vehículo, Por servicio, Por trabajador
y Detalle) listan **10 filas por página** y paginan de forma **independiente**:
el enlace no recarga la vista completa ni las demás secciones. El endpoint
`GET /reportes/lavados/seccion/{vehiculo|servicio|trabajador|detalle}`
devuelve solo el HTML de la sección pedida (JSON `{html}`) y
`resources/js/reportes/secciones.js` reemplaza únicamente su contenido,
conservando los filtros vigentes.

**Tabla "Por vehículo":** `Placa | Lavados | Total`. Agrupa los lavados por
vehículo físico atendido (**placa** del automotor); los lavados sin automotor
registrado se agrupan bajo "Sin placa".

**Tabla "Por servicio":** `Nombre | Lavados | Total`.

**Tabla "Por trabajador":** `Nombre | Lavados | Total` (una operación cuenta
una vez por lavado en que participó el trabajador).

**Tabla "Detalle":**
`ID | Fecha | Cliente | Placa | Vehículo | Servicios | Total`. La columna
**Vehículo** muestra el **tipo de vehículo del ticket**
(`lavados.tipo_vehiculo_id` → `tipos_vehiculo`, el catálogo de tarifas usado al
registrar el lavado) y, como línea secundaria, marca y modelo del automotor.

**CSV:** `id;fecha;cliente;placa;vehiculo;servicios;total;estado`.

---

## 4. Reporte de cambio de aceite — `GET /reportes/cambio-aceite` (`reportes.cambioAceite`)

Filtros: rango, **Trabajador** (`trabajador_id`) y **Producto** (`producto_id`).

**KPIs (3):** Ingreso total, Cambios confirmados y Ticket promedio.

**Tabla "Por producto" (paginada de 10 en 10 vía AJAX):**
`Producto | Unidades | Total` (unidades consumidas).

**Tabla "Por trabajador" (paginada de 10 en 10 vía AJAX):**
`Trabajador | Cambios | Total`. Cada agregado tiene su propio endpoint
`GET /reportes/cambio-aceite/seccion/{productos|trabajadores}` y solo se
recarga esa tarjeta, conservando los filtros.

**Tabla "Detalle" (paginada de 10 en 10 vía AJAX):**
`ID | Fecha | Cliente | Placa | Trabajadores | Productos | Total`. Endpoint:
`GET /reportes/cambio-aceite/seccion/detalle`.

**CSV:** `id;fecha;cliente;placa;trabajadores;productos;total;estado`.

---

## 5. Reporte de inventario — `GET /reportes/inventario` (`reportes.inventario`)

Filtros: rango, **Categoría** (`categoria_id`) y **Marca** (`marca_id`).

**Tabla "Top de productos vendidos (por cantidad)" (top 20):**
`Producto | Categoría | Marca | Cantidad | Ingreso`. Combina la cantidad e
ingresos de `detalle_ventas` y `cambio_productos` confirmados del rango.

**Tabla "Stock actual valorizado" (paginada de 10 en 10 vía AJAX):**
`Producto | Stock | Valorizado` (Valorizado = `stock × precio_compra`;
**independiente del rango**). Endpoint:
`GET /reportes/inventario/seccion/stock`.

**Tabla "Resumen por categoría":** `Categoría | Productos | Stock | Ingresos`.

**Tabla "Resumen por marca":** `Marca | Productos | Stock | Ingresos`.

**CSV:** `producto;categoria;marca;cantidad_vendida;ingreso`.

---

## 6. Reporte de clientes y automotores — `GET /reportes/clientes` (`reportes.clientes`)

Filtros: solo rango de fechas.

**Tabla "Top clientes por gasto" (top 20 por gasto):**
`Cliente | Gasto | Visitas | Automotores | Lavados | Cambio de aceite | Visitas / mes`.

- **Automotores:** automotores **distintos atendidos** en el rango (unión de
  lavados confirmados y cambios de aceite confirmados).
- **Lavados:** automotores distintos con al menos un lavado confirmado.
- **Cambio de aceite:** automotores distintos con al menos un cambio confirmado.
- Un mismo automotor con lavado y cambio cuenta en sus dos columnas.
- Los automotores solo registrados (vinculados al cliente) que no fueron
  atendidos **no** cuentan aquí.

**Tabla "Automotores más atendidos" (top 20):**
`Placa | Cliente | Visitas` (visitas = lavados + cambios confirmados del
automotor en el rango).

**Tabla "Frecuencia por cliente" (paginada de 10 en 10 vía AJAX):**
`Cliente | Gasto | Visitas | Automotores | Visitas / mes`. En esta tabla
"Automotores" corresponde al número de automotores **registrados** del cliente
(no solo los atendidos). El paginador es visible y solo recarga esa tabla
(`GET /reportes/clientes/seccion/frecuencia`); el PDF exporta la colección
completa, no la página visible.

**CSV:** `cliente;gasto;visitas;automotores;lavados;cambio_aceite;visitas_por_mes`.

---

## 7. Reporte de caja — `GET /reportes/caja` (`reportes.caja`)

Filtros: rango de fechas por **fecha de cierre** (solo cajas cerradas).

**KPIs (4):** Cajas cerradas, Ingresos, Egresos y Saldo neto (suma de balances).

**Tabla "Balance por jornada" (paginada de 10 en 10 vía AJAX):**
`Caja | Usuario | Apertura | Cierre | Monto inicial | Ingresos | Egresos | Balance final`.

**Tabla "Egresos por categoría" (agregado):**
`Categoría | Cantidad | Total`.

**Tabla "Egresos por descripción" (agregado):**
`Descripción | Tipo de pago | Cantidad | Total`.

**Tabla "Detalle de egresos" (paginada de 10 en 10 vía AJAX):**
`Fecha | Caja | Descripción | Categoría | Usuario | Monto`. Endpoint:
`GET /reportes/caja/seccion/{balance|egresos}`.

**CSV:** `caja;usuario;apertura;cierre;monto_inicial;total_ingresos;total_egresos;balance_final`.

---

## 8. Reporte de personal — `GET /reportes/personal` (`reportes.personal`)

Filtros: **Mes** (`mes` en formato `Y-m`, por defecto el mes actual) y
**Trabajador** (`trabajador_id`, opcional).

**KPIs (3):** Trabajadores con marca, Días con marcación y
Total a pagar (jornales).

**Tabla de resumen por trabajador (paginada de 10 en 10 vía AJAX):**
`Trabajador | Jornal | Asistencias | % asistencia | Hora promedio | Total a pagar | Estado`.
Endpoint: `GET /reportes/personal/seccion/trabajadores`.
- **Asistencias:** días del mes con al menos una marcación.
- **% asistencia:** asistencias ÷ días con alguna marca en el mes.
- **Jornal:** el `pago_diario` del trabajador; si no tiene jornal (legado) se
  muestra el badge "Sin jornal" y el total a pagar figura como S/ 0.00.
- **Total a pagar:** `asistencias × pago_diario`.
- **Estado:** Activo / Inactivo.
- El total a pagar general aparece en el KPI "Total a pagar".

**CSV:** `trabajador;pago_diario;asistencias;porcentaje_asistencia;hora_promedio;total_pago;sin_jornal;activo`.

---

## 9. Reporte de kardex — `GET /reportes/kardex` (`reportes.kardex`)

Filtros: rango, **Producto** (`producto_id`) y **Tipo** (`entrada|salida`).

**Tabla "Movimientos agregados por producto" (paginada de 10 en 10 vía AJAX):**
`Producto | Entradas | Salidas | Saldo neto | Stock actual`.
Saldo neto = entradas − salidas del rango. Agrega en SQL y ordena por saldo neto;
endpoint `GET /reportes/kardex/seccion/agregado`.

**Tabla "Detalle de movimientos" (paginada de 10 en 10 vía AJAX):**
`ID | Fecha | Producto | Tipo | Fuente | Cantidad | Stock antes | Stock después | Usuario`.
Endpoint: `GET /reportes/kardex/seccion/detalle`.

**CSV:** `id;fecha;producto;tipo;fuente;cantidad;stock_antes;stock_despues;usuario`.

---

## 10. Historial de atención por vehículo — `GET /reportes/vehiculo` (`reportes.vehiculo`)

Filtros: **Placa** (obligatoria para ver datos; `regex 6-7 alfanum + guion`, normalizada a mayúsculas sin espacios), **Tipo** (`lavado|cambio_aceite`) y rango.

Universo: lavados y cambios de aceite **confirmados** con `automotor_id = placa` (rango por `fecha` en lavados y `created_at` en cambios). Las ventas de mostrador no aparecen: no se vinculan a ningún automotor. Sin placa o con placa inexistente la vista muestra el mensaje de búsqueda/no encontrado (sin 404); el export sin placa válida responde 422 JSON.

**Ficha del vehículo:** `Placa | Cliente | Marca/Modelo | Color`.

**KPIs:** operaciones (lavados + cambios), total gastado, ticket promedio, primera/última atención, días promedio entre atenciones y último cambio de aceite con sus productos.

**Tablas "Servicios utilizados" y "Productos utilizados (cambios)":** `Servicio | Veces`; `Producto | Unidades | Total`.

**Tabla "Historial cronológico" (paginada de 10 en 10 vía AJAX):**
`Fecha | Tipo | Cliente | Servicios/Productos | Trabajadores | Importe | Estado`.
Endpoint: `GET /reportes/vehiculo/seccion/historial` (requiere `placa`).

**CSV:** `fecha;tipo;cliente;placa;detalle;trabajadores;total;estado`.

---

## 11. Compras por proveedor — `GET /reportes/compras-proveedor` (`reportes.comprasProveedor`)

Filtros: **Proveedor** (`proveedor_id`; vacío = resumen general), **Producto** (`producto_id`) y rango (por `fecha` de compra).

Universo del historial: compras cerradas (`recibida` + `anulada`, con estado visible). KPIs, agregados y comparativo: solo `recibida` (abastecimiento vigente). Borradores excluidos.

**Tabla "Comparativo de proveedores":** `Proveedor | RUC | Compras | Total | Última compra` (ordenada por total desc, con enlace al detalle).

**Con proveedor — KPIs:** total comprado, compras recibidas, compra promedio, productos distintos y última compra.

**Tablas "Productos con mayor frecuencia" y "Evolución de precios" (paginadas de 10 en 10 vía AJAX):** `Producto | Unidades | Veces | Último costo`; evolución con registros fecha→costo, mín/máx y variación % primero→último. Endpoint:
`GET /reportes/compras-proveedor/seccion/{productos|evolucion}` (requiere
`proveedor_id`). Las exportaciones usan las versiones sin paginar.

**Tabla "Historial de compras" (paginada de 10 en 10 vía AJAX):**
`Correlativo | Fecha | Recepción | Estado | Productos (×cantidad, costo) | Subtotal | Total`.
Endpoint: `GET /reportes/compras-proveedor/seccion/historial`.

**CSV:** comparativo (`proveedor;ruc;compras;total;ultima_compra`) o detalle por línea (`correlativo;fecha;recepcion;estado;producto;cantidad;costo_unitario;subtotal;total_compra`).

---

## Notas finales

- Todos los montos de la aplicación se manejan y despliegan en **soles (S/)**.
- El módulo es de **solo lectura**: no registra transacciones, no abre/cierra
  caja y no escribe en la auditoría.
- Las tablas de detalle, los agregados y los listados de personal/operativo de
  los reportes de ventas, lavados, cambio de aceite, inventario, clientes,
  caja, personal, kardex, operativo, vehículo y compras por proveedor listan
  de 10 en 10 con paginación **por sección** (AJAX): se recarga solo la tabla
  afectada y se conservan los filtros vigentes.
- En las exportaciones (CSV y PDF) el detalle siempre es completo, sin
  paginación: los controladores usan colecciones (`*Coleccion`) o límites
  amplios, nunca el paginador de la vista.
- Cuando no hay datos en el período, cada tabla muestra su estado vacío
  ("Sin datos", "Sin registros en el período", etc.).