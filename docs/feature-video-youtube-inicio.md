# Video de YouTube en la portada pública

**Sección:** Inicio → “Dale un vistazo a nuestro último proyecto”
**Panel:** Sitio web → Inicio → bloque **Nuestro trabajo**
**Fecha:** 27/11/2026 (actualizado al editor por bloques)

## Configuración

En el editor se edita el bloque **Nuestro trabajo** (`bloques.video.datos.url`):

```
https://www.youtube.com/watch?v=gkvow_9Xl6A
```

Formatos aceptados:

- `https://www.youtube.com/watch?v=ID`
- `https://youtu.be/ID`
- `https://www.youtube.com/embed/ID`
- `https://www.youtube.com/shorts/ID`
- `https://www.youtube.com/live/ID`

Se valida en el servidor al interpretar el enlace y se guarda dentro del
documento de la portada (bloque `video`). Si el enlace no es de YouTube o se
deja vacío, la sección de video no se muestra.

## Comportamiento público

- No se carga el iframe de YouTube al entrar: se muestra una **miniatura**
  (`i.ytimg.com/vi/ID/hqdefault.jpg`, con respaldo `mqdefault.jpg`).
- Al pulsar el botón de reproducción se inyecta un iframe de
  `https://www.youtube-nocookie.com/embed/ID?autoplay=1&rel=0`.
- El título del bloque y el texto se mantienen; la miniatura es decorativa.
- Sin JavaScript se ofrece un enlace directo “Ver video en YouTube”.
- El video no se reproduce automáticamente al cargar la página.

## Seguridad (CSP)

`SecurityHeaders` ahora permite:

- `img-src`: `https://i.ytimg.com` y `https://img.youtube.com`.
- `frame-src`: `https://www.youtube.com` y `https://www.youtube-nocookie.com`.

Sin estos permisos la miniatura y el iframe eran bloqueados por la CSP.

## Archivos

- `app/Services/ContenidoWebService.php` — parser `youtubeId()` reutilizado por el editor.
- `app/Services/Sitio/BloqueRegistry.php` — definición del bloque `video`.
- `resources/views/sitio-web/` — inspector del bloque y vista previa.
- `resources/views/publica/inicio.blade.php` — fachada con miniatura.
- `resources/js/publica/video.js` — carga diferida del iframe y respaldo de miniatura.
- `vite.config.js` — entrada `resources/js/publica/video.js`.
- `app/Http/Middleware/SecurityHeaders.php` — CSP para YouTube.
- `tests/Feature/SitioWeb/SitioWebTest.php` — parsing, publicación del bloque y portada.

## Pruebas

- `youtubeId()` acepta watch, youtu.be, embed, shorts y live; rechaza otros dominios.
- El panel guarda el enlace y rechaza URLs que no son de YouTube.
- La portada muestra la fachada con el ID y la miniatura.
- Sin enlace, la portada no muestra el bloque.
- El panel muestra el campo “Video de YouTube”.

Verificado en navegador: miniatura `hqdefault.jpg`, iframe
`youtube-nocookie.com/embed/gkvow_9Xl6A` al pulsar play y sin errores de CSP.
