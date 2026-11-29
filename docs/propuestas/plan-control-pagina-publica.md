# Plan — Control de la página pública desde el panel

> **Estado:** propuesta para revisión. No implementa nada todavía.
> **Alcance:** convertir el actual módulo `contenido-web` (formulario plano de 13 claves) en un **estudio del sitio** didáctico, visual y seguro, que permita controlar desde el panel todo el contenido dinámico de la web pública sin perder el diseño ni la coherencia.
> **Fecha:** noviembre 2026.

---

## 1. Resumen ejecutivo

Hoy el panel controla **13 claves** del sitio (5 toggles, 7 textos y 1 curaduría de marcas) mediante un formulario largo, con checkboxes, inputs numéricos para el orden y sin vista previa. El resto de la página pública vive **hardcodeado en vistas y controladores** o en `config/carwash.php`: portada (hero, CTAs, videos de fondo), franja de invitación, sellos de confianza, "Quiénes somos" completo (historia, misión, visión, valores, equipo), textos de legales, navegación, pie de página, horarios, contacto, SEO y favicon.

La propuesta es evolucionar a un **editor por bloques con vista previa en vivo y flujo borrador → publicar**, con:

- **Menos tecnicismos:** nada de números de orden ni claves; listas que se arrastran, interruptores con explicación del impacto, textos con contador y ejemplos.
- **Control real:** desde el panel se administran identidad, portada, secciones, vitrina (servicios, productos, categorías, marcas), institucional, contacto/horarios, navegación, legales y SEO.
- **Seguridad de diseño:** catálogo cerrado de bloques aprobados (no un constructor libre); el diseño público se mantiene consistente y accesible.
- **Sin miedo a romper:** borrador, vista previa, publicación explícita, historial y "deshacer".
- **Rendimiento y auditoría:** lectura cacheada por versión publicada y registro de quién publicó qué.

Se plantea en **fases** (0 a 5) para entregar valor desde la primera semana y no bloquear el resto del sistema.

---

## 2. Objetivo, alcance y principios

### 2.1 Qué buscamos

1. Que una persona **sin conocimientos técnicos** pueda cambiar la web en menos de 5 minutos y con confianza.
2. Que **nada importante quede hardcodeado**: si el negocio cambia teléfono, horario, equipo, portada o legales, se cambia desde el panel.
3. Que el panel **enseñe** mientras se usa: qué es cada sección, dónde se ve, qué pasa si la ocultas y cómo se verá en celular.
4. Que el sitio **nunca quede a medio publicar** ni con un diseño roto por un cambio de contenido.

### 2.2 Principios de producto (didáctico, no técnico)

| Principio | Aplicación concreta |
|---|---|
| **Ver antes de guardar** | Vista previa real al costado, con selector de dispositivo. |
| **Borrador y publicar** | Los cambios no se ven en la web hasta pulsar "Publicar". |
| **Una cosa por pantalla** | Secciones claras; opciones avanzadas plegadas. |
| **Arrastrar, no numerar** | Orden por arrastre (con alternativa de teclado), nunca "orden: 10". |
| **Explicar el impacto** | Microcopy: "Se verá debajo de las marcas, en la portada". |
| **Nada irreversible** | Historial, "Deshacer" tras publicar y "Restaurar sugerido". |
| **Catálogo cerrado de bloques** | El usuario controla contenido y orden, no la maquetación. |
| **Accesible por defecto** | Teclado, foco visible, `aria-live` al mover, contraste y textos alternativos. |
| **Móvil primero en la web, escritorio para editar** | En celular se ofrecen ediciones rápidas; el ordenamiento fino se hace en escritorio. |

### 2.3 Fuera de alcance (por ahora)

- Constructor libre de páginas (tipo Elementor/Webflow).
- Multi-idioma, multi-sucursal y e-commerce propio (el carrito actual es de cotización).
- Edición de código, CSS o HTML libre.
- Cambio de plantilla/diseño completo desde el panel (sí se podrá elegir entre variantes aprobadas en fases futuras).

---

## 3. Diagnóstico del estado actual

### 3.1 Qué es editable hoy

| Módulo | Qué controla | Cómo |
|---|---|---|
| **Contenido de la web** (`contenido-web`) | 4 toggles de inicio, 1 toggle de mosaico, 6 textos cortos (títulos/intros) y 1 URL de YouTube | Formulario único, checkboxes + inputs, sin vista previa |
| **Servicios** | Nombre, descripción, precio, imagen, ícono, orden, activo, cobro por unidad | CRUD del panel + toggle AJAX |
| **Productos** | Nombre, foto, precio, stock, categoría, marca, activo | CRUD del panel |
| **Categorías** | Nombre y descripción; el slug se genera solo | CRUD del panel |
| **Marcas** | Nombre, descripción y foto | CRUD del panel |
| **Tipos de vehículo** | Precio base de lavado (usado en web/IA/chatbot) | CRUD del panel |
| **Métodos de pago** | Catálogo interno; el chatbot los cita | CRUD del panel |

### 3.2 Inventario de datos dinámicos de la web pública

Leyenda: **Editable hoy** → ✅ sí · 🟡 parcial · ❌ no. **Prioridad** → P0 (MVP), P1, P2, P3.

#### Globales (todas las páginas)

| Elemento | Dónde se ve | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|---|
| Nombre del negocio | Header, footer, legales, correos, chatbot | `config/carwash.php` | ❌ | Identidad del negocio | P0 |
| Logo del navbar | Header | `public/images/logo_chinito.png` (archivo fijo) | ❌ | Identidad → logo (subida + recorte + vista) | P0 |
| Favicon | Pestaña del navegador | Archivos en `public/` | ❌ | Identidad → favicon (generado del logo) | P1 |
| Barra de anuncios (horario + teléfono) | Encima del header | `config/carwash.php` | ❌ | Horario + contacto | P0 |
| Teléfono, WhatsApp, WhatsApp de cotización, correo | Header, footer, botón flotante, cotiza, chatbot | `config/carwash.php` | ❌ | Contacto | P0 |
| Dirección | Chatbot y legales | `config/carwash.php` | ❌ | Contacto (con enlace a mapa) | P1 |
| Horario (texto + horas de apertura/cierre + excepciones) | Barra de anuncios, chatbot, legales | `config/carwash.php` | ❌ | Horario por día + feriados | P0 |
| Redes sociales | Footer | `config/carwash.php` | ❌ | Identidad → redes | P1 |
| Menú principal (labels, orden, visibilidad, submenú Productos) | Navbar escritorio y móvil | Vista `header.blade.php` | ❌ | Navegación | P1 |
| Botón flotante de WhatsApp (mensaje precargado) | Todas las páginas | Vista + config | 🟡 | Contacto → mensaje | P1 |
| Sellos de confianza (4 íconos) | Todas las páginas | Partial hardcodeado | ❌ | Bloque global "Sellos" | P1 |
| Footer: frase, columnas de enlaces, legal, copyright | Footer | Vista hardcodeada + config | 🟡 | Pie de página | P1 |
| Chatbot: activo, saludo, mensaje de derivación | Widget público | `config/chatbot.php` + vista | ❌ | Asistente | P2 |
| Aviso de cookies / consentimiento | — | No existe | — | Legal | P2 |
| Modo mantenimiento | — | No existe | — | Publicación | P2 |
| SEO global (nombre del sitio, imagen al compartir) | `<head>` | Vista | ❌ | SEO global | P1 |

#### Inicio (`/`)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| Video/imagen de fondo del hero | URL de Pexels hardcodeada | ❌ | Hero → fondo (video/imagen) | P0 |
| Badge superior del hero | Texto hardcodeado | ❌ | Hero → distintivo | P0 |
| Título del hero (con palabra destacada) | Hardcodeado | ❌ | Hero → título | P0 |
| Subtítulo del hero | Hardcodeado | ❌ | Hero → subtítulo | P0 |
| CTA principal ("Reservar mi lavado", hoy `href="#"`) | Hardcodeado | ❌ | Hero → botón (texto + destino) | P0 |
| CTA secundario ("Ver servicios") | Hardcodeado | ❌ | Hero → botón | P1 |
| Orden de secciones del inicio | Código | ❌ | Arrastrar secciones | P1 |
| Marcas: visibilidad + título + selección + orden | Panel (parcial) | 🟡 | Bloque marcas + curaduría DnD | P0 |
| Servicios: visibilidad | Panel | ✅ | Mantener + explicar | P0 |
| Servicios: textos (eyebrow, título, intro) | Hardcodeados | ❌ | Bloque servicios | P1 |
| Servicios: cuáles 3 se muestran | Primeros 3 por orden | 🟡 | Selección curada + orden | P1 |
| Franja de invitación con video: título, texto, 3 botones, fondo | Hardcodeado | ❌ | Bloque "Franja CTA" | P1 |
| Productos destacados: visibilidad | Panel | ✅ | Mantener | P0 |
| Productos destacados: textos | Hardcodeados | ❌ | Bloque productos | P1 |
| Productos destacados: cuáles 6 | Últimos 6 creados | 🟡 | Selección curada + orden | P1 |
| Video "último proyecto": visibilidad + URL | Panel | ✅ | Mantener + textos editables | P1 |
| Sellos de confianza | Hardcodeado | ❌ | Bloque sellos | P1 |
| FAQ / testimonios / promociones | No existen | — | Bloques nuevos | P2 |

#### Servicios (`/nuestros-servicios`)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| H1 "Nuestros servicios" | Hardcodeado | ❌ | Editor de cabecera | P1 |
| Intro de cabecera | Panel (`servicios_intro`) | ✅ | Editor visual | P0 |
| Eyebrow "Servicios" | Hardcodeado | ❌ | Editor | P2 |
| Título de sección | Panel (`servicios_titulo`) | ✅ | Editor visual | P0 |
| Párrafo bajo el título | Hardcodeado | ❌ | Editor | P1 |
| Tarjetas: nombre, descripción, precio, imagen, ícono, orden, activo | Módulo Servicios | ✅ | Enlazar y permitir ordenar desde el editor | P1 |
| Calculadora de tiempo (IA): textos y activación | `config/ia.php` | ❌ | Opciones avanzadas | P2 |
| Modal de servicio (textos y WhatsApp) | Hardcodeado + BD | 🟡 | Editor | P2 |
| Estado vacío | Hardcodeado | ❌ | Editor | P2 |

#### Productos (`/nuestros-productos`, categoría, marca y detalle)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| H1 e intro | Panel | ✅ | Editor visual | P0 |
| Mosaico visible | Panel | ✅ | Mantener | P0 |
| Categorías del mosaico: cuáles y en qué orden | Automático (con productos activos, por nombre) | 🟡 | Ordenar, ocultar y destacar | P1 |
| Ícono e imagen de la categoría | Derivado del slug / primer producto | ❌ | Elegir ícono e imagen | P2 |
| Tarjetas de producto (foto, precio, stock) | Módulo Productos | ✅ | Mantener | P0 |
| Detalle de producto: CTA y textos | Hardcodeado | ❌ | Editor | P2 |
| Filtros y orden por defecto en el listado | Hardcodeado | ❌ | Opciones avanzadas | P2 |
| Estados vacíos y mensajes | Hardcodeados | ❌ | Editor | P3 |

#### Marcas (`/nuestras-marcas`)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| H1 e intro | Panel | ✅ | Editor visual | P0 |
| Marcas visibles y su orden | Panel (JSON + números) | 🟡 | Arrastrar con miniaturas | P0 |
| Logo de cada marca / respaldo de texto | Módulo Marcas | ✅ | Mantener + texto alternativo | P1 |
| Página filtrada por marca (`?marca=`) | Consulta | — | Sin cambios | — |

#### Quiénes somos (`/quienes-somos`)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| H1 e intro | Hardcodeados | ❌ | Editor de página | P0 |
| "Nuestra empresa": eyebrow, título y 3 párrafos | Hardcodeados | ❌ | Bloque historia | P0 |
| Misión y visión (textos) | Hardcodeados en el controlador | ❌ | Bloque misión/visión | P0 |
| Imágenes de misión y visión | `config/carwash.php` | ❌ | Bloque misión/visión | P0 |
| Cita destacada | Hardcodeada | ❌ | Bloque cita | P1 |
| Valores (4): título, detalle, ícono | Hardcodeados en el controlador | ❌ | Lista ordenable + selector de ícono | P1 |
| Equipo: encabezados y 4 personas (nombre, rol, detalle, foto, ícono) | Hardcodeados en el controlador | ❌ | Lista ordenable + subida de foto | P1 |
| CTA de WhatsApp del equipo | Vista + config | 🟡 | Contacto | P1 |

#### Contacto (`/cotiza`)

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| H1 e intro largo | Hardcodeados | ❌ | Editor de página | P0 |
| Título e intro del formulario | Hardcodeados | ❌ | Editor | P1 |
| Campos y textos de ayuda | Hardcodeados | ❌ | Opciones avanzadas | P2 |
| Botón y microcopy legal | Hardcodeado + config | 🟡 | Editor | P1 |
| Número que recibe la cotización | `config/carwash.php` | ❌ | Contacto | P0 |
| Límite de envíos por visitante | `config/carwash.php` | ❌ | Opciones avanzadas | P2 |

#### Legales

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| Términos y condiciones | Vista hardcodeada | ❌ | Editor con texto enriquecido controlado | P2 |
| Privacidad y cookies | Vista hardcodeada | ❌ | Ídem | P2 |
| Libro de reclamaciones | Vista hardcodeada | ❌ | Ídem | P2 |
| Razón social / RUC / fecha de actualización | No existen | — | Variables reutilizables | P1 |

#### Búsqueda, SEO y compartir

| Elemento | Fuente actual | Editable | Control propuesto | Prioridad |
|---|---|---|---|---|
| Placeholder del buscador | Hardcodeado | ❌ | Navegación | P2 |
| Página de resultados: textos y sin resultados | Hardcodeados | ❌ | Editor | P2 |
| Título y descripción SEO por página | Hardcodeados | ❌ | SEO por página | P1 |
| Imagen al compartir (Open Graph) | No definida | ❌ | SEO | P1 |
| `sitemap.xml` / `robots.txt` | `robots.txt` estático | ❌ | SEO técnico | P2 |
| Favicon / iconos de app | Archivos | ❌ | Identidad | P1 |

### 3.3 Problemas del módulo actual

**De experiencia (lo que siente el usuario):**

1. **No sabe dónde se ve lo que edita.** No hay vista previa ni referencia visual; tiene que abrir la web en otra pestaña y adivinar.
2. **Todo o nada.** Un solo botón "Guardar cambios" para 13 claves; no puede guardar una sección y seguir.
3. **Lenguaje técnico.** "Mostrar mosaico", "curaduría", "orden: 2", números y casillas sin explicación.
4. **Checkboxes sin contexto.** No se ve el estado real de la sección ni su impacto ("si la ocultas, tu portada queda sin marcas").
5. **Curaduría de marcas incómoda.** Checkbox + número + flechas; no se ve el logo; las marcas no seleccionadas se mezclan con las seleccionadas.
6. **Sin "deshacer".** Un cambio publicado no se puede revertir sin ayuda técnica.
7. **Sin borrador.** Quien edita tiene miedo de que un cambio a medias se vea en vivo.
8. **Sin ayuda.** No hay ejemplos, contadores ni mensajes que guíen.
9. **Mezcla de responsabilidades.** Textos de páginas, videos y marcas en la misma pantalla, sin jerarquía por página.
10. **No escala.** Cada texto nuevo exige tocar código (`DEFAULTS` + controlador + vista + tests).

**Técnicos:**

1. Tabla `contenido_web` plana (`clave`, `valor`, `tipo`): no admite listas, imágenes, borradores ni versiones.
2. El `update()` recorre `DEFAULTS` y **sobrescribe todo**; no hay guardado parcial ni concurrencia.
3. `marcas_web` como JSON con `{marca_id, orden}`; el orden numérico es frágil y no se audita con detalle.
4. Sin capa de medios: imágenes por URL (Cloudinary) o archivos fijos en `public/`.
5. Sin vista previa ni `noindex` para borradores.
6. Un único permiso (`acceso-contenido-web`) para todo; no se distingue quien edita de quien publica.
7. La auditoría registra una acción genérica; no hay historial de versiones ni "quién publicó".
8. Varios textos y datos viven en el controlador (`quienesSomos`) o en vistas, lo que impide testear contenido y reutilizarlo (chatbot, PDFs, correos).
9. El caché es por request; no hay invalidación al publicar (hoy no hace falta, pero lo hará).
10. La vista no tiene estados de error por sección ni `old()` consistente en todas las claves.

### 3.4 Casos reales que hoy duelen

- **Cambiar el WhatsApp de cotización**: requiere editar `.env` y reiniciar; el dueño del negocio no puede.
- **Sumar a una persona al equipo**: hay que editar `PaginaInicioController::quienesSomos()` con una URL de Cloudinary a mano.
- **Ocultar un servicio**: se hace en otro módulo; el editor de contenido no lo muestra ni lo explica.
- **Actualizar el horario**: solo por `.env`; además el chatbot y la barra de anuncios pueden quedar desalineados.
- **Publicar una promo en la portada**: no existe el bloque; hay que tocar la vista.
- **Cambiar el título SEO de la página de productos**: hardcodeado en la vista.

---

## 4. Visión del producto: "Estudio del sitio"

### 4.1 Flujo mental del usuario

```
Entrar a "Mi sitio"
      │
      ├── Ver el estado (publicado / con cambios / oculto / programado)
      │
      ├── Elegir una página  ──►  Editor con vista previa
      │                              │
      │                              ├── Editar textos, imágenes, botones
      │                              ├── Mostrar/ocultar y ordenar secciones
      │                              ├── Elegir servicios/productos/marcas
      │                              └── Ver en celular / escritorio
      │
      ├── Guardar borrador (automático)
      ├── Vista previa (enlace privado)
      └── Publicar  ──►  Web actualizada + historial + "Deshacer"
```

### 4.2 Roles y permisos propuestos

| Permiso | Puede | Uso típico |
|---|---|---|
| `ver-sitio-web` | Entrar, ver estado y previsualizar borradores | Dueño, marketing |
| `editar-sitio-web` | Editar borradores y subir medios | Community manager |
| `publicar-sitio-web` | Publicar, programar, restaurar versiones | Administrador |

Compatibilidad: `acceso-contenido-web` sigue existiendo y equivale a los tres permisos para no romper roles actuales. El rol `Administrador` conserva el bypass global.

### 4.3 Mapa de pantallas

```
Sitio web
├── Mi sitio (dashboard)
│   ├── Estado del sitio + checklist de calidad
│   ├── Tarjetas por página (con miniatura y estado)
│   └── Accesos rápidos: Ver web · Vista previa · Historial
├── Inicio
│   ├── Portada (hero)
│   ├── Secciones (arrastrar, ocultar)
│   └── Bloques: marcas, servicios, franja CTA, productos, video, sellos
├── Servicios
│   ├── Cabecera y textos
│   └── Servicios destacados (elegir y ordenar)
├── Productos
│   ├── Cabecera y textos
│   ├── Mosaico visible + orden de categorías
│   └── Productos destacados (elegir y ordenar)
├── Marcas
│   ├── Cabecera y textos
│   └── Marcas visibles (arrastrar)
├── Quiénes somos
│   ├── Historia, misión y visión, cita
│   ├── Valores (arrastrar)
│   └── Equipo (arrastrar, fotos)
├── Contacto
│   ├── Textos de la página
│   ├── Canales y mensajes de WhatsApp
│   └── Horario y excepciones
├── Navegación y pie
├── Legales
├── SEO y compartir
└── Ajustes de publicación (historial, programar, mantenimiento)
```

#### Wireframe — "Mi sitio"

```
┌──────────────────────────────────────────────────────────────────────┐
│  Sitio web / Mi sitio                            [Ver mi sitio] [⋯]  │
├──────────────────────────────────────────────────────────────────────┤
│  Tu sitio está publicado.          3 cambios sin publicar            │
│  ████████████████████████████░  80% completo                         │
│  [ Completar datos del negocio ]  [ Ver vista previa ]  [ Publicar ] │
├──────────────────────────────────────────────────────────────────────┤
│  ┌───────────────┐ ┌───────────────┐ ┌───────────────┐               │
│  │  Inicio       │ │  Servicios    │ │  Quiénes somos│               │
│  │  [miniatura]  │ │  [miniatura]  │ │  [miniatura]  │               │
│  │  Publicado ✓  │ │  Borrador •   │ │  Oculto —     │               │
│  │  [Editar]     │ │  [Editar]     │ │  [Editar]     │               │
│  └───────────────┘ └───────────────┘ └───────────────┘               │
├──────────────────────────────────────────────────────────────────────┤
│  Recomendaciones                                                     │
│  • Tu portada no tiene imagen propia (se usa un video de stock).     │
│  • 2 servicios no tienen foto.                 [Revisar servicios]   │
│  • Falta la imagen para compartir en WhatsApp.  [Configurar SEO]     │
└──────────────────────────────────────────────────────────────────────┘
```

#### Wireframe — Editor con vista previa

```
┌──────────────────────────────────────────────────────────────────────┐
│ ← Inicio        [Escritorio | Celular]   ● Cambios sin publicar      │
│                                          [Vista previa] [Publicar]   │
├───────────────┬──────────────────────────────────┬───────────────────┤
│ SECCIONES     │        VISTA PREVIA (iframe)     │  Editar bloque    │
│               │                                  │                   │
│ ⠿ Portada  👁 │  ┌────────────────────────────┐  │  Portada          │
│ ⠿ Marcas   👁 │  │  [video de fondo]          │  │  ─────────────    │
│ ⠿ Servicios👁 │  │  "Tu auto merece..."       │  │  Fondo            │
│ ⠿ Franja   👁 │  │  [Reservar] [Ver servicios]│  │  [ Cambiar ]      │
│ ⠿ Productos👁 │  └────────────────────────────┘  │  Título           │
│ ⠿ Video    👁 │  ┌────────────────────────────┐  │  [...............]│
│ ⠿ Sellos   👁 │  │  marcas                    │  │  58/90            │
│               │  └────────────────────────────┘  │  Botón principal  │
│ + Agregar     │                                  │  Texto [........] │
│   sección     │                                  │  Ir a   [........] │
└───────────────┴──────────────────────────────────┴───────────────────┘
```

---

## 5. Modelo de datos propuesto

### 5.1 Estrategia: compatibilidad + documentos por página

No conviene un "big bang". Propuesta híbrida en 3 capas:

1. **`contenido_web` (se conserva):** claves globales simples y banderas. Se le agrega `valor_borrador` y `publicado_en` para que también tenga borrador/publicación.
2. **`sitio_paginas` (nueva):** un registro por página del sitio (`inicio`, `servicios`, `productos`, `marcas`, `quienes-somos`, `cotiza`, `legal.terminos`, …). Guarda el documento completo en `publicado` (JSON) y `borrador` (JSON), más `version`, `publicado_en`, `updated_by`.
3. **Tablas de apoyo:** `sitio_versiones` (historial), `sitio_medios` (biblioteca), y columnas aditivas en entidades existentes (`categorias.visible_web`, `categorias.orden`, `categorias.icono`, `categorias.imagen`; `marcas.visible_web`, `marcas.orden`; `equipo_web` si se opta por entidad propia).

Ventajas:

- **Publicación atómica por página:** se copia un documento completo; no quedan mitades.
- **Versionado y rollback** sencillos (snapshot JSON).
- **Vista previa** = leer `borrador`; web pública = leer `publicado`.
- **Migración gradual:** si una página no tiene documento, se sigue usando `contenido_web` + defaults actuales. Cero regresiones.
- **Caché por versión:** `sitio:pagina:{slug}:v{n}`.

### 5.2 Tablas y columnas

```sql
-- Documento por página (borrador + publicado)
sitio_paginas
  id
  slug            string(60) unique          -- inicio, servicios, quienes-somos...
  nombre          string(80)                 -- etiqueta visible en el panel
  publicado       json nullable
  borrador        json nullable
  version         unsignedInteger default 0  -- sube al publicar
  publicado_en    timestamp nullable
  updated_by      foreignId users nullable
  timestamps

-- Historial de publicaciones
sitio_versiones
  id
  sitio_pagina_id foreignId
  version         unsignedInteger
  snapshot        json                       -- documento publicado completo
  user_id         foreignId nullable
  motivo          string(120)                -- "Publicación", "Restauración"...
  created_at

-- Biblioteca de medios
sitio_medios
  id
  disco           string(20)                 -- cloudinary | public
  url             string(500)
  public_id       string(200) nullable
  alt             string(160) nullable
  ancho, alto     unsignedInteger nullable
  mime            string(40)
  bytes           unsignedInteger
  subido_por      foreignId users nullable
  timestamps

-- Ajustes globales (identidad, contacto, horario, navegación, pie, SEO global)
sitio_ajustes
  id
  clave           string(60) unique
  valor           json
  borrador        json nullable
  timestamps

-- Opcional: equipo de la web (desacoplado de planillas)
equipo_web
  id
  trabajador_id   foreignId nullable (opcional)
  nombre          string(80)
  rol             string(80)
  detalle         text nullable
  foto_media_id   foreignId sitio_medios nullable
  icono           string(30) nullable
  visible         boolean default true
  orden           unsignedInteger default 0
  timestamps
```

> **Alternativa considerada:** una sola tabla clave/valor con JSON. Se descarta para páginas porque el reordenamiento y la publicación atómica se vuelven frágiles y difíciles de auditar. Se mantiene para ajustes simples.

### 5.3 Registro de bloques (`BloqueRegistry`)

Cada tipo de bloque declara metadatos y campos; el formulario del panel se **genera** a partir de esa definición. Esto evita repetir vistas y mantiene consistencia.

```php
// app/Services/Sitio/Bloques/Hero.php (ejemplo conceptual)
[
    'tipo'        => 'hero',
    'etiqueta'    => 'Portada',
    'descripcion' => 'La primera pantalla que ve el visitante.',
    'icono'       => 'portada',
    'max'         => 1,
    'campos'      => [
        'fondo'     => ['tipo' => 'media',   'etiqueta' => 'Fondo', 'ayuda' => 'Video o imagen de fondo.', 'formatos' => ['mp4', 'jpg', 'png']],
        'distintivo'=> ['tipo' => 'texto',   'etiqueta' => 'Frase superior', 'max' => 60],
        'titulo'    => ['tipo' => 'texto',   'etiqueta' => 'Título', 'max' => 90, 'resaltado' => true],
        'subtitulo' => ['tipo' => 'texto',   'etiqueta' => 'Subtítulo', 'max' => 160],
        'boton_1'   => ['tipo' => 'enlace',  'etiqueta' => 'Botón principal', 'destinos' => 'rutas'],
        'boton_2'   => ['tipo' => 'enlace',  'etiqueta' => 'Botón secundario', 'destinos' => 'rutas'],
    ],
]
```

Tipos de campo previstos:

| Campo | Uso | UI del panel |
|---|---|---|
| `texto` | Títulos, frases cortas | Input con contador y vista de una línea |
| `textoLargo` | Párrafos | Textarea con contador |
| `textoRico` | Legales, historia | Editor mínimo (negrita, listas, enlaces) con barra simple y sanitización |
| `booleano` | Mostrar/ocultar | Interruptor con estado y explicación |
| `enlace` | Botones y menús | Selector de destino: página interna / WhatsApp / URL externa |
| `media` | Imágenes y videos | Selector con subida, biblioteca, recorte y texto alternativo |
| `select` | Variantes aprobadas | Selector visual (tarjetas) |
| `icono` | Valores, sellos, servicios | Galería de íconos con nombres claros |
| `lista` | Valores, sellos, FAQ, equipo | Editor de filas con arrastre, "agregar", "duplicar", "eliminar" |
| `referencia` | Servicios/productos/marcas | Buscador con miniaturas y selección múltiple ordenable |
| `horario` | Atención | Editor por día + excepciones |

### 5.4 Borrador, publicación y versiones

- Toda edición escribe en `borrador` (autoguardado con debounce).
- **Vista previa:** URL firmada temporal (`/sitio-web/preview/{slug}?token=…`), `noindex`, banner de "Estás viendo un borrador".
- **Publicar:** transacción que copia `borrador → publicado`, incrementa `version`, guarda snapshot en `sitio_versiones`, limpia caché y audita.
- **Descartar cambios:** `borrador = publicado` con confirmación y opción "Deshacer" (se conserva el descartado en memoria del navegador por unos minutos).
- **Historial:** últimas 20 versiones con fecha, autor y resumen de cambios; botón "Restaurar esta versión" (crea un nuevo borrador con ese contenido).
- **Programar publicación** (fase opcional): `publicar_en` + comando programado de Laravel; el panel muestra "Se publicará el 30/11 a las 09:00".

### 5.5 Medios

- Subida a Cloudinary (patrón ya usado por productos, servicios y marcas) con:
  - validación de MIME/tamaño, límite por archivo y por usuario;
  - texto alternativo obligatorio (accesibilidad y SEO);
  - transformaciones de entrega (`q_auto`, `f_auto`, ancho según uso);
  - recorte guiado para logo/portada con vista previa en escritorio y celular.
- Biblioteca reutilizable ("Usar una imagen existente").
- Para el logo: recorte, versión para fondo oscuro si hace falta, generación automática de favicon.

### 5.6 Compatibilidad y migración

1. Crear `sitio_paginas` y sembrar un documento inicial por página **con los textos actuales** (incluidos los hardcodeados), de modo que la primera publicación no cambie nada visualmente.
2. `SitioWebService` lee `publicado` si existe; si no, cae a `contenido_web` + defaults actuales.
3. Los toggles actuales siguen funcionando hasta que el editor nuevo esté activo (feature flag `sitio_web_v2`).
4. Migrar `config/carwash.php` a `sitio_ajustes` con **precedencia BD > config/env** para datos de negocio; las credenciales (API keys) permanecen en `.env`.
5. Migrar la curaduría `marcas_web` a columnas `visible_web`/`orden` cuando se implemente el arrastre; mantener lectura del JSON como respaldo.

---

## 6. Funcionalidades por pantalla

### 6.1 "Mi sitio" (dashboard)

**Propósito:** responder en 5 segundos: ¿cómo está mi web y qué me falta?

- Encabezado con estado global: **Publicado** / **Con cambios sin publicar** / **En borrador** / **Programado**.
- Progreso de configuración (checklist):
  1. Datos del negocio completos.
  2. WhatsApp verificado.
  3. Logo y portada propios.
  4. Al menos 3 servicios con foto.
  5. Al menos 1 producto activo.
  6. Un video o imagen en "Nuestro trabajo".
  7. Título y descripción SEO por página.
  8. Legales con fecha de actualización.
- Tarjetas por página con miniatura (captura real), estado y acciones: **Editar**, **Ver**, **Ocultar**, **Duplicar** (no), **Historial**.
- "Recomendaciones" accionables (no técnicas): "Tu portada usa un video de stock", "2 servicios no tienen foto", "La imagen para compartir en WhatsApp está vacía".
- Botones principales: **Ver mi sitio**, **Vista previa**, **Publicar cambios**.

**Microcopy de estado:** "Tienes 3 cambios guardados como borrador. La web sigue mostrando la versión publicada."

### 6.2 Editor de página

**Estructura de 3 columnas (escritorio):**

1. **Secciones:** lista ordenable con arrastre, ícono, nombre y ojo de visibilidad. "Agregar sección" abre un catálogo con tarjetas explicativas y previsualización.
2. **Vista previa:** iframe real de la página (no una maqueta), con selector escritorio/celular, zoom y "Abrir en pestaña". Al hacer clic en un bloque de la vista previa, se selecciona en el inspector.
3. **Inspector:** formulario generado del bloque seleccionado, con etiquetas claras, ayudas y contadores. Opciones avanzadas plegadas.

**Barra superior fija:**
- Nombre de la página + estado.
- `[Vista previa]` `[Publicar]` y menú `⋯` (Descartar cambios, Historial, Ocultar página).
- Indicador "Guardando…" / "Guardado hace un momento".

**Interacciones clave:**
- **Autoguardado** con debounce (≈800 ms) y aviso si se pierde conexión.
- **Cambios sin publicar:** contador por página y global; al salir, diálogo con tres opciones: "Publicar", "Seguir editando", "Salir y descartar".
- **Deshacer/Rehacer** local (últimos 20 cambios).
- **Edición en contexto:** doble clic en un texto de la vista previa abre el campo correspondiente con el cursor.
- **Atajos:** `Ctrl/Cmd + S` guarda borrador; `Ctrl/Cmd + Enter` publica (con confirmación).

### 6.3 Inicio (bloques y orden)

| Bloque | Qué controla | Notas UX |
|---|---|---|
| **Portada (hero)** | Fondo (video/imagen), distintivo, título (con palabra resaltada), subtítulo, 2 botones | Vista previa en vivo; "usar video sugerido" como opción segura |
| **Marcas** | Visible, título, selección y orden | Arrastrar logos; "mostrar todas" por defecto |
| **Servicios destacados** | Visible, eyebrow, título, intro, selección de hasta 3 y orden | Buscador con miniaturas; fallback: primeros por orden |
| **Franja CTA** | Fondo, título, texto, 3 botones (texto + destino) | Permite ocultar la franja completa |
| **Productos destacados** | Visible, eyebrow, título, selección de hasta 6 y orden | Fallback: últimos activos |
| **Nuestro trabajo (video)** | Visible, eyebrow, título, URL de YouTube | Miniatura automática; validación amigable |
| **Sellos de confianza** | Lista de 4 (ícono, título, detalle), visible por página | Ordenable; "restaurar los 4 sugeridos" |
| **FAQ / Testimonios / Promoción** | Nuevos bloques opcionales | Fase posterior |

**Orden de secciones:** arrastrar; botón "Restaurar orden sugerido" (portada → marcas → servicios → franja → productos → video → sellos). Al ocultar la última sección con contenido, aviso: "Tu portada quedaría con solo el hero. ¿Continuar?".

### 6.4 Vitrina: servicios, productos, categorías y marcas

**Servicios destacados (inicio):**
- Buscador con miniatura, nombre, precio y estado.
- Máximo 3; el resto se muestra como "no destacado" con opción "Destacar".
- Arrastrar para ordenar; "Quitar de la portada".
- Enlace directo a "Editar servicio" (módulo existente) sin duplicar la gestión de precios.
- Si no hay selección: se usan los primeros 3 activos por orden (comportamiento actual, explicado).

**Productos destacados (inicio):**
- Igual que servicios, máximo 6.
- Filtro por categoría/marca y buscador.
- Aviso si un producto destacado se agota: "Este producto está agotado; la web mostrará 'Agotado'". No se quita solo.
- Fallback automático: últimos activos.

**Categorías (mosaico de productos):**
- Lista con arrastre y visibilidad (`visible_web`).
- Imagen de portada del tile: "usar la foto del primer producto" (por defecto) o elegir una.
- Ícono elegible de una galería con nombres claros ("aceite", "filtro", "freno"…), en vez de derivarlo del slug.
- Contador de productos activos por categoría.
- Aviso: si una categoría no tiene productos activos, se indica que no se publicará aunque esté visible.

**Marcas:**
- Grilla con logos reales, arrastrar para ordenar, interruptor de visibilidad por marca.
- "Ordenar automáticamente (A-Z)", "Mostrar todas", "Ocultar todas".
- Buscador; estado vacío con enlace a "Agregar marca".

### 6.5 Quiénes somos

- **Historia:** eyebrow, título y párrafos (texto enriquecido mínimo). "Restaurar texto sugerido".
- **Misión y visión:** dos tarjetas con texto e imagen; imagen con recorte 16:10 y texto alternativo.
- **Cita:** una línea + autor opcional. Se puede ocultar.
- **Valores:** lista ordenable; cada fila con ícono (galería), título y detalle; máximo sugerido 6; "Agregar valor".
- **Equipo:** lista ordenable con foto circular, nombre, rol, descripción e ícono; "Agregar persona"; opción "vincular a trabajador" (opcional) para no duplicar datos; si no hay foto, se muestran iniciales.
- **Encabezados de sección:** textos editables (eyebrow/título/intro).
- **CTA de WhatsApp:** texto del botón y mensaje precargado.

### 6.6 Identidad, contacto y horario

**Identidad:**
- Nombre comercial, razón social y RUC (para legales), logo (claro/oscuro), favicon generado, frase corta (tagline), correo, teléfono, WhatsApp principal y de cotización, dirección y enlace de mapa, redes sociales.
- Vista previa del header y footer con los datos aplicados.

**Horario:**
- Editor por día (abierto/cerrado, hora inicio/fin), con opción "cerrado por feriado" para fechas puntuales.
- Texto público generado automáticamente ("Lun–Sáb · 7:00 a.m. – 6:00 p.m.") con opción de sobrescribirlo.
- Consistencia: el chatbot y la barra de anuncios leen la misma fuente.
- Zona horaria fija `America/Lima` (regla del proyecto).

**Botones de WhatsApp:**
- Mensaje precargado por contexto (general, cotización, equipo, servicio).
- Botón "Probar enlace" que abre WhatsApp con el mensaje de muestra.
- Validación de formato (país + número) con ejemplo.

### 6.7 Navegación y pie de página

- **Menú principal:** lista ordenable de enlaces; cada uno con etiqueta visible, destino (página interna, ancla, WhatsApp o URL externa validada), visibilidad y submenú (para Productos: categorías automáticas o seleccionadas).
- Restricción: no permite enlaces a rutas del panel; destinos internos desde una lista aprobada (evita errores y enlaces roto).
- Vista previa del navbar (escritorio y móvil).
- **Pie de página:** frase de marca, columnas de enlaces (hasta 3), legales, copyright (año automático) y redes.
- "Restaurar navegación sugerida".

### 6.8 Legal

- Tres páginas: Términos, Privacidad y cookies, Libro de reclamaciones.
- Editor de texto enriquecido **controlado** (negrita, cursiva, listas, enlaces, títulos) con sanitización estricta.
- Variables insertables: `{{negocio}}`, `{{razon_social}}`, `{{ruc}}`, `{{email}}`, `{{telefono}}`, `{{direccion}}`, `{{horario}}`, `{{ultima_actualizacion}}`.
- "Última actualización" automática al publicar (o manual).
- "Restaurar texto base" (versión legal inicial revisada).
- Vista previa con el mismo diseño público.

### 6.9 SEO y compartir

- Por página: título (≤60), descripción (≤160), imagen al compartir, `robots` (index/noindex), canonical automático.
- Contadores y **vista previa tipo Google** y **tarjeta de WhatsApp/Facebook**.
- Validaciones amigables: "El título se cortará en Google a partir de 60 caracteres".
- Global: nombre del sitio, imagen por defecto, verificaciones (opcional), sitemap.
- Generación de `sitemap.xml` con páginas públicas visibles y `robots.txt` administrable (con cuidado: mantener bloqueo de `/panel`).
- `noindex` automático en borradores y previews.

### 6.10 Publicación, historial y calidad

- **Publicar:** resumen de cambios ("Inicio: 3 cambios · Servicios: 1 cambio"), confirmación y publicación atómica.
- **Historial:** lista de versiones con autor, fecha y resumen; "Ver" y "Restaurar".
- **Programar:** fecha/hora + zona `America/Lima`; estado "Programado" y opción de cancelar.
- **Deshacer:** toast tras publicar con "Deshacer" durante 10 segundos (restaura la versión anterior creando una nueva).
- **Checklist de calidad** (no bloqueante):
  - imágenes sin texto alternativo;
  - textos que se cortarán en móvil;
  - enlaces vacíos (`#`);
  - WhatsApp con formato inválido;
  - páginas públicas sin SEO;
  - secciones visibles sin contenido.
- **Modo mantenimiento** (opcional): activar con mensaje y permitir vista previa a administradores.

---

## 7. Patrones UI/UX aplicados

| Técnica | Cómo se aplica | Ejemplo concreto |
|---|---|---|
| **Drag & drop accesible** | Arrastre con mouse/táctil + flechas y `aria-live` | "Servicios movido a la posición 2 de 3" |
| **Manipulación directa** | Vista previa real; clic en un bloque lo selecciona | Doble clic en el título del hero abre su campo |
| **Revelación progresiva** | Lo básico visible; avanzado plegado | "Opciones avanzadas: tamaño, alineación, animación" |
| **Autoguardado + publicar** | Borrador continuo, publicación explícita | "Guardado hace un momento" / "Publicar 3 cambios" |
| **Deshacer en lugar de confirmar** | Acciones reversibles con toast | "Publicado. [Ver sitio] [Deshacer]" |
| **Estados vacíos con presets** | Nunca un formulario en blanco | "Usar texto sugerido" / "Elegir del catálogo" |
| **Microcopy didáctico** | Explica dónde se ve y qué pasa | "Se verá debajo de las marcas, solo en la portada." |
| **Presupuesto de caracteres** | Contador y aviso de corte | "58/90 · se verá en 2 líneas en celular" |
| **Chips de estado** | Publicado / Borrador / Oculto / Programado | Color + texto (nunca solo color) |
| **Onboarding guiado** | Tour de 5 pasos la primera vez | "1. Cuéntanos de tu negocio → 2. Tu portada → 3. Publica" |
| **Ayuda contextual** | Ícono "?" con ejemplo y enlace a guía | "¿Qué es la franja CTA?" |
| **Selector de dispositivo** | Escritorio / tablet / celular | Vista previa real, no maqueta |
| **"Ver en contexto"** | Salta a la página pública en la sección | "Ver esta sección en la web" |
| **Confirmación solo cuando importa** | Ocultar secciones, descartar, restaurar | "Si ocultas Servicios, tu portada pierde esta sección." |
| **Teclado y accesibilidad** | Foco visible, orden lógico, atajos | `Tab`, `Espacio` para activar, `Esc` para cerrar |
| **Móvil con propósito** | Ediciones rápidas; orden fino en escritorio | "Para ordenar secciones usa una computadora" |
| **Vista previa compartible** | Enlace privado temporal para aprobar | "Compartir con tu socio (válido 24 h)" |
| **Consistencia visual** | Componentes del panel (`tarjeta-fila`, `modal`, etc.) | Mismos radios, tokens y modo oscuro |

### 7.1 Guía de microcopy (ejemplos)

- **Toggles:** "Mostrar en la portada" (no "inicio_mostrar_servicios").
- **Orden:** "Arrastra para cambiar el orden" (no "orden: 2").
- **Guardado:** "Guardado como borrador. La web no cambió todavía."
- **Publicar:** "Publicar cambios" + "Se verán en tu web en unos segundos."
- **Ocultar:** "Ocultar esta sección" + "Podrás volver a mostrarla cuando quieras."
- **Imagen:** "Sube una foto horizontal. Se recortará en celular."
- **Error:** "Ese enlace no es válido. Ejemplo: https://wa.me/51953375434".

---

## 8. Arquitectura técnica propuesta

### 8.1 Capas y clases

```
app/
├── Http/Controllers/Sitio/
│   ├── SitioDashboardController.php      // Mi sitio
│   ├── SitioPaginaController.php         // editar página
│   ├── SitioBloqueController.php         // update/reorder/toggle (AJAX)
│   ├── SitioPublicacionController.php    // preview/publish/discard/restore
│   ├── SitioAjusteController.php         // identidad, contacto, horario, nav, footer
│   ├── SitioMedioController.php          // subida y biblioteca
│   └── SitioSeoController.php
├── Services/Sitio/
│   ├── SitioWebService.php               // lectura publicada + caché
│   ├── SitioBorradorService.php          // lectura/escritura de borrador
│   ├── PublicadorService.php             // publicar + snapshot + caché + auditoría
│   ├── BloqueRegistry.php                // catálogo de bloques
│   ├── Bloques/*.php                     // definiciones por tipo
│   ├── CampoDefinition.php
│   └── SanitizadorContenido.php          // HTML permitido y utilidades
├── Models/Sitio/
│   ├── SitioPagina.php
│   ├── SitioVersion.php
│   ├── SitioMedio.php
│   └── SitioAjuste.php
└── Policies/SitioWebPolicy.php
```

- `BloqueRegistry` valida tipos y campos, y genera el formulario.
- `SitioWebService` mantiene compatibilidad: `pagina($slug)` devuelve documento publicado o fallback.
- `PublicadorService` centraliza la transacción, la versión, la limpieza de caché y la auditoría.

### 8.2 Rutas propuestas

```php
Route::middleware('permission:ver-sitio-web')->group(function () {
    Route::get('sitio-web', [SitioDashboardController::class, 'index'])->name('sitio-web.index');
    Route::get('sitio-web/{pagina}', [SitioPaginaController::class, 'edit'])->name('sitio-web.pagina.edit');
    Route::get('sitio-web/preview/{pagina}', [SitioPublicacionController::class, 'preview'])
        ->middleware('signed')->name('sitio-web.preview');
});

Route::middleware('permission:editar-sitio-web')->group(function () {
    Route::patch('sitio-web/{pagina}/borrador', [SitioPaginaController::class, 'guardarBorrador']);
    Route::patch('sitio-web/{pagina}/bloques/{bloque}', [SitioBloqueController::class, 'update']);
    Route::post('sitio-web/{pagina}/bloques/reordenar', [SitioBloqueController::class, 'reorder']);
    Route::post('sitio-web/medios', [SitioMedioController::class, 'store']);
});

Route::middleware('permission:publicar-sitio-web')->group(function () {
    Route::post('sitio-web/{pagina}/publicar', [SitioPublicacionController::class, 'publish']);
    Route::post('sitio-web/{pagina}/descartar', [SitioPublicacionController::class, 'discard']);
    Route::post('sitio-web/{pagina}/restaurar/{version}', [SitioPublicacionController::class, 'restore']);
});
```

> Recordatorio del proyecto: las rutas estáticas van **antes** de las de recurso y el panel mantiene `permission:` en español. Se puede conservar `acceso-contenido-web` como alias de los tres permisos.

### 8.3 Caché y rendimiento

- Documento publicado cacheado por página y versión: `Cache::remember("sitio:{$slug}:v{$version}", ...)`.
- Al publicar: se incrementa `version` y se invalida la clave anterior (o se usa un contador global `sitio_version`).
- La web pública no consulta borradores; el preview sí (contexto explícito).
- Eager loading de relaciones referenciadas (servicios, productos, marcas) en una sola consulta por tipo.
- Imágenes con transformaciones de Cloudinary (`q_auto`, `f_auto`, ancho según breakpoint).

### 8.4 Seguridad

- **Sanitización** de texto enriquecido con lista blanca de etiquetas/atributos; nada de `<script>`, `on*`, `style` libre ni `iframe` salvo el video aprobado.
- **Validación** de enlaces: esquemas `http/https`, destinos internos desde lista de rutas permitidas; rechazo de `javascript:`.
- **Preview firmado** (`signed` middleware) y expiración; `noindex` + `X-Robots-Tag`.
- **Subidas:** MIME real, tamaño, dimensión mínima, alt obligatorio, rate limit.
- **Concurrencia:** enviar `updated_at` en el PATCH; si no coincide → `409` con mensaje "Alguien más guardó cambios. Recarga para continuar."
- **Permisos** separados para editar/publicar; políticas por modelo.
- **Auditoría:** publicar/restaurar con usuario, IP, resumen y snapshot.

### 8.5 Auditoría

- Registrar `SitioPagina`, `SitioAjuste`, `SitioMedio` en `AuditServiceProvider::$modelos` (patrón existente).
- Acción explícita `'publicó la página inicio'` con el resumen de bloques cambiados.
- Historial visible en el panel (no solo en auditoría técnica).

### 8.6 SEO técnico

- Metadatos por página servidos desde el documento publicado.
- `sitemap.xml` generado con las páginas visibles (excluye borradores, `noindex` y legales si se decide).
- `robots.txt` editable con salvaguardas (nunca permitir indexar `/panel`, `/cuenta`, previews).
- Redirecciones 301 administrables (opcional, fase posterior) para no perder enlaces al renombrar secciones.

### 8.7 Compatibilidad con el módulo actual

- `contenido-web/edit` **se retiró**: la URL redirige a `/sitio-web` y sus datos se importan con `php artisan sitio:importar-legado`.
- Los `DEFAULTS` actuales se convierten en el documento inicial.
- Los tests del módulo retirado se reemplazaron por `ContenidoWebRetiradoTest` (redirección + importación) y la cobertura del editor nuevo.
- Se crea un spec nuevo (`.kiro/specs/sitio-web-editor/`) con `requirements.md`, `design.md` y `tasks.md`, y `contenido-web` queda marcado como retirado.

---

## 9. Plan de implementación por fases

> Esfuerzos indicativos (1 persona): **S** ≈ 1–2 días, **M** ≈ 3–5 días, **L** ≈ 6–10 días. Ajustar según disponibilidad.

### Fase 0 — Fundaciones y compatibilidad (M)

**Objetivo:** preparar datos, servicios y preview sin cambiar la experiencia actual.

- Migraciones `sitio_paginas`, `sitio_versiones`, `sitio_medios`, `sitio_ajustes`; columnas de borrador en `contenido_web`.
- `BloqueRegistry` + definiciones de los bloques de la fase 2.
- `SitioWebService` con fallback al módulo actual.
- `PublicadorService` + snapshots + caché por versión.
- Ruta y middleware de vista previa firmada.
- Sembrar documentos iniciales con los textos actuales (incluidos los hardcodeados).
- Feature flag `sitio_web_v2` para activar el editor nuevo por entorno.
- Tests: fallback, publicación atómica, preview, permisos.

**Criterio de aceptación:** la web pública se ve idéntica; publicar un documento sin cambios no altera el HTML.

### Fase 1 — "Mi sitio" + identidad, contacto y horario (M)

**Objetivo:** que el dueño pueda completar y corregir los datos del negocio sin tocar código.

- Dashboard con tarjetas, estados y checklist.
- Editor de identidad (nombre, razón social, RUC, logo, favicon, tagline, redes).
- Editor de contacto (teléfonos, WhatsApp, correo, dirección, mapa, mensajes).
- Editor de horario por día + excepciones; texto público generado.
- Migrar `config/carwash.php` a `sitio_ajustes` con fallback a env/config.
- Header, footer, botón de WhatsApp, chatbot y legales leyendo del servicio.
- Permisos `ver/editar/publicar-sitio-web` + compatibilidad con `acceso-contenido-web`.
- Tests: datos aplicados en todas las vistas, horario, formato de WhatsApp, fallback, 403.

**Criterio de aceptación:** cambiar el WhatsApp y el horario desde el panel actualiza header, footer, botón flotante, cotiza y legales; el chatbot usa los mismos datos.

### Fase 2 — Editor de inicio con vista previa y publicación (L)

**Objetivo:** el corazón del producto: editar la portada con confianza.

- Layout de 3 columnas, iframe, selector de dispositivo, inspector generado.
- Bloques: hero, marcas, servicios destacados, franja CTA, productos destacados, video, sellos.
- Orden y visibilidad por arrastre accesible.
- Autoguardado, publicar, descartar, historial, deshacer.
- Edición en contexto (clic en la vista previa).
- Checklist de calidad inicial.
- Refactor de `publica/inicio.blade.php` para renderizar desde el documento, con el mismo HTML/CSS.
- Tests: render por bloque, orden, visibilidad, aislamiento borrador/publicado, preview, DnD (property test), autosave (JS).

**Criterio de aceptación:** un usuario sin conocimientos técnicos cambia el título del hero, oculta una sección, ordena dos secciones, ve la vista previa y publica; puede deshacer; nada se ve en vivo antes de publicar.

### Fase 3 — Vitrina: servicios, productos, categorías y marcas (M)

**Objetivo:** controlar el escaparate comercial desde el mismo lugar.

- Selección y orden de servicios destacados (máx. 3) y productos destacados (máx. 6), con buscador y miniaturas.
- Fallback explicado cuando no hay selección.
- Categorías: `visible_web`, `orden`, `icono`, `imagen`; editor con arrastre.
- Marcas: visibilidad y orden con logos; migración del JSON a columnas (con respaldo).
- Enlaces cruzados "Editar en Servicios/Productos" sin duplicar la gestión.
- Tests: límites, orden, fallback, visibilidad, categorías sin productos.

**Criterio de aceptación:** el dueño elige los 3 servicios y 6 productos de la portada, ordena las categorías del mosaico y las marcas; la web refleja el orden exacto.

### Fase 4 — Quiénes somos e institucional (M)

**Objetivo:** dejar de tocar el controlador para contar la historia del negocio.

- Bloques: historia, misión/visión (texto + imagen), cita, valores, equipo.
- `equipo_web` con arrastre, fotos con recorte y alt, vínculo opcional a trabajador.
- Selector de íconos para valores y equipo.
- CTA de WhatsApp del equipo.
- Refactor de `PaginaInicioController::quienesSomos()` y de la vista.
- Tests: orden, visibilidad, imágenes, fallback de iniciales, render público.

**Criterio de aceptación:** agregar una persona al equipo, cambiar misión y visión y reordenar valores se hace 100% desde el panel.

### Fase 5 — Legales, SEO y calidad (M)

**Objetivo:** cerrar el círculo de contenido y posicionamiento.

- Editor legal con texto enriquecido sanitizado y variables.
- "Última actualización" y "Restaurar texto base".
- SEO por página con contadores, vista previa de Google/WhatsApp y Open Graph.
- `sitemap.xml` y `robots.txt` administrables con salvaguardas.
- Checklist de calidad completo (alt, enlaces vacíos, textos largos, WhatsApp, imágenes faltantes).
- `noindex` en previews y borradores.
- Tests: sanitización (sin XSS), metadatos, sitemap, variables.

**Criterio de aceptación:** los legales se actualizan sin developer; cada página tiene título/descripción/imagen al compartir; el `sitemap` incluye solo lo público.

### Fase 6 — Opcional: programación, roles y mantenimiento (S/M)

- Programar publicación con zona `America/Lima` y estado "Programado".
- Roles "Editor web" y "Publicador" listos para asignar.
- Enlaces de vista previa compartibles con expiración.
- Modo mantenimiento con mensaje y allowlist.
- Redirecciones 301 al renombrar páginas.
- Tests de scheduler y permisos.

### Resumen de fases

| Fase | Alcance | Tamaño | Valor visible |
|---|---|---|---|
| 0 | Fundaciones + compatibilidad | M | Interno (sin cambios visuales) |
| 1 | Mi sitio + identidad/contacto/horario | M | Inmediato: datos del negocio sin código |
| 2 | Editor de inicio + preview + publish | L | El salto de UX principal |
| 3 | Vitrina y catálogo | M | Control comercial de la portada |
| 4 | Quiénes somos | M | Contenido institucional autónomo |
| 5 | Legales + SEO + calidad | M | Autonomía legal y posicionamiento |
| 6 | Programación/roles/mantenimiento | S/M | Gobernanza y campañas |

### Quick wins (si se quiere valor antes de la fase 2)

1. Reemplazar checkboxes por **interruptores con explicación** y enlace "ver sección".
2. **Arrastrar marcas** en lugar de número + flechas, con logos.
3. **Contadores de caracteres** y vista del título como se verá.
4. Botón **"Ver la web"** y aviso de cambios sin guardar.
5. Agrupar por **pestañas por página** (Inicio, Productos, Servicios, Marcas).
6. Estado vacío con **"usar texto sugerido"**.

---

## 10. Pruebas y criterios de aceptación

### 10.1 Pruebas automatizadas

- **Feature:** cada pantalla responde 200 con permiso y 403 sin permiso; guardar borrador no altera la web pública; publicar sí; descartar restaura; historial restaura; preview requiere firma.
- **Property tests** (100+ iteraciones, según convención del repo):
  1. Publicar es atómico: para cualquier conjunto de bloques, el documento publicado es exactamente el borrador al momento de publicar.
  2. Reordenar preserva el multiset de bloques (ninguno se pierde ni duplica).
  3. El schema round-trip: `datos → formulario → datos` conserva valores válidos.
  4. Los defaults cubren cualquier clave ausente (la web nunca falla).
  5. La sanitización elimina todo vector (`<script>`, `onerror`, `javascript:`) para cualquier entrada.
  6. Los límites de selección (3 servicios, 6 productos) se respetan para cualquier entrada.
- **JS:** arrastre accesible (teclado) mantiene orden; autosave no dispara en cada tecla; aviso de cambios sin publicar; contador de caracteres.
- **Accesibilidad:** foco, nombres accesibles, `aria-live` al mover, contraste de estados.
- **Visual (opcional):** capturas Playwright de las páginas públicas antes/después para detectar regresiones de diseño.

### 10.2 Criterios de aceptación transversales

- La web pública funciona **sin seed** y sin documentos (defaults).
- Ningún cambio se publica sin acción explícita.
- Toda imagen publicada tiene `alt` (o se advierte).
- Todos los textos editables tienen límite visible y validación en servidor.
- El panel funciona en **modo claro y oscuro** con los tokens existentes.
- La navegación del panel respeta permisos y no muestra enlaces rotos.
- Cada publicación queda auditada con usuario y resumen.
- Tiempo de carga de la web no empeora (caché por versión, eager loading).
- Los tests del módulo retirado quedaron cubiertos por la redirección y la importación del legado.

---

## 11. Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Deriva hacia un constructor libre | Alto | Catálogo cerrado de bloques y variantes aprobadas; sin CSS libre |
| Complejidad percibida por el usuario | Alto | Onboarding, microcopy, presets, valores por defecto, "restaurar sugerido" |
| Pérdida de cambios | Medio | Autosave + borrador en servidor + aviso al salir + historial |
| Publicar contenido erróneo | Medio | Vista previa obligatoria sugerida, checklist y "Deshacer" |
| XSS en textos legales | Alto | Sanitización con lista blanca y tests de seguridad |
| Caché obsoleta tras publicar | Medio | Versión por página + invalidación explícita + tests |
| Imágenes pesadas | Medio | Cloudinary con transformaciones, límites y validación |
| Conflictos entre editores | Bajo/Medio | Bloqueo optimista y mensaje de recarga |
| Migración de `config/carwash.php` | Medio | Precedencia BD > env, fallback, migración de datos y tests |
| SEO roto al ocultar páginas | Medio | `noindex`, redirecciones 301, sitemap coherente |
| Dependencia de nuevas librerías JS | Bajo | Preferir arrastre nativo accesible o una librería pequeña y auditada (p. ej. SortableJS) |
| Tiempo de implementación | Medio | Fases, feature flag y quick wins |

---

## 12. Decisiones tomadas (implementadas)

1. **Editor por bloques con vista previa real**: sí. Catálogo cerrado de bloques aprobados.
2. **Borrador → publicar**: sí, con autoguardado, historial, descartar y restaurar.
3. **Equipo**: entidad `equipo_web` independiente, con vínculo opcional a trabajador.
4. **Legales**: HTML controlado y sanitizado, con variables y carga del texto base.
5. **Destacados**: curados con respaldo automático (3 servicios / 6 productos).
6. **Permisos**: `ver-sitio-web`, `editar-sitio-web` y `publicar-sitio-web` (con `acceso-contenido-web` como compatibilidad).
7. **Alcance**: fases 0–5 implementadas; fase 6 (programación/roles/mantenimiento) queda como siguiente iteración.

---

## 13. Anexos

### 13.1 Mapeo de claves actuales → nuevo modelo

| Clave actual | Dónde vive hoy | Destino propuesto |
|---|---|---|
| `inicio_mostrar_marcas` | `contenido_web` | Bloque Marcas (visible) |
| `inicio_mostrar_servicios` | `contenido_web` | Bloque Servicios (visible) |
| `inicio_mostrar_productos` | `contenido_web` | Bloque Productos (visible) |
| `inicio_mostrar_proyecto` | `contenido_web` | Bloque Video (visible) |
| `inicio_video_url` | `contenido_web` | Bloque Video (`url`) |
| `productos_mostrar_mosaico` | `contenido_web` | Página Productos (`mosaico.visible`) |
| `productos_titulo` / `productos_intro` | `contenido_web` | Página Productos (`cabecera`) |
| `servicios_titulo` / `servicios_intro` | `contenido_web` | Página Servicios (`cabecera`) |
| `marcas_titulo` / `marcas_intro` | `contenido_web` | Página Marcas (`cabecera`) |
| `marcas_web` (JSON) | `contenido_web` | `marcas.visible_web` + `marcas.orden` (respaldo JSON) |

### 13.2 Textos hardcodeados a migrar (por vista)

- `publica/inicio.blade.php`: hero completo, textos de sección, franja CTA y sus botones, videos de fondo.
- `publica/servicios.blade.php`: H1, eyebrow, párrafo bajo el título, estados vacíos.
- `publica/productos.blade.php`: breadcrumb y estados vacíos; textos del mosaico.
- `publica/marcas.blade.php`: breadcrumb y estados vacíos.
- `publica/quienes-somos.blade.php`: todo el contenido institucional y encabezados.
- `publica/cotiza.blade.php`: H1, intro, textos del formulario y microcopy.
- `publica/legal/*.blade.php`: todo el texto legal.
- `publica/busqueda.blade.php` y `producto-detalle.blade.php`: textos de apoyo y CTAs.
- `publica/partials/header.blade.php` y `footer.blade.php`: navegación, frases y enlaces.
- `publica/partials/sellos-confianza.blade.php`: los 4 sellos.
- `publica/partials/grilla-marcas.blade.php` y `card-servicio-item.blade.php`: estados vacíos y textos de apoyo.
- `PaginaInicioController::quienesSomos()`: misión, visión, valores y equipo.

### 13.3 Glosario para el panel (lenguaje del usuario)

| Término técnico | Cómo se le llama en el panel |
|---|---|
| Hero | Portada |
| Sección / bloque | Sección |
| Toggle | Mostrar / Ocultar |
| Orden (`orden`) | Posición (se arrastra) |
| Curaduría de marcas | Marcas visibles |
| Vista previa / draft | Borrador |
| Publicar | Publicar cambios |
| SEO / meta | Cómo se ve en Google y al compartir |
| Media library | Mis imágenes |
| CTA | Botón |

### 13.4 Referencias del repositorio

- `.kiro/specs/contenido-web/` — módulo retirado; se conserva como referencia y fuente de migración.
- `.kiro/specs/servicios-web/`, `.kiro/specs/productos-publicos-filtros/`, `.kiro/specs/chatbot-publico/`.
- `docs/feature-video-fondo-inicio.md`, `docs/feature-video-youtube-inicio.md`.
- `docs/feature-quienes-somos-mision-vision.md`, `docs/feature-quienes-somos-equipo.md`.
- `docs/feature-formulario-cotiza-whatsapp.md`, `docs/feature-busqueda-navbar.md`.
- `docs/guia-estilo-ui-ux.md`, `docs/design.md`, `.kiro/guia-modo-oscuro.md`.
- `config/carwash.php`, `config/chatbot.php`, `app/Services/ContenidoWebService.php`.
- `resources/views/publica/` (inventario completo de la web).

---

## 14. Próximos pasos sugeridos

1. ~~Validar las decisiones abiertas de la sección 12.~~ (hecho: ver sección 12)
2. ~~Convertir las fases 1 y 2 en un spec formal.~~ (hecho: `.kiro/specs/sitio-web-editor/`)
3. ~~Definir el contenido inicial para que la primera publicación sea idéntica a la web de hoy.~~ (hecho con `SitioWebSeeder`)
4. Revisar en el panel el contenido real del negocio (logo, redes, equipo, legales) y publicarlo.
5. Definir la fase 6 (programar publicaciones, roles Editor/Publicador, modo mantenimiento) y las miniaturas del dashboard.
