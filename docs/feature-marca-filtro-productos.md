# Marcas → productos filtrados por marca

**Páginas:** `/` (tabla de marcas) y `/nuestras-marcas`
**Destino:** `/nuestros-productos?marca={id}`
**Fecha:** 27/11/2026

## Qué cambió

Los logos de la tabla de marcas ahora son enlaces. Al pulsar una marca se
abre el catálogo **filtrado por esa marca**, con todos sus productos activos
sin importar la categoría.

- En el inicio se enlazan las 12 marcas visibles de la curaduría.
- En `/nuestras-marcas` se enlazan todas las marcas publicadas.
- El enlace incluye `title` y `aria-label` (“Ver productos de {marca}”),
  cambio de fondo y zoom leve del logo al pasar el mouse.

## Listado por marca

`PaginaInicioController@productos` detecta `?marca={id}` y renderiza
`publica.productos-marca` en lugar del mosaico de categorías.

- Solo productos activos de la marca, con su categoría cargada para que la
  card enlace al detalle público.
- Mismos filtros que la vista por categoría: orden alfabético, orden por stock
  y búsqueda por nombre o categoría dentro de la marca.
- El `<form>` conserva la marca en un input oculto y la paginación mantiene
  `marca` con `withQueryString()`.
- Contador “N productos — mostrando M”.
- Cabecera con logo de la marca (si tiene foto), título
  “PRODUCTOS {MARCA}” y descripción de la marca o un texto por defecto.
- Enlace “Ver todas las categorías” para volver al mosaico.

### Estados vacíos

- Con filtros aplicados: “No se encontraron productos de {marca} con los
  filtros aplicados” + limpiar filtros.
- Marca sin productos activos: “Aún no hay productos de {marca} disponibles”
  + volver a categorías.

## Archivos

- `app/Http/Controllers/PaginaInicioController.php` — rama `?marca` y
  `productosPorMarca()`.
- `resources/views/publica/productos-marca.blade.php` — listado y filtros.
- `resources/views/publica/partials/grilla-marcas.blade.php` — celdas
  convertidas en enlaces.
- `tests/Feature/PublicaMarcasTest.php` — enlaces desde inicio y página de
  marcas.
- `tests/Feature/PublicaProductosTest.php` — filtrado por marca, exclusión de
  otras marcas/inactivos y estado vacío.

## Pruebas

- Los logos de ambas páginas apuntan a `route('publica.productos', ['marca' => id])`.
- `?marca` muestra solo los productos activos de esa marca.
- Una marca sin productos activos muestra su estado vacío.
- Verificado en navegador: Brembo lista sus 4 productos; una marca sin stock
  muestra el aviso; el formulario conserva `marca` al filtrar.
