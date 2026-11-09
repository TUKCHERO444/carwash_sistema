# Documento de Requisitos — Trabajadores con asistencia en lavados y cambios de aceite

**Feature:** `asistencia-trabajadores-lavados-cambio-aceite`
**Estado:** implementado (2026-11-06)
**Workflow:** requirements-first
**Alcance:** integrar el panel de asistencia con los selectores de trabajadores de
los formularios de **lavados** y **cambios de aceite**, de modo que solo aparezcan
los trabajadores activos que tienen una marca de asistencia para el **día
operativo**. No se modifica el esquema de datos ni los registros históricos.

---

## Introducción

Hoy los formularios de lavado y cambio de aceite cargan **todos** los trabajadores
activos (`Trabajador::where('estado', true)`) sin importar si asistieron. El panel
de asistencia ya registra una marca por trabajador y fecha en `asistencias`, pero
esa información no se consume en los módulos operativos.

Este feature convierte la asistencia en la **fuente única** para habilitar la
asignación de personal: si un trabajador no tiene marca para el día operativo, no
se ofrece en el selector y el backend rechaza su id si se envía manualmente. Para
no romper registros históricos, las asignaciones ya existentes se conservan
aunque el trabajador no tenga asistencia hoy.

## Glosario

- **Asistencia**: fila de `asistencias` (`trabajador_id`, `fecha`, `hora_entrada`).
  Hay como máximo una por trabajador y fecha (`unique(fecha, trabajador_id)`).
- **Asistente**: trabajador **activo** (`estado = true`) con una fila de
  `asistencias` para la fecha consultada.
- **Día operativo**: fecha con la que se decide qué personal está habilitado.
  Para este feature es **hoy** (`now()->toDateString()` en `America/Lima`), porque
  la asistencia solo se puede registrar o modificar el día actual.
- **Asignación conservada**: trabajador que ya está en el pivote del lavado o
  cambio de aceite (`lavado_trabajadores`, `cambio_aceite_trabajadores`) y que se
  mantiene seleccionable al editar/confirmar aunque no tenga asistencia hoy.
- **Selector de trabajadores**: bloque de checkboxes `trabajadores_ids[]` de los
  formularios de lavado y cambio de aceite.
- **Formularios afectados**:
  - Lavados: `create`, `edit`, `confirmar`.
  - Cambios de aceite: `create`, `edit`, `confirmar`.
  - Endpoints de escritura: `lavados.store`, `lavados.update`,
    `lavados.procesarConfirmacion`, `cambio-aceite.store`,
    `cambio-aceite.update`, `cambio-aceite.procesarConfirmacion`,
    `cambio-aceite.actualizarTicket`.

---

## Requisitos

### Requisito 1: Fuente única de asistentes

**User Story:** Como operador, quiero que el sistema use la asistencia registrada
como única fuente de verdad del personal disponible, para no asignar a alguien
que no vino a trabajar.

#### Criterios de aceptación

1. THE `AsistenciaService` SHALL exponer un método
   `trabajadoresAsistentes(?string $fecha = null): Collection` que devuelva los
   trabajadores con asistencia para la fecha indicada (por defecto, hoy).
2. THE método SHALL devolver únicamente trabajadores con `estado = true`.
3. THE método SHALL devolver como máximo una vez a cada trabajador, apoyándose en
   el `unique(fecha, trabajador_id)` de `asistencias`.
4. THE resultado SHALL ordenarse por `hora_entrada` ascendente y, en caso de
   empate, por nombre del trabajador y luego por id.
5. THE controladores de lavados y cambios de aceite SHALL obtener el listado
   exclusivamente desde `AsistenciaService`; no SHALL repetir la consulta directa
   a `Trabajador` en cada método.
6. THE modelo `Trabajador` SHALL exponer la relación `asistencias(): HasMany` para
   que la consulta y los tests sean expresivos.
7. THE método SHALL aceptar una fecha explícita para facilitar pruebas y una
   futura integración por fecha de servicio, aunque los formularios usen hoy.

**Valida:** Requisito 1; Property 1.

---

### Requisito 2: Día operativo de la asistencia

**User Story:** Como administrador, quiero que el personal habilitado sea el que
asistió hoy, porque la asistencia solo se puede marcar el día actual.

#### Criterios de aceptación

1. THE formularios de lavado y cambio de aceite SHALL calcular el día operativo
   con `now()->toDateString()` usando la zona `America/Lima` configurada en
   `config/app.php`.
2. THE campo `fecha` de los formularios de lavado/cambio de aceite SHALL seguir
   siendo la fecha documental del servicio y NO SHALL determinar qué asistencias
   se consultan.
3. THE listado SHALL ignorar marcas de fechas pasadas o futuras distintas de hoy.
4. IF el formulario se renderiza antes de la medianoche y se envía después, THEN
   THE backend SHALL validar contra el nuevo día operativo y responder con un
   error de validación visible si los ids ya no corresponden a asistentes.
5. THE mensaje del punto 4 SHALL indicar que la asistencia cambió y que se debe
   recargar el formulario.
6. THE feature NO SHALL modificar la regla existente de que la asistencia solo se
   registra o modifica hoy (`date_equals:today`).

**Valida:** Requisito 2; Property 5.

---

### Requisito 3: Selector de trabajadores en lavados

**User Story:** Como operador, quiero ver solo al personal que asistió hoy al
registrar, editar o confirmar un lavado.

#### Criterios de aceptación

1. WHEN se abre `lavados.create`, THE vista SHALL listar solo los trabajadores
   asistentes del día operativo.
2. WHEN se abre `lavados.edit`, THE vista SHALL listar los asistentes del día
   operativo más las asignaciones conservadas del lavado (ver Requisito 5).
3. WHEN se abre `lavados.confirmar`, THE vista SHALL listar los asistentes del día
   operativo más las asignaciones conservadas del lavado.
4. THE selector SHALL mantener el patrón visual y de validación actual:
   checkboxes `trabajadores_ids[]`, clases `trabajador-checkbox` /
   `trabajador-option`, `required` lógico de al menos 1 y bloque de error
   `@error('trabajadores_ids')`.
5. THE selector SHALL mostrar el nombre del trabajador con el mismo criterio
   actual (`$trabajador->nombre`) y, opcionalmente, la hora de entrada como dato
   informativo.
6. THE selector NO SHALL ofrecer trabajadores inactivos ni trabajadores activos
   sin asistencia hoy, salvo que sean asignaciones conservadas.
7. WHEN no hay asistentes ni asignaciones conservadas, THE selector SHALL mostrar
   un estado vacío con el mensaje:
   "No hay trabajadores con asistencia registrada hoy."
8. THE estado vacío SHALL incluir un enlace al panel `/asistencia` solo si el
   usuario tiene el permiso `acceso-asistencia` (`@can`).
9. WHEN no hay asistentes pero sí asignaciones conservadas, THE selector SHALL
   mostrarlas y explicar que se conservan aunque no tengan asistencia hoy.
10. THE envío SHALL quedar bloqueado en el cliente cuando no haya ningún
    checkbox marcado, reutilizando la validación existente.

**Valida:** Requisitos 3 y 5; Properties 1 y 3.

---

### Requisito 4: Selector de trabajadores en cambios de aceite

**User Story:** Como operador, quiero ver solo al personal que asistió hoy al
registrar, editar o confirmar un cambio de aceite.

#### Criterios de aceptación

1. WHEN se abre `cambio-aceite.create`, THE vista SHALL listar solo los
   trabajadores asistentes del día operativo.
2. WHEN se abre `cambio-aceite.edit`, THE vista SHALL listar los asistentes del
   día operativo más las asignaciones conservadas del cambio.
3. WHEN se abre `cambio-aceite.confirmar` (Panel de Confirmación), THE vista SHALL
   listar los asistentes del día operativo más las asignaciones conservadas.
4. THE selector SHALL reutilizar el mismo componente/parcial y las mismas clases
   que el de lavados, para que ambos módulos se comporten igual.
5. THE estado vacío, el enlace a asistencia y el bloqueo de envío SHALL ser
   idénticos a los del Requisito 3.

**Valida:** Requisitos 4 y 5; Properties 1 y 3.

---

### Requisito 5: Conservación de asignaciones existentes

**User Story:** Como administrador, quiero que editar un lavado o cambio antiguo
no borre a los trabajadores ya asignados, aunque hoy no tengan asistencia.

#### Criterios de aceptación

1. WHEN se carga `edit` o `confirmar` de un registro con trabajadores en el
   pivote, THE controlador SHALL separar:
   - `$trabajadores`: asistentes de hoy (activos).
   - `$trabajadoresSinAsistencia`: asignados actuales que no están en la lista de
     asistentes (incluye inactivos y activos sin marca).
2. THE vista SHALL mostrar ambos grupos, con los asignados sin asistencia
   marcados como seleccionados y con una etiqueta visible:
   "Sin asistencia hoy" y, si corresponde, "Inactivo".
3. THE usuario SHALL poder desmarcar una asignación conservada para quitarla del
   registro.
4. THE usuario NO SHALL poder agregar un trabajador que no sea asistente hoy y que
   no estuviera ya asignado.
5. THE backend SHALL aceptar los ids conservados únicamente en los endpoints de
   actualización/confirmación del mismo registro:
   `lavados.update`, `lavados.procesarConfirmacion`,
   `cambio-aceite.update`, `cambio-aceite.procesarConfirmacion`,
   `cambio-aceite.actualizarTicket`.
6. THE `store` de ambos módulos NO SHALL aceptar ids conservados: un registro
   nuevo solo puede nacer con asistentes de hoy.
7. THE `sync()` del pivote SHALL seguir siendo la única escritura de asignaciones;
   no se agregan columnas ni tablas.
8. IF un trabajador conservado es inactivo, THEN THE backend SHALL permitir
   mantenerlo o quitarlo, pero NO SHALL permitir agregarlo a un registro distinto.

**Valida:** Requisitos 5 y 8; Properties 3 y 6.

---

### Requisito 6: Validación backend de asistencia

**User Story:** Como administrador, quiero que el servidor rechace ids de
trabajadores sin asistencia aunque se manipule el formulario, para que la regla no
dependa del cliente.

#### Criterios de aceptación

1. THE validación SHALL aplicarse en los siete endpoints de escritura:
   `lavados.store`, `lavados.update`, `lavados.procesarConfirmacion`,
   `cambio-aceite.store`, `cambio-aceite.update`,
   `cambio-aceite.procesarConfirmacion`, `cambio-aceite.actualizarTicket`.
2. THE validación SHALL conservar las reglas actuales
   `trabajadores_ids: required|array|min:1` y
   `trabajadores_ids.*: integer|exists:trabajadores,id`.
3. THE validación SHALL añadir una regla personalizada
   `App\Rules\TrabajadoresConAsistencia` que reciba el arreglo completo de ids y
   los ids conservados permitidos.
4. THE regla SHALL fallar si algún id enviado no es asistente del día operativo y
   no está en la lista de ids conservados del registro.
5. THE regla SHALL aceptar ids repetidos sin duplicar filas en el pivote; el
   `sync()` los normaliza.
6. IF la regla falla, THEN THE respuesta SHALL ser un redirect con error de
   validación en `trabajadores_ids` y NO SHALL ejecutarse la transacción, la
   subida a Cloudinary ni la escritura del pivote.
7. THE mensaje SHALL ser:
   "Solo puedes asignar trabajadores con asistencia registrada hoy. Actualiza la asistencia o recarga el formulario."
8. THE error SHALL mostrarse en el bloque `@error('trabajadores_ids')` que ya
   existe en las seis vistas.
9. THE guarda de caja activa de `procesarConfirmacion` SHALL mantenerse en el
   mismo orden actual (primero caja, luego validación), para no alterar el flujo
   de `error_caja`.
10. THE validación NO SHALL aceptar un id de trabajador inactivo como nuevo,
    aunque tenga una marca de asistencia de hoy; el servicio filtra por
    `estado = true`.

**Valida:** Requisito 6; Properties 2, 4 y 6.

---

### Requisito 7: Comportamiento sin asistencias registradas

**User Story:** Como operador, quiero un mensaje claro cuando aún no se marcó la
asistencia del día, para saber qué hacer antes de registrar una operación.

#### Criterios de aceptación

1. WHEN no existe ninguna asistencia para hoy y el formulario es `create`, THE
   selector SHALL mostrarse vacío con el mensaje del Requisito 3.7.
2. THE formulario `create` NO SHALL poder enviarse válidamente sin al menos un
   trabajador; el backend responderá con el error de `trabajadores_ids`.
3. WHEN el formulario es `edit` o `confirmar` y no hay asistencias pero sí
   asignaciones conservadas, THE formulario SHALL seguir siendo utilizable con
   esas asignaciones.
4. WHEN el formulario es `edit` o `confirmar`, no hay asistencias y tampoco
   asignaciones conservadas, THE selector SHALL mostrar el estado vacío y el
   envío quedará bloqueado.
5. THE sistema NO SHALL crear asistencias automáticamente ni auto-asignar
   trabajadores.
6. THE sistema NO SHALL ofrecer un "modo de excepción" que permita asignar
   personal sin asistencia; la regla es estricta.

**Valida:** Requisito 7; Property 3.

---

### Requisito 8: Trabajadores inactivos

**User Story:** Como administrador, quiero que el personal dado de baja no siga
apareciendo como opción nueva, pero que no se pierdan las asignaciones históricas.

#### Criterios de aceptación

1. THE `AsistenciaService::trabajadoresAsistentes()` SHALL excluir a los
   trabajadores con `estado = false`, aunque tengan una marca de hoy.
2. THE selector de `create` NO SHALL mostrar trabajadores inactivos.
3. THE selector de `edit`/`confirmar` SHALL mostrar un trabajador inactivo
   únicamente si ya estaba asignado al registro, con la etiqueta "Inactivo".
4. THE backend SHALL rechazar un trabajador inactivo como selección nueva.
5. THE backend SHALL permitir conservar o quitar un trabajador inactivo ya
   asignado en los endpoints de actualización/confirmación.

**Valida:** Requisito 8; Property 6.

---

### Requisito 9: Historial, reportes y datos existentes intactos

**User Story:** Como administrador, quiero que la integración no altere los
registros ni los reportes ya existentes.

#### Criterios de aceptación

1. THE vistas `show`, `index`, `pendientes`, `confirmados` y `ticket` de ambos
   módulos SHALL seguir mostrando los trabajadores del pivote sin depender de la
   asistencia.
2. THE reportes (`ReporteLavadosService`, `ReporteCambioAceiteService`,
   `ReportePersonalService`, `ReporteOperativoService`, reportes por trabajador)
   SHALL seguir funcionando sin cambios.
3. THE feature NO SHALL requerir migraciones, cambios de esquema ni
   `data:clean`.
4. THE filas existentes de `lavado_trabajadores` y
   `cambio_aceite_trabajadores` SHALL permanecer intactas hasta que el usuario
   edite el registro.
5. THE feature NO SHALL modificar la auditoría ni agregar modelos auditables.
6. THE feature NO SHALL cambiar los permisos ni las rutas de los módulos
   operativos.

**Valida:** Requisito 9; Property 3.

---

### Requisito 10: UI, JS y convenciones del proyecto

**User Story:** Como desarrollador, quiero que la integración siga los patrones
existentes para que el código sea mantenible y consistente.

#### Criterios de aceptación

1. THE selector SHALL implementarse una sola vez como componente Blade
   (`resources/views/components/selector-trabajadores.blade.php`) o parcial
   reutilizable, y las seis vistas lo SHALL incluir.
2. THE componente SHALL recibir `$trabajadores`, `$sinAsistencia` y
   `$seleccionados`, y SHALL renderizar el estado vacío, las etiquetas y los
   checkboxes.
3. THE lógica de comportamiento (marcar/desmarcar estilos, validar al menos 1)
   SHALL vivir en un módulo JS (`resources/js/utils/trabajadores-selector.js`) y
   NO SHALL añadirse nuevos bloques `<script>` inline en Blade.
4. THE scripts inline existentes en `lavados/edit`, `lavados/confirmar`,
   `cambio-aceite/edit` y `cambio-aceite/confirmar` SHALL migrarse a los módulos
   JS ya cargados por `@vite`, como parte de esta integración.
5. THE módulo JS SHALL exportar una función pura de clasificación
   (`clasificarTrabajadores(asistentes, conservados)`) para poder probarla con
   Vitest sin DOM.
6. THE feature SHALL reutilizar las clases semánticas de dark mode
   (`.bg-surface`, `.border-main`, `.text-secondary`, `.input-main`) y los
   patrones de `.kiro/guia-modo-oscuro.md` y `.kiro/reajuste-listados.md`.
7. THE feature NO SHALL agregar librerías JS nuevas.
8. THE feature NO SHALL agregar entradas nuevas a `vite.config.js` si el módulo
   se importa desde los entrypoints ya registrados; si se crea un entrypoint
   independiente, SHALL registrarse en `vite.config.js`.

**Valida:** Requisito 10.

---

### Requisito 11: Permisos, rutas y acceso

**User Story:** Como administrador, quiero que la regla no abra accesos nuevos ni
rompa los permisos actuales.

#### Criterios de aceptación

1. THE feature NO SHALL crear rutas nuevas.
2. THE feature NO SHALL crear permisos nuevos.
3. THE rutas de lavados y cambios de aceite SHALL mantener sus permisos actuales
   (`acceso-ventas` y los que correspondan).
4. THE enlace al panel de asistencia del estado vacío SHALL mostrarse solo con
   `@can('acceso-asistencia')`.
5. WHEN un usuario sin `acceso-asistencia` ve el estado vacío, THE mensaje SHALL
   explicar que debe solicitar el marcado de asistencia, sin ofrecer un enlace
   inaccesible.

**Valida:** Requisito 11.

---

### Requisito 12: Datos de prueba y seeders

**User Story:** Como desarrollador, quiero datos de demo y de test coherentes con
la nueva regla, para que el sistema sea usable al instalar y las pruebas sean
deterministas.

#### Criterios de aceptación

1. THE proyecto SHALL incluir `database/factories/AsistenciaFactory.php` con
   `trabajador_id`, `fecha` (hoy por defecto) y `hora_entrada` (`08:00` por
   defecto).
2. THE proyecto SHALL incluir `database/seeders/AsistenciaSeeder.php`,
   idempotente, que marque la asistencia de hoy para los trabajadores activos
   usando `updateOrCreate` por `(fecha, trabajador_id)`.
3. THE `DatabaseSeeder` SHALL invocar `AsistenciaSeeder` después de
   `TrabajadorSeeder`, para que `migrate:fresh --seed` deje los formularios
   operativos.
4. THE seeders y factories existentes de lavados/cambios NO SHALL requerir
   cambios de esquema; si un seeder necesita trabajadores, podrá seguir usando
   los activos.
5. THE tests existentes que envían `trabajadores_ids` SHALL marcar la asistencia
   de hoy para los trabajadores usados, mediante el factory o un helper de test.
6. THE feature NO SHALL depender de datos de asistencia reales ni de la fecha del
   sistema más allá de `now()`.

**Valida:** Requisito 12.

---

### Requisito 13: Pruebas y propiedades de corrección

**User Story:** Como desarrollador, quiero pruebas que garanticen que el filtro no
se rompa y que los registros históricos se conserven.

#### Criterios de aceptación

1. THE `AsistenciaService::trabajadoresAsistentes()` SHALL tener pruebas de:
   solo activos, solo con marca, orden por hora/nombre, fecha explícita y lista
   vacía.
2. THE endpoints de lavados y cambios de aceite SHALL tener pruebas de:
   aceptación de asistentes, rechazo de no asistentes, rechazo de ids
   manipulados, estado vacío y conservación de asignaciones.
3. THE vistas `create`, `edit` y `confirmar` de ambos módulos SHALL tener pruebas
   que verifiquen que un no asistente no aparece y un asistente sí.
4. THE suite SHALL incluir property tests con al menos 100 iteraciones para las
   propiedades de esta spec.
5. THE tests existentes afectados SHALL actualizarse para marcar asistencia y
   seguir pasando.
6. THE feature SHALL verificar `npm run test` si se añade lógica JS pura y
   `npm run build` si se tocan módulos JS.

**Valida:** Requisito 13; Properties 1-6.

---

## Propiedades de corrección (tests)

- **Property 1 — Listado exacto.** Para cualquier conjunto de trabajadores
  activos/inactivos y cualquier subconjunto aleatorio de marcas de hoy,
  `trabajadoresAsistentes()` devuelve exactamente los activos marcados, sin
  duplicados, ordenados por hora y nombre. _Valida Requisito 1._
- **Property 2 — Rechazo de no asistentes.** Para cualquier id de trabajador
  activo sin marca de hoy que no esté conservado, enviarlo en `trabajadores_ids`
  a cualquiera de los siete endpoints de escritura falla la validación y no
  persiste la operación. _Valida Requisito 6._
- **Property 3 — Conservación histórica.** Para cualquier registro existente con
  un conjunto de trabajadores asignados, reenviar ese mismo conjunto en `update`
  o `procesarConfirmacion` (aunque ninguno tenga asistencia hoy) conserva
  exactamente esas asignaciones. _Valida Requisitos 5 y 9._
- **Property 4 — Aislamiento por fecha.** Para cualquier marca de asistencia de
  una fecha distinta de hoy, esa marca no habilita al trabajador en el selector
  ni en la validación del día operativo. _Valida Requisito 2._
- **Property 5 — Cambio de día.** Para cualquier formulario renderizado con las
  asistencias de ayer, un envío después de la medianoche con ids que ya no son
  asistentes de hoy falla la validación y no modifica datos. _Valida Requisito 2._
- **Property 6 — Inactivos.** Para cualquier trabajador inactivo, nunca aparece
  como opción nueva; solo se acepta si ya estaba asignado al registro que se
  edita/confirma. _Valida Requisito 8._

---

## Fuera de alcance

- Filtrar por la fecha documental del lavado/cambio (`fecha` del formulario) en
  lugar del día operativo. Queda como extensión futura si el negocio lo pide.
- Endpoint AJAX para refrescar el selector al cambiar la fecha del formulario.
- Registrar asistencia automáticamente al crear un lavado/cambio.
- Bloquear la confirmación de registros históricos sin asistencia.
- Cambiar la regla de que la asistencia solo se modifica hoy.
- Modificar planillas, pagos diarios o reportes de personal.
- Notificaciones o alertas cuando no hay asistencia marcada.
- Migraciones, cambios de esquema o normalización de datos.

---

## Decisiones de diseño registradas

| # | Decisión | Motivo |
|---|---|---|
| D1 | El día operativo es **hoy**, no la fecha del formulario. | La asistencia solo se puede marcar hoy; usar la fecha documental dejaría sin personal los registros retroactivos/futuros. |
| D2 | Las asignaciones existentes se conservan. | Evita pérdida de datos históricos al editar o confirmar. |
| D3 | Sin asistencia no hay selector utilizable en `create`. | La regla del negocio es estricta: solo asistentes. |
| D4 | El backend es la fuente de verdad. | El filtrado del cliente es UX; la regla se valida siempre en servidor. |
| D5 | No se agregan rutas ni permisos. | La integración es interna a los módulos existentes. |
| D6 | No se toca el esquema. | La información ya existe en `asistencias` y en los pivotes. |
