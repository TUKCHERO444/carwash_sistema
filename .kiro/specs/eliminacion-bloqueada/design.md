# Diseño — Eliminación bloqueada por datos vinculados

## Componentes

| Pieza | Responsabilidad |
| --- | --- |
| `App\Support\EliminacionBloqueada` | Mensaje estándar, flash `eliminacion_bloqueada`, detección de violación de FK y respuesta web/JSON. |
| `bootstrap/app.php` | Red de seguridad global: intercepta `QueryException` de FK en peticiones `DELETE`. |
| `resources/js/eliminacion-bloqueada.js` | Modal global con SweetAlert2; funciones puras para tests. |
| `resources/views/layouts/app.blade.php` | Inyecta `window.eliminacionBloqueada` antes de `@vite`. |
| Controladores `destroy()` | Comprobaciones específicas antes de borrar y orden correcto de efectos. |

## Flujo

1. El usuario confirma la eliminación (modal de `confirmations.js`).
2. Si el controlador detecta vínculos, responde con
   `EliminacionBloqueada::redirigir(...)` (flash `error` + `eliminacion_bloqueada`).
3. Si algún vínculo se escapa de las comprobaciones, la FK lanza
   `QueryException`; el manejador global comprueba SQLSTATE `23000` + mensaje de
   FK y redirige con el mismo flash (sin pantalla de error).
4. Al cargar la vista, el layout expone el flash y
   `eliminacion-bloqueada.js` abre el modal.

## Detección de FK

`EliminacionBloqueada::esViolacionDeVinculos()` exige:

- SQLSTATE `23000`.
- Mensaje con `foreign key`, `parent row` o `reference constraint` (SQLite,
  MySQL/MariaDB, PostgreSQL, SQL Server).

Así se descartan otros errores `23000` como `NOT NULL constraint failed`.

## Decisiones

- Se conserva el flash `error` para que el banner de las vistas siga funcionando
  como respaldo sin JavaScript.
- El modal es global (una sola implementación) y no requiere tocar cada listado.
- La foto se elimina después del `delete()` en producto, servicio, lavado y
  cambio de aceite para no perder archivos si el borrado se rechaza.

## Pruebas

- `tests/Feature/EliminacionBloqueadaTest.php`: producto, proveedor y usuario
  bloqueados; producto libre eliminado; detección de FK vs `NOT NULL`.
- `tests/js/eliminacion-bloqueada.test.js`: mensaje, HTML escapado y modal.
