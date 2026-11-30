# Requirements Document — flujo-cliente-tickets

- **Estado:** implementada (2026-11-30).
- **Fecha:** 2026-11-30.
- **Módulos:** `lavados`, `cambio-aceite`, `clientes`, `vehiculos`, `tickets`.
- **Workflow:** `requirements-first`.
- **Specs relacionadas:** `verificacion-placa-tickets`, `clientes-crud`, `vehiculos-crud`, `ingresos-module`, `cambio-aceite`.
- **Spec que reemplaza parcialmente:** `verificacion-placa-tickets` (su alcance era solo creación; esta feature extiende la regla a edición/confirmación y agrega DNI, nombre completo, placa canónica y garantía en BD).

---

## Introduction

El flujo actual de tickets (`lavados` y `cambio-aceite`) cubre solo una parte del flujo de cliente:

- Busca la placa en local y devuelve los datos del dueño si existe.
- Si la placa no existe, permite el alta, pero la consulta a la API de placa es manual y sus datos **no se guardan**.
- El nombre del cliente es **opcional**; sin nombre ni DNI se puede crear un cliente fantasma.
- No hay forma de buscar un cliente por DNI desde el ticket.
- El DNI API devuelve nombres y apellidos, pero el ticket solo guarda `nombre`.
- Editar/confirmar tickets no tiene la protección de dueño de los `store` y puede duplicar clientes.
- Las placas conviven con y sin guion (`ABC-123` y `ABC123`).
- `clientes.nombre` es nullable en BD.

Esta feature define y unifica la regla del flujo de cliente para los tickets, con estas decisiones aprobadas:

| Decisión | Valor aprobado |
|---|---|
| Nombre | **Siempre obligatorio** |
| Nombre completo | **Tres columnas:** `nombre`, `apellido_paterno`, `apellido_materno` |
| Placa canónica | **Sin guion:** `ABC123` |
| Búsqueda por DNI | **Solo datos del cliente** (sin listar vehículos) |
| Alcance de la regla | **Los 7 puntos de escritura** (crear, editar, confirmar, actualizar ticket) |
| Garantía | **Aplicación + BD** (limpiar nombres nulos y aplicar `NOT NULL`/`CHECK`) |
| Token de APIs | **Configurado** en `.env` (`VEHICLE_API_TOKEN`) |

---

## Glossary

- **Ticket:** registro de `lavados` o `cambio_aceites` en estado `pendiente` o `confirmado`.
- **Puntos de escritura:** `LavadoController::store`, `LavadoController::update`, `LavadoController::procesarConfirmacion`, `CambioAceiteController::store`, `CambioAceiteController::update`, `CambioAceiteController::procesarConfirmacion`, `CambioAceiteController::actualizarTicket`.
- **Placa canónica:** placa en mayúsculas, sin espacios ni guiones (`ABC123`).
- **Dueño actual:** `Cliente` asociado a `vehiculos.cliente_id` para una placa.
- **Cliente fantasma:** cliente existente sin `nombre`, sin `dni` y sin teléfono.
- **Consulta DNI:** búsqueda local por `clientes.dni`; si no existe, consulta a `DniApiService`.
- **Datos canónicos:** nombre, apellidos, DNI y teléfono que pertenecen al dueño actual de la placa.
- **Nombre completo:** concatenación de `nombre` + `apellido_paterno` + `apellido_materno` (accessor `Cliente::nombre_completo`).

---

## Requirements

### Requirement 1: Nombre obligatorio en todos los tickets

**User Story:** Como administrador, quiero que ningún ticket cree o actualice un cliente sin nombre, para que siempre exista al menos un dato identificable aunque no haya DNI.

#### Acceptance Criteria

1. WHEN se envíe cualquiera de los 7 puntos de escritura, THE Sistema SHALL exigir `nombre` no vacío.
2. THE Sistema SHALL validar `nombre` con `max:50` y la regla `SOLO_LETRAS_RULE` (letras con acentos y ñ, espacios internos simples).
3. THE Sistema SHALL aceptar nombres con acentos y ñ y SHALL rechazar dígitos, símbolos, espacios dobles, espacios externos y cadenas vacías.
4. IF falta `nombre`, THEN THE Sistema SHALL responder con error de validación en `nombre` y SHALL NOT crear ni actualizar cliente, vehículo ni ticket.
5. IF la placa existe y su dueño tiene nombre, THEN THE Sistema SHALL precargar el nombre del dueño y mantenerlo en solo lectura.
6. IF el dueño es un cliente fantasma, o tiene DNI pero no nombre, THEN THE Sistema SHALL permitir completar `nombre` y apellidos.
7. THE Sistema SHALL guardar el nombre en `clientes.nombre`; el nombre no vive en la tabla del ticket.
8. Las vistas `lavados/create`, `lavados/edit`, `lavados/confirmar`, `cambio-aceite/create`, `cambio-aceite/edit` y `cambio-aceite/confirmar` SHALL mostrar el nombre como obligatorio (`*`/`required`) y SHALL eliminar la etiqueta «(opcional)».
9. THE Sistema SHALL mantener el error de `nombre` visible tanto en el bloque de errores del campo como en el resumen de validación cuando corresponda.
10. THE Sistema SHALL NOT permitir que un ticket existente quede con un cliente sin nombre como consecuencia de una edición o confirmación.

---

### Requirement 2: Búsqueda de cliente por DNI

**User Story:** Como operador, quiero ingresar un DNI y buscar al cliente para reutilizar sus datos y evitar duplicados.

#### Acceptance Criteria

1. WHEN el operador ingrese un DNI de 8 dígitos en un ticket, THE Sistema SHALL ofrecer la acción «Buscar cliente».
2. THE Sistema SHALL validar el DNI con `digits:8` y `regex:/^[0-9]{8}$/`; un DNI inválido SHALL responder 422.
3. THE Sistema SHALL buscar primero en `clientes.dni`.
4. IF el DNI existe localmente, THEN THE Sistema SHALL devolver `numero`, `nombres`, `apellido_paterno`, `apellido_materno`, `nombre_completo`, `telefono` y `registrado = true`.
5. IF el DNI no existe localmente, THEN THE Sistema SHALL consultar `DniApiService`.
6. IF la API devuelve datos, THEN THE Sistema SHALL devolver `nombres`, `apellido_paterno`, `apellido_materno` y `nombre_completo` (sin `registrado` o con `registrado = false`).
7. IF la API falla o no está configurada, THEN THE Sistema SHALL NOT bloquear el ticket; el operador SHALL poder completar el nombre manualmente (sigue siendo obligatorio).
8. THE Sistema SHALL autocompletar solo los campos vacíos (`nombre`, `apellido_paterno`, `apellido_materno`, `telefono`) y SHALL NOT sobrescribir datos ya escritos por el operador.
9. THE Sistema SHALL exponer la consulta para tickets bajo el permiso `acceso-ventas` (no SHALL exigir `acceso-clientes` ni `acceso-vehiculos`).
10. IF la placa ya existe, THEN los datos del dueño actual SHALL ser la fuente de verdad y la consulta DNI SHALL NOT cambiar el dueño del vehículo.
11. IF la placa es nueva y el DNI existe, THEN al guardar THE Sistema SHALL reutilizar ese cliente y SHALL agregar el vehículo a su lista (un cliente puede tener 1 o muchos vehículos).
12. La respuesta de la consulta DNI SHALL NOT incluir la lista de vehículos en esta iteración (decisión aprobada); el vehículo se identifica por la placa.
13. THE Sistema SHALL no exponer el DNI en logs de aplicación ni en mensajes de error públicos.

---

### Requirement 3: Nombre completo en tres columnas

**User Story:** Como administrador, quiero que los nombres y apellidos que devuelve la API de DNI queden guardados de forma estructurada y se muestren completos en los tickets.

#### Acceptance Criteria

1. THE Sistema SHALL guardar `nombre`, `apellido_paterno` y `apellido_materno` en `clientes`.
2. WHEN la consulta DNI devuelva datos, THE Sistema SHALL mapear `nombres` → `nombre`, `apellido_paterno` → `apellido_paterno` y `apellido_materno` → `apellido_materno`.
3. THE Sistema SHALL validar los apellidos con `max:50` y `SOLO_LETRAS_RULE` cuando se envíen.
4. Los apellidos SHALL ser opcionales; solo `nombre` es obligatorio.
5. Las vistas de ticket (`index`, `show`, `ticket`, tarjetas y filas) SHALL mostrar `cliente->nombre_completo` en lugar de `cliente->nombre`.
6. Las vistas de edición/confirmación SHALL precargar `nombre`, `apellido_paterno` y `apellido_materno` por separado.
7. THE Sistema SHALL NOT crear una columna `nombre_completo` en BD; se usa el accessor existente `Cliente::nombre_completo`.

---

### Requirement 4: Placa canónica sin guion

**User Story:** Como administrador, quiero que una misma placa se guarde y se busque siempre igual, para que `ABC-123` y `ABC123` no generen vehículos duplicados.

#### Acceptance Criteria

1. THE Sistema SHALL definir como placa canónica la cadena en mayúsculas, sin espacios ni guiones (`ABC123`).
2. WHEN el operador escriba `ABC-123`, `abc 123` o `ABC123`, THE Sistema SHALL normalizar a `ABC123` antes de validar, buscar y guardar.
3. `Vehiculo::normalizarPlaca()` SHALL eliminar espacios y guiones y convertir a mayúsculas.
4. `resources/js/buscador-placa.js::normalizarPlaca()` SHALL aplicar la misma regla que el backend.
5. `VehiculoApiService` SHALL consultar la API con la placa canónica.
6. Una migración SHALL actualizar `vehiculos.placa`, `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id` a la forma canónica.
7. La migración SHALL verificar colisiones antes de actualizar y SHALL fallar con un mensaje explícito si dos placas quedan iguales al quitar el guion.
8. La migración SHALL ser reversible en estructura (FKs) y SHALL documentar que la forma con guion no se reconstruye automáticamente.
9. THE Sistema SHALL actualizar fixtures, seeders y tests que usen `ABC-123` para que usen la placa canónica.
10. THE Sistema SHALL mantener la validación de 6-7 caracteres alfanuméricos; el guion escrito por el usuario SHALL aceptarse como entrada y SHALL normalizarse, no almacenarse.
11. Todo seeder o factory que cree `vehiculos.placa` o asigne `lavados.vehiculo_id`/`cambio_aceites.vehiculo_id` SHALL usar la placa canónica, sin guion.
12. `HistorialIaSeeder` SHALL generar placas sin guion; `VehiculoSeeder` SHALL seguir usando `DataNormalizer::normalizarPlaca`; `LavadoSeeder`, `CambioAceiteSeeder`, `HistorialIaCambiosSeeder` y `KardexSeeder` SHALL leer placas ya canónicas de `vehiculos`.
13. Los datos de demostración SHALL quedar consistentes con las FKs de `vehiculos.placa`; ninguna semilla SHALL insertar `vehiculo_id` con guion cuando la placa almacenada no lo tenga.

---

### Requirement 5: Persistencia de los datos de la API de placa

**User Story:** Como administrador, quiero que los datos del vehículo que devuelve la API se guarden al registrar el ticket, no solo se muestren.

#### Acceptance Criteria

1. WHEN la placa no exista localmente y se registre el ticket, THE Sistema SHALL consultar la API vehicular desde el servidor.
2. IF la API devuelve datos, THEN THE Sistema SHALL guardar `marca`, `modelo`, `serie`, `color`, `motor` y `vin` en `vehiculos`.
3. IF el vehículo ya existe localmente, THE Sistema SHALL priorizar los datos locales y SHALL completar únicamente los campos vacíos con la API cuando se solicite el enriquecimiento.
4. THE Sistema SHALL NOT sobrescribir datos existentes del vehículo.
5. IF la API falla, no está configurada o no encuentra la placa, THEN THE Sistema SHALL guardar la placa y el vínculo con el cliente sin bloquear el ticket.
6. La consulta de placa de la UI SHALL seguir siendo informativa; el guardado autoritativo SHALL ocurrir en el servidor al registrar el ticket.
7. La nota de la UI «no se guarda hasta confirmar el ticket» SHALL corregirse para reflejar que los datos se guardan al registrar el ticket.

---

### Requirement 6: Protección del dueño en los 7 puntos de escritura

**User Story:** Como administrador, quiero que editar o confirmar un ticket no duplique clientes ni reasigne vehículos.

#### Acceptance Criteria

1. WHEN llegue cualquiera de los 7 puntos de escritura, THE Sistema SHALL resolver la placa y, si ya existe, SHALL validar al dueño antes de tocar `clientes` o `vehiculos`.
2. IF la placa existe y el dueño tiene DNI y el DNI enviado coincide, THEN THE Sistema SHALL usar al dueño actual.
3. IF la placa existe y el dueño no tiene DNI pero el nombre normalizado coincide, THEN THE Sistema SHALL usar al dueño actual.
4. IF la placa existe y los datos enviados no coinciden, THEN THE Sistema SHALL rechazar la operación con error en `placa` y SHALL NOT modificar ningún dato.
5. IF la placa existe con un cliente fantasma, THEN THE Sistema SHALL completar únicamente los campos vacíos de ese mismo cliente.
6. IF la placa no existe y el DNI existe, THEN THE Sistema SHALL reutilizar el cliente del DNI y SHALL crear el vehículo vinculado a él.
7. IF la placa no existe y el DNI no existe o no se envía, THEN THE Sistema SHALL crear el cliente con el nombre obligatorio y el vehículo.
8. THE Sistema SHALL aplicar la misma guardia en `LavadoController::update`, `LavadoController::procesarConfirmacion`, `CambioAceiteController::update`, `CambioAceiteController::procesarConfirmacion` y `CambioAceiteController::actualizarTicket`.
9. THE Sistema SHALL NOT duplicar clientes ni reasignar vehículos al editar o confirmar un ticket de un cliente sin DNI.
10. Los errores de placa SHALL mostrarse en `@error('placa')`; los de nombre en `@error('nombre')`.

---

### Requirement 7: Estandarización del flujo de cliente

**User Story:** Como administrador, quiero que los datos del cliente y del vehículo se guarden normalizados y consistentes en todos los módulos.

#### Acceptance Criteria

1. THE Sistema SHALL usar `DataNormalizer` para normalizar DNI, teléfono y nombres al guardar desde tickets y desde los módulos de clientes/vehículos.
2. Los DNI SHALL guardarse como 8 dígitos; los teléfonos como 9 dígitos.
3. Los nombres y apellidos SHALL guardarse sin espacios externos, sin espacios dobles y sin símbolos no permitidos.
4. Las placas SHALL guardarse en la forma canónica del Requisito 4.
5. La validación de longitud SHALL ser consistente con la BD: `nombre` y apellidos `max:50`.
6. THE Sistema SHALL NOT confiar en la normalización del navegador; el servidor SHALL normalizar y validar.
7. Los flujos de registro público y Google SHALL respetar el límite de 50 y la regla de nombres, o SHALL truncar/ajustar los datos antes de crear el `Cliente`.

---

### Requirement 8: Garantía a nivel de base de datos

**User Story:** Como administrador, quiero que la base de datos impida clientes sin nombre después de limpiar los datos existentes.

#### Acceptance Criteria

1. Antes de aplicar la restricción, THE Sistema SHALL identificar los `clientes` con `nombre` nulo o vacío y SHALL reportar sus IDs, vehículos y tickets.
2. La limpieza SHALL ser explícita y no destructiva por defecto: los clientes sin relaciones podrán eliminarse o completarse; los que tengan tickets/vehículos SHALL completarse.
3. La migración SHALL verificar que no queden nombres nulos/vacíos y SHALL fallar con un mensaje claro si aún existen.
4. `clientes.nombre` SHALL quedar `NOT NULL` con longitud 50.
5. En MySQL 8.0.16+ SHALL agregarse, si es posible, un `CHECK` que impida `nombre = ''`; en SQLite de tests bastará `NOT NULL` más la validación de aplicación.
6. La migración SHALL ser reversible en estructura y SHALL documentar que los datos limpiados no se restauran automáticamente.
7. Los seeders y factories SHALL crear siempre clientes con nombre.

---

### Requirement 9: Rutas y permisos

**User Story:** Como operador de tickets, quiero usar la consulta DNI sin depender de permisos de clientes o vehículos.

#### Acceptance Criteria

1. La ruta de consulta DNI para tickets SHALL declararse antes de los `Route::resource`.
2. La ruta SHALL estar bajo el middleware `permission:acceso-ventas`.
3. No SHALL crear un permiso nuevo; se reutiliza `acceso-ventas`.
4. Un usuario sin permiso SHALL recibir 403; un usuario no autenticado SHALL ser redirigido al login.
5. La ruta de consulta de placa existente (`tickets.consultarPlacaApi`) SHALL mantenerse bajo `acceso-ventas`.
6. El token de las APIs SHALL permanecer solo en el servidor; nunca en Blade, Vite ni respuestas JSON.

---

### Requirement 10: Pruebas y documentación

**User Story:** Como desarrollador, quiero pruebas que demuestren el flujo completo y documentación que lo explique.

#### Acceptance Criteria

1. THE Sistema SHALL incluir tests Feature para los 7 puntos de escritura: nombre faltante, nombre válido, placa nueva, placa existente sin DNI, placa existente con DNI, datos que no coinciden y cliente fantasma.
2. THE Sistema SHALL incluir tests de la consulta DNI: local, API mockeada, DNI inválido, sin permiso y API caída.
3. THE Sistema SHALL incluir tests de la API de placa: datos guardados en `vehiculos`, API caída sin bloquear y no sobrescritura.
4. THE Sistema SHALL incluir tests de placa canónica: normalización PHP, normalización JS y migración/colisiones.
5. THE Sistema SHALL incluir tests de nombre completo: tres columnas guardadas y `nombre_completo` visible en tickets.
6. THE Sistema SHALL incluir un test de la restricción `clientes.nombre NOT NULL`.
7. THE Sistema SHALL actualizar `tests/js/buscar-placa.property.test.js` y los fixtures que usen `ABC-123`.
8. THE Sistema SHALL actualizar la spec `verificacion-placa-tickets` para indicar que edición/confirmación ya están cubiertas por esta feature.
9. THE Sistema SHALL actualizar `docs/alcance-flujo-mixto-clientes-vehiculos.md`.
10. THE Sistema SHALL incluir un test que verifique que los seeders/factories generan placas canónicas y que no insertan `vehiculo_id` con guion.
11. THE Sistema SHALL pasar `vendor/bin/pint`, `npm run test`, `npm run build` y la suite PHP completa.

---

## Fuera de alcance

- Listar los vehículos del cliente en la respuesta de consulta DNI (decisión: solo datos del cliente).
- Rediseñar `DniApiService` o `VehiculoApiService` (solo se consumen).
- Cambiar caja, pagos, totales, auditoría o la numeración de tickets.
- Modificar el flujo público `/cuenta/*` salvo la consistencia de nombre/longitud indicada en 7.7.
- Deduplicación global de clientes por nombre/teléfono.
- Agregar una columna `nombre_completo` (se usa el accessor).
- Cambiar el diseño de impresión del ticket más allá de mostrar el nombre completo.

---

## Trazabilidad rápida

| Requisito | Puntos principales |
|---|---|
| 1 | `LavadoController`, `CambioAceiteController`, 6 vistas |
| 2 | Nueva consulta DNI para tickets, `DniApiService`, JS |
| 3 | `clientes`, `Cliente::nombre_completo`, vistas de ticket |
| 4 | `Vehiculo::normalizarPlaca`, migración, JS, tests |
| 5 | `ClienteVehiculoService::obtenerVehiculo`, `VehiculoApiService` |
| 6 | 7 puntos de escritura, `duenoVerificado` |
| 7 | `DataNormalizer`, módulos clientes/vehículos |
| 8 | Migración `clientes.nombre`, limpieza de datos |
| 9 | `routes/web.php`, permisos |
| 10 | Tests Feature/JS, documentación |
