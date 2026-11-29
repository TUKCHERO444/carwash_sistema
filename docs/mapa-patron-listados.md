# Por qué Clientes tiene tarjetas y Tipos de vehículo no

**Fecha:** 26/11/2026
**Pregunta:** ¿por qué el patrón de Clientes (tarjetas + tabla + cabecera responsive) no se aplicó a todos los módulos de gestión, como Tipos de vehículo o Métodos de pago?
**Estado:** investigación, decisión y ejecución. Se aplicó la **Opción A** (los seis módulos) el 26/11/2026; el detalle de cierre está en la sección 9.

---

## 1. Respuesta corta

Se aplicó a los listados **operativos** (donde se crea, cobra, despacha o cambia estado) y se dejó como tabla en los listados de **catálogo pequeño o consulta**. La decisión fue deliberada, pero **no es del todo consistente**: hay tres casos donde la ausencia de tarjetas sí es un problema (Servicios, Categorías, Marcas) y uno donde el argumento de "catálogo pequeño" se sostiene (Roles).

La razón principal no fue estética sino de **coste/riesgo y volumen vertical**:

- Una tarjeta ocupa ~150–190 px; una fila de tabla ~56 px. En un catálogo de 10 filas, las tarjetas triplican el largo de la página sin añadir información.
- Categorías y Marcas tienen una razón técnica adicional: su listado se reemplaza por AJAX con filas `<tr>` ya renderizadas; las tarjetas exigen un segundo camino de render en el backend y JS.
- La migración se cerró con los 10 módulos de mayor tráfico y columnas; el resto quedó con tabla compacta y scroll interno (funcional, sin paneo de página).

---

## 2. Qué significa exactamente "el diseño de Clientes"

El patrón completo tiene siete piezas. Un módulo "aplica el diseño" solo si tiene todas:

| # | Pieza | Implementación |
| --- | --- | --- |
| 1 | Cabecera responsive | `flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between` |
| 2 | Padding de página | `p-4 sm:p-6` |
| 3 | Tarjetas en móvil | `<x-lista-movil>` + partial `modulo/partials/card.blade.php` |
| 4 | Tabla oculta en móvil | `max-md:hidden` en el wrapper |
| 5 | Tabla de escritorio intacta | mismas columnas y acciones desde `md` |
| 6 | Acciones táctiles | `min-h-11` (44 px) y `aria-label` |
| 7 | Hooks JS compartidos | tabla y tarjeta se actualizan juntas |

Los módulos migrados cumplen 1–7. Los no migrados cumplen 1, 2, 5 y 6; les faltan 3, 4 y 7.

---

## 3. Mapa de adopción

### 3.1 Patrón completo (14 vistas)

Productos · Compras · Ventas · Clientes · Vehículos · Usuarios · Trabajadores · Proveedores · Lavados (pendientes y confirmados) · Cambio de aceite (pendientes y confirmados) · y las dos vistas de índice no enrutadas (`lavados/index`, `cambio-aceite/index`).

### 3.2 Solo tabla compacta (módulos de gestión y catálogo)

| Módulo | Vista | Filas en BD | Columnas | Acciones | Ratio tabla/contenedor a 390 |
| --- | --- | ---: | ---: | --- | ---: |
| Tipos de vehículo | `tipos-vehiculo/index` | 16 | 4 | Editar, Eliminar | 1,57× |
| Métodos de pago | `metodos-pago/index` | 3 | 4 | Editar, Eliminar | 1,53× |
| Servicios | `servicios/index` | 15 | 6 | Editar, Activar/Inactivar, Eliminar | **2,79×** |
| Roles | `roles/index` | 3 | 3 | Editar, Eliminar | 1,28× |
| Categorías | `categorias/index` | 8 | 4 | Editar, Eliminar (AJAX) | 1,76× |
| Marcas | `marcas/index` | 15 | 5 | Editar, Eliminar (AJAX) | 1,80× |

### 3.3 Solo tabla compacta (consulta / auditoría)

| Módulo | Vista | Columnas | Acciones | Ratio a 390 |
| --- | --- | ---: | --- | ---: |
| Ajustes de inventario | `ajustes/index` | 6 | Ver | sin filas en BD |
| Devoluciones | `devoluciones/index` | 8 | Ver | sin filas en BD |
| Kardex | `kardex/index` | 9 | Ver producto | sin filas en BD |
| Historial de cajas | `caja/historial` | 7 | Ver detalle | 1,86× |
| Auditoría de acciones | `auditoria/acciones/index` | 5 | Ver | 1,67× |
| Reportes (12 vistas) | `reportes/*` | 2–9 | Imprimir/exportar | sin paneo |
| Pronóstico IA | `ia/pronostico` | 5–8 | — | sin paneo |

---

## 4. Justificación caso por caso

### 4.1 Donde la ausencia está bien justificada

**Kardex, historial de cajas, auditoría, reportes y pronóstico IA.**

- Son pantallas de **consulta**, no de decisión: no crean ni modifican registros.
- La lectura es horizontal por naturaleza (fecha, tipo, cantidad, stock antes/después, usuario).
- El volumen es alto y creciente (Kardex y auditoría no dejan de crecer); paginar en tarjetas haría la consulta más lenta de recorrer.
- El patrón correcto es tabla con scroll interno y celdas compactas, que es lo que tienen.

### 4.2 Donde la ausencia es defendible, pero no ideal

**Roles y Métodos de pago.**

- 3 filas y 3–4 columnas: la tabla entra casi completa (1,28–1,53×) y una lista de tarjetas solo alargaría la página.
- Métodos de pago se usa una vez al configurar el negocio; Roles es casi estático.
- Aun así, rompen la consistencia visual del menú: el usuario ve tarjetas en Clientes y tabla en Métodos de pago dentro de la misma sección.

### 4.3 Donde la ausencia NO está bien justificada

**Servicios (2,79×), Categorías (1,76×), Marcas (1,80×) y Tipos de vehículo (1,57×).**

- Servicios es el caso más claro: 952 px de tabla en 341 px de contenedor. Para llegar a "Editar" hay que arrastrar ~600 px en cada fila.
- Categorías y Marcas superan 1,75× y tienen acciones por fila.
- Tipos de vehículo, con 1,57×, obliga a un scroll corto pero constante.
- La única razón real para no migrarlos fue **alcance y tiempo**, no usabilidad.

**Categorías y Marcas tienen además una razón técnica concreta:** su buscador AJAX (`utils/buscador-lista.js`) reemplaza el `<tbody>` con HTML de filas generado por `partials/filas.blade.php`. Para tener tarjetas hay que devolver también el HTML de tarjetas y actualizar ambos contenedores. Es un trabajo acotado (~1–2 h por módulo), no un impedimento de diseño.

### 4.4 Lo que sí es una limitación real del patrón

- **Coste vertical:** 10 tarjetas ≈ 1 700 px frente a 10 filas ≈ 600 px. En catálogos pequeños la tabla es más eficiente para "ver todo de un vistazo".
- **Duplicación de markup:** cada tarjeta replica acciones de la tabla. Se mitiga con componentes y con hooks compartidos, pero sigue existiendo.
- **Mantenimiento:** toda acción nueva debe añadirse en dos lugares (tabla y tarjeta). Ya ocurrió con `data-requiere-caja` y con los badges de stock/estado.

---

## 5. Otras inconsistencias detectadas durante la revisión

1. **Cabecera de Historial de Cajas** sigue con `flex items-center justify-between` (sin columna en móvil). Es la única cabecera de listado que quedó sin adaptar.
2. **Vistas de índice no enrutadas:** `lavados/index` y `cambio-aceite/index` tienen tarjetas, pero el índice real renderiza `pendientes`. Es deuda de código, no un problema visual.
3. **Criterio no escrito:** la guía explica el patrón de tarjetas, pero no dice **cuándo** usarlo. Sin una regla, el próximo módulo repetirá la ambigüedad.
4. **Dos lenguajes en el mismo menú:** "Gestión Administrativa" mezcla Clientes con tarjetas y Tipos/Métodos/Servicios con tabla. Es lo que motiva la pregunta.

---

## 6. Regla propuesta para la guía

Para que la decisión no dependa de quién implemente:

> **Tarjetas en móvil cuando el listado sea una pantalla de gestión** (crear, editar, activar, eliminar) **o cuando la tabla supere 1,5× el ancho del contenedor a 390 px**.  
> **Tabla compacta con scroll interno cuando el listado sea de consulta/auditoría** (sin acciones de escritura) **y la lectura sea horizontal** (kardex, historial, reportes).

Aplicando la regla:

| Módulo | Regla | Resultado |
| --- | --- | --- |
| Servicios | Gestión + 2,79× | Tarjetas |
| Categorías | Gestión + 1,76× | Tarjetas |
| Marcas | Gestión + 1,80× | Tarjetas |
| Tipos de vehículo | Gestión + 1,57× | Tarjetas |
| Métodos de pago | Gestión + 1,53× | Tarjetas (aunque sean 3 filas) |
| Roles | Gestión, 1,28× y 3 filas | Tarjetas por consistencia, o tabla con excepción documentada |
| Ajustes / Devoluciones | Consulta | Tabla |
| Kardex / Historial / Auditoría / Reportes | Consulta | Tabla |

---

## 7. Opciones para decidir

### Opción A — Consistencia total de gestión (recomendada)

- Migrar **Tipos de vehículo, Métodos de pago, Servicios, Roles, Categorías y Marcas**.
- Categorías y Marcas incluyen adaptar el buscador AJAX para devolver tarjetas.
- **Esfuerzo:** 6–8 h.
- **Resultado:** todo listado con acciones de escritura se ve igual; las tablas quedan solo para consulta.
- **Riesgo:** bajo; los componentes y hooks ya existen.

### Opción B — Solo catálogos de "Gestión Administrativa"

- Migrar **Tipos de vehículo, Métodos de pago y Servicios**. Roles, Categorías y Marcas quedan como excepción documentada.
- **Esfuerzo:** 2–3 h.
- **Resultado:** el menú donde el usuario lo notó queda consistente; Categorías/Marcas siguen bajo Productos como tablas por su buscador AJAX.
- **Riesgo:** bajo.

### Opción C — Mantener y documentar

- No migrar nada; escribir la regla y las excepciones en la guía.
- **Esfuerzo:** 30 min.
- **Resultado:** se acepta que "gestión" tenga dos lenguajes; el caso Servicios (2,79×) sigue siendo incómodo en móvil.

---

## 8. Recomendación

**Opción A**, o **B + Roles** si se quiere acotar. La razón es de producto, no de estética: el usuario no debería aprender dos formas de listar lo mismo según el módulo. El coste es bajo porque `x-lista-movil`, `x-tarjeta-fila` y los hooks compartidos ya están hechos; el único trabajo extra real es el buscador de Categorías/Marcas.

Antes de implementar conviene fijar dos decisiones:

1. ¿Roles lleva tarjetas o se documenta como excepción por volumen (3 filas)?
2. ¿Categorías y Marcas entran en esta iteración (implica tocar el endpoint `buscar`) o se dejan para después?

---

## 9. Ejecución (26/11/2026)

Se aplicó la **Opción A**. Los seis módulos tienen ahora el patrón completo (cabecera responsive, tarjetas, tabla oculta en móvil y acciones de 44 px):

| Módulo | Tarjetas | Tabla oculta | AJAX sincronizado |
| --- | :---: | :---: | :---: |
| Tipos de vehículo | sí | sí | — |
| Métodos de pago | sí | sí | — |
| Servicios | sí | sí | — |
| Roles | sí | sí | — |
| Categorías | sí | sí | sí (`html_tarjetas`) |
| Marcas | sí | sí | sí (`html_tarjetas`) |

Verificación a 390 px: los seis muestran tarjetas, ocultan la tabla y no producen paneo de página. En Categorías y Marcas el buscador actualiza filas y tarjetas, oculta ambas cuando no hay resultados y las restaura al vaciar el campo.

Con esto, la regla queda operativa: **todo listado con acciones de escritura usa tarjetas en móvil**; las tablas quedan reservadas a consulta/auditoría (kardex, historial, auditoría, reportes, ajustes y devoluciones).

---

## Anexo

- Inventario técnico completo de las 76 vistas con tabla: `docs/mapa-listados-datos.md`.
- Patrón de tarjetas: `resources/views/components/lista-movil.blade.php`, `components/tarjeta-fila.blade.php`.
- Guía del patrón: `.kiro/reajuste-listados.md` y `docs/guia-estilo-ui-ux.md §6.3`.
