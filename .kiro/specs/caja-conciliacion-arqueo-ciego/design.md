# Diseño Técnico — Caja: conciliación digital y arqueo ciego

## 1. Visión general

Se extiende el módulo de Caja sin salir de él. El único punto de lectura externo es **Reportes → Caja** (columnas e indicadores), que solo consume datos ya guardados en `cajas`.

Flujo objetivo:

```
Admin abre caja (gestionar-caja, monto inicial)
      ↓
Operación normal (ventas, lavados, cambios, egresos)
      ↓
Vendedor entra a "Cerrar caja" (cerrar-caja)
      ↓
Declara el efectivo contado  ← no ve esperado, totales ni diferencia
      ↓
   ┌── coincide ──→ cierra
   └── difiere ───→ se le pide observación (sin revelar montos) → cierra
      ↓
Admin concilia billeteras cuando tiene el celular/banco a mano
      ↓
Historial y Reportes muestran diferencia + estado de conciliación
```

## 2. Decisiones

| # | Decisión | Alternativa descartada | Motivo |
|---|---|---|---|
| D1 | El admin abre (`gestionar-caja`); el vendedor cierra con permiso nuevo `cerrar-caja` | Darle `gestionar-caja` completo al vendedor | Separa custodia de autorización sin habilitar aperturas |
| D2 | Cierre ciego para quien no tiene `ver-resumen-caja`; el admin conserva esperado y diferencia en vivo | Ciego para todos | El dueño necesita la referencia; el vendedor no |
| D3 | El error por diferencia pide **solo la observación**, sin mostrar el monto | Reutilizar el mensaje actual (revela la diferencia) | Evita que el vendedor ajuste el conteo al número |
| D4 | El conteo declarado se **congela en el servidor** | Permitir reenviar el conteo | Sin congelar, el vendedor itera hasta que cuadre (anula el conteo ciego) |
| D5 | Conciliación **no bloqueante**, con estado `pendiente` | Obligatoria para cerrar | El celular del Yape no siempre está disponible en el cierre |
| D6 | Solo **monto confirmado** por método | Referencia/N.° de operación/captura | Menor fricción; el monto es la evidencia mínima útil |
| D7 | Tabla `caja_conciliaciones` (una fila por método) | Columnas fijas o JSON en `cajas` | Consultable, filtrable y lista para Plin sin migrar otra vez |
| D8 | **Pantalla dedicada** `GET /caja/cerrar` reemplaza el modal de cierre | Modal con totales de fondo | El modal se superpone a las tarjetas de totales; la página permite un cierre realmente ciego |
| D9 | Conciliar una caja cerrada usa `gestionar-caja` | Permiso nuevo `conciliar-caja` | Es una acción de dinero y ya es exclusiva del Administrador; menos permisos que mantener |

## 3. Arquitectura

```
CajaController
  ├─ formCerrar()        GET  /caja/cerrar      permission:cerrar-caja
  ├─ cerrar()            POST /caja/cerrar      permission:cerrar-caja
  └─ conciliar()         POST /caja/{caja}/conciliar  permission:gestionar-caja

CajaService
  ├─ calcularEsperadoPorMetodo(Caja)              reutiliza calcularResumen()['por_metodo']
  ├─ registrarConteo(Caja, float, int)            congela conteo declarado
  ├─ cerrarConArqueo(Caja, ?float, ?string, int, array)
  ├─ conciliarCaja(Caja, array, int)
  └─ estadoConciliacion(Caja, array): string
```

Todo el cálculo de dinero queda en `CajaService`; el controlador solo valida, decide el modo (ciego o no) y redirige.

## 4. Esquema de datos

### 4.1 `cajas` (ampliación)

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `conteo_user_id` | FK `users` RESTRICT | sí | Quién declaró el conteo |
| `fecha_conteo` | datetime | sí | Momento del conteo |
| `conteo_declarado` | decimal(10,2) | sí | Conteo ciego congelado (se conserva aunque el admin reconte) |
| `conciliacion_estado` | string(20) index | sí | `pendiente`, `conciliada`, `no_aplica`; `null` en cajas legadas |

`efectivo_contado` sigue siendo el **contado final aplicado** al cierre: igual al declarado cuando cierra el vendedor, o al recuento del administrador. Así el conteo original nunca se pierde.

### 4.2 `caja_conciliaciones` (nueva)

| Columna | Tipo | Detalle |
|---|---|---|
| `id` | PK | |
| `caja_id` | FK `cajas` RESTRICT | |
| `metodo_pago_id` | FK `metodos_pago` RESTRICT | |
| `esperado` | decimal(10,2) | Snapshot del sistema |
| `confirmado` | decimal(10,2) | Lo verificado en la app/banco |
| `diferencia` | decimal(10,2) | `confirmado − esperado` |
| `user_id` | FK `users` RESTRICT | Quién concilió |
| `timestamps` | | |

Índice único `(caja_id, metodo_pago_id)`.

### 4.3 Migraciones

1. `2026_12_03_000001_add_conteo_and_conciliacion_to_cajas_table.php`
2. `2026_12_03_000002_create_caja_conciliaciones_table.php`

Ambas con `down()` completo y campos nullable para no romper cajas cerradas.

## 5. Permisos y rutas

- `PermissionSeeder`: agregar `cerrar-caja`.
- `AuthSeeder`: `Vendedor` recibe `cerrar-caja` además de `acceso-caja` y `registrar-egresos-caja`; `Administrador` conserva todo.
- `POST /caja/cerrar` deja de exigir `gestionar-caja` y pasa a `cerrar-caja`.

```php
// Orden obligatorio: estáticas antes de /caja/{caja} (Route Model Binding).
Route::middleware('permission:cerrar-caja')->group(function () {
    Route::get('/caja/cerrar', [CajaController::class, 'formCerrar'])->name('caja.cerrar.form');
    Route::post('/caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
});

Route::post('/caja/{caja}/conciliar', [CajaController::class, 'conciliar'])
    ->middleware('permission:gestionar-caja')
    ->name('caja.conciliar');
```

`/caja/{caja}/conciliar` es POST y no colisiona con `GET /caja/{caja}`.

## 6. Servicio

```php
public function calcularEsperadoPorMetodo(Caja $caja): array
// ['yape' => 120.00, 'izipay' => 300.00] — solo métodos con es_efectivo = false
// Se alimenta de calcularResumen()['por_metodo'].

public function registrarConteo(Caja $caja, float $contado, int $userId): Caja
// lockForUpdate; rechaza caja cerrada; valida límite y 2 decimales;
// escribe efectivo_contado, conteo_user_id, fecha_conteo.
// Si ya existe conteo_user_id, NO sobreescribe (RuntimeException).

public function cerrarConArqueo(
    Caja $caja,
    ?float $efectivoContado,     // null = usar el conteo declarado congelado
    ?string $observacion,
    int $userId,
    array $conciliacion = []     // [metodo_pago_id => confirmado]
): Caja

public function conciliarCaja(Caja $caja, array $conciliacion, int $userId): Caja
// solo estado 'pendiente'; upsert por método; recalcula estado; audita.

public function estadoConciliacion(array $esperados, array $confirmados): string
// 'no_aplica' | 'conciliada' | 'pendiente'
// $esperados: [metodoId => ['esperado' => float, ...]]
// $confirmados: ids de método con fila guardada
```

Reglas de estado:

```
esperados = calcularEsperadoPorMetodo(caja) filtrado a esperado > 0
si esperados vacío                          → no_aplica
si todo método de esperados tiene fila      → conciliada
en otro caso                                → pendiente
```

La fila se crea cuando el formulario envía el campo, **aunque el confirmado sea 0** (0 es un valor válido: no llegó nada). El estado se calcula contra **todas las filas guardadas**, de modo que conciliar por partes acumula (una segunda conciliación de otro método no borra la primera).

## 7. Flujo del controlador

### 7.1 `GET /caja/cerrar`

```
$caja = getCajaActiva()            → si no hay, redirect caja.index + error
$verEsperado = user()->can('ver-resumen-caja')
$esperado    = $verEsperado ? calcularEfectivoEsperado($caja) : null
$porMetodo   = $verEsperado ? calcularEsperadoPorMetodo($caja) : []
$conteo      = $caja->conteo_user_id ? $caja->efectivo_contado : null
$pideObservacion = session('caja_observacion_requerida', false)
```

Vista `caja.cerrar` con dos modos:

| Elemento | Admin (`ver-resumen-caja`) | Vendedor |
|---|---|---|
| Tarjetas de totales | sí | **no** |
| Esperado | sí | **no** |
| Diferencia en vivo | sí | **no** |
| Campo conteo | editable | editable solo si no declaró |
| Observación | inline | solo si el servidor la pide |
| Conciliación digital | sí | **no** |

### 7.2 `POST /caja/cerrar`

```
$ciego = ! user()->can('ver-resumen-caja')

si $ciego:
    si no hay conteo declarado:
        validar efectivo_contado → registrarConteo()
    $contado = $caja->fresh()->conteo_declarado           // congelado
    $esperado = calcularEfectivoEsperado($caja)          // servidor
    si ($contado - $esperado) != 0 y observación vacía:
        → redirect caja.cerrar.form con 'caja_observacion_requerida'
          (sin monto, sin diferencia, conteo bloqueado)
    cerrarConArqueo($caja, null, $obs, user, [])         // sin conciliación
sino:
    validar efectivo_contado (precargado con el declarado si existe)
    cerrarConArqueo($caja, $contado, $obs, user, $conciliacionValidada)
```

Mensajes:
- Vendedor: `Caja cerrada correctamente.` (sin montos).
- Admin: conserva el mensaje actual con sobrante/faltante.

### 7.3 `POST /caja/{caja}/conciliar`

Valida `conciliacion.*` (`nullable|numeric|min:0|max:LIMITE_MONTO_CAJA`), exige caja cerrada y estado `pendiente`, audita y redirige al detalle.

## 8. Vistas y JS

| Archivo | Cambio |
|---|---|
| `resources/views/caja/cerrar.blade.php` | **Nueva**. Pantalla de cierre role-aware |
| `resources/views/caja/panel.blade.php` | Reemplaza el modal de cierre por enlace a `caja.cerrar.form`; conserva modal de egreso |
| `resources/views/caja/panel-operativo.blade.php` | Botón "Cerrar caja" (con `cerrar-caja`) → `caja.cerrar.form` |
| `resources/views/caja/detalle.blade.php` | Sección "Conciliación de billeteras" + formulario si `pendiente` y `gestionar-caja` |
| `resources/views/caja/historial.blade.php` + `partials/filas-historial.blade.php` | Columna/badge de conciliación; filtro |
| `resources/views/caja/partials/mensajes.blade.php` | Sin cambios |
| `resources/js/caja/cerrar.js` | Preview de diferencia solo si existe `#efectivo_contado` con `data-esperado` (admin) |
| `resources/js/caja/conciliacion.js` | **Nuevo**. Diferencia por método en vivo + funciones puras exportadas |
| `vite.config.js` | Agregar `resources/js/caja/conciliacion.js` |

Convención obligatoria: cada `@vite` nuevo también va en el `input` de `vite.config.js`.

## 9. Reportes

- `ReporteCajaService::detalle()`: agrega `efectivo_esperado`, `efectivo_contado`, `diferencia`, `conciliacion_estado` desde las columnas de `cajas`.
- `ReporteCajaService::kpis()`: agrega `faltantes`, `sobrantes`, `cuadradas`, `pendientes_conciliacion`, `diferencia_neta`.
- `resources/views/reportes/partials/caja-balance.blade.php`: columnas Esperado/Contado/Diferencia/Conciliación (mantener `overflow-x-auto`).
- `resources/views/reportes/pdf/caja.blade.php`: mismas columnas en modo compacto.
- `resources/views/reportes/caja.blade.php`: tarjetas de indicadores.
- `ReporteController@caja`: CSV y PDF con las columnas nuevas.

## 10. Casos borde

1. **Caja legada** cerrada sin arqueo: campos de arqueo en `null`, estado `null` → se muestra `—` y no entra en los indicadores.
2. **Vendedor teclea mal el conteo**: no puede corregirlo; el admin abre la pantalla de cierre con el valor declarado precargado y puede recontar. El conteo original queda en `conteo_declarado`; el aplicado en `efectivo_contado`.
3. **Venta registrada entre el conteo y el cierre**: el esperado se recalcula al cerrar; el conteo queda congelado y la diferencia se registra igual.
4. **Admin cierra sin conciliar**: estado `pendiente`; puede conciliar después.
5. **Método digital desactivado después del cierre**: la conciliación conserva `metodo_pago_id` (FK RESTRICT); el nombre se resuelve por relación.
6. **Doble cierre**: rechazado por `cerrarConArqueo` (caja cerrada).
7. **Vendedor intenta `POST /caja/cerrar` sin conteo**: se registra y se evalúa en el mismo envío.

## 11. Propiedades (tests)

- **P1**: `esperado_por_metodo(caja)` = suma de `pagos.monto` de ese método en la caja, para todo método `es_efectivo = false`.
- **P2**: `diferencia_metodo = round(confirmado − esperado, 2)`.
- **P3**: `estadoConciliacion` = `no_aplica` si no hay esperados > 0; `conciliada` si todos tienen fila guardada; `pendiente` en otro caso.
- **P4**: el conteo declarado no cambia entre el primer envío y el cierre con observación, ni cuando el admin reconta (`conteo_declarado` se conserva).
- **P5**: para un usuario sin `ver-resumen-caja`, el HTML de `caja.cerrar.form` no contiene el esperado, ni los totales, ni la diferencia (`assertDontSee`).
- **P6** (regresión): `efectivo_esperado = monto_inicial + efectivo − egresos efectivo` y `diferencia = contado − esperado`.

## 12. Archivos afectados

**Backend:** `app/Http/Controllers/CajaController.php`, `app/Services/CajaService.php`, `app/Models/Caja.php`, `app/Models/CajaConciliacion.php` (nuevo), `app/Services/Reportes/ReporteCajaService.php`, `app/Http/Controllers/ReporteController.php`, `routes/web.php`, `database/seeders/PermissionSeeder.php`, `database/seeders/AuthSeeder.php`, 2 migraciones.

**Frontend:** 5 vistas de caja, 3 vistas/partial de reportes, `resources/js/caja/cerrar.js`, `resources/js/caja/conciliacion.js` (nuevo), `vite.config.js`.

**Tests:** `tests/Feature/CajaCierreVendedorTest.php` (nuevo), `tests/Feature/CajaConciliacionTest.php` (nuevo), `tests/Feature/Reportes/ReporteCajaTest.php`, `tests/Feature/CajaPermisosTest.php`, `tests/Feature/CajaArqueoTest.php`, `tests/js/caja/conciliacion.property.test.js` (nuevo).

## 13. Verificación

```bash
php artisan test tests/Feature/CajaCierreVendedorTest.php
php artisan test tests/Feature/CajaConciliacionTest.php
php artisan test tests/Feature/CajaPermisosTest.php tests/Feature/CajaArqueoTest.php
php artisan test tests/Feature/Reportes/ReporteCajaTest.php
npm test -- tests/js/caja
vendor/bin/pint app/Http/Controllers/CajaController.php app/Services/CajaService.php app/Services/Reportes/ReporteCajaService.php app/Models/Caja.php app/Models/CajaConciliacion.php
```

Despliegue: `php artisan migrate` + `php artisan db:seed --class=AuthSeeder` (por el permiso `cerrar-caja`; `syncPermissions` exige revisar permisos personalizados del rol Vendedor).

## 14. Deuda conocida que este diseño no resuelve

- El esperado se recalcula en vivo: anular una venta/lavado después del cierre puede alterar los totales que muestra el detalle (el arqueo guardado no cambia).
- Los egresos cargados con `tipo_pago` distinto de `efectivo` no afectan el arqueo de efectivo (correcto), pero la anulación de compras sigue compensando como `transferencia`.
- Falta conciliación de propinas, denominaciones y arqueos parciales.
