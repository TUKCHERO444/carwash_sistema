# .kiro/specs/venta-cliente-dni/tasks.md

# Venta con cliente por DNI o cliente genérico — Tareas

**Requisitos:** `requirements.md` · **Diseño:** `design.md`
**Estado (01/12/2026):** fases 1–4 implementadas y suite en verde. Quedan
`5.1.1` (documentación de despliegue) y las pruebas opcionales `4.1.4`/`4.1.7`.
**Depende de:** módulo de ventas y clientes.
**Fuera de alcance:** fidelización, CRM, reportes por cliente y cambios a
pagos/stock/totales.

---

## Fase 0 — Decisiones previas

- [x] **0.1.1** Nombre del cliente genérico: **“Cliente genérico”**.
- [x] **0.1.2** `cliente_id` **obligatorio** en servidor para ventas nuevas.
- [x] **0.1.3** **`restrictOnDelete`** para clientes con ventas.
- [x] **0.1.4** Cliente visible solo en **detalle y ticket**, sin columna en el
      listado.
- [x] **0.1.5** Genérico **excluido** de reportes de clientes/fidelidad.
- [x] **0.1.6** Ticket: cliente real con **nombre + DNI**; genérico solo
      **“Cliente genérico”**, sin imprimir `00000001`.

---

## Fase 1 — Persistencia y datos

### 1.1 Migración
- [x] **1.1.1** Crear
      `database/migrations/2026_12_01_000001_add_cliente_id_to_ventas_table.php`:
      `cliente_id` nullable, FK a `clientes`, `restrictOnDelete`, después de
      `user_id`.
- [x] **1.1.2** Backfill **solo si ya hay ventas**: buscar/crear el cliente
      `00000001` y asignar `cliente_id` a las ventas nulas. En una base nueva lo
      crea el seeder.
- [x] **1.1.3** Verificar que la migración sea reversible sin romper datos.

### 1.2 Modelo
- [x] **1.2.1** Agregar `cliente_id` a `Venta::$fillable`.
- [x] **1.2.2** Agregar `Venta::cliente(): BelongsTo`.
- [x] **1.2.3** Agregar `Cliente::DNI_GENERICO`, `Cliente::generico()` y
      `Cliente::esGenerico()`.

### 1.3 Seeder
- [x] **1.3.1** Crear `database/seeders/ClienteGenericoSeeder.php` con
      `firstOrCreate` por DNI.
- [x] **1.3.2** Registrar el seeder en `DatabaseSeeder` después de
      `ClienteSeeder` y antes de `VentaSeeder`.
- [x] **1.3.3** Actualizar `VentaSeeder` para asignar cliente a cada venta demo.
- [x] **1.3.4** Actualizar `VentaFactory` con `cliente_id => Cliente::factory()`.
- [x] **1.3.5** Prueba de idempotencia del seeder.

---

## Fase 2 — Backend

### 2.1 Consulta de DNI
- [x] **2.1.1** Extender `ClienteConsultaService::porDni()` para devolver
      `cliente_id` cuando el cliente es local.
- [x] **2.1.2** Verificar que `tickets.consultarDni` siga bajo `acceso-ventas`
      y no rompa a otros consumidores.

### 2.2 Alta de cliente desde la venta
- [x] **2.2.1** Crear `VentaClienteController@store` (o método equivalente).
- [x] **2.2.2** Ruta `POST /ventas/cliente` → `ventas.cliente.store`, **antes**
      del resource de ventas y bajo `acceso-ventas`.
- [x] **2.2.3** Validación: DNI 8 dígitos, nombre obligatorio, apellidos y
      teléfono opcionales; normalizar con `DataNormalizer`.
- [x] **2.2.4** Si el DNI existe, devolver el cliente existente.
- [x] **2.2.5** Si el DNI es `00000001`, devolver el genérico.
- [x] **2.2.6** Respuesta JSON con `id`, `dni`, `nombre_completo`.

### 2.3 Venta
- [x] **2.3.1** `VentaController@create`: pasar `Cliente::generico()` a la vista.
- [x] **2.3.2** `VentaController@store`: validar `cliente_id` requerido y
      existente, con mensaje en español.
- [x] **2.3.3** Guardar `cliente_id` en `Venta::create`.
- [x] **2.3.4** Eager load `cliente` en index/show/ticket.

### 2.4 Protección del genérico
- [x] **2.4.1** Bloquear `update` y `destroy` del cliente genérico con mensaje.
- [x] **2.4.2** Manejar el error de FK al borrar un cliente con ventas.
- [x] **2.4.3** Excluir el genérico de reportes de clientes: hoy no aparece en
      `topClientes` porque ese reporte solo suma lavados/cambios; si se agrega
      un reporte por cliente de ventas, filtrar `dni = 00000001`.

---

## Fase 3 — Interfaz

### 3.1 Blade
- [x] **3.1.1** Agregar el bloque **Cliente** dentro del formulario, antes de
      “Buscar producto”.
- [x] **3.1.2** Input DNI, botón Buscar, botón Cliente genérico, hidden
      `cliente_id`, área de estado y panel de alta.
- [x] **3.1.3** Chip de cliente seleccionado con “Cambiar”.
- [x] **3.1.4** Datos `window.ventaCliente` con genérico y URLs.
- [x] **3.1.5** Errores de validación inline y `aria-live`.
- [x] **3.1.6** Modo oscuro, móvil y foco accesible.

### 3.2 JS
- [x] **3.2.1** Crear `resources/js/ventas/cliente.js` con
      `initClienteVenta()`.
- [x] **3.2.2** Buscar DNI: fetch, estados, render, manejo de API caída.
- [x] **3.2.3** Alta: POST con CSRF, 422, selección automática.
- [x] **3.2.4** Genérico: asignar ID y mostrar chip.
- [x] **3.2.5** “Cambiar”: limpiar selección y hidden.
- [x] **3.2.6** Guardia de submit: sin cliente, mostrar error y enfocar.
- [x] **3.2.7** Importar desde `create.js`; sin scripts inline.

### 3.3 Visualización
- [x] **3.3.1** `ventas/show`: fila Cliente con nombre + DNI.
- [x] **3.3.2** `ventas/ticket`: cliente real con nombre + DNI; genérico solo
      “Cliente genérico”; respetar ancho e impresión.
- [x] **3.3.3** **No** agregar columna Cliente al listado de ventas.
- [x] **3.3.4** Eager load `cliente` en `VentaController@show` y `@ticket`.

---

## Fase 4 — Pruebas

### 4.1 Nuevas
- [x] **4.1.1** `ClienteGenericoSeederTest`.
- [x] **4.1.2** `VentaClienteTest`: formulario, búsqueda, alta, duplicado,
      genérico, venta sin cliente, venta real/genérica, permisos.
- [x] **4.1.3** `ClienteGenericoProtegidoTest`.
- [ ] **4.1.4** Migración/backfill de ventas históricas.
- [x] **4.1.5** Prueba de interfaz: bloque visible, botón genérico y guardia de
      submit.
- [x] **4.1.6** Prueba de ticket: cliente real con nombre + DNI; genérico solo
      “Cliente genérico” sin `00000001`.
- [ ] **4.1.7** Property test opcional de normalización/idempotencia.

### 4.2 Regresión
- [x] **4.2.1** Actualizar `CoherenciaTotalesTest` (7 envíos).
- [x] **4.2.2** Actualizar `KardexTest` (2).
- [x] **4.2.3** Actualizar `ProductoConsumoInternoNoVendibleTest` (2).
- [x] **4.2.4** Actualizar `StockAgotadoAlertaTest` (1).
- [x] **4.2.5** `composer run test`.
- [x] **4.2.6** `npm run test` y `npm run build`.
- [x] **4.2.7** `vendor/bin/pint`.

---

## Fase 5 — Despliegue y documentación

- [ ] **5.1.1** Documentar migración + seeder + build en `docs/demo-ia-local.md`
      o en la guía de despliegue correspondiente.
- [x] **5.1.2** Verificar el flujo completo: DNI encontrado, DNI nuevo,
      genérico y venta sin cliente.
- [x] **5.1.3** Revisar ticket y detalle con cliente.
- [x] **5.1.4** Confirmar que stock, pagos y caja no cambiaron.

---

## Orden recomendado y esfuerzo

| Fase | Depende de | Esfuerzo |
|---|---|---|
| 0 | — | 0.1 d |
| 1 | 0 | 0.4 d |
| 2 | 1 | 0.5 d |
| 3 | 2 | 0.7 d |
| 4 | 1–3 | 0.6 d |
| 5 | todas | 0.2 d |

**Total: ~2.5 días.**

---

## Definición de terminado (DoD)

1. Toda venta nueva tiene cliente real o genérico.
2. El bloque Cliente permite buscar, crear y usar el genérico.
3. El DNI `00000001` existe por seeder y por creación defensiva.
4. El genérico no se puede editar ni eliminar.
5. Las ventas históricas quedan backfilleadas.
6. El detalle muestra el cliente; el ticket real muestra nombre + DNI y el
   genérico solo “Cliente genérico”.
7. El listado no agrega columna Cliente.
8. El genérico queda excluido de reportes de clientes/fidelidad.
9. Las 12 pruebas de ventas actualizadas y la suite en verde.
10. Modo oscuro y móvil verificados.
11. No cambió el flujo de caja, stock, pagos ni totales.
