# Documento de Diseño Técnico — `verificacion-placa-tickets`

- **Estado:** implementada (2026-11-07).
- **Fecha:** 2026-11-07.
- **Alcance:** `lavados/create` y `cambio-aceite/create` (solo creación).
- **Sin cambios de esquema.**

---

## 1. Visión general

La feature tiene dos mitades complementarias:

1. **Gate de verificación (frontend):** el formulario de creación arranca bloqueado; el operador debe escribir la placa y pulsar «Buscar cliente». Los campos se habilitan cuando la verificación termina (encontrado o no encontrado). Si el vehículo existe, sus datos se muestran canónicos y en solo lectura.
2. **Protección de servidor (backend):** los dos `store` consultan la placa antes de tocar clientes/vehículos. Si ya existe, usan al dueño actual y **no** crean un cliente nuevo ni reasignan el vehículo. Si los datos no coinciden, rechazan con un error de validación.

El gate solo no es suficiente: con el código actual, un cliente **sin DNI** se duplica incluso aunque el operador haya verificado y el nombre esté en solo lectura, porque `obtenerCliente()` no deduplica por nombre. Por eso el backend es parte obligatoria de la solución.

### Evidencia del defecto (reproducida con transacción + rollback)

| Caso | Antes | Después del `store` actual |
|---|---|---|
| A. Placa existente + nombre distinto + sin DNI | Vehículo de `cliente 23` | `cliente 24` creado, vehículo movido a `24` |
| B. Placa existente + DNI existente + nombre distinto | `cliente 25` = "TITULAR REAL" | `cliente 25` = "NOMBRE ERRONEO" |
| C. Placa existente + ticket sin datos | Vehículo de `cliente 26` | `cliente 27` vacío creado, vehículo movido a `27` |

### Decisión

Se implementa **A+B**: gate visual + solo lectura + guardia de servidor en los dos `store`. El cambio de dueño desde creación queda **prohibido por diseño**; se hace desde Clientes/Vehículos.

---

## 2. Alcance

### Incluido

- `resources/views/lavados/create.blade.php`
- `resources/views/cambio-aceite/create.blade.php`
- `resources/js/lavados/create.js`
- `resources/js/cambio-aceite/create.js`
- `resources/js/buscador-placa.js` (callback opcional)
- Nuevo `resources/js/utils/verificacion-placa.js`
- `app/Services/ClienteVehiculoService.php` (métodos nuevos)
- `app/Http/Controllers/LavadoController.php` (`store` únicamente)
- `app/Http/Controllers/CambioAceiteController.php` (`store` únicamente)
- Tests Feature de ambos `store`
- Documentación

### Excluido

- `lavados/edit`, `lavados/confirmar`, `LavadoController::update`, `LavadoController::procesarConfirmacion`.
- `cambio-aceite/edit`, `cambio-aceite/confirmar`, `CambioAceiteController::update`, `procesarConfirmacion`, `actualizarTicket`.
- Cambios de esquema, migraciones, seeders o normalización masiva.
- Deduplicación global de clientes.
- Búsqueda automática por DNI o reemplazo del botón «Buscar cliente».

---

## 3. Arquitectura

```
┌─────────────────────────────────────────────────────────────┐
│ Vista create (lavados / cambio-aceite)                      │
│  placa + botones  →  #aviso-verificacion                    │
│  <fieldset id="campos-ticket" disabled> … submit </fieldset>│
└───────────────────────────┬─────────────────────────────────┘
                            │ initBuscadorPlaca({ onVerificacion })
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ resources/js/buscador-placa.js                              │
│  found      → onVerificacion('encontrada', cliente)         │
│  not found  → onVerificacion('noEncontrada')                │
│  input      → onVerificacion('pendiente')                   │
│  fetch err  → onVerificacion('error')                       │
└───────────────────────────┬─────────────────────────────────┘
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ resources/js/utils/verificacion-placa.js                    │
│  - habilita/deshabilita #campos-ticket                      │
│  - pinta nombre/DNI/teléfono canónicos                      │
│  - aplica readOnly (salvo cliente fantasma)                 │
│  - limpia datos al cambiar de placa                         │
│  - bloquea submit si no hay verificación vigente            │
└───────────────────────────┬─────────────────────────────────┘
                            │ POST store
                            ▼
┌─────────────────────────────────────────────────────────────┐
│ ClienteVehiculoService::duenoVerificado($request)           │
│  - placa no existe            → null (flujo de alta)        │
│  - existe y datos coinciden   → Cliente dueño actual        │
│  - existe y datos NO coinciden→ ValidationException         │
└───────────────────────────┬─────────────────────────────────┘
                            ▼
│ store: $cliente = $dueno ?? obtenerCliente($request)        │
│        $vehiculo = obtenerVehiculo($placa, $cliente->id)    │
```

---

## 4. Flujo y máquina de estados (frontend)

| Evento | `#campos-ticket` | `nombre`/`dni`/`telefono` | Aviso |
|---|---|---|---|
| Carga inicial | `disabled` | `old()` intactos | visible |
| Placa válida, sin buscar | `disabled` | — | visible |
| Buscar → encontrado, dueño con nombre o DNI | habilitado | canónicos + `readOnly` | oculto |
| Buscar → encontrado, cliente fantasma | habilitado | editables + nota | nota fantasma |
| Buscar → no encontrado | habilitado | editables | oculto |
| Buscar → error de red/servidor | `disabled` | intactos | visible (reintento) |
| Placa editada tras verificar | `disabled` | limpiados | visible |
| Submit sin verificación | — | — | `preventDefault()` y foco en placa |

Reglas:

- No se notifica `pendiente` en la carga inicial para no borrar `old()` antes de la reverificación automática.
- Si la placa llega con `old('placa')` válida, `autoVerificar` dispara la búsqueda al cargar y desbloquea el formulario sin otro clic. La respuesta se descarta si la placa cambió mientras estaba en vuelo.
- La notificación `pendiente` solo se dispara con el evento `input` de la placa.
- Los datos canónicos se asignan con `asignarCanonico`: si el cliente verificado no tiene nombre/DNI/teléfono (fantasma), se conserva lo que el usuario haya escrito, incluido `old()` tras un error de validación.
- «Continuar registro» se oculta en creación (sigue en el DOM porque `initBuscadorPlaca` lo exige en su guard).
- La API de placa sigue siendo informativa y **no** desbloquea el formulario.

---

## 5. Backend

### 5.1 `ClienteVehiculoService`

Se inyecta `App\Services\DataNormalizer` en el constructor. Se agregan tres métodos; **ninguno cambia el comportamiento de los métodos existentes**.

#### `duenoVerificado(Request $request): ?Cliente`

```php
$placa = Vehiculo::normalizarPlaca($request->input('placa'));
$vehiculo = Vehiculo::with('cliente')->where('placa', $placa)->first();

if (! $vehiculo || ! $vehiculo->cliente) {
    return null; // alta normal
}

$dueno = $vehiculo->cliente;

if (! $this->coincideConDueno($request, $dueno)) {
    throw ValidationException::withMessages([
        'placa' => 'La placa ya está registrada a nombre de '
            .$dueno->nombre_completo
            .'. Verifique el cliente o cambie el dueño desde el módulo de vehículos.',
    ]);
}

return $dueno;
```

#### `coincideConDueno(Request $request, Cliente $dueno): bool`

```php
$dniEnviado = $this->dataNormalizer->normalizarDni($request->input('dni'));
$dniDueno   = $this->dataNormalizer->normalizarDni($dueno->dni);

if ($dniDueno !== null) {
    return $dniEnviado === $dniDueno;
}

$nombreEnviado = $this->dataNormalizer->normalizarNombre($request->input('nombre'));
$nombreDueno   = $this->dataNormalizer->normalizarNombre($dueno->nombre);

if ($nombreDueno !== null) {
    return $nombreEnviado !== null
        && mb_strtolower($nombreEnviado) === mb_strtolower($nombreDueno);
}

return true; // cliente fantasma: sin nombre ni DNI
```

Regla de precedencia: **DNI del dueño manda**; si no tiene DNI, se compara el nombre normalizado; si no tiene ninguno, se permite completar.

#### `completarCliente(Cliente $cliente, Request $request): Cliente`

Completa **solo campos vacíos** del cliente existente; nunca sobrescribe:

```php
$datos = array_filter([
    'nombre' => $request->input('nombre'),
    'telefono' => $request->input('telefono'),
    'dni' => $request->input('dni'),
    'apellido_paterno' => $request->input('apellido_paterno'),
    'apellido_materno' => $request->input('apellido_materno'),
], fn ($valor) => $valor !== null && $valor !== '');

$cambios = [];
foreach ($datos as $campo => $valor) {
    if (blank($cliente->{$campo})) {
        $cambios[$campo] = $valor;
    }
}

if ($cambios !== []) {
    $cliente->update($cambios);
}

return $cliente;
```

### 5.2 `LavadoController::store`

Después de `$request->validate(...)` y **antes del `try`** (para que el `catch (\Throwable)` no se trague la `ValidationException`):

```php
$dueno = $this->clienteVehiculoService->duenoVerificado($request);
```

Dentro de la transacción:

```php
$cliente = $dueno
    ? $this->clienteVehiculoService->completarCliente($dueno, $request)
    : $this->clienteVehiculoService->obtenerCliente($request);

$vehiculo = $this->clienteVehiculoService->obtenerVehiculo($request->placa, $cliente->id);
```

El `use` del closure pasa a `use ($request, &$lavado, $dueno)`.

### 5.3 `CambioAceiteController::store`

Mismo patrón, después del control de stock y de `normalizarLineas()`, antes del `try`:

```php
$dueno = $this->clienteVehiculoService->duenoVerificado($request);
```

Dentro de la transacción:

```php
$cliente = $dueno
    ? $this->clienteVehiculoService->completarCliente($dueno, $request)
    : $this->clienteVehiculoService->obtenerCliente($request);

$vehiculo = $this->clienteVehiculoService->obtenerVehiculo($request->placa, $cliente->id);
```

El `use` pasa a `use ($request, $lineasDetalle, $dueno)`.

### 5.4 Por qué antes del `try`

Ambos `store` envuelven la transacción en `try { … } catch (\Throwable $e) { report($e); return back()->with('error', 'No se pudo registrar…'); }`. Si `duenoVerificado` se llamara dentro del `try`, el mensaje de validación se perdería y el operador vería el error genérico. Al llamarlo antes, Laravel renderiza la `ValidationException` como redirección con `errors` y `old()`, y el bloque `@error('placa')` existente muestra el mensaje.

---

## 6. Frontend

### 6.1 `resources/js/buscador-placa.js`

Firma compatible:

```js
export function initBuscadorPlaca({ onVerificacion, autoVerificar = false } = {}) { … }
```

`autoVerificar` solo se activa en las vistas de creación: si la placa llega con un valor válido (típicamente `old('placa')` tras un error de validación), ejecuta la búsqueda al cargar.

Helper interno:

```js
const notificar = (estado, datos = {}) => {
    if (typeof onVerificacion === 'function') {
        onVerificacion({ estado, placa: normalizarPlaca(inputPlaca.value), ...datos });
    }
};
```

Disparos:

- `inputPlaca` `input` → `notificar('pendiente')`.
- Éxito con vehículo → `notificar('encontrada', { cliente: data.cliente, vehiculo: data.vehiculo })`.
- Éxito sin vehículo → `notificar('noEncontrada')`.
- `catch` del fetch → `notificar('error')`.
- Si `autoVerificar` es `true` y la placa inicial es válida → `buscarCliente()` al cargar.
- **No** se dispara en la inicialización cuando no hay placa previa.

`edit` y `confirmar` no pasan callback: comportamiento idéntico al actual.

### 6.2 Nuevo `resources/js/utils/verificacion-placa.js`

```js
export function debeDesbloquear(estado) {
    return estado === 'encontrada' || estado === 'noEncontrada';
}

export function initGateVerificacion({ formId }) {
    const form = document.getElementById(formId);
    const campos = document.getElementById('campos-ticket');
    const aviso = document.getElementById('aviso-verificacion');
    const cliente = ['nombre', 'dni', 'telefono']
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    let verificado = false;

    function bloquear({ limpiar = false } = {}) {
        verificado = false;
        if (campos) campos.disabled = true;
        aviso?.classList.remove('hidden');
        cliente.forEach((campo) => {
            campo.readOnly = false;
            if (limpiar) campo.value = '';
        });
    }

    function desbloquear() {
        verificado = true;
        if (campos) campos.disabled = false;
        aviso?.classList.add('hidden');
    }

    const onVerificacion = ({ estado, cliente: datos }) => {
        if (estado === 'encontrada') {
            const tieneIdentidad = Boolean(datos?.nombre || datos?.dni);

            if (cliente[0]) asignarCanonico(cliente[0], datos?.nombre);
            if (cliente[1]) asignarCanonico(cliente[1], datos?.dni);
            if (cliente[2]) asignarCanonico(cliente[2], datos?.telefono);

            desbloquear();
            cliente.forEach((campo) => { campo.readOnly = tieneIdentidad; });
        } else if (estado === 'noEncontrada') {
            desbloquear();
            cliente.forEach((campo) => { campo.readOnly = false; });
        } else {
            bloquear({ limpiar: estado === 'pendiente' });
        }
    };

    form?.addEventListener('submit', (evento) => {
        if (!verificado) {
            evento.preventDefault();
            document.getElementById('placa')?.focus();
        }
    });

    return onVerificacion;
}
```

Uso en `lavados/create.js` y `cambio-aceite/create.js`:

```js
import { initGateVerificacion } from '../utils/verificacion-placa.js';
// …
initBuscadorPlaca({
    onVerificacion: initGateVerificacion({ formId: 'form-lavado' }),
    autoVerificar: true,
});
```

(`form-cambio-aceite` en el otro módulo.)

No requiere entrada nueva en `vite.config.js`: es una dependencia importada por un entry que ya está registrado.

---

## 7. Vistas

### 7.1 `lavados/create.blade.php`

Hoy la placa está después de «Vehículo». Para poder envolver todo lo demás en un solo `<fieldset>`, se mueve el bloque de placa arriba:

1. Mover `{{-- ── Placa ── --}}` (actuales líneas 72-92) y `{{-- Opciones de búsqueda de placa ──}}` (94-112) justo después del partial de errores (línea 43).
2. Agregar después de `#placa-opciones`:

```blade
<div id="aviso-verificacion" class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-700/50 dark:bg-amber-900/20 dark:text-amber-300">
    Escriba la placa y pulse <strong>«Buscar cliente»</strong> para verificar el vehículo.
    Los demás campos se habilitarán al completar la verificación.
</div>

<fieldset id="campos-ticket" disabled class="transition-opacity disabled:opacity-60">
```

3. Cerrar `</fieldset>` antes de `</form>` (después del bloque de submit).
4. Ocultar «Continuar registro»: agregar `hidden` a su clase, sin quitarlo del DOM.
5. Ajustar el texto de ayuda de `#placa-opciones`.

### 7.2 `cambio-aceite/create.blade.php`

La placa ya es el primer campo (línea 45), así que **no hay reordenamiento**:

1. Agregar el mismo `#aviso-verificacion` después de `#placa-opciones` (línea 85).
2. Abrir `<fieldset id="campos-ticket" disabled …>` antes de `{{-- ── Nombre ── --}}` (línea 87).
3. Cerrar `</fieldset>` antes de `</form>` (después del submit, línea 306).
4. Ocultar «Continuar registro» (línea 79) con `hidden`.
5. Ajustar el texto de ayuda.

El botón de envío queda dentro del fieldset y se deshabilita automáticamente. El enlace «Cancelar» sigue siendo clicable porque `<fieldset disabled>` no deshabilita enlaces.

---

## 8. Mensajes

| Situación | Dónde | Texto |
|---|---|---|
| Bloqueo inicial | `#aviso-verificacion` | Escriba la placa y pulse «Buscar cliente» para verificar el vehículo. Los demás campos se habilitarán al completar la verificación. |
| Encontrado | chip del buscador | Vehículo verificado |
| No encontrado | chip del buscador | No registrado — complete los datos para dar de alta |
| Error de red | chip del buscador | No se pudo consultar — verifique la placa |
| Fantasma | nota en el aviso | El cliente registrado no tiene nombre ni DNI. Complete los datos para actualizarlo. |
| Backend: datos distintos | `@error('placa')` | La placa ya está registrada a nombre de {nombre}. Verifique el cliente o cambie el dueño desde el módulo de vehículos. |

---

## 9. Casos límite

| Caso | Comportamiento |
|---|---|
| Placa inválida o vacía | Campos bloqueados; «Buscar cliente» deshabilitado. |
| Placa válida sin buscar | Campos bloqueados; botón habilitado. |
| Error de red en la búsqueda | Campos bloqueados; aviso de reintento; no se limpian datos. |
| Placa cambiada tras verificar | Se bloquea, se limpia nombre/DNI/teléfono y se oculta el resumen. |
| Recarga tras error de validación | La placa `old('placa')` se reverifica automáticamente; al terminar se desbloquea sin otro clic. |
| Vehículo existe y cliente sin DNI | Se usa el dueño actual; no se duplica. |
| Vehículo existe y cliente sin nombre ni DNI | Se completa ese mismo cliente; no se crea otro. |
| Vehículo existe y datos no coinciden | `ValidationException` en `placa`; no se modifica nada. |
| Cambio legítimo de dueño | Bloqueado en creación; se hace en Clientes/Vehículos. |
| Dos operadores registran la misma placa a la vez | La PK de `vehiculos.placa` impide duplicar el vehículo; el segundo recibe el error genérico de `store`. |
| JS deshabilitado o roto | El fieldset queda `disabled` y el formulario no se envía; el módulo ya depende de JS para servicios/productos. |

---

## 10. Pruebas

### Feature (PHP)

Archivo propuesto: `tests/Feature/VerificacionPlacaTicketTest.php` (o dos archivos por módulo). Usar `RefreshDatabase`, `RegistraAsistencia`, `Permission::firstOrCreate(['name' => 'acceso-ventas'])` y las factories existentes.

Casos mínimos:

1. `lavados/store` con placa nueva → crea cliente y vehículo, guarda el ticket.
2. `lavados/store` con placa existente, cliente **sin DNI**, mismo nombre → no crea cliente, no reasigna vehículo, `Lavado::cliente_id` = dueño original.
3. `lavados/store` con placa existente, cliente con DNI, mismo DNI y nombre distinto → no sobrescribe el nombre.
4. `lavados/store` con placa existente y datos distintos → `assertSessionHasErrors('placa')`, sin ticket nuevo, sin cambios en cliente/vehículo.
5. `lavados/store` con cliente fantasma → completa ese mismo cliente, sin duplicar.
6. Equivalentes 1-5 para `cambio-aceite/store`.

Ajustar los tests existentes de `LavadoTest`/`CambioAceiteTest` que asuman que una placa existente con otro nombre crea un cliente nuevo.

### JS

- `npm run test`: los tests actuales de `estadoBotones` y `buscar-placa` deben seguir pasando.
- Opcional: `tests/js/verificacion-placa.property.test.js` para `debeDesbloquear(estado)` con `fast-check` (estados válidos → `true` solo para `encontrada`/`noEncontrada`).

### Comandos de verificación

```bash
vendor/bin/pint
npm run build
npm run test
php artisan test --filter="Lavado|CambioAceite|VerificacionPlaca"
```

---

## 11. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| El gate es solo UX y se puede saltar con devtools. | Guardia de servidor en ambos `store`. |
| Falso rechazo por mayúsculas/acentos. | `normalizarNombre` + `mb_strtolower`; la UI envía los valores canónicos. |
| Tests existentes que esperan duplicar clientes. | Revisar y ajustar los tests de creación de tickets. |
| El operador necesita cambiar de dueño. | Flujo explícito en Clientes/Vehículos (fuera de alcance). |
| Carrera entre dos operadores. | La PK de `vehiculos.placa` evita duplicados; el perdedor recibe error genérico. |
| Pérdida de `old()` al bloquear. | No se notifica `pendiente` en la carga inicial; si hay `old('placa')` válida, se reverifica automáticamente. |

---

## 12. Despliegue y rollback

- Sin migraciones ni datos.
- Rollback: revertir los archivos de código; el callback del buscador es opcional y no afecta a `edit`/`confirmar`.
- El cambio es compatible con la base existente; no requiere `data:clean`.
