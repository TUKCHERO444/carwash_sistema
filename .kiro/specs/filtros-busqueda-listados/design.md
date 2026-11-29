# Design Document — Filtros y búsqueda en listados

## Overview

Este documento describe el diseño técnico para replicar el patrón de filtros y búsqueda del listado de Productos en los 23 listados del panel. La implementación se apoya en tres piezas reutilizables —helper PHP, helper JS y partials de filtros— y en una ficha de parámetros por módulo. El objetivo es que todos los listados compartan el mismo contrato de URL, el mismo comportamiento de búsqueda, los mismos estados vacíos y la misma accesibilidad, sin duplicar lógica ni markup.

El alcance funcional está en `requirements.md`. El análisis que originó el diseño está en `docs/plan-filtros-busqueda-listados.md`. Las reglas de responsive y tarjetas están en `.kiro/reajuste-listados.md` (ver también `.kiro/specs/mejora-responsive-panel`).

### Decisiones de diseño clave

| Decisión | Alternativa descartada | Motivo |
| --- | --- | --- |
| **HTML renderizado en servidor** para módulos nuevos | Construir filas y tarjetas en JS (como Productos) | Una sola fuente de markup, hooks ya incluidos, sin duplicar `escapeHtml` ni divergir tabla/tarjeta. |
| **Un formulario GET** para búsqueda + filtros | Buscador fuera del formulario (patrón actual de Productos) | Evita perder `q` al cambiar un filtro y permite que la paginación conserve todo. |
| **Helper `FiltrosListado`** | Repetir `trim`/fechas/orden en cada controlador | Comportamiento único y testeable. |
| **`aplicarFiltros()` compartido** entre `index()` y `buscar()` | Dos listas de filtros separadas | Imposible que el listado y la búsqueda se comporten distinto. |
| **Query string como estado** | Sesión o `localStorage` | URLs compartibles, botón “atrás” predecible, sin resultados fantasma. |
| **Límite de 20 en AJAX + `total` real** | Paginar la búsqueda | La búsqueda es para localizar, no para recorrer; el contador debe decir la verdad. |
| **`whereHas`/`has`** | `join` manual | Evita duplicados y respeta el query builder. |
| **Tarjetas solo en listados de gestión** | Tarjetas en todos | Kardex, Caja, Auditoría, Ajustes y Devoluciones son consulta horizontal; las tarjetas alargan sin aportar. |

---

## Architecture

```mermaid
flowchart TD
    A[Usuario] -->|GET /modulo?q=...&filtros...| B[Controlador::index]
    A -->|input debounce| C[buscador-listado.js]
    C -->|GET /modulo/buscar?q=...&filtros...| D[Controlador::buscar]
    B --> E[FiltrosListado]
    D --> E
    E --> F[Modelo / Eloquent]
    F --> G[(Base de datos)]
    B --> H[Vista index]
    D --> I[partials/filas + partials/tarjetas]
    H --> J[layouts.app]
    I --> J
```

Flujo de una petición:

1. `index()` valida fechas/rangos, aplica `aplicarFiltros()` y pagina con `withQueryString()`.
2. La vista renderiza el formulario GET, el contador y la tabla/tarjetas.
3. Al escribir, `buscador-listado.js` combina `q` con los filtros del formulario y llama a `buscar()`.
4. `buscar()` reutiliza `aplicarFiltros()`, calcula `total`, limita a 20 y renderiza los partials.
5. El JS reemplaza `tbody` y tarjetas, oculta la paginación y actualiza el contador.

---

## Components and Interfaces

### 1. Helper PHP `App\Support\FiltrosListado`

**Archivo:** `app/Support/FiltrosListado.php` (nuevo).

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
     * Patrón LIKE seguro. Neutraliza los comodines del usuario para que un
     * `%` o `_` no altere el resultado. No depende de ESCAPE, que difiere
     * entre SQLite y MySQL.
     */
    public static function like(string $texto): string
    {
        return '%'.str_replace(['%', '_'], ' ', $texto).'%';
    }

    /**
     * Rango inclusivo. Para columnas datetime usa un intervalo semiabierto:
     * desde 00:00 del día inicial hasta 00:00 del día siguiente al final.
     */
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

**Contrato:**

- `texto()` devuelve `''` si no hay valor; nunca `null`.
- `like()` devuelve un patrón con `%` al inicio y al final; el texto interno no contiene comodines.
- `rangoFechas()` asume que `desde`/`hasta` ya fueron validados como `Y-m-d`. Si no lo están, puede lanzar una excepción de parseo; por eso **todo controlador que lo use debe validar primero**, incluido `buscar()`.
- `orden()` siempre devuelve una consulta; si el mapa no contiene el valor ni el default, es un error de programación y debe fallar en pruebas.
- `reglasRango()` genera las reglas de `*_min`/`*_max` y solo agrega `gte:*_min` cuando el mínimo viene informado; así un máximo válido no se rechaza por compararse contra un campo ausente.

### 2. Patrón de controlador

Cada módulo repite esta estructura, cambiando modelo, relaciones y mapa de filtros:

```php
public function index(Request $request): View
{
    $this->validarFiltros($request);

    $query = $this->aplicarFiltros(
        Venta::with(['user', 'pagos.metodoPago']),
        $request
    );

    $ventas = FiltrosListado::orden($query, $request->input('orden'), [
        'recientes'  => fn ($q) => $q->latest('created_at')->latest('id'),
        'antiguos'   => fn ($q) => $q->oldest('created_at')->oldest('id'),
        'total_desc' => fn ($q) => $q->orderByDesc('total')->orderByDesc('id'),
        'total_asc'  => fn ($q) => $q->orderBy('total')->orderBy('id'),
    ], 'recientes')
        ->paginate(10)
        ->withQueryString();

    return view('ventas.index', [
        'ventas'      => $ventas,
        'usuarios'    => User::orderBy('name')->pluck('name', 'id'),
        'metodosPago' => MetodoPago::orderBy('orden')->pluck('nombre', 'codigo'),
    ]);
}

private function validarFiltros(Request $request): void
{
    $request->validate([
        'desde'     => ['nullable', 'date_format:Y-m-d'],
        'hasta'     => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        'total_min' => ['nullable', 'numeric', 'min:0'],
        'total_max' => ['nullable', 'numeric', 'min:0', 'gte:total_min'],
    ]);
}

private function aplicarFiltros(Builder $query, Request $request): Builder
{
    $q    = FiltrosListado::texto($request);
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

**Reglas:**

- `validarFiltros()` se llama tanto en `index()` como en `buscar()`.
- `aplicarFiltros()` nunca pagina ni ordena; solo restringe.
- El orden se aplica después de filtrar y antes de paginar.
- Los enums se validan contra la constante del modelo con `array_key_exists`; los FK con `filled` + `> 0`.
- Los filtros relacionales usan `whereHas`; los de existencia usan `has`/`doesntHave`.

### 3. Endpoint `buscar()`

**Contrato JSON:**

```json
{
  "success": true,
  "total": 137,
  "mostrados": 20,
  "truncado": true,
  "html": "<tr>...</tr>",
  "html_tarjetas": "<article>...</article>"
}
```

- `total`: coincidencias reales, calculadas con `count()` antes del límite.
- `mostrados`: cantidad de registros en la respuesta (máximo 20).
- `truncado`: `total > mostrados`.
- `html`: filas `<tr>` renderizadas con `partials/filas.blade.php`.
- `html_tarjetas`: tarjetas renderizadas con `partials/tarjetas.blade.php`; se omite en listados de consulta.

```php
public function buscar(Request $request): JsonResponse
{
    $this->validarFiltros($request);

    $query = $this->aplicarFiltros(
        Venta::with(['user', 'pagos.metodoPago']),
        $request
    );

    $total = (clone $query)->count();

    $ventas = FiltrosListado::orden($query, $request->input('orden'), [
        'recientes'  => fn ($q) => $q->latest('created_at')->latest('id'),
        'antiguos'   => fn ($q) => $q->oldest('created_at')->oldest('id'),
        'total_desc' => fn ($q) => $q->orderByDesc('total')->orderByDesc('id'),
        'total_asc'  => fn ($q) => $q->orderBy('total')->orderBy('id'),
    ], 'recientes')->limit(20)->get();

    return response()->json([
        'success'       => true,
        'total'         => $total,
        'mostrados'     => $ventas->count(),
        'truncado'      => $total > $ventas->count(),
        'html'          => view('ventas.partials.filas', compact('ventas'))->render(),
        'html_tarjetas' => view('ventas.partials.tarjetas', compact('ventas'))->render(),
    ]);
}
```

**Listados de consulta** (Kardex, Caja, Auditoría, Ajustes, Devoluciones): el endpoint devuelve solo `html`, sin `html_tarjetas`.

**Restauración:** cuando `q` está vacío, el JS no llama al endpoint; restaura el HTML original de la página. Por eso el `index()` debe renderizar exactamente los mismos partials que `buscar()`.

### 4. Vistas y partials

Estructura estándar de un listado de gestión:

```blade
@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">
    @include('partials.errores-validacion')

    {{-- Encabezado: título + buscador + acción principal --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Ventas</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <input type="search" name="q" value="{{ request('q') }}"
                       id="buscador-ventas"
                       data-buscar-url="{{ route('ventas.buscar') }}"
                       placeholder="Buscar por correlativo o producto…"
                       autocomplete="off"
                       aria-label="Buscar ventas"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-main input-main ...">
            </div>

            <a href="{{ route('ventas.create') }}" data-requiere-caja
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 ...">
                Nueva venta
            </a>
        </div>
    </div>

    {{-- Filtros: mismo formulario que el buscador --}}
    <form id="ventas-filtros" method="GET" action="{{ route('ventas.index') }}"
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4"
          aria-label="Filtros de ventas">
        <input type="hidden" name="q" value="{{ request('q') }}" id="ventas-q-oculto">

        <div class="flex items-center gap-2">
            <label for="filtro-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark">Desde</label>
            <input type="date" name="desde" id="filtro-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        {{-- ...más filtros... --}}

        <div class="flex items-end gap-2">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg">Filtrar</button>
            <a href="{{ route('ventas.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg">
                Limpiar
            </a>
        </div>
    </form>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="ventas-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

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

        <x-lista-movil id="ventas-cards" :items="$ventas" vista="ventas.partials.card" class="mb-4" />

        <div id="ventas-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th class="px-4 py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Correlativo</th>
                        {{-- ...columnas... --}}
                    </tr>
                </thead>
                <tbody id="ventas-tbody" class="bg-surface divide-y divide-main">
                    @include('ventas.partials.filas', ['ventas' => $ventas])
                </tbody>
            </table>
        </div>

        <div id="ventas-pagination" class="mt-4">
            {{ $ventas->links() }}
        </div>
    @endif
</div>

@vite('resources/js/ventas/index.js')
@endsection
```

**Partials nuevos por módulo:**

- `<modulo>/partials/filas.blade.php`: solo el `@foreach` de `<tr>`.
- `<modulo>/partials/tarjetas.blade.php`: solo el `@foreach` que incluye `partials/card`.
- La tarjeta individual ya existe (`<modulo>/partials/card.blade.php`) en los módulos de gestión.

**Partial global nuevo:** `resources/views/partials/filtros-activos.blade.php`.

Diseño del partial:

```blade
@php
    $etiquetas = [
        'q' => 'Búsqueda',
        'estado' => 'Estado',
        'categoria_id' => 'Categoría',
        'marca_id' => 'Marca',
        'desde' => 'Desde',
        'hasta' => 'Hasta',
        'usuario_id' => 'Usuario',
        'metodo_pago' => 'Método de pago',
        // ...diccionario por módulo...
    ];
    $activos = collect(request()->query())
        ->except(array_merge(['page'], $excepto ?? []))
        ->filter(fn ($valor) => $valor !== null && $valor !== '');
@endphp

@if($activos->isNotEmpty())
    <div class="flex flex-wrap items-center gap-2 mb-3" aria-label="Filtros activos">
        @foreach($activos as $clave => $valor)
            <a href="{{ request()->fullUrlWithoutQuery([$clave]) }}"
               class="inline-flex items-center gap-1 rounded-full border border-main bg-surface px-3 py-1 text-xs text-secondary hover:bg-gray-50 dark:hover:bg-slate-800"
               aria-label="Quitar filtro {{ $etiquetas[$clave] ?? $clave }}">
                <span>{{ $etiquetas[$clave] ?? $clave }}: {{ is_array($valor) ? implode(', ', $valor) : $valor }}</span>
                <span aria-hidden="true">×</span>
            </a>
        @endforeach

        <a href="{{ url()->current() }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
            Limpiar todo
        </a>
    </div>
@endif
```

El diccionario de etiquetas debe crecer con los parámetros del Anexo A. Para parámetros desconocidos, se muestra la clave cruda; es aceptable porque todas las claves nuevas deben documentarse.

### 5. Helper JS `resources/js/utils/buscador-listado.js`

**Archivo nuevo.** Sustituye la duplicación de `productos/index.js` y extiende el comportamiento de `utils/buscador-lista.js` para combinar texto y filtros.

```js
const DEBOUNCE_MS = 400;

/**
 * Construye la URL del endpoint combinando q y los filtros no vacíos.
 * Excluye q (ya va aparte) y page (la búsqueda no pagina).
 */
export function construirUrlBusqueda(endpoint, q, filtros = {}) {
    const params = new URLSearchParams();

    if (q) params.set('q', q);

    Object.entries(filtros).forEach(([clave, valor]) => {
        if (clave === 'q' || clave === 'page') return;
        if (valor === undefined || valor === null || String(valor).trim() === '') return;
        params.set(clave, valor);
    });

    return `${endpoint}?${params.toString()}`;
}

/** Lee los filtros del formulario como objeto nombre → valor. */
export function leerFiltros(form) {
    if (!form) return {};
    return Object.fromEntries(new FormData(form).entries());
}

/**
 * Inicializa búsqueda + filtros de un listado.
 *
 * @param {Object} config
 * @param {string} config.inputId
 * @param {string} [config.formId]
 * @param {string} config.tbodyId
 * @param {string} [config.tarjetasId]
 * @param {string} [config.contenedorId]
 * @param {string} [config.sinResultadosId]
 * @param {string} [config.infoId]
 * @param {string} [config.paginacionId]
 * @param {string} [config.url] Por defecto, data-buscar-url del input.
 */
export function initBuscadorListado({
    inputId,
    formId,
    tbodyId,
    tarjetasId,
    contenedorId,
    sinResultadosId,
    infoId,
    paginacionId,
    url,
}) {
    const input = document.getElementById(inputId);
    const tbody = document.getElementById(tbodyId);

    if (!input || !tbody) return;

    const endpoint = url ?? input.dataset.buscarUrl;
    if (!endpoint) return;

    const form = formId ? document.getElementById(formId) : null;
    const tarjetas = tarjetasId ? document.getElementById(tarjetasId) : null;
    const contenedor = contenedorId ? document.getElementById(contenedorId) : null;
    const sinResultados = sinResultadosId ? document.getElementById(sinResultadosId) : null;
    const info = infoId ? document.getElementById(infoId) : null;
    const paginacion = paginacionId ? document.getElementById(paginacionId) : null;

    const original = {
        tbody: tbody.innerHTML,
        tarjetas: tarjetas?.innerHTML ?? '',
        paginacion: paginacion?.innerHTML ?? '',
    };

    let timer;
    let ultimaConsulta = null;
    let controlador;

    const mostrarInfo = (texto) => {
        if (!info) return;
        info.textContent = texto;
        info.classList.remove('hidden');
    };

    function restaurar() {
        tbody.innerHTML = original.tbody;
        if (tarjetas) {
            tarjetas.innerHTML = original.tarjetas;
            tarjetas.classList.remove('hidden');
        }
        if (paginacion) {
            paginacion.innerHTML = original.paginacion;
            paginacion.classList.remove('hidden');
        }
        contenedor?.classList.remove('hidden');
        sinResultados?.classList.add('hidden');
        info?.classList.add('hidden');
        ultimaConsulta = null;
    }

    async function buscar(q) {
        ultimaConsulta = q;

        if (q === '') {
            restaurar();
            return;
        }

        controlador?.abort();
        controlador = new AbortController();

        try {
            const filtros = leerFiltros(form);
            const respuesta = await fetch(construirUrlBusqueda(endpoint, q, filtros), {
                signal: controlador.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);

            const data = await respuesta.json();

            if (!data.success) throw new Error('Respuesta no exitosa');
            if (q !== ultimaConsulta) return;

            paginacion?.classList.add('hidden');

            if (!data.total) {
                tbody.innerHTML = '';
                if (tarjetas) {
                    tarjetas.innerHTML = '';
                    tarjetas.classList.add('hidden');
                }
                contenedor?.classList.add('hidden');
                sinResultados?.classList.remove('hidden');
                mostrarInfo(`Sin resultados para «${q}»`);
                return;
            }

            tbody.innerHTML = data.html;
            if (tarjetas) {
                tarjetas.innerHTML = data.html_tarjetas ?? '';
                tarjetas.classList.remove('hidden');
            }
            contenedor?.classList.remove('hidden');
            sinResultados?.classList.add('hidden');

            const n = data.total;
            const texto = data.truncado
                ? `Mostrando ${data.mostrados} de ${n} resultados para «${q}»`
                : `${n} resultado${n !== 1 ? 's' : ''} para «${q}»`;
            mostrarInfo(texto);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('[buscador-listado] Error:', error);
            }
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();

        if (q === ultimaConsulta) return;

        timer = setTimeout(() => buscar(q), DEBOUNCE_MS);
    });

    if (form) {
        form.querySelectorAll('[data-auto-submit]').forEach((elemento) => {
            elemento.addEventListener('change', () => {
                if (form.checkValidity()) form.requestSubmit();
            });
        });

        const qOculto = form.querySelector('input[type="hidden"][name="q"]');
        if (qOculto) {
            input.addEventListener('input', () => {
                qOculto.value = input.value;
            });
        }
    }
}
```

**Contrato de inicialización por módulo:**

```js
import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-ventas',
        formId: 'ventas-filtros',
        tbodyId: 'ventas-tbody',
        tarjetasId: 'ventas-cards',
        contenedorId: 'ventas-table-wrapper',
        sinResultadosId: 'ventas-no-results',
        infoId: 'ventas-search-info',
        paginacionId: 'ventas-pagination',
    });
});
```

Para listados de consulta se omite `tarjetasId` (Kardex, Caja, Auditoría, Ajustes, Devoluciones).

### 6. Rutas y permisos

**Regla:** `buscar` antes del resource y dentro del mismo grupo de permisos.

```php
Route::middleware(['auth', 'permission:acceso-ventas'])->group(function () {
    Route::get('ventas/buscar', [VentaController::class, 'buscar'])->name('ventas.buscar');

    // ...rutas específicas...

    Route::resource('ventas', VentaController::class);
});
```

Casos especiales:

- `caja/historial/buscar` antes de `caja/{caja}`.
- `clientes/buscar` y `clientes/consultar-dni` antes del resource de clientes.
- `vehiculos/buscar` antes del resource de vehículos.
- `categorias.buscar` y `marcas.buscar` ya existen; solo se extienden.
- `productos.buscar` ya existe; solo se extiende.
- `kardex.buscar` dentro del grupo `acceso-auditoria`.
- `auditoria` no lleva endpoint AJAX; usa el mismo `index` con GET.

**Discriminador de vista para tickets:** Lavados y Cambio de aceite comparten controlador y endpoint `buscar()` entre pendientes y confirmados. Cada vista SHALL enviar un campo oculto `vista=pendientes` o `vista=confirmados`; el controlador aplica el scope correspondiente antes de filtrar. Sin `vista`, el default es `pendientes`. Esto evita duplicar endpoints y mantiene un solo `aplicarFiltros()`.

### 7. Vite

1. Crear `resources/js/<modulo>/index.js`.
2. Agregarlo al array `input` de `vite.config.js`.
3. Cargarlo con `@vite('resources/js/<modulo>/index.js')` al final del `@section('content')`.

No se permiten `<script>` de comportamiento en Blade. La única inicialización de datos admitida es `window.x = @json(...)`, antes de `@vite`.

---

## Per-module filter map

La siguiente tabla es la fuente única de parámetros. Cualquier filtro nuevo debe agregarse aquí y en el partial de etiquetas.

| Req | Módulo | Parámetros | Búsqueda `q` | Orden por defecto | Tarjetas |
| ---: | --- | --- | --- | --- | :---: |
| 5 | Ventas | `q, desde, hasta, usuario_id, metodo_pago, total_min, total_max, con, orden` | correlativo, observación, producto | `created_at DESC, id DESC` | sí |
| 6 | Lavados confirmados | `q, desde, hasta, tipo_vehiculo_id, nivel_suciedad, trabajador_id, servicio_id, metodo_pago, usuario_id, total_min, total_max, orden, vista` | placa, cliente, `#id` | `atencion_fin_at DESC, created_at DESC, id DESC` | sí |
| 7 | Cambio confirmados | `q, desde, hasta, trabajador_id, producto_id, metodo_pago, usuario_id, total_min, total_max, orden, vista` | placa, cliente, descripción, producto | `atencion_fin_at DESC, created_at DESC, id DESC` | sí |
| 8 | Lavados pendientes | `q, tipo_vehiculo_id, nivel_suciedad, trabajador_id, orden, vista` | placa, cliente | `created_at DESC, id DESC` | sí |
| 9 | Cambio pendientes | `q, trabajador_id, eta, orden, vista` | placa, cliente | `created_at DESC, id DESC` | sí |
| 10 | Caja historial | `q, desde, hasta, usuario_id, diferencia, monto_min, monto_max, orden` | usuario, observación de arqueo | `fecha_cierre DESC` | no |
| 11 | Compras | `q, estado, proveedor_id, desde, hasta, usuario_id, total_min, total_max, con, orden` | correlativo, documento, proveedor, RUC | `fecha DESC, id DESC` | sí |
| 12 | Kardex | `q, producto_id, tipo, fuente, origen_id, usuario_id, desde, hasta, orden` | producto, origen | `fecha_movimiento DESC` | no |
| 13 | Ajustes | `q, tipo, desde, hasta, usuario_id, producto_id, orden` | correlativo, motivo, observaciones, producto | `created_at DESC` | no |
| 14 | Devoluciones | `q, tipo, desde, hasta, usuario_id, venta, producto_id, total_min, total_max, orden` | correlativo, venta, motivo, producto | `created_at DESC` | no |
| 15 | Productos | `q, categoria_id, marca_id, estado, destino, stock, foto, precio_incoherente, orden` | nombre (y descripción opcional) | `nombre ASC` | sí |
| 16 | Clientes | `q, con_vehiculos, con_cuenta, lavados, desde, hasta, orden` | DNI, nombre, apellidos, teléfono, placa | `apellidos ASC, nombre ASC` | sí |
| 17 | Vehículos | `q, marca, con_historial, sin_vin, orden` | placa, VIN, marca, modelo, serie, cliente | `placa ASC` | sí |
| 18 | Trabajadores | `q, estado, asistencia, pago_min, pago_max, orden` | DNI, nombre, apellidos | `nombre ASC` | sí |
| 19 | Proveedores | `q, estado, con_compras, condicion, orden` | RUC, razón social, dirección | `razon_social ASC` | sí |
| 20 | Servicios | `q, activo, por_unidad, precio_min, precio_max, uso, orden` | nombre, descripción | `orden ASC, nombre ASC` | sí |
| 21 | Auditoría | `modulo, accion, usuario_id, registro_id, desde, hasta, orden` | — (sin texto libre) | `fecha_movimiento DESC` | no |
| 22 | Usuarios | `q, rol, estado, email_verificado, bloqueado, orden` | nombre, email | `name ASC` | sí |
| 23 | Roles | `q, protegido` | nombre, permiso | `name ASC` | sí |
| 23 | Métodos de pago | `q, activo, es_efectivo, uso` | nombre, código | `orden ASC, id ASC` | sí |
| 23 | Tipos de vehículo | `q, precio_min, precio_max, uso` | nombre | `nombre ASC` | sí |
| 23 | Categorías | `q, visible_web, productos, orden` | nombre | `nombre ASC` | sí |
| 23 | Marcas | `q, visible_web, productos, orden` | nombre | `nombre ASC` | sí |

---

## Data Models

### Sin migraciones nuevas

La implementación base no requiere cambios de esquema. Los filtros se construyen sobre columnas existentes:

- `ventas`: `correlativo`, `observacion`, `subtotal`, `total`, `user_id`, `caja_id`, `created_at`.
- `lavados` / `cambio_aceites`: `cliente_id`, `vehiculo_id`, `tipo_vehiculo_id`, `fecha`, `estado`, `nivel_suciedad`, `precio`, `total`, `user_id`, `caja_id`, `atencion_fin_at`, `eta_estimado_at`.
- `pagos`: `pagable_type`, `pagable_id`, `metodo_pago_id`, `monto`, `caja_id`.
- `compras`: `correlativo`, `proveedor_id`, `fecha`, `tipo_documento`, `numero_documento`, `estado`, `total`, `user_id`, `caja_id`, `egreso_caja_id`.
- `movimientos_kardex`: `producto_id`, `tipo`, `fuente`, `origen_id`, `usuario_id`, `fecha_movimiento`.
- `ajustes_inventario`: `correlativo`, `tipo`, `motivo`, `observaciones`, `user_id`, `created_at`.
- `devoluciones_venta`: `correlativo`, `venta_id`, `tipo`, `motivo`, `total_devuelto`, `user_id`, `created_at`.
- `cajas`: `user_id`, `estado`, `monto_inicial`, `fecha_apertura`, `fecha_cierre`, `efectivo_contado`, `diferencia`, `observacion_arqueo`.
- `clientes`: `dni`, `nombre`, `apellido_paterno`, `apellido_materno`, `telefono`, `created_at`.
- `vehiculos`: `placa`, `cliente_id`, `marca`, `modelo`, `serie`, `color`, `vin`.
- `trabajadores`: `dni`, `nombre`, `apellido_paterno`, `apellido_materno`, `estado`, `pago_diario`.
- `proveedores`: `ruc`, `razon_social`, `direccion`, `estado_tributario`, `condicion`, `estado`.
- `servicios`: `nombre`, `descripcion`, `precio`, `por_unidad`, `activo`, `orden`.
- `users`: `name`, `email`, `activo`, `status`, `email_verified_at`, `locked_until`, `last_login_at`.
- `registros_auditoria`: `modulo`, `accion`, `auditable_id`, `usuario_id`, `fecha_movimiento`.

> Las propuestas que requieren esquema nuevo (`cliente_id` en ventas, `correlativo` en lavados/cambios) están explícitamente fuera de alcance (ver sección **Out of Scope**).

**Relaciones nuevas sin migración:** para el filtro `con_historial` de Vehículos se agregan `Vehiculo::lavados()` y `Vehiculo::cambioAceites()` como `hasMany` (FK `vehiculo_id` → `vehiculos.placa`). No requieren cambio de esquema y no alteran datos existentes.

### Dependencias de dominio

| Dependencia | Uso en filtros |
| --- | --- |
| `App\Services\DataNormalizer` | Normalizar DNI, teléfono y placa antes de comparar. |
| `KardexService::FUENTES` | Catálogo del filtro `fuente`. |
| `AjusteInventario::TIPOS` | Catálogo del filtro `tipo`. |
| `Lavado::SUCIEDAD` | Catálogo del filtro `nivel_suciedad`. |
| `Vehiculo::normalizarPlaca()` | Búsqueda de placas con guiones/espacios. |
| `RoleNames::ADMINISTRADOR` | Filtro `protegido` en Roles. |
| `withCount('productos')` | Conteo real en Categorías y Marcas. |
| `MetodoPago::orderBy('orden')` | Catálogo de métodos de pago. |

### Parameter dictionary

| Parámetro | Tipo | Semántica | Validación |
| --- | --- | --- | --- |
| `q` | string | Texto libre | `trim`, colapsar espacios, máx. 80 |
| `estado` | enum | Estado del registro | Whitelist de la constante o `1`/`0` |
| `tipo` | enum | Tipo/clasificación | Whitelist del modelo |
| `fuente` | enum | Fuente de Kardex | `KardexService::FUENTES` |
| `<relacion>_id` | int | FK | Entero > 0 |
| `usuario_id` | int | Usuario | Entero > 0 |
| `trabajador_id` | int | Trabajador | Entero > 0 |
| `metodo_pago` | string | Código de método | `metodos_pago.codigo` |
| `caja_id` | int | Turno de caja | Entero > 0 |
| `desde` | date | Límite inferior | `date_format:Y-m-d` |
| `hasta` | date | Límite superior | `date_format:Y-m-d`, `after_or_equal:desde` |
| `total_min` / `total_max` | decimal | Rango de importe | `numeric`, `min:0`, `gte:total_min` |
| `precio_min` / `precio_max` | decimal | Rango de precio | `numeric`, `min:0`, `gte:precio_min` |
| `pago_min` / `pago_max` | decimal | Rango de jornal | `numeric`, `min:0`, `gte:pago_min` |
| `monto_min` / `monto_max` | decimal | Rango de monto | `numeric`, `min:0`, `gte:monto_min` |
| `stock` | enum | Estado de stock | `normal`, `bajo`, `sin_stock` |
| `con` | enum | Existencia relacional | Valores por módulo |
| `foto` | enum | Calidad de catálogo | `con_foto`, `sin_foto` |
| `uso` | enum | Uso del catálogo | `con_uso`, `sin_uso` |
| `diferencia` | enum | Arqueo | `cuadrada`, `sobrante`, `faltante` |
| `eta` | enum | Promesa de tiempo | `en_curso`, `vencido` |
| `orden` | enum | Criterio de orden | Whitelist del controlador |
| `vista` | enum | Vista de tickets | `pendientes`, `confirmados` (solo Lavados/Cambio) |
| `page` | int | Paginación | Laravel |

---

## Correctness Properties

*Una propiedad es una característica o comportamiento que debe cumplirse en todas las ejecuciones válidas del sistema. Las propiedades sirven como puente entre los requisitos legibles y las garantías verificables automáticamente.*

### Property 1: Normalización del texto de búsqueda

*Para cualquier* texto de entrada, `FiltrosListado::texto()` debe devolver un valor sin espacios al inicio/fin, con espacios internos colapsados y de longitud menor o igual a 80.

**Validates: Requirements 1.2**

### Property 2: Neutralización de comodines

*Para cualquier* texto que contenga `%` o `_`, `FiltrosListado::like()` no debe devolver un patrón que use esos caracteres como comodines; el patrón solo debe contener los `%` exteriores.

**Validates: Requirements 1.3, 3.6**

### Property 3: Límites inclusivos de fecha

*Para cualquier* par de fechas `desde <= hasta`, un registro cuya columna de fecha esté dentro de ambos días debe aparecer; un registro del día anterior a `desde` o del día siguiente a `hasta` no debe aparecer.

**Validates: Requirements 1.4, 3.14**

### Property 4: Orden whitelist

*Para cualquier* valor de `orden`, el listado completo (antes de paginar) debe contener el mismo conjunto de registros que sin orden; solo puede cambiar el orden. Un valor desconocido debe producir el orden por defecto.

**Validates: Requirements 1.5, 3.7**

### Property 5: Constructor de URL

*Para cualquier* combinación de `q` y filtros, `construirUrlBusqueda()` debe incluir exactamente los parámetros no vacíos, excluir `q` del objeto de filtros y excluir `page`.

**Validates: Requirements 1.6, 2.1, 2.4**

### Property 6: Enums desconocidos ignorados

*Para cualquier* valor de filtro de enumeración fuera del catálogo, la respuesta debe ser idéntica a la del mismo listado sin ese filtro.

**Validates: Requirements 3.1**

### Property 7: Combinación de filtros como intersección

*Para cualquier* subconjunto de filtros activos, el conjunto de resultados debe ser subconjunto del listado sin filtros y cada registro debe satisfacer todos los predicados activos.

**Validates: Requirements 2.2, 3.8**

### Property 8: Paginación conserva filtros

*Para cualquier* listado con filtros y más de 10 resultados, los enlaces de paginación deben contener todos los parámetros activos y la página 2 debe respetar los mismos filtros.

**Validates: Requirements 2.10**

### Property 9: La búsqueda AJAX respeta los filtros

*Para cualquier* combinación de `q` y filtros, la respuesta de `buscar()` debe contener solo registros que cumplan ambos, y el HTML devuelto debe ser coherente con la tabla del `index()`.

**Validates: Requirements 2.3, 2.11, 4.1**

### Property 10: Coherencia de total, mostrados y truncado

*Para cualquier* búsqueda, `total` debe ser igual al número de coincidencias sin límite, `mostrados` debe ser `min(total, 20)` y `truncado` debe ser verdadero si y solo si `total > 20`.

**Validates: Requirements 2.7, 2.8, 3.10**

### Property 11: Tabla y tarjetas muestran los mismos registros

*Para cualquier* respuesta AJAX de un módulo con tarjetas, los identificadores de las filas de `<tbody>` y de las tarjetas deben coincidir, en el mismo orden.

**Validates: Requirements 2.11, 4.4**

### Property 12: Permisos del endpoint de búsqueda

*Para cualquier* usuario sin el permiso del módulo, una petición a `<modulo>/buscar` debe responder 403, igual que el listado.

**Validates: Requirements 3.12, 4.2**

### Property 13: Sin duplicados en filtros relacionales

*Para cualquier* filtro relacional (`trabajador_id`, `servicio_id`, `producto_id`, `metodo_pago`), el listado no debe repetir un registro aunque tenga varias filas relacionadas que coincidan.

**Validates: Requirements 3.8**

### Property 14: Fechas en zona horaria de la app

*Para cualquier* ejecución en un día determinado de `America/Lima`, los presets “hoy” y “este mes” deben incluir exactamente los registros de ese día/mes, sin desplazamiento por UTC ni por la hora del servidor.

**Validates: Requirements 3.14**

---

## Error Handling

### Validación

- Fechas inválidas: `ValidationException` → redirección con errores. En `buscar()` (AJAX) se devuelve 422 con el formato estándar de Laravel; el JS debe registrar el error en consola y mantener el listado anterior.
- Rangos invertidos: error de validación `gte:`/`after_or_equal:`.
- IDs no numéricos: se ignoran con `filled` + `integer()`; no lanzan excepción.

### Valores desconocidos

- Enums: `array_key_exists` → se ignora el filtro.
- Orden: mapa whitelist → default.
- FK inexistente: el `where` devuelve vacío; es aceptable, pero se recomienda validar `exists` cuando el filtro sea obligatorio.

### Errores de red o abortos

- `AbortController` cancela la petición anterior; el `catch` ignora `AbortError`.
- Si el servidor devuelve 500, el JS no debe borrar el listado actual; solo registra el error.
- Si `data.success` es falso, se mantiene el HTML previo.

### Datos sensibles

- Clientes/Usuarios: no registrar `q` con DNI/teléfono/email en logs.
- Auditoría: no exponer `datos_antes`/`datos_despues` en el listado; solo en el detalle.
- La URL puede contener `q`; es responsabilidad del usuario no compartir enlaces con datos personales. Se documenta en la vista de ayuda si aplica.

---

## Testing Strategy

### Tests de ejemplo (feature tests)

Cada módulo debe tener un archivo `tests/Feature/<Modulo>FiltrosTest.php` con:

1. Sin filtros muestra todos los registros.
2. Cada filtro por separado devuelve lo esperado.
3. La combinación de filtros devuelve la intersección.
4. Un valor de enum desconocido se ignora.
5. Un rango de fechas incluye los límites.
6. La paginación conserva los filtros.
7. El endpoint AJAX respeta los filtros y `q`.
8. El endpoint AJAX devuelve `total` real y `truncado` correcto.
9. El usuario sin permiso recibe 403.
10. El módulo con tarjetas devuelve `html_tarjetas`; el de consulta no.

### Tests de propiedades

- **PHP** (`tests/Feature/*PropertyTest.php`): combinación de filtros, enums desconocidos, límites de fecha, paginación, permisos, no duplicados.
- **JS** (`tests/js/<modulo>/*.property.test.js`): `construirUrlBusqueda` con `fast-check`, 100+ iteraciones.
- Etiqueta obligatoria: `// Feature: filtros-busqueda-listados, Property N: <descripción>`.

### Matriz de pruebas por ola

| Ola | Módulos | Archivos principales |
| ---: | --- | --- |
| 0 | Fundación | `tests/Feature/FiltrosListadoTest.php`, `tests/js/utils/buscador-listado.property.test.js` |
| 1 | Ventas, Lavados, Cambio, Caja | `tests/Feature/VentaFiltrosTest.php`, `LavadoFiltrosTest.php`, `CambioAceiteFiltrosTest.php`, `CajaHistorialFiltrosTest.php` |
| 2 | Compras, Kardex, Ajustes, Devoluciones, Productos | `CompraFiltrosTest.php`, `KardexFiltrosTest.php`, `AjusteFiltrosTest.php`, `DevolucionFiltrosTest.php`, `ProductoFiltrosTest.php` (extensión) |
| 3 | Clientes, Vehículos, Trabajadores, Proveedores, Servicios | `ClienteFiltrosTest.php`, `VehiculoFiltrosTest.php`, `TrabajadorFiltrosTest.php`, `ProveedorFiltrosTest.php`, `ServicioFiltrosTest.php` |
| 4 | Auditoría, Usuarios, Catálogos | `AuditoriaFiltrosTest.php`, `UserFiltrosTest.php`, `CatalogoFiltrosTest.php` |
| 5 | Cierre | Suite completa + Pint |

### Datos de prueba

- Usar factories existentes: `VentaFactory`, `LavadoFactory`, `CambioAceiteFactory`, `CompraFactory`, `ClienteFactory`, `ProveedorFactory`, `ServicioFactory`, `TipoVehiculoFactory`, `TrabajadorFactory`, `CajaFactory`, `ProductoFactory`, `UserFactory`.
- Crear manualmente los modelos sin factory: `Vehiculo` (placa string), `DevolucionVenta`, `AjusteInventario`, `MetodoPago`, `RegistroAuditoria`.
- Crear permisos con `Permission::firstOrCreate` y asignarlos con `givePermissionTo`.
- Usar `RefreshDatabase` y SQLite en memoria.
- No llamar APIs externas ni Cloudinary.

### Comandos

```bash
composer run test
npm run test
vendor/bin/pint
npm run build
```

---

## Performance and Indexes

### Índices recomendados

Verificar los existentes antes de crear; no duplicar índices.

| Tabla | Índices |
| --- | --- |
| `ventas` | `created_at`, `user_id`, `caja_id` |
| `detalle_ventas` | `producto_id` |
| `pagos` | `(metodo_pago_id, pagable_type)`, `(pagable_type, pagable_id)` |
| `lavados` | `fecha`, `(estado, fecha)`, `vehiculo_id`, `tipo_vehiculo_id`, `cliente_id`, `caja_id` |
| `cambio_aceites` | `fecha`, `(estado, fecha)`, `vehiculo_id`, `cliente_id`, `caja_id` |
| `compras` | `estado`, `fecha`, `proveedor_id`, `numero_documento` |
| `movimientos_kardex` | `fecha_movimiento`, `origen_id`, `producto_id`, `fuente` |
| `ajustes_inventario` | `tipo`, `created_at` |
| `devoluciones_venta` | `venta_id`, `tipo`, `created_at` |
| `cajas` | `estado`, `fecha_cierre`, `user_id` |
| `clientes` | `dni`, `created_at`, `telefono` |
| `vehiculos` | `cliente_id`, `marca` |
| `trabajadores` | `estado`, `dni` |
| `proveedores` | `estado`, `razon_social` |
| `servicios` | `activo`, `orden` |
| `users` | `activo`, `status`, `last_login_at` |
| `registros_auditoria` | `modulo`, `accion`, `usuario_id`, `fecha_movimiento` |

### Reglas

- `LIKE '%texto%'` no usa índice B-tree; es aceptable para los volúmenes actuales. Si el catálogo crece a decenas de miles, evaluar FULLTEXT/FTS5 o una columna normalizada.
- Los filtros por identificador (DNI, RUC, placa, correlativo) deben ser exactos o por prefijo cuando sea posible.
- No usar `whereDate()` sobre columnas `datetime` en listados grandes: usar el intervalo semiabierto de `rangoFechas()`.
- `count()` solo en `buscar()`, no en cada tecla.
- `limit(20)` en `buscar()`; no paginar la búsqueda.
- Eager loading obligatorio de las relaciones que la vista usa.
- Caja historial SHALL filtrar solo por columnas persistidas (`fecha_cierre`, `usuario_id`, `diferencia`, `monto_inicial`); el balance final se calcula al vuelo y no debe usarse como filtro.

---

## Accessibility and Dark Mode

- Cada control tiene `<label for>` o `aria-label`; los selects usan verbos (“Filtrar por estado”).
- El contador tiene `aria-live="polite"`.
- Los chips tienen `aria-label="Quitar filtro …"`.
- Las acciones de tarjeta miden al menos 44 px (`min-h-11`).
- Los inputs usan `input-main`, `border-main`, `bg-surface`, `text-primary`, `text-secondary`.
- No se usa negro puro; seguir `.kiro/guia-modo-oscuro.md`.
- En móvil, la barra de filtros usa `w-full` y se apila; en `sm` pasa a fila.
- El foco se conserva al actualizar la tabla; no se reemplaza el input durante la búsqueda.

---

## Rollout

| Ola | Contenido | Criterio de cierre |
| ---: | --- | --- |
| 0 | Helpers + partials + pruebas base | `composer run test`, `npm run test` y Pint en verde |
| 1 | Ventas, Lavados, Cambio, Caja | Búsqueda por placa/correlativo y filtros de fecha/método funcionando |
| 2 | Compras, Kardex, Ajustes, Devoluciones, Productos | Inventario y trazabilidad filtrables |
| 3 | Clientes, Vehículos, Trabajadores, Proveedores, Servicios | Maestros con búsqueda por identificador |
| 4 | Auditoría, Usuarios, Catálogos menores | Consistencia visual completa |
| 5 | Cierre | Documentación actualizada, suite completa, revisión de rendimiento |

Cada ola es independiente y puede desplegarse sin romper las anteriores. Las rutas nuevas se agregan dentro de los grupos de permisos existentes; no se requieren permisos nuevos.

---

## Out of Scope

Se mantiene lo definido en `requirements.md`:

- Reportes, Dashboard, Asistencia, IA, Sitio web, Cuenta pública, Tickets/detalles y Caja panel.
- Migraciones de esquema (`cliente_id` en ventas, `correlativo` en lavados/cambios).
- Exportación CSV/PDF de listados filtrados.
- Búsqueda de texto libre sobre JSON de auditoría.
