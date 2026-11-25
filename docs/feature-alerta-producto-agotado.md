# Aviso de producto agotado tras una venta o un cambio de aceite

## Objetivo

Que el operador se entere **en el momento** de que un producto quedó sin
existencias. Cuando una venta o la confirmación/edición de un cambio de aceite
consume el total del stock de un producto, la pantalla de destino muestra un
modal (`Producto agotado` / `Productos agotados`) con la lista de artículos que
quedaron en cero y la sugerencia de reponerlos.

Sin este aviso, el producto desaparece de los buscadores de venta
(`buscarProductos` filtra `stock > 0`) y el faltante se descubre recién al
intentar venderlo, cuando ya no está en el mostrador.

## Alcance

- **Venta** (`VentaController::store`): tras registrar la venta, se comparan los
  productos vendidos antes/después del descuento.
- **Cambio de aceite confirmado** (`CambioAceiteController::procesarConfirmacion`):
  el único punto donde el ticket pendiente descuenta stock.
- **Edición de un cambio confirmado** (`CambioAceiteController::update`): misma
  regla, considerando la restauración previa y el nuevo descuento.
- **No** se dispara en: venta anulada/eliminada, devoluciones, compras, ajustes
  de inventario ni en el registro de un ticket pendiente (no mueve stock).

## Regla

Solo se anuncia la **transición** `stock > 0 → stock ≤ 0` de los productos
afectados por la operación:

- un producto que ya estaba agotado no vuelve a generar el aviso en cada venta;
- un producto que queda con existencias no aparece;
- si la operación afecta varios productos, solo se listan los que llegaron a cero.

Se compara contra el stock **previo** a la operación, capturado antes del
descuento (`$stockInicial = [producto_id => stock]`).

## Flujo técnico

```
VentaController::store / CambioAceiteController::procesarConfirmacion|update
   │  captura stock previo de los productos afectados
   │  descuenta stock (transacción existente)
   ▼
App\Support\StockAgotado::detectar($stockInicial)
   │  SELECT productos WHERE id IN (...) AND stock <= 0
   │  filtra los que tenían stock > 0 antes
   ▼
StockAgotado::adjuntar($redirect, $stockInicial)
   │  flash de sesión `productos_agotados` solo si hay resultados
   ▼
layouts/app.blade.php
   │  @if(session('productos_agotados'))  →  window.productosAgotados = @json(...)
   ▼
resources/js/stock-agotado-alert.js  (importado por app.js, global)
   │  DOMContentLoaded → SweetAlert2
   ▼
Modal: título singular/plural + lista escapada + "Repón el stock con una compra o un ajuste de inventario"
```

El flash vive **una sola petición**: el modal aparece en la pantalla de destino
(`ventas.show`, `cambio-aceite.index`, `cambio-aceite.show`) y no se repite al
recargar.

## Archivos clave

- `app/Support/StockAgotado.php` — `detectar()`, `adjuntar()`, `FLASH_KEY`.
- `app/Http/Controllers/VentaController.php` — captura de stock previo + flash.
- `app/Http/Controllers/CambioAceiteController.php` — confirmación y edición.
- `resources/views/layouts/app.blade.php` — datos para el modal (init de datos).
- `resources/js/stock-agotado-alert.js` — modal SweetAlert2, escapa nombres.
- `resources/js/app.js` — importa el módulo globalmente.
- `tests/Feature/StockAgotadoAlertaTest.php` — 6 tests.
- `tests/js/stock-agotado-alert.test.js` — 6 tests.

## Verificación

```bash
php artisan test --filter="StockAgotadoAlertaTest"
npx vitest run tests/js/stock-agotado-alert.test.js
```

Cubierto: venta que agota (con datos del flash), venta parcial (sin flash),
lista con solo los agotados, modal impreso una sola vez, cambio confirmado que
agota y cambio parcial.

## Límites conocidos

- El aviso usa el **flash de sesión**, así que depende de que la respuesta sea
  un redirect (lo es en todos los flujos actuales). Una respuesta JSON/API no lo
  recibiría.
- No valida el estado del producto después de una segunda operación concurrente:
  si dos ventas simultáneas agotan el producto, cada una puede mostrar el aviso
  (es informativo, no bloqueante).
- El umbral es "agotado" (`stock ≤ 0`). La alerta de stock bajo del 75 % sigue
  viviendo en el listado de productos y en el buscador de ventas.
