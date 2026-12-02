# Tareas — Caja: conciliación digital y arqueo ciego

> Orden pensado para que cada fase deje el sistema funcionando y con pruebas en verde.
> Spec: `.kiro/specs/caja-conciliacion-arqueo-ciego` · Base: `.kiro/specs/sistema-caja`.

## Fase 1 — Permisos y rutas

- [x] 1.1 Agregar `cerrar-caja` en `database/seeders/PermissionSeeder.php` (bloque Caja).
- [x] 1.2 Asignar `cerrar-caja` al rol `Vendedor` en `database/seeders/AuthSeeder.php`; verificar que `Administrador` la reciba por `syncPermissions(Permission::all())`.
- [x] 1.3 Mover `POST /caja/cerrar` a un grupo `permission:cerrar-caja` y agregar `GET /caja/cerrar` (`caja.cerrar.form`).
- [x] 1.4 Agregar `POST /caja/{caja}/conciliar` con `permission:gestionar-caja`.
- [x] 1.5 Verificar el orden de rutas: estáticas antes de `GET /caja/{caja}` (Route Model Binding).
- [x] 1.6 Actualizar `tests/Feature/CajaPermisosTest.php`: el vendedor ahora ve "Cerrar caja" y sigue sin ver "Iniciar Caja", historial ni balance.

## Fase 2 — Esquema y modelos

- [x] 2.1 Migración `add_conteo_and_conciliacion_to_cajas_table`: `conteo_user_id` (FK RESTRICT), `fecha_conteo`, `conciliacion_estado` (string 20, index), todo nullable.
- [x] 2.2 Migración `create_caja_conciliaciones_table` con el esquema del diseño y `unique(caja_id, metodo_pago_id)`.
- [x] 2.3 `Caja`: `$fillable`, `$casts` (`fecha_conteo` datetime), `conteoUser()`, `conciliaciones()`.
- [x] 2.4 `CajaConciliacion`: modelo con `caja()`, `metodoPago()`, `user()` y casts decimales.
- [x] 2.5 Registrar `CajaConciliacion` en el listado de modelos auditados de `AuditServiceProvider` (si aplica) o auditar la acción en el servicio.

## Fase 3 — Servicio

- [x] 3.1 `CajaService::calcularEsperadoPorMetodo()` a partir de `calcularResumen()['por_metodo']`, excluyendo métodos `es_efectivo`.
- [x] 3.2 `CajaService::registrarConteo()`: lock, caja abierta, límite, 2 decimales, no sobreescribe un conteo existente, audita `declarar conteo`.
- [x] 3.3 `CajaService::cerrarConArqueo()`: aceptar `?float $contado` (null = conteo congelado), `array $conciliacion = []`; guardar filas y `conciliacion_estado` en la misma transacción; conservar la auditoría `cerrar caja`.
- [x] 3.4 `CajaService::estadoConciliacion()` según la regla del diseño.
- [x] 3.5 `CajaService::conciliarCaja()`: solo `pendiente`, upsert por método, recálculo de estado, auditoría `conciliar caja`.
- [x] 3.6 Tests de servicio: `tests/Feature/CajaConciliacionTest.php`
  - `test_esperado_por_metodo_solo_digitales`
  - `test_estado_pendiente_conciliada_y_no_aplica`
  - `test_conciliacion_no_bloquea_cierre`
  - `test_conciliar_despues_del_cierre_no_toca_arqueo`
  - `test_conciliacion_conciliada_es_inmutable`
  - `test_auditoria_de_conciliacion`

## Fase 4 — Cierre ciego (controlador + vista)

- [x] 4.1 `CajaController@formCerrar`: caja activa, `$verEsperado`, esperado, por método, conteo declarado y flag de observación.
- [x] 4.2 `CajaController@cerrar`: rama ciega (registrar conteo → congelar → pedir observación sin montos → cerrar) y rama admin (comportamiento actual + conciliación).
- [x] 4.3 `resources/views/caja/cerrar.blade.php` con dos modos (tabla del diseño) y sin exponer esperado/totales/diferencia al vendedor.
- [x] 4.4 Reemplazar el modal de cierre por el enlace en `caja/panel.blade.php` y `caja/panel-operativo.blade.php`.
- [x] 4.5 Adaptar `resources/js/caja/cerrar.js`: preview solo si existe `data-esperado`; el vendedor no carga el script de diferencia.
- [x] 4.6 Tests `tests/Feature/CajaCierreVendedorTest.php`
  - `test_vendedor_cierra_y_admin_abre`
  - `test_vendedor_no_ve_esperado_totales_ni_diferencia`
  - `test_conteo_se_congela_y_no_se_reescribe`
  - `test_diferencia_sin_observacion_pide_observacion_sin_montos`
  - `test_observacion_cierra_sin_revelar_diferencia`
  - `test_admin_sigue_viendo_esperado_y_diferencia`
  - `test_vendedor_no_puede_abrir_caja`

## Fase 5 — Conciliación en la interfaz

- [x] 5.1 Bloque de conciliación en `caja/cerrar.blade.php` (solo admin): esperado por método, input confirmado, diferencia en vivo, aviso "no bloquea el cierre".
- [x] 5.2 `resources/js/caja/conciliacion.js`: `diferenciaMetodo()` y `estadoConciliacion()` puros + render; agregar al `input` de `vite.config.js`.
- [x] 5.3 `caja/detalle.blade.php`: sección de solo lectura con esperado/confirmado/diferencia/responsable/fecha y estado.
- [x] 5.4 Formulario "Conciliar billeteras" en el detalle para cajas `pendiente` (solo `gestionar-caja`).
- [x] 5.5 `tests/js/caja/conciliacion.property.test.js` (fast-check, 100 corridas):
  - `// Feature: caja-conciliacion-arqueo-ciego, Property P2`
  - `// Feature: caja-conciliacion-arqueo-ciego, Property P3`

## Fase 6 — Historial

- [x] 6.1 Badge de `conciliacion_estado` en `caja/partials/filas-historial.blade.php` y encabezado en `historial.blade.php`.
- [x] 6.2 Filtro `conciliacion` (`in:pendiente,conciliada,no_aplica`) en `CajaController@validarFiltrosHistorial` y `aplicarFiltrosHistorial`, con su control en la vista y en `buscarHistorial`.
- [x] 6.3 `tests/Feature/CajaHistorialFiltrosTest.php`: cobertura del filtro nuevo.

## Fase 7 — Reportes

- [x] 7.1 `ReporteCajaService::detalle()`: `efectivo_esperado`, `efectivo_contado`, `diferencia`, `conciliacion_estado` desde el snapshot.
- [x] 7.2 `ReporteCajaService::kpis()`: `faltantes`, `sobrantes`, `cuadradas`, `pendientes_conciliacion`, `diferencia_neta` (ignorando cajas legadas).
- [x] 7.3 `reportes/partials/caja-balance.blade.php`: columnas nuevas (mantener `overflow-x-auto`).
- [x] 7.4 `reportes/pdf/caja.blade.php`: columnas compactas.
- [x] 7.5 `reportes/caja.blade.php`: tarjetas de indicadores.
- [x] 7.6 `ReporteController@caja`: CSV (header y filas) y PDF.
- [x] 7.7 Actualizar `tests/Feature/Reportes/ReporteCajaTest.php` (header CSV exacto y contenido de columnas/KPIs).

## Fase 8 — Cierre de la spec

- [x] 8.1 Revisar que `CajaArqueoTest` siga verde (regresión P6) y ajustar solo lo necesario por el cambio de modal a página.
- [x] 8.2 Ejecutar la verificación del diseño (`php artisan test ...`, `npm test -- tests/js/caja`, `vendor/bin/pint`).
- [x] 8.3 Actualizar `docs/feature-arqueo-cierre-caja.md` con una sección breve del nuevo flujo y enlazar este spec.
- [x] 8.4 Actualizar `.kiro/specs/sistema-caja/design.md` (Requisito 10) con una nota de que el cierre ahora es una pantalla y admite cierre por vendedor.

## Pendientes explícitos (no hacer en este alcance)

- Actualizar el manual de usuario (capítulo 23) y sus capturas: el cierre ya no es un modal.
- Conciliación con API bancaria o lectura automática de notificaciones.
- Denominaciones de billetes/monedas y fondo fijo separado.
- Arqueos parciales o cortes a mitad del día.
- Corregir el efecto de anulaciones de venta/lavado sobre el esperado en vivo.
