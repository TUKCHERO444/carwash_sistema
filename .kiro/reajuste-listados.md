# Guía de Reajuste de Listados (Paginación y Layout)

Esta guía detalla los patrones aplicados para mejorar la legibilidad y la experiencia móvil en los módulos de listado del sistema.

## 1. Ajuste de Paginación

Para mejorar la velocidad de carga y reducir el scroll vertical excesivo, se ha estandarizado el número de registros por página.

- **Cambio**: De 15 a 10 registros.
- **Implementación**: Modificar en el Controlador correspondiente.
  ```php
  // Antes
  $items = Modelo::paginate(15);
  
  // Después
  $items = Modelo::paginate(10);
  ```

---

## 2. Optimización Visual (Layout)

Se han realizado tres ajustes clave en la estructura de las tablas para mejorar la interacción táctil y la visibilidad en móviles.

### A. Aumento del Tamaño Vertical (Padding)
Para que los elementos sean más fáciles de tocar y leer en móviles, se ha duplicado el espacio vertical.
- **Cabeceras (`th`)**: Cambiar `py-3` por `py-6`.
- **Celdas (`td`)**: Cambiar `py-4` por `py-8` (o `py-3` por `py-6` si aplica).

### B. Visibilidad y Scroll Móvil
Para evitar que la información quede "bloqueada" o cortada en pantallas pequeñas, se debe permitir el desplazamiento horizontal.
- **Cambio**: Reemplazar `overflow-hidden` por `overflow-x-auto` en el contenedor principal de la tabla.
  ```html
  <!-- Antes -->
  <div class="... overflow-hidden">
  
  <!-- Después -->
  <div class="... overflow-x-auto">
  ```

### C. Condensación de Información (Módulos Pendientes)
En los listados de tipo "Pendiente" o "En Proceso", se ha simplificado la vista para mostrar solo lo esencial.
- **Columnas recomendadas**:
    1. **Foto**: Miniatura del registro.
    2. **Identificador principal**: Placa, Nombre o Código.
    3. **Acciones**: Botón principal de proceso (ej: Abrir Ticket).

---

## 3. Patrón móvil obligatorio (tarjetas + tabla)

Desde la auditoría responsive (26/11/2026), los listados operativos ya no se resuelven solo con scroll horizontal.

- **Escritorio (`md:` y más):** tabla intacta.
- **Móvil (< `md`):** la tabla se oculta (`max-md:hidden`) y se renderiza una tarjeta por registro con
  2–3 datos clave y acciones de 44 px.

Implementación:

```blade
<x-lista-movil :items="$productos" vista="productos.partials.card" class="mb-4" />

<div class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto">
    <table class="min-w-full divide-y divide-main"> ... </table>
</div>
```

Reglas:

1. La tarjeta usa `<x-tarjeta-fila>` (título, subtítulo, badge, datos y acciones).
2. Mantener los mismos hooks de JS que la tabla (`data-badge`, `data-stock-value`, `data-toggle-status`, etc.).
3. Las acciones destructivas conservan `data-confirm` y `data-requiere-caja` cuando aplique.
4. Ocultar la paginación duplicada: la paginación es compartida y queda debajo de ambos formatos.
5. Las tablas de consulta (kardex, historial, reportes) no usan tarjetas: se compactan con
   `px-4 py-4 md:px-6 md:py-8` y conservan scroll interno.
6. **Cuándo aplica:** todo listado con acciones de escritura (crear, editar, activar, eliminar)
   o cuya tabla supere 1,5× el ancho del contenedor a 390 px. Los buscadores AJAX deben devolver
   también `html_tarjetas` para actualizar ambos contenedores.

---

## 4. Ejemplo de Implementación (Blade)

Estructura recomendada para un listado condensado y optimizado:

```html
<div class="bg-white rounded-lg border border-gray-200 overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th scope="col" class="px-4 py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Foto</th>
                <th scope="col" class="px-6 py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Placa</th>
                <th scope="col" class="px-6 py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($items as $item)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-6 whitespace-nowrap">
                        <!-- Lógica de Imagen -->
                    </td>
                    <td class="px-6 py-8 whitespace-nowrap text-sm text-gray-700 font-medium">
                        {{ $item->placa }}
                    </td>
                    <td class="px-6 py-8 whitespace-nowrap text-sm">
                        <!-- Botones de Acción -->
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

---

## 5. Filtros y búsqueda (complemento de este patrón)

Este documento cubre paginación, layout y tarjetas. El patrón de **filtros combinables y búsqueda AJAX** está normalizado para los 23 listados del panel.

**Documentación canónica:**

- Plan de implementación: `docs/plan-filtros-busqueda-listados.md`.
- Spec formal: `.kiro/specs/filtros-busqueda-listados/requirements.md`, `design.md` y `tasks.md`.

**Convenciones obligatorias:**

1. **La URL es el estado.** Los filtros viajan por query string en un formulario `GET`; el texto `q` va en el formulario o en un hidden sincronizado.
2. **Paginación.** `paginate(10)->withQueryString()` en listados paginados. Los catálogos pequeños pueden no paginar (Roles).
3. **Helpers.** Backend: `App\Support\FiltrosListado` (`texto`, `like`, `rangoFechas`, `reglasRango`, `orden` por whitelist). Frontend: `resources/js/utils/buscador-listado.js`.
4. **Marcado estable.** Buscador con `data-buscar-url`, formulario con `data-auto-submit`, ids `*-tbody`, `*-cards`, `*-table-wrapper`, `*-no-results`, `*-search-info` y `*-pagination`, y chips con `partials.filtros-activos`.
5. **Bloque de filtros uniforme y colapsable.** El formulario usa `filtro-grid` y las acciones `filtro-acciones` (definidos en `resources/css/app.css`), envuelto en `<x-filtros-panel target="..." clave="...">`. El componente renderiza un botón “Filtros” con contador de activos y muestra/oculta el bloque sin recargar; el estado se guarda por módulo en `localStorage`. Etiqueta de 12 px arriba, control de 40 px, una columna en móvil, dos en tablet y cuatro en escritorio. No se usan etiquetas inline junto al control.
6. **Un solo markup.** `partials/filas` y `partials/tarjetas` son consumidos por `index()` y `buscar()`; no se duplica HTML.
7. **Contrato AJAX.** `success`, `total` real, `mostrados`, `truncado`, `html` y `html_tarjetas` cuando el listado tiene tarjetas. Los listados de consulta (Kardex, Ajustes, Devoluciones, Auditoría, Caja historial) devuelven solo `html` o no tienen endpoint.
8. **Rutas.** `*/buscar` se declara antes del resource y dentro del permiso del módulo.
9. **Vite.** Cada módulo va en el array `input` de `vite.config.js` y se carga con `@vite` al final del `@section('content')`.
10. **Móvil (390 px).** Filtros en `grid-cols-1`, chips con `flex-wrap`, tabla dentro de `overflow-x-auto`, tarjetas `md:hidden` y tabla `max-md:hidden`.
11. **Fechas y seguridad.** Zona horaria `America/Lima`; rangos inclusivos con `CarbonImmutable`; DNI/teléfono/email solo tras permisos y nunca en logs.
