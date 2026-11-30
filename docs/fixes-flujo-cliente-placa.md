# Fixes de coherencia: flujo de cliente y placa canónica

- **Estado:** propuesta de correcciones (2026-11-30).
- **Base implementada:** `.kiro/specs/flujo-cliente-tickets/` (implementada) y `.kiro/specs/verificacion-placa-tickets/` (vigente).
- **Objetivo:** mantener alineados los dos puntos que hoy sostienen el flujo de tickets:
  1. **Punto A — Cliente:** nombre obligatorio, DNI opcional, nombre completo y guardia de dueño.
  2. **Punto B — Placa canónica:** `ABC123` sin espacios ni guiones en código, BD, APIs, seeders y tests.

---

## 1. Invariantes que no se deben romper

### Punto A — Flujo de cliente

- `nombre` obligatorio en los 7 puntos de escritura: `LavadoController::store|update|procesarConfirmacion` y `CambioAceiteController::store|update|procesarConfirmacion|actualizarTicket`.
- `dni`, `telefono`, `apellido_paterno` y `apellido_materno` opcionales; DNI de 8 dígitos y teléfono de 9.
- La consulta DNI va **local primero** y luego a `DniApiService`; si la API falla, no bloquea.
- El nombre completo se guarda en `clientes.nombre`, `apellido_paterno` y `apellido_materno`; se muestra con `nombre_completo`.
- Si la placa existe, el dueño actual manda: `duenoVerificado()` compara DNI o nombre y rechaza datos que no coincidan.
- Editar/confirmar no debe crear clientes duplicados ni reasignar vehículos.
- `clientes.nombre` es `NOT NULL` (varchar 50).

### Punto B — Placa canónica

- La placa canónica es mayúsculas y solo alfanuméricos: `ABC123`.
- `Vehiculo::normalizarPlaca()`, `DataNormalizer::normalizarPlaca()` y `buscador-placa.js::normalizarPlaca()` aplican la misma regla.
- `vehiculos.placa`, `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id` comparten la forma canónica.
- La migración `2026_11_30_000001_canonicalizar_placas.php` actualizó los datos y preservó las FKs.
- Los seeders/factories que crean vehículos o tickets deben usar la placa canónica.
- La API de placa se consulta y se persiste desde el servidor; los datos locales nunca se sobrescriben.

### Intersección de ambos puntos

`duenoVerificado()` une los dos puntos:

```text
placa canónica ──► vehiculos.placa ──► cliente_id ──► clientes.nombre / clientes.dni
```

Si la placa no está canónica en una tabla, o si el cliente tiene un nombre placeholder, la guardia de dueño falla o bloquea la corrección desde el ticket. Por eso los fixes de datos y de identidad son prioritarios.

---

## 2. Contraste del estado actual

| Punto | Implementado | Riesgo residual |
|---|---|---|
| Nombre obligatorio | ✅ 7 puntos y 6 vistas | Clientes históricos con nombre placeholder bloquean la corrección desde el ticket |
| DNI local/API | ✅ `tickets.consultarDni` + `ClienteConsultaService` | No lista vehículos; botón DNI puede escribir sobre datos de solo lectura |
| Nombre completo | ✅ tres columnas + `nombre_completo` | Google/registro pueden crear nombres con símbolos o >50 |
| Placa canónica en código | ✅ modelo, normalizadores, JS, reglas | Cambiar la placa de un vehículo con tickets puede fallar por FK |
| Placa canónica en BD | ✅ migración + FKs + 91 vehículos | `data:clean` puede intentar actualizar placas con FKs |
| Placa en seeders | ✅ `VehiculoSeeder`, `HistorialIaSeeder` | `VehiculoSeeder` no valida que el normalizador devuelva null |
| API de placa | ✅ persiste al crear/completar | La UI sigue diciendo que “no se guarda hasta confirmar” |
| Guardia de dueño | ✅ 7 puntos | Edición/confirmación no tienen gate visual; solo la guardia de servidor |

---

## 3. Fixes P0 — datos e integridad

### P0-1. Corregir los 3 clientes con nombre placeholder

**Problema:** la limpieza previa a `clientes.nombre NOT NULL` dejó `Cliente sin nombre` en los ids 93, 94 y 95. El 94 tiene el vehículo `YCM079` y un lavado confirmado.

**Impacto:** al buscar `YCM079`, el gate muestra `Cliente sin nombre` en solo lectura y `duenoVerificado()` compara ese placeholder. El operador **no puede corregir el nombre desde el ticket**; debe hacerlo desde Clientes.

**Fix:**
1. Ir a **Clientes** y corregir el nombre real de los ids 93, 94 y 95 (especialmente 94).
2. Si 93/95 no tienen relaciones, se pueden eliminar; el 94 no debe eliminarse porque tiene vehículo y lavado.
3. Verificar:
   ```sql
   SELECT id, nombre, dni
   FROM clientes
   WHERE id IN (93, 94, 95);
   ```
4. Opcional: agregar un comando de reporte (no destructivo) que liste clientes con nombre placeholder o sin DNI.

**Verificación:** buscar `YCM079` en un ticket y confirmar que muestra el nombre real; editar/confirmar el lavado sin error de placa.

---

### P0-2. Proteger el cambio de placa en `VehiculoController@update`

**Problema:** `vehiculos.placa` es PK y está referenciada por `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id` sin `ON UPDATE`. Si un vehículo con tickets cambia de placa desde el módulo Vehículos, MySQL rechaza la actualización (FK) y el usuario recibe un error.

**Fix recomendado (simple y seguro):**
- Si el vehículo tiene lavados o cambios de aceite, rechazar el cambio de placa con un error de validación claro:
  ```php
  if ($request->placa !== $vehiculo->placa
      && ($vehiculo->lavados()->exists() || $vehiculo->cambioAceites()->exists())) {
      throw ValidationException::withMessages([
          'placa' => 'No se puede cambiar la placa de un vehículo con tickets. Cree un vehículo nuevo o corrija la placa desde una migración controlada.',
      ]);
  }
  ```
- Alternativa avanzada: transacción que suelte FKs, actualice `vehiculos.placa` y `lavados/cambio_aceites.vehiculo_id`, y re-cree las FKs (mismo patrón de la migración de placas). Solo si el negocio realmente permite corregir placas.

**Archivos:** `app/Http/Controllers/VehiculoController.php`, tests `VehiculoCrudTest`.

---

### P0-3. Evitar que `data:clean` actualice placas con FKs

**Problema:** `DataCleanCommand::cleanVehiculos()` hace `$vehiculo->save()` si la placa no es canónica. Si se ejecuta antes de la migración o con una placa legacy referenciada, MySQL puede rechazar la actualización por FK.

**Fix:**
- Quitar la normalización de `placa` de `data:clean`; esa responsabilidad es de la migración.
- O ejecutar el `data:clean` **después** de `2026_11_30_000001` y verificar que no queden placas con guion antes de guardar:
  ```php
  if ($placa !== $vehiculo->placa && ! $vehiculo->lavados()->exists() && ! $vehiculo->cambioAceites()->exists()) {
      $vehiculo->placa = $placa;
  }
  ```
- En la práctica, tras la migración no habrá cambios de placa; el comando queda idempotente.

**Archivos:** `app/Console/Commands/DataCleanCommand.php`.

---

### P0-4. Auditar referencias de placa fuera de las FKs

**Problema:** la migración actualizó `vehiculos.placa`, `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id`, pero hay columnas de texto que pueden guardar una placa:
- `movimientos_kardex.origen_id` (para movimientos de cambio de aceite).
- `registros_auditoria.auditable_id` (histórico de `Vehiculo`).

**Estado local actual:**
- `movimientos_kardex.origen_id` con patrón de placa `ABC-123`: **0**; los 274 valores con guion son correlativos `VTA-`/`CMP-`.
- `registros_auditoria` de `Vehiculo` con `auditable_id` con guion: **0**.

**Fix:**
1. Ejecutar en cada entorno:
   ```sql
   SELECT origen_id, fuente, COUNT(*)
   FROM movimientos_kardex
   WHERE origen_id REGEXP '^[A-Z]{3}-[0-9]{3}$'
   GROUP BY origen_id, fuente;

   SELECT COUNT(*)
   FROM registros_auditoria
   WHERE auditable_type = 'App\\Models\\Vehiculo'
     AND auditable_id LIKE '%-%';
   ```
2. Si hay filas de kardex con placa con guion, actualizarlas a la canónica **solo** cuando `origen_id` coincida con un `vehiculos.placa` antiguo (no tocar correlativos `VTA-`, `CMP-`, `AJU-`, `INV-`).
3. La auditoría es histórica e inmutable: **no reescribir** `registros_auditoria`; documentar que los IDs antiguos conservan el formato de la época.

---

### P0-5. Endurecer `VehiculoSeeder`

**Problema:** `VehiculoSeeder` usa `DataNormalizer::normalizarPlaca()`, que devuelve `null` si la placa no cumple 6-7 alfanuméricos. Hoy el generador produce `ABC123`, pero un cambio futuro podría pasar `null` a `Vehiculo::create(['placa' => null])` y fallar por PK.

**Fix:**
```php
$placa = $normalizer->normalizarPlaca($this->generarPlaca($faker));
if ($placa === null) {
    continue;
}
```
Verificar también que `HistorialIaSeeder` mantiene su mapa `$this->placas` en forma canónica (ya corregido).

---

## 4. Fixes P1 — lógica y UX

### P1-1. El botón DNI no debe competir con el dueño de la placa

**Problema:** en creación, si la placa existe y el dueño tiene nombre/DNI, los campos quedan `readOnly`, pero `#btn-consultar-dni` sigue activo. `consultarDni.js` asigna `.value` aunque el campo sea `readOnly`; en edición/confirmación no hay gate y el botón siempre está activo.

**Fix:**
- En `verificacion-placa.js`, guardar una referencia a `#btn-consultar-dni` y:
  - `encontrada` con nombre o DNI → `btn.disabled = true` y nota «Los datos del dueño son los registrados».
  - `encontrada` cliente fantasma o `noEncontrada` → `btn.disabled = false`.
  - `pendiente` → `btn.disabled = true` (si el fieldset no lo cubre).
- En edición/confirmación, deshabilitar el botón cuando la placa ya existe con dueño identificado, o aplicar el mismo gate visual.
- El servidor sigue siendo la última defensa: `duenoVerificado()` rechaza datos que no coinciden.

**Archivos:** `resources/js/utils/verificacion-placa.js`, `resources/js/buscador-placa.js`, vistas de ticket.

---

### P1-2. Corregir el texto de la API de placa

**Problema:** `buscador-placa.js` muestra «Informativo: no se guarda hasta confirmar el ticket». Desde la implementación, `obtenerVehiculo(..., true)` guarda los datos **al registrar el ticket** (no al confirmar).

**Fix:** cambiar el texto a «Se guardará al registrar el ticket. Los datos locales no se sobrescriben.»

---

### P1-3. Decidir la consulta automática de placa

**Problema:** el flujo deseado dice «si la placa no existe, se pasa a consultar la API». Hoy el botón «Consultar datos (API)» sigue siendo manual; el servidor consulta y guarda al guardar, pero el operador no ve los datos antes.

**Fix (opción recomendada):** al recibir `noEncontrada` en `buscador-placa.js`, ejecutar una sola vez `btnApi.click()` o la función de consulta, mostrar el resumen y mantener el botón para reintentos. Evitar dobles llamadas si el operador pulsa el botón.

---

### P1-4. Normalizar nombres de Google/registro

**Problema:** `GoogleController` trunca a 50 pero no elimina dígitos/símbolos; `RegistroController` sí valida solo letras. Un nombre de Google como `Juan 2` puede crear un `Cliente` que luego el `SOLO_LETRAS_RULE` del ticket rechaza al editar.

**Fix:**
- En `GoogleController::nombreDesdeClaims()`, aplicar `DataNormalizer::normalizarNombre()` y, si queda vacío, usar el fallback del correo.
- En `RegistroController`/`ClienteController`, mantener la regla de letras y `max:50`.
- Verificar que `Cliente::create` nunca reciba un nombre vacío o >50.

---

### P1-5. Throttle en consultas de ticket

**Problema:** `tickets.consultarDni` y `tickets.consultarPlacaApi` no tienen throttle; pueden consumir cuota de las APIs o usarse para enumerar datos.

**Fix:**
```php
Route::get('/consulta-dni', [TicketConsultaController::class, 'consultarDni'])
    ->middleware('throttle:10,1')->name('tickets.consultarDni');

Route::get('/consulta-placa-api', [VehiculoController::class, 'consultarPlaca'])
    ->middleware('throttle:10,1')->name('tickets.consultarPlacaApi');
```
Mantener la ruta estática antes de los `Route::resource`.

---

### P1-6. `ValidationException` del servicio fuera del `try`

**Problema:** `ClienteVehiculoService::obtenerCliente()` lanza `ValidationException` si el nombre está vacío. En los controladores, la validación previa lo evita, pero si otro caller invoca el servicio sin validar, el `catch (\Throwable)` del controlador devuelve un error genérico en lugar de un error de campo.

**Fix:** en los controladores, resolver la validación de nombre antes del `try` (ya ocurre) o capturar `ValidationException` y re-lanzarla antes del `catch` genérico. Documentar que el servicio asume un nombre validado.

---

### P1-7. `ClienteFactory` con nombres de hasta 50

**Problema:** `ClienteFactory` usa `$this->faker->name()`, que puede superar 50 caracteres y fallar contra `clientes.nombre` varchar(50) en MySQL estricto. Los tests pasan porque SQLite no fuerza la longitud, pero es una bomba de tiempo.

**Fix:**
```php
'nombre' => mb_substr($this->faker->firstName(), 0, 50),
```
o un nombre controlado de demostración. Verificar `apellido_paterno`/`apellido_materno` si se agregan al factory.

---

### P1-8. Consistencia visual de `cambio-aceite/create`

**Problema:** la vista usa clases legacy (`border-gray-300`, sin `input-main`), mientras las otras vistas usan el sistema semántico. Los nuevos campos de apellidos/DNI se agregaron con clases mezcladas.

**Fix:** unificar `cambio-aceite/create` al patrón `label-main`/`input-main`/`border-main` de las demás vistas, sin cambiar el layout funcional.

---

## 5. Fixes P2 — decisiones y mejoras

| Tema | Decisión actual | Fix si se cambia |
|---|---|---|
| Listar vehículos al buscar DNI | No se listan (decisión aprobada) | Añadir `vehiculos` a `ClienteConsultaService::porDni()` y un selector en el ticket |
| Deduplicar clientes por nombre/teléfono | Fuera de alcance | Agregar búsqueda por nombre/teléfono antes de crear un cliente sin DNI |
| Cache de API de placa | No implementado | Cache corto por placa o reutilizar la respuesta de la UI en hidden inputs |
| Cambio de placa con tickets | Bloqueado por FK | Implementar actualización FK-safe si el negocio lo requiere |
| Auditoría histórica con placas antiguas | Inmutable | No reescribir; documentar el formato de la época |

---

## 6. Plan de pruebas por fix

- **P0-1:** ticket de `YCM079` muestra el nombre real; edición/confirmación sin error de placa.
- **P0-2:** intentar cambiar la placa de un vehículo con lavado/cambio → error de validación `placa`; sin cambios.
- **P0-3:** `data:clean` no altera placas ni falla con FKs.
- **P0-4:** consultas de auditoría devuelven 0 placas con guion; si hay, el script las actualiza sin tocar correlativos.
- **P0-5:** `VehiculoSeeder` no inserta placas nulas.
- **P1-1:** con placa existente, el botón DNI está deshabilitado; con placa nueva/fantasma, habilitado.
- **P1-2:** la nota de la UI menciona el guardado al registrar.
- **P1-3:** placa nueva dispara una sola consulta API y muestra el resumen.
- **P1-4:** nombre de Google con dígitos se normaliza o cae al fallback; el ticket puede editar al cliente.
- **P1-5:** 11 solicitudes seguidas a `/consulta-dni` → 429.
- **P1-6:** un servicio invocado sin nombre lanza `ValidationException` de campo, no error genérico.
- **P1-7:** factory no genera nombres >50.
- **P1-8:** `npm run build` y vista de creación sin regresiones visuales.

---

## 7. Orden sugerido

1. **P0-1** (datos) y **P0-4** (auditoría) en una ventana de mantenimiento.
2. **P0-2/P0-3/P0-5** (integridad de placa).
3. **P1-1/P1-2/P1-3** (UX del ticket).
4. **P1-4/P1-5/P1-6/P1-7** (normalización/seguridad).
5. **P1-8** (UI).
6. Suite completa, `npm run test`, `npm run build`, `vendor/bin/pint`.

> Antes de tocar datos: backup de `clientes`, `vehiculos`, `lavados`, `cambio_aceites` y `movimientos_kardex`.
