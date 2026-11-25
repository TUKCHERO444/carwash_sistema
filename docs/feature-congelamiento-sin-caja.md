# Congelamiento de acciones sin caja abierta

## Objetivo

Que un operador no intente registrar una operación de cobro cuando la caja está
cerrada. En **ventas**, **lavados** y **cambio de aceite** las acciones que
mutan inventario o cobran se muestran **congeladas** (grises, sin interacción) y,
en los listados, aparece un aviso grande y rojo: **“No hay caja abierta”**.

El servidor ya rechazaba estas operaciones con `error_caja` y el modal de la
vista; este cambio hace que el estado se vea **antes** de intentarlo.

## Qué se congela

| Módulo | Congelado | Se mantiene habilitado |
|---|---|---|
| Ventas | Nueva venta, Registrar venta, Eliminar, Devolver/Cambiar | **Ver detalle**, **Ticket** |
| Lavados | Nuevo lavado, Editar (pendientes y confirmados), Eliminar, Confirmar/Actualizar/Eliminar del ticket | Listados, Ver detalle, Ticket, volver |
| Cambio de aceite | Nuevo cambio, Editar, Eliminar, Confirmar/Actualizar/Eliminar del ticket | Listados, Ver detalle, Ticket, volver |

Regla de interpretación: se congelan las acciones **que mutan datos o cobran**;
la navegación de solo lectura (detalle/ticket) queda disponible en los tres
módulos, y en lavados/cambio de aceite los listados siguen visibles, como se
pidió.

## Cómo funciona

```
AppServiceProvider (view composer)
   layouts.app + ventas.* + lavados.* + cambio-aceite.*
   $cajaActivaGlobal = hay una caja con cierre nulo   (estado REAL, sin permiso)
   $cajaAbiertaGlobal = acceso-caja && cajaActiva      (se conserva para la guardia)
        │
        ▼
layouts/app.blade.php → <body data-caja-activa="0|1">
        │
        ├─► CSS (resources/css/app.css):
        │     body[data-caja-activa="0"] [data-requiere-caja]
        │       → opacity .4, grayscale, pointer-events: none
        │
        └─► resources/views/partials/caja-cerrada.blade.php
              → banner rojo "No hay caja abierta" + enlace "Ir a Caja"
```

- Los botones/enlaces afectados llevan el atributo `data-requiere-caja`.
- `cajaAbiertaGlobal` mantiene su semántica original (permiso `acceso-caja` +
  caja abierta) porque `resources/js/caja/guardia-cierre.js` la usa para la
  guardia de cierre; el congelamiento usa el estado **real** de la caja.
- El servidor sigue siendo la última barrera (`error_caja` + modal).

## Archivos clave

- `app/Providers/AppServiceProvider.php` — composer para el layout y los tres módulos.
- `resources/views/layouts/app.blade.php` — `data-caja-activa` en `<body>`.
- `resources/css/app.css` — regla de congelamiento.
- `resources/views/partials/caja-cerrada.blade.php` — aviso rojo.
- Vistas con `data-requiere-caja`: `ventas/{index,create,show}`,
  `lavados/{pendientes,confirmados,create,edit,confirmar,show}`,
  `cambio-aceite/{pendientes,confirmados,create,edit,confirmar,show}`.
- `tests/Feature/CongelamientoSinCajaTest.php` — 8 tests.

## Verificación

```bash
php artisan test --filter="CongelamientoSinCajaTest"
npm run build
```

Cubierto: con caja cerrada hay `data-caja-activa="0"`, atributos de
congelamiento y aviso en ventas/lavados/cambio; con caja abierta no hay aviso;
“Ver detalle” y “Ticket” de ventas **no** llevan el atributo.

Comprobado en navegador con el CSS compilado: `opacity: 0.4` y
`pointer-events: none` con `data-caja-activa="0"`; normal con `"1"`.

## Límites conocidos

- El congelamiento es visual + CSS: un usuario podría forzar la activación por
  teclado, pero el `POST` seguirá rechazado por `error_caja`.
- `lavados/index.blade.php` y `cambio-aceite/index.blade.php` son vistas
  heredadas que ningún controlador renderiza (se usan `pendientes` y
  `confirmados`); no se tocaron.
- No incluye compras ni devoluciones: el pedido cubre ventas, lavados y cambio
  de aceite.
