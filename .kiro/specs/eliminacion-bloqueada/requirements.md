# Requisitos — Eliminación bloqueada por datos vinculados

## Contexto

La base de datos protege la trazabilidad con FK `restrict` (ventas, compras,
pagos, caja, inventario, auditoría). Cuando un registro tiene vínculos, la
eliminación debe rechazarse. Antes, algunos controladores no lo comprobaban y la
excepción de Laravel llegaba a la pantalla (error 500), lo que rompía la
experiencia de usuario.

## Objetivos

1. Ninguna eliminación bloqueada por integridad referencial debe mostrar la
   excepción de Laravel ni una página de error.
2. El usuario debe recibir un aviso global (modal de advertencia) que explique
   que el registro tiene datos vinculados y que debe editarlo o desactivarlo.
3. No se modifican las migraciones ni las reglas `cascade`/`restrict` vigentes.

## Requisitos funcionales

- **R1.** Ante una petición `DELETE` que viole una FK, el sistema redirige a la
  pantalla anterior con un flash `eliminacion_bloqueada` y un mensaje claro.
- **R2.** El layout autenticado expone ese flash a JavaScript y muestra un modal
  con SweetAlert2 (título "No se puede eliminar"), con explicación y sugerencia.
- **R3.** Los controladores de catálogos comprueban los vínculos antes de borrar
  para dar un mensaje específico (producto, proveedor, usuario, cliente, marca,
  categoría, servicio, tipo de vehículo, método de pago, trabajador, vehículo,
  rol, venta, lavado y cambio de aceite).
- **R4.** Los archivos (fotos) se eliminan solo después de que el registro se
  borró correctamente; un borrado rechazado no debe perder la imagen.
- **R5.** Las peticiones AJAX reciben `409` con `{ message, vinculado: true }`.

## Fuera de alcance

- Reemplazar `restrict` por `cascade`.
- Implementar borrado lógico o auditoría adicional.
