# Arqueo de caja antes del cierre

## Objetivo

Extender el cierre de caja con un arqueo obligatorio: comparar el efectivo
esperado por el sistema con el contado físicamente y registrar la
diferencia, sin reemplazar el flujo (apertura → operaciones → balance →
cierre) ni duplicar la consolidación.

## Alcance

- Migración `add_arqueo_to_cajas_table`: `efectivo_esperado`,
  `efectivo_contado`, `diferencia`, `arqueo_user_id` (restrict),
  `fecha_arqueo`, `observacion_arqueo` (todo nullable; legadas sin arqueo).
- `CajaService::calcularEfectivoEsperado()`: `monto_inicial + ingresos en
  efectivo − egresos en efectivo` (reutiliza `calcularResumen`; Yape/Izipay
  y otros no son físico). `calcularResumen` y `cerrarCaja` intactos.
- `CajaService::cerrarConArqueo()`: transacción con lock; esperado fresco
  (nunca del cliente), `diferencia = contado − esperado`; sobrante/faltante
  no bloquean, quedan registrados; cerrada rechaza re-cierre.
- `CajaController@cerrar` exige `efectivo_contado`; con diferencia exige
  observación; mantiene `anotarAccion('cerrar caja')` (auditoría con
  antes/después). Modal de cierre = formulario de arqueo con preview
  (`resources/js/caja/cerrar.js`).
- Historial: columna Diferencia; detalle: sección Arqueo (o nota de régimen
  anterior).

## Archivos clave

- `Caja`, `CajaService`, `CajaController`, vistas `caja/panel|detalle|
  historial`, `resources/js/caja/cerrar.js`.
- Tests: `tests/Feature/CajaArqueoTest.php` (7 tests) +
  `tests/js/caja/cerrar.property.test.js` (2 props × 100 runs).

## Reglas

- Sin arqueo no hay cierre; el arqueo de una cerrada es inmutable.

## Ampliación 2026-12-03: vendedor, conteo ciego y conciliación digital

- `POST /caja/cerrar` pasó a `permission:cerrar-caja` (Administrador y
  Vendedor); la apertura sigue en `gestionar-caja`.
- El cierre es una pantalla (`GET /caja/cerrar`), no un modal.
- Quien no tiene `ver-resumen-caja` declara el conteo sin ver esperado,
  totales ni diferencia. El conteo se congela en `cajas.conteo_declarado`
  (`conteo_user_id`, `fecha_conteo`) y no se puede reenviar. Con diferencia,
  el sistema pide solo la observación, sin revelar montos.
- Conciliación de medios digitales en `caja_conciliaciones` (esperado,
  confirmado y diferencia por método). No bloquea el cierre y deja
  `cajas.conciliacion_estado` en `pendiente|conciliada|no_aplica`; se
  completa después con `POST /caja/{caja}/conciliar`.
- Historial: columna y filtro de conciliación. Reportes de caja: esperado,
  contado, diferencia e indicadores de faltantes/sobrantes.
- Spec: `.kiro/specs/caja-conciliacion-arqueo-ciego/`.

## Verificación

- Tests en verde. Spec: `.kiro/specs/sistema-caja/` (Requisito 10,
  Propiedades 15–17, tarea 12).
