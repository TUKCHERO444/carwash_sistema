# Alcance: flujo mixto de registro de clientes y vehículos desde lavados y cambio de aceite

- **Estado:** flujo de cliente implementado (2026-11-30). La **verificación obligatoria de placa** sigue vigente desde `.kiro/specs/verificacion-placa-tickets/`; el nombre obligatorio, DNI, placa canónica y persistencia de API están en `.kiro/specs/flujo-cliente-tickets/`.
- **Fecha:** 2026-09-22 (original); actualizado el 2026-11-30.
- **Módulos:** `lavados`, `cambio-aceite`, `clientes`, `vehiculos`, `tipos-vehiculo`.
- **Specs de referencia:** `.kiro/specs/ingresos-module`, `.kiro/specs/ingresos-confirmacion`, `.kiro/specs/cambio-aceite`, `.kiro/specs/cambio-aceite-confirmacion`, `.kiro/specs/clientes-crud`, `.kiro/specs/vehiculos-crud`, `.kiro/specs/verificacion-placa-tickets`, **`.kiro/specs/flujo-cliente-tickets/`**.

## 1. Objetivo

Permitir registrar clientes y vehículos **sin salir de los paneles de lavado y cambio de aceite**, es decir, un flujo mixto donde el operador da de alta o reutiliza un cliente/vehículo al crear el ticket, en lugar de obligarlo a ir al panel dedicado de `clientes` o `vehiculos`.

## 2. Veredicto

El flujo mixto **existe y está blindado** desde 2026-11-30 (`.kiro/specs/flujo-cliente-tickets/`):

- El **nombre es obligatorio** en los 7 puntos de escritura de tickets.
- La **consulta DNI** (local → API) está disponible en los formularios.
- El **nombre completo** se guarda en `nombre`, `apellido_paterno` y `apellido_materno`.
- La **placa es canónica** (mayúsculas, sin espacios ni guiones) en código, migración, seeders y tests.
- La **API de placa** se persiste en `vehiculos` al registrar el ticket.
- La **guardia de dueño** (`duenoVerificado`) se aplica también en edición, confirmación y actualización de ticket.
- `clientes.nombre` es **NOT NULL** tras limpiar los registros históricos.

Los párrafos siguientes conservan la descripción histórica del flujo y sus límites; la sección 8 resume la implementación vigente.

## 3. Cómo funciona hoy

### 3.1 Paneles dedicados (alta formal)

| Panel | Ruta / permiso | Alta de qué | Búsqueda externa |
|---|---|---|---|
| `clientes` | `resource clientes` (`permission:acceso-clientes`) | Cliente completo (DNI, nombre, apellidos, teléfono) | `clientes.consultarDni` → local → `DniApiService` |
| `vehiculos` | `resource vehiculos` (`permission:acceso-vehiculos`) | Vehículo físico: placa (PK) + `cliente_id` + marca/modelo/color/... | `vehiculos.consultarPlaca` → local → `VehiculoApiService` |
| `tipos-vehiculo` | `resource tipos-vehiculo` (`permission:acceso-tipos-vehiculo`) | Catálogo de tipos con precio (sedán, camioneta…) — **no** es el vehículo del cliente | — |

> `vehiculos` es la tabla del vehículo físico (`Vehiculo`, PK `placa`). El catálogo de tipos es `tipos_vehiculo` (`TipoVehiculo`) y es lo que usa `lavados.tipo_vehiculo_id`.

### 3.2 Paneles de tickets (flujo mixto)

**Formularios** `lavados/create|edit|confirmar` y `cambio-aceite/create|edit|confirmar`:

1. `input#placa` — obligatoria, 6–7 alfanuméricos (normalizada a mayúsculas y sin espacios).
2. `input#nombre`, `input#dni` (8 dígitos), `input#telefono` (9 dígitos) — opcionales.
3. `select#tipo_vehiculo_id` — solo en **lavados**; catálogo `tipos_vehiculo` (obligatorio).
4. `div#cliente-summary-container` — tarjeta con vehículo/cliente verificados y conteos de lavados/cambios de aceite.
5. Botones `#btn-buscar-cliente`, `#btn-consultar-placa-api` y `#btn-continuar-registro`.

No hay `<select>` de clientes existentes, ni botón «nuevo cliente», ni modal de alta: la creación es implícita al guardar.

### 3.3 Mecanismo de alta implícita

- **Búsqueda por placa (por botón, no debounce):** `resources/js/buscador-placa.js` llama a `GET /clientes/buscar-por-placa` (`ClienteController::buscarPorPlaca`, bajo `permission:acceso-ventas`). Si el vehículo existe, autocompleta `#nombre`/`#dni`/`#telefono` **solo si están vacíos** y muestra el resumen con `lavados_count` y `cambios_aceite_count`. Si no existe, muestra el estado «No registrado».
- **Consulta API (informativa):** `GET /consulta-placa-api` (`VehiculoController::consultarPlaca`, también bajo `acceso-ventas`) enriquece el resumen con marca/modelo/color/motor/VIN. Nunca bloquea el formulario.
- **Upsert al guardar:** `LavadoController` y `CambioAceiteController` llaman dentro de `DB::transaction`:
  - `ClienteVehiculoService::obtenerCliente($request)` (`app/Services/ClienteVehiculoService.php:26-48`): si viene DNI, busca por DNI y actualiza; si no existe o **no hay DNI, crea un cliente nuevo** (aunque el nombre ya exista).
  - `ClienteVehiculoService::obtenerVehiculo($placa, $cliente->id, $conApi = false)` (`:55-79`): normaliza la placa y hace upsert por `vehiculos.placa`; si el vehículo existe, **actualiza `cliente_id`** al cliente resuelto.
- **Puntos donde aplica:** `LavadoController@store`, `@update` y `@procesarConfirmacion` (este último con `$conApi = true`); `CambioAceiteController@store`, `@update`, `@procesarConfirmacion` y `@actualizarTicket`.
- **Campos del ticket:** `cliente_id` y `vehiculo_id` (FK string a `vehiculos.placa`); en lavados además `tipo_vehiculo_id`.

### 3.4 Flujo de punta a punta

1. El operador escribe la placa y pulsa «Buscar cliente» (no hay búsqueda automática).
2. Si el vehículo existe, se autocompletan los datos y se muestra el resumen; si no, se registra el alta al guardar.
3. Selecciona tipo de vehículo (solo lavados) y servicios/productos; el precio se calcula en el servidor.
4. Al guardar (`pendiente`): `obtenerCliente` + `obtenerVehiculo` crean o actualizan cliente y vehículo; el ticket guarda `cliente_id` y `vehiculo_id`.
5. Al confirmar (`confirmado`, requiere caja activa vía `CajaService`): mismo upsert con `$conApi = true`, que enriquece el vehículo si la API respondió.
6. **Con la spec implementada:** en creación el formulario arranca bloqueado; la verificación es obligatoria; si la placa existe, el servidor usa al dueño actual y rechaza datos que no coincidan. Si la página vuelve por un error de validación, la placa guardada se reverifica automáticamente y el formulario se habilita sin otro clic. El cambio de dueño se hace desde Clientes/Vehículos.

## 4. Cobertura (qué sí cubre el flujo mixto)

- Alta de **cliente** desde los 6 formularios de tickets (3 de lavado + 3 de cambio de aceite), con o sin DNI.
- Alta de **vehículo físico** por placa, vinculado al cliente del ticket.
- Reutilización por DNI (cliente) y por placa (vehículo).
- Enriquecimiento opcional con APIs externas (`DniApiService` / `VehiculoApiService`), resilientes: si fallan, el formulario no se bloquea.
- Autocompletado y resumen de cliente frecuente sin salir del formulario.
- Paneles dedicados para alta/edición formal y borrado controlado (bloqueado si hay tickets asociados).

## 5. Límites y defectos conocidos

> Los puntos 2, 3, 4, 6 y 8 describen el estado anterior; quedaron resueltos por la actualización 2026-11-30 (sección 8). Los puntos 1, 5 y 7 siguen vigentes.

1. **Sin UI explícita de alta:** no hay modal ni botón «Nuevo cliente/vehículo» que confirme lo que se va a crear. La nueva spec añade un gate, no un modal.
2. **Campos reducidos en tickets:** solo se envían `nombre`, `dni`, `telefono`; `apellido_paterno`/`apellido_materno` no se capturan.
3. **Upsert no idempotente sin DNI:** el mismo nombre puede quedar duplicado y el vehículo reasignado. Es el defecto que corrige la nueva spec en creación.
4. **Sin selector de clientes por nombre/DNI:** la única entrada es placa o DNI escrito a mano.
5. **El catálogo de tipos no se edita desde el ticket:** `tipo_vehiculo_id` exige un `TipoVehiculo` ya creado en `tipos-vehiculo`.
6. **Alcance del gate:** solo `create` de lavados y cambio de aceite. `edit`, `confirmar`, `procesarConfirmacion` y `actualizarTicket` conservan el upsert actual.
7. **Cambio de dueño desde creación:** queda prohibido por diseño; se hace en `vehiculos`/`clientes`.
8. **Clientes fantasma:** la nueva spec permite completar el fantasma encontrado por placa, pero no hace una limpieza global de los existentes.

## 6. Verificación

- `tests/Feature/LavadoCloudinaryTest.php` — `store`/`update` con payload de placa/nombre.
- `tests/Feature/CambioAceiteCloudinaryTest.php` — ídem para cambio de aceite.
- `tests/Feature/ClienteResumenLavadosTest.php` — resumen de frecuencia del buscador.
- `tests/js/buscar-placa.property.test.js` — máquina de estados del buscador.
- **Nuevo (spec):** `tests/Feature/VerificacionPlacaTicketTest.php` — duplicados, reasignación, coincidencia por DNI/nombre, rechazo y cliente fantasma en ambos `store`.

## 7. Conclusión

El flujo de cliente de los tickets quedó implementado el 2026-11-30 según `.kiro/specs/flujo-cliente-tickets/`. La creación, edición, confirmación y actualización de tickets exigen nombre, reutilizan al dueño por DNI o nombre, guardan el nombre completo, canonicalizan la placa y persisten los datos de la API de placa. La base de datos impide clientes sin nombre.

## 8. Actualización 2026-11-30 — flujo implementado

### 8.1 Reglas de cliente

- `nombre` obligatorio en `store`, `update`, `procesarConfirmacion` y `actualizarTicket` de lavados y cambio de aceite (7 puntos).
- `nombre` y apellidos con `max:50` y `SOLO_LETRAS_RULE`; se aceptan acentos y ñ.
- `apellido_paterno` y `apellido_materno` opcionales; se guardan en sus columnas y se muestran con `Cliente::nombre_completo`.
- `ClienteVehiculoService` normaliza DNI, teléfono, nombres y apellidos con `DataNormalizer` y rechaza crear un cliente sin nombre.

### 8.2 Consulta DNI

- Nuevo `ClienteConsultaService::porDni()`: busca en `clientes.dni`; si no existe, consulta `DniApiService`.
- Nuevo `GET /consulta-dni` (`tickets.consultarDni`) bajo `permission:acceso-ventas`.
- Devuelve `numero`, `nombres`, apellidos, `nombre_completo`, `telefono` y `registrado` para clientes locales.
- Los formularios de ticket muestran el botón «Buscar cliente por DNI» y autocompletan solo campos vacíos.
- Decisión vigente: no lista vehículos del cliente; la placa sigue siendo el identificador del vehículo.

### 8.3 Placa canónica

- `Vehiculo::normalizarPlaca()` y `buscador-placa.js::normalizarPlaca()` eliminan espacios y guiones: `ABC-123` → `ABC123`.
- `Vehiculo` tiene un mutator que canonicaliza cualquier escritura del modelo.
- Migración `2026_11_30_000001_canonicalizar_placas.php`: actualiza `vehiculos.placa`, `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id`, con pre-check de colisiones y FKs preservadas.
- `HistorialIaSeeder` genera placas sin guion; `VehiculoSeeder` usa `DataNormalizer::normalizarPlaca`; los seeders de tickets leen la placa de `vehiculos`.
- Tests y fixtures actualizados a placas canónicas.

### 8.4 API de placa

- `ClienteVehiculoService::obtenerVehiculo(..., true)` guarda `marca`, `modelo`, `serie`, `color`, `motor` y `vin` al crear el vehículo.
- Si el vehículo existe, completa solo campos vacíos; nunca sobrescribe datos locales.
- Si la API falla, el ticket se guarda con placa y cliente sin bloquear.

### 8.5 Guardia de dueño en los 7 puntos

- `duenoVerificado()` se aplica en `store`, `update`, `procesarConfirmacion` y `actualizarTicket` de ambos tickets.
- Placa existente: usa al dueño actual y completa solo campos vacíos.
- Datos que no coinciden: error en `placa`, sin cambios.
- Placa nueva con DNI existente: reutiliza el cliente y agrega el vehículo.
- Editar/confirmar un ticket de un cliente sin DNI ya no duplica clientes ni reasigna vehículos.

### 8.6 Base de datos

- `2026_11_30_000002_exigir_nombre_clientes.php` aplica `clientes.nombre NOT NULL` (varchar 50) y `CHECK` de no vacío en MySQL cuando está disponible.
- Antes de la migración se limpiaron los 3 clientes sin nombre de la base local (ids 93, 94 y 95) con el nombre provisional `Cliente sin nombre`; se recomienda corregirlos desde el módulo Clientes. El cliente 94 conserva su vehículo `YCM079` y su lavado confirmado.
- La migración falla con un mensaje claro si quedan nombres nulos en otro entorno.

### 8.7 Verificación

- `tests/Feature/VerificacionPlacaTicketTest.php`: nombre obligatorio en los 7 puntos, placa canónica, persistencia de API, nombre completo, no duplicación al editar sin DNI y render de las vistas create.
- `tests/Feature/TicketsConsultaPlacaApiTest.php`: consulta DNI local/API, DNI inválido, permisos y redirect.
- `tests/js/buscar-placa.property.test.js`: normalización sin guiones.
- Suite completa: **1351 tests**; `npm run test`: **180 tests**; `npm run build` correcto; `vendor/bin/pint` sin errores.
