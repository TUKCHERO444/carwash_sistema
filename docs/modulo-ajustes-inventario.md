# Módulo de Ajustes de Inventario — documentación técnica y funcional

> Sistema de lavado (`carwash_sistema`) · Laravel 12 / PHP 8.2 · Zona horaria `America/Lima`
> Documento actualizado el 13/11/2026 tras el rediseño a **stock final** y la reparación del
> formulario y del detalle. Complementa `.kiro/specs/ajustes-kardex-completo/` y
> `docs/feature-consumo-interno-insumos.md`.

---

## 1. Qué es y para qué sirve

Un **ajuste de inventario** es la operación formal con la que un usuario corrige las
existencias de uno o más productos **fuera del ciclo comercial** (venta, cambio de aceite,
compra, devolución). Es el único mecanismo diseñado para *explicar* diferencias de stock:

- reponer unidades que aparecen físicamente y no en el sistema (hallazgo, donación),
- retirar unidades sin venta (consumo interno de insumos, retiro),
- registrar pérdidas (daño: rotura, deterioro, vencimiento),
- cuadrar el sistema con un conteo físico.

Cada ajuste es un documento con correlativo (`AJU-0001`), tipo, motivo, usuario, líneas por
producto y rastro completo en Kardex.

**Modelo de captura (clave):** el usuario **no** escribe “cuánto entra” ni “cuánto sale”:
escribe el **stock final** que debe quedar para cada producto (lo que contó). El sistema
calcula la diferencia contra el stock real bloqueado en ese instante, decide si el movimiento
es entrada o salida, actualiza `productos.stock`/`inventario` y registra el Kardex. Ese mismo
modelo aplica a **todos** los tipos de ajuste.

---

## 2. Ubicación en el sistema

| Elemento | Valor |
|---|---|
| Rutas | `routes/web.php:245-248` → `Route::resource('ajustes', AjusteInventarioController::class)` con parámetro `ajuste` |
| Prefijo/URLs | `/ajustes` (index), `/ajustes/create`, `POST /ajustes`, `/ajustes/{ajuste}` |
| Permiso | `acceso-ajustes` (`database/seeders/PermissionSeeder.php:37`) |
| Roles con acceso | Solo **Administrador** (`Vendedor` y `Cliente` no lo tienen) |
| Menú | `resources/views/layouts/app.blade.php:250` (escritorio) y `:576` (móvil) |
| Controlador | `app/Http/Controllers/AjusteInventarioController.php` |
| Servicio | `app/Services/AjusteInventarioService.php` |
| Modelos | `app/Models/AjusteInventario.php`, `app/Models/DetalleAjusteInventario.php` |
| Vistas | `resources/views/ajustes/{index,create,show}.blade.php` |
| JS | `resources/js/ajustes/create.js` (entrada Vite en `vite.config.js:58`) |
| Tablas | `ajustes_inventario`, `detalle_ajustes_inventario` |
| Auditoría | Módulo `ajustes`, acción `crear ajuste` (`AuditServiceProvider.php:56`, `AuditService.php:132`) |
| Servicios colaboradores | `KardexService`, `CostoPromedioService`, `AuditService` |

El módulo **no** está acoplado a Caja (no genera movimiento de dinero) ni a `CajaService`: un
ajuste es un hecho físico, no económico.

---

## 3. Modelo de datos

### 3.1 `ajustes_inventario` (cabecera)

`database/migrations/2026_09_26_000005_create_ajustes_inventario_table.php`
(modificada por `2026_10_04_000005_ajuste_tipo_to_string_table.php` y
`2026_11_13_000002_merge_merma_into_dano.php`)

| Columna | Tipo | Notas |
|---|---|---|
| `id` | bigint PK | |
| `correlativo` | string(20) **unique** | `AJU-0001` (`AJU-` + 4 dígitos) |
| `tipo` | string(20) | Antes ENUM; hoy catálogo en `AjusteInventario::TIPOS` |
| `motivo` | text nullable | En la práctica, obligatorio solo para `consumo_interno` (ver §9) |
| `observaciones` | text nullable | |
| `user_id` | FK `users` (`onDelete: restrict`) | Quién ejecutó el ajuste |
| `created_at` / `updated_at` | timestamps | Fecha operativa = `created_at` en hora Perú |

Índices: `tipo`, `created_at`. **No hay** columna `estado`: el documento es inmutable
(no existe borrador, ni anulación, ni edición).

### 3.2 `detalle_ajustes_inventario` (líneas)

`2026_09_26_000006_create_detalle_ajustes_inventario_table.php`

| Columna | Tipo | Notas |
|---|---|---|
| `id` | bigint PK | |
| `ajuste_id` | FK `ajustes_inventario` (`cascade`) | La columna se llama `ajuste_id` |
| `producto_id` | FK `productos` (`restrict`) | Único por ajuste (validación `distinct`) |
| `cantidad` | integer **con signo** | **Delta calculado** por el servidor (`stock_despues − stock_antes`): `+` entrada / `−` salida. No es lo que escribió el usuario |
| `stock_antes` | integer | Capturado bajo `lockForUpdate` |
| `stock_despues` | integer | = stock final declarado |
| `timestamps` | | |

Índice: `producto_id`.

### 3.3 Relaciones

```php
// AjusteInventario
user(): BelongsTo User
detalles(): HasMany DetalleAjusteInventario           // FK explícita: ajuste_id
productos(): BelongsToMany Producto                   // pivot detalle_ajustes_inventario
movimientos(): HasMany MovimientoKardex               // origen_id = correlativo (AJU-XXXX)

// DetalleAjusteInventario
ajuste(): BelongsTo AjusteInventario                  // FK explícita: ajuste_id
producto(): BelongsTo Producto

// Producto
ajustes(): BelongsToMany AjusteInventario             // pivot detalle_ajustes_inventario
```

`movimientos_kardex` no guarda el id del ajuste: el vínculo es `origen_id = AJU-XXXX`, que es
único por documento.

---

## 4. Catálogo de tipos y semántica

Fuente única: `AjusteInventario::TIPOS` (`app/Models/AjusteInventario.php`). El controlador no
duplica el catálogo (`AjusteInventarioController::tipos()`).

| `tipo` | Etiqueta UI | Efecto en stock | Fuente Kardex | Motivo |
|---|---|---|---|---|
| `positivo` | Ajuste Positivo | se fija al stock final | `ajuste_positivo` | opcional |
| `negativo` | Ajuste Negativo | se fija al stock final | `ajuste_negativo` | opcional |
| `daño` | Daño | se fija al stock final | `daño` | debería ser obligatorio |
| `consumo_interno` | Consumo Interno | se fija al stock final | `consumo_interno` | **obligatorio** |
| `conteo_fisico` | Conteo Físico | se fija al stock final | `conteo_fisico` | debería ser obligatorio |

En los cinco casos el movimiento (entrada o salida) lo decide la **diferencia** entre el stock
final declarado y el stock real; el tipo solo aporta la **fuente** (el motivo) con que queda
clasificado el movimiento en el Kardex.

> **`merma` fue retirado del catálogo** (migración `2026_11_13_000002_merge_merma_into_dano.php`).
> `daño` es el único tipo de pérdida y absorbe el deterioro, el vencimiento y la rotura; el
> detalle de cada caso se explica en `motivo`. Los ajustes históricos con `tipo = 'merma'` y
> los movimientos de Kardex con `fuente = 'merma'` se migraron a `daño`.

Los cinco valores están en `KardexService::FUENTES` (`app/Services/KardexService.php`) y en el
`CHECK` de `movimientos_kardex.fuente` para PostgreSQL.

Helpers del modelo: `etiquetaTipo()` (etiqueta legible) y `esConteo()`. No existen helpers
`esEntrada()`/`esSalida()` por documento: con el modelo de stock final el sentido lo determina
la diferencia de cada línea, no el tipo.

---

## 5. Flujo completo (end-to-end)

```
Usuario (Administrador)
   │  menú "Ajustes"  ▸  permiso acceso-ajustes
   ▼
GET /ajustes                  → index: listado paginado (10) + filtro por tipo
GET /ajustes/create           → create: form + productos activos (id, nombre, stock)
   │  JS: agrega líneas; al elegir producto propone su stock actual y muestra el
   │      movimiento resultante ("Sin cambio" / "Salida −N" / "Entrada +N")
   ▼
POST /ajustes                 → AjusteInventarioController::store
   │  1. validate(): tipo válido, ≥1 línea, producto existente y no repetido,
   │     `cantidad` = stock final obligatorio, entero, 0..99999
   │  2. regla extra: motivo obligatorio si tipo = consumo_interno
   ▼
AjusteInventarioService::crear($data, $user)   ← DB::transaction(...)
   │  a. prepararLineas(): normaliza a producto_id + stock_objetivo y ORDENA por producto
   │  b. correlativo AJU-XXXX + AuditService::anotarAccion('crear ajuste')
   │  c. AjusteInventario::create(...)  → observer de auditoría registra el alta
   │  d. por cada línea (orden ascendente de producto_id) → procesarLinea():
   │        Producto::lockForUpdate()
   │        valida activo y stock objetivo ≥ 0
   │        delta = stock_objetivo − stock_antes
   │        si delta = 0 → no genera nada (línea sin cambio)
   │        update(stock = stock_objetivo, inventario = stock_objetivo)
   │        KardexService::registrar(entrada/salida, |delta|, antes, objetivo, fuente, AJU-XXXX, CPP)
   │        DetalleAjusteInventario::create(cantidad = delta, antes, después)
   │  e. si NINGUNA línea cambió el stock → RuntimeException → rollback total
   ▼
302 → /ajustes/{ajuste} con flash success | back() con flash error + lista de errores
```

### 5.1 Detalle por capa

**Controlador** (`AjusteInventarioController.php`)

- `index()`: `with('user')`, filtro `?tipo=`, `latest('created_at')`, `paginate(10)`.
- `create()`: productos `activo = 1` con `id`, `nombre`, `stock`.
- `store()`: valida, verifica el motivo de consumo interno y delega. Atrapa `RuntimeException`
  (mensaje de negocio) y `Throwable` (mensaje genérico).
- `show()`: `load(['user','detalles.producto','movimientos'])`; arma
  `$movimientosPorProducto` (movimientos del ajuste indexados por producto).

**Servicio** (`AjusteInventarioService.php`)

- `crear()`: una sola transacción para cabecera + líneas + stock + Kardex + auditoría. Si no
  queda ninguna línea con movimiento, revierte todo (no dejan cabeceras “vacías”).
- `prepararLineas()`: normaliza y ordena por `producto_id` (orden de locks → evita deadlocks).
  El delta **no** se calcula aquí.
- `procesarLinea()`: bloquea el producto, recalcula el delta con el stock real, actualiza
  `stock` e `inventario` al valor final, registra Kardex y detalle. Devuelve `false` si no hay
  diferencia.
- `fuenteParaTipo()`: tipo de ajuste → fuente de Kardex.
- `siguienteCorrelativo()`: `max(correlativo LIKE 'AJU-%') + 1`, rellenado a 4 dígitos.

**Kardex** (`KardexService::registrar()`)

Inserta en `movimientos_kardex` con `producto_id`, `tipo` (entrada/salida), `fuente`,
`origen_id = AJU-XXXX`, `cantidad` (positiva), `stock_antes`, `stock_despues`,
`costo_unitario`/`costo_total` (CPP), `usuario_id = auth()->id()`, `fecha_movimiento = now()`.
El stock **no** se muta aquí: lo muta el llamador.

**Frontend** (`resources/js/ajustes/create.js`)

- Renderiza filas con los `name` reales (`lineas[i][producto_id]`, `lineas[i][cantidad]`);
  **no** hay inputs ocultos duplicados.
- Delegación de eventos (`change`/`input`/`click`) sobre el `tbody`; sin atributos inline.
- Al elegir producto propone su stock actual como stock final y muestra el chip del movimiento;
  el campo es `required` (0..99999).
- El tipo solo muestra/oculta el motivo (`daño`, `consumo_interno`, `conteo_fisico`).
- Se rehidrata con `old('lineas')` cuando la validación devuelve al formulario.

**Auditoría**

`AjusteInventario` está en la lista de modelos auditables; el observer escribe en
`registros_auditoria` (módulo `ajustes`) con antes/después. `DetalleAjusteInventario` está en
`AuditService::EXCLUIDOS` (se audita la cabecera, no cada línea).

---

## 6. Reglas de negocio implementadas

| # | Regla | Dónde | Estado |
|---|---|---|---|
| R1 | Tipo obligatorio y dentro del catálogo | `reglas()` `in:` | ✅ |
| R2 | ≥ 1 línea y producto existente | `lineas required|array|min:1`, `exists` | ✅ |
| R3 | `cantidad` = stock final obligatorio, entero, 0..99999 | `reglas()` | ✅ |
| R4 | Un producto no puede repetirse en el mismo ajuste | `distinct` + mensaje | ✅ |
| R5 | El stock final nunca es negativo | validación + guarda en el servicio | ✅ |
| R6 | No se ajustan productos inactivos | `procesarLinea()` | ✅ |
| R7 | El delta y el sentido del movimiento los decide el servidor | `procesarLinea()` | ✅ |
| R8 | Correlativo único `AJU-XXXX` | unique en BD + `siguienteCorrelativo()` | ✅ (con carrera, §9) |
| R9 | Todo o nada (transacción) | `DB::transaction` | ✅ |
| R10 | Kardex con fuente, stock antes/después y costo CPP | `KardexService::registrar()` | ✅ |
| R11 | Auditoría de la cabecera | observer + `anotarAccion('crear ajuste')` | ✅ |
| R12 | Motivo obligatorio (daño, conteo, consumo) | solo `consumo_interno` en servidor | ⚠️ parcial |
| R13 | Motivo mínimo 10 caracteres | no hay regla `min:10` | ❌ |
| R14 | Lock ordenado por `producto_id` para evitar deadlocks | `prepararLineas()` ordena | ✅ |
| R15 | La entrada por ajuste positivo actualiza el CPP | no se llama `actualizarPorEntrada()` | ❌ |
| R16 | Una línea sin diferencia no genera movimiento; si todas coinciden, no hay ajuste | `procesarLinea()` + `crear()` | ✅ |

---

## 7. Casos de uso

### CU-1 · Hallazgo de mercadería
Hay 15 shampoos físicos y el sistema dice 10. `tipo=positivo`, stock final `15`.
Resultado: `AJU-0001`, stock `10 → 15`, Kardex **entrada** `ajuste_positivo` (5 unidades)
valorizada a CPP, auditoría `crear ajuste`.

### CU-2 · Conteo físico mensual
El operario cuenta 42 donde el sistema dice 47. `tipo=conteo_fisico`, stock final `42`.
El servidor calcula `delta = −5`, deja `stock = 42`, escribe el Kardex **salida**
`conteo_fisico` (5) y la línea con `stock_antes = 47`, `stock_despues = 42`.
Si el conteo coincide, la línea no genera movimiento; si todas coinciden, el ajuste se rechaza
con “Ninguna línea cambia el stock”.

### CU-3 · Producto vencido, deteriorado o roto (daño)
`tipo=daño`, stock final `5` (quedan 5 utilizables), motivo “Vencimiento lote L-2026-08” o
“Rotura de frasco en el lavado 3”. Resultado: Kardex **salida** `daño` valorizada a CPP.

### CU-4 · Insumo usado en lavados (consumo interno)
Shampoo/cera de `destino=consumo_interno` consumido sin ticket asociado.
`tipo=consumo_interno`, stock final resultante, motivo obligatorio. Resultado: Kardex **salida**
`consumo_interno`, filtrable en el listado de Kardex. Diseño explícito: **no** hay consumo
automático por lavado ni recetas (`docs/feature-consumo-interno-insumos.md`).

### CU-5 · Auditoría de una diferencia
Desde `/ajustes` se filtra por tipo, se abre el documento y se verifica quién, cuándo, por qué,
con qué stock antes/después y qué movimiento de Kardex se generó (enlace “Ver Kardex” hacia el
histórico del producto). El mismo hecho existe en `registros_auditoria`.

---

## 8. Integración con Kardex, productos y reportes

- **Productos**: el ajuste **escribe** `productos.stock` y `productos.inventario` con el stock
  final dentro de la misma transacción; el listado de productos y sus alertas reflejan el
  cambio inmediatamente. `create` vuelve a leer el stock al abrir el formulario.
- **Kardex**: toda línea con diferencia genera exactamente un movimiento. `origen_id` =
  `AJU-XXXX`, por lo que un ajuste es reconstruible desde el Kardex aunque se perdiera el
  documento.
- **Reportes**: `ReporteInventario`/Kardex usan `fuente` para clasificar; las fuentes de ajuste
  son filtrables y valorizables (CPP).
- **Alertas de stock**: el ajuste fija `inventario = stock final`, es decir **reinicia el
  ciclo** de referencia de la alerta del 75 % (`Producto::getEstaEnAlertaAttribute()`).
- **Vía paralela vigente**: `PATCH /productos/{producto}/stock` → `ProductoController::updateStock()`
  suma cantidades con fuente `inventario` (correlativo `INV-XXXX`) y auditoría `ajustar stock`.
  Es un camino *legacy* que **no** pasa por este módulo (solo suma, sin motivo, sin tipos).

---

## 9. Alcance y limitaciones

### 9.1 Lo que el módulo sí resuelve

- Corrección de existencias **explicada y valorizada**, con cinco motivos y captura por
  **stock final** (no requiere calcular diferencias a mano).
- Conteo físico con la misma mecánica que el resto: se declara el stock contado.
- Multilínea (un documento, N productos, N movimientos de Kardex) en una sola transacción.
- Bloqueo por producto en orden ascendente, sin stock negativo, sin productos inactivos.
- Trazabilidad triple: documento + Kardex + auditoría, con usuario y fecha Perú.
- Consumo interno de insumos desacoplado de lavados.

### 9.2 Limitaciones de diseño (por decisión)

| Limitación | Implicación |
|---|---|
| Sin edición, anulación ni borrador | Un error se corrige con un ajuste inverso; el histórico no se toca |
| Sin vínculo a Caja | No hay impacto monetario/egreso; la pérdida solo se valoriza vía Kardex |
| Sin adjuntos ni aprobaciones | No hay evidencia fotográfica ni flujo de autorización |
| Sin consumo automático por lavado | El consumo interno se declara manualmente (no hay recetas) |
| Sin exportación | No hay PDF/Excel del ajuste; solo pantalla |
| Filtro solo por tipo | El comentario menciona fecha, pero no existe filtro por rango de fechas |
| El tipo no restringe el sentido | Un `daño` con stock final mayor al actual produce una **entrada** con fuente `daño` (consecuencia aceptada del modelo de stock final) |

### 9.3 Correcciones aplicadas (13/11/2026)

| Hallazgo previo | Estado |
|---|---|
| H1 · `GET /ajustes/{id}` respondía 500 (FK `ajuste_inventario_id` y `detalles.kardex` inexistente) | ✅ Corregido: FK explícitas, `movimientos()` por `origen_id`, vista sin `flatMap->kardex` y enlace válido a `kardex.porProducto` (antes apuntaba a `kardex.show`, ruta inexistente) |
| H2 · El formulario no enviaba nada (handlers inline fuera del ámbito global + inputs duplicados) | ✅ Corregido: delegación de eventos, un solo `name` por campo, sin inputs ocultos |
| H4 · El signo no se validaba contra el tipo | ✅ Obsoleto: ya no se envía un signo; el sentido lo calcula el servidor |
| H6 · Locks en orden de formulario | ✅ Corregido: líneas ordenadas por `producto_id` |
| H8 · Delta de conteo calculado fuera del lock | ✅ Corregido: el delta se calcula tras `lockForUpdate` |
| H10 · `MovimientoKardex` sin `costo_unitario`/`costo_total` en `$fillable`/`casts` | ✅ Corregido |
| H11 · Sin cobertura automatizada del módulo | ✅ `AjusteInventarioTest` (11 tests) + `tests/js/ajustes/create.test.js` (9) |

### 9.4 Brechas que siguen abiertas

**H3 · Motivo no obligatorio.** `Severidad: media`
`reglas()` declara `'motivo' => ['nullable','string','max:500']`; los mensajes
`motivo.required`/`motivo.min` no existen como reglas y no hay `min:10`. Solo
`consumo_interno` se valida a mano en `store()`. Daño y conteo físico pueden quedar sin motivo.

**H5 · Un ajuste positivo no actualiza el costo promedio.** `Severidad: media`
`CostoPromedioService::actualizarPorEntrada()` no se invoca: el Kardex valoriza la entrada al
CPP *anterior*.

**H7 · Correlativo con carrera.** `Severidad: baja-media`
`siguienteCorrelativo()` hace `max() + 1` sin lock de secuencia ni reintento: dos ajustes
concurrentes pueden calcular el mismo `AJU-XXXX` y el segundo falla por el índice único.
`KardexService::siguienteCorrelativoAjuste()` existe pero **no se usa**.

**H9 · Rutas `edit/update/destroy` registradas sin métodos.** `Severidad: baja`
`/ajustes/{id}/edit` produce `BadMethodCallException` (500). No hay enlaces en la UI.

**H12 · Doble vía para mover stock.** `Severidad: baja`
`PATCH /productos/{id}/stock` suma stock con fuente `inventario`, sin motivo ni tipo.

---

## 10. Cómo verificarlo

```bash
# Tests del módulo
php artisan test --filter="AjusteInventarioTest|ConsumoInternoTest"
npx vitest run tests/js/ajustes/create.test.js

# Suite completa + lint
composer run test
vendor/bin/pint
```

Flujo manual mínimo:

```
1. /ajustes/create → elegir tipo
2. "Agregar línea" → elegir producto (propone el stock actual como stock final)
3. Escribir el stock final (0..99999) y verificar el chip "Salida −N"/"Entrada +N"
4. Guardar → redirige al detalle con líneas, stock antes/después y Kardex generado
5. Verificar en /productos que el stock quedó en el valor declarado
```

---

## 11. Recomendaciones priorizadas

**P1 — reglas de negocio**
1. Endurecer validación: `motivo` `required|string|min:10` para `daño`, `conteo_fisico`
   y `consumo_interno` (regla condicional por tipo).
2. Llamar `CostoPromedioService::actualizarPorEntrada()` en entradas con costo > 0, o dejar
   explícito que el CPP no se recalcula por ajustes.
3. Generar el correlativo con un mecanismo seguro (lock de fila/tabla o secuencia) y unificar
   con `KardexService::siguienteCorrelativoAjuste()`.

**P2 — calidad y producto**
4. Restringir `Route::resource(...)->only(['index','create','store','show'])`.
5. Evaluar filtro por rango de fechas, exportación del ajuste y anulación explícita (documento
   compensatorio generado por el sistema, no edición del original).
6. Revisar la vía `PATCH /productos/{id}/stock`: o se retira en favor de los ajustes, o se
   limita para que no compita con este módulo.
7. Si el modelo “stock final” debe impedir entradas en tipos de pérdida (`daño`,
   `consumo_interno`), añadir una regla explícita; hoy el sentido lo decide solo la diferencia.

---

## 12. Mapa rápido de archivos

```
app/Http/Controllers/AjusteInventarioController.php   index/create/store/show + reglas
app/Services/AjusteInventarioService.php              crear/prepararLineas/procesarLinea/fuenteParaTipo
app/Models/AjusteInventario.php                       TIPOS, relaciones, movimientos()
app/Models/DetalleAjusteInventario.php                líneas (delta firmado, antes/después)
app/Models/MovimientoKardex.php                       movimiento + costo_unitario/costo_total
app/Services/KardexService.php                        registrar() + FUENTES + correlativos
app/Services/CostoPromedioService.php                 CPP (obtenerCpp / actualizarPorEntrada)
routes/web.php:245                                    resource bajo permission:acceso-ajustes
resources/views/ajustes/{index,create,show}.blade.php UI (stock final, detalle y Kardex)
resources/js/ajustes/create.js                        líneas dinámicas (delegación, sin hidden)
database/migrations/2026_09_26_000005…, 000006…       cabecera y detalle
database/migrations/2026_10_04_000005…, 000006…       tipo→string, CHECK de fuentes
database/migrations/2026_11_13_000002…                fusión merma→daño (datos + CHECK)
tests/Feature/AjusteInventarioTest.php                modelo stock final, rollback, show, index
tests/Feature/ConsumoInternoTest.php                  consumo interno + tipo retirado
tests/js/ajustes/create.test.js                       delta, names únicos, escape, estado vacío
.kiro/specs/ajustes-kardex-completo/                  requirements/design/tasks del módulo
docs/feature-consumo-interno-insumos.md               alcance del consumo interno
```

---

## 12. Signo obligatorio por tipo (2026-12-03)

El tipo de ajuste define el sentido permitido; el stock final capturado debe respetarlo:

| Tipo | Sentido | Regla |
|---|---|---|
| `positivo` | Entrada | El stock final debe ser **mayor** al actual |
| `negativo` | Salida | El stock final debe ser **menor** al actual |
| `daño` | Salida | El stock final debe ser **menor** al actual |
| `consumo_interno` | Salida | El stock final debe ser **menor** al actual |
| `conteo_fisico` | Libre | Puede subir o bajar (es un conteo) |

- **Backend:** `AjusteInventario::signoParaTipo()` y
  `AjusteInventarioService::validarSigno()` se ejecutan dentro de la
  transacción, antes de tocar el stock. Un intento inválido revierte todo el
  documento y responde con un mensaje que indica el tipo correcto.
- **Frontend:** `validarSignoLinea()` en `resources/js/ajustes/create.js`
  marca la fila y bloquea el envío con una alerta (SweetAlert2) que sugiere el
  tipo correcto.
- `merma` no existe como tipo: se fusionó con `daño` (migración 2026_11_13).
- Tests: `AjusteInventarioTest` (rechazos y conteo libre) y
  `tests/js/ajustes/create.property.test.js` (4 propiedades × 100–200 corridas).
