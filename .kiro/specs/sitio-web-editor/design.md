# Diseño técnico — `sitio-web-editor`

> **Nota:** este diseño reemplaza al módulo `contenido-web`, retirado del panel. La tabla `contenido_web` queda solo como fuente de migración.

## Visión general

Se mantiene `contenido_web` como panel histórico y se agrega una capa de documentos por página con borrador, publicación y versiones. La web pública lee del `SitioWebService`; el editor lee el borrador y lo guarda con autoguardado. El diseño público no cambia: los mismos partials y clases, alimentados desde el documento.

## Base de datos

| Tabla | Uso |
|---|---|
| `sitio_paginas` | `slug`, `nombre`, `publicado` (JSON), `borrador` (JSON), `version`, `publicado_en`, `updated_by` |
| `sitio_versiones` | Snapshots publicados (`version`, `snapshot`, `motivo`, `user_id`) |
| `sitio_medios` | Biblioteca de imágenes/videos (Cloudinary) con `alt` y dimensiones |
| `sitio_ajustes` | Grupos globales con `valor` y `borrador` (JSON) |
| `equipo_web` | Personas visibles en “Quiénes somos” |
| `categorias` | + `visible_web`, `orden`, `icono`, `imagen` |
| `marcas` | + `visible_web`, `orden` |

**Documento de portada:**

```json
{
  "seo": { "titulo": "...", "descripcion": "...", "imagen": null, "robots": "index" },
  "orden": ["hero", "marcas", "servicios", "franja", "productos", "video", "sellos"],
  "bloques": {
    "hero": { "tipo": "hero", "visible": true, "datos": { "titulo": "...", "boton_1": { "tipo": "ruta", "valor": "publica.servicios" } } }
  }
}
```

Los bloques se guardan como objeto por clave y el orden en un array aparte: así las rutas del editor (`bloques.hero.datos.titulo`) son estables y reordenar no rompe los campos.

## Servicios

| Clase | Responsabilidad |
|---|---|
| `SitioDefaults` | Documentos y ajustes iniciales (espejo de la web actual) |
| `SitioWebService` | Lectura publicada, preview, ajustes, empresa, enlaces, WhatsApp, horario, marcas; caché por versión |
| `SitioBorradorService` | Limpieza/validación del documento y guardado del borrador |
| `PublicadorService` | Publicación atómica, snapshots, descarte, restauración y publicación de ajustes |
| `BloqueRegistry` | Catálogo cerrado de bloques, campos, íconos y destinos |
| `SanitizadorContenido` | Texto plano y HTML permitido con lista blanca |
| `SitioLegadoService` | Lee e importa los datos del panel retirado `contenido-web` |

## Rutas principales

```
GET    /sitio-web                          Mi sitio (dashboard)
GET    /sitio-web/{pagina}/editar          Editor con vista previa
PATCH  /sitio-web/{pagina}/borrador        Autoguardado
POST   /sitio-web/{pagina}/publicar        Publicar
POST   /sitio-web/{pagina}/descartar       Descartar
GET    /sitio-web/preview/{pagina}         Vista previa firmada (noindex)
GET    /sitio-web/identidad                Identidad, contacto y horario
GET    /sitio-web/navegacion               Menú, pie y SEO global
GET    /sitio-web/vitrina                  Categorías y marcas
GET    /sitio-web/equipo                   Equipo de la web
POST   /sitio-web/medios                   Subida a Cloudinary
GET    /sitemap.xml                        Sitemap público
```

## Editor (UI)

- Tres columnas en escritorio: secciones (arrastrables), vista previa (iframe) e inspector.
- Estado en memoria (`window.sitioDocumento`); cada control declara `data-campo`.
- Autoguardado con debounce; la vista previa se recarga al guardar y bloquea la navegación interna.
- Publicar guarda primero si hay cambios pendientes (form interceptado).
- Chip de estado: Publicado / Cambios sin publicar / Sin publicar.
- Modo claro/oscuro con los tokens del panel (`bg-surface`, `input-main`, …).

## Enlaces legales fijos

La columna “Legal” del pie no vive en el JSON editable: `SitioWebService::columnasPie()` toma las columnas editables, descarta cualquier columna que se llame “Legal” o contenga los route names legales, y agrega `SitioDefaults::columnaLegal()` al final. El editor muestra solo la lista de enlaces fijos como referencia y nunca expone `publica.reclamaciones` ni los demás route names legales.

## Selector de destinos

El parcial `resources/views/sitio-web/partials/enlace-fila.blade.php` reemplaza el campo de texto del route name por un `<select>` con `BloqueRegistry::destinosEditables()` (sin páginas legales). El valor real viaja en un input oculto y `resources/js/sitio-web/ajustes.js` lo sincroniza según el tipo de destino. El controlador descarta rutas fuera de la lista y URLs inválidas.

## Publicación y caché
- Clave de caché `sitio:{slug}:v{version}`.
- Publicar incrementa `version`, guarda snapshot y olvida la clave anterior y la nueva.
- La vista previa nunca usa caché.

## Seguridad

- Sanitización del HTML legal y validación de URLs.
- Preview con middleware `signed` + permiso y cabecera `X-Robots-Tag: noindex`.
- Concurrencia optimista con `updated_at` → `409`.
- Permisos separados; `publicar` valida también el botón combinado de ajustes.
- Auditoría de páginas, ajustes, medios y equipo.

## Compatibilidad

- Si no existe `sitio_paginas`, se usan `contenido_web` y los defaults (`aplicarLegado`).
- El panel histórico sigue disponible en “Sitio web → Contenido (versión anterior)” y sincroniza los documentos al guardar.
- Los tests públicos existentes se mantienen pasando.

## Pruebas

- `SitioWebTest`: permisos, borrador/publicación, preview, versiones, validación, contacto, vitrina, equipo, legales, SEO, sitemap y texto base.
- `SitioWebPropertyTest`: publicación atómica, orden sin pérdidas y sanitización (100 iteraciones cada uno).
