# Compra pagada desde caja: medio de pago seleccionable y mixto

## Objetivo

Al recibir una compra cuyo pago sale de la caja, el usuario elige el medio de
pago (antes estaba fijo en efectivo) y puede repartir el importe entre varios
medios. La recepción sigue siendo una sola transacción: stock, Kardex, costo,
egreso(s) y desglose.

## Reglas

- Origen del pago: **caja** o **fuera de caja** (sin movimiento de caja).
- Medios admitidos: `efectivo`, `yape`, `transferencia`, `tarjeta`
  (`CajaService::TIPOS_PAGO_EGRESO`).
- La suma de las líneas debe igualar el total de la compra (tolerancia de
  S/ 0.01). Se valida en servidor con el total de la compra, nunca con el del
  formulario.
- Sin desglose se mantiene el comportamiento histórico: un egreso en efectivo
  por el total (compatibilidad con llamadas y pruebas existentes).
- Un egreso por medio (`egresos_caja`), todos con categoría
  `compra_abastecimiento`; el desglose se guarda en `compra_pagos`.
- `compras.egreso_caja_id` conserva el **primer** egreso para compatibilidad y
  para el filtro `con=egreso`.
- La anulación compensa **por medio** y con su `tipo_pago` original, de modo
  que el efectivo vuelve al arqueo y los medios digitales no lo alteran. Las
  compras anteriores al desglose usan el tipo del egreso original. Si la
  compra se pagó **fuera de caja**, no se registra compensación.
- La auditoría registra las líneas (`compra_pagos`, módulo `compras`) y la
  recepción con la etiqueta `recibir compra`.

## Esquema

`compra_pagos`: `compra_id` (FK), `tipo_pago`, `monto`, `egreso_caja_id`
(FK nullable), `user_id` (FK nullable), timestamps, índice por `compra_id`.

## Interfaz

- `compras/show`: el botón **Recibir** abre un modal con origen del pago,
  líneas de medio + monto, suma en vivo y validación. En modo "fuera de caja"
  el bloque de medios se deshabilita.
- La compra recibida muestra una tarjeta **Pago** con el desglose (o el egreso
  único legado, o "fuera de caja").
- Confirmación con SweetAlert2 que resume el desglose.

## Archivos

- `app/Http/Controllers/CompraController.php` (`recibir`, `anularRecibida`,
  `normalizarPagosCompra`, `show`).
- `app/Models/CompraPago.php`, `app/Models/Compra.php`.
- `database/migrations/2026_12_03_000003_create_compra_pagos_table.php`.
- `resources/views/compras/show.blade.php`,
  `resources/views/compras/partials/pago-fila.blade.php`.
- `resources/js/compras/recibir.js`.
- `app/Services/AuditService.php`, `app/Providers/AuditServiceProvider.php`.

## Verificación

```bash
php artisan test tests/Feature/CompraPagoCajaTest.php
php artisan test tests/Feature/CompraRecepcionTest.php tests/Feature/CompraAnularRecibidaTest.php
npm test -- tests/js/compras
```

Cubierto: medio único, mixto, suma incorrecta, medio inválido, compatibilidad
sin desglose y anulación por medio con restitución del arqueo.
