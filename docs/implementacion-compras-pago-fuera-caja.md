# Implementación de Compras con pago fuera de caja

**Documento de diseño previo a implementación.**
**Sistema:** `carwash_sistema` · Laravel 12 · PHP 8.2 · MySQL/SQLite.
**Objetivo:** permitir que una compra se reciba y registre en inventario aunque el dinero **no salga de la caja**, sin romper el flujo actual de caja, Kardex, reportes ni auditoría.
**Complementa a:** `docs/flujo-productos-compras-inventario-ventas.md` (flujo actual completo).

---

## 0. Respuesta corta

Hoy la recepción de compra está **acoplada al pago**: `CompraController::recibir()` exige una caja abierta y crea un egreso por el total. Para permitir pagos fuera de caja hay que **separar dos hechos**:

1. **Recepción de mercadería** → evento de inventario. Debe ocurrir siempre, con o sin caja.
2. **Pago al proveedor** → evento de tesorería. Puede venir de:
   - **Caja** → genera `egresos_caja`.
   - **Fuera de caja** (dueño, cuenta bancaria externa, tercero) → se registra el pago, pero **no** genera `egresos_caja`.
   - **Crédito** → no se paga ahora; queda una **cuenta por pagar** con vencimiento.

La forma correcta de modelarlo es:

- Agregar a `compras`: `total_pagado`, `estado_pago`, `fecha_vencimiento`.
- Crear `pagos_compra` (0..N pagos por compra) con `monto`, `metodo_pago`, `origen_fondos` (`caja` \| `externo`), `caja_id`, `egreso_caja_id`, `referencia` y `pagador`.
- Hacer que `recibir` **solo exija caja si hay al menos un pago con `origen_fondos = caja`**.
- Crear un endpoint separado para pagos posteriores/parciales.
- Recalcular `total_pagado` y `estado_pago` dentro de una transacción con lock.

**Regla de oro:** solo los pagos con `origen_fondos = caja` crean filas en `egresos_caja`. Los pagos externos y el crédito **no tocan caja**.

### Recomendación de implementación

1. Implementar la **Opción B** (`pagos_compra`), no solo campos en `compras`.
2. Primero habilitar **pago total externo** y **crédito simple** (los dos casos que hoy bloquean la operación).
3. Después habilitar **pago parcial/mixto** y **pago posterior**.
4. Dejar el reembolso al pagador externo para el final, con `tipo=reembolso` y categoría de caja separada.
5. No implementar todo en un solo despliegue: usar flags y pruebas por fase.

---

## 1. Diagnóstico del flujo actual

### 1.1 Lo que hace hoy el código

En `app/Http/Controllers/CompraController.php`:

```php
public function recibir(Request $request, Compra $compra): RedirectResponse
{
    // ...
    $caja = app(CajaService::class)->getCajaActiva();
    if (! $caja) {
        return redirect()->route('compras.show', $compra)
            ->with('error_caja', true);
    }

    // ... transacción ...
    $egreso = app(CajaService::class)->registrarEgreso($caja, [
        'monto' => (float) $compra->total,
        'descripcion' => "Pago compra {$correlativo} ({$proveedorNombre})",
        'tipo_pago' => 'efectivo',          // hardcodeado
        'categoria' => 'compra_abastecimiento',
        'user_id' => $request->user()->id,
    ]);

    $compra->update([
        'caja_id' => $caja->id,
        'egreso_caja_id' => $egreso->id,
        'estado' => 'recibida',
        // ...
    ]);
}
```

Consecuencias:

| Problema | Efecto |
|---|---|
| La recepción exige caja abierta | Si el dueño paga con su tarjeta o el proveedor da crédito, **no se puede ingresar la mercadería**. |
| Se crea un egreso por el total | El pago externo se registra como si hubiera salido de la caja; descuadra el arqueo y el reporte de caja. |
| `tipo_pago` fijo en `efectivo` | Una compra pagada por transferencia se reporta como efectivo; el efectivo esperado queda mal. |
| Un solo pago | No admite pagos parciales, mixtos ni crédito a 30 días. |
| `caja_id`/`egreso_caja_id` en la cabecera | Solo representan **un** pago; no sirven para pagos posteriores en otra caja. |
| Anulación compensa el total | Si el pago fue externo o parcial, la nota de crédito en caja no corresponde. |

### 1.2 Lo que ya está bien y se debe conservar

- `compras.caja_id` y `compras.egreso_caja_id` ya son **nullable**; no hay que cambiar la nulabilidad.
- `CajaService::registrarEgreso()` ya es el único punto de egreso.
- `CajaService::calcularEfectivoEsperado()` solo suma `tipo_pago = 'efectivo'`; una transferencia registrada en caja no afecta el efectivo físico.
- `ReporteComprasService` suma `compras.total` y no depende de la caja.
- `movimientos_kardex` ya está desacoplado del pago.
- La recepción ya es transaccional y bloquea productos en orden ascendente.

---

## 2. Principios de diseño

1. **La recepción no es un pago.** Recibir mercadería cambia stock, costo y Kardex; pagar mueve tesorería.
2. **La caja es una fuente de fondos, no un requisito de inventario.**
3. **Un pago pertenece a una compra, no a la cabecera.** Una compra puede tener 0, 1 o N pagos.
4. **Solo `origen_fondos = caja` genera `egresos_caja`.**
5. **El crédito no es un pago.** Es un saldo pendiente con vencimiento.
6. **No se duplica el gasto.** La compra se reconoce una vez al recibir; el reembolso al pagador externo es otro movimiento de tesorería, no otra compra.
7. **Los importes se recalculan en servidor.** Nunca se confía en la suma del formulario.
8. **Toda operación de pago es transaccional y bloquea la compra.**
9. **Los pagos no se borran físicamente.** Se anulan con un movimiento compensatorio y trazabilidad.
10. **Compatibilidad:** los datos y reportes actuales deben seguir funcionando durante la migración.

---

## 3. Escenarios de negocio y tratamiento

### 3.0 Árbol de decisión para el usuario

```text
¿La compra ya se pagó?
├─ NO  → Crédito / cuenta por pagar
│         - No exige caja
│         - Exige fecha de vencimiento
│         - Puede tener pago inicial (parcial)
└─ SÍ  → ¿El dinero salió de la caja?
          ├─ SÍ → Pago desde caja
          │        - Exige caja abierta
          │        - Crea egreso_caja
          │        - Método: efectivo / transferencia / yape / tarjeta
          └─ NO → Pago fuera de caja
                   - NO exige caja
                   - NO crea egreso_caja
                   - Exige pagador y referencia (si no es efectivo)
                   - Método: transferencia / tarjeta / efectivo / cheque
```

| # | Escenario | ¿Exige caja? | `pagos_compra` | `egresos_caja` | Estado resultante |
|---|---|---|---|---|---|
| 1 | Pago total en efectivo desde caja | Sí | 1 pago, `origen=caja`, `metodo=efectivo` | 1 egreso | `pagado` |
| 2 | Pago total por transferencia desde la cuenta de la empresa, registrada en caja | Sí | 1 pago, `origen=caja`, `metodo=transferencia` | 1 egreso | `pagado` |
| 3 | Pago total por transferencia desde una cuenta **fuera** del sistema | No | 1 pago, `origen=externo`, `metodo=transferencia`, `referencia`, `pagador` | Ninguno | `pagado` |
| 4 | Dueño paga con su tarjeta personal | No | 1 pago, `origen=externo`, `metodo=tarjeta`, `pagador="Dueño"` | Ninguno | `pagado` |
| 5 | Proveedor da crédito a 30 días | No | 0 pagos | Ninguno | `pendiente` + `fecha_vencimiento` |
| 6 | Crédito con pago inicial del 40 % desde caja | Sí, para el pago inicial | 1 pago caja 40 % | 1 egreso por 40 % | `parcial` + vencimiento |
| 7 | Pago mixto: 50 % caja + 50 % externo | Sí, para la parte de caja | 2 pagos | 1 egreso por 50 % | `pagado` |
| 8 | Pago posterior del saldo desde caja | Sí, en la fecha del pago | 1 pago adicional, `origen=caja` | 1 egreso | `pagado` |
| 9 | Pago posterior del saldo desde fuera | No | 1 pago adicional, `origen=externo` | Ninguno | `pagado` |
| 10 | Reembolso al dueño que pagó externamente | Depende de la política | 1 fila `tipo=reembolso` | 1 egreso categoría `reembolso_compra` | No cambia `total_pagado` |
| 11 | Anulación de compra pagada desde caja | Sí, para compensar | Se conservan los pagos | Ingreso compensatorio por la parte de caja | `anulada` |
| 12 | Anulación de compra pagada externamente | No | Se conservan los pagos | Ninguno | `anulada` + devolución externa pendiente |
| 13 | Anulación de compra a crédito | No | 0 pagos | Ninguno | `anulada`, cuenta por pagar cancelada |

### 3.1 Decisión clave: transferencia bancaria, ¿caja o externo?

Hay dos interpretaciones válidas:

- **Caja:** la cuenta bancaria forma parte de la operación de caja y se quiere que el egreso aparezca en el resumen de la caja. Se registra `origen_fondos=caja`, `metodo_pago=transferencia`. No afecta el efectivo físico, pero sí el total de egresos de la sesión.
- **Externo:** la cuenta bancaria está fuera del sistema de caja. Se registra `origen_fondos=externo`, `metodo_pago=transferencia`. No aparece en el reporte de caja, pero sí en el reporte de compras.

**Recomendación:** definir una política única por empresa y documentarla:

> `origen_fondos` indica si el desembolso se rinde en la caja. `metodo_pago` indica el instrumento. Si la empresa rinde la cuenta bancaria en la caja, usar `caja`; si no, usar `externo`.

No mezclar ambos criterios en la misma empresa, porque los reportes de caja dejarían de ser comparables.

### 3.2 Decisión clave: reembolso al pagador externo

Si el dueño paga S/ 1,000 con su tarjeta y luego la empresa le reembolsa S/ 1,000 desde caja:

- La compra ya reconoció el gasto de S/ 1,000 al recibirse.
- El reembolso **no es un nuevo gasto**; es una salida de caja que cancela una deuda con el dueño.
- Si se registra como `compra_abastecimiento`, el reporte de compras + el reporte de caja mostrarían S/ 2,000.

**Solución recomendada:** `pagos_compra.tipo`:

- `pago_proveedor`: paga la compra y suma a `total_pagado`.
- `reembolso`: reembolsa a un pagador externo; genera egreso de caja, pero **no** suma a `total_pagado`.

Categoría de caja para el reembolso: `reembolso_compra` (nueva), separada de `compra_abastecimiento`.

Si no se quiere implementar reembolsos en la primera fase: **no registrar el reembolso en el módulo de compras**; hacerlo como egreso manual con una categoría distinta y una nota. Nunca como `compra_abastecimiento`.

---

## 4. Modelo de datos propuesto

### 4.1 Opción recomendada (B): tabla `pagos_compra`

Es la única que soporta correctamente pagos parciales, mixtos, crédito y pagos posteriores en otra caja.

#### 4.1.1 Cambios en `compras`

| Columna nueva | Tipo | Nulo | Default | Uso |
|---|---|---|---|---|
| `total_pagado` | decimal(10,2) | no | 0 | Suma de pagos `tipo=pago_proveedor` no anulados. |
| `estado_pago` | enum(`pendiente`,`parcial`,`pagado`) | no | `pendiente` | Derivado de `total_pagado` vs `total`. Indexado. |
| `fecha_vencimiento` | date | sí | NULL | Obligatoria si queda saldo. |
| `pagos_actualizados_at` | timestamp | sí | NULL | Última vez que se recalculó el estado (auditoría/operación). |

> `caja_id` y `egreso_caja_id` se conservan por compatibilidad, pero dejan de ser la fuente de verdad. Se puede mantener el "primer pago de caja" ahí o dejar de escribirlos. Recomendación: **dejar de escribirlos** y leer siempre `pagos_compra`; mantener las columnas solo para datos históricos.

#### 4.1.2 Tabla `pagos_compra`

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `id` | bigint PK | no | — |
| `compra_id` | FK `compras` | no | `ON DELETE CASCADE`. |
| `tipo` | enum(`pago_proveedor`,`reembolso`) | no | Default `pago_proveedor`. |
| `fecha` | date | no | Fecha del pago. |
| `monto` | decimal(10,2) | no | `> 0`. |
| `metodo_pago` | varchar(30) | no | `efectivo`, `transferencia`, `yape`, `tarjeta`, `cheque`, `deposito`, `otro`. |
| `origen_fondos` | enum(`caja`,`externo`) | no | — |
| `caja_id` | FK `cajas` | sí | Obligatoria si `origen_fondos=caja`; NULL si externo. |
| `egreso_caja_id` | FK `egresos_caja` | sí | Obligatoria si `origen_fondos=caja`; NULL si externo. **UNIQUE**. |
| `referencia` | varchar(100) | sí | N.º de operación, voucher, transferencia. |
| `pagador` | varchar(150) | sí | Quién pagó cuando es externo: "Dueño", "Cuenta BCP", "Socio". |
| `observacion` | varchar(500) | sí | — |
| `anulado_at` | timestamp | sí | Si el pago se anuló. |
| `anulado_user_id` | FK `users` | sí | Quién lo anuló. |
| `motivo_anulacion` | varchar(500) | sí | — |
| `idempotency_key` | varchar(80) | sí | Evita duplicados por reintentos. |
| `user_id` | FK `users` | no | Quién registró. |
| `created_at`, `updated_at` | timestamp | sí | — |

Índices:

```text
INDEX (compra_id, fecha)
INDEX (tipo)
INDEX (origen_fondos)
UNIQUE (egreso_caja_id)
UNIQUE (compra_id, idempotency_key)
CHECK (monto > 0)
```

#### 4.1.3 Reglas derivadas

```text
total_pagado = SUM(monto) WHERE tipo='pago_proveedor' AND anulado_at IS NULL
estado_pago  = 'pendiente' si total_pagado = 0
               'parcial'   si 0 < total_pagado < total
               'pagado'    si total_pagado = total
saldo        = total - total_pagado
```

`total_pagado` nunca puede superar `total`. El estado se recalcula dentro de la misma transacción que registra o anula un pago.

### 4.2 Opción mínima (A): solo campos en `compras`

Si se necesita un primer corte muy rápido y **no** se requieren pagos parciales:

| Columna | Tipo | Uso |
|---|---|---|
| `origen_pago` | enum(`caja`,`externo`,`credito`) | Fuente del pago. |
| `metodo_pago` | varchar(30) | Instrumento. |
| `referencia_pago` | varchar(100) | Voucher/operación. |
| `pagador` | varchar(150) | Quién pagó si es externo. |
| `fecha_pago` | date | Fecha del pago. |
| `pagado` | boolean | `true` si se pagó completo. |
| `fecha_vencimiento` | date | Obligatoria si `credito`. |

Ventajas: una sola migración, cambios pequeños en `recibir`, sin tabla nueva.
Limitaciones: no admite pagos parciales, mixtos ni pagos posteriores; `caja_id`/`egreso_caja_id` solo representan un pago; el reembolso no se puede modelar limpiamente.

**Recomendación:** implementar **B**. Si el negocio solo tiene los casos 1, 3 y 5 de la tabla §3, **A** es suficiente; pero migrar de A a B después implica reescribir datos y reportes. B es más trabajo inicial y mucho menos deuda.

### 4.3 Comparación

| Criterio | A (campos en compras) | B (pagos_compra) |
|---|---|---|
| Pago total desde caja | Sí | Sí |
| Pago total externo | Sí | Sí |
| Crédito simple | Sí | Sí |
| Pago parcial | No | Sí |
| Pago mixto caja + externo | No | Sí |
| Pago posterior en otra caja | No | Sí |
| Reembolso al pagador externo | No limpio | Sí (`tipo=reembolso`) |
| Cuentas por pagar | Solo saldo simple | Sí, con historial |
| Complejidad | Baja | Media |
| Deuda futura | Alta | Baja |

---

## 5. Máquina de estados

### 5.1 Estado de la compra (no cambia)

```text
borrador ──recibir──> recibida ──anular-recibida──> anulada
    │
    └──anular──> anulada
```

La recepción ya no depende de la caja. El estado `recibida` significa "mercadería ingresada", no "compra pagada".

### 5.2 Estado de pago (nuevo, derivado)

```text
             pago total
pendiente ──────────────> pagado
    │                       ▲
    │ pago parcial          │ pago del saldo
    ▼                       │
parcial ────────────────────┘
    │
    └──anulación de pago──> pendiente / parcial
```

Reglas:

- `borrador` no admite pagos.
- `recibida` admite pagos.
- `anulada` no admite pagos nuevos; los existentes quedan históricos.
- Un pago anulado se excluye del cálculo.
- El estado nunca se edita a mano; se recalcula.
- En una compra `anulada`, la UI debe mostrar primero "Anulada"; `estado_pago` es solo histórico.

---

## 6. Flujos detallados

### 6.1 Recepción con pago total desde caja

```text
1. Usuario abre compra borrador → Recibir.
2. Modal/formulario de recepción:
   - Modalidad: Contado.
   - Origen: Caja.
   - Método: Efectivo / Transferencia / Yape / Tarjeta.
   - Monto: total (editable solo si se permite pago parcial).
3. Servidor:
   - Valida compra borrador, productos activos.
   - Exige caja abierta.
   - BEGIN
     - Recibe stock + Kardex (igual que hoy).
     - Crea pago_compra (origen caja, caja_id, monto).
     - Crea egreso_caja (categoría compra_abastecimiento, tipo_pago del método).
     - Vincula pago.egreso_caja_id.
     - Recalcula total_pagado = total → estado_pago = pagado.
     - Marca compra recibida.
   - COMMIT
4. Mensaje: "Compra recibida y pagada desde caja."
```

### 6.2 Recepción con pago total fuera de caja

```text
1. Modalidad: Contado.
2. Origen: Fuera de caja.
3. Método: Transferencia / Tarjeta / Efectivo / Cheque.
4. Pagador: "Dueño" / "Cuenta BCP" / "Socio".
5. Referencia: obligatoria si el método no es efectivo.
6. Servidor:
   - NO exige caja.
   - BEGIN
     - Recibe stock + Kardex.
     - Crea pago_compra (origen externo, caja_id NULL, egreso_caja_id NULL).
     - total_pagado = total → estado_pago = pagado.
     - Marca compra recibida.
   - COMMIT
7. Caja: sin movimiento.
8. Reporte de compras: incluye la compra.
9. Reporte de caja: no la incluye.
```

### 6.3 Recepción a crédito

```text
1. Modalidad: Crédito.
2. Fecha de vencimiento: obligatoria, >= fecha de compra.
3. Pago inicial: opcional (0 o parcial).
4. Servidor:
   - NO exige caja si no hay pago inicial desde caja.
   - BEGIN
     - Recibe stock + Kardex.
     - Si hay pago inicial: crea pago_compra y, si es caja, egreso.
     - total_pagado = suma de pagos iniciales.
     - estado_pago = pendiente (0) o parcial (>0 y < total).
     - Marca compra recibida.
   - COMMIT
5. Cuenta por pagar: saldo = total - total_pagado.
```

### 6.4 Pago parcial o mixto en la recepción

Formulario con N líneas de pago:

```text
Línea 1: S/ 400 · Efectivo · Caja
Línea 2: S/ 600 · Transferencia · Externo · Ref. OP-123 · Pagador Dueño
Total compra: S/ 1,000
```

Validaciones:

```text
suma de pagos <= total
si modalidad = contado → suma = total (±0.01)
si suma < total → fecha_vencimiento obligatoria
cada línea con origen caja → caja abierta y egreso
cada línea con origen externo → sin caja/egreso
```

### 6.5 Pago posterior del saldo

```text
1. Compra recibida con estado parcial/pendiente.
2. Detalle de compra → "Registrar pago".
3. Formulario: monto (<= saldo), método, origen, referencia, pagador.
4. Servidor:
   - Lock compra.
   - Valida estado recibida, saldo > 0, monto <= saldo.
   - Si origen caja → exige caja abierta y crea egreso.
   - Crea pago_compra.
   - Recalcula total_pagado/estado_pago.
5. Si el pago se hace en otra caja, se registra en la caja activa de esa fecha.
```

### 6.6 Reembolso al pagador externo

```text
1. Compra pagada externamente (total_pagado = total).
2. La empresa decide reembolsar al dueño desde caja.
3. Se registra un pago_compra con:
   - tipo = reembolso
   - monto = importe a reembolsar
   - origen_fondos = caja
   - metodo_pago = efectivo/transferencia
4. Se crea egreso_caja con categoría reembolso_compra.
5. NO se modifica total_pagado ni estado_pago.
6. El reporte de compras no duplica el gasto.
```

> El reembolso **no se valida contra el saldo** de la compra (el saldo ya es 0 si se pagó completo). Debe usar un método separado, por ejemplo `PagoCompraService::registrarReembolso()`, que no aplique la regla `monto <= saldo` ni sume a `total_pagado`.

Si no se implementa `tipo=reembolso`, el reembolso debe hacerse como egreso manual con categoría distinta y nota, nunca como `compra_abastecimiento`.

### 6.7 Anulación de compra recibida

```text
1. Compra recibida → Anular con reversión.
2. Revertir stock/Kardex como hoy.
3. Pagos:
   - Por cada pago_proveedor con origen caja:
     - Si la caja original sigue abierta → ingreso compensatorio en esa caja.
     - Si está cerrada → definir política: caja activa o nota de crédito fuera de caja.
   - Por cada pago_proveedor con origen externo:
     - No crear movimiento de caja.
     - Marcar "devolución pendiente del proveedor/pagador" en observación.
   - Crédito pendiente:
     - Cancelar la cuenta por pagar (no hay pago que revertir).
4. Marcar compra anulada.
5. No borrar pagos históricos.
```

**Decisión pendiente:** si la caja original está cerrada, ¿se compensa en la caja activa (comportamiento actual) o se registra una nota de crédito fuera de caja? Documentar y testear. Mi recomendación: permitir compensar en la caja activa **solo si** la política de la empresa lo autoriza; en caso contrario, dejar el saldo como "por cobrar al proveedor".

---

## 7. Cambios concretos por archivo

> Todo lo siguiente es **propuesto**; no está implementado todavía.

### 7.1 Migraciones

#### `add_pago_fields_to_compras_table.php`

```php
Schema::table('compras', function (Blueprint $table) {
    $table->decimal('total_pagado', 10, 2)->default(0)->after('total');
    $table->string('estado_pago', 20)->default('pendiente')->after('total_pagado');
    $table->date('fecha_vencimiento')->nullable()->after('fecha_recepcion');
    $table->timestamp('pagos_actualizados_at')->nullable()->after('fecha_vencimiento');

    $table->index('estado_pago');
    $table->index('fecha_vencimiento');
});
```

Backfill:

```php
DB::table('compras')->where('estado', 'recibida')->update([
    'total_pagado' => DB::raw('total'),
    'estado_pago' => 'pagado',
]);
DB::table('compras')->where('estado', '!=', 'recibida')->update([
    'estado_pago' => 'pendiente',
]);
```

> Si existen compras recibidas sin `egreso_caja_id` (datos demo), el backfill debe decidir si son `caja` o `externo`. Ver §11.

#### `create_pagos_compra_table.php`

```php
Schema::create('pagos_compra', function (Blueprint $table) {
    $table->id();
    $table->foreignId('compra_id')->constrained('compras')->cascadeOnDelete();
    $table->string('tipo', 20)->default('pago_proveedor');
    $table->date('fecha');
    $table->decimal('monto', 10, 2);
    $table->string('metodo_pago', 30);
    $table->string('origen_fondos', 20); // caja | externo
    $table->foreignId('caja_id')->nullable()->constrained('cajas')->restrictOnDelete();
    $table->foreignId('egreso_caja_id')->nullable()->constrained('egresos_caja')->restrictOnDelete();
    $table->string('referencia', 100)->nullable();
    $table->string('pagador', 150)->nullable();
    $table->string('observacion', 500)->nullable();
    $table->timestamp('anulado_at')->nullable();
    $table->foreignId('anulado_user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->string('motivo_anulacion', 500)->nullable();
    $table->string('idempotency_key', 80)->nullable();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->timestamps();

    $table->index(['compra_id', 'fecha']);
    $table->index('tipo');
    $table->index('origen_fondos');
    $table->unique('egreso_caja_id');
    $table->unique(['compra_id', 'idempotency_key']);
});
```

#### Constraints (MySQL 8 / PostgreSQL / SQLite)

```sql
ALTER TABLE pagos_compra
  ADD CONSTRAINT chk_pago_monto_positivo CHECK (monto > 0),
  ADD CONSTRAINT chk_pago_origen CHECK (origen_fondos IN ('caja','externo')),
  ADD CONSTRAINT chk_pago_caja CHECK (
    (origen_fondos = 'caja' AND caja_id IS NOT NULL AND egreso_caja_id IS NOT NULL)
    OR
    (origen_fondos = 'externo' AND caja_id IS NULL AND egreso_caja_id IS NULL)
  );

ALTER TABLE compras
  ADD CONSTRAINT chk_compra_pagado CHECK (total_pagado >= 0 AND total_pagado <= total),
  ADD CONSTRAINT chk_compra_estado_pago CHECK (estado_pago IN ('pendiente','parcial','pagado'));
```

> En SQLite de tests, los `CHECK` se aplican; igualmente el servicio debe validar, porque no todos los motores los respetan y porque los mensajes de error deben ser legibles.

### 7.2 Modelos

#### `Compra.php`

```php
protected $fillable = [
    // ... existentes ...
    'total_pagado',
    'estado_pago',
    'fecha_vencimiento',
    'pagos_actualizados_at',
];

protected $casts = [
    // ... existentes ...
    'total_pagado' => 'decimal:2',
    'fecha_vencimiento' => 'date',
    'pagos_actualizados_at' => 'datetime',
];

public function pagosCompra(): HasMany
{
    return $this->hasMany(PagoCompra::class);
}

public function pagosProveedor(): HasMany
{
    return $this->pagosCompra()
        ->where('tipo', 'pago_proveedor')
        ->whereNull('anulado_at');
}

public function saldoPendiente(): float
{
    return round((float) $this->total - (float) $this->total_pagado, 2);
}
```

#### `PagoCompra.php` (nuevo)

```php
class PagoCompra extends Model
{
    protected $table = 'pagos_compra';

    public const METODOS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'yape' => 'Yape',
        'tarjeta' => 'Tarjeta',
        'cheque' => 'Cheque',
        'deposito' => 'Depósito',
        'otro' => 'Otro',
    ];

    public const ORIGENES = [
        'caja' => 'Caja',
        'externo' => 'Fuera de caja',
    ];

    protected $fillable = [
        'compra_id', 'tipo', 'fecha', 'monto', 'metodo_pago',
        'origen_fondos', 'caja_id', 'egreso_caja_id', 'referencia',
        'pagador', 'observacion', 'anulado_at', 'anulado_user_id',
        'motivo_anulacion', 'idempotency_key', 'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
        'anulado_at' => 'datetime',
    ];

    public function compra(): BelongsTo { /* ... */ }
    public function caja(): BelongsTo { /* ... */ }
    public function egreso(): BelongsTo { /* ... */ }
}
```

### 7.3 Servicio `PagoCompraService`

Nuevo: `app/Services/PagoCompraService.php`.

Responsabilidades:

```text
registrar(Compra $compra, array $data, User $user): PagoCompra
registrarReembolso(Compra $compra, array $data, User $user): PagoCompra
anular(Compra $compra, PagoCompra $pago, string $motivo, User $user): PagoCompra
recalcular(Compra $compra): void
validarPuedePagar(Compra $compra, float $monto): void
```

Pseudocódigo de `registrar`:

```php
public function registrar(Compra $compra, array $data, User $user): PagoCompra
{
    return DB::transaction(function () use ($compra, $data, $user) {
        $compra = Compra::lockForUpdate()->findOrFail($compra->id);

        if ($compra->estado !== 'recibida') {
            throw new RuntimeException('Solo se pueden pagar compras recibidas.');
        }

        if (($data['tipo'] ?? 'pago_proveedor') !== 'pago_proveedor') {
            throw new RuntimeException('Use registrarReembolso() para los reembolsos.');
        }

        $monto = round((float) $data['monto'], 2);
        $saldo = round((float) $compra->total - (float) $compra->total_pagado, 2);

        if ($monto <= 0) {
            throw new RuntimeException('El monto debe ser mayor que cero.');
        }
        if ($monto > $saldo) {
            throw new RuntimeException("El pago excede el saldo (S/ {$saldo}).");
        }

        $origen = $data['origen_fondos'];
        $egreso = null;
        $caja = null;

        if ($origen === 'caja') {
            $caja = app(CajaService::class)->getCajaActiva();
            if (! $caja) {
                throw new RuntimeException('No hay caja abierta para registrar el pago.');
            }

            $egreso = app(CajaService::class)->registrarEgreso($caja, [
                'monto' => $monto,
                'descripcion' => "Pago compra {$compra->correlativo}",
                'tipo_pago' => $this->tipoPagoCaja($data['metodo_pago']),
                'categoria' => 'compra_abastecimiento',
                'user_id' => $user->id,
            ]);
        }

        // Mapeo de métodos de compra a los tipos válidos de egresos_caja:
        // efectivo → efectivo | yape → yape | tarjeta → tarjeta
        // transferencia, deposito, cheque, otro → transferencia

        $pago = PagoCompra::create([
            'compra_id' => $compra->id,
            'tipo' => $data['tipo'] ?? 'pago_proveedor',
            'fecha' => $data['fecha'] ?? now()->toDateString(),
            'monto' => $monto,
            'metodo_pago' => $data['metodo_pago'],
            'origen_fondos' => $origen,
            'caja_id' => $caja?->id,
            'egreso_caja_id' => $egreso?->id,
            'referencia' => $data['referencia'] ?? null,
            'pagador' => $data['pagador'] ?? null,
            'observacion' => $data['observacion'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? null,
            'user_id' => $user->id,
        ]);

        $this->recalcular($compra);

        return $pago->refresh();
    });
}
```

`recalcular`:

```php
public function recalcular(Compra $compra): void
{
    $pagado = (float) $compra->pagosCompra()
        ->where('tipo', 'pago_proveedor')
        ->whereNull('anulado_at')
        ->sum('monto');

    $pagado = round($pagado, 2);
    $total = round((float) $compra->total, 2);

    $estado = $pagado <= 0 ? 'pendiente'
        : ($pagado >= $total ? 'pagado' : 'parcial');

    $compra->update([
        'total_pagado' => $pagado,
        'estado_pago' => $estado,
        'pagos_actualizados_at' => now(),
    ]);
}
```

> Auditar cada operación con etiquetas propias: `registrar pago compra`, `anular pago compra`, `registrar reembolso compra`. Si no se audita el modelo `PagoCompra`, hacerlo desde el servicio con `AuditService::anotarAccion()`.

`anular`:

```text
1. Lock compra.
2. Lock pago.
3. Si ya está anulado → no-op idempotente.
4. Si origen caja:
   - Si la caja del pago está abierta → registrar ingreso compensatorio.
   - Si está cerrada → política: caja activa o nota de crédito.
5. Marcar anulado_at, anulado_user_id, motivo.
6. Recalcular compra (si el pago era `pago_proveedor`; el reembolso no altera `total_pagado`).
```

### 7.4 Controlador

#### `CompraController::recibir`

Cambios:

1. Quitar la exigencia incondicional de caja.
2. Validar el bloque de pago.
3. Dentro de la transacción, después de mover stock/Kardex, registrar los pagos iniciales con `PagoCompraService`.
4. Mantener `caja_id`/`egreso_caja_id` solo por compatibilidad (o dejar NULL).
5. Si no hay pagos y no hay crédito → error.
6. Si queda saldo y no hay vencimiento → error.

Esqueleto:

```php
$validated = $request->validate([
    'modalidad_pago' => ['required', 'in:contado,credito'],
    'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:today'],
    'pagos' => ['nullable', 'array'],
    'pagos.*.monto' => ['required', 'numeric', 'min:0.01'],
    'pagos.*.metodo_pago' => ['required', Rule::in(array_keys(PagoCompra::METODOS))],
    'pagos.*.origen_fondos' => ['required', Rule::in(['caja', 'externo'])],
    'pagos.*.referencia' => ['nullable', 'string', 'max:100'],
    'pagos.*.pagador' => ['nullable', 'string', 'max:150'],
    'pagos.*.observacion' => ['nullable', 'string', 'max:500'],
], [
    'modalidad_pago.required' => 'Indique si la compra es al contado o al crédito.',
    'pagos.*.monto.min' => 'El monto del pago debe ser mayor que cero.',
    'pagos.*.metodo_pago.in' => 'El método de pago no es válido.',
    'pagos.*.origen_fondos.in' => 'El origen de fondos no es válido.',
]);

$pagos = collect($validated['pagos'] ?? []);
$sumaPagos = round($pagos->sum('monto'), 2);
$total = round((float) $compra->total, 2);

if ($validated['modalidad_pago'] === 'contado' && abs($sumaPagos - $total) > 0.01) {
    throw ValidationException::withMessages([
        'pagos' => 'La suma de los pagos debe igualar el total de la compra.',
    ]);
}

if ($sumaPagos > $total + 0.01) {
    throw ValidationException::withMessages([
        'pagos' => 'La suma de los pagos no puede superar el total.',
    ]);
}

if ($sumaPagos < $total - 0.01 && empty($validated['fecha_vencimiento'])) {
    throw ValidationException::withMessages([
        'fecha_vencimiento' => 'Indique la fecha de vencimiento del saldo pendiente.',
    ]);
}

$hayPagoCaja = $pagos->contains(fn ($p) => $p['origen_fondos'] === 'caja');
if ($hayPagoCaja && ! app(CajaService::class)->getCajaActiva()) {
    return redirect()->route('compras.show', $compra)->with('error_caja', true);
}
```

Dentro de la transacción, tras el Kardex:

```php
foreach ($pagos as $pago) {
    app(PagoCompraService::class)->registrar($compra, $pago, $request->user());
}

// Si no hay pagos, la compra queda pendiente y exige vencimiento.
```

> Las reglas condicionales por línea (`referencia` obligatoria si el método no es efectivo, `pagador` obligatorio si es externo) conviene validarlas en un `FormRequest` con un bucle o en `PagoCompraService`, porque las reglas wildcard de Laravel no resuelven bien las dependencias entre campos de la misma fila.

> Cuidado: `PagoCompraService::registrar()` abre su propia transacción. Para evitar transacciones anidadas y locks duplicados, conviene exponer un método `registrarDentroDeTransaccion()` o aceptar un flag `$yaBloqueado`. Alternativa: mover toda la recepción a un `CompraRecepcionService` que orqueste stock + pagos en una sola transacción.

#### `CompraController::anularRecibida`

Cambios:

- Compensar solo la suma de pagos `origen=caja` no anulados.
- No crear ingreso compensatorio por pagos externos.
- No compensar crédito (no hubo egreso).
- Recalcular estado de pago o marcarlo histórico.
- Documentar qué pasa si la caja original está cerrada.

#### Nuevo `PagoCompraController` (o métodos en `CompraController`)

```text
POST   /compras/{compra}/pagos                 compras.pagos.store
DELETE /compras/{compra}/pagos/{pago}          compras.pagos.anular
```

Validaciones del store:

```text
compra.estado = recibida
monto > 0 y monto <= saldo
metodo_pago en catálogo
origen_fondos en caja|externo
si origen caja → caja abierta
si origen externo → pagador requerido
si metodo != efectivo → referencia requerida
fecha <= hoy (o permitir futura solo si se define)
```

### 7.5 Rutas

Declarar **antes** del `Route::resource('compras')`:

```php
Route::post('compras/{compra}/pagos', [PagoCompraController::class, 'store'])
    ->name('compras.pagos.store');
Route::delete('compras/{compra}/pagos/{pago}', [PagoCompraController::class, 'anular'])
    ->name('compras.pagos.anular');
```

Si se usan métodos en `CompraController`, igual deben ir antes del resource para evitar que `{compra}` capture `pagos`.

**Validación de pertenencia:** `PagoCompraController@anular` debe verificar que `pago.compra_id === compra.id` (o usar `->scopeBindings()`), para que no se pueda anular el pago de otra compra cambiando el ID en la URL.

### 7.6 Vistas y JS

> **Ubicación correcta del bloque de pago:** en la **recepción** (`compras/show` con modal/sección "Recibir compra" o una vista `compras/recibir.blade.php`), **no** en `compras/create`. El formulario de alta solo guarda el borrador; el pago se define al recibir la mercadería. Si se quiere capturar la intención de pago antes, se puede guardar como dato del borrador, pero no debe crear pagos ni egresos hasta la recepción.

#### Recepción (`compras/show` o `compras/recibir.blade.php`)

Agregar bloque "Pago" al modal/página de recepción:

```text
[ ] Contado   [ ] Crédito
Origen: ( ) Caja   ( ) Fuera de caja   ( ) Crédito
Método: Efectivo / Transferencia / Yape / Tarjeta / Cheque / Depósito / Otro
Monto: S/ [total]
Pagador: [texto]           (visible si origen = externo)
Referencia: [texto]        (obligatorio si método != efectivo)
Fecha de vencimiento: [date] (visible si crédito o si el pago es parcial)
Observación: [texto]
```

Para pagos mixtos:

```text
[+ Agregar pago]
Tabla: Monto | Método | Origen | Referencia | Pagador | Eliminar
Resumen: Total compra | Total pagado | Saldo
```

Validaciones JS (sin confiar en ellas):

- La suma no puede superar el total.
- Si contado, la suma debe igualar el total.
- Si crédito, mostrar vencimiento.
- Si origen caja, advertir que se requiere caja abierta.
- Si origen externo, mostrar pagador y referencia.

#### `compras/show.blade.php`

Agregar tarjeta "Pago":

```text
Estado de pago: Pendiente / Parcial / Pagado
Total: S/ 1,000.00
Pagado: S/ 400.00
Saldo: S/ 600.00
Vencimiento: 15/12/2026

Pagos:
Fecha | Monto | Método | Origen | Caja | Referencia | Pagador | Usuario | Estado
...
[Registrar pago]  (si estado_pago != pagado y compra recibida)
```

Si `origen_fondos=externo`, mostrar "Fuera de caja" y no enlazar a caja.
Si `origen_fondos=caja`, enlazar al egreso/caja correspondiente.

#### `compras/index.blade.php`

Agregar filtro `estado_pago` y columna "Pago" con badge:

```text
Pendiente (amarillo) / Parcial (naranja) / Pagado (verde)
```

### 7.7 Reportes

#### `CajaService::calcularResumen`

No requiere cambios: sigue sumando `egresos_caja`. Los pagos externos no crean filas, así que no aparecen. Los pagos de caja sí.

#### `ReporteComprasService`

No requiere cambios para los totales: suma `compras.total`, que incluye todas las compras recibidas. Agregar:

- Filtro por `estado_pago`.
- Columna `total_pagado`, `saldo`, `fecha_vencimiento`.
- KPI "compras al crédito" y "saldo por pagar".

#### Nuevo `ReporteCuentasPorPagarService`

```text
Universo: compras.estado = recibida AND (total - total_pagado) > 0
Agrupar por proveedor
Aging: vencidas, por vencer 7/15/30 días
Total saldo
```

> Excluir compras `anuladas` y `borrador`. Si una compra anulada tenía saldo, la cuenta por pagar se cancela al anular.

#### Reporte de caja

Debe seguir mostrando solo `egresos_caja`. No debe sumar `pagos_compra` directamente, para no duplicar.

#### Catálogo de categorías de caja

Agregar `reembolso_compra` a `EgresoCaja::CATEGORIAS`:

```php
'reembolso_compra' => 'Reembolso de compra',
```

Si el reembolso solo lo genera el sistema, excluirlo de `categoriasManuales()` para que no se use en el egreso manual. Si se permite manual, documentar que no debe usarse para una compra nueva.

### 7.8 Seeders y factories

- `CompraSeeder`: las compras `recibida` deben crear `pagos_compra` coherentes:
  - Si tienen `egreso_caja_id` → pago `origen=caja`.
  - Si no → pago `origen=externo` o crédito, según el caso demo.
- `KardexSeeder`: no se ve afectado por pagos.
- `PagoCompraFactory`: nueva, para tests.
- `CompraFactory`: nuevos campos con defaults.

---

## 8. Orden de implementación

### Fase 0 — Decisión y banderas

- [ ] Decidir política de transferencia bancaria: ¿caja o externo?
- [ ] Decidir política de reembolso al pagador externo.
- [ ] Decidir política de anulación si la caja original está cerrada.
- [ ] Agregar configuración temporal:
  - `config/compras.php` → `pago_externo_habilitado`, `pago_credito_habilitado`, `pago_mixto_habilitado`.
- [ ] Aprobación funcional antes de tocar BD.

**Criterio de aceptación:** documento de decisiones firmado por negocio; flags definidos.

### Fase 1 — Esquema y modelos

- [ ] Migración `add_pago_fields_to_compras_table`.
- [ ] Migración `create_pagos_compra_table`.
- [ ] Modelo `PagoCompra`.
- [ ] Relaciones en `Compra`.
- [ ] Factories y seeders mínimos.
- [ ] Backfill de datos existentes.

**Criterio de aceptación:** `php artisan migrate:fresh --seed` funciona; tests existentes siguen verdes; no hay columnas obligatorias sin default.

### Fase 2 — Servicio de pagos

- [ ] `PagoCompraService::registrar`.
- [ ] `PagoCompraService::anular`.
- [ ] `PagoCompraService::recalcular`.
- [ ] `PagoCompraService::validarPuedePagar`.
- [ ] Tests unitarios de sumas, estados y límites.

**Criterio de aceptación:** pagos parciales, totales y anulaciones recalculan bien; no se supera el total; no se paga una compra en borrador.

### Fase 3 — Recepción desacoplada

- [ ] Refactor `CompraController::recibir`.
- [ ] Validación de modalidad/pagos/vencimiento.
- [ ] Caja solo si hay pago de caja.
- [ ] Registrar pagos iniciales en la misma transacción.
- [ ] Bloquear la cabecera de la compra o usar transición atómica `UPDATE ... WHERE estado='borrador'` para evitar doble recepción concurrente.
- [ ] Mantener compatibilidad con compras existentes.

**Criterio de aceptación:** recepción con caja, externa y crédito funcionan; sin caja y con pago externo/credito no hay `error_caja`; con pago de caja sin caja sí hay `error_caja`.

### Fase 4 — Endpoints de pago posterior

- [ ] `PagoCompraController@store`.
- [ ] `PagoCompraController@anular`.
- [ ] Rutas antes del resource.
- [ ] Permisos.
- [ ] Idempotencia.

**Criterio de aceptación:** se puede pagar el saldo desde caja o fuera; no se puede sobrepagar; un reintento no duplica.

### Fase 5 — UI

- [ ] Bloque de pago en la **recepción** (modal o `compras/recibir.blade.php`), no en `compras/create`.
- [ ] Tarjeta de resumen y pagos en `compras/show`.
- [ ] Filtro/columna en `compras/index`.
- [ ] JS de suma de pagos y validaciones.
- [ ] Mensajes de error en español.
- [ ] Modo oscuro y convenciones de listado.

**Criterio de aceptación:** el usuario entiende de dónde salió el dinero; los formularios no permiten enviar combinaciones inválidas.

### Fase 6 — Anulación y reportes

- [ ] Ajustar `anularRecibida` para compensar solo caja.
- [ ] Reporte de cuentas por pagar.
- [ ] Filtros de estado de pago en compras.
- [ ] Reporte de caja sin cambios (verificar que no incluye externos).
- [ ] Reporte de compras con saldo/vencimiento.

**Criterio de aceptación:** anulación de compra externa no crea movimientos de caja; anulación de compra de caja compensa solo la parte de caja; cuentas por pagar cuadra.

### Fase 7 — Migración y compatibilidad

- [ ] Backfill de pagos históricos.
- [ ] Pruebas con datos reales de producción.
- [ ] Rollback plan.
- [ ] Documentación de usuario.

**Criterio de aceptación:** datos históricos cuadran; reportes antiguos siguen funcionando.

### Fase 8 — QA y salida

- [ ] Suite completa `composer run test`.
- [ ] Tests JS `npm run test`.
- [ ] Pruebas manuales por escenario.
- [ ] Revisión de auditoría.
- [ ] Activación de flags por ambiente.

**Criterio de aceptación:** todos los escenarios de §3 pasan; no hay regresiones en caja, Kardex, ventas ni reportes.

---

## 9. Validaciones exhaustivas

### 9.1 Recepción

| Campo / regla | Regla | Mensaje |
|---|---|---|
| `modalidad_pago` | required, in:contado,credito | "Indique si la compra es al contado o al crédito." |
| `pagos` | nullable, array | — |
| `pagos.*.monto` | required, numeric, min:0.01 | "El monto del pago debe ser mayor que cero." |
| `pagos.*.metodo_pago` | required, in catálogo | "El método de pago no es válido." |
| `pagos.*.origen_fondos` | required, in:caja,externo | "El origen de fondos no es válido." |
| `pagos.*.referencia` | required_unless:metodo_pago,efectivo, max:100 | "Indique la referencia de la operación." |
| `pagos.*.pagador` | required_if:origen_fondos,externo, max:150 | "Indique quién realizó el pago." |
| `fecha_vencimiento` | required_if saldo > 0, date, after_or_equal:today (o fecha de compra si se permiten compras históricas) | "Indique la fecha de vencimiento del saldo." |
| Suma pagos | <= total; si contado, = total (±0.01) | "La suma de los pagos no coincide con el total." |
| Caja | si algún pago es de caja, debe haber caja abierta | `error_caja` |
| Compra | estado = borrador | "La compra ya no está en borrador." |
| Productos | activos | "No se puede recibir: productos inactivos..." |
| Duplicados | una compra no se recibe dos veces | "La compra ya no está en borrador." |

### 9.2 Pago posterior

| Regla | Mensaje |
|---|---|
| Compra `recibida` | "Solo se pueden pagar compras recibidas." |
| `monto > 0` | "El monto debe ser mayor que cero." |
| `monto <= saldo` | "El pago excede el saldo pendiente (S/ X)." |
| `origen=caja` → caja abierta | "No hay caja abierta para registrar el pago." |
| `origen=externo` → `pagador` | "Indique quién realizó el pago." |
| `metodo != efectivo` → `referencia` | "Indique la referencia de la operación." |
| `fecha` no futura | "La fecha del pago no puede ser futura." |
| Idempotencia | Si llega la misma `idempotency_key`, devolver el pago existente sin duplicar. |

### 9.3 Reglas de servicio

- `total_pagado` se recalcula siempre; nunca se incrementa a ciegas.
- `total_pagado` no puede superar `total`.
- `estado_pago` se deriva, no se acepta del cliente.
- Un pago anulado no suma.
- Un reembolso no suma a `total_pagado`.
- Un reembolso no se valida contra el saldo de la compra.
- No se puede registrar un pago sobre compra `borrador` o `anulada`.
- No se puede anular un pago dos veces.
- No se puede modificar el monto de un pago; se anula y se crea otro.
- Los pagos de caja siempre tienen `caja_id` y `egreso_caja_id`.
- Los pagos externos siempre tienen ambos en NULL.
- La compra se bloquea con `lockForUpdate` antes de calcular saldo.
- Si el pago es de caja, el usuario debe tener `registrar-egresos-caja` (no basta `acceso-compras`).

### 9.4 Constraints de BD

- `CHECK (monto > 0)`.
- `CHECK (origen_fondos IN ('caja','externo'))`.
- `CHECK` de coherencia caja/egreso.
- `UNIQUE(egreso_caja_id)`.
- `CHECK (total_pagado BETWEEN 0 AND total)`.
- `CHECK (estado_pago IN (...))`.
- `UNIQUE(compra_id, idempotency_key)`.

> Los `CHECK` son la última defensa; los mensajes amigables van en el servicio/controlador.

### 9.5 Validaciones de UI

- No permitir enviar si la suma no cuadra.
- Mostrar saldo en tiempo real.
- Si origen caja, mostrar advertencia de caja abierta.
- Si origen externo, exigir pagador y referencia.
- Si crédito, exigir vencimiento.
- Deshabilitar "Registrar pago" si `estado_pago = pagado` o `compra.estado != recibida`.
- Confirmar anulación de pago con SweetAlert2.

---

## 10. Estrategia de pruebas

### 10.1 Setup

- `RefreshDatabase`.
- Crear permisos con `Permission::firstOrCreate`.
- Crear usuario con `givePermissionTo`.
- Crear caja abierta con `CajaService::abrirCaja`.
- Crear producto y proveedor.
- Congelar tiempo con `Carbon::setTestNow()` cuando se prueben vencimientos.
- No tocar redes ni Cloudinary.

Comandos:

```bash
composer run test
php artisan test --filter=CompraPago
php artisan test --filter=CompraRecepcion
npm run test
```

### 10.2 Tests unitarios del servicio

| Test | Qué valida |
|---|---|
| `test_pago_total_caja_genera_egreso_y_pagado` | Pago caja, egreso vinculado, estado pagado. |
| `test_pago_total_externo_no_genera_egreso` | Pago externo, caja/egreso NULL, estado pagado. |
| `test_credito_sin_pago_queda_pendiente` | Sin pagos, estado pendiente, vencimiento. |
| `test_pago_parcial_queda_parcial` | 40 %, estado parcial, saldo. |
| `test_pago_saldo_completa` | Segundo pago, estado pagado. |
| `test_no_permite_sobrepago` | `monto > saldo` lanza excepción. |
| `test_no_permite_pago_en_borrador` | Estado inválido. |
| `test_no_permite_pago_en_anulada` | Estado inválido. |
| `test_reembolso_no_suma_al_pagado` | `tipo=reembolso` no cambia estado. |
| `test_anulacion_pago_recalcula` | Pago anulado no suma. |
| `test_anulacion_pago_caja_compensa` | Ingreso compensatorio. |
| `test_pago_caja_sin_caja_abierta_falla` | Excepción. |

### 10.3 Tests de feature (endpoints)

| Test | Escenario |
|---|---|
| `test_recibir_contado_caja` | 200/redirect, stock+, egreso, estado pagado. |
| `test_recibir_contado_externo_sin_caja` | Sin caja, stock+, sin egreso, estado pagado. |
| `test_recibir_credito_sin_caja` | Sin caja, stock+, sin egreso, estado pendiente. |
| `test_recibir_credito_con_vencimiento_requerido` | Sin vencimiento → 422. |
| `test_recibir_contado_suma_incompleta` | 422, sin cambios. |
| `test_recibir_contado_suma_excedida` | 422, sin cambios. |
| `test_recibir_externo_sin_pagador` | 422. |
| `test_recibir_transferencia_sin_referencia` | 422. |
| `test_recibir_pago_caja_sin_caja` | `error_caja`, sin stock/egreso. |
| `test_recibir_dos_veces` | Segundo intento falla, sin duplicar. |
| `test_recibir_producto_inactivo` | Rollback total, sin pago. |
| `test_recibir_falla_egreso` | Rollback total, sin stock/pago. |
| `test_pago_posterior_caja` | Estado parcial → pagado. |
| `test_pago_posterior_externo` | Sin egreso. |
| `test_pago_posterior_sobrepago` | 422. |
| `test_pago_idempotente` | Dos POST con misma key → un pago. |
| `test_anular_pago` | Estado recalculado. |
| `test_anular_compra_caja_compensa_solo_caja` | Ingreso por la parte de caja. |
| `test_anular_compra_externa_no_toca_caja` | Sin egreso/ingreso. |
| `test_anular_compra_credito_cancela_saldo` | Sin movimiento de caja. |
| `test_caja_resumen_excluye_externos` | Suma de caja solo caja. |
| `test_reporte_compras_incluye_todos` | Totales por origen. |

### 10.4 Property tests

Con `fast-check` o PHPUnit con iteraciones:

```text
Para cualquier compra y conjunto de pagos:
  suma(pagos activos) <= total
  estado = pendiente/parcial/pagado coherente
  si origen caja → caja_id y egreso_caja_id no nulos
  si origen externo → caja_id y egreso_caja_id nulos
  total_pagado = suma(pagos tipo pago_proveedor activos)
  saldo = total - total_pagado >= 0
  caja.egresos = suma(pagos caja de la caja)
```

### 10.5 Pruebas manuales

1. Caja cerrada + compra contado externo → debe recibir.
2. Caja cerrada + compra crédito → debe recibir.
3. Caja cerrada + compra contado caja → modal caja.
4. Caja abierta + compra mixta → 1 egreso por la parte de caja.
5. Ver resumen de caja: no aparece el pago externo.
6. Ver reporte de compras: aparece el total.
7. Pagar saldo desde otra caja: se registra en la caja activa.
8. Anular compra externa: no se crea ingreso en caja.
9. Anular compra caja: ingreso por la parte de caja.
10. Reembolso: no duplica el gasto en reportes.

### 10.6 Datos de prueba sugeridos

```text
Producto A: precio_compra 10, precio_venta 20, stock 0
Compra 1: 10 unidades, total 100
Caja: abierta con 500
Pago: 100 efectivo caja
Compra 2: 5 unidades, total 50
Pago: 50 transferencia externa, referencia OP-1, pagador Dueño
Compra 3: 3 unidades, total 30
Crédito 30 días, sin pago
Compra 4: 4 unidades, total 40
Pago mixto: 20 caja + 20 externo
```

### 10.7 Errores comunes al testear (evitarlos)

| Error | Causa | Prevención |
|---|---|---|
| `error_caja` inesperado en test externo | El controlador sigue exigiendo caja incondicionalmente. | Probar primero el caso externo sin caja; el test debe fallar si aparece `error_caja`. |
| Pago duplicado | Se llama dos veces al servicio sin idempotencia. | Usar `idempotency_key` y probar el reintento. |
| `total_pagado` desincronizado | Se actualiza a mano en vez de recalcular. | Siempre `recalcular()` dentro de la transacción; test de suma. |
| Estado `pagado` con saldo | Se usa `>=` con tolerancia mal calibrada. | Comparar importes redondeados a 2 decimales; test con 999.99 vs 1000.00. |
| Pago externo con `caja_id` | El servicio asigna caja por defecto. | Test explícito `assertNull($pago->caja_id)` y `assertNull($pago->egreso_caja_id)`. |
| Pago de caja sin egreso | Se crea el pago antes del egreso o falla la transacción. | Crear egreso primero y payment después, dentro de la misma transacción. |
| Caja de test cerrada | El helper abre caja pero otro test la cierra. | `RefreshDatabase` + abrir caja en cada test; no compartir estado. |
| Fechas de vencimiento inestables | Se usan fechas literales. | `Carbon::setTestNow()` y fechas relativas. |
| Diferencias por zona horaria | Se usa `date()` crudo. | Usar `now()`/Carbon de la app (`America/Lima`). |
| `CHECK` no aplicado en SQLite | Se confía solo en la BD. | Validar también en el servicio y probar el mensaje. |
| Tests de redirect sin sesión | No se asserta `error_caja`. | `assertSessionHas('error_caja')` y `assertDatabaseCount` sin cambios. |
| Números de correlativo frágiles | Se asume `CMP-0001` en cada test. | Limpiar tablas con `RefreshDatabase`; no comparar IDs absolutos. |
| Cloudinary en tests | Se sube una foto real. | Mockear `Cloudinary` como en `ProductoCloudinaryTest`. |
| Permisos faltantes | El usuario no tiene `acceso-compras`. | Crear permisos con `Permission::firstOrCreate` y asignarlos. |
| Transacciones anidadas | El servicio abre transacción dentro de otra. | Usar `registrarDentroDeTransaccion()` o testear el servicio aislado. |

### 10.8 Orden recomendado para ejecutar la suite

```bash
# 1. Migraciones y datos base
php artisan migrate:fresh --seed

# 2. Tests del servicio de pagos (rápidos, sin HTTP)
php artisan test --filter=PagoCompraServiceTest

# 3. Tests de recepción
php artisan test --filter=CompraRecepcionPagoTest

# 4. Tests de pago posterior y anulación
php artisan test --filter=CompraPagoParcialTest
php artisan test --filter=CompraAnulacionPagoTest

# 5. Regresión completa
composer run test
npm run test
```

---

## 11. Migración de datos existentes

### 11.1 Compras recibidas

Para cada compra `recibida`:

- Si `egreso_caja_id` no es NULL:
  - Crear `pago_compra` con `origen=caja`, `caja_id`, `egreso_caja_id`, `monto=total`, `metodo_pago='efectivo'`, `fecha=fecha_recepcion`.
  - `total_pagado=total`, `estado_pago='pagado'`.
- Si `egreso_caja_id` es NULL (datos demo o compras antiguas sin caja):
  - Decidir: `origen=externo` con `metodo_pago='otro'`, `pagador='Migración'`, o dejar sin pago y `estado_pago='pendiente'`.
  - Recomendación: marcar `externo` y documentar, para no inventar un egreso de caja que nunca existió.

### 11.2 Compras borrador y anuladas

- `total_pagado=0`, `estado_pago='pendiente'`.
- No crear pagos.

### 11.3 Compatibilidad de columnas

- Mantener `compras.caja_id` y `compras.egreso_caja_id` al menos una versión.
- Nuevo código lee `pagos_compra`; los reportes históricos pueden seguir usando las columnas viejas.
- Si se dejan de escribir, documentar que son legacy.

### 11.4 Script de verificación

```sql
-- Compras recibidas sin pago registrado
SELECT c.id, c.correlativo, c.total, c.total_pagado
FROM compras c
WHERE c.estado = 'recibida'
  AND c.total_pagado = 0
  AND NOT EXISTS (SELECT 1 FROM pagos_compra p WHERE p.compra_id = c.id);

-- Pagos de caja sin egreso
SELECT p.id, p.compra_id, p.monto
FROM pagos_compra p
WHERE p.origen_fondos = 'caja'
  AND (p.caja_id IS NULL OR p.egreso_caja_id IS NULL);

-- Pagos externos con egreso
SELECT p.id, p.compra_id
FROM pagos_compra p
WHERE p.origen_fondos = 'externo'
  AND (p.caja_id IS NOT NULL OR p.egreso_caja_id IS NOT NULL);

-- Total pagado inconsistente
SELECT c.id, c.total, c.total_pagado, SUM(p.monto) AS suma
FROM compras c
LEFT JOIN pagos_compra p
  ON p.compra_id = c.id
 AND p.tipo = 'pago_proveedor'
 AND p.anulado_at IS NULL
GROUP BY c.id
HAVING ABS(c.total_pagado - COALESCE(SUM(p.monto), 0)) > 0.01;
```

---

## 12. Compatibilidad y rollout

### 12.1 Feature flags

```php
// config/compras.php
return [
    'pago_externo_habilitado' => env('COMPRAS_PAGO_EXTERNO', false),
    'pago_credito_habilitado' => env('COMPRAS_PAGO_CREDITO', false),
    'pago_mixto_habilitado' => env('COMPRAS_PAGO_MIXTO', false),
];
```

- Despliegue 1: migraciones + modelos + servicio, flags en false. No cambia comportamiento.
- Despliegue 2: activar `pago_externo` en staging, probar.
- Despliegue 3: activar `pago_credito`.
- Despliegue 4: activar `pago_mixto`.
- Despliegue 5: retirar columnas legacy (si se decide).

### 12.2 Rollback

- Si falla, desactivar flags y volver al comportamiento anterior (caja obligatoria).
- Las tablas nuevas no rompen el flujo viejo.
- No borrar datos de `pagos_compra` en rollback.

### 12.3 Monitoreo

- Log de recepciones con `origen_fondos`.
- Log de pagos con `compra_id`, `monto`, `origen`, `caja_id`.
- Alerta si `total_pagado != suma(pagos)`.
- Alerta si hay pago caja sin egreso.

---

## 13. Riesgos y decisiones pendientes

| # | Riesgo / decisión | Impacto | Recomendación |
|---|---|---|---|
| 1 | Transferencia bancaria: ¿caja o externo? | Reportes de caja distintos. | Definir política única. |
| 2 | Reembolso al dueño: ¿suma al gasto? | Doble conteo. | Usar `tipo=reembolso` y categoría separada. |
| 3 | Caja original cerrada al anular | No se puede compensar en la misma sesión. | Política: caja activa o nota de crédito. |
| 4 | Multi-caja | Un pago puede ser de otra caja. | `pagos_compra.caja_id` por pago. |
| 5 | Crédito en otra moneda | No hay multimoneda. | Mantener PEN; documentar. |
| 6 | IGV / detracción | No modelado. | Fuera de alcance; no mezclar con total. |
| 7 | Nota de crédito del proveedor | No modelada. | Fase posterior: `notas_credito_compra`. |
| 8 | Pago adelantado antes de recibir | No permitido hoy. | Fase posterior: anticipos. |
| 9 | Permisos de pago desde caja | `acceso-compras` no implica `acceso-caja`. | Exigir `registrar-egresos-caja` para pagos de caja. |
| 10 | Idempotencia | Reintentos duplican pagos. | `idempotency_key` único por compra. |
| 11 | Concurrencia en recepción | Doble recepción. | Lock de compra o transición atómica. |
| 12 | Datos demo sin egreso | Backfill ambiguo. | Marcar `externo` y documentar. |

---

## 14. Anexos

### A. Endpoints propuestos

| Método | URI | Nombre | Permiso |
|---|---|---|---|
| POST | `/compras/{compra}/recibir` | `compras.recibir` | `acceso-compras` (+ `registrar-egresos-caja` si paga caja) |
| POST | `/compras/{compra}/pagos` | `compras.pagos.store` | `acceso-compras` (+ caja) |
| DELETE | `/compras/{compra}/pagos/{pago}` | `compras.pagos.anular` | `acceso-compras` (+ caja) |
| GET | `/reportes/cuentas-por-pagar` | `reportes.cuentasPorPagar` | `acceso-auditoria` |

### B. Ejemplo de request de recepción con pago mixto

```json
{
  "modalidad_pago": "contado",
  "pagos": [
    {
      "monto": 400.00,
      "metodo_pago": "efectivo",
      "origen_fondos": "caja"
    },
    {
      "monto": 600.00,
      "metodo_pago": "transferencia",
      "origen_fondos": "externo",
      "referencia": "OP-2026-00123",
      "pagador": "Dueño"
    }
  ]
}
```

Resultado:

```text
compras.total = 1000
compras.total_pagado = 1000
compras.estado_pago = pagado

pagos_compra:
  400 | efectivo | caja    | caja_id=1 | egreso_caja_id=10
  600 | transferencia | externo | caja_id=NULL | egreso_caja_id=NULL

egresos_caja:
  400 | compra_abastecimiento | efectivo
```

### C. Ejemplo de request de crédito

```json
{
  "modalidad_pago": "credito",
  "fecha_vencimiento": "2026-12-19",
  "pagos": []
}
```

Resultado:

```text
compras.total = 1000
compras.total_pagado = 0
compras.estado_pago = pendiente
compras.fecha_vencimiento = 2026-12-19

pagos_compra: (sin filas)
egresos_caja: (sin filas)
cuentas_por_pagar: 1000
```

### D. Checklist de aceptación funcional

- [ ] Puedo recibir una compra con caja cerrada si el pago es externo.
- [ ] Puedo recibir una compra con caja cerrada si es a crédito.
- [ ] No puedo recibir una compra con pago de caja si no hay caja abierta.
- [ ] El pago externo no aparece en el reporte de caja.
- [ ] El pago de caja sí aparece en el reporte de caja.
- [ ] El reporte de compras incluye todos los orígenes.
- [ ] Puedo pagar el saldo después, desde caja o fuera.
- [ ] No puedo sobrepagar.
- [ ] No puedo pagar una compra en borrador o anulada.
- [ ] Un reintento no duplica el pago.
- [ ] La anulación compensa solo la parte de caja.
- [ ] La anulación de una compra externa no toca caja.
- [ ] La anulación de una compra a crédito cancela el saldo.
- [ ] Los datos históricos siguen cuadrando.
- [ ] Los tests existentes de compras, Kardex y caja siguen verdes.

### E. Checklist de archivos a tocar

```text
database/migrations/
  add_pago_fields_to_compras_table.php
  create_pagos_compra_table.php

app/Models/
  Compra.php
  PagoCompra.php

app/Services/
  PagoCompraService.php
  CajaService.php            (sin cambios funcionales, revisar)
  Reportes/ReporteComprasService.php
  Reportes/ReporteCuentasPorPagarService.php (nuevo)

app/Providers/
  AuditServiceProvider.php   (agregar PagoCompra si se audita como entidad)

app/Http/Controllers/
  CompraController.php
  PagoCompraController.php   (nuevo)

app/Http/Requests/ (opcional, recomendado)
  RecibirCompraRequest.php
  RegistrarPagoCompraRequest.php

routes/web.php

resources/views/compras/
  show.blade.php             (recepción con pago + tarjeta de pagos)
  recibir.blade.php          (opcional, si se separa la recepción)
  index.blade.php
  create.blade.php           (sin bloque de pago; solo borrador)
  edit.blade.php             (sin bloque de pago)

resources/js/compras/
  create.js
  edit.js
  recibir.js                 (nuevo, bloque de pago)
  pagos.js                   (nuevo, pago posterior/anulación)

database/factories/
  PagoCompraFactory.php
  CompraFactory.php

database/seeders/
  CompraSeeder.php
  PagoCompraSeeder.php      (nuevo)

tests/Feature/
  CompraRecepcionPagoTest.php
  CompraPagoExternoTest.php
  CompraCreditoTest.php
  CompraPagoParcialTest.php
  CompraAnulacionPagoTest.php
  CajaPagoCompraTest.php

tests/js/
  compras-pagos.property.test.js (si se agrega lógica JS)
```

### F. Orden recomendado de lectura antes de codificar

1. Este documento.
2. `docs/flujo-productos-compras-inventario-ventas.md` (flujo actual completo).
3. `app/Http/Controllers/CompraController.php`.
4. `app/Services/CajaService.php`.
5. `app/Services/KardexService.php`.
6. `tests/Feature/CompraRecepcionTest.php` y `CompraRecibirTest.php`.

---

**Fin del documento de diseño.** La implementación no debe comenzar hasta cerrar las decisiones de §3.1, §3.2 y §13 (transferencia, reembolso y anulación con caja cerrada), porque cambian el modelo de datos y los tests.
