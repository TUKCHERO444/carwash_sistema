# Tareas — Eliminación bloqueada por datos vinculados

- [x] 1. Crear `App\Support\EliminacionBloqueada` (flash, mensaje, detección de FK, respuesta web/JSON).
- [x] 2. Registrar la red de seguridad global para `QueryException` en `bootstrap/app.php`.
- [x] 3. Crear `resources/js/eliminacion-bloqueada.js` e importarlo desde `resources/js/app.js`.
- [x] 4. Inyectar el flash `eliminacion_bloqueada` en `resources/views/layouts/app.blade.php`.
- [x] 5. Comprobar vínculos en los `destroy()` de producto, proveedor, usuario, cliente, marca, categoría, servicio, tipo de vehículo, método de pago, trabajador, vehículo, rol, venta, lavado y cambio de aceite.
- [x] 6. Mover la eliminación de fotos a después del `delete()` (producto, servicio, lavado y cambio de aceite).
- [x] 7. Añadir `tests/Feature/EliminacionBloqueadaTest.php`.
- [x] 8. Añadir `tests/js/eliminacion-bloqueada.test.js`.
- [x] 9. Ejecutar `composer run test`, `npm run test` y `vendor/bin/pint`.
