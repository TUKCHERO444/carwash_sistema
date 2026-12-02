# Devoluciones de venta vs. eliminación (anulación) de venta

> Documento de análisis. No modifica código.
> Fuentes: `DevolucionVentaController`, `VentaController@destroy`, modelos
> `DevolucionVenta` / `DetalleDevolucionVenta` / `Venta`, migración
> `2026_10_04_000001_create_devoluciones_venta_table.php`, `CajaService`,
> `KardexService`, `PagoService`, `routes/web.php`, vistas
> `ventas/show`, `ventas/devoluciones/create`, `devoluciones/*`, tests
> `DevolucionVentaTest` / `DevolucionFiltrosTest` y el spec
> `.kiro/specs/devoluciones-ventas/`.
>
> El caso de líneas duplicadas descrito en §9.1 fue **verificado
> empíricamente** con una prueba temporal (ya eliminada): 1 unidad vendida
> terminó con 4 líneas devueltas, stock 9 → 13, egreso S/ 70 y Kardex
> descuadrado.

---

## Estado de los hallazgos (revisión 2026-12)

| # | Hallazgo | Estado |
|---|---|---|
| 9.1 | Líneas duplicadas saltan el tope | **Resuelto** (`distinct` + agrupación + topes) |
| 9.2 | Descuento ignorado en el reembolso | **Resuelto** (`precio_efectivo` + tope acumulado) |
| 9.3 | Egreso en caja distinta a la venta | Pendiente (decisión de negocio) |
| 9.4 | Cambio siempre en efectivo | **Resuelto** (compensación por método + diferencia) |
| 9.5 | Devolución no reversible | **Resuelto** (estado + contra-asientos + permiso) |
| 9.6 | Permiso de egresos evadido | **Resuelto** (`registrar-egresos-caja` en `store`) |
| 9.7 | Reportes brutos vs caja neta | **Resuelto** (neteo + categoría `devolucion`) |
| 9.8 | Venta sustituta eliminable | Mitigado (se anula en cascada al anular el cambio; sigue siendo una venta normal) |
| 9.9 | Producto inactivo reingresado | Pendiente |
| 9.10 | No hay reembolso sin stock | **Resuelto** (`reingresa_stock` + `motivo_baja`) |
| 9.11 | Devolución total a medias | **Resuelto** (badge/filtro calculado) |
| 9.12 | Venta sin pagos (legado) | **Resuelto** (fallback + elección + `data:clean`) |
| 9.13 | Doble envío / concurrencia | Pendiente (idempotencia) |
| 9.14 | Campos de cambio ignorados | Pendiente (cosmético) |
| 9.15 | Normalización del motivo | Pendiente |
| 9.16 | Alcance funcional | Por diseño |

> Las secciones siguientes conservan el diagnóstico original; los estados
> anteriores indican qué se implementó y qué queda abierto.

---

## 1. Resumen ejecutivo

Hay **dos operaciones distintas** que la interfaz presenta cerca y que es
fácil confundir:

| | Devolución / cambio | Eliminación (anulación) |
|---|---|---|
| Ruta | `POST /ventas/{venta}/devoluciones` | `DELETE /ventas/{venta}` |
| Qué hace | Crea un registro **nuevo** (`DEV-XXXX`) que referencia la venta | **Borra físicamente** la venta y sus líneas |
| Venta original | Intacta para siempre | Deja de existir |
| Stock | Reingresa **solo lo devuelto** | Reingresa **todo** lo vendido |
| Caja | Genera **egreso(s) compensatorio(s)** por el importe devuelto | **No genera ningún egreso**: el ingreso simplemente desaparece del cálculo |
| Kardex | Entrada con fuente `devolucion`, origen `DEV-XXXX` (y salida del sustituto si es cambio) | Entrada con fuente `venta`, origen `VTA-XXXX` |
| Auditoría | `registrar devolución` / `registrar cambio` **+** el alta de la devolución **+** el egreso | `anular venta` |
| Reversible | **No** (no hay edición ni anulación de la devolución) | Tampoco (el borrado es definitivo) |
| Semántica | "La venta existió y el cliente devolvió parte" | "La venta nunca debió existir" (error de digitación) |

La justificación real de tener devoluciones **no** es "poder quitar una
venta": es **registrar un hecho económico posterior sin destruir el hecho
original**, dejando rastro financiero (egreso), de inventario (Kardex) y de
responsabilidad (usuario + motivo).

---

## 2. Piezas del flujo de devoluciones

- **Tablas**
  - `devoluciones_venta`: `correlativo DEV-XXXX` (único), `venta_id`
    (`restrict`), `venta_nueva_id` (nullable, `nullOnDelete`), `caja_id`
    (nullable, `nullOnDelete`), `tipo` (`devolucion|cambio`), `motivo`
    (≤ 500, obligatorio), `total_devuelto`, `user_id` (`restrict`).
  - `detalle_devoluciones_venta`: `devolucion_id` (cascade),
    `detalle_venta_id` (`restrict`, trazabilidad línea a línea),
    `producto_id`, `cantidad`, `precio_unitario`, `subtotal`.
- **Modelos**: `DevolucionVenta` (`venta()`, `ventaNueva()`, `caja()`,
  `user()`, `detalles()`, `esCambio()`), `DetalleDevolucionVenta`,
  `Venta::devoluciones()` y `Venta::cantidadDevueltaPorDetalle()`.
- **Controlador**: `DevolucionVentaController` (`index`, `buscar`, `show`,
  `create`, `store`). **No hay** `edit`, `update` ni `destroy`.
- **Servicios**: `CajaService` (único entrypoint del egreso y de `caja_id`),
  `KardexService` (único escritor de movimientos), `PagoService`
  (`tipoEgresoPara`), `CorrelativoService` (`DEV`), `AuditService`.
- **Rutas** (`routes/web.php`, grupo `auth` + `permission:acceso-ventas`,
  estáticas **antes** del resource):
  `ventas.devoluciones.create`, `ventas.devoluciones.store`,
  `devoluciones.index|buscar|show`.
- **Vistas**: botón "Devolver / Cambiar" en `ventas.show`
  (`data-requiere-caja`), formulario `ventas/devoluciones/create`,
  listado `devoluciones/index`, detalle `devoluciones/show`, historial de
  devoluciones al pie de `ventas.show`.
- **JS**: `resources/js/devoluciones/create.js` (topes en el cliente y
  total informativo; el servidor **siempre** recalcula).

---

## 3. Flujo de devolución, paso a paso

```
Operador                     Sistema                                  BD
   |                            |                                      |
   |-- Ver venta -------------> | ventas.show (+ historial DEV)        |
   |-- "Devolver / Cambiar" --> | ¿caja activa? --no--> modal caja     |
   |                            | GET devoluciones/create:             |
   |                            |   por línea: vendida, devuelta,      |
   |                            |   disponible = vendida - devuelta    |
   |-- motivo, tipo, líneas --> | POST ventas.devoluciones.store       |
   |                            |   valida request                     |
   |                            |   DB::transaction:                   |
   |                            |   1. lock venta + detalles           |
   |                            |   2. recalcula "ya devuelto"         |
   |                            |   3. valida pertenencia y tope       |
   |                            |   4. total = Σ cant × precio orig.   |
   |                            |   5. crea cabecera DEV               |
   |                            |   6. por línea: increment stock +    |
   |                            |      Kardex entrada (devolucion)     |
   |                            |   7. egreso(s) en caja activa        |
   |                            |   8. si cambio: venta sustituta      |
   |<-- redirect devoluciones.show (success) -------------------------|
```

### 3.1 `create` — qué ve el operador

`DevolucionVentaController@create` carga `detalles.producto` y
`devoluciones.detalles`, y calcula por cada línea:

- `vendida` = `detalle.cantidad`
- `devuelta` = suma de `detalle_devoluciones_venta.cantidad` de esa línea
- `disponible` = `vendida − devuelta`

El formulario pone `max = disponible` y **deshabilita** el input cuando es 0.
El total que muestra es informativo (`calcularTotalDevuelto`, JS puro con
test de propiedades); el backend lo ignora y lo recalcula.

### 3.2 `store` — validaciones y efectos

1. **Caja activa obligatoria**: si no hay, `back()->with('error_caja', true)`
   y la vista muestra el modal "Caja Cerrada". No persiste nada.
2. **Validación de request**: `motivo` requerido ≤ 500, `tipo ∈
   {devolucion, cambio}`, `lineas` array ≥ 1, `detalle_venta_id` existente,
   `cantidad` entero ≥ 0. Si es cambio: `producto_nuevo_id` existente y
   `ProductoVendible` (no consumo interno) + `cantidad_nueva ≥ 1`.
3. **Descarte de cantidades 0** en el servidor (no confía en el JS).
4. **Transacción única** (`DB::transaction`):
   - `lockForUpdate` sobre la venta y sus detalles (mitiga doble envío en
     motores con bloqueo real).
   - Recalcula `yaDevuelto` agrupado por `detalle_venta_id`.
   - **Tope**: `cantidad ≤ disponible`; si no, `RuntimeException` con
     mensaje por línea y rollback total.
   - **Pertenencia**: el `detalle_venta_id` debe ser de **esa** venta.
   - **Total**: `round(Σ cantidad × precio_unitario original, 2)`; debe ser
     `> 0`.
   - **Correlativo** `DEV-XXXX` y etiqueta de auditoría
     (`registrar devolución` / `registrar cambio`) **antes** del `create`
     para que la consuma el observer.
   - **Stock + Kardex**: por producto (ordenado ASC por `producto_id`),
     `increment('stock')` + `KardexService::registrarEntrada(..., 'devolucion',
     DEV)`. `inventario` **no** se toca (mismo patrón que ventas).
   - **Caja**: `registrarEgresosCompensatorios()` crea 1..N `EgresoCaja`
     que suman **exactamente** el total devuelto:
     - venta simple → 1 egreso con el `tipo_pago` mapeado;
     - `efectivo → efectivo`, `yape → yape`, `izipay/tarjeta → tarjeta`,
       `transferencia → transferencia`, desconocido → `tarjeta`;
     - `mixto` (varias filas en `pagos`) → prorrateo proporcional y ajuste
       en la última línea para que la suma cuadre al centavo;
     - venta **sin filas de pago** (dato legado) → egreso único en
       `efectivo` (fallback).
     - descripción: `Devolución DEV-XXXX de VTA-XXXX (motivo)`, con
       sufijo `[mixto i/N]` si hay varios egresos.
   - **Cambio** (opcional): ver §4.
5. **Errores**: `RuntimeException` → `withErrors(['lineas' => ...])` con
   rollback total; cualquier otra excepción → `report($e)` + mensaje
   genérico, también con rollback.
6. **Éxito**: redirect a `devoluciones.show` con mensaje propio
   (`Devolución DEV-XXXX registrada correctamente.` o el par
   devolución + venta nueva).

### 3.3 Qué **no** hace una devolución

- No modifica `ventas.total`, ni `detalle_ventas`, ni el ticket.
- No cambia el estado de la venta (no existe columna `estado`).
- No emite comprobante ni nota de crédito.
- No se puede editar, anular ni borrar desde la aplicación.

---

## 4. Flujo de cambio (devolución + venta sustituta)

Misma transacción que la devolución, con `tipo = cambio`:

1. Se ejecuta **todo** lo de §3.2 (entrada de stock + egreso por lo
   devuelto).
2. `registrarVentaSustituta()`:
   - bloquea el producto sustituto y valida `activo`, `esVendible()`,
     `stock ≥ cantidad_nueva` y precio de venta `> 0`;
   - crea una **venta real** `VTA-YYYY` con `subtotal = total = cantidad ×
     precio_venta actual`, `caja_id` activa, `user_id` actual y
     `observacion = "Cambio por devolución DEV-XXXX de VTA-XXXX"`;
   - registra su pago **siempre en efectivo** (busca `metodo_pago` código
     `efectivo`, o el primero activo);
   - crea el `DetalleVenta`, hace `decrement('stock')` y
     `KardexService::registrarSalida(..., 'devolucion', DEV)`;
   - enlaza `devolucion.venta_nueva_id = VTA-YYYY`.

Efecto neto en caja: `+ total_sustituto (efectivo) − total_devuelto (según
método original)`. El **saldo** cuadra, pero el **desglose por método de
pago** no refleja lo que realmente ocurrió (ver §9.4).

---

## 5. Flujo de eliminación (anulación completa)

`VentaController@destroy`:

1. Si `venta->devoluciones()->exists()` → **rechaza** con mensaje
   explícito ("tiene devoluciones registradas…"). La FK `restrict` lo
   impediría igualmente.
2. Si no hay devoluciones, en una transacción:
   - borra las filas de `pagos`;
   - por cada detalle: `increment('stock')` + Kardex **entrada** con fuente
     `venta` y origen `VTA-XXXX`;
   - `anotarAccion('anular venta')`;
   - `$venta->delete()` (borra cabecera y, por cascade, `detalle_ventas`).
3. **No crea egreso en caja**: el ingreso que aportaba la venta simplemente
   deja de existir en `calcularResumen()` (que suma `ventas.total` por
   `caja_id`).

Consecuencias que justifican separar ambos flujos:

- Si la caja sigue abierta, el balance cambia **retroactivamente** sin
  ningún movimiento que explique la salida de dinero.
- Si la caja ya está cerrada, el arqueo guardado
  (`efectivo_esperado/contado/diferencia`) queda congelado, pero los
  cálculos derivados de esa caja (reportes que usan `calcularResumen`) se
  recalculan sobre ventas que ya no existen → descuadre entre lo archivado
  y lo reportado.
- Desaparece la evidencia del ticket original (correlativo, líneas,
  precios), lo que impide auditar la operación después.

---

## 6. Diferencias, en detalle

| Dimensión | Devolución / cambio | Eliminación |
|---|---|---|
| Naturaleza | Evento posterior (reembolso/cambio) | Corrección de un error |
| Registro | Alta de `DEV` + líneas + egreso(s) + Kardex | Baja de `VTA` + líneas + Kardex |
| Venta | Nunca se modifica | Se destruye |
| Ticket | Sigue válido | Deja de existir |
| Alcance | Parcial, por línea y cantidad | Total, obligatorio |
| Dinero | Egreso explícito en la caja **activa** | Sin movimiento; se pierde el ingreso |
| Stock | Reingresa solo lo devuelto | Reingresa todo |
| Cambio de producto | Soportado | No aplica |
| Motivo | Obligatorio (texto) | No se pide |
| Permiso | `acceso-ventas` | `acceso-ventas` |
| Caja cerrada | Egreso cae en la caja **actual** | Afecta cálculos de la caja histórica |
| Con devoluciones previas | Permitida (hasta agotar disponible) | **Bloqueada** |
| Reversibilidad | Ninguna desde la UI | Ninguna |

---

## 7. Justificación real (por qué no basta con borrar)

1. **Semántica contable**: una devolución es un **egreso**; una anulación es
   la **inexistencia** de un ingreso. Borrar una venta con dinero ya
   cobrado deja la caja sin explicación de la salida de efectivo.
2. **Integridad histórica**: el ticket, el correlativo y los precios
   originales se conservan; el historial de la venta sigue siendo
   verificable.
3. **Inventario correcto**: reingresa exactamente lo devuelto, no todo.
4. **Trazabilidad y control interno**: `motivo`, usuario, fecha, caja y
   líneas quedan auditados (`registrar devolución` / `registrar cambio`,
   módulo `ventas`), además del alta del modelo y del egreso. La anulación
   también se audita, pero **elimina el objeto** sobre el que se audita.
5. **Cambios de producto**: un cambio (defectuoso, talla equivocada) no es
   una venta mal digitada; borrar y volver a vender perdería el vínculo
   entre lo entregado y lo devuelto.
6. **Prevención de fraude**: "eliminar venta" es la vía obvia para
   descuadrar una caja; la devolución exige motivo, deja egreso y no borra
   evidencia.
7. **Reportes**: permite medir devoluciones por producto, motivo y usuario
   sin perder la venta original (hoy el dato existe, pero no hay reporte
   que lo integre; ver §9.7).

---

## 8. Cómo se puede validar

### 8.1 Pruebas automatizadas existentes

```bash
php artisan test --filter=Devolucion
npx vitest run tests/js/devoluciones
```

`tests/Feature/DevolucionVentaTest.php` (12 pruebas):

| Prueba | Qué garantiza |
|---|---|
| `test_store_devuelve_parcial_reincorpora_stock_y_genera_kardex_y_egreso` | Venta intacta, stock +1, `inventario` intacto, Kardex `devolucion`, egreso, `DEV-0001` |
| `test_store_rechaza_cantidad_superior_a_la_disponible` | Tope y ausencia de efectos parciales |
| `test_tope_por_linea_con_datos_aleatorios` | Tope con 30 iteraciones aleatorias |
| `test_store_sin_caja_activa_rechaza_con_error_caja` | Sin caja no hay operación |
| `test_store_mapea_tipo_pago_izipay_a_tarjeta_y_mixto_prorratea` | Mapeo `izipay→tarjeta` y prorrateo mixto |
| `test_store_cambio_crea_venta_sustituta_vinculada` | Cambio = devolución + `VTA` enlazada, stock ±1, Kardex entrada/salida mismo `DEV` |
| `test_store_cambio_sin_stock_revierte_todo` | Atomicidad del cambio |
| `test_store_exige_motivo_y_lineas` | Validaciones mínimas |
| `test_store_registra_auditoria` | `registro_auditoria` con módulo/acción/usuario |
| `test_anulacion_rechazada_si_hay_devoluciones_y_funciona_sin_ellas` | Separación devolución/anulación |
| `test_create_muestra_disponibles_e_index_lista` | `create` y listados |
| `test_fuente_devolucion_esta_en_el_catalogo_kardex` | Fuente `devolucion` en `KardexService` |

`tests/Feature/DevolucionFiltrosTest.php` (7 pruebas): filtros por
correlativo/venta/motivo/producto, tipo, fechas, montos, orden, búsqueda
AJAX y paginación con query string.

`tests/js/devoluciones/create.property.test.js`: `calcularTotalDevuelto`
con `fast-check`.

### 8.2 Invariantes verificables con SQL (auditoría de datos)

```sql
-- 1) Ninguna línea devuelta supera lo vendido (debe devolver 0 filas)
SELECT dv.detalle_venta_id, dv.cantidad AS devuelta, d.cantidad AS vendida
FROM detalle_devoluciones_venta dv
JOIN detalle_ventas d ON d.id = dv.detalle_venta_id
WHERE dv.cantidad > d.cantidad;

-- 2) La cabecera cuadra con sus líneas (debe devolver 0 filas)
SELECT v.id, v.total_devuelto, SUM(d.subtotal) AS suma
FROM devoluciones_venta v
JOIN detalle_devoluciones_venta d ON d.devolucion_id = v.id
GROUP BY v.id, v.total_devuelto
HAVING ABS(v.total_devuelto - SUM(d.subtotal)) > 0.01;

-- 3) Cada devolución generó egresos por exactamente su total
SELECT v.id, v.total_devuelto, COALESCE(SUM(e.monto), 0) AS egresos
FROM devoluciones_venta v
LEFT JOIN egresos_caja e
       ON e.descripcion LIKE 'Devolución ' || v.correlativo || ' %'
GROUP BY v.id, v.total_devuelto
HAVING ABS(v.total_devuelto - COALESCE(SUM(e.monto), 0)) > 0.01;

-- 4) Kardex de devolución cuadra con sus líneas
SELECT k.origen_id, SUM(k.cantidad) AS entradas
FROM movimientos_kardex k
WHERE k.fuente = 'devolucion' AND k.tipo = 'entrada'
GROUP BY k.origen_id;

-- 5) Toda devolución tiene al menos un registro de auditoría
SELECT v.id, v.correlativo
FROM devoluciones_venta v
LEFT JOIN registros_auditoria r
       ON r.modulo = 'ventas'
      AND r.accion IN ('registrar devolución', 'registrar cambio')
      AND r.datos LIKE '%' || v.correlativo || '%'
WHERE r.id IS NULL;
```

(El `LIKE` del punto 3 y 5 asume SQLite; en PostgreSQL usar `||` igual, en
MySQL `CONCAT`. Son verificaciones de auditoría, no parte del producto.)

### 8.3 Checklist manual

1. Abrir una venta sin devoluciones → "Devolver / Cambiar" con caja abierta.
2. Devolver 1 de N → `DEV` creado, venta intacta, stock +1, Kardex
   `devolucion`, egreso por el precio original, balance de caja −importe.
3. Repetir hasta agotar el disponible → el input queda deshabilitado y el
   servidor rechaza excesos.
4. Cerrar caja e intentar devolver → modal "Caja Cerrada", sin cambios.
5. Venta mixta → N egresos que suman el total devuelto.
6. Cambio → `VTA` nueva enlazada, stock ±1, dos movimientos Kardex con el
   mismo `DEV`.
7. Intentar eliminar la venta original → mensaje de rechazo.
8. Verificar auditoría: `registrar devolución|cambio` + alta de
   `DevolucionVenta` + `EgresoCaja`.
9. Verificar reporte de caja: el egreso aparece en "egresos" y reduce el
   balance.

---

## 9. Casos límite, excepciones y conflictos

Leyenda de severidad: **Crítico** (corrompe datos/dinero), **Alto**
(descuadre o pérdida de control), **Medio** (inconsistencia operativa),
**Bajo** (cosmético/robustez).

### 9.1 Líneas duplicadas en el payload saltan el tope — **Crítico**

`lineas.*.detalle_venta_id` **no** tiene regla `distinct` y el bucle valida
cada línea por separado contra el mismo `disponible`, sin agregar. Un POST
manipulado (o un JS con un bug) que repita el mismo `detalle_venta_id`
genera N filas con el mismo tope. Además, el bucle externo recorre
`productoIds` **sin `unique()`**, por lo que las líneas del mismo producto
se vuelven a procesar una vez por cada repetición.

Verificado con una venta de **1 unidad**: payload con la misma línea dos
veces → **4** filas en `detalle_devoluciones_venta`, stock **9 → 13**,
egreso **S/ 70** (2× el precio) y Kardex con `stock_antes/despues`
incoherentes (`9→10`, `9→10`, `11→12`, `11→12`).

Impacto: sobredevolución de dinero y de stock; rompe la cadena de Kardex;
la venta queda con devoluciones por más de lo vendido. Los tests actuales
no lo cubren porque siempre envían una línea por detalle.

### 9.2 Descuento de la venta no se refleja en el reembolso — **Alto**

`ventas.total` puede ser menor que la suma de líneas (descuento permitido
por `TotalesService::validarCabecera`; la vista muestra "Descuento
aplicado"). La devolución, en cambio, reembolsa `precio_unitario × cantidad`
**sin prorratear el descuento**. Ejemplo: subtotal 100, total 90 (10 % de
descuento); devolver la única línea genera un egreso de **100** por una
venta que cobró **90**. El total devuelto puede superar lo efectivamente
cobrado y la caja queda corta.

### 9.3 El reembolso cae siempre en la caja **activa**, no en la de la venta — **Alto**

La devolución exige caja abierta y registra el egreso contra
`getCajaActiva()`, sin comparar con `venta.caja_id` ni con la fecha. Si la
venta se hizo ayer (o en otro turno, con otra caja), el egreso aparece hoy:
la caja histórica reporta el ingreso completo y la actual carga un gasto que
no le corresponde. No hay límite temporal para devolver.

### 9.4 El cambio registra la venta sustituta **siempre en efectivo** — **Alto**

`registrarVentaSustituta` fuerza `metodo_pago = efectivo` y no ofrece al
operador elegir método. El saldo neto cuadra, pero el desglose por método
(y el arqueo de efectivo) se distorsiona: se puede sacar efectivo real de
la caja para compensar una devolución que originalmente se cobró por Yape,
mientras la venta sustituta "ingresa" efectivo que nunca entró. El diseño
pedía que la diferencia se tratara explícitamente
(`total_nuevo − total_devuelto`); la implementación solo la deja como
resultado aritmético de las dos operaciones.

Además, no hay registro del **cobro de la diferencia** cuando el sustituto
es más caro: la venta se crea como pagada en su totalidad aunque el cliente
no haya pagado nada todavía.

### 9.5 No existe anulación ni corrección de una devolución — **Alto**

No hay `destroy`/`update` de `devoluciones_venta`. Un error del operador
(motivo equivocado, cantidad de más, cambio por el producto incorrecto) es
**irreversible desde la aplicación**: el egreso ya salió, el stock ya
reingresó y el tope ya se consumió. Las únicas salidas son:

- corregir a mano en la base de datos (rompe la inmutabilidad y deja
  auditoría inconsistente); o
- registrar un egreso/ingreso manual (no revierte Kardex ni libera el tope).

Esto es especialmente grave combinado con §9.1.

### 9.6 `acceso-ventas` habilita egresos de caja — **Medio**

La devolución reutiliza el permiso `acceso-ventas` y **no** exige
`registrar-egresos-caja` ni `gestionar-caja`. Cualquier usuario que pueda
vender puede sacar dinero de la caja vía devolución, sin el permiso
específico de egresos. La anulación también reutiliza `acceso-ventas`, pero
esta sí crea un egreso real con impacto en el arqueo.

### 9.7 Reportes de ventas e ingresos no netean devoluciones — **Medio**

`DashboardService` y `ReporteVentasService` suman `ventas.total` en bruto;
solo la caja resta los egresos. Resultado: "ventas del día/ingresos" y
"balance de caja" pueden diferir exactamente por las devoluciones. Además,
los egresos por devolución aparecen en el reporte de caja como **egresos**
(sin categoría → "Sin categoría"), lo que infla la lectura de "gastos"
cuando en realidad es una **menor venta**.

### 9.8 Se puede eliminar la venta sustituta de un cambio — **Medio**

`devoluciones_venta.venta_nueva_id` es `nullOnDelete`. La venta sustituta
es una `Venta` normal, así que el botón "Eliminar" está disponible (no
tiene devoluciones propias). Al borrarla: se restaura su stock, el vínculo
`venta_nueva_id` queda en `NULL`, pero la cabecera `DEV` sigue con
`tipo = cambio`, el egreso del reembolso permanece y el Kardex de salida
del sustituto ya no tiene venta que lo respalde. El cambio queda huérfano y
sin control.

Nota: el botón "Eliminar" de `ventas.index` lleva `data-requiere-caja`
aunque `destroy` no usa la caja; con caja cerrada el JS bloquea una
operación que el servidor permitiría.

### 9.9 Devolver productos inactivos o descontinuados — **Medio**

La línea devuelta no se revalida contra `producto.activo` ni
`destino = comercial` (solo el sustituto se valida). Se puede reingresar
stock de un producto inactivo/descontinuado, que luego aparecerá en
inventario sin poder venderse.

### 9.10 Devolución sin reingreso de stock (producto dañado) — **Medio**

El flujo **siempre** incrementa stock. Si el producto devuelto se descarta o
se daña, hay que hacer una devolución + un ajuste de inventario por daño
(dos operaciones, dos Kardex, dos responsables). No existe la variante
"reembolsar sin reingresar".

### 9.11 Devolución total de una venta — cubierta a medias

Se puede devolver línea por línea hasta el 100 %, pero la venta sigue
existiendo, sigue sumando en reportes brutos y no queda marcada como
"totalmente devuelta". No hay estado ni cierre lógico de la venta.

### 9.12 Venta sin filas de `pagos` (dato legado) — **Bajo/Medio**

El fallback asume **efectivo** cuando `pagos` está vacío. Si la venta
histórica se cobró por Yape/tarjeta, el egreso se descuenta del efectivo
físico y el arqueo se desvía. `tipoEgresoPara` mapea códigos desconocidos a
`tarjeta` por defecto, también silenciosamente.

### 9.13 Concurrencia, idempotencia y correlativo — **Bajo/Medio**

- `lockForUpdate` sobre la venta serializa el cálculo del disponible en
  PostgreSQL/MySQL, pero **SQLite (dev y tests) no aplica bloqueo de fila**;
  dos POST simultáneos podrían pasar la validación.
- No hay token de idempotencia: un doble clic con `disponible ≥ 2` crea dos
  devoluciones válidas (no es corrupción, pero sí un error operativo
  frecuente).
- `CorrelativoService::siguiente('DEV')` usa `max(id)`; dos transacciones
  concurrentes pueden chocar con el índice único → rollback y mensaje
  genérico "No se pudo registrar la devolución".
- `lineas` no tiene tope de cantidad de elementos: un payload enorme
  provoca bucles largos dentro de la transacción.

### 9.14 Devolución ignorando el bloque de cambio — **Bajo**

Si el operador selecciona un sustituto y luego cambia de "Cambio" a
"Devolución", `producto_nuevo_id`/`cantidad_nueva` viajan en el POST y se
validan (existen, es vendible) pero se ignoran. No corrompe nada, pero puede
confundir y gasta validaciones.

### 9.15 Normalización del motivo — **Bajo**

El spec pedía reutilizar `DataNormalizer` para el motivo "si aplica"; hoy
solo se hace `trim` + `mb_substr(..., 500)` al armar la descripción del
egreso. Motivos con saltos de línea o espacios raros llegan tal cual a la
auditoría y al reporte de egresos por descripción.

### 9.16 Alcance funcional no cubierto (por diseño)

- Solo **productos vendidos** en `ventas`; no hay devolución de **lavados**
  ni de **cambios de aceite** (esos tickets tienen sus propios flujos de
  anulación).
- No hay nota de crédito, saldo a favor, ni devolución sin reembolso.
- No hay devolución parcial por **importe** (solo por cantidad).
- Un cambio admite **un solo** producto sustituto (no N líneas nuevas).
- No hay devolución a nivel de **cliente** (el `cliente_id` de la venta no
  se usa para nada en el flujo).

---

## 10. Priorización sugerida (sin implementar)

| # | Hallazgo | Severidad | Verificación recomendada |
|---|---|---|---|
| 9.1 | Líneas duplicadas saltan el tope | Crítico | Test con dos líneas del mismo `detalle_venta_id`; `distinct` + agregación por detalle + `unique()` en `productoIds` |
| 9.2 | Descuento ignorado en el reembolso | Alto | Test venta con `total < subtotal`; prorratear por factor `total/subtotal` |
| 9.3 | Egreso en caja distinta a la venta | Alto | Test venta en caja A, devolución en caja B; decidir política (bloquear, advertir o atribuir) |
| 9.4 | Cambio siempre en efectivo | Alto | Test cambio con venta original en Yape; permitir método/diferencia explícita |
| 9.5 | Devolución no reversible | Alto | Definir "anular devolución" con contra-asientos o prohibir y documentar el procedimiento |
| 9.6 | Permiso de egresos evadido | Medio | Test usuario con `acceso-ventas` sin `registrar-egresos-caja` |
| 9.7 | Reportes brutos vs caja neta | Medio | Test de conciliación dashboard/reporte vs caja |
| 9.8 | Venta sustituta eliminable | Medio | Test `destroy` sobre `venta_nueva_id`; bloquear o convertir en `restrict` |
| 9.9 | Producto inactivo reingresado | Medio | Test devolución de producto luego inactivado |
| 9.10 | No hay reembolso sin stock | Medio | Requisito de negocio, no bug |
| 9.13 | Doble envío / concurrencia | Bajo | Test de idempotencia y de carrera |

---

## 11. Criterio para elegir entre ambos flujos

- **¿La venta ocurrió realmente y el cliente devuelve/cambia algo?**
  → Devolución (o cambio).
- **¿La venta es un error de digitación y no debió existir?**
  → Eliminación, **solo si no tiene devoluciones**.
- **¿Ya hay una devolución registrada y se quiere "deshacer todo"?**
  → Hoy no es posible; requiere decisión de negocio (§9.5).

Regla operativa que se desprende del código: *la eliminación es para
corregir antes de que la venta tenga consecuencias; la devolución es para
registrar consecuencias posteriores sin borrar la historia.*
