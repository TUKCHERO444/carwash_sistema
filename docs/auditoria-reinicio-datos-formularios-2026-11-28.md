# Auditoría de preservación de datos en formularios (creación y edición)

> **Fecha:** 28/11/2026
> **Estado:** documento de análisis con **actualización de implementación**.
> **Alcance aplicado:** solo la regresión de **Compras (crear/editar)**. El resto de
> hallazgos sigue pendiente de autorización.
> **Objetivo:** verificar, módulo por módulo, que un formulario de creación/edición no
> pierda lo ingresado cuando el servidor rechaza el envío por validación (o por una
> regla de negocio), y detectar regresiones respecto del patrón ya documentado.

> **Actualización 28/11/2026 (post-auditoría).**
> **Corregidas:** regresión de Compras (`resources/js/compras/detalle.js`), edición de
> Lavados y Cambio de aceite (rehidratación desde `old()` en los controladores),
> Equipo del sitio web (`old()` + `form_key` para discriminar formularios) y Carrito
> (preserva la cantidad enviada con `item_id`).
> **No modificado por diseño:** Ajustes del sitio web, cuya sanitización silenciosa es
> comportamiento intencional y está cubierta por tests existentes (ver §5.7).
> Las filas 1-6 de la tabla siguiente quedan **corregidas**; las filas 7-8 son
> riesgos/comportamientos a decidir.



---

## 1. Resumen ejecutivo

Se revisaron **todos** los formularios de creación/edición (incluidos modales y
formularios dinámicos) contra el patrón `old()` + rehidratación de filas + `withInput()`.

**Resultado:** el patrón general sigue vigente en la mayoría de módulos, pero hay
**5 formularios que lo rompen** y **3 casos menores/atípicos**.

| # | Módulo | Pantalla | Estado | Qué se pierde |
|---|---|---|---|---|
| 1 | **Compras (crear)** | `compras/create` | ✅ **Corregido 28/11** | (era regresión: líneas y totales se perdían) |
| 2 | **Compras (editar)** | `compras/edit` | ✅ **Corregido 28/11** | (era regresión: líneas editadas volvían a BD) |
| 3 | **Lavados (editar)** | `lavados/edit` | ✅ **Corregido 28/11** | (era: servicios y cantidades volvían a BD) |
| 4 | **Cambio de aceite (editar)** | `cambio-aceite/edit` | ✅ **Corregido 28/11** | (era: productos y cantidades volvían a BD) |
| 5 | **Equipo de la web** | `sitio-web/equipo` | ✅ **Corregido 28/11** | (era: alta y edición perdían todo) |
| 6 | Carrito público | `cuenta/carrito` | ✅ **Corregido 28/11** | (era: la cantidad enviada revertía a la guardada) |
| 7 | Ajustes del sitio web | `sitio-web/ajustes-*` | ⚠️ Riesgo distinto | Datos inválidos se descartan en silencio y se guarda como "éxito" |
| 8 | Compras — buscador de proveedor | `compras/create|edit` | ⚠️ Borde | El texto tecleado se pierde si no se seleccionó de la lista |

> **Dato clave:** Compras **sí cumplía** el patrón y aparece como módulo correcto en la
> auditoría anterior (`docs/analisis-reinicio-datos-formularios.md:154`). La regresión
> la introdujo el refactor **no confirmado** de `resources/js/compras/*` (ver §6).

---

## 2. Patrón canónico: qué debe cumplir un formulario

El sistema usa el flujo estándar de Laravel:

1. El usuario envía el formulario.
2. El controlador valida con `$request->validate(...)` (o lanza `ValidationException`).
3. Laravel redirige atrás con `$errors` y el input anterior en sesión (`old()`).
4. La vista repuebla **todos** los campos con `old(...)`.
5. En formularios dinámicos, el JS reconstruye las filas desde `old(...)`.
6. Si el controlador redirige manualmente (`back()`), debe agregar `withInput()`.

### 2.1 Checklist aplicable a cada formulario

| # | Punto a verificar |
|---|---|
| 1 | Campos de texto/número/fecha: `value="{{ old('campo', $modelo->campo ?? '') }}"` |
| 2 | `textarea`: contenido `{{ old('campo', ...) }}` |
| 3 | `select`: `@selected(old('campo', $modelo->campo) == $opcion)` (o `selected`) |
| 4 | Checkbox/radio: `@checked(old('campo', $modelo->campo))` |
| 5 | Filas dinámicas: la vista expone `old('filas')` al JS (`window.oldX = @json(old('x', []))`) o imprime hidden inputs, y el JS **arranca desde ese dato** antes del primer render |
| 6 | Totales derivados: se recalculan **después** de rehidratar, nunca antes |
| 7 | `back()->withErrors(...)` y `back()->with('error', ...)`: incluir `withInput()` |
| 8 | Modales: reabrirse si el error corresponde a su formulario (`:open="session()->hasOldInput('campo')"`) |
| 9 | En `edit`, el fallback de `old()` debe ser el valor del modelo (no vacío) |

### 2.2 Excepciones legítimas (no son bugs)

- **Contraseñas** (`users`, `cuenta/registro`, `cuenta/nueva-clave`): no se repueblan por seguridad.
- **`type="file"`**: el navegador no permite repoblar archivos.
- **Formularios AJAX** que no recargan la página (`sitio-web/editor`, `sitio-web/vitrina`, `stock-modal`, `asistencia`): no aplica `old()`; el estado se conserva en el DOM y los errores se muestran inline.
- **Formularios `GET`** de filtros/reportes: el estado vive en la URL.

---

## 3. Documentación e historial del patrón

Existe documentación previa que define esta regla:

| Documento | Contenido relevante |
|---|---|
| `docs/analisis-reinicio-datos-formularios.md` | Auditoría anterior completa. Define las causas **A** (vista sin `old()`), **B** (filas no rehidratadas) y **C** (`back()` sin `withInput()`). En su §4 declaraba **Compras como módulo correcto**. |
| `docs/patron-validacion-formularios.md` §6 | Patrón de errores server-side en la vista: `old()` + `@error` + clases de error. |
| `.kiro/specs/clientes-crud/requirements.md:52,67` | Requisito explícito: al fallar la validación se repueblan los campos con `old()`. |
| `.kiro/specs/vehiculos-crud/requirements.md:50,64`, `servicios-crud`, `proveedor-crud:48`, `producto-crud`, `trabajadores-crud` | Mismo requisito replicado en cada spec. |
| `.kiro/specs/js-modularization/design.md` y `tasks.md` | Patrón de inicialización de datos: `window.<datos> = @json(...)` antes de `@vite`; el JS debe leerlos con fallback seguro. |
| `.kiro/specs/verificacion-placa-tickets/design.md:104-118` | Caso fino: no borrar `old()` al inicializar el buscador de placa. |

**Conclusión documental:** la regla está formalizada. No es una convención implícita:
está en specs, en la guía de validación y en una auditoría previa. Por tanto, las
desviaciones de §5 son regresiones o deuda, no decisiones de diseño.

---

## 4. Mapa completo módulo por módulo

Leyenda: ✅ cumple · ⚠️ cumple con matiz · ❌ rompe el patrón · — no aplica.

### 4.1 CRUD administrativos simples

| Módulo | Crear | Editar | Evidencia / observación |
|---|:---:|:---:|---|
| Clientes | ✅ | ✅ | `old()` en DNI, nombres, apellidos, teléfono (`create` y `edit`). |
| Proveedores | ✅ | ✅ | `old()` en RUC, razón social, dirección, estado tributario, condición y estado. |
| Trabajadores | ✅ | ✅ | `old()` en DNI, nombres, apellidos, `pago_diario`, `estado` y `trabajadores_ids` en lavados. |
| Vehículos | ✅ | ✅ | `old()` en placa, DNI/nombre/teléfono del cliente, marca, modelo, serie, color, motor, VIN. |
| Productos | ✅ | ✅ | `old()` en todos los campos; `precio_venta` respeta `old('destino')` para consumo interno. Imagen no repobla (esperado). |
| Servicios | ✅ | ✅ | `old()` en nombre, descripción, precio, `por_unidad`, orden, ícono, activo. Imagen no repobla. |
| Categorías | ✅ | ✅ | `old()` en nombre y descripción. |
| Marcas | ✅ | ✅ | `old()` en nombre y descripción. Foto no repobla. |
| Tipos de vehículo | ✅ | ✅ | `old()` en nombre, descripción y precio. |
| Métodos de pago | ✅ | ✅ | `old()` en nombre, código, orden, `activo`, `es_efectivo`. |
| Usuarios | ✅ | ✅ | `old()` en nombre, correo y rol. Contraseñas excluidas por diseño. |
| Roles | ✅ | ✅ | `old()` en nombre y `permissions[]`. |

### 4.2 Módulos operativos

| Módulo | Pantalla | Estado | Evidencia / observación |
|---|---|:---:|---|
| Ventas | `ventas/create` | ✅ | `old('productos')`, `old('total')`, toggles y porcentaje restaurados; JS arranca desde `window.oldProductos` y `window.oldTotal`. |
| Devoluciones / cambios | `ventas/devoluciones/create` | ✅ | Cantidades con `old("lineas.$i.cantidad")`; `tipo` restaura el bloque de cambio; `$sustituto` se recalcula desde `old('producto_nuevo_id')` en el controlador; `withInput()` en todos los retornos. |
| Compras | `compras/create` | ✅ | Corregido 28/11: `detalle.js` prioriza `old('detalle')` sobre los hidden inputs. |
| Compras | `compras/edit` | ✅ | Corregido 28/11: `old('detalle')` gana sobre las líneas de BD. |
| Lavados | `lavados/create` | ✅ | `window.oldServicios` + JS reconstruye filas; cabecera con `old()`. |
| Lavados | `lavados/edit` | ✅ | Corregido 28/11: el controlador rehidrata `serviciosExistentes` desde `old('servicios')`. |
| Lavados | `lavados/confirmar` | ✅ | Cabecera, pago y totales con `old()`; ítems de servicio son de solo lectura. |
| Cambio de aceite | `cambio-aceite/create` | ✅ | `window.oldProductos` + JS reconstruye filas; cliente/fecha/trabajadores con `old()`. |
| Cambio de aceite | `cambio-aceite/edit` | ✅ | Corregido 28/11: el controlador rehidrata `productosExistentes` desde `old('productos')`. |
| Cambio de aceite | `cambio-aceite/confirmar` | ✅ | Cabecera, pago y totales con `old()`; ítems de producto son de solo lectura. |
| Ajustes de inventario | `ajustes/create` | ✅ | `window.ajusteLineas = old('lineas')`; `motivo` y `observaciones` con `old()`; `tipo` visible. |
| Caja — abrir | `caja/panel` (modal) | ✅ | `old('monto_inicial')` y modal con `:open="session()->hasOldInput('monto_inicial')"`. |
| Caja — cerrar | `caja/panel` (modal) | ✅ | `old()` en `efectivo_contado` y `observacion_arqueo`; `withInput()` en el controlador. |
| Caja — egreso manual | `caja/partials/modal-egreso` | ✅ | `old()` en todos los campos; el modal se reabre con `hasOldInput`; controlador con `withInput()`. |
| Actualización rápida de stock | `productos/index` (modal) | — | AJAX sin recarga; el modal permanece abierto y conserva el valor ante error. |

### 4.3 Sitio web (panel)

| Pantalla | Estado | Observación |
|---|:---:|---|
| Editor de páginas (`sitio-web/editor`) | — | Autoguardado AJAX (`sitio-web.borrador` devuelve JSON). No hay recarga ni pérdida de lo escrito; los errores se muestran inline. |
| Vitrina (`sitio-web/vitrina`) | — | PATCH AJAX por campo; no recarga. |
| Equipo (`sitio-web/equipo`) | ✅ | Corregido 28/11: `old()` en alta y edición, `form_key` para discriminar formularios y `<details open>` al fallar. |
| Identidad / contacto / horario | ⚠️ | No usa `old()` porque el controlador **no valida**: sanitiza y guarda como borrador. El riesgo es distinto (ver §5.7). |
| Navegación / pie / SEO | ⚠️ | Igual que el anterior; enlaces inválidos se descartan en silencio. |

### 4.4 Área pública / clientes

| Pantalla | Estado | Observación |
|---|:---:|---|
| `cuenta/registro`, `cuenta/login`, `cuenta/recuperacion`, `cuenta/verificacion` | ✅ | `old()` en los campos visibles; contraseñas por diseño. |
| `cuenta/nueva-clave` | — | Solo contraseñas (por diseño). |
| `cuenta/carrito` | ✅ | Corregido 28/11: la cantidad enviada se conserva con `old('item_id')` + `old('cantidad')`. |
| `publica/cotiza` | ✅ | `old()` en nombre, celular y mensaje; `withInput()` en errores manuales. |
| `auth/login` (operadores) | ✅ | `old('email')`; contraseña por diseño. |

### 4.5 Módulos sin formulario de creación/edición

- `dashboard`, `kardex`, `reportes`, `auditoria`, `ia/pronostico`: formularios `GET` o acciones sin captura persistente.
- `asistencia`: operación AJAX full-sync.
- `sitio-web/historial`: solo lectura.
- `compras/show`, `ventas/show`, `lavados/show`, `cambio-aceite/show`: acciones de estado (recibir/anular/eliminar), sin captura de datos.

---

## 5. Hallazgos detallados

### 5.1 ✅ Compras — creación (`compras/create`) — corregido

> **Estado:** corregido el 28/11/2026. `detalle.js` ahora resuelve el detalle inicial
> con prioridad `opciones.detalle` → `old('detalle')` → hidden inputs (`resolverDetallePrevio`).
> Se conserva el diagnóstico original como referencia.

**Síntoma.** Si falla cualquier validación (por ejemplo, una cantidad en 0 o un costo
inválido), el formulario vuelve con proveedor, fecha y documento restaurados, pero
**la tabla de detalle queda vacía y los totales en `0.00`**.

**Causa raíz (causa B: filas no rehidratadas).**

- La vista sí expone el dato: `resources/views/compras/create.blade.php:291`
  ```blade
  window.oldDetalle = @json(old('detalle', []));
  ```
- Pero el punto de entrada llama al inicializador **sin argumentos**:
  `resources/js/compras/create.js:19-24`
  ```js
  initDetalleCompra();
  ```
- Y `initDetalleCompra` solo consulta `opciones.detalle` o los hidden inputs del DOM:
  `resources/js/compras/detalle.js:244-246`
  ```js
  const detallePrevio = Array.isArray(opciones.detalle) && opciones.detalle.length
      ? opciones.detalle
      : leerHiddens();
  ```
  En `create` no hay hidden inputs `detalle[...]`, así que `leerHiddens()` devuelve `[]`.

**Evidencia de regresión.** La versión anterior (en `HEAD`) del archivo
`resources/js/compras/create.js` sí leía el dato:
`const oldDetalle = window.oldDetalle || [];`. El refactor hacia `detalle.js`
(dejó de consumirlo) está **sin confirmar** en git (`git status` muestra
`?? detalle.js` y `M create.js`).

**Impacto.** Alto: obliga a volver a cargar todas las líneas de una compra, que es
justamente el caso de uso más laborioso del módulo.

**Corrección sugerida (no aplicada).** Mínima y de bajo riesgo:
pasar el dato desde los entrypoints y/o hacer que `detalle.js` lo lea como fallback:

```js
initDetalleCompra({ detalle: window.oldDetalle });
```

o, dentro de `initDetalleCompra`:

```js
const detallePrevio = (Array.isArray(opciones.detalle) && opciones.detalle.length)
    ? opciones.detalle
    : (Array.isArray(window.oldDetalle) && window.oldDetalle.length
        ? window.oldDetalle
        : leerHiddens());
```

---

### 5.2 ✅ Compras — edición (`compras/edit`) — corregido

> **Estado:** corregido el 28/11/2026 con el mismo cambio de §5.1.
> Se conserva el diagnóstico original como referencia.

**Síntoma.** Al fallar la validación de una edición, las líneas vuelven a las
**guardadas en BD**, no a las que el usuario acababa de modificar. Si había agregado
productos nuevos o cambiado cantidades/costos, todo eso se pierde. Si había eliminado
todas las líneas, reaparecen las originales.

**Causa.**

- La vista expone `window.oldDetalle` (`resources/views/compras/edit.blade.php:305`).
- Pero el formulario también imprime hidden inputs con los detalles de BD
  (`compras/edit.blade.php:286-296`, clase `compra-hidden`).
- `initDetalleCompra()` no recibe `detalle`; `leerHiddens()` (`detalle.js:280-290`)
  lee esos hidden de BD. Resultado: gana la BD, no el `old()`.

**Corrección sugerida.** La misma de §5.1. `opciones.detalle` ya tiene prioridad sobre
los hidden, por lo que pasar `window.oldDetalle` restaura la edición sin romper el caso
normal (sin error, `oldDetalle` está vacío y se usan los hidden de BD).

---

### 5.3 ✅ Lavados — edición (`lavados/edit`) — corregido

> **Estado:** corregido el 28/11/2026. `LavadoController@edit` usa
> `serviciosParaEdicion()`: si hay `old input`, reconstruye la tabla desde
> `old('servicios')` (incluida una tabla vacía); si no, usa la BD.

**Síntoma.** Al fallar la validación del `update`, la cabecera (placa, cliente, fecha,
trabajadores) se conserva, pero la tabla de servicios vuelve a la de BD: desaparecen
los servicios agregados y las cantidades editadas.

**Causa.**

- La vista entrega al JS **solo** los servicios de BD:
  `resources/views/lavados/edit.blade.php:410`
  ```blade
  window.serviciosExistentes = @json($serviciosExistentes);
  ```
- El controlador los construye desde la relación:
  `app/Http/Controllers/LavadoController.php:438-444`.
- El JS arranca desde ese arreglo:
  `resources/js/lavados/edit.js:22-33`.
- No existe `window.oldServicios` en `edit` (sí existe en `create`:
  `lavados/create.blade.php:354` y `resources/js/lavados/create.js:76-89`).

**Corrección sugerida.** En `LavadoController@edit`, preferir `old('servicios', ...)`
mapeándolos al mismo shape que espera la vista (`id`, `nombre`, `precio`, `cantidad`,
`por_unidad`), o exponer `window.oldServicios` y adaptar `edit.js` para reconstruir.
Hay que mapear `servicio_id → id` y completar nombre/precio desde el catálogo.

---

### 5.4 ✅ Cambio de aceite — edición (`cambio-aceite/edit`) — corregido

> **Estado:** corregido el 28/11/2026. `CambioAceiteController@edit` usa
> `productosParaEdicion()` con la misma prioridad `old('productos')` → BD.

**Síntoma.** Igual que lavados: al fallar el `update`, la cabecera se conserva pero
los productos editados vuelven a la BD.

**Causa.**

- `resources/views/cambio-aceite/edit.blade.php:391` expone solo
  `window.productosExistentes = @json($productosExistentes)`.
- `app/Http/Controllers/CambioAceiteController.php:303-309` los construye desde BD.
- `resources/js/cambio-aceite/edit.js:22-34` arranca desde ese arreglo.
- No hay `window.oldProductos` en `edit` (sí en `create`:
  `cambio-aceite/create.blade.php:334` y `resources/js/cambio-aceite/create.js:101-118`).

**Corrección sugerida.** Análoga a §5.3, mapeando `producto_id → id`, `precio` y
`total` desde `old('productos')`.

---

### 5.5 ✅ Sitio web — Equipo (`sitio-web/equipo`) — corregido

> **Estado:** corregido el 28/11/2026. Se agregó `old()` a los campos del alta y de
> la edición, un hidden `form_key` por formulario para no mezclar valores entre
> personas, `<details open>` cuando falla la edición y el listado de errores dentro
> del formulario correspondiente.

**Síntoma.**

- En el **alta**, si falta el rol (obligatorio) o el nombre, el formulario vuelve
  completamente vacío: se pierden nombre, rol, descripción, ícono y visibilidad.
- En la **edición inline** de una persona, si la validación falla, los campos vuelven
  a los valores de BD y además el bloque `<details>` se cierra, por lo que el usuario
  ni siquiera ve el formulario que estaba editando.

**Causa.**

- El controlador valida y Laravel redirige con `old()` + `$errors`:
  `app/Http/Controllers/Sitio/SitioWebEquipoController.php:42-57`, validación en `validar()` (`:85-98`).
- La vista **no usa `old()` en ningún campo**:
  - Edición: `resources/views/sitio-web/equipo.blade.php:65-83` usa `$persona->nombre`, `$persona->rol`, `$persona->detalle`, `$persona->icono`, `$persona->visible`.
  - Alta: `sitio-web/equipo.blade.php:108-168` usa campos vacíos.
- `@error` por campo tampoco está implementado (solo se muestra `$errors->first()` arriba).

**Cuidado al corregir.** Hay varios formularios de edición en la misma página; un
`old('nombre')` genérico poblaría **todos** los formularios de personas con el valor
del que falló. Se necesita un discriminador (por ejemplo un hidden `form_key` con el
id de la persona y `@if(old('form_key') === 'equipo-'.$persona->id)`), además de
reabrir el `<details>` con `@if(old('form_key') === ...) open @endif`.

---

### 5.6 ✅ Carrito público — cantidad (`cuenta/carrito`) — corregido

> **Estado:** corregido el 28/11/2026. Cada formulario envía un hidden `item_id`;
> la vista usa `old('item_id')` para decidir si restaura `old('cantidad')`.

**Síntoma.** Si se envía una cantidad inválida (por encima del stock), el controlador
responde con error de validación y el input vuelve a la cantidad **anterior** guardada,
no a la que el usuario escribió.

**Causa.**

- El controlador valida: `app/Http/Controllers/Cuenta/CarritoController.php:75-77`
  (Laravel conserva el input automáticamente).
- La vista usa `$item->cantidad` en lugar de `old()`:
  `resources/views/cuenta/carrito/index.blade.php:49`.

**Cuidado al corregir.** Es una tabla con un `name="cantidad"` repetido por ítem; para
`old()` fiable habría que indexar por ítem (`cantidad[<id>]`) o enviar un hidden con el
id del formulario que falló. Impacto bajo.

---

### 5.7 ⚠️ Ajustes del sitio web — sanitización silenciosa (sin cambios por diseño)

> **Estado:** no modificado el 28/11/2026. El controlador no valida a propósito:
> limpia/descarta valores y guarda el borrador. Cambiar esto a validación con errores
> rompería el test existente `test_un_destino_invalido_se_descarta_al_guardar`, que
> documenta la regla de negocio actual. Queda como decisión de producto.

**No es el mismo bug**, pero afecta la expectativa de "no perder datos":

- `SitioWebAjustesController@guardar` (`app/Http/Controllers/Sitio/SitioWebAjustesController.php:58-81`)
  **no llama a `validate()`**: limpia/sanitiza y guarda el borrador.
- `limpiar()` (`:98-139`) descarta o vacía valores inválidos:
  - correo inválido → `''` (`:114`);
  - URL inválida → `null` (`SanitizadorContenido::url`);
  - enlaces con destino inválido → se omiten (`:214-224`).
- La vista re-renderiza desde `$ajustes` guardado y muestra "Cambios guardados como borrador".

**Efecto.** El usuario puede ver cómo un dato que escribió "desaparece" tras guardar,
sin mensaje de error. Las vistas (`sitio-web/ajustes-identidad.blade.php:38-165`,
`sitio-web/ajustes-navegacion.blade.php:33-165`) no usan `old()` porque no hay flujo de
error de validación.

**Recomendación.** Decidir el comportamiento esperado: (a) validar y devolver errores
con `old()`, o (b) mantener sanitización silenciosa pero avisar qué campos se
descartaron. No es prioritario frente a §5.1-§5.5.

---

### 5.8 ⚠️ Compras — proveedor tecleado sin seleccionar

**Síntoma.** Si el usuario escribe el nombre de un proveedor pero no selecciona una
opción del autocompletado, `proveedor_id` queda vacío; la validación falla y, al
volver, el texto de búsqueda aparece vacío.

**Causa.** El input visible (`resources/views/compras/create.blade.php:48-56` y
`edit.blade.php:49-57`) tiene `name="buscar-proveedor"`, pero su `value` se calcula
desde `old('proveedor_id')`; no se usa `old('buscar-proveedor')`.

**Corrección sugerida.** Fallback:
`old('buscar-proveedor', $textoProveedorSeleccionado)` cuando no hay `proveedor_id`.

---

## 6. Regresiones respecto de la auditoría anterior

| Punto | Auditoría previa (`analisis-reinicio-datos-formularios.md`) | Estado actual |
|---|---|---|
| Ventas `create` | ❌ filas no rehidratadas | ✅ corregido (`window.oldProductos`, `window.oldTotal`) |
| Ajustes `create` | ❌ motivo y líneas | ✅ corregido (`window.ajusteLineas`, `old('motivo')`) |
| Caja abrir/egreso | ❌ sin `old()`, modal cerrado | ✅ corregido (`old()` + `:open` + `withInput()`) |
| Devoluciones | ⚠️ cantidades y sustituto | ✅ corregido |
| Lavados `create` | ❌ servicios | ✅ corregido (`window.oldServicios`) |
| Cambio de aceite `create` | ❌ productos | ✅ corregido (`window.oldProductos`) |
| **Compras `create`/`edit`** | ✅ declarado correcto | ✅ **regresión corregida el 28/11** (se volvió a consumir `old('detalle')`) |
| Contenido web | ❌ sin `old()` | El módulo fue reemplazado por `sitio-web`; el patrón se aplicó en `sitio-web/equipo` el 28/11 |
| Lavados `edit` / Cambio `edit` | No analizados | ✅ **corregidos el 28/11**: sus `edit` ya rehidratan desde `old()` como sus `create` |

**Conclusión.** El patrón no se "rompió en todo el sistema": se mantiene en la mayoría
de módulos. Las regresiones detectadas y su estado son:

1. **Compras** (refactor de `detalle.js` sin consumir `window.oldDetalle`) — ✅ corregida.
2. **Ediciones de lavados y cambio de aceite** (nunca se extendió la rehidratación del `create` al `edit`) — ✅ corregidas.
3. **Equipo del sitio web** (módulo nuevo que valida pero no repuebla) — ✅ corregido.

---

## 7. Recomendaciones priorizadas (estado de implementación)

### P0 — Pérdida total de líneas/filas

1. **Compras `create` y `edit`**: ✅ **hecho el 28/11/2026**. `detalle.js` ahora usa
   `resolverDetallePrevio( opciones.detalle, window.oldDetalle, leerHiddens() )`;
   pruebas en `tests/js/compras/detalle.test.js` y `tests/Feature/CompraTest.php`.
2. **Lavados `edit`**: ✅ **hecho el 28/11/2026**. `LavadoController@edit` rehidrata
   desde `old('servicios')`; prueba en `tests/Feature/Lavado/ServicioCantidadTest.php`.
3. **Cambio de aceite `edit`**: ✅ **hecho el 28/11/2026**. `CambioAceiteController@edit`
   rehidrata desde `old('productos')`; prueba en `tests/Feature/CambioAceite/EdicionOldInputTest.php`.

### P1 — Pérdida de un formulario completo

4. **Sitio web `equipo`**: ✅ **hecho el 28/11/2026**. `old()` en alta y edición,
   `form_key` para discriminar formularios, reapertura del `<details>` y errores
   dentro del formulario; pruebas en `tests/Feature/SitioWeb/SitioWebTest.php`.

### P2 — Deuda menor

5. **Carrito**: ✅ **hecho el 28/11/2026**. Hidden `item_id` + `old('item_id')` para
   restaurar la cantidad enviada; prueba en `tests/Feature/Cuenta/CarritoTest.php`.
6. **Compras proveedor**: pendiente. Usar `old('buscar-proveedor')` como fallback.
7. **Ajustes del sitio web**: pendiente de decisión de producto entre validación con
   errores (`old()`) o aviso explícito de campos descartados. No se tocó para no
   romper la regla de sanitización silenciosa ya cubierta por tests.

### Regla para nuevos formularios

Agregar al checklist de `docs/patron-validacion-formularios.md` §8 un punto explícito:

> 6.b La vista debe repoblar con `old()` (y el JS rehidratar filas dinámicas desde
> `old()` o `window.oldX`) **antes** del primer render; en `edit`, el fallback es el
> modelo. Si el controlador hace `back()`, debe usar `withInput()`.

---

## 8. Pruebas de regresión propuestas (no implementadas)

No existen hoy pruebas que cubran este patrón: una búsqueda de
`assertSessionHasOldInput`, `withInput` o `old(` en `tests/` no devuelve casos de
formularios.

Propuesta mínima, un test por módulo crítico:

| Test | Estado |
|---|---|
| `ComprasOldInputTest` | ✅ Implementado en `tests/Feature/CompraTest.php` |
| `LavadoEditOldInputTest` | ✅ Implementado en `tests/Feature/Lavado/ServicioCantidadTest.php` |
| `CambioAceiteEditOldInputTest` | ✅ Implementado en `tests/Feature/CambioAceite/EdicionOldInputTest.php` |
| `SitioWebEquipoOldInputTest` | ✅ Implementado en `tests/Feature/SitioWeb/SitioWebTest.php` |
| `CarritoOldInputTest` | ✅ Implementado en `tests/Feature/Cuenta/CarritoTest.php` |
| JS `compras/detalle` | ✅ Implementado en `tests/js/compras/detalle.test.js` |
| `VentasCreateOldInputTest` (protección) | Pendiente (código ya correcto) |

---

## 9. Anexo — archivos clave revisados

- **Vistas**: `resources/views/{compras,ventas,lavados,cambio-aceite,ajustes,caja,clientes,vehiculos,productos,servicios,categorias,marcas,proveedores,trabajadores,tipos-vehiculo,metodos-pago,users,roles,cuenta,publica,sitio-web}/**/*.blade.php`
- **JS**: `resources/js/{compras,ventas,lavados,cambio-aceite,ajustes,devoluciones,sitio-web,productos}/**/*.js`
- **Controladores**: `app/Http/Controllers/**/*.php`
- **Documentación**: `docs/analisis-reinicio-datos-formularios.md`, `docs/patron-validacion-formularios.md`, `.kiro/specs/*/{requirements,design,tasks}.md`

---

**Fin del documento.** Se corrigieron Compras (crear/editar), Lavados edición,
Cambio de aceite edición, Equipo del sitio web y Carrito, con pruebas de regresión.
Quedan pendientes por decisión/no aplicados: el fallback de texto del proveedor en
Compras y la política de sanitización de los ajustes del sitio web.
