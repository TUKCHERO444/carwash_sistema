# Requisitos — `sitio-web-editor`

## Introducción

El módulo **Estudio del sitio** reemplaza el formulario plano de `contenido-web` por un editor por bloques con vista previa real, borrador y publicación explícita. Permite controlar desde el panel todo el contenido dinámico de la web pública (identidad, portada, vitrina, institucional, contacto, navegación, legales y SEO) sin tocar código, manteniendo el diseño y la accesibilidad.

**Decisiones confirmadas:** bloques con vista previa · borrador → publicar · equipo en entidad `equipo_web` · legales con texto enriquecido sanitizado · destacados curados con respaldo automático · permisos separados de ver/editar/publicar.

## Glosario

- **Página**: documento JSON con el contenido de una URL pública (`inicio`, `servicios`, …).
- **Bloque**: sección aprobada de una página (portada, marcas, servicios, franja, productos, video, sellos).
- **Borrador**: versión editable que no ve el visitante.
- **Publicado**: versión vigente en la web.
- **Ajustes**: grupos globales (`identidad`, `contacto`, `horario`, `navegacion`, `pie`, `seo`).
- **Vista previa**: render de la página con el borrador, en URL firmada y `noindex`.

## Requisitos

### 1. Documentos por página con borrador y publicación

1. El sistema SHALL almacenar cada página en `sitio_paginas` con `publicado`, `borrador`, `version`, `publicado_en` y `updated_by`.
2. La web pública SHALL leer únicamente `publicado`; la vista previa SHALL leer `borrador`.
3. Publicar SHALL copiar el borrador validado a publicado, subir la versión, guardar un snapshot en `sitio_versiones` y auditar la acción.
4. Descartar SHALL restaurar `borrador = publicado`.
5. Restaurar una versión SHALL cargarla como borrador (sin publicar).
6. Si una página no tiene documento, el sistema SHALL usar los defaults del sitio (la web nunca falla).

### 2. Editor por bloques con vista previa

1. La portada SHALL componerse de bloques aprobados: portada, marcas, servicios, franja, productos, video y sellos.
2. El usuario SHALL poder ordenar los bloques con arrastre y con botones (teclado) y ocultarlos.
3. El panel SHALL mostrar una vista previa real (iframe) con selector escritorio/celular y sin permitir navegar fuera del borrador.
4. Los cambios SHALL guardarse como borrador con autoguardado y un indicador de estado.
5. La vista previa SHALL recargarse después de guardar.
6. El editor SHALL impedir publicar si hay conflictos de edición (`409`).

### 3. Campos didácticos y validados

1. Los textos SHALL tener etiquetas claras, ayuda y contador de caracteres.
2. Los medios SHALL permitir subir archivo o pegar URL, con texto alternativo cuando aplique.
3. Los enlaces SHALL resolverse contra rutas internas aprobadas, WhatsApp o URLs http(s); se rechaza `javascript:`.
4. El destino de los enlaces del menú y del pie SHALL elegirse de una lista de páginas; el usuario no SHALL escribir route names a mano.
5. Un destino inválido SHALL descartarse al guardar (no se publica un enlace roto).
6. Los selectores de servicios/productos SHALL permitir buscar, elegir y ordenar con límites (3 y 6).
7. Las listas (sellos, valores) SHALL permitir agregar, quitar y reordenar.
8. El servidor SHALL limpiar y validar todo lo recibido: solo bloques y campos conocidos, longitudes máximas y tipos correctos.

### 4. Identidad, contacto y horario

1. El panel SHALL editar nombre, razón social, RUC, tagline, logo, favicon y redes.
2. El panel SHALL editar teléfonos, WhatsApp general y de cotización, correo, dirección, mapa y mensajes.
3. El panel SHALL editar el horario por día y las excepciones; el texto público se genera si se deja vacío.
4. Los cambios SHALL reflejarse en cabecera, pie, botón flotante, cotizaciones, chatbot y legales.
5. Los ajustes SHALL tener borrador y publicación explícita.

### 5. Vitrina

1. Las categorías SHALL tener visibilidad, orden, ícono e imagen editables.
2. Las marcas SHALL tener visibilidad y orden editables.
3. La web SHALL respetar ese orden y visibilidad; las categorías sin productos activos no se publican.
4. Los servicios y productos destacados de la portada SHALL ser curados con respaldo automático.

### 6. Institucional

1. La página “Quiénes somos” SHALL editar cabecera, historia, misión/visión, imágenes, cita, valores y encabezados del equipo.
2. El equipo SHALL gestionarse en `equipo_web` con nombre, rol, descripción, foto, ícono, visibilidad y orden.
3. La web SHALL ordenar el equipo y mostrar iniciales si no hay foto.

### 7. Legales y SEO

1. Las páginas legales SHALL editarse con HTML controlado (negrita, listas, títulos, enlaces) sanitizado.
2. SHALL admitir variables: `{{negocio}}`, `{{razon_social}}`, `{{ruc}}`, `{{email}}`, `{{telefono}}`, `{{direccion}}`, `{{horario}}`, `{{ultima_actualizacion}}`.
3. SHALL poder cargarse el texto base del sistema y restaurarse.
4. Los enlaces legales del pie (Términos, Privacidad y Libro de reclamaciones) SHALL ser fijos del sistema y no editables por el usuario.
5. La web SHALL mostrar siempre esos enlaces aunque el ajuste guardado esté vacío o manipulado.
4. Cada página SHALL tener título, descripción, imagen al compartir y `robots`.
5. La web SHALL exponer metadatos, canonical, Open Graph y `sitemap.xml` con páginas indexables.
6. Las vistas previas y borradores SHALL marcarse `noindex`.

### 8. Permisos y auditoría

1. SHALL existir `ver-sitio-web`, `editar-sitio-web` y `publicar-sitio-web`.
2. `acceso-contenido-web` SHALL mantenerse como compatibilidad.
3. El panel histórico `contenido-web` SHALL seguir funcionando y sincronizar los documentos nuevos.
4. Las páginas, ajustes, medios y equipo SHALL auditarse.
5. El menú “Sitio web” SHALL mostrar solo las secciones permitidas.
