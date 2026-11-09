# Documento de Diseño Técnico — Trabajadores con asistencia en lavados y cambios de aceite

**Feature:** `asistencia-trabajadores-lavados-cambio-aceite`
**Estado:** implementado (2026-11-06)
**Dependencias:** módulo `asistencia`, módulos `lavados` y `cambio-aceite`

---

## 1. Visión general

La integración es una **capa de selección y validación** sobre los formularios
existentes. No cambia el esquema, no crea entidades nuevas y no altera los
pivotes ni los reportes.

La idea central es simple:

1. `AsistenciaService` expone quiénes asistieron hoy (trabajadores activos con
   marca en `asistencias`).
2. Los controladores de lavados y cambios de aceite usan esa lista para el
   selector de trabajadores.
3. Al editar/confirmar, se agregan las asignaciones ya existentes que no tengan
   asistencia hoy, para no perder datos.
4. El backend valida que todo id enviado sea asistente de hoy **o** una asignación
   conservada del mismo registro.

```
┌─────────────────────────────┐
│  asistencias (fecha,        │
│  trabajador_id, hora)       │
└─────────────┬───────────────┘
              │
              ▼
┌─────────────────────────────┐
│ AsistenciaService           │
│ trabajadoresAsistentes()    │
│ idsAsistentes()             │
└─────────────┬───────────────┘
              │
      ┌───────┴────────┐
      ▼                ▼
┌──────────────┐  ┌──────────────────────┐
│ Vistas       │  │ Regla de validación  │
│ create/edit/ │  │ TrabajadoresConAsis- │
│ confirmar    │  │ tencia               │
└──────┬───────┘  └──────────┬───────────┘
       │                     │
       ▼                     ▼
┌──────────────┐  ┌──────────────────────┐
│ Checkboxes   │  │ Controllers          │
│ trabajadores │  │ lavados / cambio     │
└──────────────┘  └──────────────────────┘
```

---

## 2. Decisiones de diseño

| # | Decisión | Alternativa descartada | Motivo |
|---|---|---|---|
| D1 | Día operativo = `now()->toDateString()` | Usar `request('fecha')` | La asistencia solo se edita hoy; la fecha del servicio es documental. |
| D2 | Conservar asignaciones existentes | Reemplazar por asistentes de hoy | Evita borrar personal histórico al editar. |
| D3 | Regla de validación a nivel de arreglo | Validar cada id por separado | Un solo error visible en `trabajadores_ids` y una sola consulta. |
| D4 | Componente Blade reutilizable | Copiar el bloque en 6 vistas | Consistencia y menos duplicación. |
| D5 | Módulo JS compartido | Mantener scripts inline | Cumple AGENTS.md (sin `<script>` de comportamiento en Blade). |
| D6 | Sin rutas AJAX | Refrescar por fecha | No hace falta si el día operativo es hoy. |
| D7 | Sin migraciones | Guardar “asistió” en el pivote | La asistencia ya existe y es la fuente única. |

### ¿Por qué no usar la fecha del formulario?

El formulario de lavado/cambio tiene un campo `fecha` que puede ser hoy, una
fecha pasada o futura. La asistencia, en cambio, solo se puede **modificar hoy**
(`AsistenciaController::marcar` usa `date_equals:today`). Si el selector usara la
fecha del formulario:

- Un lavado con fecha futura nunca tendría asistentes.
- Un lavado con fecha pasada dependería de marcas que ya no se pueden corregir.
- El formulario podría quedar inutilizable por un cambio de fecha.

Por eso el selector usa el **día operativo real**. La fecha del servicio sigue
guardándose tal cual para reportes y comprobantes.

---

## 3. Cambios por archivo

### 3.1 `app/Models/Trabajador.php`

Agregar la relación:

```php
use Illuminate\Database\Eloquent\Relations\HasMany;

public function asistencias(): HasMany
{
    return $this->hasMany(Asistencia::class);
}
```

No se toca `$fillable`, `$casts` ni las relaciones de lavados/cambios.

### 3.2 `app/Services/AsistenciaService.php`

Agregar dos métodos sin modificar los existentes:

```php
/**
 * Trabajadores activos con marca de asistencia para la fecha indicada.
 * Orden: hora_entrada ASC, nombre ASC, id ASC.
 */
public function trabajadoresAsistentes(?string $fecha = null): Collection
{
    $fecha ??= now()->toDateString();

    return Trabajador::query()
        ->select('trabajadores.*')
        ->join('asistencias', 'asistencias.trabajador_id', '=', 'trabajadores.id')
        ->where('trabajadores.estado', true)
        ->where('asistencias.fecha', $fecha)
        ->orderBy('asistencias.hora_entrada')
        ->orderBy('trabajadores.nombre')
        ->orderBy('trabajadores.id')
        ->get();
}

/**
 * IDs de los trabajadores activos con marca para la fecha indicada.
 * Se usa en la regla de validación para resolver todo con una consulta.
 */
public function idsAsistentes(?string $fecha = null): array
{
    return $this->trabajadoresAsistentes($fecha)
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->all();
}
```

Notas:

- `where('asistencias.fecha', $fecha)` funciona igual en SQLite y MySQL porque
  `fecha` es una columna `date` y se compara con `Y-m-d`.
- El `join` garantiza una sola fila por trabajador gracias al `unique` de
  `asistencias`; si en el futuro se relaja, habría que añadir `distinct`.
- `trabajadoresActivos()`, `resumenDeFecha()`, `estadoPorMes()` y
  `sincronizarMarca()` quedan intactos.
- No se cachea entre requests para evitar datos obsoletos en un formulario
  abierto.

**Alternativa equivalente** si se prefiere no usar `join`:

```php
return Trabajador::where('estado', true)
    ->whereHas('asistencias', fn ($q) => $q->where('fecha', $fecha))
    ->with(['asistencias' => fn ($q) => $q->where('fecha', $fecha)])
    ->get()
    ->sortBy(fn ($t) => [
        $t->asistencias->first()?->hora_entrada,
        $t->nombre_completo,
        $t->id,
    ])
    ->values();
```

Se prefiere el `join` por ordenamiento en base de datos y menor carga en PHP.

### 3.3 `app/Rules/TrabajadoresConAsistencia.php` (nuevo)

Regla a nivel de arreglo. Se elige un `Rule` propio en lugar de un closure para
poder probarla y reutilizarla en los siete endpoints.

```php
<?php

namespace App\Rules;

use App\Services\AsistenciaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TrabajadoresConAsistencia implements ValidationRule
{
    /**
     * @param array<int, int|string> $idsConservados IDs ya asignados al registro
     *        que se edita/confirma. Solo se permiten en endpoints de actualización.
     */
    public function __construct(
        private array $idsConservados = [],
        private ?string $fecha = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $asistentes = app(AsistenciaService::class)->idsAsistentes($this->fecha);

        $permitidos = array_unique(array_map('intval', [
            ...$asistentes,
            ...$this->idsConservados,
        ]));

        $enviados = array_map('intval', (array) $value);

        if (array_diff($enviados, $permitidos) !== []) {
            $fail('Solo puedes asignar trabajadores con asistencia registrada hoy. Actualiza la asistencia o recarga el formulario.');
        }
    }
}
```

Detalles:

- No valida “existe”; eso lo sigue haciendo `exists:trabajadores,id`.
- No valida “activo” por separado: `idsAsistentes()` ya filtra `estado = true`.
- Los ids conservados se aceptan aunque el trabajador esté inactivo.
- Si el arreglo trae ids repetidos, no falla; `sync()` los deduplica.
- Si el arreglo viene vacío, `required|min:1` ya falla antes; la regla no cambia
  ese mensaje.

### 3.4 Controladores

Se inyecta `AsistenciaService` donde falte. `LavadoController` y
`CambioAceiteController` ya tienen constructor; se agrega el parámetro.

#### 3.4.1 Datos para el formulario

Helper privado en cada controlador (o trait compartido si se prefiere):

```php
/**
 * @return array{0: Collection, 1: Collection}
 *         [asistentes de hoy, asignados sin asistencia]
 */
private function trabajadoresParaFormulario(?Collection $asignados = null): array
{
    $asistentes = $this->asistenciaService->trabajadoresAsistentes();

    $sinAsistencia = collect($asignados ?? [])
        ->reject(fn ($t) => $asistentes->contains('id', $t->id))
        ->values();

    return [$asistentes, $sinAsistencia];
}
```

Uso:

- `create`: `[$trabajadores, $sinAsistencia] = $this->trabajadoresParaFormulario();`
- `edit` / `confirmar`:
  `[$trabajadores, $sinAsistencia] = $this->trabajadoresParaFormulario($modelo->trabajadores);`

Se pasa `$sinAsistencia` a la vista con el nombre
`$trabajadoresSinAsistencia` para que el componente sea explícito.

#### 3.4.2 Matriz de endpoints

| Endpoint | Método | Ids conservados | Lista del formulario |
|---|---|---|---|
| `lavados.store` | POST | `[]` | asistentes |
| `lavados.update` | PUT | pivote actual | asistentes + conservados |
| `lavados.procesarConfirmacion` | POST | pivote actual | asistentes + conservados |
| `cambio-aceite.store` | POST | `[]` | asistentes |
| `cambio-aceite.update` | PUT | pivote actual | asistentes + conservados |
| `cambio-aceite.procesarConfirmacion` | POST | pivote actual | asistentes + conservados |
| `cambio-aceite.actualizarTicket` | PUT | pivote actual | asistentes + conservados |

#### 3.4.3 Regla de validación

Antes de `$request->validate(...)`, obtener los conservados:

```php
$conservados = $modelo->trabajadores()->pluck('trabajadores.id')->all();
```

Y en las reglas:

```php
'trabajadores_ids' => [
    'required',
    'array',
    'min:1',
    new TrabajadoresConAsistencia($conservados),
],
'trabajadores_ids.*' => ['integer', 'exists:trabajadores,id'],
```

Para `store`, `$conservados = []`.

**Orden de las reglas:** Laravel evalúa `required`, `array`, `min:1` y luego la
regla personalizada. Si `trabajadores_ids` no es arreglo, la regla personalizada
recibe el valor y lo castea; no debe romper. Para mayor seguridad, la regla puede
retornar temprano si `! is_array($value)`.

**Orden en `procesarConfirmacion`:** se mantiene la guarda de caja primero. Si no
hay caja, se responde `error_caja` como hoy; si hay caja, se valida asistencia.

#### 3.4.4 `store` vs actualización

- En `store` no hay registro previo, por lo que no se pasa ningún id conservado.
- En `update`, `procesarConfirmacion` y `actualizarTicket` se pasa el pivote
  actual. Esto permite reenviar el formulario sin perder asignaciones.
- El `sync($request->trabajadores_ids)` posterior no cambia.

#### 3.4.5 `LavadoController` — métodos concretos

| Método | Cambio |
|---|---|
| `create()` | Reemplaza `Trabajador::where(...)` por `trabajadoresParaFormulario()`. |
| `edit()` | Carga `trabajadores` y llama `trabajadoresParaFormulario($lavado->trabajadores)`. |
| `confirmar()` | Igual que `edit`. |
| `store()` | Regla con `$conservados = []`. |
| `update()` | Regla con pivote actual. |
| `procesarConfirmacion()` | Regla con pivote actual. |

#### 3.4.6 `CambioAceiteController` — métodos concretos

| Método | Cambio |
|---|---|
| `create()` | Reemplaza `Trabajador::where(...)` por `trabajadoresParaFormulario()`. |
| `edit()` | Carga `trabajadores`; calcula `$trabajadoresAsignados` y `$trabajadoresSinAsistencia`. |
| `confirmar()` | Igual que `edit`. |
| `store()` | Regla con `$conservados = []`. |
| `update()` | Regla con pivote actual. |
| `procesarConfirmacion()` | Regla con pivote actual. |
| `actualizarTicket()` | Regla con pivote actual. |

`$trabajadoresAsignados` se mantiene para la vista (ids seleccionables), pero
ahora se calcula a partir de asistentes + conservados.

### 3.5 Vistas

#### 3.5.1 Componente `resources/views/components/selector-trabajadores.blade.php`

Componente anónimo reutilizable. Props:

- `trabajadores` (`Collection`): asistentes.
- `sinAsistencia` (`Collection`, default `collect()`): conservados.
- `seleccionados` (`array`, default `[]`): ids marcados (`old()` + pivote).
- `formId` (string, opcional): para el JS, si se necesita.

Responsabilidades:

1. Renderizar la etiqueta “Trabajadores * (al menos 1)”.
2. Renderizar `@error('trabajadores_ids')`.
3. Renderizar el grid de checkboxes con:
   - `name="trabajadores_ids[]"`.
   - `data-validate-group="trabajadores"` y `data-validate-min="1"`.
   - Clases `trabajador-checkbox` / `trabajador-option`.
4. Separar visualmente:
   - Asistentes de hoy.
   - “Asignados previamente” (solo si `$sinAsistencia` no está vacía), con
     etiquetas “Sin asistencia hoy” e “Inactivo” cuando corresponda.
5. Estado vacío:
   - Si ambos collections están vacías, mostrar el mensaje y el enlace a
     `/asistencia` bajo `@can('acceso-asistencia')`.
   - Si hay conservados pero no asistentes, mostrar un aviso:
     “Hoy no hay asistencia registrada. Solo se muestran los trabajadores ya asignados.”
6. Mantener el bloque de error de al menos 1 (`#error-trabajadores`).

Esquema orientativo:

```blade
@props([
    'trabajadores' => collect(),
    'sinAsistencia' => collect(),
    'seleccionados' => [],
])

<div class="mb-5">
    <label class="label-main mb-2">
        Trabajadores <span class="text-red-500">*</span>
        <span class="text-xs font-normal text-secondary">(al menos 1)</span>
    </label>

    @error('trabajadores_ids')
        <p class="mb-2 text-xs text-red-600">{{ $message }}</p>
    @enderror

    @if($trabajadores->isEmpty() && $sinAsistencia->isEmpty())
        <div class="rounded-lg border border-main bg-surface px-4 py-3 text-sm text-secondary">
            No hay trabajadores con asistencia registrada hoy.
            @can('acceso-asistencia')
                <a href="{{ route('asistencia.index') }}" class="text-blue-600 hover:underline">
                    Registrar asistencia
                </a>
            @endcan
        </div>
    @else
        {{-- Grid de asistentes --}}
        {{-- Grid de conservados, si existen --}}
        <p id="error-trabajadores" class="hidden mt-1 text-xs text-red-600">
            Debe seleccionar al menos un trabajador.
        </p>
    @endif
</div>
```

> El componente final debe respetar las clases semánticas de dark mode y no
> duplicar el `id="error-trabajadores"` más de una vez por vista.

#### 3.5.2 Uso en las seis vistas

En cada vista se calcula:

```blade
@php
    $seleccionados = old(
        'trabajadores_ids',
        isset($lavado) ? $lavado->trabajadores->pluck('id')->all() : []
    );
@endphp

<x-selector-trabajadores
    :trabajadores="$trabajadores"
    :sin-asistencia="$trabajadoresSinAsistencia"
    :seleccionados="$seleccionados"
/>
```

Para `create`, `$seleccionados` es `old('trabajadores_ids', [])` y
`$trabajadoresSinAsistencia` es `collect()`.

Vistas a modificar:

- `resources/views/lavados/create.blade.php`
- `resources/views/lavados/edit.blade.php`
- `resources/views/lavados/confirmar.blade.php`
- `resources/views/cambio-aceite/create.blade.php`
- `resources/views/cambio-aceite/edit.blade.php`
- `resources/views/cambio-aceite/confirmar.blade.php`

No se tocan `show`, `ticket`, `index`, `pendientes` ni `confirmados`.

### 3.6 JavaScript

#### 3.6.1 `resources/js/utils/trabajadores-selector.js` (nuevo)

Funciones:

```js
/**
 * Clasifica las opciones del selector.
 * @param {Array<{id:number,nombre:string,hora_entrada?:string}>} asistentes
 * @param {Array<{id:number,nombre:string,estado?:boolean}>} conservados
 * @returns {{asistentes:Array, conservados:Array, ids:Set<number>}}
 */
export function clasificarTrabajadores(asistentes, conservados) {
    const ids = new Set(asistentes.map((t) => Number(t.id)));
    const conservadosUnicos = conservados
        .filter((t) => !ids.has(Number(t.id)))
        .filter((t, i, arr) => arr.findIndex((x) => Number(x.id) === Number(t.id)) === i);

    return { asistentes, conservados: conservadosUnicos, ids };
}

/**
 * Inicializa el comportamiento del selector:
 * - alterna las clases visuales al marcar/desmarcar;
 * - valida que haya al menos un trabajador al enviar.
 */
export function initTrabajadoresSelector(formId) { /* ... */ }
```

`initTrabajadoresSelector` se importa desde:

- `resources/js/lavados/create.js`
- `resources/js/lavados/edit.js`
- `resources/js/lavados/confirmar.js`
- `resources/js/cambio-aceite/create.js`
- `resources/js/cambio-aceite/edit.js`
- `resources/js/cambio-aceite/confirmar.js`

No se agrega una entrada nueva a `vite.config.js` porque el módulo se importa
desde entrypoints ya registrados.

#### 3.6.2 Eliminación de scripts inline

Los bloques `<script>` de comportamiento en:

- `resources/views/lavados/edit.blade.php`
- `resources/views/lavados/confirmar.blade.php`
- `resources/views/cambio-aceite/edit.blade.php`
- `resources/views/cambio-aceite/confirmar.blade.php`

se mueven a sus módulos JS. Solo queda el `<script>` de inicialización de datos
permitido por AGENTS.md (`window.* = @json(...)`), antes de `@vite`.

Además, `window.submitActualizar` debe validar el formulario antes de
`form.submit()`; se recomienda usar `form.requestSubmit()` para que se disparen
los listeners de `submit`, o llamar explícitamente a `Validation.validate(form)`.

#### 3.6.3 Validación de cliente

- Los checkboxes llevan `data-validate-group="trabajadores"` y
  `data-validate-min="1"`.
- `Validation.validate(form)` bloquea el envío si no hay ninguno marcado.
- La validación de asistencia **no** se duplica en el cliente: el servidor es la
  fuente de verdad.
- Si el backend devuelve un error de `trabajadores_ids`, la vista lo muestra en el
  bloque existente.

### 3.7 Seeders y factories

#### 3.7.1 `database/factories/AsistenciaFactory.php` (nuevo)

```php
public function definition(): array
{
    return [
        'trabajador_id' => Trabajador::factory(),
        'fecha' => now()->toDateString(),
        'hora_entrada' => '08:00',
    ];
}
```

El modelo `Asistencia` ya usa `HasFactory`; solo falta la factory.

#### 3.7.2 `database/seeders/AsistenciaSeeder.php` (nuevo)

```php
public function run(): void
{
    $fecha = now()->toDateString();

    Trabajador::where('estado', true)->each(function (Trabajador $trabajador) use ($fecha) {
        Asistencia::updateOrCreate(
            ['fecha' => $fecha, 'trabajador_id' => $trabajador->id],
            ['hora_entrada' => '08:00']
        );
    });
}
```

- Idempotente: `updateOrCreate` por la clave única.
- Se registra en `DatabaseSeeder` después de `TrabajadorSeeder`.
- No se marca a los inactivos.
- No se hardcodea una fecha; usa `now()`.

#### 3.7.3 Seeders existentes

`LavadoSeeder`, `LavadoTrabajadorSeeder`, `CambioAceiteSeeder` y
`CambioProductoSeeder` no necesitan cambios: crean registros directamente, sin
pasar por la validación del controlador. Si se quiere coherencia de demo, el
`AsistenciaSeeder` deja a todos los activos marcados hoy.

### 3.8 Tests existentes que deben actualizarse

Todos los tests que envían `trabajadores_ids` a los controladores deben marcar la
asistencia de hoy para el trabajador usado. La forma recomendada es usar
`Asistencia::factory()->create(['trabajador_id' => $trabajador->id])` en el
`setUp` o justo antes del POST.

Archivos detectados:

- `tests/Feature/Lavado/StoreTest.php`
- `tests/Feature/LavadoCloudinaryTest.php`
- `tests/Feature/CambioAceite/StoreTest.php`
- `tests/Feature/CambioAceite/ConfirmarTest.php`
- `tests/Feature/CambioAceite/ActualizarTicketTest.php`
- `tests/Feature/CambioAceite/ReglaStockTest.php`
- `tests/Feature/CambioAceite/ErroresVisiblesTest.php`
- `tests/Feature/CambioAceite/ReportTest.php`
- `tests/Feature/CambioAceiteCloudinaryTest.php`
- `tests/Feature/CoherenciaTotalesTest.php`
- `tests/Feature/KardexTest.php`
- `tests/Feature/ProductoConsumoInternoNoVendibleTest.php`
- `tests/Feature/OrdenAtencion/OrdenAtencionTest.php`

No requieren cambios los tests que solo crean registros con factories y hacen
`attach` directo (`ReporteLavadosTest`, `ReporteCambioAceiteTest`,
`ReporteOperativoTest`, `ReporteVehiculoTest`, etc.), salvo que además llamen a
un endpoint de escritura.

**Estrategia para no repetir código:** crear un trait de test
`tests/Concerns/RegistraAsistencia.php`:

```php
trait RegistraAsistencia
{
    protected function marcarAsistenciaHoy(Trabajador ...$trabajadores): void
    {
        foreach ($trabajadores as $trabajador) {
            Asistencia::factory()->create([
                'trabajador_id' => $trabajador->id,
                'fecha' => now()->toDateString(),
            ]);
        }
    }
}
```

Y usarlo en los `setUp` afectados.

### 3.9 Tests nuevos

#### 3.9.1 `tests/Feature/Asistencia/TrabajadoresAsistentesTest.php`

- Devuelve solo activos con marca de hoy.
- Excluye inactivos aunque tengan marca.
- Excluye marcas de otra fecha.
- Ordena por hora y nombre.
- Devuelve colección vacía si no hay marcas.
- Acepta fecha explícita.

#### 3.9.2 `tests/Feature/IntegracionAsistenciaOperacionesTest.php`

Cubre lavados y cambios de aceite:

- `GET create` lista solo asistentes.
- `GET create` no lista no asistentes ni inactivos.
- Estado vacío sin asistencias.
- `POST store` acepta un asistente.
- `POST store` rechaza un no asistente con error en `trabajadores_ids`.
- `POST store` rechaza un id inactivo.
- `PUT update` conserva un asignado sin asistencia.
- `PUT update` rechaza un no asistente nuevo.
- `PUT update` permite quitar un conservado.
- `GET edit/confirmar` muestra al conservado con la etiqueta.
- `POST procesarConfirmacion` conserva y valida igual.
- `PUT actualizarTicket` conserva y valida igual.
- No se crea/modifica el registro cuando la validación falla.

#### 3.9.3 Property tests PHP

`tests/Feature/Asistencia/AsistenciaOperacionesPropertyTest.php`:

- **Property 1:** 100 iteraciones con trabajadores activos/inactivos y
  subconjuntos aleatorios de marcas; el servicio devuelve exactamente el
  subconjunto activo marcado.
- **Property 2:** 100 iteraciones con ids no asistentes; la regla
  `TrabajadoresConAsistencia` falla y un POST a `lavados.store` /
  `cambio-aceite.store` no persiste.
- **Property 3:** 100 iteraciones con registros existentes y conjuntos de
  conservados; `update` con los mismos ids conserva el pivote.
- **Property 4:** 100 iteraciones con marcas en fechas aleatorias distintas de
  hoy; nunca habilitan al trabajador.
- **Property 5:** simular cambio de día con `Carbon::setTestNow()`; un envío con
  ids de ayer falla.
- **Property 6:** 100 iteraciones con trabajadores inactivos; nunca aparecen como
  opción nueva y solo se aceptan si están conservados.

Cada test debe etiquetarse:

```php
// Feature: asistencia-trabajadores-lavados-cambio-aceite, Property N: descripción
```

#### 3.9.4 Property test JS

`tests/js/trabajadores-selector.property.test.js` con `fast-check`:

- **Property 7:** para cualquier par de listas, `clasificarTrabajadores` no
  duplica ids, no pierde asistentes y clasifica como conservado solo lo que no es
  asistente.

Se ejecuta con `npm run test`.

---

## 4. Flujos

### 4.1 Carga del formulario

```mermaid
sequenceDiagram
    participant U as Usuario
    participant R as routes/web.php
    participant C as Controller
    participant S as AsistenciaService
    participant V as Vista Blade

    U->>R: GET /lavados/create (o edit/confirmar)
    R->>C: create/edit/confirmar
    C->>S: trabajadoresAsistentes(hoy)
    S-->>C: activos con marca de hoy
    C->>C: separar conservados (solo edit/confirmar)
    C->>V: $trabajadores + $trabajadoresSinAsistencia
    V-->>U: selector filtrado
```

### 4.2 Envío del formulario

```mermaid
sequenceDiagram
    participant U as Usuario
    participant C as Controller
    participant V as Validator
    participant S as AsistenciaService
    participant DB as Base de datos

    U->>C: POST/PUT con trabajadores_ids[]
    C->>V: validate(..., new TrabajadoresConAsistencia($conservados))
    V->>S: idsAsistentes(hoy)
    S-->>V: ids permitidos
    alt algún id no permitido
        V-->>C: error trabajadores_ids
        C-->>U: redirect + error visible (sin escribir)
    else todos permitidos
        C->>DB: transacción + sync(pivote)
        DB-->>C: ok
        C-->>U: redirect con éxito
    end
```

### 4.3 Edición con asignaciones sin asistencia

1. El controlador carga el pivote actual.
2. Calcula asistentes de hoy.
3. `$trabajadoresSinAsistencia` = pivote − asistentes.
4. La vista muestra ambos grupos; los conservados van marcados.
5. El usuario puede dejarlos marcados (se conservan) o desmarcarlos (se quitan).
6. El backend acepta los conservados solo porque vienen del pivote del mismo
   registro.

---

## 5. Manejo de errores y casos borde

| Caso | Comportamiento |
|---|---|
| No hay asistencias hoy | Selector vacío con mensaje y enlace a `/asistencia` si hay permiso. `create` no se puede enviar. |
| `edit`/`confirmar` sin asistencias pero con pivote | Se muestran los conservados; se puede guardar con ellos. |
| Id no asistente enviado manualmente | 422/redirect con error en `trabajadores_ids`; no se escribe. |
| Id inactivo nuevo | Rechazado por la regla (no está en `idsAsistentes`). |
| Id inactivo conservado | Aceptado solo si está en el pivote del registro. |
| Id de otra fecha | Rechazado; solo cuenta hoy. |
| Cambio de día con formulario abierto | La validación usa el nuevo hoy; error visible y recarga. |
| Fecha del servicio pasada/futura | No afecta el selector; la fecha se guarda igual. |
| Usuario sin `acceso-asistencia` | Ve el mensaje sin enlace al panel. |
| Sin caja en `procesarConfirmacion` | Se mantiene el flujo `error_caja` antes de validar asistencia. |
| Ids repetidos | `sync()` los deduplica; no se crean filas duplicadas. |
| Registro histórico con trabajador inactivo | Se muestra como “Inactivo” y se puede conservar o quitar. |
| Falla de red/DB | Se mantiene el `try/catch` actual con `report($e)` y mensaje genérico. |

---

## 6. Compatibilidad y regresiones

- **Sin migraciones.** No se toca `asistencias`, `lavado_trabajadores` ni
  `cambio_aceite_trabajadores`.
- **Sin cambios en reportes.** `ReportePersonalService` sigue leyendo
  `asistencias` como antes.
- **Sin cambios en `show`/`ticket`.** Siguen mostrando el pivote completo.
- **Sin cambios en caja.** La guarda de caja se mantiene.
- **Sin cambios en permisos.** Los formularios siguen bajo `acceso-ventas`.
- **Sin cambios en la regla de asistencia.** Solo hoy es editable.
- **Sin `data:clean`.** No hay datos que normalizar.
- **Auditoría.** No se agregan modelos auditables; los cambios de pivote ya se
  registran como parte del modelo correspondiente.

### Riesgo principal

El riesgo es que los tests existentes que envían `trabajadores_ids` empiecen a
fallar por no tener asistencia. Se mitiga actualizando los fixtures listados en
la sección 3.8 y ejecutando primero los subconjuntos de lavados/cambios.

### Riesgo secundario

Un usuario con `acceso-ventas` pero sin `acceso-asistencia` no puede resolver el
estado vacío por sí mismo. Es intencional: el marcado de asistencia es una
responsabilidad administrativa. El mensaje debe ser claro.

---

## 7. Orden de implementación sugerido

1. **Backend base:** relación `Trabajador::asistencias`, métodos del servicio,
   factory y tests del servicio.
2. **Regla de validación:** `TrabajadoresConAsistencia` + tests unitarios/property.
3. **Controladores:** inyección del servicio, reglas en los siete endpoints y
   datos para las vistas.
4. **Vistas:** componente `selector-trabajadores` y reemplazo en las seis vistas.
5. **JS:** `trabajadores-selector.js`, migración de scripts inline y tests JS.
6. **Tests de integración:** nuevos tests de lavados/cambios y actualización de
   fixtures existentes.
7. **Seeder/factory de asistencia:** `AsistenciaFactory`, `AsistenciaSeeder` y
   `DatabaseSeeder`.
8. **Verificación:** `composer run test`, `npm run test`, `npm run build`,
   `vendor/bin/pint --test`.

---

## 8. Verificación esperada

- `composer run test` — suite PHPUnit completa o, como mínimo, los subconjuntos:
  `Asistencia`, `Lavado`, `CambioAceite`, `OrdenAtencion`, `Kardex`,
  `CoherenciaTotales`, `ProductoConsumoInternoNoVendible`, `Reportes`.
- `npm run test` — property tests JS si se añade `clasificarTrabajadores`.
- `npm run build` — si se tocan módulos JS o vistas.
- `vendor/bin/pint --test` — en los archivos PHP tocados.
- `php artisan migrate:fresh --seed` — verificar que el demo deja asistencia de
  hoy y que los formularios funcionan.
- Prueba manual:
  1. Abrir `/asistencia`, marcar solo a 2 de 5 trabajadores.
  2. Abrir `/lavados/create` y `/cambio-aceite/create`: solo aparecen esos 2.
  3. Enviar un id no marcado con DevTools: debe fallar.
  4. Editar un lavado antiguo con trabajadores no marcados: deben aparecer como
     conservados y poder guardarse.
  5. Desmarcar la asistencia de hoy y verificar el estado vacío.

---

## 9. Decisiones abiertas para el negocio

1. **Día operativo:** se adopta “hoy”. Si el negocio necesita registrar
   operaciones con la asistencia de la fecha del servicio, habría que añadir un
   endpoint AJAX y permitir consultar asistencias pasadas (hoy son de solo
   lectura, lo que ya permitiría listarlas). No se implementa en este plan.
2. **Hora de entrada visible:** el componente puede mostrar `hora_entrada` como
   dato informativo. Es opcional y no cambia la regla.
3. **Trabajadores inactivos conservados:** se conservan para no perder historial.
   Si el negocio prefiere ocultarlos y quitarlos automáticamente, sería un cambio
   de alcance.
4. **Mensaje de estado vacío:** se propone un enlace directo al panel de
   asistencia. Si se prefiere solo texto, se ajusta sin impacto técnico.
