# Misión y visión con imágenes en ¿Quiénes somos?

**Página:** pública `/quienes-somos`
**Sección:** “Nuestra razón de ser — Misión y visión”
**Fecha:** 27/11/2026

## Qué cambió

La sección era un par de tarjetas de texto sobre fondo navy, con el mismo
peso visual y una única animación de entrada. Ahora cada ficha tiene una
**foto de cabecera** que se funde con el fondo, un **badge del icono montado
sobre la unión** imagen/texto y una **etiqueta didáctica**:

- `01 · Hoy` → Nuestra misión.
- `02 · Hacia dónde vamos` → Nuestra visión.

Además se agregó un párrafo de entrada bajo el título y una frase de cierre
entre comillas para dar contexto y cerrar la sección.

## Imágenes

Se configuran en `config/carwash.php`:

```php
'quienes_somos' => [
    'imagen_mision' => env('CARWASH_IMG_MISION', '...detallado-de-interior.jpg'),
    'imagen_vision' => env('CARWASH_IMG_VISION', '...pulido-de-faros.jpg'),
],
```

- **Misión:** el equipo detallando el interior de un vehículo (muestra el
  trabajo real y al personal).
- **Visión:** acabado brillante tras el pulido (imagen aspiracional).
- Ambas viven en Cloudinary y la vista les aplica
  `c_scale,w_900,q_auto,f_auto`.
- Si una URL se deja vacía, la ficha se renderiza sin cabecera gráfica y el
  icono vuelve a su posición normal; la sección no se rompe.

## Animación y responsive

- Las tarjetas usan el sistema existente de `data-cw-anim`: la misión entra
  desde la izquierda (`left`) y la visión desde la derecha (`right`), con el
  stagger que ya aplica `data-cw-group`.
- La frase de cierre entra con `fade`.
- Al pasar el mouse: zoom lento de la foto (`scale-105`) y elevación de la
  tarjeta con borde cian.
- En móvil las tarjetas se apilan y la imagen mantiene una proporción 16:10.
- Se respeta `prefers-reduced-motion` porque el comportamiento lo controla
  `resources/js/publica/animaciones.js`.

## Archivos

- `config/carwash.php` — claves `quienes_somos.imagen_mision` e `imagen_vision`.
- `resources/views/publica/quienes-somos.blade.php` — nueva sección.
- `tests/Feature/PublicaQuienesSomosTest.php` — imágenes, etiquetas, animaciones
  y fallback sin imágenes.

## Pruebas

- La página muestra las dos fotos optimizadas, las etiquetas `01 · Hoy` /
  `02 · Hacia dónde vamos`, los `alt` descriptivos y las animaciones
  laterales.
- Con las imágenes vacías, las fichas siguen mostrando misión y visión sin
  cabecera gráfica.
