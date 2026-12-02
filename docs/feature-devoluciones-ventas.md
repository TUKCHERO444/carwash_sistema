# Devoluciones y cambios de productos vendidos

## Objetivo

Permitir devoluciones parciales y cambios de productos sobre una venta
existente, sin anularla. La anulación completa (`DELETE /ventas/{venta}`,
borrado físico con restauración total) sigue intacta y diferenciada.

## Alcance (revisión 2026-12)

- **Devolución parcial:** 1..N líneas con cantidades ≤ disponible
  (`vendida − ya devuelta vigente`), motivo obligatorio, sin tocar la venta
  original.
- **Payload íntegro:** `detalle_venta_id` no puede repetirse (`distinct`);
  el servidor agrupa por detalle, ordena y aplica topes (50 líneas / 100 000
  unidades) aunque el cliente esté manipulado.
- **Precio efectivo:** reembolso = `precio_unitario × (venta.total /
  venta.subtotal)`; el total acumulado nunca supera `venta.total` y la última
  unidad absorbe el redondeo. Se guarda `precio_efectivo`.
- **Cambio:** devolución + nueva venta sustituta vinculada
  (`venta_nueva_id`) en la misma transacción, con **compensación por
  método** (la mezcla original paga la parte compensada) y **diferencia
  explícita** (`diferencia`, `tipo_diferencia`, `metodo_diferencia_id`).
- **Devolución sin reingreso:** `reingresa_stock=false` por línea +
  `motivo_baja` (dañado/descartado/otro); no mueve stock ni Kardex de entrada.
- **Anulación:** `estado` (`vigente|anulada`) con motivo, usuario y fecha;
  reverso de stock (solo líneas que reingresaron) e ingreso compensatorio;
  cascada a la venta sustituta; permiso `anular-devoluciones`.
- **Neteo:** devoluciones imputadas por su fecha; ingresos/dashboard netos con
  bruto visible; reporte de ventas bruto + neto; categoría `devolucion` en
  caja; badge/filtro “devuelta total”.
- **Legado:** `PagoService::lineasDeVenta` prioriza `pagos` y cae a
  `metodo_pago/monto_*` si existen; si no hay información, el operador elige
  el método de reembolso. `php artisan data:clean` reconstruye `pagos`.
  (La migración `2026_10_11_000004_create_pagos_table` ya convirtió las
  columnas legadas a `pagos`; el fallback cubre bases que no pasaron por ese
  paso.)

## Archivos clave

- Migraciones:
  - `2026_10_04_000001_create_devoluciones_venta_table.php` (tablas base).
  - `2026_12_02_000001_add_precio_efectivo_and_reingreso_to_detalle_devoluciones_venta.php`.
  - `2026_12_02_000002_add_diferencia_and_estado_to_devoluciones_venta.php`.
  - `2026_12_02_000003_add_devolucion_id_to_egresos_caja.php` (vínculo +
    backfill de categoría).
- Modelos: `DevolucionVenta` (`vigentes`, `anuladas`, `estaAnulada`),
  `DetalleDevolucionVenta` (`MOTIVOS_BAJA`), `Venta`
  (`devolucionesVigentes`, `totalDevueltoVigente`, `saldoEfectivoDisponible`,
  `estaTotalmenteDevuelta`), `EgresoCaja` (`devolucion_id`, categoría
  `devolucion`).
- Servicios: `CajaService` (egreso/ingreso compensatorio), `KardexService`
  (fuente `devolucion`), `PagoService` (`lineasDeVenta`, `tipoEgresoPara`
  nullable), `DashboardService`, `ReporteIngresosService`,
  `ReporteVentasService`, `ReporteCajaService`.
- Controlador: `DevolucionVentaController` (`index`, `buscar`, `show`,
  `create`, `store`, `anular`).
- Rutas: `ventas.devoluciones.create|store` (esta última exige
  `registrar-egresos-caja`) y `devoluciones.index|buscar|show|anular`
  (esta última exige `anular-devoluciones`).
- Vistas: `ventas/devoluciones/create` (precio efectivo, reingreso, reembolso,
  diferencia), `devoluciones/index|show` (estado, movimientos de caja,
  anulación), `ventas/show|index` (badge “Devuelta total”).
- JS: `resources/js/devoluciones/create.js` (`calcularTotalDevuelto`,
  `calcularDiferencia`).

## Reglas

- La venta y sus detalles nunca se modifican ni eliminan en una devolución.
- Toda falla (tope, sin caja, sin stock del sustituto, método no
  determinable) revierte la transacción completa.
- Fuente Kardex congelada: al agregar fuentes actualizar
  `KardexService::FUENTES` y la migración del CHECK (test `KardexTest` lo ata).
- Una devolución anulada no suma en reportes, no consume tope y no bloquea
  `ventas.destroy`; sus FK se purgan al eliminar la venta y el rastro queda
  en `registros_auditoria`.
- `inventario` no se toca; solo `stock` (patrón de ventas).

## Verificación

- `tests/Feature/DevolucionVentaTest.php` + `DevolucionFiltrosTest.php` +
  `DevolucionVentaFixesTest.php` (14 pruebas nuevas: duplicados, descuento,
  cambio por método, sin reingreso, anulación, permisos, neteo y badge).
- `tests/js/devoluciones/create.property.test.js` (total y diferencia).
- `KardexTest`, `DashboardServiceTest`, `ReporteIngresosTest`,
  `ReporteVentasTest`, `ReporteCajaTest`.
- Spec: `.kiro/specs/devoluciones-ventas/`.
