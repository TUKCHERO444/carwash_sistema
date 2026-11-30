# Documento de Diseño Técnico — `flujo-cliente-tickets`

- **Estado:** implementada (2026-11-30).
- **Fecha:** 2026-11-30.
- **Alcance:** `lavados`, `cambio-aceite`, `clientes`, `vehiculos`, `tickets`.
- **Relacionada:** `verificacion-placa-tickets` (solo creación; esta feature amplía edición/confirmación y agrega DNI, nombre completo, placa canónica y garantía en BD).

---

## 1. Decisiones aprobadas

| Tema | Decisión |
|---|---|
| Nombre | Siempre obligatorio, `max:50`, `SOLO_LETRAS_RULE` |
| Nombre completo | `nombre` + `apellido_paterno` + `apellido_materno` en `clientes` |
| Placa canónica | Mayúsculas, sin espacios ni guiones (`ABC123`) |
| Consulta DNI | Solo datos del cliente; sin lista de vehículos en esta iteración |
| Alcance | Los 7 puntos de escritura de tickets |
| Garantía | Validación de aplicación + `clientes.nombre NOT NULL` / `CHECK` |
| Token APIs | Configurado en `.env`; el spec no lo expone |

---

## 2. Estado actual vs objetivo

| Aspecto | Hoy | Objetivo |
|---|---|---|
| `clienteRules.nombre` | `nullable`, `max:100` | `required`, `max:50` |
| Apellidos en ticket | No existen | Campos opcionales, autocompletados por DNI |
| Consulta DNI en ticket | No existe | Botón + endpoint bajo `acceso-ventas` |
| Nombre completo en vistas | Se muestra solo `nombre` | `nombre_completo` |
| API de placa | Solo display; no se guarda | Se guarda en `vehiculos` al registrar |
| Placa | Con y sin guion | Canónica sin guion |
| Edición/confirmación | Sin `duenoVerificado` | Misma guardia que `store` |
| `clientes.nombre` | Nullable | `NOT NULL` tras limpieza |
| Normalización | Solo para comparar/buscar | Al guardar en tickets y clientes/vehículos |

---

## 3. Modelo de datos

### 3.1 Tablas implicadas

```text
clientes
  id
  nombre              varchar(50)  NOT NULL  (tras migración)
  apellido_paterno    varchar(50)  NULL
  apellido_materno    varchar(50)  NULL
  dni                 varchar(8)   NULL UNIQUE
  telefono            varchar(20)  NULL

vehiculos
  placa               varchar(7)   PK (canónica, sin guion)
  cliente_id          FK clientes  NOT NULL
  marca, modelo, serie, color, motor, vin  NULL
  UNIQUE(vin)

lavados
  cliente_id          FK clientes  NOT NULL
  vehiculo_id         FK vehiculos(placa) NULL  ON DELETE SET NULL

cambio_aceites
  cliente_id          FK clientes  NOT NULL
  vehiculo_id         FK vehiculos(placa) NULL  ON DELETE SET NULL
```

- El nombre **no** se guarda en las tablas de ticket; se guarda en `clientes`.
- `Cliente::nombre_completo` es un accessor, no una columna.
- Un cliente puede tener muchos vehículos (`Cliente::vehiculos()`), pero la consulta DNI de esta iteración no los lista.

### 3.2 Placa canónica

`Vehiculo::normalizarPlaca()` pasará de:

```php
return strtoupper(str_replace(' ', '', (string) $placa));
```

a:

```php
return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $placa) ?? '');
```

Así `abc-123`, `ABC 123` y `ABC123` quedan en `ABC123`.

Se evaluará un mutator en el modelo para que cualquier escritura (seeders, factories, tests, controladores) quede canónica:

```php
protected function placa(): Attribute
{
    return Attribute::make(set: fn (?string $value) => self::normalizarPlaca($value));
}
```

> Riesgo: la PK `vehiculos.placa` es referenciada por `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id`. Cambiar la placa de un vehículo existente con tickets puede fallar por FK; el flujo normal no cambia placas, y la migración se encarga de la normalización masiva.

### 3.3 Seeders, factories y datos de demostración

La placa canónica debe respetarse también fuera de los controladores:

| Archivo | Situación actual | Cambio |
|---|---|---|
| `database/seeders/VehiculoSeeder.php` | Genera `ABC123` y usa `DataNormalizer::normalizarPlaca` | Verificar que el normalizador elimine guiones; ya genera sin guion |
| `database/seeders/HistorialIaSeeder.php` | `siguientePlaca()` genera `ABC-123` | Generar `ABC123`; el mapa `$this->placas` usa la forma canónica |
| `database/seeders/LavadoSeeder.php` | Lee `vehiculos.placa` al azar | Sin cambio de código; depende de vehículos canónicos |
| `database/seeders/CambioAceiteSeeder.php` | Lee `vehiculos.placa` al azar | Sin cambio de código; depende de vehículos canónicos |
| `database/seeders/HistorialIaCambiosSeeder.php` | Usa `vehiculo_id` de vehículos existentes | Sin cambio de código; depende de vehículos canónicos |
| `database/seeders/KardexSeeder.php` | Usa `vehiculo->placa` como origen | Sin cambio de código; depende de vehículos canónicos |
| `database/factories/*` | No hay `VehiculoFactory`; `LavadoFactory` no fija placa | Sin cambio; los tests que crean `Vehiculo` deben usar `ABC123` |
| Tests y fixtures | Varios usan `ABC-123` | Actualizar a `ABC123` o a `Vehiculo::normalizarPlaca(...)` |

Regla: ningún seeder/factory debe insertar `vehiculo_id` con guion si la placa almacenada es canónica. El mutator del modelo `Vehiculo` (si se implementa) solo cubre escrituras vía modelo; las columnas `vehiculo_id` de tickets se escriben con el valor devuelto por `vehiculos.placa`, por lo que los seeders deben leer de ahí.

Además, `DataCleanCommand::cleanVehiculos()` debe ejecutarse **después** de la migración de placas: hoy actualiza `vehiculos.placa` con `save()`, lo que puede fallar si aún hay FKs apuntando a la placa antigua. Tras la migración no habrá cambios que aplicar y será idempotente.

---

## 4. Backend

### 4.1 Reglas de validación compartidas

En `LavadoController` y `CambioAceiteController`, `clienteRules()` queda:

```php
private function clienteRules(): array
{
    return [
        'placa' => ['required', 'string', 'max:7', self::PLACA_RULE],
        'nombre' => ['required', 'string', 'max:50', self::SOLO_LETRAS_RULE],
        'apellido_paterno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
        'apellido_materno' => ['nullable', 'string', 'max:50', self::SOLO_LETRAS_RULE],
        'telefono' => ['nullable', 'string', 'digits:9', self::TELEFONO_RULE],
        'dni' => ['nullable', 'string', 'digits:8', self::DNI_RULE],
    ];
}
```

Mensajes:

```php
'nombre.required' => 'El nombre del cliente es obligatorio.',
'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
'nombre.max' => 'El nombre no puede superar 50 caracteres.',
```

`PLACA_RULE` pasa a `regex:/^[A-Z0-9]{6,7}$/i` porque el valor se normaliza antes de validar.

### 4.2 Normalización de la placa antes de validar

Se agregará un trait de controlador reutilizable:

```php
trait NormalizaPlaca
{
    protected function normalizarPlaca(Request $request): void
    {
        $request->merge(['placa' => Vehiculo::normalizarPlaca((string) $request->input('placa'))]);
    }
}
```

Se invoca al inicio de los 7 métodos, antes de `$request->validate(...)`. Lo mismo aplica a `VehiculoController::store/update` y a las consultas `buscarPorPlaca`/`consultarPlaca` (estas ya normalizan, se ajusta el helper).

### 4.3 Servicio de consulta DNI

Nuevo `App\Services\ClienteConsultaService`:

```php
public function porDni(string $dni): array
{
    $dni = $this->normalizer->normalizarDni($dni);
    $cliente = Cliente::where('dni', $dni)->first();

    if ($cliente) {
        return [
            'numero' => $cliente->dni,
            'nombres' => $cliente->nombre,
            'apellido_paterno' => $cliente->apellido_paterno,
            'apellido_materno' => $cliente->apellido_materno,
            'nombre_completo' => $cliente->nombre_completo,
            'telefono' => $cliente->telefono,
            'registrado' => true,
        ];
    }

    return $this->dniApi->buscarPorDni($dni);
}
```

- `ClienteController::consultarDni` y `VehiculoController::consultarDni` se refactorizan para usar este servicio y evitar respuestas divergentes (el de `ClienteController` hoy no devuelve `telefono`).
- El endpoint de tickets devuelve `{ success: true, data: ... }`.

### 4.4 Ruta y controlador de tickets

```php
Route::middleware(['auth', 'permission:acceso-ventas'])->group(function () {
    // Estática antes de los resource.
    Route::get('/consulta-dni', [TicketConsultaController::class, 'consultarDni'])
        ->name('tickets.consultarDni');

    Route::get('/consulta-placa-api', [VehiculoController::class, 'consultarPlaca'])
        ->name('tickets.consultarPlacaApi');
});
```

- `TicketConsultaController@consultarDni` valida `dni` (8 dígitos) y delega en `ClienteConsultaService`.
- No se agrega permiso nuevo; se reutiliza `acceso-ventas`.
- Ruta estática declarada antes de cualquier `Route::resource`.

### 4.5 Guardia de dueño en los 7 puntos

Patrón único, antes del `try`/transacción (para que `ValidationException` no caiga en el `catch` genérico):

```php
$dueno = $this->clienteVehiculoService->duenoVerificado($request);
```

Dentro de la transacción:

```php
$cliente = $dueno
    ? $this->clienteVehiculoService->completarCliente($dueno, $request)
    : $this->clienteVehiculoService->obtenerCliente($request);
```

| Controlador | Método | Estado actual | Cambio |
|---|---|---|---|
| Lavado | `store` | Ya tiene guardia | Mantener |
| Lavado | `update` | `obtenerCliente` directo | Agregar guardia |
| Lavado | `procesarConfirmacion` | `obtenerCliente` directo | Agregar guardia |
| CambioAceite | `store` | Ya tiene guardia | Mantener |
| CambioAceite | `update` | `obtenerCliente` directo | Agregar guardia |
| CambioAceite | `procesarConfirmacion` | `obtenerCliente` directo | Agregar guardia |
| CambioAceite | `actualizarTicket` | `obtenerCliente` directo | Agregar guardia |

Reglas de `duenoVerificado`/`coincideConDueno` (ya existen, se conservan):

- Dueño con DNI → compara DNI normalizado.
- Dueño sin DNI pero con nombre → compara nombre normalizado en minúsculas.
- Dueño fantasma → permite completar.
- Con `nombre` obligatorio, la comparación por nombre siempre es posible.

### 4.6 Guardado del cliente y nombre completo

En `ClienteVehiculoService::obtenerCliente()` y `completarCliente()`:

- Normalizar `nombre`, apellidos, `dni` y `telefono` con `DataNormalizer`.
- Guardar `nombre`, `apellido_paterno` y `apellido_materno`.
- `completarCliente()` sigue llenando solo campos vacíos.
- `obtenerCliente()` sigue buscando por DNI; si no hay DNI, crea con el nombre obligatorio.

### 4.7 Persistencia de la API de placa

`ClienteVehiculoService::obtenerVehiculo()` se ajusta para:

- Si el vehículo **no existe** y `$conApi = true`: consultar `VehiculoApiService` y guardar `marca`, `modelo`, `serie`, `color`, `motor`, `vin`.
- Si el vehículo **existe** y `$conApi = true`: consultar la API solo si falta algún campo y completar únicamente los vacíos (nunca sobrescribir).
- Si la API falla, devolver `[]` y continuar (ya es resiliente).

Los 7 puntos llaman con `$conApi = true` (hoy `store` llama `false` y `update`/confirmación parcialmente). El `store` es el punto que garantiza el guardado inicial; la confirmación/edición completa campos faltantes.

> Coste: una consulta por placa nueva y, opcionalmente, una por vehículo con datos incompletos. El servicio tiene timeout de 5 s y fallback. Se puede cachear por placa en sesión si se detecta lentitud.

### 4.8 Normalización del flujo de cliente

- `ClienteVehiculoService` usa `DataNormalizer` al guardar.
- `VehiculoController::resolverCliente` se alinea para normalizar y mantener el patrón “sin DNI en edición → actualizar cliente actual”.
- `ClienteController::store/update` normaliza antes de `create/update` (hoy guarda `$request->only`).
- `RegistroController`/`GoogleController` respetan `max:50` y la regla de nombres (truncar/ajustar antes de `Cliente::create`).

---

## 5. Frontend

### 5.1 Campos nuevos en las 6 vistas de ticket

En `lavados/create|edit|confirmar` y `cambio-aceite/create|edit|confirmar`:

- `nombre` → etiqueta «Nombre *», `required`, `maxlength="50"`, `data-filter="letters"`.
- `apellido_paterno` y `apellido_materno` → opcionales, `maxlength="50"`, `data-filter="letters"`.
- DNI → botón «Buscar cliente» (`btn-consultar-dni`) y estado (`label-consultar-dni` o `#dni-estado`).
- El botón DNI se ubica junto al campo DNI; en creación queda dentro del `fieldset` que se habilita al verificar la placa.

### 5.2 Consulta DNI

Se reutiliza `resources/js/utils/consultarDni.js`:

```js
initConsultarDni({
    endpoint: '/consulta-dni',
    btnId: 'btn-consultar-dni',
    dniId: 'dni',
    labelId: 'label-consultar-dni',
    alConsultar: (datos) => {
        // mostrar “Cliente registrado” / “Datos de la API” / “No encontrado”
    },
});
```

- Rellena `nombre`, `apellido_paterno`, `apellido_materno` (y `telefono` si el backend lo devuelve).
- Solo rellena campos vacíos (`sobrescribir = false`).
- No bloquea el ticket si la API falla.

### 5.3 Gate de verificación de placa

`resources/js/utils/verificacion-placa.js` se amplía:

- `camposCliente` incluye `nombre`, `apellido_paterno`, `apellido_materno`, `dni`, `telefono`.
- `asignarCanonico` para todos los campos.
- Solo lectura por campo:
  - `nombre`/apellidos en solo lectura si el dueño tiene `nombre`.
  - `dni` en solo lectura si el dueño tiene `dni`.
  - `telefono` en solo lectura si el dueño tiene teléfono.
  - Si el dueño tiene DNI pero no nombre, el nombre y apellidos quedan editables.
- Limpieza de apellidos al cambiar de placa.
- Cliente fantasma: todos editables + nota actual.

### 5.4 `buscador-placa.js`

- `normalizarPlaca()` elimina guiones y espacios.
- `autofillSoloVacios()` rellena también `apellido_paterno`/`apellido_materno` si el backend los devuelve.
- La consulta a la API de placa se puede disparar automáticamente al recibir `noEncontrada`, manteniendo el botón «Consultar datos (API)» para reintentos.
- La nota «no se guarda hasta confirmar el ticket» se reemplaza por «se guardará al registrar el ticket».
- El resumen sigue mostrando `nombre_completo`.

### 5.5 Máquina de estados resumida

| Evento | Nombre/apellidos | DNI | Placa | Nota |
|---|---|---|---|---|
| Carga inicial | `old()` | `old()` | `old()` | Bloqueo en creación |
| Placa encontrada con nombre | Canónicos + readOnly | Canónico + readOnly | Verificada | Oculto |
| Placa encontrada con DNI sin nombre | Nombre editable | Canónico | Verificada | Completar nombre |
| Placa encontrada fantasma | Editables | Editable | Verificada | Nota fantasma |
| Placa no encontrada | Editables | Editable + botón DNI | Nueva | API placa |
| DNI local encontrado | Relleno | Fijo | Sin cambios | «Cliente registrado» |
| DNI API encontrado | Relleno | Fijo | Sin cambios | «Datos de la API» |
| DNI no encontrado/API caída | Sin cambios | — | Sin cambios | Aviso no bloqueante |

Regla clave: **si la placa existe, el dueño manda**. La consulta DNI no cambia el dueño de un vehículo existente; para eso está el módulo Vehículos.

### 5.6 Vistas de visualización

Cambiar `$cliente->nombre` por `$cliente->nombre_completo` en:

- `lavados/index.blade.php`, `lavados/show.blade.php`, `lavados/ticket.blade.php`, `lavados/partials/card.blade.php`, `lavados/partials/filas-confirmados.blade.php`.
- `cambio-aceite/index.blade.php`, `cambio-aceite/show.blade.php`, `cambio-aceite/ticket.blade.php`, `cambio-aceite/partials/card.blade.php`, `cambio-aceite/partials/filas-confirmados.blade.php`.

En edición/confirmación, precargar los tres campos por separado.

---

## 6. Migraciones

### 6.1 Placa canónica — `2026_11_30_000001_canonicalizar_placas.php`

1. Verificar colisiones:
   ```sql
   SELECT UPPER(REPLACE(placa, '-', '')) AS canonica, COUNT(*) AS total
   FROM vehiculos
   GROUP BY canonica
   HAVING COUNT(*) > 1
   ```
   Si hay filas → `RuntimeException` con las placas y totales.
2. Soltar FKs `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id`.
3. En transacción:
   ```php
   DB::table('vehiculos')->update(['placa' => DB::raw("UPPER(REPLACE(placa, '-', ''))")]);
   DB::table('lavados')->whereNotNull('vehiculo_id')
       ->update(['vehiculo_id' => DB::raw("UPPER(REPLACE(vehiculo_id, '-', ''))")]);
   DB::table('cambio_aceites')->whereNotNull('vehiculo_id')
       ->update(['vehiculo_id' => DB::raw("UPPER(REPLACE(vehiculo_id, '-', ''))")]);
   ```
4. Re-crear las FKs `references('placa')->on('vehiculos')->onDelete('set null')`.
5. `down`: re-crear FKs; documentar que no se reconstruyen los guiones.

> En la base local hay 119 vehículos: 91 con guion y 28 sin guion, con 0 colisiones al quitar el guion. La migración debe verificar esto en cualquier entorno.

### 6.2 Nombre obligatorio — `2026_11_30_000002_exigir_nombre_clientes.php`

1. Pre-check:
   ```php
   $faltantes = DB::table('clientes')
       ->where(fn ($q) => $q->whereNull('nombre')->orWhereRaw("TRIM(nombre) = ''"))
       ->pluck('id');
   ```
   Si hay filas → `RuntimeException` con IDs y relaciones; no se aplica la restricción.
2. `Schema::table('clientes', fn (Blueprint $t) => $t->string('nombre', 50)->nullable(false)->change());`
3. En MySQL 8.0.16+:
   ```sql
   ALTER TABLE clientes
   ADD CONSTRAINT clientes_nombre_no_vacio
   CHECK (nombre IS NOT NULL AND nombre <> '');
   ```
   En SQLite de tests se omite el `CHECK`; basta `NOT NULL` + validación.
4. `down`: eliminar el `CHECK` en MySQL y volver `nombre` nullable.

### 6.3 Limpieza previa de datos

Antes de la migración 6.2, un procedimiento explícito (comando/artisan o pasos documentados):

- Listar clientes con `nombre` nulo/vacío, sus vehículos y tickets.
- Sin relaciones (ej. ids 93 y 95 en la base local): eliminar o completar.
- Con relaciones (ej. id 94, vehículo `YCM079`, lavado confirmado): completar el nombre desde el módulo Clientes.
- No eliminar automáticamente clientes con tickets/vehículos.
- Volver a ejecutar la verificación y luego la migración.

---

## 7. Errores y casos borde

| Caso | Respuesta |
|---|---|
| Falta `nombre` | Error `nombre`; no se crea/actualiza nada |
| `nombre` con dígitos/símbolos | Error `nombre` (`SOLO_LETRAS_RULE`) |
| `nombre` > 50 | Error `nombre.max` |
| Placa existente + datos distintos | Error `placa`; sin cambios |
| Placa existente + cliente fantasma | Completa el mismo cliente; no crea otro |
| Placa nueva + DNI existente | Reutiliza cliente; crea vehículo vinculado |
| Placa nueva + DNI nuevo | Crea cliente + vehículo |
| Placa nueva + sin DNI | Crea cliente con nombre obligatorio + vehículo |
| DNI inválido | 422 en `dni` |
| API DNI/placa caída | No bloquea; guarda lo que haya; nombre manual obligatorio |
| Placa `ABC-123` | Se guarda/busca como `ABC123` |
| Dos placas colisionan al quitar guion | Migración falla con mensaje claro |
| Cliente sin nombre en BD antes de migrar | Migración falla y lista IDs |

---

## 8. Pruebas

### 8.1 Feature

- `tests/Feature/ClienteTicketNombreObligatorioTest.php`: los 7 endpoints; sin `nombre` → error y sin cambios; nombre válido con acentos/ñ; >50; dígitos/símbolos.
- `tests/Feature/ClienteTicketDniTest.php`: local, API mockeada, DNI inválido, sin permiso, API caída.
- `tests/Feature/ClienteTicketApiPlacaTest.php`: placa nueva guarda datos de API; vehículo existente completa faltantes; no sobrescribe; API caída.
- `tests/Feature/ClienteTicketDuenoTest.php`: editar/confirmar/actualizarTicket sin DNI no duplica ni reasigna; mismatch → `placa`.
- `tests/Feature/ClienteTicketNombreCompletoTest.php`: tres columnas + `nombre_completo` en vistas.
- `tests/Feature/VehiculoPlacaCanonicaTest.php`: `normalizarPlaca`; store/update canónicos; búsqueda con/sin guion.
- `tests/Feature/ClienteNombreNotNullTest.php`: la BD rechaza nombre nulo; la migración pre-check falla con nombres existentes.
- Actualizar `VerificacionPlacaTicketTest`, `TicketsConsultaPlacaApiTest`, `LavadoTest`, `CambioAceite/*`, `VehiculoCrudTest`, `ClienteConsultaDniTest`, `VehiculoConsultaDniTest` y fixtures con `ABC-123`.

### 8.2 JS

- Actualizar `tests/js/buscar-placa.property.test.js`: `normalizarPlaca` elimina guiones.
- Property test de la máquina de estados de consulta DNI si se extrae una función pura.
- `npm run test` y `npm run build`.

### 8.3 Verificación manual

- Crear ticket con placa nueva, sin DNI y con nombre → guarda cliente/vehículo/ticket.
- Crear ticket con DNI existente y placa nueva → reutiliza cliente y agrega vehículo.
- Editar/confirmar ticket de cliente sin DNI → no duplica.
- Buscar `ABC-123` y `ABC123` → mismo vehículo.
- Consultar placa nueva → datos de API guardados en `vehiculos`.
- Consultar DNI local/API → nombre/apellidos rellenados.

---

## 9. Riesgos y mitigaciones

| Riesgo | Mitigación |
|---|---|
| Migración de placas con FKs | Backup, pre-check de colisiones, transacción, re-crear FKs |
| Nombres nulos existentes | Limpieza manual documentada; migración falla con IDs |
| Tests/fixtures con `ABC-123` | Actualización masiva y suite completa |
| API lenta en `store` | Timeout 5 s, fallback; opción de cache por placa |
| Nombres >50 desde Google/registro | Truncar/ajustar y alinear validación |
| `SOLO_LETRAS_RULE` rechaza nombres legados con símbolos | Auditar datos; `data:clean`; considerar regla más permisiva si aparece |
| Mutator de placa y cambios de PK con FKs | No cambiar placas de vehículos con tickets; documentar |
| `clientes.nombre NOT NULL` rompe tests/seeders | Actualizar factories/seeders; tests de restricción |

---

## 10. Archivos previstos

**Backend**
- `app/Http/Controllers/LavadoController.php`
- `app/Http/Controllers/CambioAceiteController.php`
- `app/Http/Controllers/VehiculoController.php`
- `app/Http/Controllers/ClienteController.php`
- `app/Http/Controllers/TicketConsultaController.php` (nuevo)
- `app/Services/ClienteVehiculoService.php`
- `app/Services/ClienteConsultaService.php` (nuevo)
- `app/Models/Vehiculo.php`
- `app/Services/DataNormalizer.php`
- `routes/web.php`
- `database/migrations/2026_11_30_000001_canonicalizar_placas.php`
- `database/migrations/2026_11_30_000002_exigir_nombre_clientes.php`
- `database/seeders/HistorialIaSeeder.php`
- `database/seeders/VehiculoSeeder.php` (verificación)
- `database/seeders/LavadoSeeder.php`, `CambioAceiteSeeder.php`, `HistorialIaCambiosSeeder.php`, `KardexSeeder.php` (verificación)

**Frontend**
- `resources/views/lavados/{create,edit,confirmar,index,show,ticket}.blade.php`
- `resources/views/lavados/partials/{card,filas-confirmados}.blade.php`
- `resources/views/cambio-aceite/{create,edit,confirmar,index,show,ticket}.blade.php`
- `resources/views/cambio-aceite/partials/{card,filas-confirmados}.blade.php`
- `resources/js/buscador-placa.js`
- `resources/js/utils/verificacion-placa.js`
- `resources/js/utils/consultarDni.js`
- `resources/js/lavados/{create,edit,confirmar}.js`
- `resources/js/cambio-aceite/{create,edit,confirmar}.js`

**Tests y docs**
- `tests/Feature/*` (nuevos y actualizaciones)
- `tests/js/buscar-placa.property.test.js`
- `.kiro/specs/flujo-cliente-tickets/*`
- `.kiro/specs/verificacion-placa-tickets/requirements.md` (nota de alcance)
- `docs/alcance-flujo-mixto-clientes-vehiculos.md`

---

## 11. Orden de implementación sugerido

1. Spec y decisiones (este documento).
2. Backend: reglas + nombre obligatorio + guardia en los 7 puntos.
3. Servicio/consulta DNI + ruta bajo `acceso-ventas`.
4. Placa canónica: código PHP/JS + migración de datos.
5. Frontend: campos, DNI, apellidos, readOnly, `nombre_completo`.
6. Persistencia de la API de placa.
7. Limpieza de nombres + migración `NOT NULL`.
8. Tests, Pint, build, suite completa.
9. Documentación y cierre de la spec.

> La migración de placas y el cambio de `normalizarPlaca` deben desplegarse juntos: si la BD queda canónica y el código sigue buscando con guion, no encontrará vehículos.
