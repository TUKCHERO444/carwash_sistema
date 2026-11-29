# Sección "Nuestro equipo" en ¿Quiénes somos?

**Página:** pública `/quienes-somos`
**Ubicación:** debajo de “Nuestros valores”, antes de los sellos de confianza
**Fecha:** 27/11/2026

## Diseño

Cuatro fichas horizontales con la foto e información **intercaladas**:

- 1.ª y 3.ª: foto a la izquierda, información a la derecha.
- 2.ª y 4.ª: foto a la derecha, información a la izquierda.

Cada ficha incluye:

- Retrato circular con anillo cian y un **badge con el icono del rol**
  (agua, llave, brillo, brocha).
- Número grande translúcido (`01`…`04`) como marca de agua.
- Pill del rol, nombre en mayúsculas y una línea de descripción.
- Fondo navy con resplandores, para separar las dos secciones claras que la
  rodean (Valores arriba y Sellos abajo).
- En móvil todas se apilan y la foto queda arriba.

La maqueta de referencia está en `docs/propuestas/nuestro-equipo.html`.

## Animación

- Las filas alternan `data-cw-anim="left"` / `right` y entran con el stagger
  de `data-cw-group` (sistema existente en `resources/js/publica/animaciones.js`).
- Al pasar el mouse: elevación de la tarjeta, borde cian y zoom leve del
  retrato.
- Respeta `prefers-reduced-motion` sin código adicional.

## Datos

El equipo se define en `PaginaInicioController::quienesSomos()` como
`$equipo` (nombre, rol, detalle, foto e icono). Es contenido curado: no se
consulta la tabla de trabajadores porque el rol visible en la web no existe
en la base.

- Las fotos viven en Cloudinary y se entregan con
  `c_fill,g_face,w_240,h_240,q_auto,f_auto` (recorte centrado en el rostro).
- Si una ficha no tiene foto, se muestran las iniciales en un círculo navy.
- Si el número de WhatsApp no está configurado, el CTA de cierre se oculta.
- **FUTURO:** mover el equipo al panel de contenidos web.

## Cierre

Debajo de las fichas aparece una línea discreta:
“¿Quieres que te atendamos?” + botón verde a `wa.me` con el mensaje
“Hola, quiero agendar un servicio con su equipo.”.

## Archivos

- `app/Http/Controllers/PaginaInicioController.php` — arreglo `$equipo`.
- `resources/views/publica/quienes-somos.blade.php` — sección y CTA.
- `tests/Feature/PublicaQuienesSomosTest.php` — 4 fichas, nombres, roles,
  fotos optimizadas y enlace de WhatsApp.

## Pruebas

- La página renderiza exactamente 4 fichas con los nombres y roles esperados.
- Las fotos usan la transformación de Cloudinary y tienen `alt` descriptivo.
- El CTA apunta a `wa.me` con el mensaje codificado.
- Verificado en navegador: alternancia de lados, fotos 240×240, tarjetas de
  igual altura y layout de una columna en móvil.
