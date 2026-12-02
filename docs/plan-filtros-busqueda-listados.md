# Plan maestro: filtros y búsqueda en todos los listados

**Fecha:** 28/11/2026  
**Estado:** Olas 0 a 5 implementadas y verificadas (28/11/2026).  
**Modelo de referencia:** listado de Productos (`productos.index` / `productos.buscar`)  
**Alcance:** los 23 listados del panel operativo + listados de consulta y catálogos.  
**Documentos relacionados:** `.kiro/reajuste-listados.md`, `docs/mapa-listados-datos.md`, `docs/mapa-patron-listados.md`, `docs/guia-estilo-ui-ux.md`.

---

## 0. Cómo leer este documento

1. La sección 1 resume la conclusión y el orden de trabajo.
2. La sección 2 desmonta el listado de Productos: es el contrato funcional que se va a replicar.
3. La sección 3 mapea **qué datos guarda cada listado** y qué dimensiones se pueden filtrar.
4. La sección 4 define los **tipos de filtro reutilizables** (no se inventa un filtro por módulo).
5. La sección 5 explica **cómo se organiza visualmente** la barra de filtros.
6. La sección 6 es la **receta de implementación** (backend, vista, JS, rutas, pruebas).
7. La sección 7 contiene una **ficha por módulo** con filtros, búsqueda, orden y justificación.
8. Las secciones 8–11 cubren excepciones, prioridades, hallazgos y riesgos.
9. Los anexos son el diccionario de parámetros, el mapa de rutas y el checklist de PR.

La regla de oro del documento:

> **Primero se decide qué pregunta de negocio debe responder el listado; recién después se elige el filtro.**
> Un filtro que no responde una pregunta real es deuda de UI.

---

## 1. Resumen ejecutivo

### 1.1 Situación actual

- Hay **23 listados con tabla** en el panel. Solo **3** tienen búsqueda dinámica (Productos, Categorías y Marcas) y solo **5** tienen algún filtro (Productos, Compras, Ajustes, Kardex y Auditoría).
- Los listados de mayor volumen operativo —**Ventas, Lavados confirmados, Cambio de aceite confirmados, Kardex, Devoluciones y Caja historial**— se recorren hoy con paginación de 10 en 10 sin ninguna forma de buscar.
- El listado de Productos ya resolvió el problema con un patrón sólido: filtros combinables por query string, auto-envío, búsqueda AJAX con debounce, contador de resultados, estados vacíos diferenciados, paginación que conserva filtros y doble render (tabla + tarjetas móviles).
- Existen piezas reutilizables que bajan el costo de replicarlo: `utils/buscador-lista.js`, `toggle-status.js`, `x-lista-movil`, `x-tarjeta-fila`, `confirmations.js` (delegado) e `image-viewer.js` (delegado).

### 1.2 Qué se propone

Replicar el patrón de Productos en **todos los listados donde el volumen o la operación lo justifican**, con dos variantes:

| Variante | Cuándo | Cómo |
| --- | --- | --- |
| **JSON + render en JS** | Listados con filas simples y ya probados (Productos). | El endpoint devuelve `items` y JS construye filas y tarjetas. |
| **HTML renderizado en servidor** | Listados con muchas acciones, badges y tarjetas (Ventas, Lavados, Compras, Clientes, etc.). | El endpoint devuelve `html` y `html_tarjetas`; Blade sigue siendo la única fuente del markup. |

La segunda variante es la **recomendada por defecto** para módulos nuevos: evita duplicar markup en JavaScript, evita divergencias entre tabla y tarjeta y reduce el riesgo de XSS por interpolación manual. Categorías y Marcas ya la usan.

### 1.3 Resultado esperado

- Encontrar un ticket, una venta o un cliente por identificador en **una sola búsqueda**, no recorriendo páginas.
- Cuadrar caja por fecha, usuario y método de pago sin exportar a Excel.
- Detectar stock bajo, precios incoherentes y productos sin movimiento desde el listado.
- Responder preguntas de auditoría (“quién cambió esto”, “qué pasó ese día”) con combinaciones de módulo, acción, usuario y fecha.
- Un solo lenguaje de filtros en todo el panel: mismos controles, mismos estados vacíos, mismos atajos.

### 1.4 Orden de implementación (olas)

| Ola | Módulos | Por qué primero |
| --- | --- | --- |
| **0. Fundación** | Helper de filtros, helper JS genérico, partial de barra de filtros, pruebas base. | Evita repetir código 20 veces y fija el contrato. |
| **1. Dinero y atención** | Ventas, Lavados confirmados, Cambio confirmados, Lavados pendientes, Cambio pendientes, Caja historial. | Es donde se pierde tiempo a diario y donde un error cuesta dinero. |
| **2. Inventario** | Kardex, Ajustes, Devoluciones, Compras (fechas y texto), Productos (marca, orden, limpiar). | Control de existencias y trazabilidad. |
| **3. Maestros** | Clientes, Vehículos, Trabajadores, Proveedores, Servicios. | Calidad de datos y atención al cliente. |
| **4. Accesos y configuración** | Usuarios, Roles, Métodos de pago, Tipos de vehículo, Categorías, Marcas, Auditoría (mejora). | Menor volumen; consistencia visual. |

**Esfuerzo estimado:** 2 días de fundación + 3–6 h por listado simple + 8–12 h por listado con relaciones y búsqueda HTML. Total aproximado: **10–14 días de desarrollo** repartidos en olas.

### 1.5 Estado de implementación

| Ola | Estado | Evidencia |
| ---: | --- | --- |
| **0. Fundación** | **Completada (28/11/2026)** | `app/Support/FiltrosListado.php`, `resources/js/utils/buscador-listado.js`, `resources/views/partials/filtros-activos.blade.php`, `tests/Feature/FiltrosListadoTest.php`, `tests/js/utils/buscador-listado.property.test.js`. |
| 1. Dinero y atención | **Completada (28/11/2026)** | Ventas, Lavados (pendientes/confirmados), Cambio de aceite (pendientes/confirmados) y Caja historial con filtros, búsqueda AJAX, partials y pruebas. |
| 2. Inventario | **Completada (28/11/2026)** | Compras, Kardex, Ajustes de inventario y Devoluciones con filtros y búsqueda AJAX (solo `html` en los listados de consulta); extensiones de Productos (marca, orden, foto, precio incoherente, contador real, chips, `data-confirm` y `stock <= 0`). |
| 3. Maestros | **Completada (28/11/2026)** | Clientes, Vehículos, Trabajadores, Proveedores y Servicios con filtros combinables, búsqueda AJAX (tabla + tarjetas), tarjetas móviles y pruebas. Se agregaron `Vehiculo::lavados()` y `Vehiculo::cambioAceites()` sin migración. |
| 4. Accesos y configuración | **Completada (28/11/2026)** | Auditoría (usuario y orden, paginación 10), Usuarios, Roles, Métodos de pago, Tipos de vehículo, Categorías y Marcas con filtros, búsqueda AJAX (tabla + tarjetas) y `withCount('productos')` en Categorías/Marcas. |
| 5. Cierre | **Completada (28/11/2026)** | Documentación final, diccionario de parámetros, estado de hallazgos, verificación de 403 en todos los `buscar`, prueba de N+1 y auditoría responsive. |

**Verificación Ola 0:** `composer run test` → **1164 tests, 38,758 assertions, en verde**; `npm run test` → **173 tests, en verde**; `vendor/bin/pint` → sin cambios.

**Verificación Ola 1:** `composer run test` → **1193 tests, 39,004 assertions, en verde**; `npm run test` → **178 tests, en verde**; `npm run build` → correcto; `vendor/bin/pint` → sin cambios.

**Verificación Ola 2:** `composer run test` → **1231 tests, ≈39,2 mil assertions, en verde** (+38 tests de feature de la ola); `npm run test` → **178 tests, en verde**; `npm run build` y `php artisan view:cache` → correctos; `vendor/bin/pint` → sin cambios.

**Verificación Ola 3:** `composer run test` → **1266 tests, ≈39,6 mil assertions, en verde** (+35 tests de feature de la ola); `npm run test` → **178 tests, en verde**; `npm run build` y `php artisan view:cache` → correctos; `vendor/bin/pint` → sin cambios.

**Verificación Ola 4:** `composer run test` → **1289 tests, ≈39,8 mil assertions, en verde** (+23 tests de feature de la ola); `npm run test` → **178 tests, en verde**; `npm run build` y `php artisan view:cache` → correctos; `vendor/bin/pint` → sin cambios.

**Verificación Ola 5:** `composer run test` → **1320 tests en verde** (incluye pruebas de cierre, permisos de todos los `buscar`, filtros colapsables y N+1 en Ventas/Lavados/Kardex); `npm run test` → **180 tests, en verde**; `npm run build` → correcto; `vendor/bin/pint` → sin cambios; todos los módulos JS presentes en el manifest y en su `@vite`.

---

## 2. El modelo funcional: listado de Productos

Esta sección describe exactamente lo que hay que emular. No es una interpretación: es el comportamiento implementado en `ProductoController`, `productos/index.blade.php` y `productos/index.js`.

### 2.1 Las seis piezas del patrón

| # | Pieza | Dónde vive | Qué resuelve |
| --- | --- | --- | --- |
| 1 | **Consulta filtrada** | `ProductoController::index()` | Aplica filtros antes de paginar y conserva la query string. |
| 2 | **Catálogos de filtros** | `Categoria::pluck()` + constantes del modelo | Los combos se llenan solos desde la BD o desde el dominio. |
| 3 | **Formulario GET** | `#productos-filtros` | Estado compartible por URL, sin sesión ni localStorage. |
| 4 | **Buscador AJAX** | `ProductoController::buscar()` + `productos/index.js` | Resultados instantáneos sin recargar, con debounce. |
| 5 | **Doble render** | Tabla + `<x-lista-movil>` | Escritorio y móvil con los mismos datos. |
| 6 | **Estados vacíos** | Servidor + JS | Distingue “no hay datos”, “los filtros no coinciden” y “la búsqueda no encontró”. |

### 2.2 Backend: `index()` y `aplicarFiltros()`

El controlador separa la consulta en un método privado reutilizable por el listado y por la búsqueda AJAX:

```php
public function index(Request $request): View
{
    $productos = $this->aplicarFiltros(Producto::with('categoria'), $request)
        ->paginate(10)
        ->withQueryString();

    $categorias   = Categoria::orderBy('nombre')->pluck('nombre', 'id');
    $estados      = Producto::ESTADOS;
    $destinos     = Producto::DESTINOS;
    $filtrosStock = Producto::FILTROS_STOCK;

    return view('productos.index', compact(
        'productos', 'categorias', 'estados', 'destinos', 'filtrosStock'
    ));
}

private function aplicarFiltros(Builder $query, Request $request): Builder
{
    $categoriaId = $request->integer('categoria_id');
    $estado      = $request->string('estado')->toString();
    $destino     = $request->string('destino')->toString();
    $stock       = $request->string('stock')->toString();

    return $query
        ->when(
            $request->filled('categoria_id') && $categoriaId > 0,
            fn (Builder $q) => $q->where('categoria_id', $categoriaId)
        )
        ->when(
            array_key_exists($estado, Producto::ESTADOS),
            fn (Builder $q) => $q->where('activo', $estado === 'activo')
        )
        ->when(
            array_key_exists($destino, Producto::DESTINOS),
            fn (Builder $q) => $q->where('destino', $destino)
        )
        ->when(
            array_key_exists($stock, Producto::FILTROS_STOCK),
            fn (Builder $q) => $q->conStock($stock)
        );
}
```

Decisiones que hay que copiar:

- **Filtros como query string**, no como estado de sesión: la URL es compartible y el botón “atrás” funciona.
- **Valores desconocidos se ignoran**, no rompen el listado ni devuelven un error. Es una defensa simple contra parámetros manipulados.
- **Un solo método de filtros** para `index` y `buscar`: imposible que el listado y la búsqueda se comporten distinto.
- **`paginate(10)` y `withQueryString()`**: el tamaño está estandarizado y la paginación no pierde filtros.

### 2.3 Reglas de filtrado del dominio

Los filtros no son `where` sueltos: encapsulan reglas de negocio en el modelo.

```php
// app/Models/Producto.php
public const ESTADOS = [
    'activo'   => 'Activos',
    'inactivo' => 'Inactivos',
];

public const DESTINOS = [
    'comercial'        => 'Comercialización / Operación',
    'consumo_interno'  => 'Consumo interno',
];

public const FILTROS_STOCK = [
    'normal'    => 'Stock normal',
    'bajo'      => 'Stock bajo',
    'sin_stock' => 'Sin stock',
];

public function scopeConStock(Builder $query, string $estado): Builder
{
    return match ($estado) {
        'sin_stock' => $query->where('stock', '<=', 0),
        'bajo'      => $query->where('stock', '>', 0)
                              ->where('inventario', '>', 0)
                              ->whereRaw('(inventario - stock) * 4 >= inventario * 3'),
        'normal'    => $query->where('stock', '>', 0)
                              ->where(function (Builder $q) {
                                  $q->where('inventario', '<=', 0)
                                    ->orWhereRaw('(inventario - stock) * 4 < inventario * 3');
                              }),
        default => $query,
    };
}
```

Lecciones:

- **El filtro “stock bajo” es una regla del negocio**, no un `stock < X` arbitrario: significa “se consumió al menos el 75 % del inventario del ciclo”. Vive en el modelo y tiene pruebas.
- **La aritmética es entera** (`(inventario - stock) * 4 >= inventario * 3`) para no depender de `CEIL()` ni de redondeos entre SQLite y MySQL.
- **La alerta y el filtro comparten criterio**, aunque hoy hay una diferencia sutil: el filtro usa `stock <= 0` y el accesor `estaAgotado()` usa `stock === 0`. Si un ajuste deja stock negativo, el listado lo pinta como agotado pero el badge no. Ver hallazgo H-03.

### 2.4 El formulario de filtros

```blade
<form id="productos-filtros" method="GET" action="{{ route('productos.index') }}"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4"
      aria-label="Filtros de productos">

    <div class="flex items-center gap-2">
        <label for="filtro-categoria" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">
            Categoría
        </label>
        <select name="categoria_id" id="filtro-categoria" data-auto-submit
                aria-label="Filtrar por categoría"
                class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main ...">
            <option value="">Todas las categorías</option>
            @foreach($categorias as $categoriaId => $categoriaNombre)
                <option value="{{ $categoriaId }}"
                    {{ (string) request('categoria_id') === (string) $categoriaId ? 'selected' : '' }}>
                    {{ $categoriaNombre }}
                </option>
            @endforeach
        </select>
    </div>

    {{-- ...tres combos más: estado, destino, stock... --}}
</form>
```

Detalles que se deben conservar:

- `method="GET"` y `action` a la misma ruta.
- Cada `<select>` tiene `data-auto-submit`; el JS envía el formulario al cambiar.
- La opción vacía tiene un texto explícito (“Todas las categorías”, “Todo el stock”), no un guion.
- `request('param')` marca la opción activa, de modo que al recargar se ve el filtro aplicado.
- El formulario tiene `aria-label` y cada control tiene `aria-label` o `<label for>`.

### 2.5 La búsqueda dinámica

El endpoint devuelve datos ya formateados para la tabla:

```php
public function buscar(Request $request): JsonResponse
{
    $q = trim($request->input('q', ''));

    $query = $this->aplicarFiltros(Producto::with('categoria'), $request)
        ->when($q !== '', fn (Builder $qq) => $qq->where('nombre', 'like', "%{$q}%"));

    $productos = $query->orderBy('nombre')->limit(20)->get();

    return response()->json([
        'success'  => true,
        'total'    => $productos->count(),
        'productos' => $productos->map(fn ($p) => [
            'id'            => $p->id,
            'nombre'        => $p->nombre,
            'categoria'     => $p->categoria?->nombre ?? '—',
            'precio_compra' => number_format($p->precio_compra, 2),
            'precio_venta'  => $p->precio_venta === null ? '-' : number_format($p->precio_venta, 2),
            'stock'         => $p->stock,
            'stock_bajo'    => $p->esta_en_alerta,
            'sin_stock'     => $p->estaAgotado(),
            'activo'        => (bool) $p->activo,
            'foto'          => $p->foto_url,
            'edit_url'      => route('productos.edit', $p),
            'toggle_url'    => route('productos.toggleStatus', $p),
            'stock_url'     => route('productos.updateStock', $p),
            'destroy_url'   => route('productos.destroy', $p),
        ]),
    ]);
}
```

Detalles importantes:

- **La búsqueda respeta los filtros activos**: usa el mismo `aplicarFiltros`.
- **Límite de 20**: no se pagina la búsqueda; se asume que el usuario afina el término.
- **Las URLs se generan en el servidor** (`route()`), no se concatenan en JS.
- **Los valores numéricos se formatean en el servidor** para que tabla y tarjeta muestren lo mismo.

### 2.6 El JS del listado

```js
// resources/js/productos/index.js
export function construirUrlBusqueda(q, filtros = {}) {
    const params = new URLSearchParams();
    if (q) params.set('q', q);

    Object.entries(filtros).forEach(([clave, valor]) => {
        if (valor !== undefined && valor !== null && String(valor).trim() !== '') {
            params.set(clave, valor);
        }
    });

    return `/productos/buscar?${params.toString()}`;
}

export function leerFiltros() {
    const form = document.getElementById('productos-filtros');
    if (!form) return {};
    return Object.fromEntries(new FormData(form).entries());
}

export function initFiltros() {
    const form = document.getElementById('productos-filtros');
    if (!form) return;

    form.querySelectorAll('[data-auto-submit]').forEach((elemento) => {
        elemento.addEventListener('change', () => {
            if (form.checkValidity()) form.requestSubmit();
        });
    });
}

export function initBuscador() {
    const input = document.getElementById('buscador-productos');
    // ...
    const originalTbody = tbody.innerHTML;
    const originalPagination = pagination ? pagination.innerHTML : '';
    const originalCards = cards ? cards.innerHTML : '';

    let debounceTimer;
    let lastQuery = '';

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const q = input.value.trim();
        if (q === lastQuery) return;
        debounceTimer = setTimeout(() => ejecutarBusqueda(q), 400);
    });

    async function ejecutarBusqueda(q) {
        lastQuery = q;

        if (q === '') {
            tbody.innerHTML = originalTbody;
            if (pagination) pagination.innerHTML = originalPagination;
            if (cards) cards.innerHTML = originalCards;
            if (noResults) noResults.classList.add('hidden');
            if (searchInfo) searchInfo.classList.add('hidden');
            return;
        }

        const response = await fetch(construirUrlBusqueda(q, leerFiltros()), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        });
        const data = await response.json();
        // ...render de filas y tarjetas, contador y estado sin resultados...
    }
}
```

Lo que hay que copiar:

- **Debounce de 400 ms**: no se dispara una petición por tecla.
- **Restauración del HTML original** al vaciar el campo, incluida la paginación.
- **La paginación se oculta mientras hay búsqueda activa** (la búsqueda no pagina).
- **Contador de resultados** (`N resultados para "..."`).
- **Estado sin resultados** separado del estado “no hay registros”.

### 2.7 Por qué este patrón funciona (y qué no copiar)

Funciona porque:

1. **La URL es el estado.** Compartir un enlace lleva al mismo listado filtrado; no hay estado oculto.
2. **El backend es la fuente de verdad.** Los filtros y la búsqueda usan el mismo método; no hay dos definiciones de “stock bajo”.
3. **Los filtros son combinables.** Cada uno se agrega con `when`, sin condicionales anidados.
4. **Los valores inválidos no rompen.** `array_key_exists` evita que un `?estado=xyz` cambie el resultado.
5. **La UI es consistente en móvil y escritorio.** Tabla y tarjetas comparten hooks (`data-stock-value`, `data-badge`, `data-toggle-status`).

Lo que **no** conviene copiar tal cual:

| Limitación del modelo actual | Por qué | Mejora propuesta |
| --- | --- | --- |
| El buscador está **fuera** del formulario de filtros. | Al cambiar un filtro se recarga la página y **se pierde el texto buscado**. | Incluir `q` en el mismo formulario (input `name="q"`) o sincronizar un hidden. |
| `total` en la respuesta AJAX es `min(coincidencias, 20)`. | El contador dice “20 resultados” aunque haya 200. | Devolver `total = $query->count()` y `mostrados = $items->count()`. |
| No hay botón **“Limpiar filtros”**. | Con 3–4 filtros activos, volver a “todos” exige cambiarlos uno por uno. | Enlace a `route('productos.index')`. |
| No hay **chips de filtros activos**. | Si el listado sale vacío, no se ve por qué. | Chips removibles con `fullUrlWithoutQuery()`. |
| No hay **orden** configurable. | En inventario se necesita “stock ascendente”; en ventas, “total descendente”. | Select `orden` con mapa whitelist. |
| El AJAX no cancela peticiones anteriores. | Respuestas viejas pueden llegar después y pisar el resultado. | `AbortController` + comparación de secuencia. |
| El borrado en filas AJAX usa `onsubmit="confirm(...)"`. | Rompe la convención SweetAlert (`data-confirm`) y es JS inline. | `data-confirm` (ya hay delegación global en `confirmations.js`). |
| La búsqueda es solo por `nombre`. | No permite encontrar por descripción ni marca. | Mantener nombre + agregar campos según el módulo. |

---

## 3. Mapa de datos: qué guarda cada listado

### 3.1 Dominios de datos

El sistema se entiende mejor por dominios que por carpetas de controladores:

| Dominio | Tablas principales | Qué representa | Dimensiones naturales de filtro | Sensibilidad |
| --- | --- | --- | --- | --- |
| **Catálogo comercial** | `categorias`, `marcas`, `servicios`, `tipos_vehiculo`, `metodos_pago` | Lo que el negocio vende o usa para clasificar. | Nombre, estado/visibilidad, precio, uso, orden web. | Baja |
| **Personas** | `clientes`, `trabajadores`, `users`, `proveedores` | Quién compra, quién atiende, quién opera el sistema y quién abastece. | Identidad (DNI/RUC/email), nombre, estado, rol, fechas, contacto. | **Alta** (DNI, teléfono, email, IP) |
| **Activos** | `vehiculos` | El vehículo físico que recibe el servicio. | Placa, VIN, marca, modelo, dueño, historial. | Media |
| **Operaciones de ingreso** | `ventas`, `lavados`, `cambio_aceites`, `pagos`, `detalle_*`, pivotes | El servicio o venta realizado y cómo se cobró. | Fecha, estado, cliente/vehículo, trabajador, caja, método de pago, monto, producto/servicio. | Media |
| **Abastecimiento** | `compras`, `detalle_compras` | La mercadería que entra y su costo. | Proveedor, documento, estado, fecha, monto, usuario, caja/egreso. | Media |
| **Inventario** | `productos`, `movimientos_kardex`, `ajustes_inventario`, `detalle_ajustes_inventario`, `devoluciones_venta`, `detalle_devoluciones_venta` | Existencias, su historial y sus correcciones. | Producto, tipo/fuente, fecha, cantidad, costo, origen, usuario. | Media |
| **Caja** | `cajas`, `egresos_caja`, `pagos` | El turno de caja, sus ingresos, egresos y arqueo. | Fecha, usuario, estado, método, categoría de gasto, diferencia. | **Alta** (montos) |
| **Auditoría** | `registros_auditoria` | Quién hizo qué, cuándo y desde dónde. | Módulo, acción, usuario, registro, fecha, IP. | **Alta** |
| **Web** | `sitio_paginas`, `sitio_versiones`, `sitio_medios`, `sitio_ajustes`, `equipo_web` | Contenido publicado, versiones, medios y equipo. | Página, versión, usuario, fecha, visibilidad. | Baja |

### 3.2 Inventario de listados del panel

| # | Listado | Ruta (`name`) | Vista | Modelo / tabla | Volumen | Escritura | Búsqueda hoy | Filtros hoy | Pag. |
| ---: | --- | --- | --- | --- | --- | --- | --- | ---: | ---: |
| 1 | Productos | `productos.index` | `productos/index` | `Producto` / `productos` | Medio | CRUD, stock, toggle | **Sí** (nombre, AJAX) | 4 | 10 |
| 2 | Categorías | `categorias.index` | `categorias/index` | `Categoria` / `categorias` | Bajo | CRUD | **Sí** (nombre, AJAX) | 0 | — |
| 3 | Marcas | `marcas.index` | `marcas/index` | `Marca` / `marcas` | Bajo | CRUD | **Sí** (nombre, AJAX) | 0 | 10 |
| 4 | Servicios | `servicios.index` | `servicios/index` | `Servicio` / `servicios` | Bajo | CRUD, toggle | No | 0 | 10 |
| 5 | Tipos de vehículo | `tipos-vehiculo.index` | `tipos-vehiculo/index` | `TipoVehiculo` / `tipos_vehiculo` | Bajo | CRUD | No | 0 | 10 |
| 6 | Métodos de pago | `metodos-pago.index` | `metodos-pago/index` | `MetodoPago` / `metodos_pago` | Bajo | CRUD | No | 0 | 10 |
| 7 | Clientes | `clientes.index` | `clientes/index` | `Cliente` / `clientes` | **Alto** | CRUD, modal | No | 0 | 10 |
| 8 | Vehículos | `vehiculos.index` | `vehiculos/index` | `Vehiculo` / `vehiculos` | **Alto** | CRUD | No | 0 | 10 |
| 9 | Trabajadores | `trabajadores.index` | `trabajadores/index` | `Trabajador` / `trabajadores` | Medio | CRUD, toggle | No | 0 | 10 |
| 10 | Usuarios | `users.index` | `users/index` | `User` / `users` | Bajo | CRUD, toggle | No | 0 | 10 |
| 11 | Roles | `roles.index` | `roles/index` | `Role` / `roles` | Bajo | CRUD | No | 0 | — |
| 12 | Proveedores | `proveedores.index` | `proveedores/index` | `Proveedor` / `proveedores` | Bajo | CRUD | No | 0 | 10 |
| 13 | Ventas | `ventas.index` | `ventas/index` | `Venta` / `ventas` | **Alto** | Ver, ticket, eliminar | No | 0 | 10 |
| 14 | Lavados pendientes | `lavados.index` | `lavados/pendientes` | `Lavado` / `lavados` | **Alto** | Crear, confirmar | No | 0 | 10 |
| 15 | Lavados confirmados | `lavados.confirmados` | `lavados/confirmados` | `Lavado` / `lavados` | **Alto** | Ver, ticket, editar, eliminar | No | 0 | 10 |
| 16 | Cambio pendientes | `cambio-aceite.index` | `cambio-aceite/pendientes` | `CambioAceite` / `cambio_aceites` | Medio | Crear, confirmar | No | 0 | 10 |
| 17 | Cambio confirmados | `cambio-aceite.confirmados` | `cambio-aceite/confirmados` | `CambioAceite` / `cambio_aceites` | Medio | Ver, ticket, editar, eliminar | No | 0 | 10 |
| 18 | Compras | `compras.index` | `compras/index` | `Compra` / `compras` | Medio | CRUD, recibir, anular | No | 2 | 10 |
| 19 | Ajustes | `ajustes.index` | `ajustes/index` | `AjusteInventario` / `ajustes_inventario` | Medio | Crear, ver | No | 1 | 10 |
| 20 | Kardex | `kardex.index` | `kardex/index` | `MovimientoKardex` / `movimientos_kardex` | **Alto** | Solo lectura | Parcial (`origen_id`) | 5 | 10 |
| 21 | Devoluciones | `devoluciones.index` | `devoluciones/index` | `DevolucionVenta` / `devoluciones_venta` | Bajo | Crear desde venta, ver | No | 0 | 10 |
| 22 | Caja historial | `caja.historial` | `caja/historial` | `Caja` / `cajas` | Medio | Ver detalle | No | 0 | 10 |
| 23 | Auditoría | `auditoria.acciones.index` | `auditoria/acciones/index` | `RegistroAuditoria` / `registros_auditoria` | **Alto** | Solo lectura | Parcial (`auditable_id`) | 5 | 15 |

> **Nota de volumen:** “Alto” significa que la tabla crece todos los días y la paginación de 10 hace inútil el recorrido manual. “Bajo” significa catálogo pequeño (< 100 filas) donde el scroll es aceptable.

### 3.3 Qué columnas ve el usuario y qué columnas existen

Un listado no debe filtrar por campos que no muestra, salvo que el filtro sea la forma de encontrarlos. Este es el contraste entre lo visible y lo filtrable:

| Listado | Columnas visibles | Campos existentes no explotados en el listado |
| --- | --- | --- |
| Productos | Foto, nombre, descripción, categoría, destino, precio compra/venta, stock, activo, acciones | **Marca**, stock mínimo, inventario, precio incoherente, fechas |
| Categorías | Nombre, descripción, contador, acciones | `visible_web`, `orden`, `slug`, icono, imagen |
| Marcas | Foto, nombre, descripción, productos, acciones | `visible_web`, `orden` |
| Servicios | Imagen, nombre, descripción, precio, estado, acciones | `por_unidad`, `orden`, icono, uso en lavados |
| Tipos de vehículo | Nombre, descripción, precio, acciones | Uso en lavados |
| Métodos de pago | Nombre, código, estado, acciones | `es_efectivo`, `orden`, uso en pagos |
| Clientes | DNI, nombre, acciones | **Teléfono**, apellidos, vehículos, lavados, cuenta web, fecha de alta |
| Vehículos | Placa, cliente, marca, modelo, color, acciones | VIN, serie, motor, historial |
| Trabajadores | Foto, DNI, nombre, estado, acciones | **Pago diario**, asistencias, servicios realizados |
| Usuarios | Nombre, email, rol, estado, acciones | Último acceso, email verificado, bloqueo, permisos directos |
| Roles | Nombre, permisos, acciones | Nada relevante |
| Proveedores | RUC, razón social, dirección, estado tributario, condición, estado, acciones | Compras asociadas, fechas |
| Ventas | Correlativo, fecha, usuario, subtotal, total, pago, acciones | **Productos**, observación, caja, devoluciones |
| Lavados confirmados | Foto, fecha, cliente, vehículo, trabajadores, precio, total, pago, tiempo, acciones | **Servicios**, nivel de suciedad, ETA, caja, usuario, tipo de vehículo |
| Cambio confirmados | Foto, fecha, cliente, vehículo, trabajadores, total, pago, tiempo, acciones | **Productos**, descripción, caja, usuario |
| Compras | Correlativo, proveedor, fecha, tipo/número doc., estado, subtotal, total, acciones | Usuario, caja, egreso, fecha de recepción/anulación, líneas |
| Ajustes | Correlativo, tipo, motivo, usuario, fecha, acciones | Observaciones, productos y cantidades |
| Kardex | Fecha, producto, tipo, cantidad, stock antes/después, fuente, origen, usuario | Costo unitario/total |
| Devoluciones | Correlativo, venta, tipo, motivo, total, usuario, fecha, acciones | Productos, caja, venta nueva |
| Caja historial | Fecha/usuario, monto inicial, ingresos, egresos, balance, diferencia, acciones | Arqueo (esperado/contado/observación), fecha de cierre, métodos |
| Auditoría | Fecha, módulo, acción, registro, usuario | IP, user agent, datos antes/después |

Conclusión: **hay datos suficientes para filtros útiles sin migraciones de esquema** en la mayoría de módulos. Las excepciones que sí requieren datos nuevos se marcan en las fichas (por ejemplo, un correlativo humano para lavados o un cliente opcional en ventas).

---

## 4. Catálogo de tipos de filtro reutilizables

No se debe inventar un control distinto por módulo. Estos son los diez tipos que cubren el 95 % de los casos.

### T1. Búsqueda de texto libre (`q`)

| Aspecto | Definición |
| --- | --- |
| **Control** | `<input type="search" name="q">` con ícono de lupa. |
| **Comportamiento** | Debounce 400 ms + AJAX; al vaciar, restaura el listado. |
| **Backend** | `trim`, longitud máxima 80, colapsar espacios, neutralizar `%` y `_`. |
| **Consulta** | `where(columna, 'like', "%{$q}%")` agrupado con `orWhere` dentro de un closure. |
| **Cuándo usar** | Cuando el usuario conoce un identificador (placa, DNI, correlativo, RUC, nombre). |
| **Cuándo no** | Listas de ≤ 20 filas donde el scroll es suficiente. |

### T2. Select de catálogo (`<relacion>_id`)

| Aspecto | Definición |
| --- | --- |
| **Control** | `<select name="categoria_id">` con “Todas las …”. |
| **Origen** | `Modelo::orderBy('nombre')->pluck('nombre','id')`. |
| **Consulta** | `where('categoria_id', $id)` solo si `filled` y `> 0`. |
| **Cuándo usar** | FK con cardinalidad baja/media (categorías, marcas, proveedores, tipos, usuarios). |
| **Cuándo no** | FK con cientos/miles de filas (productos): usar autocompletado. |

### T3. Select de enumeración (`estado`, `tipo`, `fuente`)

| Aspecto | Definición |
| --- | --- |
| **Control** | `<select name="estado">` con opción vacía. |
| **Origen** | Constante del modelo (`Producto::ESTADOS`, `AjusteInventario::TIPOS`, `KardexService::FUENTES`). |
| **Consulta** | `when(array_key_exists($valor, CONST), fn ($q) => $q->where('columna', $valor))`. |
| **Cuándo usar** | Valores cerrados y estables. |
| **Regla** | Nunca hardcodear las opciones en la vista si existe una constante; la vista debe leer el catálogo. |

### T4. Booleano / sí-no (`activo=1`, `visible_web=1`, `es_efectivo=1`)

| Aspecto | Definición |
| --- | --- |
| **Control** | Select de tres estados: “Todos”, “Sí”, “No”. No usar checkbox suelto. |
| **Consulta** | `where('activo', $valor === '1')`. |
| **Cuándo usar** | Segmentar activos/inactivos, visibles/ocultos, con/sin foto. |
| **Regla** | El valor vacío significa “todos”; no enviar `0` por defecto. |

### T5. Rango de fechas (`desde`, `hasta` + presets)

| Aspecto | Definición |
| --- | --- |
| **Control** | Dos `<input type="date">` + selector de periodo (“Hoy”, “Ayer”, “7 días”, “Este mes”, “Mes anterior”, “Personalizado”). |
| **Backend** | `CarbonImmutable::today()` en `America/Lima`; `desde` inclusive; `hasta` inclusive. |
| **Consulta** | Para columnas `date`: `whereDate`. Para `datetime`: `>= desde 00:00` y `< hasta + 1 día`. |
| **Cuándo usar** | Ventas, lavados, cambios, compras, kardex, devoluciones, caja, auditoría. |
| **Regla** | No calcular fechas en JS; el servidor decide los límites. |

### T6. Rango numérico (`*_min`, `*_max`)

| Aspecto | Definición |
| --- | --- |
| **Control** | Dos `<input type="number" step="0.01">` o un select de tramos (“0–50”, “51–200”, “200+”). |
| **Backend** | `numeric`, `min:0`, y validar `min <= max`. |
| **Consulta** | `when($min !== null, fn ($q) => $q->where('total', '>=', $min))`. |
| **Cuándo usar** | Detectar excepciones: totales altos, diferencias de caja, precios fuera de rango, stock. |
| **Cuándo no** | Como filtro principal; el usuario rara vez recuerda el monto exacto. |

### T7. Estado derivado / regla de negocio (`stock`, `acceso`, `diferencia`, `eta`)

| Aspecto | Definición |
| --- | --- |
| **Control** | Select con etiquetas de negocio (“Stock normal”, “Stock bajo”, “Sin stock”). |
| **Backend** | `scope` en el modelo, no `where` en el controlador. |
| **Cuándo usar** | Cuando el estado no es una columna sino una combinación (75 % consumido, caja cuadrada/sobrante/faltante, ETA vencido). |
| **Regla** | El scope debe tener pruebas propias y compartirse con los badges de la vista. |

### T8. Existencia relacional (“con / sin”)

| Aspecto | Definición |
| --- | --- |
| **Control** | Select “Todos”, “Con …”, “Sin …”. |
| **Consulta** | `has('relacion')` / `doesntHave('relacion')` o `whereHas`. |
| **Cuándo usar** | Calidad de datos y seguimiento: clientes sin vehículos, productos sin marca, proveedores sin compras, ventas con devolución, trabajadores sin asistencia. |
| **Regla** | No usar `join` manual; `whereHas` evita duplicados y respeta el query builder. |

### T9. Orden (`orden`)

| Aspecto | Definición |
| --- | --- |
| **Control** | `<select name="orden">` con 3–5 opciones. |
| **Backend** | Mapa whitelist `['recientes' => fn($q) => $q->latest('id'), ...]`; nunca pasar el valor a `orderBy` directamente. |
| **Cuándo usar** | Listados donde el orden por defecto no cubre la pregunta (“mayor total”, “stock ascendente”, “nombre A-Z”). |
| **Regla** | Agregar un desempate por `id` para que la paginación sea estable. |

### T10. Chips de filtros activos y “Limpiar”

| Aspecto | Definición |
| --- | --- |
| **Control** | Fila de chips debajo de los filtros: `Categoría: Ceras ×`, `Estado: Activos ×`, `Limpiar todo`. |
| **Backend** | Cada chip enlaza a `request()->fullUrlWithoutQuery(['param'])`. |
| **Cuándo usar** | Siempre que haya 3 o más filtros. |
| **Utilidad** | Evita el “no sé por qué sale vacío” y permite quitar un filtro sin tocar los demás. |

---

## 5. Cómo organizar la barra de filtros

### 5.1 Jerarquía visual

```
┌──────────────────────────────────────────────────────────────────────┐
│  Título del listado                          [ Buscar…        ] [+]  │
├──────────────────────────────────────────────────────────────────────┤
│  [Estado ▾] [Categoría ▾] [Fecha ▾] [Orden ▾]        [Limpiar]      │
│  Filtros activos:  (Activos ×)  (Ceras ×)                            │
│  Mostrando 1–10 de 137                                               │
├──────────────────────────────────────────────────────────────────────┤
│  Tabla (escritorio) / Tarjetas (móvil)                               │
│  …                                                                   │
│  Paginación                                                          │
└──────────────────────────────────────────────────────────────────────┘
```

### 5.2 Reglas de organización

1. **Buscador arriba a la derecha**, junto al botón de acción principal (`Crear …`). Es el punto de entrada más usado.
2. **Filtros en una fila debajo del encabezado**, en grid:
   - 1 filtro: ancho completo.
   - 2–3 filtros: `sm:grid-cols-2 lg:grid-cols-3`.
   - 4 filtros: `sm:grid-cols-2 lg:grid-cols-4` (patrón de Productos).
   - 5–6 filtros: `lg:grid-cols-6` con `sm:col-span-2` para fechas.
3. **Máximo 4 controles visibles** en escritorio. Si hay más, los secundarios van a un panel “Más filtros” colapsable.
4. **El filtro más usado va primero**: estado/fecha en operaciones; texto en maestros.
5. **La búsqueda y los filtros deben compartir formulario** o sincronizar `q`; si no, cambiar un filtro borra el texto.
6. **El botón “Limpiar”** aparece solo si hay algún filtro activo.
7. **El contador** va debajo de los filtros, alineado a la izquierda, con `aria-live="polite"`.
8. **En móvil**, los filtros se apilan; si ocupan más de una pantalla, se envuelven en un `<details>` o panel “Filtros (3)” con contador de activos.
9. **No duplicar el título**: el `<h1>` ya dice el módulo; la barra no repite “Filtros de productos” en texto visible, solo en `aria-label`.
10. **No usar modales para filtros** en listados operativos: el usuario necesita ver el resultado mientras ajusta.

### 5.3 Estados vacíos: tres mensajes distintos

| Situación | Mensaje | Acción |
| --- | --- | --- |
| No hay registros en absoluto | “No hay ventas registradas.” | Botón “Nueva venta”. |
| Hay registros, pero los filtros no coinciden | “No hay ventas que coincidan con los filtros.” | “Limpiar filtros”. |
| La búsqueda AJAX no encontró | “No se encontraron ventas con ese criterio.” | Limpiar el buscador. |

El listado de Productos ya distingue los dos primeros en servidor y el tercero en JS. Hay que mantener esa separación en todos los módulos.

### 5.4 Accesibilidad y modo oscuro

- Cada control tiene `<label for>` o `aria-label`; los selects llevan `aria-label` con el verbo (“Filtrar por estado”).
- El contador usa `aria-live="polite"` para que un lector de pantalla anuncie el cambio.
- Los chips tienen `aria-label="Quitar filtro Estado"`.
- Los inputs usan las clases semánticas: `input-main`, `border-main`, `text-secondary`, `bg-surface`.
- Nunca usar negro puro; seguir `.kiro/guia-modo-oscuro.md`.
- En móvil, los controles deben tener al menos 44 px de alto (`min-h-11`) si son acciones; los selects pueden quedar en `py-2` pero con separación suficiente.

### 5.5 Qué NO hacer

- No poner filtros que requieran recargar manualmente (botón “Filtrar”) salvo en reportes con muchos campos; en listados operativos, auto-envío.
- No usar `localStorage` para recordar filtros: produce resultados “fantasma” que el usuario no sabe por qué aparecen.
- No ordenar por columnas haciendo clic en el `<th>` sin indicador visual; si se implementa, usar flechas y `aria-sort`.
- No mostrar filtros de campos que el usuario no entiende (p. ej. `auditable_type`); traducir a “Módulo”.
- No filtrar por datos sensibles sin permiso (DNI, teléfono, email, IP).

---

## 6. Receta de implementación

### 6.1 Backend: estructura recomendada

```
app/
├── Http/Controllers/
│   └── VentaController.php          # index() + buscar() + aplicarFiltros()
├── Support/
│   └── FiltrosListado.php           # helpers de texto, fechas y orden
└── Models/
    └── Venta.php                    # scopes de negocio (con/sin devolución, etc.)
```

`app/Support/FiltrosListado.php` (nuevo, sin dependencias de dominio):

```php
<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class FiltrosListado
{
    /** Texto limpio y acotado para búsquedas. */
    public static function texto(Request $request, string $clave = 'q', int $max = 80): string
    {
        $texto = trim((string) $request->input($clave, ''));
        $texto = preg_replace('/\s+/u', ' ', $texto) ?? '';

        return mb_substr($texto, 0, $max);
    }

    /**
     * Patrón LIKE seguro: convierte los comodines del usuario en espacios.
     * Evita que un `%` o `_` altere el resultado sin depender de ESCAPE,
     * que no se comporta igual en SQLite y MySQL.
     */
    public static function like(string $texto): string
    {
        return '%'.str_replace(['%', '_'], ' ', $texto).'%';
    }

    /** Rango de fechas inclusivo y compatible con columnas date y datetime. */
    public static function rangoFechas(
        Builder $query,
        Request $request,
        string $columna = 'created_at'
    ): Builder {
        $desde = $request->filled('desde')
            ? CarbonImmutable::parse($request->input('desde'))->startOfDay()
            : null;

        $hasta = $request->filled('hasta')
            ? CarbonImmutable::parse($request->input('hasta'))->startOfDay()->addDay()
            : null;

        return $query
            ->when($desde, fn (Builder $q) => $q->where($columna, '>=', $desde))
            ->when($hasta, fn (Builder $q) => $q->where($columna, '<', $hasta));
    }

    /** Orden whitelist: el valor de la URL nunca llega a orderBy. */
    public static function orden(
        Builder $query,
        ?string $orden,
        array $mapa,
        string $porDefecto
    ): Builder {
        $callback = $mapa[$orden] ?? $mapa[$porDefecto];

        return $callback($query);
    }
}
```

> **Por qué `like()` reemplaza `%` y `_` en vez de escaparlos:** `LIKE ... ESCAPE` funciona distinto en SQLite y MySQL; reemplazar los comodines por espacios mantiene el comportamiento estable en desarrollo, pruebas y producción. El costo es que no se puede buscar el carácter literal `%`, algo irrelevante en este dominio.

**Validación de fechas:** antes de usarlas, validar en el controlador:

```php
$request->validate([
    'desde' => ['nullable', 'date_format:Y-m-d'],
    'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
]);
```

**Zona horaria:** usar `CarbonImmutable::today()` y `now()` de la app (`America/Lima`), nunca `date()` crudo ni la hora del servidor. Ver la regla crítica en `AGENTS.md`.

### 6.2 Backend: patrón de `index()` + `buscar()`

```php
public function index(Request $request): View
{
    $request->validate([
        'desde' => ['nullable', 'date_format:Y-m-d'],
        'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        'total_min' => ['nullable', 'numeric', 'min:0'],
        'total_max' => ['nullable', 'numeric', 'min:0', 'gte:total_min'],
    ]);

    $query = $this->aplicarFiltros(
        Venta::with(['user', 'pagos.metodoPago']),
        $request
    );

    $ventas = FiltrosListado::orden($query, $request->input('orden'), [
        'recientes' => fn ($q) => $q->latest('created_at')->latest('id'),
        'antiguos'  => fn ($q) => $q->oldest('created_at')->oldest('id'),
        'total_desc' => fn ($q) => $q->orderByDesc('total')->orderByDesc('id'),
        'total_asc'  => fn ($q) => $q->orderBy('total')->orderBy('id'),
    ], 'recientes')
        ->paginate(10)
        ->withQueryString();

    return view('ventas.index', [
        'ventas'       => $ventas,
        'usuarios'     => User::orderBy('name')->pluck('name', 'id'),
        'metodosPago'  => MetodoPago::orderBy('orden')->pluck('nombre', 'codigo'),
        'filtros'      => $request->only([
            'q', 'desde', 'hasta', 'usuario_id', 'metodo_pago',
            'total_min', 'total_max', 'con', 'orden',
        ]),
    ]);
}

private function aplicarFiltros(Builder $query, Request $request): Builder
{
    $q = FiltrosListado::texto($request);
    $like = FiltrosListado::like($q);

    $query = $query
        ->when($q !== '', function (Builder $q) use ($like) {
            $q->where(function (Builder $sub) use ($like) {
                $sub->where('correlativo', 'like', $like)
                    ->orWhere('observacion', 'like', $like)
                    ->orWhereHas('detalles.producto', fn (Builder $p) => $p->where('nombre', 'like', $like));
            });
        })
        ->when($request->filled('usuario_id'),
            fn (Builder $q) => $q->where('user_id', $request->integer('usuario_id')))
        ->when($request->filled('metodo_pago'),
            fn (Builder $q) => $q->whereHas('pagos.metodoPago',
                fn (Builder $m) => $m->where('codigo', $request->string('metodo_pago')->toString())))
        ->when($request->filled('total_min'),
            fn (Builder $q) => $q->where('total', '>=', $request->float('total_min')))
        ->when($request->filled('total_max'),
            fn (Builder $q) => $q->where('total', '<=', $request->float('total_max')))
        ->when($request->input('con') === 'devolucion',
            fn (Builder $q) => $q->has('devoluciones'))
        ->when($request->input('con') === 'sin_devolucion',
            fn (Builder $q) => $q->doesntHave('devoluciones'));

    return FiltrosListado::rangoFechas($query, $request, 'created_at');
}
```

Puntos clave:

- **`rangoFechas()` se aplica al final** para no romper la cadena de filtros y para que el helper sea el único dueño de los límites de fecha.
- **`whereHas('pagos.metodoPago')`** no duplica filas: usa `exists`.
- **`orWhereHas` dentro de un closure** evita que el `OR` se escape y anule los demás filtros.
- **`float()`/`integer()`** convierten el input; la validación ya garantizó el formato.
- **Validar también en `buscar()`**: si el endpoint AJAX no pasa por `index()`, debe repetir las reglas de `desde`, `hasta`, `total_min` y `total_max`; de lo contrario un `?desde=abc` puede lanzar una excepción al parsear la fecha.

### 6.3 Backend: endpoint de búsqueda con HTML (recomendado)

Para módulos con tabla y tarjeta complejas, el endpoint devuelve el HTML ya renderizado:

```php
public function buscar(Request $request): JsonResponse
{
    $q = FiltrosListado::texto($request);

    $query = $this->aplicarFiltros(Venta::with(['user', 'pagos.metodoPago']), $request);

    $total = (clone $query)->count();

    $ventas = FiltrosListado::orden($query, $request->input('orden'), [
        'recientes' => fn ($q) => $q->latest('created_at')->latest('id'),
        'antiguos'  => fn ($q) => $q->oldest('created_at')->oldest('id'),
        'total_desc' => fn ($q) => $q->orderByDesc('total')->orderByDesc('id'),
        'total_asc'  => fn ($q) => $q->orderBy('total')->orderBy('id'),
    ], 'recientes')->limit(20)->get();

    return response()->json([
        'success'        => true,
        'total'          => $total,
        'mostrados'      => $ventas->count(),
        'truncado'       => $total > $ventas->count(),
        'html'           => view('ventas.partials.filas', compact('ventas'))->render(),
        'html_tarjetas'  => view('ventas.partials.tarjetas', compact('ventas'))->render(),
    ]);
}
```

Ventajas frente a construir filas en JS:

- **Una sola fuente de markup**: `partials/filas.blade.php` se usa en el `index` y en `buscar`.
- **Los hooks (`data-confirm`, `data-toggle-status`, `data-requiere-caja`) ya vienen** del Blade.
- **No hay que replicar`escapeHtml`** ni preocuparse por XSS en cada campo.
- **La tarjeta móvil se actualiza igual** que la tabla.

La desventaja es que la respuesta pesa más; con límite 20 y debounce es aceptable.

### 6.4 Vista: estructura estándar

```blade
@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- 1. Flash messages --}}
    @include('partials.errores-validacion')

    {{-- 2. Encabezado: título + buscador + acción principal --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Ventas</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                {{-- lupa --}}
                <input type="search" name="q" value="{{ request('q') }}"
                       id="buscador-ventas"
                       data-buscar-url="{{ route('ventas.buscar') }}"
                       placeholder="Buscar por correlativo o producto…"
                       autocomplete="off"
                       aria-label="Buscar ventas"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 ...">
            </div>

            <a href="{{ route('ventas.create') }}" data-requiere-caja
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 ...">
                Nueva venta
            </a>
        </div>
    </div>

    {{-- 3. Filtros: mismo formulario que el buscador --}}
    <form id="ventas-filtros" method="GET" action="{{ route('ventas.index') }}"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4"
          aria-label="Filtros de ventas">
        {{-- q va dentro del form para que no se pierda al cambiar un filtro.
             El JS sincroniza este hidden con el input visible del encabezado. --}}
        <input type="hidden" name="q" value="{{ request('q') }}" id="ventas-q-oculto">

        <div class="flex items-center gap-2">
            <label for="filtro-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="filtro-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        {{-- … más filtros … --}}

        <div class="flex items-end gap-2">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">
                Filtrar
            </button>
            <a href="{{ route('ventas.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg">
                Limpiar
            </a>
        </div>
    </form>

    {{-- 4. Chips de filtros activos (opcional pero recomendado; partial nuevo) --}}
    @include('partials.filtros-activos', ['excepto' => ['page']])

    {{-- 5. Contador --}}
    <p id="ventas-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    {{-- 6. Estados vacíos --}}
    @if($ventas->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ request()->hasAny(['q', 'desde', 'hasta', 'usuario_id', 'metodo_pago', 'total_min', 'total_max', 'con'])
                ? 'No hay ventas que coincidan con los filtros.'
                : 'No hay ventas registradas.' }}
        </div>
    @else
        <div id="ventas-no-results" class="hidden text-center py-12 text-gray-500 text-sm">
            No se encontraron ventas con ese criterio.
        </div>

        {{-- 7. Tarjetas móviles --}}
        <x-lista-movil id="ventas-cards" :items="$ventas" vista="ventas.partials.card" class="mb-4" />

        {{-- 8. Tabla escritorio --}}
        <div id="ventas-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th class="px-4 py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Correlativo</th>
                        {{-- … --}}
                    </tr>
                </thead>
                <tbody id="ventas-tbody" class="bg-surface divide-y divide-main">
                    @include('ventas.partials.filas', ['ventas' => $ventas])
                </tbody>
            </table>
        </div>

        {{-- 9. Paginación --}}
        <div id="ventas-pagination" class="mt-4">
            {{ $ventas->links() }}
        </div>
    @endif
</div>

@vite('resources/js/ventas/index.js')
@endsection
```

Notas:

- **El input de búsqueda está dentro del `<form>`** (o sincronizado con el hidden `q`). Así, cambiar un filtro conserva el texto.
- **`partials/filas.blade.php`** contiene solo el `@foreach` de `<tr>`; se reutiliza en `index` y `buscar`.
- **`partials/tarjetas.blade.php`** contiene solo el `@foreach` que incluye `partials/card`.
- **`partials/filtros-activos.blade.php`**, `ventas/partials/filas.blade.php` y `ventas/partials/tarjetas.blade.php` **son archivos nuevos** de la implementación; no existen todavía en el repositorio.
- **`@vite` va al final** del `@section('content')`; nunca scripts inline.
- **Los ids siguen la convención** `<modulo>-tbody`, `<modulo>-cards`, `<modulo>-no-results`, `<modulo>-search-info`, `<modulo>-table-wrapper`, `<modulo>-pagination`.

### 6.5 JS: helper genérico

El helper actual `utils/buscador-lista.js` no combina el texto con los filtros. Se propone extenderlo (o crear `utils/buscador-listado.js`) con este contrato:

```js
import { initBuscadorLista } from '../utils/buscador-lista.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorLista({
        inputId: 'buscador-ventas',
        formId: 'ventas-filtros',      // nuevo: lee los filtros activos
        tbodyId: 'ventas-tbody',
        contenedorId: 'ventas-table-wrapper',
        sinResultadosId: 'ventas-no-results',
        infoId: 'ventas-search-info',
        paginacionId: 'ventas-pagination',
        tarjetasId: 'ventas-cards',
        autoSubmit: true,              // nuevo: engancha data-auto-submit
    });
});
```

Comportamiento esperado:

1. Al escribir, `debounce 400 ms`; si el texto no cambió, no consulta.
2. Construye `URLSearchParams` con `q` + todos los campos no vacíos del formulario, **excepto** `q` (para no duplicarlo) y `page`.
3. Cancela la petición anterior con `AbortController`.
4. Si el texto queda vacío, restaura el HTML original (tabla, tarjetas y paginación).
5. Si hay resultados, reemplaza `tbody` y tarjetas, oculta la paginación, muestra el contador.
6. Si `truncado`, el contador dice “Mostrando 20 de 137”.
7. Si no hay resultados, vacía ambos contenedores, oculta la tabla y muestra el estado sin resultados.

Pseudocódigo del núcleo:

```js
let controlador;

async function buscar(q) {
    controlador?.abort();
    controlador = new AbortController();

    const params = new URLSearchParams({ q });
    new FormData(form).forEach((valor, clave) => {
        if (clave !== 'q' && clave !== 'page' && String(valor).trim() !== '') {
            params.set(clave, valor);
        }
    });

    const respuesta = await fetch(`${endpoint}?${params}`, {
        signal: controlador.signal,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
    });

    const data = await respuesta.json();
    if (!data.success) throw new Error('Respuesta no exitosa');

    tbody.innerHTML = data.html;
    tarjetas.innerHTML = data.html_tarjetas;
    // contador, estados vacíos, paginación…
}
```

### 6.6 Rutas

Reglas obligatorias del proyecto:

1. **La ruta `buscar` va antes del `Route::resource`** para que no la capture el binding de modelo.
2. **La ruta `buscar` vive dentro del mismo grupo de permisos que `index`**; si no, un usuario sin permiso podría consultar datos por URL directa.
3. **Nombre en español**: `<modulo>.buscar`.

```php
Route::middleware(['auth', 'permission:acceso-ventas'])->group(function () {
    Route::get('ventas/buscar', [VentaController::class, 'buscar'])->name('ventas.buscar');

    // … rutas específicas antes del resource …

    Route::resource('ventas', VentaController::class);
});
```

Si el módulo ya tiene un endpoint de autocompletado para formularios (p. ej. `ventas.buscarProductos`), **no reutilizarlo** para el listado: tienen contratos distintos (autocomplete devuelve `id/nombre/precio/stock`; listado devuelve filas/tarjetas).

### 6.7 Vite

1. Crear `resources/js/<modulo>/index.js`.
2. Agregarlo al array `input` de `vite.config.js`.
3. Cargarlo con `@vite('resources/js/<modulo>/index.js')` al final del `@section('content')`.

Si se olvida el paso 2, funciona en desarrollo y falla en producción con un 404 silencioso. Es la causa más común de “el buscador no hace nada” en el build.

### 6.8 Pruebas

**Feature test por módulo** (`tests/Feature/<Modulo>FiltrosTest.php`):

- Sin filtros muestra todos los registros.
- Cada filtro por separado devuelve lo esperado.
- La combinación de filtros devuelve la intersección.
- Valores desconocidos se ignoran (no lanzan 500).
- La paginación conserva los filtros (`assertSee('param=valor', false)`).
- El endpoint AJAX respeta los filtros activos.
- El usuario sin permiso recibe 403.
- Fechas: límites inclusivos (`desde = hasta = hoy` incluye registros de hoy).
- Rangos numéricos: `min > max` devuelve error de validación.

**Property tests** (`tests/Feature/*PropertyTest.php` y `tests/js/*.property.test.js`):

- `construirUrlBusqueda` incluye exactamente los filtros no vacíos.
- `q` aparece solo si hay texto.
- La URL siempre apunta al endpoint correcto.
- Los valores con espacios/acentos sobreviven al `encodeURIComponent`.
- Para cualquier subconjunto aleatorio de filtros, el resultado es subconjunto del listado sin filtros y cada registro cumple los predicados activos.

**Comando:**

```bash
composer run test     # PHPUnit, SQLite en memoria
npm run test          # Vitest, tests/js
vendor/bin/pint       # formato
```

No hay CI; hay que ejecutar ambas suites antes de cerrar cada ola.

### 6.9 Checklist de implementación

- [ ] ¿La pregunta de negocio está escrita en la ficha del módulo?
- [ ] ¿Los filtros usan query string y `withQueryString()`?
- [ ] ¿Los valores desconocidos se ignoran?
- [ ] ¿El método `aplicarFiltros` se comparte entre `index` y `buscar`?
- [ ] ¿La ruta `buscar` está antes del resource y dentro del permiso?
- [ ] ¿El formulario incluye `q` (o lo sincroniza)?
- [ ] ¿Hay “Limpiar filtros”?
- [ ] ¿Hay chips de filtros activos?
- [ ] ¿El contador distingue total de mostrados?
- [ ] ¿Los estados vacíos son tres (sin datos / sin coincidencias / sin resultados de búsqueda)?
- [ ] ¿La tabla y las tarjetas se actualizan juntas?
- [ ] ¿Los hooks (`data-confirm`, `data-toggle-status`, `data-stock-btn`, `data-requiere-caja`) están en ambos renders?
- [ ] ¿El módulo JS está en `vite.config.js` y en `@vite`?
- [ ] ¿Hay pruebas de cada filtro, combinación y permiso?
- [ ] ¿Se ejecutó `composer run test`, `npm run test` y Pint?

---

## 7. Fichas por módulo

Cada ficha responde: qué guarda, qué pregunta debe responder, qué buscar, qué filtrar, cómo ordenar y por qué conviene. La prioridad es relativa al valor operativo, no a la dificultad.

### 7.1 Operaciones de venta y cobro

#### 7.1.1 Ventas (`ventas.index`)

**Qué guarda:** cabecera de venta (`correlativo` único, `observacion`, `subtotal`, `total`, `user_id`, `caja_id`, timestamps), líneas en `detalle_ventas` (producto, cantidad, precio unitario, subtotal), pagos polimórficos en `pagos` (método, monto, caja) y devoluciones en `devoluciones_venta`.

**Hoy:** lista las últimas 10 ventas por `created_at`; sin búsqueda ni filtros. Para encontrar la venta `VTA-0123` hay que recorrer páginas.

**Preguntas que debe responder:**

- ¿Cuánto se vendió hoy / esta semana / este mes?
- ¿Qué ventas hizo un usuario?
- ¿Qué ventas se cobraron con Yape, Izipay o efectivo?
- ¿Qué venta corresponde al correlativo X?
- ¿Se vendió el producto Y? ¿En qué ventas?
- ¿Qué ventas tienen devolución?
- ¿Qué ventas superan S/ 500?

**Búsqueda (`q`):** correlativo, observación y nombre de producto (`orWhereHas('detalles.producto')`). No hay cliente en ventas; si el negocio lo necesita, es un cambio de esquema (ver H-05).

**Filtros propuestos:**

| Parámetro | Tipo | Valores | Consulta | Utilidad |
| --- | --- | --- | --- | --- |
| `desde` / `hasta` | T5 | Fechas | `created_at` | Cuadre diario/mensual. |
| `usuario_id` | T2 | Usuarios | `user_id` | Responsabilidad y comisiones. |
| `metodo_pago` | T2 | `metodos_pago.codigo` | `whereHas('pagos.metodoPago')` | Conciliación por Yape/Izipay/efectivo. |
| `total_min` / `total_max` | T6 | Números | `total` | Detectar ventas grandes o anomalías. |
| `con` | T8 | `devolucion`, `sin_devolucion` | `has` / `doesntHave('devoluciones')` | Seguimiento postventa. |
| `orden` | T9 | Recientes, antiguos, total ↓/↑ | Whitelist | Lectura según objetivo. |

**Orden por defecto:** `created_at DESC, id DESC`.

**Notas:** una venta con pago mixto aparece si **alguno** de sus métodos coincide; documentar esa semántica en la UI (“incluye pagos mixtos”). Índices sugeridos: `ventas(created_at)`, `ventas(user_id)`, `ventas(caja_id)`, `pagos(metodo_pago_id, pagable_type)`.

**Prioridad:** **Alta**.

#### 7.1.2 Lavados confirmados (`lavados.confirmados`)

**Qué guarda:** ticket de lavado (`cliente_id`, `vehiculo_id` = placa, `tipo_vehiculo_id`, `fecha`, `estado`, `nivel_suciedad`, `precio`, `total`, `foto`, `user_id`, `caja_id`, tiempos de atención y ETA), servicios en `detalle_servicios` (con cantidad), trabajadores en `lavado_trabajadores` y pagos en `pagos`.

**Hoy:** lista por `atencion_fin_at DESC`; sin búsqueda ni filtros. Es el listado que más crece.

**Preguntas:** ¿qué lavados recibió la placa ABC-123? ¿cuántos lavados de camioneta hubo esta semana? ¿qué trabajador atendió? ¿qué servicios se vendieron? ¿cuánto se cobró por Yape? ¿cuánto tardó el servicio?

**Búsqueda (`q`):** placa, nombre/DNI del cliente, `#id` del ticket.

**Filtros propuestos:**

| Parámetro | Tipo | Valores | Consulta | Utilidad |
| --- | --- | --- | --- | --- |
| `desde` / `hasta` | T5 | Fechas | `fecha` | Reporte diario/semanal. |
| `tipo_vehiculo_id` | T2 | Tipos | `tipo_vehiculo_id` | Mezcla de servicios por tipo. |
| `nivel_suciedad` | T3 | `Lavado::SUCIEDAD` | `nivel_suciedad` | Costo/tiempo por suciedad. |
| `trabajador_id` | T2 | Trabajadores | `whereHas('trabajadores')` | Productividad y comisiones. |
| `servicio_id` | T2 | Servicios | `whereHas('servicios')` | Demanda por servicio. |
| `metodo_pago` | T2 | Métodos | `whereHas('pagos.metodoPago')` | Cuadre por método. |
| `usuario_id` | T2 | Usuarios | `user_id` | Quién registró. |
| `total_min` / `total_max` | T6 | Números | `total` | Tickets inusuales. |
| `orden` | T9 | Recientes, antiguos, total ↓, tiempo ↓ | Whitelist | Lectura operativa o financiera. |

**Orden por defecto:** `atencion_fin_at DESC, created_at DESC, id DESC` (scope actual).

**Notas:** `tipoVehiculo` es el catálogo de precios; no confundir con `vehiculo` (placa). Índices: `lavados(fecha)`, `lavados(estado, fecha)`, `lavados(vehiculo_id)`, `lavados(tipo_vehiculo_id)`, `lavados(cliente_id)`, `lavados(caja_id)`.

**Prioridad:** **Alta**.

#### 7.1.3 Cambio de aceite confirmados (`cambio-aceite.confirmados`)

**Qué guarda:** ticket (`cliente_id`, `vehiculo_id`, `fecha`, `precio`, `total`, `descripcion`, `foto`, `user_id`, `caja_id`, estado, tiempos), productos en `cambio_productos` (cantidad, precio, total), trabajadores en pivote y pagos.

**Hoy:** lista por fin de atención; sin búsqueda ni filtros.

**Preguntas:** ¿qué cambios se hicieron a la placa X? ¿qué aceite se vendió más? ¿qué trabajador hizo el cambio? ¿cuánto se cobró por método?

**Búsqueda:** placa, cliente, descripción del cambio, producto utilizado.

**Filtros:** fecha, `trabajador_id`, `producto_id` (`whereHas('productos')`), `metodo_pago`, `usuario_id`, total, orden.

**Notas:** igual que lavados, pero sin `tipo_vehiculo` ni `nivel_suciedad`. Índices equivalentes.

**Prioridad:** **Alta**.

### 7.2 Cola operativa (pendientes)

#### 7.2.1 Lavados pendientes (`lavados.index`)

**Qué guarda:** los tickets en estado `pendiente`, con la misma estructura que los confirmados.

**Hoy:** cola por `created_at DESC` (los últimos arriba), con estimación de entrega calculada en lote. Sin búsqueda.

**Pregunta crítica:** “¿dónde está la placa ABC-123?”. Hoy se resuelve recorriendo páginas de 10 mientras el cliente espera.

**Búsqueda (`q`):** placa y nombre/DNI del cliente. Es el filtro de mayor valor de todo el módulo.

**Filtros propuestos (mínimos):**

| Parámetro | Tipo | Valores | Utilidad |
| --- | --- | --- | --- |
| `tipo_vehiculo_id` | T2 | Tipos | Ver solo camionetas/autos. |
| `nivel_suciedad` | T3 | Suciedad | Priorizar los muy sucios. |
| `trabajador_id` | T2 | Trabajadores | Ver la carga de un operario. |
| `orden` | T9 | Cola (por defecto), registro | Mantener la cola o ver el más antiguo. |

**No agregar:** rango de fechas amplio, rango de montos ni filtro de entrega (`eta`); la cola debe ser corta y accionable. Si se agrega fecha, que sea “hoy” por defecto.

**Nota técnica:** las estimaciones se calculan sobre `$lavados->getCollection()`; si se filtra antes de paginar, el cálculo sigue funcionando. No filtrar después de paginar.

**Prioridad:** **Alta**.

#### 7.2.2 Cambio de aceite pendientes (`cambio-aceite.index`)

**Qué guarda:** tickets pendientes de cambio de aceite.

**Búsqueda:** placa/cliente. **Filtros:** `trabajador_id`, `eta`, orden.

**Prioridad:** **Alta** (misma razón que lavados).

### 7.3 Compras e inventario

#### 7.3.1 Compras (`compras.index`)

**Qué guarda:** cabecera (`correlativo` nullable, `proveedor_id`, `fecha`, `tipo_documento`, `numero_documento`, `estado` borrador/recibida/anulada, `subtotal`, `total`, `user_id`, `caja_id`, `egreso_caja_id`, fechas) y líneas en `detalle_compras` (producto, cantidad, costo unitario, subtotal).

**Hoy:** filtra por estado y proveedor; no busca por texto ni por fecha.

**Preguntas:** ¿qué compras están en borrador? ¿qué compras hizo el proveedor X? ¿dónde está la factura F001-123? ¿cuánto se compró este mes? ¿qué compras están pagadas fuera de caja?

**Búsqueda (`q`):** correlativo, tipo/número de documento, razón social o RUC del proveedor.

**Filtros propuestos:**

| Parámetro | Tipo | Valores | Consulta | Utilidad |
| --- | --- | --- | --- | --- |
| `estado` | T3 | `borrador`, `recibida`, `anulada` | `estado` | Ya existe; mantener. |
| `proveedor_id` | T2 | Proveedores | `proveedor_id` | Ya existe; mantener. |
| `desde` / `hasta` | T5 | Fechas | `fecha` | Compras del periodo. |
| `usuario_id` | T2 | Usuarios | `user_id` | Quién registró. |
| `total_min` / `total_max` | T6 | Números | `total` | Compras grandes. |
| `con` | T8 | `egreso`, `sin_egreso` | `egreso_caja_id` no nulo / nulo | Conciliación con caja. |
| `orden` | T9 | Fecha ↓/↑, total ↓ | Whitelist | Lectura. |

**Orden por defecto:** `fecha DESC, id DESC` (actual).

**Nota:** los borradores no tienen correlativo; la búsqueda por `numero_documento` es la más útil. Índices existentes: `estado`, `fecha`, `proveedor_id`; agregar `numero_documento` si el volumen lo exige.

**Prioridad:** **Alta**.

#### 7.3.2 Kardex (`kardex.index`)

**Qué guarda:** cada movimiento de inventario (`producto_id`, `tipo` entrada/salida, `fuente`, `origen_id`, `cantidad`, `stock_antes`, `stock_despues`, `costo_unitario`, `costo_total`, `usuario_id`, `fecha_movimiento`).

**Hoy:** filtra por producto (select con todos), fuente, origen exacto, desde y hasta. No busca por nombre ni por tipo.

**Preguntas:** ¿qué movimientos generó la venta VTA-0123? ¿qué entradas hubo por compra este mes? ¿quién ajustó el stock? ¿qué salidas hubo del producto X?

**Búsqueda (`q`):** nombre del producto y `origen_id` (correlativo o placa).

**Mejoras:**

- Reemplazar el `<select>` de producto por un autocompletado o mantener el select si el catálogo es pequeño.
- Agregar `tipo` (entrada/salida).
- Agregar `usuario_id`.
- Mantener `fuente`, `origen_id` y fechas.
- `orden`: fecha ↓ (defecto), fecha ↑.

**Nota:** es un listado de **consulta**; no lleva tarjetas. Se compacta con `px-4 py-4 md:px-6 md:py-8` y scroll interno, según `.kiro/reajuste-listados.md`.

**Prioridad:** **Alta** (trazabilidad).

#### 7.3.3 Ajustes de inventario (`ajustes.index`)

**Qué guarda:** cabecera (`correlativo`, `tipo`, `motivo`, `observaciones`, `user_id`, timestamps) y detalles con producto, cantidad, stock antes/después.

**Hoy:** filtra solo por `tipo`.

**Preguntas:** ¿qué ajustes por daño hubo este mes? ¿quién ajustó? ¿qué producto se ajustó? ¿dónde está el ajuste AJU-0007?

**Búsqueda (`q`):** correlativo, motivo, observaciones, nombre de producto (`whereHas('productos')`).

**Filtros:** `tipo` (leer `AjusteInventario::TIPOS`, no hardcodear), `desde`/`hasta`, `usuario_id`, `producto_id`, orden.

**Nota:** el filtro actual no valida contra `TIPOS`; un valor inventado devuelve vacío. Aplicar `array_key_exists` como en Productos. Además, la vista duplica las opciones del enum; debe leer la constante.

**Prioridad:** **Media-alta**.

#### 7.3.4 Devoluciones (`devoluciones.index`)

**Qué guarda:** `correlativo`, `venta_id`, `venta_nueva_id` (cambio), `caja_id`, `tipo` devolución/cambio, `motivo`, `total_devuelto`, `user_id`, líneas con producto y cantidades.

**Hoy:** sin filtros ni búsqueda.

**Preguntas:** ¿qué devoluciones hubo este mes? ¿qué ventas tienen devolución? ¿qué producto se devolvió más? ¿quién autorizó?

**Búsqueda:** correlativo de devolución, correlativo de venta, motivo, producto.

**Filtros:** `tipo`, `desde`/`hasta`, `usuario_id`, `venta_id`/correlativo, `producto_id`, `total_min`/`total_max`, orden.

**Prioridad:** **Media**.

#### 7.3.5 Productos (`productos.index`) — extensión del modelo

**Qué guarda:** nombre, descripción, precios, stock, inventario, stock mínimo, activo, destino, foto, categoría, marca, precio incoherente.

**Hoy:** 4 filtros + búsqueda por nombre. Es el modelo.

**Mejoras concretas:**

| Mejora | Por qué | Coste |
| --- | --- | --- |
| Columna y filtro **Marca** | El dato existe y no se puede usar para buscar; el catálogo público ya filtra por marca. | Bajo. |
| Orden (`nombre`, `stock ↑/↓`, `precio ↑/↓`) | “¿Qué está por agotarse?” se responde ordenando, no filtrando. | Bajo. |
| Chips + “Limpiar filtros” | Con 4 filtros activos, volver a todos es tedioso. | Bajo. |
| Filtro **“sin foto”** | Calidad de catálogo para la web. | Bajo. |
| Filtro **“precio incoherente”** | Detecta costos mayores al precio de venta. | Bajo; usar `whereColumn` con `precio_compra > 0` y `precio_venta > 0`, no la columna almacenada. |
| `q` por descripción | A veces el nombre comercial no coincide. | Bajo. |
| Contador real | Hoy `total` = máx. 20. | Bajo. |

**No hacer:** filtrar por `precio_incoherente` usando la columna booleana; el accessor la recalcula y puede estar desincronizada. Usar la comparación SQL.

**Prioridad:** **Media** (el módulo ya funciona; son mejoras).

### 7.4 Caja y control

#### 7.4.1 Caja historial (`caja.historial`)

**Qué guarda:** `user_id`, `estado`, `monto_inicial`, `fecha_apertura`, `fecha_cierre`, arqueo (`efectivo_esperado`, `efectivo_contado`, `diferencia`, `arqueo_user_id`, `fecha_arqueo`, `observacion_arqueo`). Los totales de ingresos/egresos se calculan al vuelo con `CajaService::calcularResumen()`.

**Hoy:** lista cajas cerradas por fecha de cierre; sin filtros.

**Preguntas:** ¿qué cajas cerraron con faltante? ¿qué caja abrió Juan? ¿cuánto se recaudó el 15/11? ¿qué cajas tienen diferencia mayor a S/ 10?

**Búsqueda (`q`):** nombre del usuario, observación del arqueo.

**Filtros propuestos:**

| Parámetro | Tipo | Valores | Consulta | Utilidad |
| --- | --- | --- | --- | --- |
| `desde` / `hasta` | T5 | Fechas | `fecha_cierre` o `fecha_apertura` | Periodo. |
| `usuario_id` | T2 | Usuarios | `user_id` | Responsable. |
| `diferencia` | T7 | `cuadrada`, `sobrante`, `faltante` | `diferencia = 0`, `> 0`, `< 0` | Control de arqueo. |
| `monto_min` / `monto_max` | T6 | Números | `monto_inicial` o `efectivo_contado` | Cajas grandes. |
| `orden` | T9 | Cierre ↓/↑, diferencia ↓ | Whitelist | Lectura. |

**Nota de rendimiento:** la vista actual llama `calcularResumen()` por fila, lo que lazy-loadea ventas, lavados, cambios y egresos. Con 10 filas es tolerable; no agregar filtros sobre totales calculados (balance final) sin antes almacenarlos o agregarlos en SQL. Los campos de arqueo sí están almacenados y se pueden filtrar.

**Prioridad:** **Alta** (control de efectivo).

#### 7.4.2 Auditoría (`auditoria.acciones.index`)

**Qué guarda:** `modulo`, `accion`, `auditable_type`, `auditable_id`, `datos_antes`, `datos_despues`, `usuario_id`, `fecha_movimiento`, `ip_address`, `user_agent`.

**Implementado:** filtra por módulo, acción, usuario y fechas. El selector de acciones se reduce a las acciones del módulo elegido. Pagina de 10 en 10, orden fecha ↑/↓ y mantiene la tabla de consulta sin tarjetas. El filtro `registro_id` fue retirado.

**No agregar:** búsqueda de texto libre sobre JSON; es costosa y poco confiable. Si se necesita, indexar campos específicos.

**Prioridad:** **Media-baja** (ya cubre lo esencial).

### 7.5 Personas y activos

#### 7.5.1 Clientes (`clientes.index`)

**Qué guarda:** `dni` (nullable, único), `nombre`, `apellido_paterno`, `apellido_materno`, `telefono`; relaciones con vehículos, lavados, cambios de aceite y cuenta web (`customer_user_link`).

**Hoy:** tabla DNI/nombre; sin búsqueda. El modal de lavados ya existe, pero para abrirlo hay que encontrar al cliente.

**Preguntas:** ¿quién es el dueño de la placa ABC-123? ¿qué clientes tienen cuenta web? ¿qué clientes nunca han venido? ¿cuál es el teléfono de este DNI?

**Búsqueda (`q`):** DNI, nombre, apellidos, teléfono y placa (`orWhereHas('vehiculos')`). Para “Juan Pérez” en columnas separadas, dividir el texto en tokens y aplicar cada token a un grupo OR de nombre/apellidos.

**Filtros:** `con_vehiculos` (`has`), `con_cuenta` (`has('customerLink')`), `con_lavados`/`sin_lavados`, `con_cambios`/`sin_cambios`, `desde`/`hasta` de alta, orden alfabético/recientes.

**Nota de privacidad:** DNI y teléfono son datos personales. Mostrarlos solo dentro de `acceso-clientes`; no registrarlos en logs ni en la URL de búsqueda compartida. Normalizar el DNI y el teléfono con `DataNormalizer` antes de comparar.

**Prioridad:** **Alta** (es la puerta de entrada de la operación).

#### 7.5.2 Vehículos (`vehiculos.index`)

**Qué guarda:** `placa` (PK string), `cliente_id`, `marca`, `modelo`, `serie`, `color`, `motor`, `vin`.

**Hoy:** orden alfabético por placa; sin búsqueda.

**Preguntas:** ¿de quién es la placa X? ¿qué vehículos tienen VIN? ¿qué vehículos no han vuelto? ¿cuántos Toyota hay?

**Búsqueda (`q`):** placa normalizada (`Vehiculo::normalizarPlaca`), VIN, marca, modelo, serie y nombre/DNI del cliente. Si el texto parece placa, normalizar; si no, buscar por nombre.

**Filtros:** `marca` (catálogo dinámico con `distinct`), `lavados` (`con_lavados`/`sin_lavados` sobre la relación de ventas/lavados), `cambios` (`con_cambios`/`sin_cambios` sobre cambios de aceite), orden placa/reciente/antiguos.

**Nota:** la placa es la PK; el route binding ya usa `placa`. El filtro por marca no debe usar `LIKE` si se elige del catálogo; usar igualdad.

**Prioridad:** **Alta**.

#### 7.5.3 Trabajadores (`trabajadores.index`)

**Qué guarda:** `dni`, `nombre`, apellidos, foto, `estado`, `pago_diario`; asistencias, lavados y cambios.

**Hoy:** lista paginada; sin búsqueda ni filtros.

**Preguntas:** ¿quién vino hoy? ¿quién no tiene asistencia? ¿cuánto gana por día? ¿qué trabajador atendió más lavados?

**Búsqueda:** DNI, nombre y apellidos.

**Filtros:** `estado` (activo/inactivo), `asistencia` (`hoy`, `sin_asistencia_hoy`), `pago_min`/`pago_max`, orden nombre/estado.

**Nota:** usar `whereDate('fecha', today())` con la zona horaria de la app. El toggle de este módulo usa `data-trabajador-id`; si se renderizan filas por AJAX, hay que incluir ese atributo en el badge y en el botón.

**Prioridad:** **Media**.

#### 7.5.4 Usuarios (`users.index`)

**Qué guarda:** `name`, `email`, `password`, `activo`, `status`, `email_verified_at`, `last_login_at`, `failed_attempts`, `locked_until`, roles y permisos.

**Hoy:** lista paginada; sin búsqueda ni filtros.

**Preguntas:** ¿quién tiene rol Administrador? ¿qué usuarios están bloqueados? ¿quién no ha entrado nunca? ¿qué cuentas están inactivas?

**Búsqueda:** nombre y email. **Nunca** contraseña.

**Filtros:** `rol` (`whereHas('roles')`), `estado` (activo/inactivo), orden nombre/último acceso.

**Nota:** definir scopes en `User` (`scopeAcceso`, `scopeBloqueado`) para que la regla “puede acceder” (`puedeAccederCuenta()`) y el filtro no se contradigan.

**Prioridad:** **Media-baja**.

### 7.6 Catálogos y configuración

#### 7.6.1 Proveedores (`proveedores.index`)

**Qué guarda:** `ruc` (único), `razon_social`, `direccion`, `estado_tributario`, `condicion`, `estado` (char '1'/'0'); compras.

**Hoy:** orden por razón social; sin búsqueda.

**Búsqueda:** RUC (exacto/prefijo), razón social, dirección.

**Filtros:** `estado`, `con_compras`/`sin_compras`, orden razón social A-Z/Z-A/recientes.

**Prioridad:** **Media**.

#### 7.6.2 Servicios (`servicios.index`)

**Qué guarda:** `nombre`, `descripcion`, `precio`, `por_unidad`, `activo`, `orden`, `icono`, `imagen`; uso en lavados.

**Hoy:** paginado sin orden explícito; sin búsqueda ni filtros.

**Búsqueda:** nombre y descripción.

**Filtros:** `activo`, `por_unidad`, `precio_min`/`precio_max`, `uso` (`con_uso`/`sin_uso`), orden nombre/precio.

**Nota:** agregar `orderBy('orden')->orderBy('nombre')` para que el panel coincida con la página pública.

**Prioridad:** **Media**.

#### 7.6.3 Tipos de vehículo (`tipos-vehiculo.index`)

**Qué guarda:** `nombre`, `descripcion`, `precio`; uso en lavados.

**Hoy:** paginado; sin búsqueda.

**Búsqueda:** nombre. **Filtros:** `precio_min`/`precio_max`, `con_uso`/`sin_uso`. Catálogo pequeño (≈16): prioridad baja.

**Prioridad:** **Baja**.

#### 7.6.4 Métodos de pago (`metodos-pago.index`)

**Qué guarda:** `codigo`, `nombre`, `activo`, `es_efectivo`, `orden`; pagos.

**Búsqueda:** nombre/código. **Filtros:** `activo`, `es_efectivo`, `con_uso`. Catálogo de 3–5 filas: prioridad baja; el valor está en la consistencia visual.

**Prioridad:** **Baja**.

#### 7.6.5 Categorías (`categorias.index`)

**Qué guarda:** `nombre`, `descripcion`, `slug`, `contador_productos`, `visible_web`, `orden`, `icono`, `imagen`; productos.

**Hoy:** buscador AJAX por nombre, sin paginación ni filtros.

**Mejoras:** filtros `visible_web`, `con_productos`/`sin_productos`, orden nombre/productos (sin opción de orden del catálogo). **El endpoint `categorias.buscar` debe aplicar los mismos filtros** que el listado; hoy solo aplica `q`.

**Nota:** `contador_productos` puede desincronizarse. Para filtrar/ordenar con exactitud, usar `withCount('productos')` en lugar de la columna. Si se mantiene la columna, agregar una prueba que verifique que coincide con el conteo real.

**Prioridad:** **Baja**.

#### 7.6.6 Marcas (`marcas.index`)

**Qué guarda:** `nombre`, `descripcion`, `foto`, `visible_web`, `orden`; productos.

**Hoy:** buscador AJAX por nombre, paginado 10 sin `withQueryString`.

**Mejoras:** filtros `visible_web`, `con_productos`/`sin_productos`, orden nombre/productos (sin opción de orden del catálogo); agregar `withQueryString()`.

**Prioridad:** **Baja**.

#### 7.6.7 Roles (`roles.index`)

**Qué guarda:** `name`, `guard_name`, permisos.

**Hoy:** sin búsqueda ni filtros; catálogo pequeño.

**Búsqueda:** nombre del rol o permiso (`whereHas('permissions')`). **Filtro:** `protegido` (Administrador) o “con permiso X”. Prioridad baja; se incluye por consistencia.

**Prioridad:** **Baja**.

---

## 8. Módulos que NO deben copiar el patrón

No todos los listados necesitan filtros. Copiar el patrón donde no aporta agrega ruido y mantenimiento.

| Módulo | Por qué no | Qué sí hacer |
| --- | --- | --- |
| **Reportes** (`reportes/*`) | Ya tienen su propio partial de filtros (`reportes/partials/filtros.blade.php`) con rango de fechas y exportación CSV/PDF. Duplicar buscador AJAX confunde. | Unificar el estilo visual de los filtros y mantener el rango de fechas como control principal. |
| **Dashboard** (`dashboard`) | No es un listado: es un resumen con selector de periodo (7/30/mes). | Mantener el selector de periodo; no agregar buscador. |
| **Asistencia** (`asistencia.index`) | Es un calendario con selección de fecha; la interacción es marcar/desmarcar, no buscar filas. | Mantener el date picker y el resumen por fecha; si crece la plantilla, agregar búsqueda de trabajador dentro del calendario. |
| **IA / Pronóstico** (`ia.pronostico`) | Es una pantalla de parámetros y resultados de modelo, no una tabla operativa. | Mantener sus controles de entrenamiento/pronóstico. |
| **Sitio web** (`sitio-web/*`) | Editor visual, drag & drop, biblioteca de medios e historial de versiones. Los volúmenes son bajos. | Si el historial crece, filtrar por usuario/fecha; no aplicar buscador AJAX al editor. |
| **Cuenta pública** (`cuenta/vehiculos`, `cuenta/carrito`) | El cliente ya está acotado a sus propios datos; el volumen es bajo. | Mantener paginación simple; agregar búsqueda solo si un cliente tiene muchos vehículos. |
| **Tickets y detalles** (`ventas.show`, `lavados.show`, `compras.show`, `devoluciones.show`, `caja.detalle`) | Son vistas de un solo registro. | No aplican filtros; sí deben ser alcanzables desde el listado filtrado. |
| **Caja panel** (`caja.index`) | Es un panel operativo del turno, no una lista paginada. | Mantener el resumen y los egresos; el historial es el que lleva filtros. |

**Criterio general:** si la pantalla responde “¿qué está pasando ahora?” en tiempo real, no necesita filtros históricos; si responde “¿qué pasó y dónde está?”, sí.

---

## 9. Matriz de prioridad y esfuerzo

### 9.1 Matriz impacto / esfuerzo

| Módulo | Impacto | Esfuerzo | Ola | Prioridad |
| --- | --- | --- | ---: | --- |
| Ventas | Muy alto | Medio | 1 | **P0** |
| Lavados confirmados | Muy alto | Alto | 1 | **P0** |
| Cambio confirmados | Alto | Alto | 1 | **P0** |
| Lavados pendientes | Muy alto | Bajo | 1 | **P0** |
| Cambio pendientes | Alto | Bajo | 1 | **P0** |
| Caja historial | Muy alto | Medio | 1 | **P0** |
| Compras (texto + fechas) | Alto | Medio | 2 | **P1** |
| Kardex (texto + tipo + usuario) | Alto | Medio | 2 | **P1** |
| Productos (marca, orden, limpiar) | Medio | Bajo | 2 | **P1** |
| Ajustes | Medio | Bajo | 2 | **P1** |
| Devoluciones | Medio | Bajo | 2 | **P1** |
| Clientes | Muy alto | Medio | 3 | **P1** |
| Vehículos | Alto | Medio | 3 | **P1** |
| Trabajadores | Medio | Bajo | 3 | **P2** |
| Proveedores | Medio | Bajo | 3 | **P2** |
| Servicios | Medio | Bajo | 3 | **P2** |
| Auditoría (usuario + orden) | Medio | Bajo | 4 | **P2** |
| Usuarios | Medio | Medio | 4 | **P2** |
| Roles | Bajo | Bajo | 4 | **P3** |
| Métodos de pago | Bajo | Bajo | 4 | **P3** |
| Tipos de vehículo | Bajo | Bajo | 4 | **P3** |
| Categorías | Bajo | Bajo | 4 | **P3** |
| Marcas | Bajo | Bajo | 4 | **P3** |

### 9.2 Definición de “terminado” por módulo

Un módulo se considera terminado cuando:

1. Tiene buscador y filtros según su ficha.
2. La URL conserva el estado y la paginación.
3. Los tres estados vacíos están implementados.
4. Tabla y tarjetas se actualizan juntas.
5. Hay pruebas de cada filtro, combinación y permiso.
6. Funciona en modo oscuro y a 390 px.
7. `composer run test`, `npm run test` y Pint pasan.

---

## 10. Hallazgos y deudas detectadas

Estos hallazgos salieron del análisis y deben resolverse antes o durante la implementación.

| ID | Hallazgo | Impacto | Propuesta |
| --- | --- | --- | --- |
| **H-01** | El buscador de Productos está fuera del formulario de filtros; cambiar un filtro pierde el texto buscado. | Medio | Incluir `q` en el form o sincronizar un hidden. |
| **H-02** | `ProductoController::buscar()` devuelve `total = count($productos)` tras `limit(20)`; el contador nunca supera 20. | Medio | Devolver `total` real con `count()` y `mostrados` aparte. |
| **H-03** | `scopeConStock('sin_stock')` usa `stock <= 0`, pero `estaAgotado()` usa `stock === 0`. | Bajo | Unificar el criterio (`<= 0`) en modelo, badge y filtro. |
| **H-04** | Las filas AJAX de Productos usan `onsubmit="confirm(...)"` en vez de `data-confirm` (SweetAlert). | Bajo | Usar `data-confirm`; la delegación global ya existe. |
| **H-05** | Ventas no tiene `cliente_id`; no se puede buscar “ventas de Juan”. | Alto (si el negocio lo pide) | Evaluar agregar cliente opcional o buscar por producto. |
| **H-06** | Lavados y cambios no tienen correlativo humano; solo `#id`. | Medio | Agregar `correlativo` si se necesita citar el ticket por teléfono. |
| **H-07** | Auditoría pagina 15 (el estándar es 10) y no expone el filtro `usuario_id` que el controlador ya acepta. | Bajo | `paginate(10)` + select de usuario + corregir label. |
| **H-08** | El filtro `tipo` de Ajustes no valida contra `AjusteInventario::TIPOS`; la vista hardcodea opciones. | Bajo | Leer la constante y validar con `array_key_exists`. |
| **H-09** | Categorías usa `contador_productos` (columna mantenida a mano) para mostrar y podría desincronizarse. | Medio | Usar `withCount('productos')` o agregar prueba de consistencia. |
| **H-10** | Varios listados paginan sin `withQueryString()` (Clientes, Vehículos, Trabajadores, Servicios, Tipos, Métodos, Usuarios, Marcas, Caja historial, Devoluciones). | Alto al agregar filtros | Agregarlo en la misma PR de filtros. |
| **H-11** | La búsqueda AJAX de Categorías/Marcas no combina con filtros (no existen aún). | Medio | Extender `buscador-lista.js` y el endpoint para aceptar filtros. |
| **H-12** | El filtro de producto en Kardex es un `<select>` con todos los productos; con catálogo grande se vuelve inusable. | Medio | Autocompletado o búsqueda `q` por nombre. |
| **H-13** | `Producto` no muestra ni filtra por Marca aunque el dato existe. | Medio | Agregar columna + `marca_id` (el catálogo público ya lo usa). |
| **H-14** | La búsqueda es sensible a acentos en SQLite (`Jabón` no encuentra `jabon`). En MySQL con `utf8mb4_unicode_ci` sí funciona. | Medio | Documentar; si se necesita en dev/tests, agregar columna normalizada o buscar variantes. |
| **H-15** | `CajaService::calcularResumen()` se ejecuta por fila en el historial; agregar filtros sobre totales calculados empeora el rendimiento. | Medio | Filtrar solo columnas almacenadas (`diferencia`, fechas, usuario); no balance calculado. |

### 10.1 Estado final de los hallazgos

| ID | Estado | Evidencia |
| --- | --- | --- |
| H-01 | Resuelto | Productos sincroniza `q` con un hidden dentro del formulario de filtros. |
| H-02 | Resuelto | `productos.buscar` devuelve `total` real, `mostrados` y `truncado`. |
| H-03 | Resuelto | `estaAgotado()` y `scopeConStock('sin_stock')` usan `stock <= 0`. |
| H-04 | Resuelto | Filas AJAX de Productos usan `data-confirm`. |
| H-05 | Fuera de alcance | Requiere cambio de esquema en Ventas; se documenta como decisión de negocio. |
| H-06 | Fuera de alcance | Requiere correlativo en tickets; no se agregó esquema. |
| H-07 | Resuelto | Auditoría: `usuario_id`, paginación 10 y label corregido. |
| H-08 | Resuelto | Ajustes valida `tipo` contra `AjusteInventario::TIPOS` y la vista lee la constante. |
| H-09 | Resuelto | Categorías/Marcas usan `withCount('productos')`. |
| H-10 | Resuelto | Todos los listados paginados usan `paginate(10)->withQueryString()`. |
| H-11 | Resuelto | Categorías/Marcas usan `buscador-listado` y aplican filtros en el endpoint. |
| H-12 | Mitigado | Kardex agrega búsqueda `q` por producto/origen; el select se conserva por compatibilidad. |
| H-13 | Resuelto | Productos filtra y muestra Marca en tabla y tarjeta. |
| H-14 | Documentado | La búsqueda con acentos depende del collation; en MySQL `utf8mb4_unicode_ci` funciona. |
| H-15 | Resuelto | Caja historial filtra solo por columnas almacenadas, no por el balance calculado. |

---

## 11. Riesgos y decisiones pendientes

### 11.1 Riesgos

| Riesgo | Mitigación |
| --- | --- |
| **Sobre-filtrar la cola operativa**: agregar 6 filtros a “Lavados pendientes” la vuelve lenta de usar. | Máximo 3 filtros + búsqueda por placa. La cola debe seguir siendo una cola. |
| **Consultas costosas**: `whereHas` + `LIKE '%texto%'` sobre tablas grandes. | Debounce, límite 20, índices en FKs/fechas, evitar `count()` en cada tecla (solo al mostrar el contador). |
| **Resultados duplicados** por `join` manual con pagos o detalles. | Usar `whereHas`/`has`, no `join`, salvo que se necesite agregación. |
| **Pérdida de filtros al paginar**. | `withQueryString()` obligatorio. |
| **Divergencia tabla/tarjeta**. | Un solo partial para filas y otro para tarjetas; ambos consumidos por `index` y `buscar`. |
| **XSS en render JS**. | Preferir HTML del servidor; si se usa JSON, escapar con `escape-html.js`. |
| **Filtros que exponen datos sensibles**. | Mantener los permisos de ruta; no incluir DNI/teléfono/email en la URL de búsqueda compartida. |
| **Fechas mal calculadas**. | Usar `America/Lima`, `CarbonImmutable::today()`, validar `Y-m-d`, `hasta` inclusivo. |
| **Regresión en producción por Vite**. | Agregar cada módulo a `vite.config.js` y al `@vite` de la vista. |
| **Complejidad de mantenimiento**. | Fundación primero: helper PHP, helper JS y partials compartidos. |

### 11.2 Decisiones pendientes

1. **¿Se estandariza el render HTML en todos los módulos nuevos o se mantiene JSON en Productos?**
   - Recomendación: HTML para módulos nuevos; dejar Productos como está y migrarlo solo si se toca.
2. **¿Se agrega un correlativo humano a lavados y cambios?**
   - Recomendación: sí, si el negocio cita tickets por teléfono; hoy solo existe `#id`.
3. **¿Se agrega `cliente_id` a ventas?**
   - Recomendación: evaluar con el negocio; hoy el POS es anónimo y la búsqueda por cliente no es posible.
4. **¿Se implementan chips de filtros activos en todos los módulos o solo en los de 3+ filtros?**
   - Recomendación: en todos los de 3+; en los de 1–2, el select ya muestra el estado.
5. **¿Se agrega exportación CSV a los listados filtrados?**
   - Recomendación: no en esta fase; los reportes ya exportan. Si se pide, reutilizar `CsvService`.

---

## Anexo A. Diccionario de parámetros

| Parámetro | Tipo | Significado | Ejemplo |
| --- | --- | --- | --- |
| `q` | Texto | Búsqueda libre | `?q=ABC-123` |
| `estado` | Enum | Estado del registro | `?estado=activo` |
| `tipo` | Enum | Tipo/clasificación | `?tipo=daño` |
| `fuente` | Enum | Origen del movimiento Kardex | `?fuente=venta` |
| `<relacion>_id` | Entero | FK de catálogo | `?categoria_id=3` |
| `usuario_id` | Entero | Usuario que registró | `?usuario_id=2` |
| `trabajador_id` | Entero | Trabajador asignado | `?trabajador_id=7` |
| `metodo_pago` | Texto | Código del método | `?metodo_pago=yape` |
| `caja_id` | Entero | Turno de caja | `?caja_id=12` |
| `desde` | Fecha | Límite inferior inclusivo | `?desde=2026-11-01` |
| `hasta` | Fecha | Límite superior inclusivo | `?hasta=2026-11-30` |
| `total_min` / `total_max` | Decimal | Rango de importe | `?total_min=100&total_max=500` |
| `precio_min` / `precio_max` | Decimal | Rango de precio | `?precio_min=10` |
| `stock` | Enum | Estado de stock | `?stock=bajo` |
| `con` | Enum | Existencia relacional | `?con=devolucion` |
| `orden` | Enum | Criterio de orden | `?orden=total_desc` |
| `page` | Entero | Paginación | `?page=2` |

Convenciones:

- Los parámetros vacíos **no se envían**; el backend los trata como “todos”.
- Los nombres van en **snake_case** y en español.
- Un filtro nuevo debe documentarse aquí y en la ficha del módulo.
- Nunca usar parámetros posicionales (`?f1=x&f2=y`); el nombre es el contrato.

---

## Anexo B. Mapa de rutas de listados y búsquedas

| Módulo | Listado | Búsqueda (propuesta) | Permiso |
| --- | --- | --- | --- |
| Productos | `productos.index` | `productos.buscar` (existe) | `acceso-inventario` |
| Categorías | `categorias.index` | `categorias.buscar` (existe) | `acceso-inventario` |
| Marcas | `marcas.index` | `marcas.buscar` (existe) | `acceso-inventario` |
| Servicios | `servicios.index` | `servicios.buscar` | `acceso-servicios` |
| Tipos de vehículo | `tipos-vehiculo.index` | `tipos-vehiculo.buscar` | `acceso-tipos-vehiculo` |
| Métodos de pago | `metodos-pago.index` | `metodos-pago.buscar` | `acceso-metodos-pago` |
| Clientes | `clientes.index` | `clientes.buscar` | `acceso-clientes` |
| Vehículos | `vehiculos.index` | `vehiculos.buscar` | `acceso-vehiculos` |
| Trabajadores | `trabajadores.index` | `trabajadores.buscar` | `acceso-trabajadores` |
| Usuarios | `users.index` | `users.buscar` | `acceso-usuarios` |
| Roles | `roles.index` | `roles.buscar` | `acceso-roles` |
| Proveedores | `proveedores.index` | `proveedores.buscar` | `acceso-proveedores` |
| Ventas | `ventas.index` | `ventas.buscar` | `acceso-ventas` |
| Lavados pendientes | `lavados.index` | `lavados.buscar` | `acceso-ventas` |
| Lavados confirmados | `lavados.confirmados` | `lavados.buscar` | `acceso-ventas` |
| Cambio pendientes | `cambio-aceite.index` | `cambio-aceite.buscar` | `acceso-ventas` |
| Cambio confirmados | `cambio-aceite.confirmados` | `cambio-aceite.buscar` | `acceso-ventas` |
| Compras | `compras.index` | `compras.buscar` | `acceso-compras` |
| Ajustes | `ajustes.index` | `ajustes.buscar` | `acceso-ajustes` |
| Kardex | `kardex.index` | `kardex.buscar` | `acceso-auditoria` |
| Devoluciones | `devoluciones.index` | `devoluciones.buscar` | `acceso-ventas` |
| Caja historial | `caja.historial` | `caja.historial.buscar` | `historial-caja` |
| Auditoría | `auditoria.acciones.index` | — (filtros server-side) | `acceso-auditoria` |

> **Recordatorio:** la ruta `buscar` debe declararse **antes** del `Route::resource` del mismo prefijo y dentro del mismo grupo de permisos. En Caja, `historial` y `historial/buscar` deben ir antes de `/{caja}` para que `historial` no se interprete como un id de caja.

---

## Anexo C. Checklist de PR por módulo

```markdown
## Módulo: <nombre>

### Backend
- [ ] `index()` valida fechas/rangos y usa `aplicarFiltros()`.
- [ ] `aplicarFiltros()` es privado y compartido con `buscar()`.
- [ ] Los enums se validan con `array_key_exists` contra la constante del modelo.
- [ ] Los FK se validan como enteros > 0.
- [ ] `paginate(10)->withQueryString()`.
- [ ] `with()` de las relaciones que la vista usa (evitar N+1).
- [ ] `buscar()` devuelve `total` real, `mostrados` y `truncado`.
- [ ] La ruta `buscar` está antes del resource y dentro del permiso.

### Vista
- [ ] Buscador + filtros en el mismo `<form>` (o `q` sincronizado).
- [ ] `data-auto-submit` en cada select.
- [ ] `request('param')` marca la opción activa.
- [ ] “Limpiar filtros” visible cuando hay filtros.
- [ ] Chips de filtros activos (3+ filtros).
- [ ] Contador con `aria-live="polite"`.
- [ ] Tres estados vacíos.
- [ ] `x-lista-movil` + tabla `max-md:hidden`.
- [ ] Partials `filas` y `tarjetas` reutilizados en `index` y `buscar`.
- [ ] Hooks `data-confirm`, `data-toggle-status`, `data-requiere-caja` en ambos renders.
- [ ] `@vite` al final; sin `<script>` inline.

### JS / Vite
- [ ] `resources/js/<modulo>/index.js` creado.
- [ ] Agregado al `input` de `vite.config.js`.
- [ ] Debounce 400 ms y `AbortController`.
- [ ] Restaura el HTML original al vaciar.
- [ ] No duplica `q` en la query string.

### Pruebas
- [ ] Feature test de cada filtro y combinación.
- [ ] Valores desconocidos ignorados.
- [ ] Paginación conserva filtros.
- [ ] AJAX respeta filtros.
- [ ] Permiso 403.
- [ ] Property test del constructor de URL (si aplica).
- [ ] `composer run test`, `npm run test`, `vendor/bin/pint`.
```

---

## Anexo D. Ejemplo de ficha completa (Ventas)

Sirve como plantilla para las demás:

```markdown
### Ventas (`ventas.index`)

**Datos:** cabecera + detalle + pagos + devoluciones.
**Pregunta:** “¿qué se vendió, a qué hora, por qué método y quién lo registró?”

**Búsqueda**
- `q`: `correlativo`, `observacion`, `detalles.producto.nombre`.

**Filtros**
| Param | Control | Consulta |
| --- | --- | --- |
| `desde` / `hasta` | date | `created_at` |
| `usuario_id` | select | `user_id` |
| `metodo_pago` | select | `whereHas('pagos.metodoPago')` |
| `total_min` / `total_max` | number | `total` |
| `con` | select | `has/doesntHave('devoluciones')` |
| `orden` | select | whitelist |

**Orden por defecto:** `created_at DESC, id DESC`.
**Estados vacíos:** sin ventas / sin coincidencias / sin resultados de búsqueda.
**Pruebas:** filtro por fecha, por usuario, por método, por devolución, combinación, AJAX, 403.
**Prioridad:** P0.
```

---

## Cierre de la implementación (Ola 5)

### Entregables consolidados

- **Fundación:** `app/Support/FiltrosListado.php`, `resources/js/utils/buscador-listado.js` y `resources/views/partials/filtros-activos.blade.php`.
- **Listados operativos:** Ventas, Lavados (pendientes/confirmados), Cambio de aceite (pendientes/confirmados) y Caja historial.
- **Inventario:** Compras, Kardex, Ajustes, Devoluciones y extensiones de Productos.
- **Maestros:** Clientes, Vehículos, Trabajadores, Proveedores y Servicios.
- **Accesos y catálogos:** Auditoría, Usuarios, Roles, Métodos de pago, Tipos de vehículo, Categorías y Marcas.

El diccionario final de parámetros vive en el **Anexo A**, el mapa de rutas en el **Anexo B** y el detalle por módulo en la **sección 7 (Fichas por módulo)**. Las convenciones obligatorias quedaron resumidas en `.kiro/reajuste-listados.md`.

### Verificación final

- `composer run test`: suite PHP en verde, incluidos los tests de cada ola y los de cierre.
- `npm run test`: suite JS en verde.
- `npm run build` y `php artisan view:cache`: correctos; los 20 módulos con JS de listado están en `vite.config.js`, en el manifest y cargados con `@vite`.
- `vendor/bin/pint`: sin cambios.
- **Permisos:** `BuscarPermisosTest` recorre los 20 endpoints `*.buscar` del panel y verifica 403 para un usuario sin permisos.
- **Rendimiento:** `ListadoConsultasTest` usa `DB::listen` sobre Ventas, Lavados y Kardex con 10 filas cada uno y exige un número acotado de consultas, protegiendo contra N+1.
- **Responsive (390 px):** auditoría estática de las 22 vistas de listado y comprobación en navegador de las 23 pantallas: buscador a ancho completo (40 px), filtros con `filtro-grid` (etiqueta de 12 px arriba y controles de 40 px, una columna en móvil), chips con `flex-wrap`, tabla dentro de `overflow-x-auto`, tarjetas `md:hidden` y paginación fuera del área de paneo. Los listados de consulta mantienen solo tabla.
- **Filtros colapsables:** los 22 listados con filtros usan `<x-filtros-panel>` y el módulo global `resources/js/utils/filtros-colapsables.js`; el botón “Filtros” muestra el número de filtros activos, oculta/muestra el bloque sin recargar y recuerda el estado por módulo.
- **Sin migraciones:** esta funcionalidad no agregó tablas ni columnas; las únicas relaciones nuevas (`Vehiculo::lavados()` y `Vehiculo::cambioAceites()`) son métodos Eloquent.
- **Fuera de alcance intacto:** reportes, dashboard, asistencia, IA, sitio web, cuenta pública, tickets/detalle y panel de caja no incorporaron el buscador AJAX.

### Decisiones pendientes de negocio

Los hallazgos **H-05** (ventas sin `cliente_id`) y **H-06** (tickets sin correlativo humano) requieren cambios de esquema y quedan explícitamente fuera de esta entrega. **H-14** (acentos en SQLite) queda documentado: en producción con MySQL y `utf8mb4_unicode_ci` la búsqueda funciona con acentos.

**Ajustes de negocio posteriores (28/11/2026):** se retiraron los filtros `caja_id` de Ventas, `eta` de Lavados y Cambios pendientes, `email_verificado` y `bloqueado` de Usuarios, y `condicion` de Proveedores; se agregó `cambios` en Clientes y la opción Z-A en Proveedores; se quitó “Orden del catálogo” de Categorías, Marcas y Servicios.

**Ajustes de negocio posteriores (29/11/2026):** se agregaron las opciones “Menor tiempo” en Lavados y Cambios confirmados; “Más antiguos” en Trabajadores, Proveedores y Vehículos; “Precio coherente” en Productos; “Menos productos” en Categorías/Marcas; “Nombre Z-A” en Servicios y Clientes. Vehículos dividió el historial en “Ventas” y “Cambios”, perdió el filtro VIN y ganó orden por antiguos. Auditoría retiró “Id del registro” y hace dependiente el selector de acciones del módulo; Kardex hace dependiente el selector de fuentes del tipo; Caja retiró “Mayor diferencia”. Finalmente, todos los bloques de filtros se volvieron colapsables con `<x-filtros-panel>` y estado persistido por módulo.

**Ajustes de negocio posteriores (01/12/2026):** las fechas de los formularios de Lavados y Cambio de aceite (crear, editar y confirmar) pasaron a solo lectura, igual que Compras; se mantiene el valor por defecto o el del ticket y el campo sigue enviándose en el formulario.

---

## Conclusión

El listado de Productos no es solo una pantalla: es un **contrato de navegación**. Define que el usuario puede encontrar cualquier registro con una combinación de texto y filtros, que la URL conserva el estado, que la búsqueda no recarga y que la tabla y las tarjetas muestran lo mismo.

Replicarlo en todos los módulos no significa copiar 400 líneas de Blade y 380 de JavaScript. Significa extraer tres piezas —**helper de filtros**, **helper de búsqueda** y **partials de filas/tarjetas**— y aplicarlas con una ficha por módulo que justifique cada control.

La mayor parte del valor está en seis listados: **Ventas, Lavados confirmados, Cambio confirmados, Lavados pendientes, Caja historial y Compras**. Ahí se concentra el tiempo perdido y el riesgo operativo. El resto es consistencia y calidad de datos.

Si se implementa en olas, con pruebas por módulo y sin romper las convenciones de permisos, zona horaria y Vite, el sistema pasa de “recorrer páginas” a “preguntar y encontrar” sin cambiar el modelo de datos.
