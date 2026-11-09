# Alcance: flujo mixto de registro de clientes y vehículos desde lavados y cambio de aceite

- **Estado:** flujo mixto implementado. La **verificación obligatoria de placa** está implementada (2026-11-07) según `.kiro/specs/verificacion-placa-tickets/`.
- **Fecha:** 2026-09-22 (original); actualizado el 2026-11-07.
- **Módulos:** `lavados`, `cambio-aceite`, `clientes`, `vehiculos`, `tipos-vehiculo`.
- **Specs de referencia:** `.kiro/specs/ingresos-module`, `.kiro/specs/ingresos-confirmacion`, `.kiro/specs/cambio-aceite`, `.kiro/specs/cambio-aceite-confirmacion`, `.kiro/specs/clientes-crud`, `.kiro/specs/vehiculos-crud`, **`.kiro/specs/verificacion-placa-tickets/`**.

## 1. Objetivo

Permitir registrar clientes y vehículos **sin salir de los paneles de lavado y cambio de aceite**, es decir, un flujo mixto donde el operador da de alta o reutiliza un cliente/vehículo al crear el ticket, en lugar de obligarlo a ir al panel dedicado de `clientes` o `vehiculos`.

## 2. Veredicto

El flujo mixto **existe**, pero el upsert actual **no garantiza la ausencia de duplicados**. `ClienteVehiculoService::obtenerCliente()` crea un cliente nuevo siempre que no reciba DNI, y `obtenerVehiculo()` reasigna el vehículo al cliente resuelto. Eso produce, en el camino normal:

- cliente duplicado cuando la placa ya existe y el dueño no tiene DNI;
- sobrescritura del nombre cuando el DNI coincide pero el nombre enviado es distinto;
- cliente fantasma cuando el ticket no trae datos.

La spec `.kiro/specs/verificacion-placa-tickets/` define el gate de verificación en creación y la guardia de servidor en los dos `store` para corregirlo. Los flujos de edición y confirmación quedan fuera de esa spec y conservan el comportamiento actual.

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

El flujo mixto ya opera en los seis formularios, pero el upsert actual no es seguro cuando falta el DNI. La spec `.kiro/specs/verificacion-placa-tickets/` convierte la verificación en un paso obligatorio en creación y blinda los dos `store` para que una placa existente use al dueño actual. Los flujos de edición y confirmación quedan como evolución posterior.
