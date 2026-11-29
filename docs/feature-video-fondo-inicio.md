# Videos de fondo en la portada

**Página:** `/`
**Fecha:** 27/11/2026

Dos secciones usan video de fondo, con el mismo módulo de comportamiento:

| Sección | Clip | Duración | Resolución | FPS | Peso |
| --- | --- | --- | --- | --- | --- |
| Hero “Brillo y cuidado profesional” | Polishing a Black Car | 10 s | 1280×720 | 30 | ~3.1 MB |
| Franja “Tu auto merece lo mejor” | Person Doing a Car Wash | 14.07 s | 1280×720 | 30 | ~4.4 MB |

## Fuentes y licencia

- **Polishing a Black Car:** https://www.pexels.com/video/polishing-a-black-car-6159207/
  Archivo: `6159207-hd_1280_720_30fps.mp4`.
- **Person Doing a Car Wash:** https://www.pexels.com/video/person-doing-a-car-wash-4863282/
  Archivo: `4863282-hd_1280_720_30fps.mp4`.
- **Licencia:** Pexels License — uso gratuito, incluido comercial, sin
  atribución obligatoria.
- No se recodifica ni se baja la tasa de fotogramas: se enlazan los MP4
  originales de 30 fps. El encuadre se ajusta con `object-cover`.

> Se descartó un clip de Mixkit porque su versión gratuita 720p es solo para
> uso personal (Mixkit Restricted License).

## Comportamiento

- Los `<video>` son decorativos (`aria-hidden="true"`), sin controles,
  `muted`, `loop` y `playsinline`.
- **No llevan `autoplay` en el HTML.** `videos-fondo.js` los reproduce solo si:
  - el usuario no pidió `prefers-reduced-motion: reduce`;
  - la sección está dentro del viewport;
  - la pestaña está visible.
- Se pausan al salir del viewport o al ocultarse la pestaña.
- Si el navegador bloquea la reproducción automática, se mantiene el fondo
  navy del contenedor (fallback) sin errores.
- El texto conserva contraste con capas navy y degradados sobre el video.

## Seguridad (CSP)

`SecurityHeaders` agrega:

```
media-src 'self' https://videos.pexels.com
```

Sin esta directiva los videos eran bloqueados por `default-src 'self'`.

## Archivos

- `resources/views/publica/inicio.blade.php` — videos del hero y de la franja,
  capas de contraste y `@vite`.
- `resources/js/publica/videos-fondo.js` — reproducción/pausa según movimiento,
  viewport y visibilidad para todos los `[data-bg-video]`.
- `vite.config.js` — entrada del módulo compartido.
- `app/Http/Middleware/SecurityHeaders.php` — `media-src`.
- `tests/Feature/PublicaInicioCtaTest.php` — fuentes, atributos y CSP.

## Pruebas

- La portada incluye ambos videos con sus fuentes de 720p y sin `autoplay`.
- La CSP permite `videos.pexels.com`.
- Verificado en navegador: hero (`10 s`, `1280×720`) y franja (`14.07 s`),
  reproducción en loop al entrar en pantalla y pausa al salir, sin errores de
  consola.

## Cambiar un clip

Reemplaza la URL del `<source>` y, si cambia el dominio, agrega el host en
`media-src`. Mantén MP4 H.264, sin audio, ≤15 s y 1280×720 como mínimo.
