# Plan de Implementación — Trabajadores con asistencia en lavados y cambios de aceite

**Feature:** `asistencia-trabajadores-lavados-cambio-aceite`
**Estado:** implementado (2026-11-06) — solo queda la prueba manual del flujo (12.6)
**Trazabilidad:** `.kiro/specs/asistencia-trabajadores-lavados-cambio-aceite/requirements.md`

> Regla transversal: el selector de trabajadores de lavados y cambios de aceite
> solo muestra trabajadores **activos con asistencia de hoy**. Al editar/confirmar
> se conservan las asignaciones existentes. El backend valida siempre; el
> cliente solo mejora la experiencia.

---

## 1. Modelo y servicio de asistencia

- [x] 1.1 Agregar `asistencias(): HasMany` en `app/Models/Trabajador.php` — _Requirement: 1.6_
- [x] 1.2 Agregar `trabajadoresAsistentes(?string $fecha = null): Collection` en `app/Services/AsistenciaService.php`, con `join` a `asistencias`, filtro `estado = true`, orden por `hora_entrada`, nombre e id — _Requirements: 1.1-1.4, 1.7_
- [x] 1.3 Agregar `idsAsistentes(?string $fecha = null): array` en `app/Services/AsistenciaService.php` — _Requirement: 1.1_
- [x] 1.4 Verificar que `trabajadoresActivos()`, `resumenDeFecha()`, `estadoPorMes()` y `sincronizarMarca()` no cambien de comportamiento — _Requirement: 9.2_
- [x] 1.5 Documentar en el docblock que el día por defecto es `now()->toDateString()` (`America/Lima`) — _Requirement: 2.1_

## 2. Regla de validación

- [x] 2.1 Crear `app/Rules/TrabajadoresConAsistencia.php` con constructor `array $idsConservados = []`, `?string $fecha = null` — _Requirement: 6.3_
- [x] 2.2 Implementar `validate()`: calcular ids asistentes con `AsistenciaService::idsAsistentes()`, unir conservados, comparar con los ids enviados y fallar si hay diferencia — _Requirements: 6.4, 6.5_
- [x] 2.3 Usar el mensaje: "Solo puedes asignar trabajadores con asistencia registrada hoy. Actualiza la asistencia o recarga el formulario." — _Requirement: 6.7_
- [x] 2.4 Retornar temprano si el valor no es arreglo (la regla `array` ya reporta el error) — _Requirement: 6.2_
- [x] 2.5 No validar existencia ni estado dentro de la regla; mantener `exists:trabajadores,id` y el filtro de activos del servicio — _Requirement: 6.2_

## 3. Backend — Lavados

- [x] 3.1 Inyectar `AsistenciaService` en el constructor de `app/Http/Controllers/LavadoController.php` — _Requirement: 1.5_
- [x] 3.2 Agregar helper privado `trabajadoresParaFormulario(?Collection $asignados = null): array` que devuelva `[asistentes, sinAsistencia]` — _Requirements: 3.2, 5.1_
- [x] 3.3 `create()`: reemplazar `Trabajador::where('estado', true)` por el helper y pasar `$trabajadores` + `$trabajadoresSinAsistencia` (`collect()`) — _Requirement: 3.1_
- [x] 3.4 `edit()`: cargar `trabajadores`, llamar al helper con el pivote y pasar ambas colecciones — _Requirement: 3.2_
- [x] 3.5 `confirmar()`: igual que `edit()` — _Requirement: 3.3_
- [x] 3.6 `store()`: añadir `new TrabajadoresConAsistencia([])` a la validación de `trabajadores_ids` — _Requirements: 5.6, 6.1_
- [x] 3.7 `update()`: obtener `$conservados = $lavado->trabajadores()->pluck('trabajadores.id')->all()` y pasarlos a la regla — _Requirements: 5.5, 6.1_
- [x] 3.8 `procesarConfirmacion()`: igual que `update()`, manteniendo la guarda de caja antes de validar — _Requirements: 5.5, 6.1, 6.9_
- [x] 3.9 Mantener `'trabajadores_ids' => required|array|min:1` y `'trabajadores_ids.*' => integer|exists:trabajadores,id` — _Requirement: 6.2_
- [x] 3.10 Mantener el `sync($request->trabajadores_ids)` posterior sin cambios — _Requirement: 5.7_

## 4. Backend — Cambios de aceite

- [x] 4.1 Inyectar `AsistenciaService` en el constructor de `app/Http/Controllers/CambioAceiteController.php` — _Requirement: 1.5_
- [x] 4.2 Agregar el mismo helper privado `trabajadoresParaFormulario()` — _Requirements: 4.2, 5.1_
- [x] 4.3 `create()`: reemplazar `Trabajador::where('estado', true)` por el helper — _Requirement: 4.1_
- [x] 4.4 `edit()`: cargar `trabajadores`, calcular asistentes + conservados y pasar `$trabajadoresSinAsistencia` — _Requirement: 4.2_
- [x] 4.5 `confirmar()`: igual que `edit()` — _Requirement: 4.3_
- [x] 4.6 `store()`: añadir `new TrabajadoresConAsistencia([])` — _Requirements: 5.6, 6.1_
- [x] 4.7 `update()`: pasar los ids del pivote actual a la regla — _Requirements: 5.5, 6.1_
- [x] 4.8 `procesarConfirmacion()`: pasar los ids del pivote actual, manteniendo la guarda de caja — _Requirements: 5.5, 6.1, 6.9_
- [x] 4.9 `actualizarTicket()`: pasar los ids del pivote actual — _Requirements: 5.5, 6.1_
- [x] 4.10 Mantener `$trabajadoresAsignados` para la vista, calculado desde asistentes + conservados — _Requirement: 5.2_
- [x] 4.11 Mantener el `sync()` del pivote como única escritura — _Requirement: 5.7_

## 5. Vistas y componente

- [x] 5.1 Crear `resources/views/components/selector-trabajadores.blade.php` con props `trabajadores`, `sinAsistencia`, `seleccionados` — _Requirement: 10.1_
- [x] 5.2 Renderizar etiqueta "Trabajadores * (al menos 1)" y `@error('trabajadores_ids')` — _Requirement: 3.4_
- [x] 5.3 Renderizar checkboxes `trabajadores_ids[]` con `trabajador-checkbox` y `trabajador-option` — _Requirement: 3.4_ — **ver Desviación 1**
- [x] 5.4 Renderizar el grupo de asistentes de hoy — _Requirements: 3.1, 4.1_
- [x] 5.5 Renderizar el grupo "Asignados previamente" cuando `$sinAsistencia` no esté vacío, con etiquetas "Sin asistencia hoy" e "Inactivo" — _Requirements: 5.2, 8.3_
- [x] 5.6 Mantener marcados los ids de `$seleccionados` — _Requirement: 5.2_
- [x] 5.7 Mostrar estado vacío "No hay trabajadores con asistencia registrada hoy." cuando ambas colecciones estén vacías — _Requirements: 3.7, 7.1_
- [x] 5.8 Añadir enlace a `route('asistencia.index')` solo bajo `@can('acceso-asistencia')` — _Requirements: 3.8, 11.4_
- [x] 5.9 Mostrar aviso "Hoy no hay asistencia registrada. Solo se muestran los trabajadores ya asignados." cuando haya conservados pero no asistentes — _Requirements: 3.9, 7.3_
- [x] 5.10 Reemplazar el bloque de trabajadores en `resources/views/lavados/create.blade.php` por `<x-selector-trabajadores>` — _Requirement: 3.1_
- [x] 5.11 Reemplazar el bloque en `resources/views/lavados/edit.blade.php` — _Requirement: 3.2_
- [x] 5.12 Reemplazar el bloque en `resources/views/lavados/confirmar.blade.php` — _Requirement: 3.3_
- [x] 5.13 Reemplazar el bloque en `resources/views/cambio-aceite/create.blade.php` — _Requirement: 4.1_
- [x] 5.14 Reemplazar el bloque en `resources/views/cambio-aceite/edit.blade.php` — _Requirement: 4.2_
- [x] 5.15 Reemplazar el bloque en `resources/views/cambio-aceite/confirmar.blade.php` — _Requirement: 4.3_
- [x] 5.16 Aplicar clases semánticas de dark mode y mantener el wrapper `overflow-x-auto` donde corresponda — _Requirements: 10.6_
- [x] 5.17 No tocar `show`, `ticket`, `index`, `pendientes` ni `confirmados` — _Requirement: 9.1_

## 6. JavaScript

- [x] 6.1 Crear `resources/js/utils/trabajadores-selector.js` — _Requirement: 10.3_
- [x] 6.2 Exportar `clasificarTrabajadores(asistentes, conservados)` como función pura, sin duplicados — _Requirement: 10.5_
- [x] 6.3 Exportar `initTrabajadoresSelector(formId)` para alternar clases y validar al menos 1 al enviar — _Requirement: 10.3_
- [x] 6.4 Importar e invocar `initTrabajadoresSelector` en `resources/js/lavados/create.js` — _Requirement: 10.3_
- [x] 6.5 Importar e invocar en `resources/js/lavados/edit.js` — _Requirement: 10.3_
- [x] 6.6 Importar e invocar en `resources/js/lavados/confirmar.js` — _Requirement: 10.3_
- [x] 6.7 Importar e invocar en `resources/js/cambio-aceite/create.js` — _Requirement: 10.3_
- [x] 6.8 Importar e invocar en `resources/js/cambio-aceite/edit.js` — _Requirement: 10.3_
- [x] 6.9 Importar e invocar en `resources/js/cambio-aceite/confirmar.js` — _Requirement: 10.3_
- [x] 6.10 Migrar el `<script>` inline de `lavados/edit.blade.php` a `lavados/edit.js` — _Requirement: 10.4_
- [x] 6.11 Migrar el `<script>` inline de `lavados/confirmar.blade.php` a `lavados/confirmar.js` — _Requirement: 10.4_
- [x] 6.12 Migrar el `<script>` inline de `cambio-aceite/edit.blade.php` a `cambio-aceite/edit.js` — _Requirement: 10.4_
- [x] 6.13 Migrar el `<script>` inline de `cambio-aceite/confirmar.blade.php` a `cambio-aceite/confirmar.js` — _Requirement: 10.4_
- [x] 6.14 Asegurar que `submitActualizar()` dispare validación (`requestSubmit()` o `Validation.validate`) antes de enviar — _Requirement: 3.10_ — **ver Desviación 2**
- [x] 6.15 No agregar entradas nuevas a `vite.config.js` si el módulo se importa desde los entrypoints existentes — _Requirement: 10.8_
- [x] 6.16 No agregar librerías JS nuevas — _Requirement: 10.7_

## 7. Datos de prueba

- [x] 7.1 Crear `database/factories/AsistenciaFactory.php` con `trabajador_id`, `fecha` de hoy y `hora_entrada` `08:00` — _Requirement: 12.1_
- [x] 7.2 Crear `database/seeders/AsistenciaSeeder.php` idempotente con `updateOrCreate` para los activos — _Requirement: 12.2_
- [x] 7.3 Registrar `AsistenciaSeeder` en `DatabaseSeeder` después de `TrabajadorSeeder` — _Requirement: 12.3_
- [x] 7.4 Verificar que `LavadoSeeder`, `LavadoTrabajadorSeeder`, `CambioAceiteSeeder` y `CambioProductoSeeder` no requieran cambios — _Requirement: 12.4_
- [x] 7.5 Crear el trait `tests/Concerns/RegistraAsistencia.php` con `marcarAsistenciaHoy(Trabajador ...$trabajadores)` — _Requirement: 12.5_

## 8. Tests nuevos

- [x] 8.1 Crear `tests/Feature/Asistencia/TrabajadoresAsistentesTest.php` — _Requirement: 13.1_
- [x] 8.2 Probar que solo devuelve activos con marca de hoy — _Requirement: 1.2_
- [x] 8.3 Probar que excluye inactivos y marcas de otras fechas — _Requirements: 1.2, 2.3, 8.1_
- [x] 8.4 Probar el orden por `hora_entrada`, nombre e id — _Requirement: 1.4_
- [x] 8.5 Probar la lista vacía y la fecha explícita — _Requirement: 1.7_
- [x] 8.6 Crear `tests/Feature/IntegracionAsistenciaOperacionesTest.php` — _Requirement: 13.2_
- [x] 8.7 Probar `GET create` de lavados: solo asistentes, sin no asistentes ni inactivos — _Requirements: 3.1, 3.6_
- [x] 8.8 Probar `GET create` de cambio de aceite: solo asistentes — _Requirement: 4.1_
- [x] 8.9 Probar el estado vacío sin asistencias en ambos módulos — _Requirement: 7.1_
- [x] 8.10 Probar `POST store` con asistente: crea el registro — _Requirements: 3.1, 4.1_
- [x] 8.11 Probar `POST store` con no asistente: error en `trabajadores_ids` y sin escritura — _Requirement: 6.6_
- [x] 8.12 Probar `POST store` con trabajador inactivo: rechazo — _Requirement: 8.4_
- [x] 8.13 Probar `PUT update` conservando un asignado sin asistencia — _Requirements: 5.5, 5.8_
- [x] 8.14 Probar `PUT update` rechazando un no asistente nuevo — _Requirement: 5.4_
- [x] 8.15 Probar `PUT update` quitando un conservado — _Requirement: 5.3_
- [x] 8.16 Probar `GET edit/confirmar` mostrando al conservado con etiqueta — _Requirement: 5.2_
- [x] 8.17 Probar `POST procesarConfirmacion` en lavados y cambios — _Requirement: 5.5_
- [x] 8.18 Probar `PUT actualizarTicket` en cambios — _Requirement: 5.5_
- [x] 8.19 Verificar que la validación fallida no ejecuta transacción, Cloudinary ni `sync` — _Requirement: 6.6_
- [x] 8.20 Probar que un usuario sin `acceso-asistencia` no ve el enlace al panel — _Requirement: 11.5_

## 9. Property tests

- [x] 9.1 Crear `tests/Feature/Asistencia/AsistenciaOperacionesPropertyTest.php` con al menos 100 iteraciones por propiedad — _Requirement: 13.4_
- [x] 9.2 **Property 1:** listado exacto de activos marcados, sin duplicados y ordenado — _Requirement: 1_
- [x] 9.3 **Property 2:** ids no asistentes rechazados en los endpoints de alta — _Requirement: 6_
- [x] 9.4 **Property 3:** conservación exacta de asignaciones al reenviar `update`/`confirmar` — _Requirements: 5, 9_
- [x] 9.5 **Property 4:** marcas de otra fecha no habilitan al trabajador — _Requirement: 2_
- [x] 9.6 **Property 5:** cambio de día entre render y submit provoca error — _Requirement: 2_
- [x] 9.7 **Property 6:** inactivos nunca como opción nueva; solo conservados — _Requirement: 8_
- [x] 9.8 Etiquetar cada test con `// Feature: asistencia-trabajadores-lavados-cambio-aceite, Property N: <descripción>` — _Requirement: 13.4_
- [x] 9.9 Crear `tests/js/trabajadores-selector.property.test.js` con `fast-check` para `clasificarTrabajadores` — _Requirement: 10.5_

## 10. Actualización de tests existentes

- [x] 10.1 `tests/Feature/Lavado/StoreTest.php`: marcar asistencia del trabajador en `setUp` — _Requirement: 12.5_
- [x] 10.2 `tests/Feature/LavadoCloudinaryTest.php`: marcar asistencia de los trabajadores creados en cada test — _Requirement: 12.5_
- [x] 10.3 `tests/Feature/CambioAceite/StoreTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.4 `tests/Feature/CambioAceite/ConfirmarTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.5 `tests/Feature/CambioAceite/ActualizarTicketTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.6 `tests/Feature/CambioAceite/ReglaStockTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.7 `tests/Feature/CambioAceite/ErroresVisiblesTest.php`: marcar asistencia en `setUp` para que los errores de stock/precio sigan siendo los esperados — _Requirement: 12.5_
- [x] 10.8 `tests/Feature/CambioAceite/ReportTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.9 `tests/Feature/CambioAceiteCloudinaryTest.php`: marcar asistencia de los trabajadores creados — _Requirement: 12.5_
- [x] 10.10 `tests/Feature/CoherenciaTotalesTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.11 `tests/Feature/KardexTest.php`: marcar asistencia del trabajador del test de cambio de aceite — _Requirement: 12.5_
- [x] 10.12 `tests/Feature/ProductoConsumoInternoNoVendibleTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.13 `tests/Feature/OrdenAtencion/OrdenAtencionTest.php`: marcar asistencia en `setUp` — _Requirement: 12.5_
- [x] 10.14 Revisar cualquier otro test que envíe `trabajadores_ids` con `grep` y actualizarlo — _Requirement: 12.5_

## 11. Documentación

- [x] 11.1 Actualizar `.kiro/specs/asistencia/requirements.md` con una referencia cruzada a esta integración — _Requirement: 13_
- [x] 11.2 Documentar en `.kiro/specs/ingresos-module` (módulo de lavados) y `.kiro/specs/cambio-aceite` que el selector depende de la asistencia de hoy — _Requirement: 13_
- [x] 11.3 Registrar en esta spec cualquier decisión de negocio que cambie durante la implementación — _Requirement: 13_

## 12. Verificación y cierre

- [x] 12.1 Ejecutar `vendor/bin/pint` sobre los archivos PHP tocados — _Requirement: 13.6_
- [x] 12.2 Ejecutar `composer run test` y confirmar que no hay regresiones — _Requirement: 13.5_
- [x] 12.3 Ejecutar `npm run test` si se añadió lógica JS pura — _Requirement: 13.6_
- [x] 12.4 Ejecutar `npm run build` si se tocaron módulos JS o vistas — _Requirement: 13.6_
- [x] 12.5 Ejecutar `php artisan migrate:fresh --seed` y verificar que el demo tiene asistencia de hoy — _Requirement: 12.3_
- [ ] 12.6 Prueba manual del flujo completo (asistencia → selector → validación → edición histórica) — _Requirement: 13_ — **pendiente de validación humana**
- [x] 12.7 Verificar que `show`, `ticket`, listados y reportes no cambian — _Requirement: 9.1_
- [x] 12.8 Confirmar que no se agregaron rutas, permisos ni migraciones — _Requirements: 9.3, 11.1, 11.2_

---

## Desviaciones respecto al plan

### Desviación 1 — Validación JS sin `data-validate-group`

La tarea 5.3 preveía `data-validate-group="trabajadores"` + `data-validate-min="1"`
en los checkboxes para que `Validation.validate(form)` los evaluara. Durante la
implementación se descartó:

- `Validation.validate()` solo se invoca en las vistas `create`; en `edit` y
  `confirmar` el formulario se envía con `form.submit()` (que **no** dispara
  `submit`), por lo que el grupo con `data-validate-*` quedaba sin validar en 4
  de las 6 vistas.
- Convivir ambas capas producía dos mensajes para el mismo error
  (`#error-container-trabajadores` del motor y `#error-trabajadores` del
  componente).

**Solución implementada:** el componente renderiza siempre
`#error-trabajadores` y el módulo `trabajadores-selector.js` expone
`validarTrabajadoresSeleccionados(form)`, invocado desde
`initTrabajadoresSelector()` (listener `submit`) y desde `submitActualizar()`
en las dos vistas de confirmación. No se usan `data-validate-group` ni
`#error-container-trabajadores`, y no se duplican mensajes.

### Desviación 2 — `submitActualizar()` valida sin `requestSubmit()`

La tarea 6.14 admitía `requestSubmit()` o `Validation.validate()`. Se optó por
llamar directamente a `validarTrabajadoresSeleccionados(form)` antes de mutar
`action`/`_method`, porque `requestSubmit()` habría vuelto a disparar el listener
de `submit` y, con el botón que invoca `submitActualizar`, se corría el riesgo de
doble envío. El flujo actual valida → muta → `form.submit()`.

### Notas de implementación

- El día operativo es **hoy** (`now()->toDateString()`), no la `fecha`
  documental del ticket: la asistencia habilita personal para trabajar hoy.
- El helper `trabajadoresParaFormulario()` considera "conservado" a cualquier
  trabajador ya asignado en el pivote, incluso si está inactivo.
- La validación de caja sigue ejecutándose antes que la de asistencia en
  `procesarConfirmacion()` (no se alteró el orden de guards existente).
