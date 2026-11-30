# Análisis del esquema de base de datos frente a formularios y lógica de servidor

**Sistema:** carwash_sistema (Laravel 12 / PHP 8.2)
**Fecha del análisis:** 30/11/2026
**Fuente de verdad:** `database/migrations/**` (102 migraciones) y esquema resultante de aplicarlas.
**Alcance:** estructura SQL, datos y relaciones que construyen las migraciones; contraste con los campos de los formularios Blade, las reglas de validación de los controladores y la lógica de servicios que persiste datos.

---

## 1. Resumen ejecutivo

| Métrica | Valor |
|---|---|
| Migraciones | 102 |
| Tablas resultantes | 56 (48 de dominio + 8 de infraestructura Laravel) |
| Índices/unique resultantes | 72 |
| Controladores con `validate()` revisados | 30 |
| Vistas de formulario revisadas | 60+ (CRUD, tickets, caja, compras, devoluciones, ajustes, web) |
| Servicios de persistencia revisados | `PagoService`, `TotalesService`, `ClienteVehiculoService`, `KardexService`, `CajaService`, `AuditService`, `DataNormalizer` |

### Veredictos globales

La base de datos y la lógica de servidor están **alineadas en la mayoría de campos de identidad y catálogo** (DNI, placa, nombres, RUC, códigos, precios de compra). Las desviaciones se concentran en cuatro patrones:

1. **Importes sin tope superior** en validación frente a `decimal(10,2)` / `decimal(8,2)`. La aplicación acepta cualquier número positivo; MySQL en modo estricto rechaza valores > 99 999 999.99 (o > 999 999.99 en `pago_diario`).
2. **Longitudes de texto no replicadas en el HTML**: hay formularios sin `maxlength` (producto, marca, egreso, observación de venta) y al menos un formulario con un `maxlength` **mayor** que la columna (`vehiculos/create` → nombre del dueño 100 vs `clientes.nombre(50)`).
3. **Acciones de auditoría compuestas** que superan `registros_auditoria.accion varchar(30)` (“publicó la página Quiénes somos” = 31 caracteres, “publicó los ajustes de identidad” = 32). En MySQL estricto esto rompe la publicación del sitio.
4. **Confianza puntual en importes del cliente** en la confirmación/edición de lavados (a diferencia de ventas, compras y cambios de aceite, que recalculan o validan coherencia).

### Hallazgos priorizados

| # | Severidad | Módulo | Hallazgo | Evidencia |
|---|---|---|---|---|
| H1 | **Alta** | Auditoría / Sitio web | `registros_auditoria.accion` es `varchar(30)`, pero `PublicadorService` escribe “publicó la página {nombre}” y “publicó los ajustes de {clave}”. Varias páginas/ajustes reales superan 30 caracteres y MySQL estricto lanza *Data too long*. | `2026_08_30_000002_create_registros_auditoria_table.php`; `app/Services/Sitio/PublicadorService.php:32,98`; `SitioDefaults::PAGINAS` |
| H2 | **Alta** | Vehículos → Clientes | El formulario de vehículo permite `nombre` de 100 caracteres, la validación 50 y la columna `clientes.nombre` es `varchar(50) NOT NULL`. | `resources/views/vehiculos/create.blade.php`; `VehiculoController::reglasVehiculo()`; migración `2026_08_22_000004`, `2026_11_30_000002` |
| H3 | **Alta** | Lavados | `procesarConfirmacion()` y `update()` guardan `precio`/`total` enviados por el cliente (`min:0` / `gt:0`, sin tope ni recálculo), mientras `store()` sí los calcula en servidor. | `LavadoController::store()` vs `procesarConfirmacion()` / `update()` |
| H4 | **Media** | Ventas | `detalle_ventas.precio_unitario` se toma del request; solo se exige `> 0` y coherencia interna con `subtotal`. No se contrasta contra `productos.precio_venta`. | `VentaController::store()` + `TotalesService` |
| H5 | **Media** | Productos / Servicios / Tipos / Egresos / Pagos | Precios e importes sin `max:` en validación frente a `decimal(10,2)`. Un POST manipulado produce error SQL 22003 (fuera de rango) en MySQL estricto. | Reglas `numeric` sin `max` en `ProductoController`, `ServicioController`, `TipoVehiculoController`, `CajaController`, `PagoService` |
| H6 | **Media** | Marcas / Servicios | `marcas.foto` y `servicios.imagen` son `varchar(255)` pero almacenan `secure_url` de Cloudinary; en `productos`, `lavados` y `cambios` la misma URL se guarda en `TEXT`. Asimetría y riesgo de truncamiento. | Migraciones `2026_09_15`, `2026_09_13`; migraciones `2026_05_16` (TEXT en productos/lavados) |
| H7 | **Media** | Ventas / Devoluciones | Correlativos `VTA-####` y `DEV-####` se generan con `max(id)+1` sin bloqueo; dos peticiones concurrentes pueden chocar contra el índice `unique`. | `VentaController::store()`, `DevolucionVentaController::store()` |
| H8 | **Baja** | Clientes | `clientes/create` exige DNI y ambos apellidos, aunque la BD y el servidor los admiten nulos. Sobre-restricción de formulario. | `resources/views/clientes/create.blade.php`; `ClienteController::validationRules()` |
| H9 | **Baja** | Documentación | `docs/diagrama-entidad-relacion.md` describe un esquema anterior (`clientes.nombre` nullable, `lavados.vehiculo_id` bigint, `lavados.metodo_pago`). | Doc vs migraciones vigentes |

---

## 2. Método de análisis

1. **Reconstrucción del esquema:** se aplicaron las 102 migraciones sobre una base SQLite temporal (`php artisan migrate --force` con `DB_CONNECTION=sqlite`) y se volcó `sqlite_master`. SQLite no conserva longitudes ni ENUM, así que las longitudes/precisión se tomaron del código de cada migración.
2. **Extracción de formularios:** se parsearon los `<input>`, `<select>` y `<textarea>` de las vistas de los módulos operativos, capturando `name`, `type`, `maxlength`, `min`, `max`, `step`, `required`, `pattern`.
3. **Extracción de validaciones:** se extrajeron todos los bloques `$request->validate(...)`, incluyendo reglas compuestas (`array_merge`) y funciones auxiliares (`validationRules`, `reglasVehiculo`, `reglas`, `clienteRules`, `reglasPrecio`, `PagoService::reglas`).
4. **Revisión de la ruta de persistencia:** se siguió cada campo desde el request hasta el `create/update`, incluyendo servicios que normalizan o recalculan (`DataNormalizer`, `TotalesService`, `ClienteVehiculoService`, `KardexService`, `CajaService`).
5. **Contraste:** para cada campo se compara (a) lo que la BD exige/admite, (b) lo que el HTML permite enviar y (c) lo que el servidor acepta y guarda.

### Escala de veredictos

| Veredicto | Significado |
|---|---|
| **CUMPLE** | Formulario y servidor respetan tipo, longitud, nulabilidad y restricciones de la BD. |
| **CUMPLE\*** | Cumple gracias a una normalización/servicio (el valor “crudo” podría no caber, pero se transforma antes de guardar). |
| **RESTRINGE** | La aplicación es más estricta que la BD (no genera errores; reduce el rango válido). |
| **EXCEDE** | El formulario o la validación admiten más de lo que la BD soporta (longitud, precisión, rango). Riesgo de error SQL o truncamiento. |
| **INCUMPLE** | La aplicación puede enviar un valor que la BD rechaza, o la BD exige algo que el flujo no entrega. |
| **RIESGO** | Depende de datos externos (Cloudinary, API de placa/DNI) o de concurrencia; no se puede garantizar solo con la validación actual. |

> Nota: las reglas de Laravel cuentan **caracteres** (`max:50`), mientras MySQL `varchar(50)` también cuenta caracteres en `utf8mb4`. Las comparaciones de longitud de este documento son de caracteres, no de bytes.

---

## 3. Cómo construyen el esquema las migraciones

El esquema no nace de un dump único: es el resultado acumulado de **cinco fases**. Las migraciones son en su mayoría aditivas y varias están escritas para ser idempotentes o *no-op* en bases nuevas (porque las migraciones base ya fueron editadas).

### 3.1 Fases

| Fase | Rango de migraciones | Qué construye | Observaciones |
|---|---|---|---|
| **A. Base** | `0001_01_01_*`, `2024_01_01_000001…000012` | `users`, `sessions`, `password_reset_tokens`, `cache`, `jobs`; `clientes`, `tipos_vehiculo` (creada en un archivo llamado “create_vehiculos”), `trabajadores`, `productos`, `servicios`, `cambio_aceites`, `cambio_productos`, `ingresos`, `ingreso_trabajadores`, `detalle_servicios`, `ventas`, `detalle_ventas`. | Nombres históricos: “ingresos” luego será “lavados”; “vehículos” era el catálogo de tipos. |
| **B. Extensiones operativas** | `2026_04_29` … `2026_05_16` | Permisos Spatie; `productos.activo/foto`; precios/totales/`user_id` en `ingresos` y `cambio_aceites`; `metodo_pago` y montos por método; estados `pendiente/confirmado`; `users.activo`; pivote `cambio_aceite_trabajadores`; `clientes.telefono`; `cajas`, `egresos_caja`, `caja_id` en tickets; `categorias` y `categoria_id`; `foto` a `TEXT`. | Varias columnas (`metodo_pago`, montos) serán eliminadas después al crear `pagos`. |
| **C. Identidad, catálogo e inventario** | `2026_08_20` … `2026_09_15` | `marcas`; descripciones; DNI/apellidos/foto de trabajadores; `clientes.nombre(50)` + apellidos; tabla física `vehiculos` (PK `placa`); `vehiculo_id` en tickets; se elimina `clientes.placa`; `vin`; renombre `ingresos → lavados` e `ingreso_trabajadores → lavado_trabajadores`; `movimientos_kardex`; `registros_auditoria`; `asistencias`; `pago_diario`; slug/web de categorías y servicios. | El renombre se hace con `Schema::rename` y recreación de FKs; en BD fresca el renombre se ejecuta una vez. |
| **D. Compras, caja ampliada y cuenta pública** | `2026_09_25` … `2026_11_13` | `proveedores`; `compras` + `detalle_compras`; ampliación de `kardex.fuente`; `ajustes_inventario` + detalle; costos en Kardex; `precio_incoherente`; categoría/marca obligatorias; `auditable_id` a string; tiempos de atención; `users.status/lockout`; `customer_user_links`, tokens, identidades sociales, carrito; `devoluciones_venta`; arqueo de caja; clasificación de egresos; `productos.destino`; `ajustes.tipo` a string; renombre `vehiculos → tipos_vehiculo` y `automotores → vehiculos`; `metodos_pago`; `pagos` polimórfico; unique de DNI y VIN. | La migración de renombre detecta si la BD ya está “fresca” y no hace nada. Los `CHECK` de `kardex.fuente` solo se crean en PostgreSQL. |
| **E. Cierre y ajustes finos** | `2026_10_24` … `2026_11_30` | Documento de compra obligatorio; IP/user-agent de auditoría; `detalle_compras.destino`; `precio_venta` nullable; unificación `merma → daño`; tablas de IA; `nivel_suciedad`; cantidad de servicios; ETA; tablas del sitio web; canonización de placas; `clientes.nombre NOT NULL`. | La canonización y la exigencia de nombre **fallan explícitamente** si hay datos inconsistentes: no borran ni inventan datos. |

### 3.2 Migraciones de transición

Estas migraciones existen para actualizar bases ya desplegadas; en `migrate:fresh` son *no-op* o se ejecutan una sola vez sobre tablas vacías:

| Migración | Comportamiento en base nueva |
|---|---|
| `2026_05_01_220000_cleanup_partial_cambio_aceites` | Solo actúa si existen columnas parciales; en base nueva no hay nada que limpiar. Usa SQL de `information_schema` (MySQL) dentro de un `if` que no se cumple. |
| `2026_08_29_000002_rename_ingresos_to_lavados` | Renombra; en base nueva se ejecuta una vez y deja `lavados`. |
| `2026_10_11_000001_rename_vehiculos_automotores` | Detecta el estado “fresco” y solo migra permisos. |
| `2026_10_11_000002_drop_trabajador_id_from_cambio_aceites` | Si la columna no existe, retorna. |
| `2026_10_11_000004_create_pagos_table` | Crea `pagos` y migra datos desde las columnas `metodo_pago`; en base nueva no hay filas. Luego elimina esas columnas. |
| `2026_11_28_000003_eliminar_contenido_web` | Si `contenido_web` no existe, retorna. |

### 3.3 Diferencias por motor

| Elemento | MySQL | SQLite (dev/tests) | PostgreSQL |
|---|---|---|---|
| `enum(...)` | ENUM nativo | `varchar` + `CHECK` en algunos casos | `varchar` + `CHECK` |
| `movimientos_kardex.fuente` | `varchar(30)`, sin CHECK | `varchar`, sin CHECK | `CHECK` con 10 valores (migraciones `2026_09_27_090000`, `2026_10_04_000006`, `2026_11_13_000002`) |
| `egresos_caja.tipo_pago` | `varchar(20)`, sin CHECK | `varchar(20)` | `CHECK` con `efectivo, yape, transferencia, tarjeta` |
| `clientes.nombre` no vacío | `CHECK` adicional (si el motor lo soporta) | solo `NOT NULL` | solo `NOT NULL` |
| Renombres con FKs | requieren soltar FKs antes | `Schema::rename` | igual que MySQL |

> Para el análisis de longitudes se usó la definición de las migraciones, porque SQLite no impone `varchar(n)`.

---

## 4. Esquema final: tablas, columnas y restricciones

### 4.1 Convenciones de las tablas

- `id` = `bigint unsigned autoincrement` salvo que se indique otra PK.
- `timestamps` = `created_at` y `updated_at` (`datetime`/`timestamp` nullable).
- “Nulo” indica si la columna admite `NULL`; “Default” el valor por defecto.
- Las FKs se indican como `FK→tabla.columna (ON DELETE …)`.
- Los `unique` e índices relevantes se listan en la columna “Restricción”.

### 4.2 Personas, cuentas y acceso

#### `users`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| name | varchar(255) | NO | — | — |
| email | varchar(255) | NO | — | UNIQUE |
| email_verified_at | timestamp | SÍ | NULL | — |
| password | varchar(255) | NO | — | — |
| remember_token | varchar(100) | SÍ | NULL | — |
| activo | tinyint(1) | NO | 1 | — |
| status | varchar(30) | NO | `ACTIVE` | índice |
| password_changed_at | timestamp | SÍ | NULL | — |
| failed_attempts | int unsigned | NO | 0 | — |
| locked_until | timestamp | SÍ | NULL | — |
| last_login_at | timestamp | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

Valores de `status` usados por la app: `ACTIVE`, `SUSPENDED`, `PENDING_EMAIL_VERIFICATION` (27 caracteres, cabe en 30).

#### `roles`, `permissions` y pivotes

| Tabla | Columnas relevantes | Restricciones |
|---|---|---|
| `roles` | id, name varchar(255), guard_name varchar(255), timestamps | UNIQUE(name, guard_name) |
| `permissions` | id, name varchar(255), guard_name varchar(255), timestamps | UNIQUE(name, guard_name) |
| `model_has_roles` | role_id, model_type, model_id | PK compuesta; FK role `cascade` |
| `model_has_permissions` | permission_id, model_type, model_id | PK compuesta; FK permission `cascade` |
| `role_has_permissions` | permission_id, role_id | PK compuesta; FKs `cascade` |

#### `clientes`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| dni | varchar(8) | SÍ | NULL | UNIQUE |
| nombre | varchar(50) | **NO** | — | CHECK no vacío en MySQL (migración `2026_11_30_000002`) |
| apellido_paterno | varchar(50) | SÍ | NULL | — |
| apellido_materno | varchar(50) | SÍ | NULL | — |
| telefono | varchar(20) | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

> La columna `placa` existió en la fase A y fue eliminada en `2026_08_28_000003`. El DNI pasó de `NOT NULL UNIQUE` a `NULL` y recuperó el `UNIQUE` en `2026_10_11_000005`.

#### `vehiculos`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| placa | varchar(7) | NO | — | **PK** |
| cliente_id | bigint | NO | — | FK→`clientes.id` (CASCADE) |
| marca | varchar(100) | SÍ | NULL | — |
| modelo | varchar(100) | SÍ | NULL | — |
| serie | varchar(100) | SÍ | NULL | — |
| color | varchar(50) | SÍ | NULL | — |
| motor | varchar(100) | SÍ | NULL | — |
| vin | varchar(100) | SÍ | NULL | UNIQUE |
| created_at / updated_at | timestamp | SÍ | NULL | índice cliente_id |

> `placa` es PK natural (string), no un `id`. Los tickets (`lavados`, `cambio_aceites`) referencian esta PK con `ON DELETE SET NULL`. La migración `2026_11_30_000001` canoniza las placas (`ABC-123 → ABC123`).

#### `trabajadores`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| dni | char(8) | SÍ | NULL | UNIQUE |
| nombre | varchar(50) | NO | — | — |
| apellido_paterno | varchar(50) | SÍ | NULL | — |
| apellido_materno | varchar(50) | SÍ | NULL | — |
| foto | text | SÍ | NULL | — |
| pago_diario | decimal(8,2) | SÍ | 50.00 | — |
| estado | tinyint(1) | NO | 1 | índice |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `asistencias`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| trabajador_id | bigint | NO | — | FK→`trabajadores.id` (CASCADE) |
| fecha | date | NO | — | UNIQUE(fecha, trabajador_id) + índice |
| hora_entrada | time | NO | — | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `customer_user_links`, `one_time_tokens`, `social_identities`, `carritos`, `carrito_items`

| Tabla | Columnas relevantes | Restricciones |
|---|---|---|
| `customer_user_links` | id, user_id, cliente_id, estado varchar(20) default `ACTIVO`, rol varchar(30) nullable, timestamps | UNIQUE(user_id); FKs `cascade`; índice cliente_id |
| `one_time_tokens` | id, user_id, purpose varchar(30), token_hash varchar(255), expires_at, consumed_at, timestamps | UNIQUE(token_hash); índices (token_hash, expires_at) y user_id; FK `cascade` |
| `social_identities` | id, user_id, provider varchar(20), provider_subject varchar(255), provider_email varchar(255), provider_email_verified bool, linked_at, last_login_at, timestamps | UNIQUE(provider, provider_subject); FK `cascade` |
| `carritos` | id, user_id, timestamps | UNIQUE(user_id); FK `cascade` |
| `carrito_items` | id, carrito_id, producto_id, cantidad int unsigned, precio_unitario decimal(10,2), timestamps | UNIQUE(carrito_id, producto_id); FK producto `restrict` |

### 4.3 Catálogo

#### `categorias`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| nombre | varchar(150) | NO | — | UNIQUE |
| slug | varchar(160) | SÍ | NULL | UNIQUE |
| descripcion | text | SÍ | NULL | — |
| contador_productos | int unsigned | NO | 0 | — |
| visible_web | tinyint(1) | NO | 1 | — |
| orden | int unsigned | NO | 0 | — |
| icono | varchar(30) | SÍ | NULL | — |
| imagen | varchar(500) | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `marcas`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| nombre | varchar(150) | NO | — | UNIQUE |
| descripcion | text | SÍ | NULL | — |
| foto | **varchar(255)** | SÍ | NULL | — |
| visible_web | tinyint(1) | NO | 1 | — |
| orden | int unsigned | NO | 0 | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `productos`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| nombre | varchar(150) | NO | — | — |
| descripcion | varchar(100) | SÍ | NULL | — |
| precio_compra | decimal(10,2) | NO | — | — |
| precio_venta | decimal(10,2) | **SÍ** | NULL | Solo `NULL` para consumo interno |
| stock | int | NO | 0 | índice |
| inventario | int | NO | 0 | — |
| activo | tinyint(1) | NO | 1 | — |
| foto | text | SÍ | NULL | — |
| categoria_id | bigint | **NO** | — | FK→`categorias.id` (RESTRICT) |
| marca_id | bigint | **NO** | — | FK→`marcas.id` (RESTRICT) |
| destino | varchar(20) | NO | `comercial` | `comercial` \| `consumo_interno` |
| precio_incoherente | tinyint(1) | NO | 0 | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

> `precio_venta` pasó a `NULL` en `2026_11_13_000001`. Categoría y marca pasaron a `NOT NULL` + `RESTRICT` en `2026_09_27_083330`.

#### `servicios`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| nombre | varchar(100) | NO | — | — |
| descripcion | varchar(100) | SÍ | NULL | — |
| precio | decimal(10,2) | NO | — | — |
| por_unidad | tinyint(1) | NO | 0 | — |
| activo | tinyint(1) | NO | 1 | — |
| orden | int unsigned | NO | 0 | — |
| icono | varchar(30) | SÍ | `sparkles` | — |
| imagen | **varchar(255)** | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `tipos_vehiculo`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| nombre | varchar(100) | NO | — | — |
| descripcion | text | SÍ | NULL | — |
| precio | decimal(10,2) | NO | — | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `proveedores`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| ruc | char(11) | NO | — | UNIQUE |
| razon_social | varchar(150) | NO | — | índice |
| direccion | varchar(200) | SÍ | NULL | — |
| estado_tributario | varchar(100) | SÍ | NULL | — |
| condicion | varchar(100) | SÍ | NULL | — |
| estado | char(1) | NO | `1` | índice; `0`/`1` |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `metodos_pago`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| codigo | varchar(30) | NO | — | UNIQUE |
| nombre | varchar(50) | NO | — | — |
| activo | tinyint(1) | NO | 1 | índice |
| es_efectivo | tinyint(1) | NO | 0 | — |
| orden | int unsigned | NO | 0 | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

### 4.4 Operación: tickets, ventas y pagos

#### `lavados`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| cliente_id | bigint | NO | — | FK→`clientes.id` (CASCADE) |
| vehiculo_id | varchar(7) | SÍ | NULL | FK→`vehiculos.placa` (SET NULL) |
| tipo_vehiculo_id | bigint | NO | — | FK→`tipos_vehiculo.id` (CASCADE) |
| fecha | date | NO | — | índice |
| estado | enum(`pendiente`,`confirmado`) | NO | `pendiente` | — |
| nivel_suciedad | varchar(20) | NO | `normal` | `limpio` \| `normal` \| `muy_sucio` |
| foto | text | SÍ | NULL | — |
| precio | decimal(10,2) | NO | 0 | — |
| total | decimal(10,2) | NO | 0 | — |
| user_id | bigint | NO | — | FK→`users.id` |
| caja_id | bigint | SÍ | NULL | FK→`cajas.id` (SET NULL) |
| atencion_inicio_at | datetime | SÍ | NULL | — |
| atencion_fin_at | datetime | SÍ | NULL | — |
| tiempo_atencion_minutos | int unsigned | SÍ | NULL | — |
| eta_estimado_minutos | int unsigned | SÍ | NULL | — |
| eta_origen | varchar(40) | SÍ | NULL | — |
| eta_estimado_at | datetime | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `detalle_servicios`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| lavado_id | bigint | NO | — | FK→`lavados.id` (CASCADE) |
| servicio_id | bigint | NO | — | FK→`servicios.id` (CASCADE) |
| cantidad | smallint unsigned | NO | 1 | — |
| created_at / updated_at | timestamp | SÍ | NULL | UNIQUE(lavado_id, servicio_id) |

#### `lavado_trabajadores`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| lavado_id | bigint | NO | — | FK→`lavados.id` (CASCADE) |
| trabajador_id | bigint | NO | — | FK→`trabajadores.id` (CASCADE) |
| created_at / updated_at | timestamp | SÍ | NULL | UNIQUE(lavado_id, trabajador_id) |

#### `cambio_aceites`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| cliente_id | bigint | NO | — | FK→`clientes.id` (CASCADE) |
| vehiculo_id | varchar(7) | SÍ | NULL | FK→`vehiculos.placa` (SET NULL) |
| fecha | date | NO | — | índice |
| estado | enum(`pendiente`,`confirmado`) | NO | `pendiente` | — |
| precio | decimal(10,2) | NO | 0 | — |
| total | decimal(10,2) | NO | 0 | — |
| descripcion | text | SÍ | NULL | — |
| foto | text | SÍ | NULL | — |
| user_id | bigint | NO | — | FK→`users.id` |
| caja_id | bigint | SÍ | NULL | FK→`cajas.id` (SET NULL) |
| atencion_inicio_at | datetime | SÍ | NULL | — |
| atencion_fin_at | datetime | SÍ | NULL | — |
| tiempo_atencion_minutos | int unsigned | SÍ | NULL | — |
| eta_estimado_minutos | int unsigned | SÍ | NULL | — |
| eta_origen | varchar(40) | SÍ | NULL | — |
| eta_estimado_at | datetime | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `cambio_productos` y `cambio_aceite_trabajadores`

| Tabla | Columnas | Restricciones |
|---|---|---|
| `cambio_productos` | id, cambio_aceite_id, producto_id, cantidad int default 1, precio decimal(10,2), total decimal(10,2), timestamps | UNIQUE(cambio_aceite_id, producto_id); FKs `cascade` |
| `cambio_aceite_trabajadores` | id, cambio_aceite_id, trabajador_id, timestamps | UNIQUE(cambio_aceite_id, trabajador_id); FKs `cascade` |

#### `ventas`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| correlativo | varchar(255) | NO | — | UNIQUE |
| observacion | text | SÍ | NULL | — |
| subtotal | decimal(10,2) | NO | 0 | — |
| total | decimal(10,2) | NO | 0 | — |
| user_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| caja_id | bigint | SÍ | NULL | FK→`cajas.id` (SET NULL) |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `detalle_ventas`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| venta_id | bigint | NO | — | FK→`ventas.id` (CASCADE) |
| producto_id | bigint | NO | — | FK→`productos.id` (RESTRICT) |
| cantidad | int | NO | 1 | — |
| precio_unitario | decimal(10,2) | NO | — | — |
| subtotal | decimal(10,2) | NO | — | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

> No existe `UNIQUE(venta_id, producto_id)`: la misma venta puede repetir producto.

#### `pagos`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| pagable_type | varchar(100) | NO | — | índice (pagable_type, pagable_id) |
| pagable_id | bigint unsigned | NO | — | — |
| metodo_pago_id | bigint | NO | — | FK→`metodos_pago.id` (RESTRICT) |
| monto | decimal(10,2) | NO | — | — |
| user_id | bigint | SÍ | NULL | FK→`users.id` (SET NULL) |
| caja_id | bigint | SÍ | NULL | FK→`cajas.id` (SET NULL) |
| created_at / updated_at | timestamp | SÍ | NULL | — |

> `pagable_type` guarda el FQCN (`App\Models\Venta`, `App\Models\Lavado`, `App\Models\CambioAceite`), entre 20 y 25 caracteres.

### 4.5 Caja, compras, inventario y devoluciones

#### `cajas`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| user_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| estado | enum(`abierta`,`cerrada`) | NO | `abierta` | índice |
| monto_inicial | decimal(10,2) | NO | — | — |
| fecha_apertura | datetime | NO | — | — |
| fecha_cierre | datetime | SÍ | NULL | — |
| efectivo_esperado | decimal(10,2) | SÍ | NULL | — |
| efectivo_contado | decimal(10,2) | SÍ | NULL | — |
| diferencia | decimal(10,2) | SÍ | NULL | — |
| arqueo_user_id | bigint | SÍ | NULL | FK→`users.id` (RESTRICT) |
| fecha_arqueo | datetime | SÍ | NULL | — |
| observacion_arqueo | varchar(500) | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `egresos_caja`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| caja_id | bigint | NO | — | FK→`cajas.id` (RESTRICT) |
| monto | decimal(10,2) | NO | — | — |
| descripcion | varchar(500) | NO | — | — |
| tipo_pago | varchar(20) | NO | — | En PG: `efectivo` \| `yape` \| `transferencia` \| `tarjeta` |
| categoria | varchar(30) | SÍ | NULL | — |
| trabajador_id | bigint | SÍ | NULL | FK→`trabajadores.id` (RESTRICT) |
| user_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `compras`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| correlativo | varchar(20) | SÍ | NULL | UNIQUE (varios NULL permitidos) |
| proveedor_id | bigint | NO | — | FK→`proveedores.id` (RESTRICT) |
| fecha | date | NO | — | índice |
| tipo_documento | varchar(20) | **NO** | — | — |
| numero_documento | varchar(50) | **NO** | — | — |
| estado | enum(`borrador`,`recibida`,`anulada`) | NO | `borrador` | índice |
| subtotal | decimal(10,2) | NO | 0 | — |
| total | decimal(10,2) | NO | 0 | — |
| observaciones | text | SÍ | NULL | — |
| user_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| caja_id | bigint | SÍ | NULL | FK→`cajas.id` (RESTRICT) |
| egreso_caja_id | bigint | SÍ | NULL | FK→`egresos_caja.id` (RESTRICT) |
| fecha_recepcion | timestamp | SÍ | NULL | — |
| fecha_anulacion | timestamp | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `detalle_compras`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| compra_id | bigint | NO | — | FK→`compras.id` (CASCADE) |
| producto_id | bigint | NO | — | FK→`productos.id` (RESTRICT) |
| cantidad | int | NO | 1 | — |
| costo_unitario | decimal(10,2) | NO | 0 | — |
| subtotal | decimal(10,2) | NO | 0 | — |
| destino | varchar(20) | SÍ | NULL | — |
| created_at / updated_at | timestamp | SÍ | NULL | UNIQUE(compra_id, producto_id) |

#### `movimientos_kardex`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| producto_id | bigint | NO | — | FK→`productos.id` (CASCADE) |
| tipo | enum(`entrada`,`salida`) | NO | — | — |
| fuente | varchar(30) | NO | — | Catálogo de 10 valores (CHECK en PG) |
| origen_id | varchar(20) | NO | — | índice |
| cantidad | int | NO | — | — |
| stock_antes | int | NO | — | — |
| stock_despues | int | NO | — | — |
| costo_unitario | decimal(10,2) | SÍ | NULL | — |
| costo_total | decimal(12,2) | SÍ | NULL | — |
| usuario_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| fecha_movimiento | timestamp | NO | — | índice |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `ajustes_inventario` y `detalle_ajustes_inventario`

| Tabla | Columnas | Restricciones |
|---|---|---|
| `ajustes_inventario` | id, correlativo varchar(20), tipo varchar(20), motivo text, observaciones text, user_id, timestamps | UNIQUE(correlativo); índices tipo y created_at; FK user `restrict` |
| `detalle_ajustes_inventario` | id, ajuste_id, producto_id, cantidad int (firmada), stock_antes int, stock_despues int, timestamps | FKs ajuste `cascade`, producto `restrict`; índice producto_id |

Tipos válidos en la app (`AjusteInventario::TIPOS`): `positivo`, `negativo`, `daño`, `conteo_fisico`, `consumo_interno`.

#### `devoluciones_venta` y `detalle_devoluciones_venta`

| Tabla | Columnas | Restricciones |
|---|---|---|
| `devoluciones_venta` | id, correlativo varchar(255), venta_id, venta_nueva_id nullable, caja_id nullable, tipo enum(`devolucion`,`cambio`) default `devolucion`, motivo varchar(500), total_devuelto decimal(10,2) default 0, user_id, timestamps | UNIQUE(correlativo); FKs venta `restrict`, venta_nueva `set null`, caja `set null`, user `restrict` |
| `detalle_devoluciones_venta` | id, devolucion_id, detalle_venta_id, producto_id, cantidad int, precio_unitario decimal(10,2), subtotal decimal(10,2), timestamps | FKs devolucion `cascade`, detalle_venta `restrict`, producto `restrict` |

### 4.6 Auditoría, IA y sitio web

#### `registros_auditoria`

| Columna | Tipo | Nulo | Default | Restricción |
|---|---|---|---|---|
| id | bigint | NO | auto | PK |
| modulo | varchar(40) | NO | — | índice |
| accion | **varchar(30)** | NO | — | índice |
| auditable_type | varchar(255) | NO | — | índice compuesto |
| auditable_id | varchar(50) | NO | — | índice compuesto |
| datos_antes | json/text | SÍ | NULL | — |
| datos_despues | json/text | SÍ | NULL | — |
| usuario_id | bigint | NO | — | FK→`users.id` (RESTRICT) |
| ip_address | varchar(45) | SÍ | NULL | — |
| user_agent | text | SÍ | NULL | — |
| fecha_movimiento | timestamp | NO | — | índice |
| created_at / updated_at | timestamp | SÍ | NULL | — |

#### `ia_entrenamientos` / `ia_dotaciones`

| Tabla | Columnas relevantes | Restricciones |
|---|---|---|
| `ia_entrenamientos` | id, modelo varchar(20), ejecutado_at timestamp, n_muestras int, mae/rmse decimal(10,4), r2/mape/mejora_baseline decimal(8,4), parametros json, version_hash varchar(64), timestamps | índice (modelo, ejecutado_at) |
| `ia_dotaciones` | id, fecha date, recomendado/minimo/maximo tinyint unsigned, origen varchar(40), metodo varchar(40), atenciones decimal(8,1), duracion_media decimal(6,1), demo bool, parametros json, timestamps | UNIQUE(fecha) |

#### `sitio_paginas`, `sitio_versiones`, `sitio_medios`, `sitio_ajustes`, `equipo_web`

| Tabla | Columnas relevantes | Restricciones |
|---|---|---|
| `sitio_paginas` | id, slug varchar(60), nombre varchar(80), publicado json, borrador json, version int, publicado_en, updated_by, timestamps | UNIQUE(slug); FK updated_by `set null` |
| `sitio_versiones` | id, sitio_pagina_id, version int, snapshot json, user_id, motivo varchar(120) default `Publicación`, timestamps | índice (sitio_pagina_id, version); FKs `cascade`/`set null` |
| `sitio_medios` | id, disco varchar(20), url varchar(500), public_id varchar(200), alt varchar(160), ancho/alto int, mime varchar(40), bytes bigint, subido_por, timestamps | FK subido_por `set null` |
| `sitio_ajustes` | id, clave varchar(60), valor json, borrador json, timestamps | UNIQUE(clave) |
| `equipo_web` | id, trabajador_id nullable, nombre varchar(80), rol varchar(80), detalle text, foto varchar(500), icono varchar(30), visible bool, orden int, timestamps | FK trabajador `set null` |

### 4.7 Infraestructura (no se contrasta con formularios)

`migrations`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

---

## 5. Relaciones y reglas de borrado

### 5.1 Grafo principal

```text
clientes 1 ─── N vehiculos            (CASCADE)
clientes 1 ─── N lavados              (CASCADE)
clientes 1 ─── N cambio_aceites       (CASCADE)
tipos_vehiculo 1 ─── N lavados        (CASCADE)
vehiculos 1 ─── N lavados             (SET NULL, por placa)
vehiculos 1 ─── N cambio_aceites      (SET NULL, por placa)
users 1 ─── N ventas / lavados / cambio_aceites / compras / cajas / movimientos_kardex
cajas 1 ─── N ventas / lavados / cambio_aceites / egresos_caja / pagos (SET NULL salvo egresos RESTRICT)
ventas 1 ─── N detalle_ventas         (CASCADE)
ventas 1 ─── N devoluciones_venta     (RESTRICT)
compras 1 ─── N detalle_compras       (CASCADE)
productos 1 ─── N detalle_ventas / detalle_compras / cambio_productos / movimientos_kardex / detalle_ajustes / detalle_devoluciones
lavados N ─── M servicios             (detalle_servicios + cantidad)
lavados N ─── M trabajadores          (lavado_trabajadores)
cambio_aceites N ─── M trabajadores   (cambio_aceite_trabajadores)
pagos: polimórfico (pagable_type + pagable_id) → Venta | Lavado | CambioAceite
registros_auditoria: polimórfico → cualquier modelo auditable (auditable_id varchar(50))
```

### 5.2 Tabla de FKs

| Tabla origen | Columna | Tabla destino | ON DELETE | Cardinalidad | Nota |
|---|---|---|---|---|---|
| vehiculos | cliente_id | clientes.id | CASCADE | N:1 | Borrar cliente borra sus vehículos. El controlador bloquea si hay tickets. |
| lavados | cliente_id | clientes.id | CASCADE | N:1 | Borrar cliente borraría sus lavados (bloqueado en `ClienteController::destroy`). |
| lavados | tipo_vehiculo_id | tipos_vehiculo.id | CASCADE | N:1 | Borrar tipo borraría lavados (bloqueado en `TipoVehiculoController::destroy`). |
| lavados | vehiculo_id | vehiculos.placa | SET NULL | N:1 | La FK apunta a una PK string. |
| lavados | user_id | users.id | NO ACTION | N:1 | Usuario no borrable si tiene tickets. |
| lavados | caja_id | cajas.id | SET NULL | N:1 | Permite tickets sin caja (caja cerrada). |
| detalle_servicios | lavado_id | lavados.id | CASCADE | N:1 | — |
| detalle_servicios | servicio_id | servicios.id | CASCADE | N:1 | Borrar servicio lo quita de tickets históricos. |
| lavado_trabajadores | lavado_id / trabajador_id | lavados.id / trabajadores.id | CASCADE | N:M | — |
| cambio_aceites | cliente_id | clientes.id | CASCADE | N:1 | Igual que lavados. |
| cambio_aceites | vehiculo_id | vehiculos.placa | SET NULL | N:1 | — |
| cambio_productos | cambio_aceite_id | cambio_aceites.id | CASCADE | N:1 | — |
| cambio_productos | producto_id | productos.id | CASCADE | N:1 | Borrar producto elimina la línea histórica. |
| cambio_aceite_trabajadores | cambio_aceite_id / trabajador_id | cambio_aceites / trabajadores | CASCADE | N:M | — |
| ventas | user_id | users.id | RESTRICT | N:1 | — |
| ventas | caja_id | cajas.id | SET NULL | N:1 | — |
| detalle_ventas | venta_id | ventas.id | CASCADE | N:1 | — |
| detalle_ventas | producto_id | productos.id | RESTRICT | N:1 | No se borra un producto vendido. |
| pagos | metodo_pago_id | metodos_pago.id | RESTRICT | N:1 | — |
| pagos | user_id / caja_id | users / cajas | SET NULL | N:1 | — |
| compras | proveedor_id | proveedores.id | RESTRICT | N:1 | — |
| compras | user_id / caja_id / egreso_caja_id | users / cajas / egresos_caja | RESTRICT | N:1 | — |
| detalle_compras | compra_id | compras.id | CASCADE | N:1 | — |
| detalle_compras | producto_id | productos.id | RESTRICT | N:1 | — |
| movimientos_kardex | producto_id | productos.id | CASCADE | N:1 | — |
| movimientos_kardex | usuario_id | users.id | RESTRICT | N:1 | — |
| ajustes_inventario | user_id | users.id | RESTRICT | N:1 | — |
| detalle_ajustes_inventario | ajuste_id | ajustes_inventario.id | CASCADE | N:1 | — |
| detalle_ajustes_inventario | producto_id | productos.id | RESTRICT | N:1 | — |
| devoluciones_venta | venta_id | ventas.id | RESTRICT | N:1 | — |
| devoluciones_venta | venta_nueva_id | ventas.id | SET NULL | N:1 | — |
| devoluciones_venta | caja_id | cajas.id | SET NULL | N:1 | — |
| detalle_devoluciones_venta | devolucion_id | devoluciones_venta.id | CASCADE | N:1 | — |
| detalle_devoluciones_venta | detalle_venta_id | detalle_ventas.id | RESTRICT | N:1 | — |
| detalle_devoluciones_venta | producto_id | productos.id | RESTRICT | N:1 | — |
| productos | categoria_id | categorias.id | RESTRICT | N:1 | Obligatoria desde `2026_09_27`. |
| productos | marca_id | marcas.id | RESTRICT | N:1 | Obligatoria desde `2026_09_27`. |
| cajas | user_id / arqueo_user_id | users.id | RESTRICT | N:1 | — |
| egresos_caja | caja_id / user_id / trabajador_id | cajas / users / trabajadores | RESTRICT | N:1 | — |
| asistencias | trabajador_id | trabajadores.id | CASCADE | N:1 | — |
| customer_user_links | user_id / cliente_id | users / clientes | CASCADE | 1:1 / N:1 | UNIQUE(user_id). |
| carrito_items | carrito_id / producto_id | carritos / productos | CASCADE / RESTRICT | N:1 | UNIQUE(carrito, producto). |
| sitio_versiones | sitio_pagina_id | sitio_paginas.id | CASCADE | N:1 | — |

### 5.3 Observaciones estructurales

1. **Dos PK “naturales”:** `vehiculos.placa` (string) y las tablas con `id` autoincremental. `registros_auditoria.auditable_id` es `varchar(50)` justamente para soportar la placa; con `bigint` fallaba (migración `2026_10_02_000002`).
2. **Cascadas destructivas:** `clientes`, `tipos_vehiculo`, `servicios` y `productos` tienen FKs `CASCADE` en tablas históricas (lavados, cambios, detalle_servicios, cambio_productos). La app bloquea el borrado en los controladores, pero la BD por sí sola perdería historia. Es una decisión de diseño: la integridad “de negocio” queda en la capa de aplicación.
3. **Tablas pivote con `id`:** `detalle_servicios`, `lavado_trabajadores`, `cambio_productos`, `cambio_aceite_trabajadores` y `detalle_ajustes_inventario` usan `id` propio + `unique` compuesto. `detalle_ventas` no tiene unique compuesto.
4. **Polimorfismo:** `pagos` y `registros_auditoria` no tienen FK al pagable/auditable (solo índices); la integridad se resuelve en Laravel.

---

## 6. Contraste por módulo: BD ↔ formulario ↔ servidor

Las tablas de esta sección usan estas columnas:

- **BD espera:** tipo, longitud, nulabilidad y restricción reales.
- **Formulario:** atributos HTML que condicionan lo que el navegador permite enviar.
- **Servidor:** regla `validate()` y qué se guarda finalmente.
- **Veredicto:** según la escala de la sección 2.

### 6.1 Clientes

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `dni` | `varchar(8)` NULL, UNIQUE | create: `maxlength=8` + `required`; edit: sin `maxlength` | `nullable`, `digits:8`, `regex:/^[0-9]{8}$/`, `unique` (ignora el propio en update); normaliza a 8 dígitos | **CUMPLE** (el `required` del create es más estricto, pero no rompe) |
| `nombre` | `varchar(50)` **NOT NULL** | `maxlength=50` + `required` | `required`, `max:50`, solo letras; `DataNormalizer` elimina símbolos | **CUMPLE** |
| `apellido_paterno` | `varchar(50)` NULL | `maxlength=50` + `required` | `nullable`, `max:50`, solo letras | **RESTRINGE** (el formulario obliga aunque la BD y el servidor lo permiten nulo) |
| `apellido_materno` | `varchar(50)` NULL | `maxlength=50` + `required` | `nullable`, `max:50`, solo letras | **RESTRINGE** |
| `telefono` | `varchar(20)` NULL | `maxlength=9` | `nullable`, `digits:9`, `regex`; normaliza a 9 dígitos | **RESTRINGE** (la BD admite hasta 20; el negocio fija 9) |

> El `edit` de clientes no declara `maxlength` ni `data-length`; el servidor sigue validando `max:50`/`digits:8`, por lo que no hay riesgo de desbordar la columna, pero la experiencia de usuario depende del error 422.

### 6.2 Vehículos

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `placa` | `varchar(7)` PK | `maxlength=7` + `required` | `required`, `max:7`, alfanumérico; `normalizarPlaca()` quita guiones/espacios y valida 6-7 | **CUMPLE\*** (un valor con espacio se reduce antes de guardar) |
| `cliente_id` | `bigint` NOT NULL, FK CASCADE | no se envía: se resuelve por DNI/nombre | `nombre` obligatorio; `dni` opcional; busca por DNI o crea cliente | **CUMPLE** |
| `marca` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, alfanumérico | **CUMPLE** |
| `modelo` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, alfanumérico | **CUMPLE** |
| `serie` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, código | **CUMPLE** |
| `color` | `varchar(50)` NULL | `maxlength=50` | `nullable`, `max:50`, solo letras | **CUMPLE** |
| `motor` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, código | **CUMPLE** |
| `vin` | `varchar(100)` NULL, UNIQUE | `maxlength=100` | `nullable`, `max:100`, `unique`, código | **CUMPLE** |
| Nombre del dueño (`clientes.nombre`) | `varchar(50)` **NOT NULL** | **`maxlength=100`** | `max:50`, solo letras | **INCUMPLE** (el HTML permite 100; el servidor rechaza con 422 los 51-100) |

> La API de placa (`AutomotorApiService`) puede rellenar `marca/modelo/serie/color/motor/vin` sin pasar por `reglasVehiculo()` (flujo `ClienteVehiculoService::obtenerVehiculo`). Es un punto ciego: si la API devolviera un texto mayor que la columna (50 para `color`, 100 para el resto), la inserción fallaría. El servicio no trunca. Ver hallazgo menor m6.

### 6.3 Trabajadores y asistencia

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `trabajadores.dni` | `char(8)` NULL, UNIQUE | `maxlength=8` (sin `required`) | `required`, `digits:8`, `unique`, regex | **RESTRINGE** (el servidor lo exige aunque la BD lo permite nulo) |
| `trabajadores.nombre` | `varchar(50)` NOT NULL | `maxlength=50` | `required`, `max:50`, solo letras | **CUMPLE** |
| `apellido_paterno` | `varchar(50)` NULL | `maxlength=50` | `required`, `max:50` | **RESTRINGE** |
| `apellido_materno` | `varchar(50)` NULL | `maxlength=50` | `required`, `max:50` | **RESTRINGE** |
| `foto` | `text` NULL | `file` JPG/PNG/WebP | `image`, `mimes`, `max:2048`, sube a Cloudinary y guarda `secure_url` | **CUMPLE** (la columna es TEXT) |
| `pago_diario` | `decimal(8,2)` NULL, default 50 | `number min=0.01 max=999999.99 step=0.01 required` | `required`, `numeric`, `gt:0`, `max:999999.99` | **CUMPLE** (tope exacto) |
| `estado` | `tinyint(1)` NOT NULL default 1 | `select` | `required`, `boolean` | **CUMPLE** |
| `asistencias.fecha` | `date` NOT NULL | `input` de fecha | `date_format:Y-m-d`, no futura | **CUMPLE** |
| `asistencias.hora_entrada` | `time` NOT NULL | `time` generado por JS | `date_format:H:i`, solo día actual | **CUMPLE** |

### 6.4 Productos

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `nombre` | `varchar(150)` NOT NULL | **sin `maxlength`** | `required`, `max:150`, regex anti-XSS | **EXCEDE** (el HTML no limita; el servidor sí) |
| `descripcion` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, regex | **CUMPLE** |
| `categoria_id` / `marca_id` | `bigint` NOT NULL, FK RESTRICT | `select` `required` | `required`, `exists` | **CUMPLE** |
| `destino` | `varchar(20)` NOT NULL default `comercial` | `select` | `nullable`, `in:comercial,consumo_interno`; default en servidor | **CUMPLE** |
| `precio_compra` | `decimal(10,2)` NOT NULL | `number min=0 step=0.01`, sin `max` | `nullable`, `numeric`, `min:0`, sin `max`; guarda 0 si falta | **EXCEDE** (sin tope; > 99 999 999.99 falla en MySQL estricto) |
| `precio_venta` | `decimal(10,2)` **NULL** | `number min=0.01 step=0.01 required` | `required`/`gt:0` (y `gt:precio_compra` si el costo > 0), sin `max`; se guarda `NULL` si destino es consumo interno | **EXCEDE** (sin tope) |
| `stock` / `inventario` | `int` NOT NULL default 0 | no se envían | Se crean en 0; solo cambian por Kardex/ajustes; `update` ignora cualquier valor recibido | **CUMPLE** |
| `activo` | `tinyint(1)` NOT NULL default 1 | checkbox | `nullable`, `boolean`, default true | **CUMPLE** |
| `foto` | `text` NULL | `file` JPG/PNG/WebP | `image`, `max:2048`, Cloudinary `secure_url` | **CUMPLE** |

### 6.5 Categorías y marcas

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `categorias.nombre` | `varchar(150)` NOT NULL, UNIQUE | create `maxlength=150` + `required` | `required`, `max:150`, `unique`, solo letras | **CUMPLE** |
| `categorias.descripcion` | `text` NULL | `maxlength=100` | `nullable`, `max:100`, alfanumérico | **RESTRINGE** (la BD admite más) |
| `categorias.slug` | `varchar(160)` NULL, UNIQUE | no se envía | `Str::slug($nombre)` (máx. 150) | **CUMPLE** |
| `categorias.contador_productos` | `int unsigned` NOT NULL default 0 | no se envía | `increment` al crear producto | **CUMPLE** |
| `marcas.nombre` | `varchar(150)` NOT NULL, UNIQUE | **sin `maxlength`** | `required`, `max:150`, `unique`, solo letras | **EXCEDE** (el HTML no limita) |
| `marcas.descripcion` | `text` NULL | `maxlength=100` | `nullable`, `max:100`, alfanumérico | **RESTRINGE** |
| `marcas.foto` | **`varchar(255)`** NULL | `file` JPG/PNG/WebP | `image`, `max:2048`, Cloudinary `secure_url` | **RIESGO** (URL > 255 en MySQL estricto; en productos/lavados la misma URL va a TEXT) |
| `visible_web` / `orden` | `tinyint` / `int unsigned` | toggles del editor web | `boolean` / `integer min:0` | **CUMPLE** |

### 6.6 Servicios y tipos de vehículo

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `servicios.nombre` | `varchar(100)` NOT NULL | `maxlength=50` | `required`, `max:50`, alfanumérico | **RESTRINGE** (la BD admite 100) |
| `servicios.descripcion` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, alfanumérico | **CUMPLE** |
| `servicios.precio` | `decimal(10,2)` NOT NULL | `number min=0.01 step=0.01`, sin `max` | `required`, `numeric`, `gt:0`, sin `max` | **EXCEDE** (sin tope) |
| `servicios.por_unidad` | `tinyint(1)` NOT NULL default 0 | checkbox | `sometimes`, `boolean` | **CUMPLE** |
| `servicios.activo` | `tinyint(1)` NOT NULL default 1 | checkbox | `sometimes`, `boolean` | **CUMPLE** |
| `servicios.orden` | `int unsigned` NOT NULL default 0 | `number min=0 step=1` | `nullable`, `integer`, `min:0` | **CUMPLE** |
| `servicios.icono` | `varchar(30)` NULL default `sparkles` | `select` | `nullable`, `Rule::in(ICONOS)` | **CUMPLE** |
| `servicios.imagen` | **`varchar(255)`** NULL | `file` JPG/PNG/WebP | `image`, `max:2048`, Cloudinary `secure_url` | **RIESGO** (igual que `marcas.foto`) |
| `tipos_vehiculo.nombre` | `varchar(100)` NOT NULL | `maxlength=30` | `required`, `max:30` | **RESTRINGE** |
| `tipos_vehiculo.descripcion` | `text` NULL | `maxlength=100` | `nullable`, `max:100` | **RESTRINGE** |
| `tipos_vehiculo.precio` | `decimal(10,2)` NOT NULL | `number min=0.01 step=0.01`, sin `max` | `required`, `numeric`, `gt:0`, sin `max` | **EXCEDE** |

### 6.7 Proveedores

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `ruc` | `char(11)` NOT NULL, UNIQUE | `maxlength=11` + `required` | `required`, `digits:11`, `starts_with:20`, `unique` | **RESTRINGE** (solo RUC que empiezan con 20; la BD admite cualquier 11) |
| `razon_social` | `varchar(150)` NOT NULL | `maxlength=150` + `required` | `required`, `max:150`, regex | **CUMPLE** |
| `direccion` | `varchar(200)` NULL | `maxlength=200` | `nullable`, `max:200`, regex | **CUMPLE** |
| `estado_tributario` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100`, solo letras | **CUMPLE** |
| `condicion` | `varchar(100)` NULL | `maxlength=100` | `nullable`, `max:100` | **CUMPLE** |
| `estado` | `char(1)` NOT NULL default `1` | `select` | `required`, `size:1`, `in:0,1` | **CUMPLE** |

### 6.8 Compras

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `correlativo` | `varchar(20)` NULL, UNIQUE | no se envía | `NULL` en borrador; `CMP-####` al recibir (KardexService) | **CUMPLE** |
| `proveedor_id` | `bigint` NOT NULL, FK RESTRICT | hidden + buscador | `required`, `exists` | **CUMPLE** |
| `fecha` | `date` NOT NULL | `date` | `required`, `date` (no restringe futuro/pasado) | **CUMPLE** |
| `tipo_documento` | `varchar(20)` NOT NULL | `select` `required` | `required`, `max:20`, `in:` 6 valores | **CUMPLE** |
| `numero_documento` | `varchar(50)` NOT NULL | `maxlength=50` + `required` | `required`, `max:50` | **CUMPLE** |
| `observaciones` | `text` NULL | `maxlength=500` | `nullable`, `max:500` | **RESTRINGE** |
| `subtotal` / `total` | `decimal(10,2)` NOT NULL default 0 | inputs de solo lectura | Se recalculan desde las líneas; el valor del form se ignora | **CUMPLE** |
| `estado` | `enum` | no editable | `borrador` al crear; `recibida`/`anulada` por acciones | **CUMPLE** |
| `detalle.*.cantidad` | `int` NOT NULL | `number min=1 step=1` (JS sin `max`) | `required`, `integer`, `min:1`, `max:999999` | **RESTRINGE** (más estricto que `int`) |
| `detalle.*.costo_unitario` | `decimal(10,2)` | `number min=0 step=0.01` (sin `max`) | `required`, `numeric`, `min:0`, `max:9999999.99` | **RESTRINGE** (la BD admite 99 999 999.99) |
| `detalle.*.destino` | `varchar(20)` NULL | `select` | `nullable`, `in:comercial,consumo_interno` | **CUMPLE** |
| Duplicado de producto | `UNIQUE(compra_id, producto_id)` | el JS unifica líneas | `distinct` en `producto_id` | **CUMPLE** |

> El detalle de compra se renderiza por JS; los `hidden` que se envían son `producto_id`, `cantidad`, `costo_unitario`, `subtotal` y `destino`. El servidor ignora `subtotal` y lo recalcula (`prepararLineas`).

### 6.9 Ventas

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `correlativo` | `varchar(255)` NOT NULL, UNIQUE | no se envía | `VTA-` + `max(id)+1` (4 dígitos) | **RIESGO** (concurrencia: dos ventas simultáneas pueden generar el mismo correlativo) |
| `observacion` | `text` NULL | `textarea` **sin `maxlength`** | `nullable`, `max:500` | **EXCEDE** (el HTML no limita; el servidor corta en 500) |
| `subtotal` | `decimal(10,2)` NOT NULL default 0 | `number step=0.01` | `required`, `numeric`, `min:0`; se compara con la suma de líneas (`validarIgualdad`) | **EXCEDE** (sin tope absoluto; el valor sí debe cuadrar) |
| `total` | `decimal(10,2)` NOT NULL default 0 | `number step=0.01` | `required`, `numeric`, `gt:0`; `validarCabecera` exige `0 < total ≤ 1.18 × suma` | **EXCEDE** (sin tope absoluto) |
| `productos.*.cantidad` | `int` NOT NULL default 1 | JS `min=1 max=stock` | `required`, `integer`, `min:1`; valida `cantidad ≤ stock` antes de descontar | **CUMPLE** (el stock acota el valor) |
| `productos.*.precio_unitario` | `decimal(10,2)` NOT NULL | JS toma `precio_venta` del catálogo y lo muestra como texto; el hidden se genera desde el estado del carrito | `required`, `numeric`, `gt:0`, **sin `max` ni comparación con `productos.precio_venta`** | **RIESGO** (una petición manipulada puede fijar otro precio; además sin tope) |
| `productos.*.subtotal` | `decimal(10,2)` NOT NULL | hidden del JS | Se recalcula como `cantidad × precio_unitario` (`normalizarLineas`); el enviado se ignora | **CUMPLE** |
| `pagos.*.monto` | `decimal(10,2)` | inputs por método | `nullable`, `numeric`, `min:0`; la suma debe igualar el total | **EXCEDE** (sin tope; el monto se valida contra el total, que tampoco tiene tope) |
| `pagos.metodo_pago_id` | `bigint` NOT NULL, FK RESTRICT | `select` de métodos activos | `required`, `in:` códigos activos (+ `mixto`); se resuelve a id | **CUMPLE** |
| Duplicado de producto | Sin UNIQUE | el JS suma cantidades | La validación no exige `distinct`; se permite repetir producto y crear dos filas | **RIESGO** (inconsistente con compras/cambios, que sí deduplican) |

> `VentaController::store()` valida coherencia interna (subtotal = suma, total ≤ 1.18 × suma) pero **no** contrasta el precio unitario con `productos.precio_venta`. Un usuario con acceso a la venta puede enviar un precio distinto al del catálogo; el stock sí se controla.

### 6.10 Lavados

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `cliente_id` | `bigint` NOT NULL, FK CASCADE | se resuelve por DNI/nombre | `nombre` obligatorio; `dni` opcional; reutiliza o crea cliente | **CUMPLE** |
| `vehiculo_id` | `varchar(7)` NULL, FK SET NULL | `maxlength=7` + `required` | `required`, `max:7`, `PLACA_RULE`; normaliza a 6-7 alfanuméricos | **CUMPLE** |
| `tipo_vehiculo_id` | `bigint` NOT NULL, FK CASCADE | `select` sin `required` HTML | `required`, `exists` | **CUMPLE** |
| `fecha` | `date` NOT NULL | `date` + `required` | `required`, `date` | **CUMPLE** |
| `nivel_suciedad` | `varchar(20)` NOT NULL default `normal` | `select` | `nullable`, `Rule::in(limpio,normal,muy_sucio)` | **CUMPLE** |
| `foto` | `text` NULL | `file accept=image/*` | `image`, `mimes:jpeg,png,webp`, `max:5120`, Cloudinary | **CUMPLE** |
| `precio` / `total` (alta) | `decimal(10,2)` NOT NULL default 0 | no se envían | `store()` calcula `precio tipo + Σ servicios` y guarda ese valor | **CUMPLE** |
| `precio` / `total` (confirmar y editar) | `decimal(10,2)` NOT NULL default 0 | `number step=0.01` | `required`, `min:0` / `gt:0`; **se guarda el valor del request** sin `TotalesService` | **INCUMPLE** (el cliente puede fijar el total; no hay recálculo ni tope) |
| `estado` | `enum('pendiente','confirmado')` | no editable | `pendiente` al crear; `confirmado` en la confirmación | **CUMPLE** |
| `caja_id` | `bigint` NULL, FK SET NULL | no se envía | `CajaService::getCajaActiva()`; si no hay caja, bloquea con `error_caja` | **CUMPLE** |
| `atencion_*` / `eta_*` | `datetime`/`int`/`varchar(40)` | no se envían | `TiempoAtencionService` e IA; `updateQuietly` para ETA | **CUMPLE** |
| `detalle_servicios.cantidad` | `smallint unsigned` default 1 | JS `min=1 max=99` | `nullable`, `min:1`, `max:99`; solo respeta cantidad si `servicios.por_unidad` | **CUMPLE** |
| Duplicado de servicio | `UNIQUE(lavado_id, servicio_id)` | el JS evita duplicados | `prepararServicios` hace `keyBy(servicio_id)` | **CUMPLE** |
| Precio histórico del servicio | `detalle_servicios` **no guarda precio** | — | El detalle solo guarda `servicio_id` y `cantidad`; el precio se lee del catálogo actual | **RIESGO** (si cambia el precio del servicio, los tickets históricos muestran otro detalle) |

> El snapshot monetario del lavado vive en `lavados.precio/total`, no en el pivote. Es correcto para el total, pero el desglose por servicio no queda congelado.

### 6.11 Cambio de aceite

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `cliente_id` / `vehiculo_id` | NOT NULL / `varchar(7)` NULL | placa + nombre/DNI | `required`, `max:7`, resuelve cliente y vehículo | **CUMPLE** |
| `fecha` | `date` NOT NULL | `date` + `required` | `required`, `date` | **CUMPLE** |
| `precio` / `total` | `decimal(10,2)` NOT NULL default 0 | `number step=0.01` en confirmar/edit; create no los envía | create recalcula `Σ líneas`; confirmar valida `precio == suma` y `total ≤ 1.18 × suma`; editar igual | **CUMPLE** (el total puede llevar descuento, pero acotado) |
| `descripcion` | `text` NULL | `textarea` **sin `maxlength`** | `nullable`, `max:1000` | **EXCEDE** (el HTML no limita; el servidor corta en 1000) |
| `foto` | `text` NULL | `file accept=image/*` | `image`, `mimes`, `max:5120`, Cloudinary | **CUMPLE** |
| `productos.*.cantidad` | `int` NOT NULL | JS `min=1 max=stock` | `required`, `min:1`; valida stock antes de guardar | **CUMPLE** |
| `productos.*.precio` | `decimal(10,2)` NOT NULL | JS carga el precio del catálogo | `required`, `gt:0`; no se compara con `productos.precio_venta` | **RIESGO** |
| `productos.*.total` | `decimal(10,2)` NOT NULL | hidden | Recalculado (`normalizarLineas`); el enviado se ignora | **CUMPLE** |
| Duplicado de producto | `UNIQUE(cambio_aceite_id, producto_id)` | el JS suma cantidades | `sync()` con clave `producto_id` (deduplica) | **CUMPLE** |
| `estado` | `enum` | no editable | `pendiente`/`confirmado` | **CUMPLE** |

### 6.12 Caja y egresos

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `cajas.monto_inicial` | `decimal(10,2)` NOT NULL | `number min=0.01 max=10000 step=0.01 required` | `required`, `numeric`, `gt:0`, `max:LIMITE_MONTO_CAJA=10000` | **RESTRINGE** (la BD admite hasta 99 999 999.99) |
| `cajas.estado` | `enum('abierta','cerrada')` | no editable | `CajaService` abre/cierra; no permite dos abiertas | **CUMPLE** |
| `cajas.efectivo_contado` | `decimal(10,2)` NULL | `number min=0 max=10000` | `required`, `min:0`, `max:10000` | **RESTRINGE** |
| `efectivo_esperado` / `diferencia` | `decimal(10,2)` NULL | no se envían | Calculados por `CajaService` | **CUMPLE** |
| `observacion_arqueo` | `varchar(500)` NULL | `textarea maxlength=500` | `nullable`, `max:500` | **CUMPLE** |
| `egresos_caja.monto` | `decimal(10,2)` NOT NULL | `number min=0.01 step=0.01`, **sin `max`** | `required`, `numeric`, `gt:0`, **sin `max`** | **EXCEDE** (sin tope) |
| `egresos_caja.descripcion` | `varchar(500)` NOT NULL | `text` **sin `maxlength`** | `required`, `max:500` | **EXCEDE** (el HTML no limita; el servidor corta en 500) |
| `egresos_caja.tipo_pago` | `varchar(20)`; PG admite 4 valores | `select` con **solo efectivo/yape** | `required`, `in:efectivo,yape` | **RESTRINGE** (los egresos de compras sí usan transferencia/tarjeta, pero el egreso manual no) |
| `egresos_caja.categoria` | `varchar(30)` NULL | `select` | `required`, `in:` categorías manuales (`compra_abastecimiento` excluida) | **CUMPLE** |
| `egresos_caja.trabajador_id` | `bigint` NULL, FK RESTRICT | `select` | `nullable`, `exists:trabajadores,id` | **CUMPLE** |

### 6.13 Devoluciones de venta

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `correlativo` | `varchar(255)` NOT NULL, UNIQUE | no se envía | `DEV-` + `max(id)+1` | **RIESGO** (concurrencia) |
| `venta_id` | `bigint` NOT NULL, FK RESTRICT | parámetro de ruta | Bloquea la venta (`lockForUpdate`) y calcula `vendida − ya devuelta` por línea; permite devoluciones parciales | **CUMPLE** |
| `tipo` | `enum('devolucion','cambio')` | radios | `required`, `in:devolucion,cambio` | **CUMPLE** |
| `motivo` | `varchar(500)` NOT NULL | `maxlength=500` | `required`, `max:500` | **CUMPLE** |
| `total_devuelto` | `decimal(10,2)` NOT NULL default 0 | no se envía | Calculado desde las líneas | **CUMPLE** |
| `lineas.*.cantidad` | `int` NOT NULL | `number min=1 max=stock` (JS) | `required`, `integer`, `min:0`; el controlador **descarta las líneas 0** antes de guardar y rechaza si no queda ninguna > 0 | **CUMPLE** (`min:0` es intencional: el JS puede enviar líneas no seleccionadas) |
| Disponibilidad por línea | Se deriva de `vendida − devuelta` | JS limita al stock | El controlador compara contra lo ya devuelto | **CUMPLE** |
| `producto_nuevo_id` / `cantidad_nueva` | FK / `int` | `select` + `number min=1` | `required_if:tipo,cambio`, `exists`, `ProductoVendible`, `min:1` | **CUMPLE** |

### 6.14 Ajustes de inventario

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `correlativo` | `varchar(20)` NOT NULL, UNIQUE | no se envía | `AJU-` + secuencia (KardexService) | **CUMPLE** |
| `tipo` | `varchar(20)` NOT NULL | `select` | `required`, `in:` 5 tipos de `AjusteInventario::TIPOS` | **CUMPLE** |
| `motivo` / `observaciones` | `text` NULL | `textarea maxlength=500` | `nullable`, `max:500` | **RESTRINGE** (la BD admite más) |
| `lineas.*.cantidad` | `int` (stock final) | JS `min=0 max=99999` | `required`, `integer`, `min:0`, `max:99999`, `distinct` producto | **CUMPLE** |
| `detalle_ajustes.cantidad` | `int` (firmada) | no se envía | Se calcula como diferencia `stock_final − stock_actual` | **CUMPLE** |

### 6.15 Usuarios y roles

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `users.name` | `varchar(255)` NOT NULL | `maxlength=20` | `required`, `max:20`, solo letras | **RESTRINGE** |
| `users.email` | `varchar(255)` NOT NULL, UNIQUE | `type=email` (sin `maxlength`) | `required`, `email:rfc`, `max:100`, `unique` | **RESTRINGE** (la BD admite 255) |
| `users.password` | `varchar(255)` NOT NULL | `maxlength=64 minlength=12` | `PasswordSegura` + `confirmed` | **CUMPLE** |
| `users.activo` / `status` | `tinyint(1)` / `varchar(30)` | toggle | `boolean`; estados `ACTIVE`, `SUSPENDED`, `PENDING_EMAIL_VERIFICATION` (27) | **CUMPLE** |
| `roles.name` | `varchar(255)` NOT NULL, UNIQUE | `maxlength=20` | `required`, `max:20`, solo letras, no `Administrador` | **RESTRINGE** |
| Permisos | pivotes sin límite de longitud | checkboxes | `required`, `array`, `min:1`, `in:` permisos asignables | **CUMPLE** |

### 6.16 Métodos de pago

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `codigo` | `varchar(30)` NOT NULL, UNIQUE | `maxlength=30` | `required`, `max:30`, `regex:/^[a-z0-9_]+$/`, `unique` (ignora propio) | **CUMPLE** |
| `nombre` | `varchar(50)` NOT NULL | `maxlength=50` | `required`, `max:50` | **CUMPLE** |
| `activo` | `tinyint(1)` NOT NULL default 1 | checkbox | `nullable`, `boolean` | **CUMPLE** |
| `es_efectivo` | `tinyint(1)` NOT NULL default 0 | checkbox | `nullable`, `boolean` | **CUMPLE** |
| `orden` | `int unsigned` NOT NULL default 0 | `number min=0 step=1` | `nullable`, `integer`, `min:0` | **CUMPLE** |

### 6.17 Cuenta pública y carrito

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `users.email` | `varchar(255)` UNIQUE | `email` | `max:255`, `unique` | **CUMPLE** |
| `clientes.dni` | `varchar(8)` NULL | registro: `max=12` | Se valida `max:12`, pero `DataNormalizer::normalizarDni()` exige 8 dígitos y rechaza el resto | **CUMPLE\*** |
| `clientes.telefono` | `varchar(20)` NULL | registro: `max=15` | Se valida `max:15`, pero el normalizador exige 9 dígitos y rechaza el resto | **CUMPLE\*** |
| `clientes.nombre` (Google) | `varchar(50)` NOT NULL | login Google | `nombreDesdeClaims()` trunca a 50 con `mb_substr` | **CUMPLE\*** |
| `carrito_items.cantidad` | `int` NOT NULL | `number` | `required`, `integer`, `min:1`, `max:10000` | **RESTRINGE** (la BD admite más, pero el carrito acota) |
| `carrito_items.precio_unitario` | `decimal(10,2)` NOT NULL | no editable | Se toma del catálogo al agregar | **CUMPLE** |

> El flujo de Google es un buen ejemplo de normalización defensiva: el `name` de Google puede ser largo, pero se trunca antes de crear el `User` y el `Cliente`.

### 6.18 Sitio web y equipo

| Campo | BD espera | Formulario | Servidor | Veredicto |
|---|---|---|---|---|
| `sitio_paginas.slug` | `varchar(60)` UNIQUE | editor (documento JSON) | Slugs de `SitioDefaults::PAGINAS` | **CUMPLE** |
| `sitio_paginas.nombre` | `varchar(80)` | editor | Nombres de `SitioDefaults::PAGINAS` | **CUMPLE** |
| Acción de auditoría al publicar | `accion varchar(30)` | — | `'publicó la página '.$nombre` y `'publicó los ajustes de '.$clave` | **INCUMPLE** (varias páginas/ajustes superan 30; ver H1) |
| `equipo_web.nombre` | `varchar(80)` | formulario del editor | `required_without:trabajador_id`, `max:80` | **CUMPLE** |
| `equipo_web.rol` | `varchar(80)` | formulario | `required`, `max:80` | **CUMPLE** |
| `equipo_web.detalle` | `text` | formulario | `nullable`, `max:300` | **RESTRINGE** |
| `equipo_web.foto` | `varchar(500)` | archivo o `foto_url` | `image`, `max:4096`; URL `max:500` | **CUMPLE** |
| `sitio_medios.url` | `varchar(500)` | carga de medios | `secure_url` de Cloudinary | **RIESGO** (poco probable > 500, pero sin truncado defensivo) |

### 6.19 Matriz resumen de cumplimiento

Conteo de los **151 campos** comparados en las tablas anteriores:

| Módulo | Campos | CUMPLE | RESTRINGE | EXCEDE | INCUMPLE | RIESGO |
|---|---:|---:|---:|---:|---:|---:|
| Clientes | 5 | 2 | 3 | 0 | 0 | 0 |
| Vehículos | 9 | 8 | 0 | 0 | 1 | 0 |
| Trabajadores y asistencia | 9 | 6 | 3 | 0 | 0 | 0 |
| Productos | 9 | 6 | 0 | 3 | 0 | 0 |
| Categorías y marcas | 8 | 4 | 2 | 1 | 0 | 1 |
| Servicios y tipos de vehículo | 11 | 5 | 3 | 2 | 0 | 1 |
| Proveedores | 6 | 5 | 1 | 0 | 0 | 0 |
| Compras | 12 | 9 | 3 | 0 | 0 | 0 |
| Ventas | 10 | 3 | 0 | 4 | 0 | 3 |
| Lavados | 14 | 12 | 0 | 0 | 1 | 1 |
| Cambio de aceite | 10 | 8 | 0 | 1 | 0 | 1 |
| Caja y egresos | 10 | 5 | 3 | 2 | 0 | 0 |
| Devoluciones | 8 | 7 | 0 | 0 | 0 | 1 |
| Ajustes de inventario | 5 | 4 | 1 | 0 | 0 | 0 |
| Usuarios y roles | 6 | 3 | 3 | 0 | 0 | 0 |
| Métodos de pago | 5 | 5 | 0 | 0 | 0 | 0 |
| Cuenta pública y carrito | 6 | 5 | 1 | 0 | 0 | 0 |
| Sitio web y equipo | 8 | 5 | 1 | 0 | 1 | 1 |
| **Total** | **151** | **102** | **24** | **13** | **3** | **9** |

**Lectura:** ≈68 % cumple exactamente; 16 % son restricciones de negocio más estrictas que la BD (no generan error); 9 % son campos donde la app admite más que la BD (riesgo de error SQL); 2 % son incumplimientos funcionales; 6 % dependen de terceros/concurrencia.

---

## 7. Catálogos replicados en tres capas

Los valores cerrados viven en la BD (ENUM/CHECK), en constantes de la app y en `<option>` de las vistas. Este es el estado:

| Catálogo | Definición en BD | Definición en app | Formulario | Consistencia |
|---|---|---|---|---|
| `lavados.estado`, `cambio_aceites.estado` | `enum('pendiente','confirmado')` | Literales en controladores | No editable | **CUMPLE** |
| `compras.estado` | `enum('borrador','recibida','anulada')` | Literales + acciones | No editable | **CUMPLE** |
| `cajas.estado` | `enum('abierta','cerrada')` | `CajaService` | No editable | **CUMPLE** |
| `devoluciones_venta.tipo` | `enum('devolucion','cambio')` + CHECK SQLite | `DevolucionVenta::TIPOS` / controlador | Radios | **CUMPLE** |
| `ajustes_inventario.tipo` | `varchar(20)` (era ENUM) | `AjusteInventario::TIPOS` (5) | `select` | **CUMPLE** |
| `movimientos_kardex.fuente` | `varchar(30)`; CHECK PG con 10 valores | `KardexService::FUENTES` (10) | Filtros | **CUMPLE** (hay test de paridad) |
| `movimientos_kardex.tipo` | `enum('entrada','salida')` | Literales | Filtro | **CUMPLE** |
| `productos.destino` | `varchar(20)` | `Producto::DESTINOS` (2) | `select` | **CUMPLE** |
| `detalle_compras.destino` | `varchar(20)` NULL | `Producto::DESTINOS` | `select` | **CUMPLE** |
| `egresos_caja.tipo_pago` | `varchar(20)`; CHECK PG con 4 | `CajaService::TIPOS_PAGO_EGRESO` (4) | Manual: 2 (`efectivo`,`yape`) | **PARCIAL** (el formulario manual oculta transferencia/tarjeta) |
| `egresos_caja.categoria` | `varchar(30)` | `EgresoCaja::CATEGORIAS` | `select` (sin `compra_abastecimiento`) | **CUMPLE** |
| `compras.tipo_documento` | `varchar(20)` | `CompraController::TIPOS_DOCUMENTO` (6) | `select` | **CUMPLE** |
| `users.status` | `varchar(30)` | Literales (`ACTIVE`, `SUSPENDED`, `PENDING_EMAIL_VERIFICATION`) | No editable | **CUMPLE** |
| `lavados.nivel_suciedad` | `varchar(20)` | `Lavado::SUCIEDAD` (3) | `select` | **CUMPLE** |
| `metodos_pago.codigo` | `varchar(30)` UNIQUE | Catálogo en BD | CRUD | **CUMPLE** (dinámico) |

**Riesgo de deriva:** los catálogos definidos solo en constantes (ajustes, destinos, tipos de documento) no tienen un CHECK en SQLite/MySQL. Si se agrega un valor en la app sin migración, la BD lo acepta; si se agrega en la BD sin app, la UI no lo ofrece. Solo `kardex.fuente` tiene un test que compara la lista de PostgreSQL con `KardexService::FUENTES`.

---

## 8. Hallazgos detallados

### H1 — Auditoría: `accion varchar(30)` es demasiado corta para acciones compuestas

- **Dónde:** `registros_auditoria.accion` (`2026_08_30_000002_create_registros_auditoria_table.php`) y `app/Services/Sitio/PublicadorService.php`.
- **Qué pasa:** se construyen acciones con texto variable:
  - `publicó la página {nombre}` (prefijo de 18 caracteres + nombre de hasta 80).
  - `publicó los ajustes de {clave}` (prefijo de 23 caracteres + clave de hasta 60).
- **Disparadores reales** (`SitioDefaults::PAGINAS`):

| Acción | Longitud | ¿Cabe en 30? |
|---|---:|---|
| `publicó la página Inicio` | 24 | Sí |
| `publicó la página Servicios` | 27 | Sí |
| `publicó la página Quiénes somos` | 31 | **No** |
| `publicó la página Términos y condiciones` | 39 | **No** |
| `publicó la página Libro de reclamaciones` | 40 | **No** |
| `publicó los ajustes de contacto` | 31 | **No** |
| `publicó los ajustes de identidad` | 32 | **No** |
| `publicó los ajustes de horario` | 30 | Sí (al límite) |

- **Impacto:** con `strict => true` en `config/database.php`, MySQL lanza `SQLSTATE[22001] Data too long for column 'accion'`. En `publicar()` la escritura está dentro de `DB::transaction`, por lo que la página no se publica y la petición falla; en `publicarAjuste()` no hay transacción, así que el ajuste queda guardado pero la petición termina en error. `publicarTodo()` aborta el resto de publicaciones al primer fallo. En SQLite el error no aparece (no impone longitud), por lo que **los tests no lo detectan**.
- **Corrección:** ampliar `accion` a `varchar(120)` (o 150) en una migración nueva, o acortar las acciones a un verbo fijo (`publicar_pagina`, `publicar_ajuste`) y guardar el nombre en `datos_despues`.

### H2 — Vehículos: el `maxlength` del nombre del dueño duplica el de la BD

- **Dónde:** `resources/views/vehiculos/create.blade.php` (`maxlength="100"`), `VehiculoController::reglasVehiculo()` (`max:50`), `clientes.nombre varchar(50) NOT NULL`.
- **Impacto:** el navegador permite escribir 100; al enviar, el servidor rechaza con 422. No hay corrupción, pero la validación HTML y la del servidor se contradicen y el usuario pierde el formulario si no hay `old()`.
- **Corrección:** `maxlength="50"` + `data-length="50"` en la vista; preferentemente un componente compartido para el bloque “dueño”.

### H3 — Lavados: confirmar/editar confían en `precio` y `total` del cliente

- **Dónde:** `LavadoController::procesarConfirmacion()` y `update()`.
- **Qué pasa:** `store()` calcula `precio = tipo_vehiculo.precio + Σ servicios` y guarda ese valor. En cambio, confirmar y editar validan `precio` (`min:0`) y `total` (`gt:0`) y guardan **el valor del request**.
- **Impacto:** un usuario autenticado puede confirmar un lavado con total 0.01 o con un importe arbitrario; el pago se registra contra ese total y la caja/cuadre reflejan un monto que no corresponde al catálogo.
- **Agravante:** `total` no tiene tope superior, así que también puede desbordar `decimal(10,2)`.
- **Corrección:** reutilizar `TotalesService` (como ventas y cambios) con `precio == suma de conceptos` y `total ≤ factor máximo`; o recalcular siempre en servidor y aceptar solo un descuento acotado.

### H4 — Ventas: `precio_unitario` no se contrasta con el catálogo

- **Dónde:** `VentaController::store()` + `resources/js/ventas/create.js`.
- **Qué pasa:** el request aporta `productos.*.precio_unitario` (la UI lo muestra como texto y el hidden se genera desde el carrito, pero el servidor acepta cualquier valor del POST). La validación solo exige `> 0`. `TotalesService` comprueba que `subtotal = cantidad × precio` y que `total` no supere `1.18 × suma`, pero no que el precio sea el de `productos.precio_venta`.
- **Impacto:** una petición manipulada puede vender un producto a 0.01 (o a un precio mayor) sin que el sistema lo detecte. El stock sí se controla.
- **Corrección:** comparar contra el precio del catálogo (con tolerancia cero o una política explícita de descuento por línea), o registrar el precio como “precio aplicado” con auditoría cuando difiera.

### H5 — Importes sin tope frente a `decimal(10,2)`

- **Dónde:** reglas `numeric` sin `max` en:
  - `ProductoController` (`precio_compra`, `precio_venta`).
  - `ServicioController` y `TipoVehiculoController` (`precio`).
  - `CajaController` (`egresos.monto`).
  - `PagoService` (`monto_{codigo}`).
  - `VentaController` (`subtotal`, `total`, `precio_unitario`, `subtotal` de línea).
  - `LavadoController` (`precio`, `total`).
- **Qué pasa:** `decimal(10,2)` admite como máximo `99 999 999.99`. Un POST manipulado con `1e12` pasa la validación y falla al insertar en MySQL estricto (`SQLSTATE[22003] Out of range`). En SQLite se guarda sin error, por lo que los tests no lo cubren.
- **Impacto:** error 500 (o dato truncado en motores no estrictos); en el mejor caso, una validación de negocio ausente.
- **Corrección:** agregar `max:99999999.99` a los importes de 10,2 y `max:999999.99` a `pago_diario` (ya lo tiene). Para `costo_unitario` de compras, el tope de 9 999 999.99 es coherente con el negocio.

### H6 — Cloudinary: `varchar(255)` en marcas/servicios vs `TEXT` en productos/lavados

- **Dónde:** `marcas.foto` y `servicios.imagen` son `varchar(255)`; `productos.foto`, `lavados.foto` y `cambio_aceites.foto` son `TEXT` (migraciones `2026_05_16`).
- **Qué pasa:** todos guardan `secure_url` de Cloudinary. Una URL con nombre público largo, carpeta o transformación puede superar 255.
- **Impacto:** en MySQL estricto, `Data too long` al guardar la marca/servicio; en no estricto, truncamiento silencioso y enlace roto.
- **Corrección:** migrar `marcas.foto` y `servicios.imagen` a `TEXT` (o `varchar(500)` como `categorias.imagen`/`equipo_web.foto`), y validar `max:500` en el request si se decide acotar.

### H7 — Correlativos por `max(id)+1` sin bloqueo

- **Dónde:** `VentaController::store()` (`VTA-####`), `DevolucionVentaController::store()` (`DEV-####`) y la venta sustituta de un cambio.
- **Qué pasa:** dos transacciones concurrentes pueden calcular el mismo `max(id)` antes de insertar. El índice `unique` evita el duplicado, pero la segunda petición termina en error (posible 500) en lugar de reintentar.
- **Corrección:** generar el correlativo dentro de una transacción con `lockForUpdate()` sobre una tabla de secuencia, o usar `Venta::create` + `id` y formatear después, o un `unique` con reintento.

### H8 — Formulario de clientes más estricto que la BD

- **Dónde:** `resources/views/clientes/create.blade.php`.
- **Qué pasa:** DNI y ambos apellidos tienen `required`, mientras `clientes.dni` es NULL, `apellido_paterno/materno` son NULL y la validación del servidor los admite nulos.
- **Impacto:** no hay error de BD; se impide crear clientes “solo nombre”, un caso que los tickets sí permiten. Genera dos políticas distintas según el punto de entrada.
- **Corrección:** decidir la política (probablemente alinear el CRUD con los tickets: DNI opcional, apellidos opcionales) o documentar que el CRUD exige la ficha completa.

### H9 — Documentación ER desactualizada

- **Dónde:** `docs/diagrama-entidad-relacion.md`.
- **Qué pasa:** describe `clientes.nombre` como NULL (hoy NOT NULL), `lavados.vehiculo_id` como `bigint` FK a `vehiculos.id` (hoy `varchar(7)` FK a `vehiculos.placa`), y `lavados.metodo_pago` (hoy eliminado y reemplazado por `pagos`). También muestra `productos.precio_venta` como NOT NULL.
- **Impacto:** quien implemente contra ese documento puede crear columnas/consultas incompatibles.
- **Corrección:** regenerar el DER desde el esquema final o marcar el documento como histórico.

### Hallazgos menores (no clasificados como H)

| # | Detalle | Impacto |
|---|---|---|
| m1 | `productos/create` no declara `maxlength` en `nombre` (BD 150). | Solo UX; el servidor valida. |
| m2 | `clientes/edit` no declara `maxlength`/`data-length` en ningún campo. | Solo UX; el servidor valida. |
| m3 | `caja/partials/modal-egreso` no declara `maxlength` en `descripcion` (BD 500). | Solo UX; el servidor valida. |
| m4 | `ventas/create` no declara `maxlength` en `observacion` (BD `text`, servidor 500). | Solo UX. |
| m5 | `cambio-aceite` no declara `maxlength` en `descripcion` (BD `text`, servidor 1000). | Solo UX. |
| m6 | `AutomotorApiService` puede llenar campos de `vehiculos` sin pasar por la validación (longitudes 50/100). | Riesgo bajo de error SQL si la API devuelve textos largos. |
| m7 | `detalle_ventas` no tiene `UNIQUE(venta_id, producto_id)`; compras y cambios sí deduplican. | Duplicados permitidos; reportes por producto pueden sumar dos líneas. |
| m8 | `detalle_servicios` no guarda precio unitario; el desglose histórico depende del catálogo actual. | El total del lavado sí queda congelado; el detalle no. |
| m9 | `pago_diario` tiene `default 50` pero la validación lo exige siempre. | El default nunca se usa desde el formulario. |
| m10 | `users.name` y `roles.name` son `varchar(255)` pero la app limita a 20. | Espacio desperdiciado; no es un error. |

---

## 9. Recomendaciones priorizadas

### Corto plazo (antes de desplegar en MySQL)

1. **Ampliar `registros_auditoria.accion` a `varchar(150)`** o cambiar las acciones a códigos cortos. Añadir un test que publique las 9 páginas de `SitioDefaults::PAGINAS` y los ajustes `identidad`, `contacto`, `horario`, verificando que `mb_strlen(accion)` no supere el límite de la columna (SQLite no impone `varchar(n)`, así que el test debe medirlo explícitamente).
2. **Alinear `vehiculos/create`**: `maxlength="50"` y `data-length="50"` para el nombre del dueño.
3. **Poner tope a los importes** (`max:99999999.99`) en todas las reglas `decimal(10,2)` y a `pago_diario` (ya está). Añadir un test de borde con `1e12`.
4. **Recalcular `precio`/`total` en `LavadoController::procesarConfirmacion()` y `update()`** con `TotalesService`, o al menos validar `total ≤ 1.18 × (tipo + servicios)`.

### Medio plazo

5. **Contrastar el precio unitario de venta/cambio con `productos.precio_venta`** (o documentar y auditar la política de precio libre).
6. **Migrar `marcas.foto` y `servicios.imagen` a `TEXT`** (consistencia con productos/lavados).
7. **Completar `maxlength`/`data-length` en los formularios que hoy no limitan**: `productos.nombre`, `marcas.nombre`, `egresos.descripcion`, `ventas.observacion`, `cambio-aceite.descripcion` y `clientes/edit`.
8. **Correlativos robustos** con lock/secuencia y reintento ante colisión.
9. **Decidir la política de duplicados en ventas**: agregar `UNIQUE(venta_id, producto_id)` si se quiere el mismo comportamiento que compras/cambios, o mantener y documentar.

### Largo plazo / prevención

10. **Test de contrato esquema ↔ validación**: un test que recorra `Schema::getColumns()` y compare longitudes con las reglas `max:` de los controladores (o al menos para los campos críticos). Detectaría H2/H5 y las holguras de longitud de forma automática.
11. **Regenerar `docs/diagrama-entidad-relacion.md`** desde el esquema final y añadir una nota de “última migración aplicada”.
12. **Unificar los catálogos** en un solo lugar (enum/constantes) y generar los `<option>` desde la misma fuente, para evitar la deriva de `egresos.tipo_pago`.
13. **Revisar las cascadas destructivas** (`clientes → lavados`, `tipos_vehiculo → lavados`, `productos → cambio_productos`, `servicios → detalle_servicios`). Si se quiere preservar historia, cambiar a `RESTRICT` y dejar el borrado lógico en la app.

---

## 10. Anexo: verificación reproducible

Comandos usados para reconstruir el esquema y comparar (entorno local, sin tocar la BD de desarrollo):

```powershell
# 1) Esquema final en SQLite temporal (no modifica database/database.sqlite)
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE='C:\Users\USUARIO\AppData\Local\Temp\opencode\schema_probe.sqlite'
php artisan migrate --force

# 2) Volcado del esquema
php -r "$p=new PDO('sqlite:'.getenv('DB_DATABASE')); foreach($p->query(\"select sql from sqlite_master where sql is not null\") as $r) echo $r[0],\";\n\";"
```

Comprobaciones rápidas de los hallazgos:

```powershell
# Longitud de la acción de auditoría
php -r "echo mb_strlen('publicó los ajustes de identidad');"   # 32 > 30
php -r "echo mb_strlen('publicó la página Quiénes somos');"    # 31 > 30

# Longitudes declaradas por las migraciones
Select-String -Path database/migrations/*.php -Pattern "string\('accion'|string\('nombre'|decimal\('precio|decimal\('monto"
```

### Tabla de referencia rápida: columna ↔ formulario ↔ validación

| Tabla.columna | Longitud/precisión | Formulario que la escribe | Regla de servidor |
|---|---|---|---|
| `clientes.nombre` | varchar(50) NOT NULL | clientes, vehículos, tickets | `max:50` |
| `clientes.dni` | varchar(8) unique null | clientes, vehículos, tickets, registro | `digits:8` + normalizador |
| `clientes.telefono` | varchar(20) null | clientes, vehículos, tickets, registro | `digits:9` + normalizador |
| `vehiculos.placa` | varchar(7) PK | vehículos, tickets, reportes | `max:7` + normalizador |
| `vehiculos.vin` | varchar(100) unique null | vehículos | `max:100` |
| `trabajadores.dni` | char(8) unique null | trabajadores | `digits:8` |
| `trabajadores.pago_diario` | decimal(8,2) null | trabajadores | `max:999999.99` |
| `productos.nombre` | varchar(150) NOT NULL | productos | `max:150` |
| `productos.descripcion` | varchar(100) null | productos | `max:100` |
| `productos.precio_compra` | decimal(10,2) NOT NULL | productos, compras | `min:0` (sin max) |
| `servicios.nombre` | varchar(100) NOT NULL | servicios | `max:50` |
| `servicios.precio` | decimal(10,2) NOT NULL | servicios | `gt:0` (sin max) |
| `proveedores.ruc` | char(11) unique | proveedores | `digits:11`, `starts_with:20` |
| `compras.numero_documento` | varchar(50) NOT NULL | compras | `max:50` |
| `compras.observaciones` | text | compras | `max:500` |
| `ventas.correlativo` | varchar(255) unique | generado | `max(id)+1` |
| `ventas.observacion` | text | ventas | `max:500` |
| `lavados.precio/total` | decimal(10,2) NOT NULL | lavados | alta recalcula; confirmar/editar confían |
| `cambio_aceites.descripcion` | text | cambio-aceite | `max:1000` |
| `cajas.monto_inicial` | decimal(10,2) NOT NULL | caja | `max:10000` |
| `egresos_caja.descripcion` | varchar(500) NOT NULL | caja | `max:500` |
| `devoluciones_venta.motivo` | varchar(500) NOT NULL | devoluciones | `max:500` |
| `registros_auditoria.accion` | **varchar(30)** | sitio web | texto compuesto sin `max` |
| `marcas.foto` | varchar(255) | marcas | `image max:2048` |
| `servicios.imagen` | varchar(255) | servicios | `image max:2048` |

---

**Conclusión:** el esquema está bien normalizado y las relaciones principales son coherentes con los formularios. Los incumplimientos duros son pocos y localizados: la longitud de `accion` en auditoría (H1), el `maxlength` del nombre del dueño en vehículos (H2) y la confianza en importes de lavados (H3). El resto son holguras de validación (H5, H6) o restricciones de negocio más estrictas que la BD, que no generan errores pero conviene documentar para que la próxima migración no las rompa.

