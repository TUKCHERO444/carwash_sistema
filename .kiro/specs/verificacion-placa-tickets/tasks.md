# Plan de Implementación: verificacion-placa-tickets

## Visión general

Convertir la verificación de placa en un paso obligatorio en `lavados/create` y `cambio-aceite/create`, y blindar los dos `store` para que una placa existente use al dueño actual sin duplicar clientes ni reasignar vehículos. Sin cambios de esquema.

**Estado:** implementada el 2026-11-07. Tareas en orden sugerido.

---

## Tareas

- [x] 1. Extender `resources/js/buscador-placa.js` con callback opcional
  - [x] 1.1 Cambiar la firma a `initBuscadorPlaca({ onVerificacion } = {})`.
  - [x] 1.2 Agregar el helper `notificar(estado, datos)` que solo invoca si `onVerificacion` es función.
  - [x] 1.3 Disparar `notificar('pendiente')` en el listener `input` de `#placa`, después de `reiniciarBusqueda()` y `pintarBotones()`.
  - [x] 1.4 Disparar `notificar('encontrada', { cliente, vehiculo })` en la rama de éxito con vehículo.
  - [x] 1.5 Disparar `notificar('noEncontrada')` en la rama de éxito sin vehículo.
  - [x] 1.6 Disparar `notificar('error')` en el `catch` del fetch; no desbloquear.
  - [x] 1.7 No notificar nada en la inicialización (preserva `old()` tras error de validación).
  - _Requisitos: 1.2, 1.4, 1.5, 1.6, 5.2_

- [x] 2. Agregar protección de servidor en `app/Services/ClienteVehiculoService.php`
  - [x] 2.1 Inyectar `DataNormalizer` en el constructor.
  - [x] 2.2 Implementar `duenoVerificado(Request $request): ?Cliente`.
    - Placa normalizada con `Vehiculo::normalizarPlaca`.
    - Sin vehículo o sin cliente → `null`.
    - Con vehículo y cliente → validar coincidencia; si no coincide, lanzar `ValidationException::withMessages(['placa' => …])`.
  - [x] 2.3 Implementar `coincideConDueno(Request $request, Cliente $dueno): bool`.
    - Si el dueño tiene DNI → comparar DNI normalizado.
    - Si no tiene DNI pero tiene nombre → comparar nombre normalizado y en minúsculas.
    - Si no tiene nombre ni DNI (fantasma) → `true`.
  - [x] 2.4 Implementar `completarCliente(Cliente $cliente, Request $request): Cliente`.
    - Completar solo campos vacíos (`nombre`, `telefono`, `dni`, `apellido_paterno`, `apellido_materno`).
    - Nunca sobrescribir datos existentes.
  - [x] 2.5 Verificar que `obtenerCliente()` y `obtenerVehiculo()` mantengan su comportamiento actual.
  - _Requisitos: 3.1, 3.2, 3.3, 3.4, 3.5, 4.1, 4.2, 4.3_

- [x] 3. Integrar la guardia en `LavadoController::store`
  - [x] 3.1 Llamar `$dueno = $this->clienteVehiculoService->duenoVerificado($request);` después de `$request->validate(...)` y antes del `try`.
  - [x] 3.2 Dentro de la transacción, reemplazar `$cliente = obtenerCliente($request)` por:
    ```php
    $cliente = $dueno
        ? $this->clienteVehiculoService->completarCliente($dueno, $request)
        : $this->clienteVehiculoService->obtenerCliente($request);
    ```
  - [x] 3.3 Actualizar el `use` del closure a `use ($request, &$lavado, $dueno)`.
  - [x] 3.4 Confirmar que el error de `placa` se muestra en el bloque `@error('placa')` existente.
  - [x] 3.5 No tocar `update()` ni `procesarConfirmacion()`.
  - _Requisitos: 3.1-3.10, 5.1_

- [x] 4. Integrar la guardia en `CambioAceiteController::store`
  - [x] 4.1 Llamar `$dueno = $this->clienteVehiculoService->duenoVerificado($request);` después del control de stock y de `normalizarLineas()`, antes del `try`.
  - [x] 4.2 Dentro de la transacción, reemplazar `$cliente = obtenerCliente($request)` por el mismo patrón de 3.2.
  - [x] 4.3 Actualizar el `use` del closure a `use ($request, $lineasDetalle, $dueno)`.
  - [x] 4.4 No tocar `update()`, `procesarConfirmacion()` ni `actualizarTicket()`.
  - _Requisitos: 3.1-3.10, 5.1_

- [x] 5. Reestructurar `resources/views/lavados/create.blade.php`
  - [x] 5.1 Mover el bloque «Placa» (actuales líneas 72-92) y «Opciones de búsqueda de placa» (94-112) justo después del partial de errores (línea 43).
  - [x] 5.2 Insertar `#aviso-verificacion` después de `#placa-opciones`.
  - [x] 5.3 Abrir `<fieldset id="campos-ticket" disabled class="transition-opacity disabled:opacity-60">` antes del bloque «Vehículo».
  - [x] 5.4 Cerrar `</fieldset>` antes de `</form>` (después del bloque de submit).
  - [x] 5.5 Ocultar `#btn-continuar-registro` con la clase `hidden` (no eliminarlo del DOM).
  - [x] 5.6 Actualizar el texto de ayuda de `#placa-opciones` para explicar el flujo obligatorio.
  - _Requisitos: 1.1-1.10, 2.1-2.7_

- [x] 6. Reestructurar `resources/views/cambio-aceite/create.blade.php`
  - [x] 6.1 Insertar `#aviso-verificacion` después de `#placa-opciones` (línea 85).
  - [x] 6.2 Abrir `<fieldset id="campos-ticket" disabled …>` antes de «Nombre» (línea 87).
  - [x] 6.3 Cerrar `</fieldset>` antes de `</form>` (después del submit, línea 306).
  - [x] 6.4 Ocultar `#btn-continuar-registro` (línea 79) con `hidden`.
  - [x] 6.5 Actualizar el texto de ayuda.
  - [x] 6.6 No reordenar campos: la placa ya es el primer campo.
  - _Requisitos: 1.1-1.10, 2.1-2.7_

- [x] 7. Crear `resources/js/utils/verificacion-placa.js`
  - [x] 7.1 Exportar `debeDesbloquear(estado)` (puro, testeable).
  - [x] 7.2 Exportar `initGateVerificacion({ formId })` con el manejo de `#campos-ticket`, `#aviso-verificacion` y `nombre`/`dni`/`telefono`.
  - [x] 7.3 En `encontrada`: pintar datos canónicos, desbloquear y aplicar `readOnly` si el dueño tiene nombre o DNI.
  - [x] 7.4 En `encontrada` con cliente fantasma: mantener los campos editables y la nota visible.
  - [x] 7.5 En `noEncontrada`: desbloquear y quitar `readOnly`.
  - [x] 7.6 En `pendiente`: bloquear, limpiar `nombre`/`dni`/`telefono` y mostrar el aviso.
  - [x] 7.7 En `error`: bloquear sin limpiar y mostrar el aviso.
  - [x] 7.8 Agregar listener de `submit` que haga `preventDefault()` si no hay verificación vigente y enfoque `#placa`.
  - _Requisitos: 1.2-1.10, 2.1-2.7_

- [x] 8. Integrar el gate en `resources/js/lavados/create.js`
  - [x] 8.1 Importar `initGateVerificacion`.
  - [x] 8.2 Reemplazar `initBuscadorPlaca();` por `initBuscadorPlaca({ onVerificacion: initGateVerificacion({ formId: 'form-lavado' }) });`.
  - [x] 8.3 Mantener el listener existente de `Validation.validate(form)`.
  - _Requisitos: 1.1-1.10_

- [x] 9. Integrar el gate en `resources/js/cambio-aceite/create.js`
  - [x] 9.1 Importar `initGateVerificacion`.
  - [x] 9.2 Reemplazar `initBuscadorPlaca();` (línea 127) por la versión con `formId: 'form-cambio-aceite'`.
  - [x] 9.3 Mantener el listener existente de `Validation.validate(form)`.
  - _Requisitos: 1.1-1.10_

- [x] 10. Tests Feature
  - [x] 10.1 Crear `tests/Feature/VerificacionPlacaTicketTest.php` (o dos archivos por módulo) con `RefreshDatabase`, `RegistraAsistencia` y permiso `acceso-ventas`.
  - [x] 10.2 Lavados: placa nueva → crea cliente y vehículo.
  - [x] 10.3 Lavados: placa existente sin DNI, mismo nombre → no duplica cliente ni reasigna vehículo.
  - [x] 10.4 Lavados: placa existente con DNI, nombre distinto → no sobrescribe el nombre.
  - [x] 10.5 Lavados: placa existente con datos distintos → `assertSessionHasErrors('placa')`, sin ticket nuevo ni cambios.
  - [x] 10.6 Lavados: cliente fantasma → completa el mismo cliente, sin duplicar.
  - [x] 10.7 Cambio de aceite: repetir 10.2-10.6 sobre `cambio-aceite/store`.
  - [x] 10.8 Ajustar tests existentes de `LavadoTest`/`CambioAceiteTest` que asuman el comportamiento anterior.
  - _Requisitos: 6.1, 6.2, 6.3_

- [x] 11. Test JS opcional del estado del gate
  - [x] 11.1 Crear `tests/js/verificacion-placa.property.test.js` con `fast-check` para `debeDesbloquear(estado)`.
  - [x] 11.2 Verificar que solo `encontrada` y `noEncontrada` devuelvan `true`.
  - _Requisitos: 6.3_

- [x] 12. Verificación y documentación
  - [x] 12.1 `vendor/bin/pint`.
  - [x] 12.2 `npm run build`.
  - [x] 12.3 `npm run test`.
  - [x] 12.4 `php artisan test --filter="Lavado|CambioAceite|VerificacionPlaca"`.
  - [x] 12.5 Ejecutar la suite completa si el tiempo lo permite; comparar fallos preexistentes.
  - [x] 12.6 Actualizar `docs/alcance-flujo-mixto-clientes-vehiculos.md`: `ClienteAutomotorService` → `ClienteVehiculoService`, `automotores` → `vehiculos`, y describir el gate. _(hecho el 2026-11-07 en la fase de documentación)_
  - [x] 12.7 Marcar esta spec como implementada al terminar.
  - _Requisitos: 6.4, 6.5_

- [x] 13. Corrección: reverificación automática tras error de validación
  - [x] 13.1 `buscador-placa.js`: opción `autoVerificar` que ejecuta `buscarCliente()` al cargar si la placa inicial es válida.
  - [x] 13.2 Descartar respuestas de búsquedas cuya placa haya cambiado mientras estaban en vuelo.
  - [x] 13.3 Activar `autoVerificar: true` en `lavados/create.js` y `cambio-aceite/create.js`.
  - [x] 13.4 Actualizar requisitos/diseño: la recarga por validación ya no exige otro clic.
  - [x] 13.5 `asignarCanonico` conserva lo escrito (incluido `old()`) cuando el cliente verificado no tiene el dato, para no vaciar el formulario de un cliente fantasma.
  - [x] 13.6 Property test de `asignarCanonico` en `tests/js/verificacion-placa.property.test.js`.
  - _Requisitos: 1.9_

---

## Orden sugerido de commits

1. `feat: exige verificar la placa antes de crear tickets de lavado y cambio de aceite`
2. `fix: evita duplicar clientes y reasignar vehículos al crear tickets`
3. `test: cubre la verificación de placa en los stores de lavados y cambio de aceite`
4. `docs: documenta el flujo de verificación de placa en tickets`

---

## Notas de implementación

- El error de validación debe lanzarse **antes** del `try` de cada `store`; de lo contrario el `catch (\Throwable)` muestra el mensaje genérico.
- No se requiere entrada nueva en `vite.config.js`: `verificacion-placa.js` es una dependencia importada por `create.js`.
- El callback de `initBuscadorPlaca` es opcional; sin él, `edit` y `confirmar` se comportan igual.
- La PK `vehiculos.placa` sigue siendo la última barrera contra duplicados en carreras.
- No tocar caja, pagos, totales ni auditoría.
