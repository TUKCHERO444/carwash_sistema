# Requirements Document — verificacion-placa-tickets

> **Actualización 2026-11-30:** la spec `.kiro/specs/flujo-cliente-tickets/` extiende esta regla a edición, confirmación y actualización de ticket, y agrega nombre obligatorio, consulta DNI, nombre completo en tres columnas, placa canónica sin guion y persistencia de la API de placa. Donde esta spec decía “fuera de alcance” para `update`, `procesarConfirmacion` y `actualizarTicket`, ahora aplica la nueva spec.

- **Estado:** implementada (2026-11-07).
- **Fecha:** 2026-11-07.
- **Módulos:** `lavados`, `cambio-aceite`, `clientes`, `vehiculos`.
- **Workflow:** `requirements-first`.
- **Specs relacionadas:** `lavados` (implícita en `ingresos-module`), `.kiro/specs/cambio-aceite/`, `.kiro/specs/clientes-crud/`, `.kiro/specs/vehiculos-crud/`.
- **Documento de alcance previo:** `docs/alcance-flujo-mixto-clientes-vehiculos.md` (desactualizado; se corrige como parte de esta feature).

---

## Introduction

Los formularios de creación de tickets —`lavados/create` y `cambio-aceite/create`— piden una placa y, opcionalmente, nombre, DNI y teléfono del cliente. Al guardar, el backend hace un upsert compartido en `App\Services\ClienteVehiculoService`:

- `obtenerCliente()` busca por DNI y, si no hay DNI, **siempre crea un cliente nuevo**.
- `obtenerVehiculo()` hace `update(['cliente_id' => …])` si la placa ya existe.

Ese diseño permite tres accidentes reales, reproducidos contra la base local con una transacción y rollback:

| Caso | Entrada | Resultado actual |
|---|---|---|
| A | Placa existente + nombre distinto + sin DNI | Crea un cliente nuevo y **reasigna** el vehículo al nuevo cliente. |
| B | Placa existente + DNI existente + nombre distinto | **Sobrescribe** el nombre del titular con el nombre enviado. |
| C | Placa existente + ticket sin datos de cliente | Crea un **cliente fantasma** y reasigna el vehículo. |

El buscador de placa (`resources/js/buscador-placa.js`) ya existe en las tres vistas de ticket y permite consultar el vehículo/cliente antes de guardar, pero **es opcional**: el operador puede escribir la placa y guardar sin pulsar «Buscar cliente». Además, el backend no valida que la verificación se haya realizado.

Esta feature convierte la verificación en un **paso obligatorio en creación** y añade una **protección de servidor en los dos `store`** para que, si la placa ya existe, se use al dueño actual en lugar de duplicar el cliente o reasignar el vehículo. Aplica **solo a creación**; edición, confirmación y los demás puntos de escritura quedan fuera de alcance.

---

## Glossary

- **Verificación de placa:** consulta a `GET /clientes/buscar-por-placa` que devuelve el vehículo y su cliente, o confirma que la placa no está registrada.
- **Gate de verificación:** bloqueo de todos los campos del ticket hasta que la verificación termine.
- **Datos canónicos:** nombre, DNI y teléfono que devuelve la verificación y que pertenecen al dueño actual del vehículo.
- **Dueño actual:** `Cliente` asociado a `vehiculos.cliente_id` para la placa consultada.
- **Cliente fantasma:** cliente existente sin `nombre` y sin `dni`.
- **Ticket:** registro de `lavados` o `cambio_aceites` en estado `pendiente`.
- **Store:** acción `LavadoController::store` o `CambioAceiteController::store`.
- **Puntos de escritura fuera de alcance:** `LavadoController::update`, `LavadoController::procesarConfirmacion`, `CambioAceiteController::update`, `CambioAceiteController::procesarConfirmacion`, `CambioAceiteController::actualizarTicket`.

---

## Requirements

### Requirement 1: Verificación obligatoria en los formularios de creación

**User Story:** Como operador de caja, quiero que el sistema me obligue a verificar la placa antes de llenar el ticket, para no duplicar clientes ni mover vehículos por error.

#### Acceptance Criteria

1. THE Sistema SHALL mostrar el campo `placa` y las opciones de búsqueda antes que cualquier otro campo editable del ticket en `lavados/create` y `cambio-aceite/create`.
2. WHILE no exista una verificación vigente, THE Sistema SHALL mantener deshabilitados todos los campos del ticket, incluido el botón de envío.
3. WHEN el usuario escriba una placa con formato válido, THE Sistema SHALL habilitar el botón «Buscar cliente».
4. WHEN la búsqueda termine con vehículo **encontrado** o **no encontrado**, THE Sistema SHALL habilitar los campos del ticket.
5. WHEN la búsqueda falle por error de red o de servidor, THE Sistema SHALL mantener los campos bloqueados y mostrar un aviso de reintento.
6. WHEN el usuario modifique la placa después de una verificación, THE Sistema SHALL volver a bloquear los campos y limpiar los datos de cliente autocompletados.
7. THE Sistema SHALL impedir el envío del formulario mientras no exista una verificación vigente, incluso si el usuario fuerza el estado del DOM.
8. THE Sistema SHALL ocultar el botón «Continuar registro» en las vistas de creación; la verificación es el paso que habilita el resto del formulario.
9. IF la página se recarga tras un error de validación, THEN THE Sistema SHALL reverificar automáticamente la placa conservada en `old('placa')` y habilitar el formulario sin exigir un clic adicional en «Buscar cliente».
10. THE Sistema SHALL mantener visible el mensaje de bloqueo mientras la verificación esté pendiente.

---

### Requirement 2: Datos canónicos y solo lectura cuando el vehículo existe

**User Story:** Como administrador, quiero que al encontrar un vehículo se muestren los datos de su dueño real y no se puedan alterar desde el ticket, para evitar que se sobrescriba al titular.

#### Acceptance Criteria

1. WHEN la búsqueda encuentre el vehículo, THE Sistema SHALL rellenar `nombre`, `dni` y `telefono` con los datos del dueño actual.
2. THE Sistema SHALL mostrar el resumen de vehículo/cliente y el estado «Vehículo verificado».
3. WHILE el vehículo esté verificado y el dueño tenga `nombre` o `dni`, THE Sistema SHALL mantener `nombre`, `dni` y `telefono` en solo lectura.
4. IF el dueño actual es un cliente fantasma, THEN THE Sistema SHALL permitir completar `nombre`, `dni` y `telefono` y mostrar una nota explicativa.
5. THE Sistema SHALL impedir el cambio de dueño desde los formularios de creación; ese cambio se realiza en los módulos Clientes/Vehículos.
6. WHEN la búsqueda no encuentre el vehículo, THE Sistema SHALL habilitar `nombre`, `dni` y `telefono` para el alta.
7. THE Sistema SHALL no rellenar ni modificar campos que el usuario no haya habilitado como editables.

---

### Requirement 3: Protección del backend en los dos `store`

**User Story:** Como administrador, quiero que el servidor rechace o corrija cualquier intento de duplicar un cliente o reasignar un vehículo desde la creación de tickets, incluso si se salta la interfaz.

#### Acceptance Criteria

1. WHEN llegue un `store` de lavado o de cambio de aceite, THE Sistema SHALL consultar si la placa ya existe antes de crear o actualizar el cliente.
2. IF la placa existe y el dueño tiene DNI y el DNI enviado coincide, THEN THE Sistema SHALL usar al dueño actual y no crear un cliente nuevo.
3. IF la placa existe y el dueño no tiene DNI pero el nombre normalizado coincide, THEN THE Sistema SHALL usar al dueño actual y no crear un cliente nuevo.
4. IF la placa existe y los datos enviados no coinciden con el dueño, THEN THE Sistema SHALL rechazar la operación con un error de validación en `placa` y no modificar ningún dato.
5. IF la placa existe con un cliente fantasma, THEN THE Sistema SHALL completar únicamente los campos vacíos de ese mismo cliente, sin crear otro.
6. IF la placa no existe, THEN THE Sistema SHALL crear cliente y vehículo con el flujo actual.
7. THE Sistema SHALL guardar en el ticket el `cliente_id` del dueño actual y el `vehiculo_id` de la placa, sin reasignar el vehículo.
8. THE Sistema SHALL mantener intactos `LavadoController::update`, `LavadoController::procesarConfirmacion`, `CambioAceiteController::update`, `CambioAceiteController::procesarConfirmacion` y `CambioAceiteController::actualizarTicket`.
9. THE Sistema SHALL no requerir cambios de esquema, migraciones ni datos.
10. THE Sistema SHALL mostrar el error de validación en el bloque `@error('placa')` existente.

---

### Requirement 4: Cliente fantasma

**User Story:** Como operador, quiero poder completar los datos de un cliente que existe pero no tiene nombre ni DNI, sin que se cree un registro nuevo.

#### Acceptance Criteria

1. WHEN la verificación encuentre un vehículo cuyo dueño no tiene `nombre` ni `dni`, THE Sistema SHALL habilitar `nombre`, `dni` y `telefono` con una nota.
2. WHEN se guarde el ticket, THE Sistema SHALL actualizar ese mismo cliente con los datos enviados.
3. THE Sistema SHALL no sobrescribir campos que el cliente ya tenga completos.
4. IF el cliente fantasma no recibe datos, THEN THE Sistema SHALL guardar el ticket con ese cliente sin crear otro.

---

### Requirement 5: No regresión y alcance

**User Story:** Como responsable del sistema, quiero que la mejora no altere los flujos existentes fuera de la creación de tickets.

#### Acceptance Criteria

1. THE Sistema SHALL mantener sin cambios el comportamiento de `lavados/edit`, `lavados/confirmar`, `cambio-aceite/edit` y `cambio-aceite/confirmar`.
2. THE Sistema SHALL mantener el callback del buscador como opcional; sin callback, el módulo compartido se comporta igual que hoy.
3. THE Sistema SHALL no modificar rutas, permisos ni la regla de rutas estáticas antes de los `Route::resource`.
4. THE Sistema SHALL mantener las convenciones de UI, modo oscuro y zona horaria (`America/Lima`).
5. THE Sistema SHALL no alterar la lógica de caja, pagos, totales ni auditoría.

---

### Requirement 6: Pruebas y documentación

**User Story:** Como desarrollador, quiero pruebas que demuestren que ya no se duplican clientes ni se reasignan vehículos, y documentación que explique el flujo.

#### Acceptance Criteria

1. THE Sistema SHALL incluir tests Feature para `LavadoController::store` que cubran: placa nueva, placa existente sin DNI, placa existente con DNI, datos que no coinciden y cliente fantasma.
2. THE Sistema SHALL incluir los mismos tests para `CambioAceiteController::store`.
3. THE Sistema SHALL mantener `npm run test` y `npm run build` sin errores nuevos.
4. THE Sistema SHALL actualizar `docs/alcance-flujo-mixto-clientes-vehiculos.md` para reflejar `ClienteVehiculoService`, la tabla `vehiculos` y el nuevo gate.
5. THE Sistema SHALL documentar en `.kiro/specs/verificacion-placa-tickets/` los requisitos, el diseño y las tareas.

---

## Fuera de alcance

- Cambio de dueño desde creación (se hace en Clientes/Vehículos).
- Edición y confirmación de lavados.
- Edición, confirmación y actualización de ticket de cambio de aceite.
- Deduplicación global de clientes por nombre/teléfono.
- Cambios de esquema, migraciones o normalización masiva de datos.
- Reemplazo del buscador de placa por búsqueda automática o por DNI.
