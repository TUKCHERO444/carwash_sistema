# Análisis del botón «Añadir Facturación»

**Módulos afectados:** ventas, lavados y cambio de aceite
**Fecha:** 2026-11-06
**Estado:** **implementado el 2026-11-06 con la Opción A** (UI y JS retirados; tope backend `×1.18` conservado por compatibilidad histórica). Este documento queda como registro del análisis previo y de lo ejecutado.
**Objetivo:** documentar qué hacía el botón, cómo estaba diseñado, cómo se integraba en el flujo natural de cada formulario y en el backend, y qué implicaba eliminarlo.

---

## 1. Resumen ejecutivo

> **Resolución:** se aplicó la **Opción A**. Hoy el botón ya no existe en ninguna vista, la lógica JS fue retirada y el tope `FACTOR_MAXIMO = 1.18` se conserva solo por compatibilidad con tickets históricos. Ver §14.

El botón «Añadir Facturación» **no emitía comprobantes ni factura fiscalmente**. Era únicamente un recargo del **18 %** aplicado en el navegador sobre el total del formulario, con la intención de representar el IGV peruano:

- Vive solo en **3 vistas**: `ventas/create`, `lavados/confirmar` y `cambio-aceite/confirmar`.
- Su lógica está duplicada en **3 archivos JS** y su efecto se reaplica a mano en **10 puntos** de lavados/cambio de aceite (`_aplicarIgvSiActivo()`), porque la función compartida `recalcularTotales()` no conoce la facturación.
- **No se persiste ninguna bandera**: no hay columna `facturacion`, no se guarda RUC, razón social, tipo de comprobante ni desglose de IGV. El único rastro es que `total` queda un 18 % por encima de `precio`/`subtotal`.
- En `ventas/create` existe un `<input type="hidden" name="facturacion">` que **nadie valida ni guarda**: es un payload muerto.
- El backend **tolera** ese recargo con `TotalesService::FACTOR_MAXIMO = 1.18`, pero solo lo valida en **ventas** y en **cambio de aceite** (`update` y `procesarConfirmacion`). **Lavados no tiene tope**: acepta cualquier `total > 0`.
- Reportes, dashboard y caja suman `total`, por lo que el recargo ya está mezclado con los ingresos históricos sin distinguirse del IGV.

**Conclusión:** eliminarlo es de bajo riesgo funcional (ningún dato lo lee, ninguna ruta lo exige, ningún test verifica el 18 %), pero **no es "borrar un botón"**: hay que retirar lógica de cálculo imbricada en los tres módulos, ajustar textos/mensajes y decidir qué hacer con el tope backend `×1.18`. La recomendación es la **Opción A** (§10): quitar UI + JS + reaplicaciones y **conservar** `FACTOR_MAXIMO = 1.18` por compatibilidad con tickets históricos, actualizando los textos que hoy hablan de "facturación".

---

## 2. Qué hace hoy exactamente

### 2.1 Comportamiento del botón

Es un `<button type="button">` que alterna dos estados:

| Estado | `data-facturacion` | Texto | Color | Efecto en `#total` |
|---|---|---|---|---|
| Inactivo | `"off"` | «Añadir Facturación» | índigo (`bg-indigo-600`) | `total` = base recalculada |
| Activo | `"on"` | «Remover Facturación» | naranja (`bg-orange-500`) | `total` = base × 1.18 |

Al activarse:

1. Lee el valor actual de `#total` (que ya contempla descuento porcentual o manual).
2. Lo guarda en `totalInput.dataset.baseTotal`.
3. Multiplica por `1.18` y escribe el resultado en `#total` (input que suele ser de solo lectura).
4. Cambia clases y texto.
5. En ventas, sincroniza el hidden `#facturacion` a `"1"`/`"0"`.
6. Dispara `new Event('input', { bubbles: true })` para que se revaliden el método de pago mixto y los totales.

Al desactivarse, restaura `dataset.baseTotal` (no vuelve a calcular desde las líneas). Es decir: **el recargo no se recalcula, se "deshace" con el valor memorizado**.

### 2.2 Lo que NO hace

- **No genera comprobante electrónico** ni valida RUC/DNI del comprador.
- **No desglosa IGV** (no hay "op. gravada / IGV / total").
- **No muestra el recargo en el ticket** como tal (ver §6.4).
- **No marca la venta/ticket como facturado** en base de datos.
- **No se conserva al recargar** en lavados ni cambio de aceite: al volver con errores de validación, el botón aparece "off" aunque el `total` guardado en BD incluya el 18 % (ver §8).
- **No tiene accesibilidad**: no usa `aria-pressed` ni anuncia el cambio de estado.

---

## 3. Mapa de código: dónde vive

### 3.1 Vistas (3)

| Archivo | Líneas aprox. | Qué contiene |
|---|---|---|
| `resources/views/ventas/create.blade.php` | 34 | `<input type="hidden" name="facturacion" id="facturacion" value="{{ old('facturacion','0') }}">` |
| `resources/views/ventas/create.blade.php` | 221-231 | Botón con `onclick="toggleFacturacion(this)"`, `data-facturacion="off"`, `<span class="facturacion-texto">` |
| `resources/views/ventas/create.blade.php` | 245, 248 | `window.oldTotal = @json(old('total'))` y `@vite('resources/js/ventas/create.js')` |
| `resources/views/lavados/confirmar.blade.php` | 230-233 | Botón (mismo markup, una sola línea) dentro de `.flex.flex-wrap` de acciones |
| `resources/views/cambio-aceite/confirmar.blade.php` | 294-304 | Botón (markup multilínea) dentro de las acciones |
| `resources/views/lavados/confirmar.blade.php` | 50 | `form-lavado` → `lavados.procesarConfirmacion` |
| `resources/views/cambio-aceite/confirmar.blade.php` | 50, 340 | `form-cambio-aceite` → `cambio-aceite.procesarConfirmacion`; `window._confirmarUpdateUrl` → `actualizarTicket` |

No existe el botón en `ventas/edit` (la venta no tiene edición), ni en `lavados/create|edit`, ni en `cambio-aceite/create|edit`. Solo aparece en la **creación de venta** y en los **paneles de confirmación** de lavado y cambio de aceite.

### 3.2 JavaScript (5 archivos)

| Archivo | Líneas | Rol |
|---|---|---|
| `resources/js/ventas/create.js` | 253-258 | `recalcularTotales()` reaplica ×1.18 si el botón está `on` |
| | 289-293 | Tope del descuento manual: `subtotal × 1.18` si hay facturación |
| | 338-341 | `hayFacturacion` evita restaurar el total base en método mixto |
| | 363-365 | Revalidación al editar `#total` con descuento manual |
| | 409-441 | `window.toggleFacturacion()` (activar/desactivar + hidden) |
| | 454-464 | Restauración del estado desde `old('facturacion')` |
| `resources/js/lavados/confirmar.js` | 229-256 | `window.toggleFacturacion()` |
| | 258-266 | `window._aplicarIgvSiActivo()` |
| | 87, 99, 183, 205, 222 | Llamadas a `_aplicarIgvSiActivo()` tras recalcular |
| `resources/js/cambio-aceite/confirmar.js` | 279-306 | `window.toggleFacturacion()` |
| | 308-316 | `window._aplicarIgvSiActivo()` |
| | 107, 120, 156, 255, 272 | Llamadas a `_aplicarIgvSiActivo()` |
| `resources/js/lavados/shared.js` | 288-289, 309-310 | Tope del descuento manual consultando `[data-facturacion="on"]` |
| `resources/js/cambio-aceite/shared.js` | 339-340, 360-361 | Misma lógica en el módulo de cambio de aceite |

### 3.3 Backend y documentación

| Archivo | Líneas | Rol |
|---|---|---|
| `app/Services/TotalesService.php` | 17-19, 22-26, 64-74 | Docblock, constante `FACTOR_MAXIMO = 1.18`, `validarCabecera()` y su mensaje |
| `app/Http/Controllers/VentaController.php` | 122, 126 | Comentario y llamada a `validarCabecera()` en `store` |
| `app/Http/Controllers/CambioAceiteController.php` | 305-310, 606-611 | `validarCabecera()` en `update` y `procesarConfirmacion` |
| `app/Http/Controllers/CambioAceiteController.php` | 783-792 | `actualizarTicket` fuerza `total = precio` (pierde el recargo) |
| `app/Http/Controllers/LavadoController.php` | 153-154, 364-365 | Solo `total > 0`: **sin** tope 1.18 |
| `tests/Feature/CoherenciaTotalesTest.php` | 110-121, 189 y ss. | Tests del tope ("sobre el tope de facturación") |
| `docs/fix-descuento-manual-precio-max.md` | 51-110 | Documenta el límite `subtotal × 1.18` |
| `docs/fix-descuento-manual-valores-invalidos.md` | 50-56 | Mismo límite con facturación |
| `docs/patron-validacion-formularios.md` | 176 | Ejemplo del límite con `btnFact` |
| `docs/resumen-sistema-procesos-negocio.md` | 64, 93 | Menciona "tope facturación" |

---

## 4. Diseño de UI

El markup es prácticamente idéntico en las tres vistas:

```blade
<button
    type="button"
    onclick="toggleFacturacion(this)"
    data-facturacion="off"
    class="inline-flex items-center gap-2 px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition-colors"
>
    <svg class="w-4 h-4 shrink-0" ...>...</svg>
    <span class="facturacion-texto">Añadir Facturación</span>
</button>
```

Características de diseño:

- **Jerarquía visual**: se coloca junto al botón principal de la acción (verde/azul), pero con color índigo, lo que lo hace destacar como acción secundaria "especial".
- **Estado activo**: pasa a naranja (`bg-orange-500`) y el texto cambia a «Remover Facturación». No hay icono alternativo ni check.
- **Sin confirmación**: un clic aplica el 18 % de inmediato; otro lo quita.
- **Sin feedback del monto**: no muestra "+ S/ X (IGV 18 %)" ni el subtotal desglosado; solo cambia el número del total.
- **Sin bloqueo**: aunque no haya ítems en el detalle, el botón está habilitado; si `#total` es 0, multiplica 0 y no pasa nada visible.
- **Dependencia total de JS**: `onclick` inline llama a `window.toggleFacturacion`, definida en el módulo Vite correspondiente. Si el módulo no carga (build roto, `@vite` faltante), el botón no hace nada.

---

## 5. Lógica de cálculo

### 5.1 Ventas (`resources/js/ventas/create.js`)

`toggleFacturacion` (409-441):

```js
window.toggleFacturacion = function (btn) {
    const totalInput = document.getElementById('total');
    if (!totalInput) return;

    const activa = btn.dataset.facturacion === 'on';

    if (!activa) {
        const baseTotal = parseFloat(totalInput.value) || 0;
        totalInput.dataset.baseTotal = baseTotal.toFixed(2);
        totalInput.value = (baseTotal * 1.18).toFixed(2);
        btn.dataset.facturacion = 'on';
        // ... cambia clases y texto ...
    } else {
        const baseTotal = parseFloat(totalInput.dataset.baseTotal) || 0;
        totalInput.value = baseTotal.toFixed(2);
        btn.dataset.facturacion = 'off';
        // ... restaura clases y texto ...
    }

    const hiddenFacturacion = document.getElementById('facturacion');
    if (hiddenFacturacion) {
        hiddenFacturacion.value = btn.dataset.facturacion === 'on' ? '1' : '0';
    }

    totalInput.dispatchEvent(new Event('input', { bubbles: true }));
};
```

Además, `recalcularTotales()` (241-261) **ya incluye** el IGV:

```js
inputTotal.value = usarPorcentaje
    ? (subtotal * (1 - pct / 100)).toFixed(2)
    : subtotal.toFixed(2);

const btnFact = document.querySelector('[data-facturacion="on"]');
if (btnFact) {
    const baseTotal = parseFloat(inputTotal.value) || 0;
    inputTotal.dataset.baseTotal = baseTotal.toFixed(2);
    inputTotal.value = (baseTotal * 1.18).toFixed(2);
}
```

Por eso, agregar/quitar productos o cambiar el descuento porcentual **mantiene** el recargo automáticamente. Es el módulo mejor integrado de los tres.

Restauración al volver con errores (454-470):

1. Si `old('facturacion') === '1'`, marca el botón como `on` (sin volver a multiplicar).
2. `recalcularTotales()` recalcula desde las líneas y aplica ×1.18.
3. Si existe `window.oldTotal`, lo sobrescribe con el total que el usuario había enviado.

Resultado: el total mostrado coincide con el enviado, pero `dataset.baseTotal` queda apuntando al recálculo actual, no al base original (ver §8.2).

### 5.2 Lavados y cambio de aceite (`confirmar.js`)

`toggleFacturacion` es idéntico, salvo que **no** actualiza ningún hidden (no existe `#facturacion`).

La diferencia clave es que `recalcularTotales()` de `shared.js` **no conoce la facturación**: solo aplica precio y descuento porcentual. Para no perder el recargo cada vez que se recalcula, se añadió una segunda función:

```js
window._aplicarIgvSiActivo = function () {
    const btn = document.querySelector('[data-facturacion="on"]');
    if (!btn) return;
    const totalInput = document.getElementById('total');
    if (!totalInput) return;
    const baseTotal = parseFloat(totalInput.value) || 0;
    totalInput.dataset.baseTotal = baseTotal.toFixed(2);
    totalInput.value = (baseTotal * 1.18).toFixed(2);
};
```

Se invoca **manualmente** después de cada recálculo:

| Módulo | Puntos de llamada |
|---|---|
| `lavados/confirmar.js` | agregar servicio (87), eliminar ítem (99), cambiar tipo de vehículo / precio (183), cambio de descuento (205), método de pago (222) |
| `cambio-aceite/confirmar.js` | agregar producto (107), eliminar ítem (120), cambiar cantidad (156), descuento (255), método de pago (272) |

Este patrón es frágil: **cualquier nuevo recálculo que se agregue en el futuro y no llame a `_aplicarIgvSiActivo()` hará desaparecer el recargo silenciosamente.**

### 5.3 Interacción con los descuentos

- **Descuento porcentual**: se aplica primero (`subtotal × (1 − pct)`), y sobre ese resultado se aplica el 18 %. Es decir, el IGV se cobra sobre el precio ya descontado.
- **Descuento manual** (total editable): el límite superior es `precio/subtotal × 1.18` si el botón está activo, o `precio/subtotal` si no. Se implementa en `ventas/create.js` (289-293, 363-365) y en `lavados/shared.js` (288-289, 309-310) / `cambio-aceite/shared.js` (339-340, 360-361). Si el usuario escribe un valor mayor, se recorta al límite y se muestra un SweetAlert.
- **Combinación**: si el usuario activa facturación, luego edita manualmente el total y después la desactiva, se restaura `dataset.baseTotal` y **se pierde el valor manual**. Si vuelve a activar, se aplica el 18 % sobre el base, no sobre el valor manual.
- **Método de pago mixto**: el total con IGV es el que deben sumar las líneas de pago. Si el usuario reparte montos y **después** activa facturación, la suma deja de cuadrar y `validarMixto()` muestra el error; debe reingresar los montos.

---

## 6. Estado actual del backend

### 6.1 Lo que el servidor valida

| Acción | Reglas sobre el total | ¿Aplica tope ×1.18? |
|---|---|---|
| `VentaController::store` | `total` requerido, `gt:0`; `subtotal` debe igualar la suma de líneas; `validarCabecera(total, suma)` | **Sí** |
| `CambioAceiteController::update` | `precio` iguala la suma; `validarCabecera(total, suma)` | **Sí** |
| `CambioAceiteController::procesarConfirmacion` | Igual que `update` | **Sí** |
| `CambioAceiteController::actualizarTicket` | No valida `precio`/`total`; **sobrescribe `total = precio`** | No (y borra el recargo) |
| `LavadoController::store` | `total` `gt:0` (el total se fija a `precio` en servidor, línea 305) | **No** |
| `LavadoController::update` | `total` `gt:0`, guarda el valor recibido | **No** |
| `LavadoController::procesarConfirmacion` | `total` `gt:0`, guarda el valor recibido | **No** |

`validarCabecera()` (TotalesService) acepta `0 < total ≤ round(suma × 1.18, 2) + 0.01` y rechaza con:

> «El total no coincide con el detalle (máximo permitido con facturación: S/ …).»

Ese mensaje **nombra la facturación**, por lo que si se elimina el botón hay que decidir si se mantiene el texto (raro para el usuario) o se cambia por uno genérico.

### 6.2 El hidden `facturacion`: payload muerto

```blade
<input type="hidden" name="facturacion" id="facturacion" value="{{ old('facturacion', '0') }}">
```

- Se envía en el POST de `ventas.store`.
- `VentaController::store` usa `$request->validate([...])` con una lista blanca: `facturacion` **no está** y se descarta.
- No existe columna `facturacion` en `ventas` ni en ninguna migración.
- Su única utilidad real es **restaurar el estado visual del botón** tras un error de validación (`old('facturacion')`).

### 6.3 Datos, reportes, dashboard y caja

No hay bandera ni desglose: el recargo vive **dentro de `total`**.

- `ReporteController` exporta/lista `total` en ventas (148), lavados (202), cambios (259) e historial (656).
- `DashboardService` suma `SUM(total)` para ventas, lavados y cambios (54-58, 101-118, 267-271).
- `CajaService::calcularTotales()` suma `Venta::sum('total')`, `CambioAceite::sum('total')` y `Lavado::sum('total')` (214-226).

Consecuencia: **el 18 % se cuenta como ingreso de caja y de reportes, sin separar IGV ni identificarlo**. Quitar el botón no reescribe esos importes históricos; solo evita nuevos recargos.

Verificación sobre la base local actual (`database/database.sqlite`, datos de seed):

```
ventas               total=60  con_total_mayor_al_base=0
lavados              total=50  con_total_mayor_al_base=0
cambios de aceite    total=40  con_total_mayor_al_base=0
```

No hay registros históricos con recargo en este entorno, así que **hoy** bajar el tope a 1.0 no rompería datos locales. En producción habría que repetir la consulta (§12) antes de decidir.

### 6.4 Tickets

| Ticket | Comportamiento con `total > base` |
|---|---|
| `resources/views/ventas/ticket.blade.php` (85-93) | `@if($venta->total != $venta->subtotal)` → imprime una fila **«Descuento: - S/ -18.00»** (signo negativo doble, sin sentido) y luego el total |
| `resources/views/lavados/ticket.blade.php` (415-433) | `@if($lavado->total < $lavado->precio)` es falso → no muestra descuento; imprime «Total: S/ (con IGV)» sin etiqueta |
| `resources/views/cambio-aceite/ticket.blade.php` (360-378) | Igual: sin fila de descuento, total con IGV sin etiqueta |

Es decir, el recargo **nunca se presenta como IGV** en el comprobante; en ventas además produce una línea de descuento negativa confusa.

---

## 7. Flujo natural del formulario, paso a paso

### 7.1 Venta (`ventas/create`)

1. El usuario busca productos y los agrega a la tabla.
2. `recalcularTotales()` actualiza `#subtotal`, `#total` y los hidden de líneas.
3. Opcionalmente aplica descuento porcentual o manual (el total se vuelve editable).
4. Si pulsa «Añadir Facturación»:
   - `#total` pasa a `base × 1.18` y el hidden `facturacion` a `"1"`.
   - Cualquier recálculo posterior (agregar producto, cambiar %) **reasigna** `dataset.baseTotal` y vuelve a aplicar el 18 % sobre el nuevo subtotal, así que el recargo se mantiene coherente.
5. Selecciona método de pago; si es mixto, reparte montos que deben sumar el total **con IGV**.
6. Envía. `VentaController::store`:
   - recalcula líneas y exige `subtotal == suma`;
   - acepta `total ≤ suma × 1.18`;
   - **ignora** `facturacion`;
   - guarda `total` con el recargo incluido y registra los pagos por ese importe.
7. Redirige al ticket, que muestra el total con IGV (y, si hubo recargo, la fila de "descuento" negativa descrita en §6.4).
8. Si hay error de validación, `old('facturacion')` restaura el botón en naranja y `old('total')` restaura el importe.

**Impacto de quitarlo:** el paso 4 desaparece; el flujo queda lineal (subtotal → descuento → método de pago → guardar). No hay ningún paso posterior que dependa del estado del botón.

### 7.2 Lavado (`lavados/confirmar`)

1. El ticket pendiente llega con `precio` y `total` calculados en servidor al crearlo (`store` fija `total = precio`, línea 305). **No hay botón en `create`.**
2. Al abrir `confirmar`, el JS **no recalcula en carga** (comentario explícito en `confirmar.js` 227) para preservar los importes guardados.
3. El usuario puede agregar/quitar servicios, cambiar tipo de vehículo, aplicar descuento porcentual o manual, cambiar método de pago. Cada recálculo llama a `_aplicarIgvSiActivo()` si el botón está activo.
4. «Añadir Facturación» multiplica el total en pantalla por 1.18. **No hay hidden que recuerde el estado.**
5. «Confirmar Lavado» envía el formulario a `procesarConfirmacion`, que solo exige `total > 0` y guarda el importe recibido (con IGV). «Actualizar Lavado» hace lo mismo vía `update` (PUT), también sin tope.
6. Si el usuario recarga o vuelve con errores, el botón aparece **off** aunque `total` en pantalla/BD incluya el recargo. Cualquier recálculo posterior lo **revierte silenciosamente** al precio base (o lo vuelve a inflar si el usuario reactiva el botón).

**Impacto de quitarlo:** el flujo de confirmación queda más predecible: el total siempre es `precio − descuentos`. Desaparece la reaplicación manual y el riesgo de perder el recargo al recargar. No hay hidden ni validación backend que retirar.

### 7.3 Cambio de aceite (`cambio-aceite/confirmar`)

1. El ticket pendiente llega con `precio` y `total` (en `store`, `total` = suma de líneas; sin botón en `create`).
2. Misma mecánica que lavados en `confirmar`: recálculos + `_aplicarIgvSiActivo()`.
3. «Añadir Facturación» aplica el 18 % en pantalla.
4. «Confirmar cambio de aceite» → `procesarConfirmacion`: valida `precio == suma`, `total ≤ suma × 1.18` y guarda el total con IGV.
5. «Actualizar ticket» → `actualizarTicket`: **no valida total** y **fuerza `total = precio`** (línea 788). Es decir, el recargo se pierde al usar esta acción, sin aviso.
6. Igual que lavados, el estado del botón no se restaura al recargar.

**Impacto de quitarlo:** el flujo de confirmación queda alineado con el de lavados y desaparece el caso en que "Actualizar ticket" revierte el recargo. El tope backend 1.18 puede mantenerse sin afectar al usuario (nunca se alcanzará desde la UI).

---

## 8. Casos límite y defectos latentes (estado actual)

| # | Caso | Comportamiento actual | Riesgo |
|---|---|---|---|
| 8.1 | Recargar `lavados/confirmar` o `cambio-aceite/confirmar` con `total` ya recargado | El botón vuelve a "off"; el total en pantalla conserva el 18 % hasta el próximo recálculo | El recargo es "invisible"; al tocar cualquier cantidad/descuento se pierde |
| 8.2 | Error de validación en ventas con facturación + descuento manual | Se restaura `old('total')` (correcto), pero `dataset.baseTotal` queda con el recálculo actual; al desactivar el botón el total puede saltar a un valor distinto del que había antes de facturar | Descuadre visual y posible envío de un total no deseado |
| 8.3 | Descuento manual activo + facturación | El límite superior pasa a `base × 1.18`; el usuario puede escribir un total que ya no corresponde a "base − descuento" | Importes arbitrarios dentro del tope; el ticket no explica el recargo |
| 8.4 | Cambio de aceite → «Actualizar ticket» | `total` se resetea a `precio` | Pérdida silenciosa del recargo |
| 8.5 | Lavados: POST manipulado | `total` solo exige `> 0`; no hay tope ×1.18 | Se puede guardar cualquier total (debilidad preexistente, no introducida por el botón) |
| 8.6 | Método mixto ya repartido + activar facturación | `validarMixto()` falla porque los montos ya no suman el nuevo total | Fricción de UX; obliga a reingresar montos |
| 8.7 | Ticket de venta con recargo | Muestra "Descuento: - S/ -X" | Comprobante confuso para el cliente |
| 8.8 | Accesibilidad | Sin `aria-pressed`, sin foco/estado anunciado | Uso con lector de pantalla deficiente |
| 8.9 | Fallo de carga del módulo JS | El `onclick` no existe y el botón no responde | Se percibe como botón roto |

Ninguno de estos defectos se corrige eliminando el botón, pero **la mayoría desaparece** porque dejan de existir estado oculto, recargo y reaplicaciones.

---

## 9. Impacto de eliminar el botón

### 9.1 Vistas

- `ventas/create.blade.php`: borrar el `<button>` (221-231) y el hidden `#facturacion` (34). Revisar que no queden referencias a `window.oldTotal`/`facturacion` en el bloque de datos iniciales (245).
- `lavados/confirmar.blade.php`: borrar el botón (230-233). No hay más cambios en Blade.
- `cambio-aceite/confirmar.blade.php`: borrar el botón (294-304). No hay más cambios en Blade.

### 9.2 JavaScript

| Archivo | Qué retirar |
|---|---|
| `ventas/create.js` | `window.toggleFacturacion` (409-441), restauración (454-464), bloque IGV dentro de `recalcularTotales()` (253-258), límites `×1.18` (289-293, 363-365), `hayFacturacion` (338-341) |
| `lavados/confirmar.js` | `toggleFacturacion` (229-256), `_aplicarIgvSiActivo` (258-266) y sus 5 llamadas (87, 99, 183, 205, 222) |
| `cambio-aceite/confirmar.js` | `toggleFacturacion` (279-306), `_aplicarIgvSiActivo` (308-316) y sus 5 llamadas (107, 120, 156, 255, 272) |
| `lavados/shared.js` | Consulta a `[data-facturacion="on"]` y ternario `btnFact ? subtotal * 1.18 : subtotal` (288-289, 309-310) → dejar `limite = subtotal` |
| `cambio-aceite/shared.js` | Misma limpieza (339-340, 360-361) |

Cuidado: en `ventas/create.js`, `actualizarUIMetodoPago()` usa `hayFacturacion` para no restaurar el total base en mixto. Al quitarlo, la condición debe quedar `if (!hayDescuento && inputAncla)`, que es el comportamiento correcto sin recargo.

### 9.3 Backend

- **`facturacion`**: no se valida ni se guarda → no hay nada que quitar en el controlador ni en la BD. Solo desaparece el hidden.
- **`TotalesService::FACTOR_MAXIMO`**: es la única decisión de fondo.
  - **Mantener 1.18**: cero riesgo; el tope sigue siendo un "colchón" que nunca se alcanzará desde la UI. El mensaje sigue mencionando facturación (habría que reescribirlo).
  - **Bajar a 1.0**: endurece la coherencia (`total ≤ suma + 0.01`), pero **rompe la edición/confirmación de cualquier ticket histórico con IGV** en ventas y cambio de aceite, y cambia el significado del mensaje. Solo es seguro si la consulta del §12 devuelve 0 registros con `total > base`.
- **Lavados**: no tiene tope; nada que cambiar.
- **`actualizarTicket`**: no se toca, pero al desaparecer el botón deja de haber recargo que perder.

### 9.4 Datos históricos y reportes

- No se modifica ningún registro existente: los `total` ya guardados conservan el 18 % y seguirán sumando igual en reportes, dashboard y caja.
- No hay migración ni `data:clean` necesarios.
- La única diferencia es que **los nuevos** registros ya no podrán incluir el recargo.

### 9.5 Tickets

- Con el botón eliminado, `total` siempre será `≤ base`, así que:
  - la fila de "Descuento" del ticket de venta vuelve a ser coherente;
  - lavados y cambio de aceite siguen mostrando "Total" sin etiqueta (comportamiento normal actual).
- No hace falta tocar las vistas de ticket, salvo que se quiera blindar la condición (`total < base` en ventas) como mejora aparte.

### 9.6 Documentación a actualizar

- `docs/fix-descuento-manual-precio-max.md` (sección "Consideración de Facturación").
- `docs/fix-descuento-manual-valores-invalidos.md` (mención del límite con IGV).
- `docs/patron-validacion-formularios.md` (ejemplo `btnFact`).
- `docs/resumen-sistema-procesos-negocio.md` ("tope facturación").
- Docblock y mensaje de `TotalesService`.
- Este mismo documento (marcar la decisión final).

### 9.7 Pruebas

- **Ningún test verifica el recargo del 18 %.** No hay tests JS de `toggleFacturacion` ni PHP que envíen un total con IGV y comprueben el importe guardado.
- Sí existen tests que comprueban el **rechazo** por encima del tope:
  - `CoherenciaTotalesTest::test_venta_rechaza_total_sobre_el_tope_de_facturacion` (110-121);
  - `CoherenciaTotalesTest::test_cambio_update_rechaza_total_sobre_el_tope` (~189).
- Si se mantiene `FACTOR_MAXIMO = 1.18`, esos tests siguen pasando sin cambios (solo conviene renombrarlos/actualizar el docblock).
- Si se baja a 1.0, esos tests deben cambiar de expectativa y habría que añadir cobertura de que un total igual a la suma se acepta.
- Tras tocar JS: `npm run build` y `npm run test`. Tras tocar PHP: `vendor/bin/pint` y el subconjunto de lavados/cambio-aceite/coherencia.

### 9.8 Esfuerzo estimado

| Tarea | Archivos | Esfuerzo |
|---|---|---|
| Quitar botones y hidden | 3 vistas | Bajo |
| Limpiar JS (3 módulos + 2 shared) | 5 archivos | Medio |
| Ajustar textos backend/docs | 5-6 archivos | Bajo |
| Renombrar tests/docblocks | 2 archivos | Bajo |
| Verificación (build, tests, view:cache) | — | Bajo |
| **Total** | **~13 archivos** | **~1 sesión corta** |

---

## 10. Opciones y recomendación

### Opción A — Eliminar UI + JS, conservar el tope 1.18 *(recomendada)*

- Se borran botones, hidden, `toggleFacturacion`, `_aplicarIgvSiActivo` y los ternarios `×1.18` de los límites de descuento manual.
- `TotalesService::FACTOR_MAXIMO` se queda en 1.18; solo se reescribe el docblock y, opcionalmente, el mensaje ("El total no coincide con el detalle (máximo permitido: S/ …)").
- Tests actuales siguen pasando; se renombran para no hablar de facturación.
- **Ventajas:** bajo riesgo, no toca datos históricos, no rompe edición/confirmación de tickets antiguos, elimina los defectos 8.1-8.4 y 8.7.
- **Desventajas:** queda un tope backend "sin uso visible" (inofensivo); el mensaje debe suavizarse.

### Opción B — Opción A + bajar `FACTOR_MAXIMO` a 1.0

- El servidor exige `total ≤ suma + 0.01`: coherencia estricta.
- **Riesgo alto** si existen tickets históricos con IGV: `cambio-aceite.update` y `procesarConfirmacion` rechazarían volver a guardarlos; en ventas no hay edición, pero cualquier reenvío/ajuste fallaría.
- Solo recomendable **después** de auditar producción con la consulta del §12 y confirmar 0 registros con `total > base`.
- **Ventajas:** cierra la puerta a cualquier recargo manual vía POST.
- **Desventajas:** cambio de comportamiento silencioso para tickets antiguos; obliga a tocar tests y mensaje.

### Opción C — Mantener el botón y formalizarlo

- Persistir `facturacion` (columna booleana), pedir RUC/razón social, desglosar IGV en ticket y reportes, y separar la base imponible.
- **Ventajas:** si el negocio realmente necesita facturar, es la única opción correcta.
- **Desventajas:** es una feature nueva (migración, permisos, validaciones, reportes, tests), no un ajuste; el botón actual no cumple ningún requisito fiscal.

### Recomendación

**Opción A ahora**, y dejar la Opción B como limpieza posterior *solo si* la auditoría de producción confirma que no hay registros con recargo. Si el negocio necesita facturación real, planificar la Opción C como feature independiente en lugar de conservar este botón a medias.

---

## 11. Plan de eliminación propuesto (para ejecutar solo tras confirmación)

1. **Vistas**: quitar los 3 botones y el hidden `#facturacion`; limpiar `window.oldTotal` si queda sin uso.
2. **JS**:
   - `ventas/create.js`: quitar `toggleFacturacion`, restauración, IGV en `recalcularTotales`, `hayFacturacion` y ternarios de límite.
   - `lavados/confirmar.js` y `cambio-aceite/confirmar.js`: quitar ambas funciones y sus 10 llamadas.
   - `lavados/shared.js` y `cambio-aceite/shared.js`: eliminar la consulta a `data-facturacion` y usar `subtotal` como tope del descuento manual.
3. **Backend**: dejar `FACTOR_MAXIMO = 1.18`; actualizar docblock y mensaje de `TotalesService` para no hablar de facturación (o mantener el texto si se prefiere no tocar el mensaje).
4. **Docs**: actualizar los 4 documentos listados en §9.6 y este análisis con la decisión.
5. **Tests**: renombrar los dos tests del tope y su docblock; no cambiar aserciones (Opción A).
6. **Verificación**:
   - `vendor/bin/pint`
   - `npm run build`
   - `php artisan view:cache`
   - subconjunto: `php artisan test --filter="Lavado|CambioAceite|CoherenciaTotales|Asistencia"`
   - `npm run test` (los fallos preexistentes de reportes no deben aumentar)
7. **Commit** en español, p. ej. `refactor: elimina el botón de facturación de ventas, lavados y cambio de aceite`.

Ejecutado el 2026-11-06 (ver §14).

---

## 12. Anexo: consultas de verificación (producción)

Antes de decidir la Opción B, ejecutar en la BD real:

```sql
-- Ventas con recargo (total > suma de líneas)
SELECT COUNT(*) FROM ventas WHERE total > subtotal;

-- Lavados con recargo
SELECT COUNT(*) FROM lavados WHERE total > precio;

-- Cambios de aceite con recargo
SELECT COUNT(*) FROM cambio_aceites WHERE total > precio;

-- Detalle para inspección
SELECT id, correlativo, subtotal, total, ROUND(total / NULLIF(subtotal, 0), 4) AS ratio
FROM ventas WHERE total > subtotal ORDER BY id DESC LIMIT 20;
```

Interpretación:

- **0 filas en las tres**: la Opción B es segura (no hay tickets históricos que dependan del tope 1.18).
- **Filas con `ratio` ≈ 1.18**: son recargos de facturación; la Opción A es la única segura.
- **Filas con `ratio` distinto de 1.18**: revisar si son datos corruptos o descuentos mal signados.

En la base local de desarrollo (seed) las tres consultas devuelven **0**.

---

## 13. Anexo: referencias del estado previo (antes de la eliminación)

> Estas líneas corresponden al código **anterior** a la eliminación; se conservan como registro histórico.

- Botón (ventas): `resources/views/ventas/create.blade.php:221-231`
- Hidden muerto: `resources/views/ventas/create.blade.php:34`
- Botón (lavados): `resources/views/lavados/confirmar.blade.php:230-233`
- Botón (cambio de aceite): `resources/views/cambio-aceite/confirmar.blade.php:294-304`
- `toggleFacturacion` (ventas): `resources/js/ventas/create.js:409-441`
- `toggleFacturacion` + IGV (lavados): `resources/js/lavados/confirmar.js:229-266`
- `toggleFacturacion` + IGV (cambio de aceite): `resources/js/cambio-aceite/confirmar.js:279-316`
- Tope backend: `app/Services/TotalesService.php:22-26,64-74`
- Uso del tope: `app/Http/Controllers/VentaController.php:126`, `app/Http/Controllers/CambioAceiteController.php:310,611`
- Reset silencioso: `app/Http/Controllers/CambioAceiteController.php:783-792`
- Tests del tope: `tests/Feature/CoherenciaTotalesTest.php:110-121,189+`

---

## 14. Resolución aplicada (2026-11-06)

Se ejecutó la **Opción A**:

### Vistas
- `ventas/create.blade.php`: eliminados el botón «Añadir Facturación» y el hidden `#facturacion`. Se conservó `window.oldTotal` porque sigue restaurando el total manual tras un error de validación (no dependía de facturación).
- `lavados/confirmar.blade.php` y `cambio-aceite/confirmar.blade.php`: eliminados los botones.

### JavaScript
- `ventas/create.js`: retirados `window.toggleFacturacion`, la restauración desde `old('facturacion')`, el bloque IGV de `recalcularTotales()`, `hayFacturacion` y los topes `×1.18` del descuento manual.
- `lavados/confirmar.js` y `cambio-aceite/confirmar.js`: retirados `toggleFacturacion`, `_aplicarIgvSiActivo` y sus 10 llamadas.
- `lavados/shared.js` y `cambio-aceite/shared.js`: el tope del descuento manual es siempre `subtotal`; ya no consultan `[data-facturacion="on"]`.

### Backend
- `TotalesService`: se mantiene `FACTOR_MAXIMO = 1.18` por compatibilidad con tickets históricos. Se actualizaron el docblock y el mensaje de `validarCabecera()`, que ya no menciona facturación.
- `VentaController` y `CambioAceiteController`: comentarios actualizados (el total admite descuento).
- No hubo cambios de esquema ni migraciones.

### Tests y documentación
- `CoherenciaTotalesTest`: docblock actualizado y test renombrado a `test_venta_rechaza_total_sobre_el_tope_de_cabecera` (mismas aserciones).
- Actualizados `docs/fix-descuento-manual-precio-max.md`, `docs/fix-descuento-manual-valores-invalidos.md`, `docs/patron-validacion-formularios.md` y `docs/resumen-sistema-procesos-negocio.md`.

### Verificación
Ver §15.

---

## 15. Verificación de la eliminación

| Comprobación | Resultado |
|---|---|
| `vendor/bin/pint` (archivos tocados) | OK |
| `npm run build` | OK (129 módulos, sin errores) |
| `php artisan view:cache` | OK |
| Tests PHP (`Lavado|CambioAceite|CoherenciaTotales`) | 101 pasan; 1 falla preexistente (`compra normaliza subtotal incoherente`, Compras `tipo_documento`) |
| Suite PHP completa | 810 pasan; 25 fallan (todas preexistentes: Compras `tipo_documento`, Egresos, `ServicioWebProperties`) |
| `npm run test` | 103/103 pasan |
| Búsqueda de `facturacion`/`toggleFacturacion` en `resources/` | Sin coincidencias (solo quedan textos ajenos de Compras: `tipo_documento = 'Factura'`) |
