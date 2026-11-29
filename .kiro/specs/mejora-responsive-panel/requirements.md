# Requirements Document — Mejora responsive del panel

## Introduction

El panel interno funciona en escritorio pero presenta fallos funcionales en móvil: una barra inferior con nueve ítems que no cabe, submenús que quedan abiertos sobre el contenido, reportes que panean horizontalmente y tablas de hasta cinco veces el ancho de la pantalla. Esta funcionalidad corrige esos fallos, establece un patrón único de listado móvil y actualiza las guías para que los módulos futuros nazcan adaptados.

## Glossary

- **Panel**: conjunto de vistas que extienden `layouts.app`.
- **Drawer**: panel lateral de navegación que se abre desde el botón "Menú" en móvil.
- **Tarjeta de fila**: representación móvil de un registro de listado (`x-tarjeta-fila`).
- **Paneo**: desplazamiento horizontal de toda la página (`main.scrollWidth > main.clientWidth`).
- **Safe area**: zona del viewport ocupada por el indicador de inicio de iOS.
- **F0–F4**: fases del roadmap (`docs/roadmap-mejora-responsive.md`).

## Requirements

### Requirement 1: Saneamiento de fallos funcionales

**User Story:** Como operador, quiero que ninguna acción quede fuera de pantalla ni bloqueada por un menú, para poder trabajar desde el móvil.

#### Acceptance Criteria

1. Los doce reportes SHALL renderizar sus acciones (Reportes, Imprimir, CSV, PDF) dentro del viewport a 320 px, sin paneo de `main`.
2. Los submenús del sidebar SHALL cerrarse al hacer clic fuera, con `Escape` y al desplazar el contenido.
3. El formulario de cambio de aceite SHALL dejar de desbordar horizontalmente a 390 px.
4. Ningún texto del panel SHALL usar tokens `*-dark` sin la variante `dark:`.
5. Las tarjetas de tabla SHALL envolver su contenido en `overflow-x-auto`; ninguna tabla SHALL recortar columnas.
6. `APP_NAME` SHALL ser "Carwash El Chinito" en pestañas, sidebar y tickets.

### Requirement 2: Navegación móvil

**User Story:** Como usuario móvil, quiero una barra inferior legible y un acceso completo a todas las secciones.

#### Acceptance Criteria

1. La barra inferior SHALL mostrar como máximo cuatro elementos: hasta tres accesos directos y el botón "Menú".
2. El botón "Menú" SHALL abrir un drawer con todos los grupos del sidebar, el cambio de tema y el cierre de sesión.
3. El drawer SHALL tener `role="dialog"`, `aria-modal="true"`, trampa de foco, cierre con `Escape` y bloqueo del scroll de `main`.
4. La barra y el contenido SHALL respetar `env(safe-area-inset-bottom)`; el `body` SHALL usar `dvh`.
5. La navegación SHALL definirse en una única fuente (`config/navegacion.php`) consumida por escritorio y móvil.
6. Las etiquetas de la barra SHALL permanecer en una línea a 320 px y las áreas táctiles SHALL medir al menos 44 px.

### Requirement 3: Listados móviles

**User Story:** Como operador, quiero leer un registro sin arrastrar la tabla varias pantallas.

#### Acceptance Criteria

1. Los listados de productos, compras, ventas, clientes, vehículos, usuarios, trabajadores, proveedores, lavados, cambio de aceite, tipos de vehículo, métodos de pago, servicios, roles, categorías y marcas SHALL mostrar tarjetas por debajo de `md` y la tabla desde `md`.
2. Cada tarjeta SHALL mostrar el identificador principal, 2–3 datos clave, el estado y las acciones disponibles.
3. Los hooks de JavaScript (`data-badge`, `data-stock-value`, `data-toggle-status`, `data-user-id`, `data-trabajador-id`) SHALL actualizar tabla y tarjeta.
4. Las acciones destructivas SHALL conservar `data-confirm` y `data-requiere-caja`.
5. Las tablas de consulta SHALL conservar scroll interno con celdas compactas.

### Requirement 4: Cabeceras, formularios y densidad

**User Story:** Como usuario, quiero que los títulos no se compriman ni las tablas ocupen media pantalla por fila.

#### Acceptance Criteria

1. Las cabeceras con acciones SHALL pasar a columna por debajo de `sm` y a fila desde `sm`.
2. Los wrappers de página SHALL usar `p-4 sm:p-6`.
3. Las cabeceras y celdas de tabla SHALL usar `py-4 md:py-6` y `py-4 md:py-8`.
4. Los formularios de ocho o más campos (vehículos, trabajadores, servicios) SHALL usar una columna en móvil y dos desde `sm`, con contenedor `max-w-3xl`.
5. Las barras de filtros SHALL usar `w-full` en móvil y `w-auto` desde `sm`.

### Requirement 5: Accesibilidad y modales

**User Story:** Como usuario con teclado o lector de pantalla, quiero que los diálogos y acciones sigan siendo operables.

#### Acceptance Criteria

1. Las acciones de tarjeta SHALL medir al menos 44 px de alto.
2. Los modales SHALL limitar su alto a `85dvh`, permitir scroll interno y bloquear el scroll de `main`.
3. El foco SHALL volver al elemento que abrió el drawer o el modal.
4. El contraste de texto normal SHALL cumplir AA en claro y oscuro.

### Requirement 6: Documentación y prevención

**User Story:** Como equipo, queremos que el próximo módulo no repita los fallos.

#### Acceptance Criteria

1. `.kiro/specs/responsive-layout` SHALL describir la barra de 3 + Menú y el drawer.
2. `.kiro/reajuste-listados.md` SHALL documentar el patrón tarjetas + tabla y el padding responsive.
3. `docs/guia-estilo-ui-ux.md` SHALL reflejar la navegación móvil, el patrón de listados y el padding.
4. `docs/implementacion-mejora-responsive.md` SHALL registrar el antes/después medido.
