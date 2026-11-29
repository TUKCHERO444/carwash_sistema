# Modal de detalle de servicio con WhatsApp

**Página:** pública `/nuestros-servicios`
**Fecha:** 27/11/2026

## Objetivo

Cada tarjeta de servicio ahora abre un modal con la ficha completa del
servicio: imagen a un costado, nombre, precio, descripción y un botón de
contacto por WhatsApp con el mensaje ya redactado para ese servicio.

## Comportamiento

- El modal es **único y reutilizable**: no se generan 15 modales en el DOM.
  Se rellena desde los atributos `data-servicio-*` de la tarjeta pulsada.
- Toda la superficie de la tarjeta es un botón (`data-servicio-open`) con
  `aria-label` y foco visible por teclado.
- Datos usados: nombre, precio formateado, descripción, imagen optimizada y
  enlace de WhatsApp.
- Cierre con la **X**, clic en el overlay o **Escape**; se bloquea el scroll
  del fondo y se devuelve el foco a la tarjeta de origen.
- Foco atrapado dentro del panel mientras el modal está abierto (Tab y
  Shift+Tab circulan entre los elementos accionables).
- En móvil el panel ocupa el ancho disponible, la imagen queda en una franja
  superior y la información se desplaza dentro del modal (`max-h-[90dvh]`).
- Sin imagen, se muestra el degradado de marca con el icono del servicio.
  Con imagen, se entrega una versión escalada de Cloudinary
  (`c_scale,w_1400,q_auto,f_auto`) sin recortar la foto.

## WhatsApp

- Número: `config('carwash.telefono_whatsapp')` (limpio de caracteres no
  numéricos).
- Mensaje: `Hola, quiero información sobre el servicio {nombre} (S/ {precio}).`
- URL: `https://wa.me/{numero}?text=` + `rawurlencode(mensaje)`.
- Se abre en una pestaña nueva (`target="_blank"` + `rel="noopener"`).
- Si el número no está configurado, el botón se oculta.

## Descripción vacía

Muchos servicios del catálogo aún no tienen descripción registrada. Para la
ficha se usa un texto de apoyo: “Consulta disponibilidad, tiempos de atención
y promociones de este servicio con nuestro equipo.” La tarjeta del listado
mantiene su comportamiento original.

## Archivos

- `resources/views/publica/partials/card-servicio-item.blade.php` — datos del
  servicio y botón que abre el modal.
- `resources/views/publica/partials/modal-servicio.blade.php` — modal único.
- `resources/views/publica/servicios.blade.php` — incluye el modal y carga el
  módulo JS.
- `resources/js/publica/servicios-modal.js` — apertura, relleno, cierre,
  bloqueo de scroll, foco y fallback de imagen.
- `vite.config.js` — entrada `resources/js/publica/servicios-modal.js`.
- `tests/Feature/PublicaServiciosTest.php` — modal, disparador y URL `wa.me`.

## Pruebas

- La página incluye el modal único, el disparador por tarjeta y el enlace
  `wa.me` con el mensaje codificado del servicio.
- El modal muestra y oculta correctamente la imagen o su fallback.
- Verificado en navegador: apertura por clic, cierre por X/Escape/overlay,
  restauración del scroll y enlace de WhatsApp con nombre y precio.
