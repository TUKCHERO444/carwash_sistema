# Sitio web: equipo desde trabajadores y logo/favicon

**Fecha:** 28/11/2026
**Pantallas:** Sitio web → Equipo · Sitio web → Identidad y contacto

## 1. Equipo de la web con trabajadores activos

En “Agregar persona” se añadió un selector **Trabajador activo (opcional)**:

- Lista solo trabajadores con `estado = true` que aún no estén vinculados a
  `equipo_web`.
- Al elegir uno, el JavaScript completa el nombre y muestra su foto.
- El servidor guarda `trabajador_id`, usa el nombre completo y la foto del
  trabajador si no se subió una nueva.
- El formulario manual sigue disponible para personas que no están en el
  módulo de trabajadores.
- Se rechazan:
  - trabajadores inactivos en un vínculo nuevo;
  - trabajadores ya vinculados a otra persona del equipo.
- Un vínculo existente puede seguir editándose aunque el trabajador se haya
  desactivado después.
- La lista del equipo muestra una etiqueta **Trabajador** cuando el registro
  está vinculado.

## 2. Logo y favicon con vista previa y Cloudinary

En “Identidad y contacto” ya no se muestran las rutas de texto:

- **Logo:** vista previa sobre fondo blanco + botón “Subir logo”.
- **Favicon:** vista previa pequeña + botón “Subir favicon”; si no hay uno
  personalizado se muestra un placeholder, no la ruta `/favicon.ico`.
- La ruta se guarda en un input oculto (`datos[logo]`, `datos[favicon]`).
- Al elegir un archivo se valida antes de subirlo y se muestra la imagen de
  inmediato; luego se sube a **Cloudinary** y el input oculto recibe la URL
  segura.
- El estado indica “Subiendo…”, “Imagen subida. Recuerda guardar.” o el error
  concreto.

### Parámetros de validación

| | Formatos | Peso máximo | Dimensiones |
| --- | --- | --- | --- |
| Logo | PNG, JPG, WebP | 2 MB | 100×40 a 4000×4000 px |
| Favicon | PNG | 512 KB | Cuadrado, 32×32 a 1024×1024 px |

La validación se hace en el navegador (tipo, tamaño y dimensiones) y también
en el servidor (`SitioWebController@subirMedio` con `tipo=logo|favicon`), para
que no se pueda saltar desde el cliente.

### Dónde se usan

- **Logo:** cabecera y pie del sitio público (ya leían la identidad del
  editor).
- **Favicon:** `partials/favicon.blade.php` usa el favicon publicado cuando es
  distinto del `/favicon.ico` por defecto; si no, mantiene los iconos locales.
- Los cambios se guardan como borrador y se aplican a la web al pulsar
  **Publicar**.

## Archivos

- `app/Http/Controllers/Sitio/SitioWebEquipoController.php` — trabajadores
  activos, vínculo y validaciones.
- `resources/views/sitio-web/equipo.blade.php` — selector, vista previa y
  etiqueta de vínculo.
- `resources/js/sitio-web/equipo.js` — autocompletado de nombre/foto.
- `resources/views/sitio-web/ajustes-identidad.blade.php` — logo/favicon con
  previews e inputs ocultos.
- `resources/js/sitio-web/ajustes.js` — validación, preview y subida.
- `app/Http/Controllers/Sitio/SitioWebController.php` — validación específica
  del medio y subida a Cloudinary.
- `resources/views/partials/favicon.blade.php` — favicon publicado.
- `tests/Feature/SitioWeb/SitioWebTest.php` — equipo, vínculos, validaciones,
  subida y favicon público.

## Pruebas

- Alta desde un trabajador activo guarda `trabajador_id` y su foto.
- Se rechazan trabajadores inactivos y duplicados.
- El selector de la pantalla solo muestra activos disponibles.
- La pantalla de identidad contiene previews e inputs ocultos para logo y
  favicon.
- El servidor rechaza logos pequeños y favicons no cuadrados.
- Una subida válida de logo crea el medio en Cloudinary (mockeado en tests).
- El favicon configurado se publica en el `<head>` del sitio.
- Suite completa en verde.
