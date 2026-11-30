# Plan de Implementación: flujo-cliente-tickets

## Visión general

Unificar la regla del flujo de cliente en los tickets de lavado y cambio de aceite: nombre obligatorio, consulta DNI local/API, nombre completo en tres columnas, placa canónica sin guion, persistencia de la API de placa y la misma guardia de dueño en los 7 puntos de escritura. Incluye garantía en base de datos.

**Estado:** implementada (2026-11-30).

---

## Tareas

- [x] 1. Cerrar decisiones y preparar el spec
  - [x] 1.1 Confirmar nombre siempre obligatorio.
  - [x] 1.2 Confirmar tres columnas para el nombre completo.
  - [x] 1.3 Confirmar placa canónica sin guion.
  - [x] 1.4 Confirmar consulta DNI solo con datos del cliente.
  - [x] 1.5 Confirmar alcance en los 7 puntos de escritura.
  - [x] 1.6 Confirmar garantía aplicación + BD.
  - [x] 1.7 Confirmar token de APIs configurado.
  - [x] 1.8 Crear `requirements.md`, `design.md` y `tasks.md`.
  - _Requisitos: todos_

- [x] 2. Reglas de validación y nombre obligatorio
  - [x] 2.1 `LavadoController::clienteRules()`: `nombre` required, `max:50`; agregar `apellido_paterno`/`apellido_materno` nullable `max:50` con `SOLO_LETRAS_RULE`.
  - [x] 2.2 `CambioAceiteController::clienteRules()`: mismo cambio.
  - [x] 2.3 Agregar mensajes `nombre.required`, `nombre.regex`, `nombre.max` en ambos controladores.
  - [x] 2.4 Verificar que los 7 métodos usan `clienteRules()` (store, update, procesarConfirmacion, actualizarTicket).
  - [x] 2.5 Ajustar vistas: nombre `required`, `maxlength="50"`, label «Nombre *», sin «(opcional)».
  - [x] 2.6 Agregar campos de apellidos a las 6 vistas de ticket.
  - _Requisitos: 1.1-1.10, 3.1-3.7_

- [x] 3. Placa canónica sin guion
  - [x] 3.1 `Vehiculo::normalizarPlaca()`: mayúsculas y solo alfanuméricos (sin espacios ni guiones).
  - [x] 3.2 Evaluar/agregar mutator `placa` en `Vehiculo` para canonicalizar cualquier escritura.
  - [x] 3.3 Crear trait `NormalizaPlaca` y llamarlo antes de `validate` en los 7 métodos y en `VehiculoController::store/update`.
  - [x] 3.4 Ajustar `PLACA_RULE` a `^[A-Z0-9]{6,7}$` (el input se normaliza antes).
  - [x] 3.5 `resources/js/buscador-placa.js::normalizarPlaca()`: eliminar guiones.
  - [x] 3.6 `VehiculoApiService` y consultas usan la placa canónica.
  - [x] 3.7 Crear `database/migrations/2026_11_30_000001_canonicalizar_placas.php`:
    - Pre-check de colisiones.
    - Drop FKs de `lavados.vehiculo_id` y `cambio_aceites.vehiculo_id`.
    - Actualizar `vehiculos.placa`, `lavados.vehiculo_id`, `cambio_aceites.vehiculo_id`.
    - Re-crear FKs; `down` documentado.
  - [x] 3.8 Actualizar fixtures/seeders/tests con `ABC-123` a `ABC123`.
  - [x] 3.9 Actualizar `tests/js/buscar-placa.property.test.js`.
  - [x] 3.10 Auditar seeders/factories que crean `vehiculos.placa` o `vehiculo_id` (`VehiculoSeeder`, `HistorialIaSeeder`, `LavadoSeeder`, `CambioAceiteSeeder`, `HistorialIaCambiosSeeder`, `KardexSeeder`).
  - [x] 3.11 `HistorialIaSeeder::siguientePlaca()`: generar `ABC123` sin guion y mantener el mapa `$this->placas` en forma canónica.
  - [x] 3.12 Verificar `VehiculoSeeder` y `DataNormalizer::normalizarPlaca`; que `DataCleanCommand::cleanVehiculos()` se ejecute solo después de la migración de placas.
  - [x] 3.13 Actualizar fixtures/tests que crean `Vehiculo` o `vehiculo_id` con `ABC-123`.
  - _Requisitos: 4.1-4.13, 7.4_

- [x] 4. Consulta DNI para tickets
  - [x] 4.1 Crear `App\Services\ClienteConsultaService::porDni()` (local → `DniApiService`).
  - [x] 4.2 Refactorizar `ClienteController::consultarDni` y `VehiculoController::consultarDni` para usar el servicio (incluir `telefono` y `registrado` en local).
  - [x] 4.3 Crear `TicketConsultaController@consultarDni` con validación `dni` 8 dígitos.
  - [x] 4.4 Agregar ruta `GET /consulta-dni` como `tickets.consultarDni` bajo `acceso-ventas`, antes de los resource.
  - [x] 4.5 Integrar `initConsultarDni` en los 6 JS de ticket con `endpoint: '/consulta-dni'`.
  - [x] 4.6 Agregar botón «Buscar cliente» y estado en las 6 vistas.
  - [x] 4.7 Autocompletar solo campos vacíos; no sobrescribir.
  - [x] 4.8 Redactar o quitar el DNI de los logs de `DniApiService` (no loguear el valor completo).
  - _Requisitos: 2.1-2.13, 9.1-9.6_

- [x] 5. Guardia de dueño en los 7 puntos
  - [x] 5.1 `LavadoController::update`: `duenoVerificado` antes del try; usar `completarCliente` si hay dueño.
  - [x] 5.2 `LavadoController::procesarConfirmacion`: mismo patrón.
  - [x] 5.3 `CambioAceiteController::update`: mismo patrón.
  - [x] 5.4 `CambioAceiteController::procesarConfirmacion`: mismo patrón.
  - [x] 5.5 `CambioAceiteController::actualizarTicket`: mismo patrón.
  - [x] 5.6 Mantener el patrón existente en ambos `store`.
  - [x] 5.7 Verificar que la `ValidationException` de placa se lanza antes del `try`.
  - _Requisitos: 6.1-6.10_

- [x] 6. Nombre completo en tres columnas
  - [x] 6.1 `ClienteVehiculoService::obtenerCliente()` y `completarCliente()`: normalizar y guardar `nombre`, `apellido_paterno`, `apellido_materno`, `dni`, `telefono`.
  - [x] 6.2 `ClienteController@buscarPorPlaca`: incluir `apellido_paterno`/`apellido_materno` en la respuesta.
  - [x] 6.3 `buscador-placa.js`: autocompletar apellidos y `nombre_completo` en el resumen.
  - [x] 6.4 Vistas de ticket: mostrar `nombre_completo` en index/show/ticket/card/filas.
  - [x] 6.5 Vistas edit/confirmar: precargar los tres campos por separado.
  - _Requisitos: 3.1-3.7_

- [x] 7. Persistencia de la API de placa
  - [x] 7.1 `ClienteVehiculoService::obtenerVehiculo()`: si no existe y `$conApi`, guardar datos de la API.
  - [x] 7.2 Si existe y `$conApi`, completar solo campos vacíos (sin sobrescribir).
  - [x] 7.3 Llamar con `$conApi = true` desde los 7 puntos.
  - [x] 7.4 Corregir la nota de la UI sobre el guardado.
  - [x] 7.5 Verificar fallback si la API falla o no está configurada.
  - _Requisitos: 5.1-5.7_

- [x] 8. Gate y readonly con apellidos
  - [x] 8.1 `verificacion-placa.js`: `camposCliente` con apellidos.
  - [x] 8.2 Readonly por campo: nombre/apellidos solo si el dueño tiene nombre; DNI si tiene DNI; teléfono si tiene teléfono.
  - [x] 8.3 Limpiar apellidos al cambiar de placa.
  - [x] 8.4 Mantener editable el nombre si el dueño tiene DNI pero no nombre.
  - [x] 8.5 Ajustar la nota de cliente fantasma.
  - _Requisitos: 1.5-1.6, 2.10-2.12_

- [x] 9. Estandarización del flujo de cliente
  - [x] 9.1 `ClienteVehiculoService`: normalizar DNI, teléfono, nombres y apellidos al guardar.
  - [x] 9.2 `VehiculoController::resolverCliente`: normalizar y mantener “sin DNI en edición → cliente actual”.
  - [x] 9.3 `ClienteController::store/update`: normalizar antes de guardar.
  - [x] 9.4 `RegistroController`/`GoogleController`: respetar `max:50` y la regla de nombres.
  - [x] 9.5 Auditar seeders/factories para que no creen nombres nulos.
  - _Requisitos: 7.1-7.7_

- [x] 10. Limpieza y restricción de nombre en BD
  - [x] 10.1 Reportar clientes con `nombre` nulo/vacío, sus vehículos y tickets.
  - [x] 10.2 Limpiar: sin relaciones → eliminar o completar; con relaciones → completar el nombre (no borrar).
  - [x] 10.3 Crear `database/migrations/2026_11_30_000002_exigir_nombre_clientes.php`:
    - Pre-check con IDs y `RuntimeException` si quedan nulos.
    - `clientes.nombre` `NOT NULL` `varchar(50)`.
    - `CHECK` de no vacío en MySQL 8.0.16+.
  - [x] 10.4 Documentar que los datos limpiados no se restauran automáticamente.
  - [x] 10.5 Actualizar factories/seeders.
  - _Requisitos: 8.1-8.7_

- [x] 11. Tests
  - [x] 11.1 `ClienteTicketNombreObligatorioTest` (7 endpoints).
  - [x] 11.2 `ClienteTicketDniTest` (local, API, inválido, permiso, caída).
  - [x] 11.3 `ClienteTicketApiPlacaTest` (guardado, completar, no sobrescribir, caída).
  - [x] 11.4 `ClienteTicketDuenoTest` (editar/confirmar/actualizar sin duplicar).
  - [x] 11.5 `ClienteTicketNombreCompletoTest`.
  - [x] 11.6 `VehiculoPlacaCanonicaTest` y migración/colisiones.
  - [x] 11.7 `ClienteNombreNotNullTest`.
  - [x] 11.8 Actualizar tests existentes (`VerificacionPlacaTicketTest`, `TicketsConsultaPlacaApiTest`, `LavadoTest`, `CambioAceite/*`, `VehiculoCrudTest`, `ClienteConsultaDniTest`, `VehiculoConsultaDniTest`).
  - [x] 11.9 Actualizar `tests/js/buscar-placa.property.test.js`.
  - _Requisitos: 10.1-10.7_

- [x] 12. Verificación
  - [x] 12.1 `vendor/bin/pint`.
  - [x] 12.2 `npm run test`.
  - [x] 12.3 `npm run build`.
  - [x] 12.4 `php artisan test` (suite completa).
  - [x] 12.5 `php artisan migrate` sobre una copia/backup; probar la migración de placas y nombres.
  - [x] 12.6 Verificación manual del flujo completo.
  - _Requisitos: 10.10_

- [x] 13. Documentación y cierre
  - [x] 13.1 Actualizar `.kiro/specs/verificacion-placa-tickets/requirements.md` (edición/confirmación ya cubiertas).
  - [x] 13.2 Actualizar `docs/alcance-flujo-mixto-clientes-vehiculos.md`.
  - [x] 13.3 Marcar este spec como implementado.
  - _Requisitos: 10.8-10.10_

---

## Orden sugerido de commits

1. `docs: define el flujo de cliente para tickets (nombre, DNI, placa canónica)`
2. `feat: exige nombre y valida dueño en todos los tickets`
3. `feat: agrega consulta DNI local/API en tickets`
4. `feat: normaliza placas sin guion y guarda datos de la API de placa`
5. `feat: guarda nombre completo y muestra nombre_completo`
6. `feat: exige nombre en clientes a nivel de base de datos`
7. `test: cubre el flujo de cliente en tickets, placas y nombre completo`
8. `docs: actualiza el alcance del flujo de cliente`

---

## Notas de implementación

- La migración de placas y el cambio de `normalizarPlaca` deben ir juntos; si la BD queda canónica y el código busca con guion, no encuentra vehículos.
- La guardia de placa debe lanzarse antes del `try` para que el mensaje llegue al formulario.
- `duenoVerificado` compara por DNI si el dueño lo tiene; si no, por nombre. Con nombre obligatorio la comparación siempre es posible.
- La consulta DNI no cambia el dueño de una placa existente; solo ayuda a identificar/completar clientes.
- El guardado autoritativo de la API de placa es el servidor; la UI solo muestra.
- No se agrega un permiso nuevo: `acceso-ventas` cubre la consulta DNI de tickets.
- El token de APIs vive solo en `.env`; no se expone en Blade/Vite/JSON.
- No tocar caja, pagos, totales ni auditoría.

---

## Notas de cierre (2026-11-30)

- La cobertura de nombre obligatorio, placa canónica, API de placa, nombre completo y guardia de edición se concentró en `tests/Feature/VerificacionPlacaTicketTest.php`; la consulta DNI en `tests/Feature/TicketsConsultaPlacaApiTest.php`. No se crearon archivos separados por cada caso del plan.
- La limpieza local de los 3 clientes sin nombre usó el valor provisional `Cliente sin nombre` (ids 93, 94 y 95). El cliente 94 conserva su vehículo `YCM079` y su lavado confirmado; se recomienda corregir el nombre desde el módulo Clientes.
- La migración de placas actualizó 91 vehículos con guion a la forma canónica; no hubo colisiones.
- Suite final: **1352 tests PHP** y **180 tests JS** en verde; `npm run build` y `vendor/bin/pint` correctos.
- Fixes de coherencia y seguimiento: `docs/fixes-flujo-cliente-placa.md`.
