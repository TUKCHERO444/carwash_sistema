# Búsqueda dinámica del navbar

**Fecha:** 27/11/2026
**Rutas:** `GET /buscar` (`publica.buscar`)

## Comportamiento

Los dos buscadores del navbar (escritorio y móvil) tienen búsqueda dinámica:

- **Debounce de 200 ms** y mínimo de 2 caracteres.
- El panel aparece debajo del input y se actualiza con `fetch` a `/buscar`.
- Cancela la petición anterior con `AbortController` para evitar respuestas
  fuera de orden.
- Muestra **imagen, nombre, detalle y precio**, agrupados en:
  - **Productos** → enlazan al detalle público
    (`/nuestros-productos/{categoria}/{producto}`).
  - **Servicios** → enlazan a `/nuestros-servicios?servicio={id}`.
- Enlace “Ver todos los resultados” hacia la vista HTML.
- Estados de “Buscando…”, sin coincidencias y error de red.
- Se cierra con `Escape`, clic fuera del formulario o al enviar.
- Si no hay JavaScript, el formulario navega a `/buscar?q=...`, que renderiza
  una página de resultados con productos y servicios.

## Servicio seleccionado desde la búsqueda

La vista de servicios incluye `id="servicio-{id}"` y
`data-servicio-id="{id}"` en cada card. Al llegar con `?servicio={id}`:

1. `servicios-modal.js` busca la card y hace `scrollIntoView`.
2. Abre el modal con los datos de ese servicio.
3. Al cerrar, elimina `servicio` de la URL con `history.replaceState`, para
   que refrescar no vuelva a abrirlo.

## API

`GET /buscar?q=...` responde JSON si la petición envía
`Accept: application/json`:

```json
{
  "q": "aceite",
  "productos": [
    {
      "id": 2,
      "nombre": "Aceite Motor 10W-40 Semi-Sintético",
      "detalle": "Motul",
      "precio": "S/ 40.28",
      "imagen": "https://res.cloudinary.com/.../c_fill,w_120,h_120,q_auto,f_auto/...",
      "url": "https://.../nuestros-productos/aceites-y-lubricantes/2",
      "tipo": "producto"
    }
  ],
  "servicios": [
    {
      "id": 7,
      "nombre": "Lavado de Tapicería por Succión",
      "detalle": "Servicio",
      "precio": "S/ 80.00",
      "imagen": "https://res.cloudinary.com/.../c_fill,w_120,h_120,q_auto,f_auto/...",
      "url": "https://.../nuestros-servicios?servicio=7",
      "tipo": "servicio"
    }
  ]
}
```

- Solo productos y servicios **activos**.
- Hasta 6 de cada tipo en el JSON; la vista HTML muestra hasta 24.
- `LIKE` con comodines escapados (`%`, `_`, `\`).
- Miniaturas Cloudinary cuadradas de 120 px.
- Las imágenes y los textos se insertan con `textContent`/DOM, no con
  `innerHTML`, para evitar XSS.

## Archivos

- `routes/web.php` — ruta `/buscar`.
- `app/Http/Controllers/PaginaInicioController.php` — `buscar()` y miniaturas.
- `resources/views/publica/busqueda.blade.php` — respaldo HTML.
- `resources/views/publica/partials/header.blade.php` — formularios y paneles.
- `resources/js/publica/busqueda-navbar.js` — debounce, fetch y render.
- `resources/js/publica/servicios-modal.js` — apertura por `?servicio`.
- `resources/views/publica/partials/card-servicio-item.blade.php` — ids.
- `vite.config.js` y `layouts/publica.blade.php` — carga global del módulo.
- `tests/Feature/PublicaBusquedaTest.php`.

## Pruebas

- JSON devuelve solo activos, con precios, URLs y miniaturas.
- Búsqueda de menos de 2 caracteres devuelve listas vacías.
- La vista HTML sin JavaScript lista productos y servicios.
- El navbar incluye los formularios conectados.
- Las cards de servicio exponen su id para el modal.
- Verificado en navegador: “aceite” lista productos; “lavado” lista servicios;
  un servicio abre el modal y al cerrar limpia el parámetro de la URL.
