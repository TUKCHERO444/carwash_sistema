# .kiro/specs/venta-cliente-dni/requirements.md

# Venta con cliente por DNI o cliente genérico — Requisitos

**Feature:** `venta-cliente-dni`
**Alcance:** asociar un cliente a cada venta del panel de venta rápida,
buscándolo por DNI o usando un cliente genérico, y mostrarlo en el detalle y en
el **ticket de venta**.
**Depende de:** módulo de ventas, clientes, `ClienteConsultaService`,
`DataNormalizer`, `DniApiService`, permisos `acceso-ventas`.
**Fuera de alcance:** programa de fidelización, CRM, segmentación de clientes,
reportes por cliente (se pueden agregar después) y cambios al flujo de pagos,
stock o totales.

---

## 0. Contexto y hallazgos

El formulario actual de **Nueva venta** (`resources/views/ventas/create.blade.php`)
no tiene ningún campo de cliente. La tabla `ventas` tampoco tiene `cliente_id`:
la venta rápida solo guarda productos, totales, pagos, usuario y caja.

Por tanto, esta feature no es solo de interfaz: requiere **persistencia nueva**
(`ventas.cliente_id`), un cliente genérico y un flujo de búsqueda/creación.

Actores:

- **Vendedor**: registra la venta con DNI o con el cliente genérico.
- **Administrador**: puede consultar y mantener clientes.
- **Sistema**: busca, crea, valida y asocia el cliente.

### Decisiones confirmadas

| Tema | Decisión |
|---|---|
| Nombre del genérico | **Cliente genérico** |
| DNI del genérico | **00000001** |
| Cliente en la venta | **Obligatorio** (real o genérico) |
| Borrado de clientes con ventas | **Restringir** (`restrictOnDelete`) |
| Cliente en el listado de ventas | **No**; solo detalle y ticket |
| Genérico en reportes de clientes | **Excluido** |
| Datos del ticket | **Nombre + DNI** para cliente real |
| Genérico en el ticket | Solo **“Cliente genérico”**, sin imprimir `00000001` |

---

## 1. Cliente en la venta (RF-VEN)

### RF-VEN-01 — Bloque de cliente
El formulario de nueva venta debe mostrar un bloque **Cliente** antes de la
búsqueda de productos. Debe incluir:

- campo DNI de 8 dígitos,
- botón **Buscar**,
- botón **Cliente genérico**,
- área de estado (encontrado, no encontrado, genérico, error),
- campo oculto `cliente_id` que se envía con la venta.

**Criterios de aceptación**

- **Dado** el formulario abierto, **entonces** se ve el bloque Cliente.
- **Dado** una venta enviada sin `cliente_id`, **entonces** el servidor la
  rechaza con un mensaje claro.

### RF-VEN-02 — Búsqueda por DNI
La búsqueda debe:

1. Normalizar el DNI.
2. Buscar primero en `clientes`.
3. Si no existe, consultar la API de DNI para autocompletar nombres.
4. Si la API falla, no bloquear: permitir el registro manual.

**Criterios de aceptación**

- **Dado** un DNI registrado, **entonces** se muestra el cliente y se asigna su
  `cliente_id`.
- **Dado** un DNI no registrado con API disponible, **entonces** se abre el
  formulario de alta con los nombres precargados.
- **Dado** un DNI no registrado con API caída, **entonces** se abre el alta
  manual sin error 500.
- **Dado** un DNI inválido, **entonces** se muestra un error de formato.

### RF-VEN-03 — Alta de cliente desde la venta
Si el DNI no existe, se debe poder registrar el cliente sin salir del formulario.

- DNI obligatorio y único.
- Nombres obligatorios.
- Apellidos y teléfono opcionales.
- Normalización con `DataNormalizer`.
- Si el DNI ya existe (doble clic o carrera), devolver el cliente existente.
- Si el DNI es `00000001`, devolver el cliente genérico.

**Criterios de aceptación**

- **Dado** un DNI nuevo con nombres, **entonces** se crea el cliente y queda
  seleccionado en la venta.
- **Dado** un DNI ya existente, **entonces** no se duplica y se usa el existente.
- **Dado** un DNI inválido o sin nombres, **entonces** se muestran errores y no
  se crea nada.

### RF-VEN-04 — Cliente genérico
Debe existir un cliente único:

- DNI: **`00000001`**
- Nombre: **“Cliente genérico”**
- Sin apellidos ni teléfono obligatorios.

El botón **Cliente genérico** asigna ese cliente a la venta sin pedir DNI.

**Criterios de aceptación**

- **Dado** el botón pulsado, **entonces** el campo oculto toma el ID del cliente
  genérico y la venta puede registrarse.
- **Dado** que el cliente genérico no existe, **entonces** se crea de forma
  defensiva al abrir el formulario (no se depende solo del seeder).
- **Dado** el DNI `00000001`, **entonces** se resuelve al cliente genérico, no a
  un cliente nuevo.

### RF-VEN-05 — Venta siempre con cliente
Toda venta nueva debe tener un cliente real o el genérico.

- Validación de servidor: `cliente_id` requerido y existente.
- Validación de cliente: no permitir enviar sin selección.
- El flujo de productos, stock, pagos, totales y caja no cambia.

**Criterios de aceptación**

- **Dado** una venta con cliente real, **entonces** se guarda con su
  `cliente_id`.
- **Dado** una venta con el genérico, **entonces** se guarda con el ID genérico.
- **Dado** una venta sin cliente, **entonces** se rechaza y no se descuenta
  stock ni se registra pago.

---

## 2. Datos y persistencia (RF-DAT)

### RF-DAT-01 — `ventas.cliente_id`
Agregar una FK `cliente_id` a `ventas`, nullable para datos históricos y
obligatoria a nivel de aplicación para ventas nuevas.

- `cliente_id` nullable en BD para datos históricos, pero **obligatorio en la
  aplicación** para ventas nuevas.
- `restrictOnDelete`: no se puede borrar un cliente con ventas; el cliente
  genérico queda protegido además en el controlador.
- Backfill de ventas históricas al cliente genérico.
- Relación `Venta::cliente()`.

**Criterios de aceptación**

- **Dado** una venta nueva, **entonces** `cliente_id` queda informado.
- **Dado** una venta histórica sin cliente, **entonces** el backfill la asigna
  al genérico.
- **Dado** un cliente con ventas, **entonces** no se puede eliminar sin un aviso
  claro (o se reasigna, según la decisión final).

### RF-DAT-02 — Seeder del cliente genérico
Debe existir un seeder idempotente que garantice el DNI `00000001`.

- Se ejecuta en `DatabaseSeeder` después de `ClienteSeeder`.
- `firstOrCreate` por DNI.
- No sobrescribe cambios manuales del nombre si ya existe.

**Criterios de aceptación**

- **Dado** `migrate:fresh --seed`, **entonces** existe un solo cliente con DNI
  `00000001`.
- **Dado** el seeder ejecutado dos veces, **entonces** no hay duplicados.

### RF-DAT-03 — Datos demo
`VentaSeeder` y `VentaFactory` deben asignar un cliente a sus ventas.

- Demo: clientes reales aleatorios o el genérico.
- Tests: `VentaFactory` crea un cliente por defecto.

**Criterios de aceptación**

- **Dado** el seeder de ventas, **entonces** todas las ventas demo tienen
  `cliente_id`.
- **Dado** una venta de fábrica, **entonces** tiene un cliente válido.

---

## 3. Interfaz (RF-UI)

### RF-UI-01 — Estados del bloque Cliente
- **Sin seleccionar:** DNI vacío, botones Buscar y Cliente genérico.
- **Encontrado:** nombre + DNI, botón “Cambiar”.
- **No encontrado:** formulario de alta con DNI fijo, nombres, apellidos y
  teléfono; botón “Guardar y usar”.
- **Genérico:** “Cliente genérico · DNI 00000001”, botón “Cambiar”.
- **Error:** mensaje inline, sin bloquear el resto del formulario.

### RF-UI-02 — Convenciones
- Modo oscuro, móvil y accesibilidad (`aria-live`, labels, foco).
- Sin `<script>` de comportamiento inline; solo datos en `window.*`.
- El bloque debe verse por encima de “Buscar producto”.
- El resto del formulario no cambia visualmente.

### RF-UI-03 — Visualización
La venta debe mostrar el cliente en:

- detalle de la venta (`show`),
- **ticket de venta** (nota de venta imprimible).

No se agrega columna Cliente al listado de ventas.

**Criterios de aceptación**

- **Dado** una venta con cliente real, **entonces** el detalle y el ticket
  muestran **nombre + DNI**.
- **Dado** una venta con el cliente genérico, **entonces** el ticket muestra
  solo **“Cliente genérico”**, sin imprimir `00000001`.
- **Dado** el listado de ventas, **entonces** no se agrega la columna Cliente.
- **Dado** el ticket, **entonces** el nombre del cliente no rompe el ancho de
  la nota de venta y se imprime correctamente.

---

## 4. Seguridad y permisos (RF-SEG)

### RF-SEG-01 — Permisos
- Formulario, búsqueda y alta: `acceso-ventas`.
- No se exige `acceso-clientes` para vender.
- La administración de clientes sigue con `acceso-clientes`.

### RF-SEG-02 — Validación y normalización
- DNI: 8 dígitos, regex, unique.
- Nombres: reglas existentes de `ClienteController`/`DataNormalizer`.
- No confiar en el `cliente_id` del navegador: validar `exists`.
- Rate limit o reutilización del endpoint de consulta existente.

### RF-SEG-03 — Cliente genérico protegido
- No se puede eliminar ni renombrar desde el CRUD de clientes.
- Si se intenta, mensaje claro.
- El sistema lo recrea si falta.

---

## 5. Pruebas y regresión (RF-TEST)

- Migración y backfill.
- Seeder idempotente.
- Búsqueda encontrada/no encontrada/API caída/DNI inválido.
- Alta de cliente y DNI duplicado.
- Venta con cliente real y con genérico.
- Venta sin cliente rechazada sin efectos secundarios.
- Permisos: sin `acceso-ventas` no se accede.
- Cliente genérico protegido.
- Modo oscuro y móvil.
- Actualizar las 12 pruebas que hoy envían `ventas.store` sin `cliente_id`.

---

## 6. Fuera de alcance

- Fidelización, puntos, cupones.
- Historial de compras por cliente en el panel de venta.
- Reportes segmentados por cliente (se pueden agregar después).
- Facturación electrónica.
- Cambios al stock, pagos, totales o caja.
