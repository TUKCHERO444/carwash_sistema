# Manual de Usuario — Plan y estructura propuesta

**Sistema:** Carwash / Lubricentro — panel administrativo + sitio web público + cuenta de cliente
**Documento:** esquema previo a la redacción (borrador para revisión)
**Versión del plan:** 0.2 (decisiones D1–D4 y D6 confirmadas)
**Fecha:** 30/11/2026
**Estado:** Ejecutado. El manual v1.1 y las 52 capturas están en esta carpeta.
**Cambios de la versión 0.2:** orden «stock primero» en la Parte III, capítulos 16–21 renumerados, entrega Markdown + PDF y alcance web (editor + visitante + cliente) confirmado.
**Resultado (01/12/2026):** manual v1.1 redactado, con 52 figuras incrustadas y PDF de 114 páginas.
**Ubicación prevista del manual final:** `docs/manual-usuario/manual-usuario.md`
**Carpeta de imágenes prevista:** `docs/manual-usuario/img/`

---

## 1. Objetivo de este documento

Definir **qué contendrá el manual, en qué orden y con qué nivel de detalle** antes de redactarlo. Este documento no es el manual: es su plano. Sirve para acordar alcance, secuencia, convenciones y las capturas de pantalla necesarias, evitando rehacer capítulos completos después.

Al aprobarse, la redacción seguirá exactamente este índice y la plantilla de capítulo de la sección 6.

---

## 2. Alcance del manual

### 2.1 Sí incluye

- El **panel administrativo** completo: dashboard, caja, ventas, lavados, cambio de aceite, devoluciones, compras, inventario y Kardex, ajustes, personal y asistencia, catálogos, usuarios y roles, reportes, auditoría, IA operativa y editor del sitio web.
- El **sitio web público**: páginas visibles para el visitante, buscador, cotización, WhatsApp, calculadora de tiempo y chatbot.
- La **cuenta de cliente** (`/cuenta/*`): registro, verificación, acceso (incluido Google), panel, vehículos y carrito de cotización con PDF y WhatsApp.
- Procedimientos paso a paso, descripción de campos, estados, validaciones, mensajes frecuentes, permisos por rol y buenas prácticas.
- Espacios normalizados para capturas de pantalla en cada procedimiento relevante.

### 2.2 No incluye (salvo que se apruebe el anexo técnico opcional)

- Instalación del servidor, despliegue, Composer/NPM, migraciones o configuración de base de datos.
- Explicación de código, arquitectura interna, endpoints o base de datos.
- Procedimientos de respaldo/restauración y hardening de producción.
- Contabilidad formal, SUNAT/facturación electrónica ni planillas.

> Estos temas pueden ir en un **Anexo G — Configuración técnica y soporte**, separado del uso diario, si se confirma la decisión D5.

---

## 3. Públicos del manual y recorridos recomendados

| Perfil | Qué usa | Capítulos clave |
|---|---|---|
| **Administrador / dueño** | Todo el sistema, configuración, control y análisis | 5–29 |
| **Vendedor / cajero** | Caja, ventas de mostrador, lavados, cambios de aceite, devoluciones, clientes y vehículos | 3–4, 8, 14–15, 18–23 |
| **Personal de lavado / lubricentro** | Registro y confirmación de tickets, trabajadores y asistencia | 3–4, 6–7, 18–19 |
| **Editor de contenido** | Sitio web y vitrina | 3–4, 29 |
| **Cliente final** | Web pública, cuenta propia y carrito de cotización | 30–31 |

El manual llevará una marca por capítulo indicando **a quién está dirigido** y el **permiso requerido**, para que cada persona pueda saltar lo que no le corresponde.

---

## 4. Criterio de secuencia (orden lógico propuesto)

El manual no seguirá el orden literal del menú, sino el **orden en que se aprende y se opera el negocio**:

1. **Entender** qué es el sistema y sus reglas (Parte I).
2. **Preparar** los datos maestros antes de operar (Parte II).
3. **Operar** el día a día en secuencia real (Parte III).
4. **Controlar y analizar** lo ocurrido (Parte IV).
5. **Administrar la presencia web** y la experiencia del cliente (Parte V).
6. **Consultar** matrices, estados, errores y glosario (Parte VI).

Secuencia operativa diaria que se reflejará en la Parte III (**orden «stock primero» confirmado**):

```
Asistencia del personal → Abrir caja → Reponer stock (compras → ajustes)
→ Lavados → Cambios de aceite → Ventas de mostrador
→ Devoluciones → Egresos → Arqueo y cierre de caja → Revisión (Kardex/reportes)
```

**Nota de secuencia:** se prepara primero el inventario para que el cambio de aceite y la venta de productos encuentren stock disponible; luego se atiende al cliente, se resuelven devoluciones, se registran los egresos y se cierra la caja. Cada capítulo indicará sus prerrequisitos y remitirá a los capítulos 16 (Compras) y 17 (Ajustes) cuando corresponda.

---

## 5. Índice propuesto del manual

> **Convención:** cada capítulo indica su objetivo, el contenido previsto y el número estimado de figuras. Las figuras son capturas de pantalla; se detallan en la sección 8.

### Front matter

- Portada con nombre del sistema, versión del manual, fecha y logotipo del negocio (si se entrega).
- Control de versiones: versión, fecha, autor, cambios.
- Índice general y **índice de figuras**.
- «Cómo leer este manual»: iconografía, rutas de menú, botones, estados y bloques de advertencia.

---

### PARTE I — Conocer el sistema y acceder

#### Capítulo 1 — Introducción y alcance
**Objetivo:** ubicar al lector antes de tocar pantallas.
**Contenido:**
- Qué es el sistema y qué problema resuelve (carwash + lubricentro).
- Las dos caras: panel interno y sitio web público con cuenta de cliente.
- Mapa de módulos y para qué sirve cada uno.
- Alcance del manual y qué queda fuera.
- Cómo pedir soporte y qué datos reportar.
**Figuras:** 2 (mapa de módulos, portada del panel).

#### Capítulo 2 — Cómo trabaja el negocio dentro del sistema
**Objetivo:** que el lector entienda las reglas antes de operar.
**Contenido:**
- Flujo completo: configurar → abrir caja → atender → cobrar → mover inventario → cerrar caja → analizar.
- Tickets en dos etapas: **pendiente** y **confirmado/pagado**.
- Regla de oro: **sin caja abierta no se cobra, no se recibe mercadería ni se registran egresos**.
- Regla de oro: **el stock solo se mueve por operaciones registradas**, nunca editando existencias a mano.
- Pagos por líneas (simple = 1 línea; mixto = 2 o más) y métodos de pago configurables.
- Quién puede hacer qué: Administrador, Vendedor y Cliente.
- Diagrama del ciclo de vida de un ticket y de una venta.
**Figuras:** 3 (flujo general, ciclo del ticket, mapa de permisos).

#### Capítulo 3 — Acceso al panel
**Objetivo:** entrar y salir del sistema sin errores.
**Contenido:**
- Requisitos: navegador actualizado, conexión, resolución mínima y uso en móvil.
- Inicio de sesión en `/login` con correo y contraseña.
- Qué ocurre con una cuenta inactiva o con credenciales incorrectas.
- Bloqueo temporal tras varios intentos fallidos y qué hacer.
- Restablecimiento de contraseña: el Administrador lo hace desde **Usuarios** (el panel no tiene autoservicio de recuperación).
- Cierre de sesión seguro y sesión vencida.
- Diferencia entre el acceso del personal y el acceso del cliente (`/cuenta/login`).
**Figuras:** 4 (login, error de credenciales, bloqueo, cierre de sesión).

#### Capítulo 4 — La interfaz del panel
**Objetivo:** que el lector se oriente en cualquier pantalla.
**Contenido:**
- Estructura general: barra superior, menú lateral, área de contenido y pie.
- Menú de escritorio y menú móvil (drawer); grupos desplegables.
- Patrones comunes reutilizados en todo el sistema:
  - Buscador y panel de filtros; filtros activos y limpieza.
  - Ordenamiento y paginación de 10 registros.
  - Vistas de tabla en escritorio y tarjetas en móvil.
  - Botones de acción: ver, editar, activar/desactivar, eliminar.
  - Modales de confirmación y avisos emergentes (éxito, error, advertencia).
  - Modo claro/oscuro y persistencia de la preferencia.
- Impresión de tickets y exportación de reportes (CSV/PDF).
- Lectura de estados y badges de color.
**Figuras:** 6 (layout escritorio, layout móvil, filtros, modal, notificación, modo oscuro).

---

### PARTE II — Preparar el sistema (datos maestros)

> **Idea de la parte:** sin estos datos no se puede operar. Se presenta en el orden en que conviene crearlos la primera vez.

#### Capítulo 5 — Usuarios y roles
**Objetivo:** dar acceso al personal correcto con el mínimo privilegio.
**Contenido:**
- Diferencia entre **usuario** (acceso al sistema) y **trabajador** (persona operativa).
- Listado, búsqueda y filtros (rol, estado, último acceso).
- Crear usuario: nombre, correo, contraseña segura y rol.
- Editar, restablecer contraseña y activar/desactivar acceso.
- Roles predefinidos: Administrador (acceso total), Vendedor (operación) y Cliente (solo zona pública).
- Creación de roles personalizados y asignación de permisos.
- Restricciones: no autoeliminarse, no quitarse el rol Administrador, protección del último administrador.
- Buenas prácticas de cuentas nominales y contraseñas.
**Figuras:** 5.

#### Capítulo 6 — Trabajadores
**Objetivo:** mantener el maestro del personal que atiende tickets.
**Contenido:**
- Listado y filtros; vista de tarjetas en móvil.
- Crear/editar: DNI, nombres y apellidos, teléfono, foto, pago diario y estado.
- Consulta automática de DNI (API) y qué hacer si no responde.
- Activar/desactivar sin borrar historial.
- Borrado bloqueado cuando el trabajador tiene tickets asociados.
- Relación con asistencia, tickets y reportes de personal.
**Figuras:** 5.

#### Capítulo 7 — Asistencia
**Objetivo:** registrar quién trabajó cada día, requisito para asignar personal a los tickets.
**Contenido:**
- Calendario mensual y navegación entre meses.
- Marcación del día actual; fechas pasadas en solo lectura.
- Estados de asistencia y su efecto en la disponibilidad de trabajadores.
- Regla clave: **solo los trabajadores con asistencia del día pueden asignarse a lavados y cambios de aceite**.
- Consulta histórica y relación con el reporte de personal.
**Figuras:** 5.

#### Capítulo 8 — Tipos de vehículo
**Objetivo:** definir las categorías que fijan el precio base del lavado.
**Contenido:**
- Listado, búsqueda y estado.
- Crear/editar: nombre, precio base y descripción.
- Uso en tickets de lavado, reportes y calculadora pública de tiempo.
- Borrado bloqueado si tiene lavados asociados.
**Figuras:** 3.

#### Capítulo 9 — Servicios
**Objetivo:** mantener el catálogo de servicios que se agregan a un lavado.
**Contenido:**
- Listado, búsqueda, filtros y activación/desactivación.
- Crear/editar: nombre, precio, duración estimada y descripción.
- Diferencia entre **precio base del tipo de vehículo** y **servicios adicionales**.
- Uso en tickets, reportes y página pública de servicios.
- Borrado bloqueado con historial.
**Figuras:** 4.

#### Capítulo 10 — Categorías y marcas
**Objetivo:** ordenar el catálogo de productos y la vitrina web.
**Contenido:**
- Categorías: crear/editar, orden, contador de productos y borrado bloqueado.
- Marcas: nombre, logotipo, orden, visibilidad y borrado bloqueado.
- Efecto en filtros de productos, página pública y editor de vitrina.
**Figuras:** 4.

#### Capítulo 11 — Productos
**Objetivo:** mantener el inventario comercial y de consumo interno.
**Contenido:**
- Listado, búsqueda, filtros por categoría/marca/estado/stock y alerta de stock bajo.
- Crear/editar: nombre, categoría, marca, descripción, imagen (Cloudinary), costo, precio de venta, stock mínimo y destino (**comercial** o **consumo interno**).
- Regla: precio de venta ≥ costo; marca de «precio incoherente» cuando una compra supera el precio de venta.
- El producto nace con **stock 0**: el stock inicial se carga por compra o ajuste, nunca editando el campo.
- Actualización rápida de stock desde el listado (genera movimiento `INV-` en Kardex).
- Activar/desactivar y borrado bloqueado con movimientos.
- Diferencia entre producto comercial y producto de consumo interno.
**Figuras:** 7.

#### Capítulo 12 — Métodos de pago
**Objetivo:** configurar cómo cobra el negocio.
**Contenido:**
- Listado y orden de aparición en los formularios.
- Crear/editar: código, nombre, si es **efectivo físico** y estado.
- Regla: solo un método puede ser efectivo físico; ese método alimenta el arqueo de caja.
- Desactivar en lugar de eliminar; borrado bloqueado si tiene pagos.
- Impacto en tickets, caja, dashboard y reportes.
**Figuras:** 4.

#### Capítulo 13 — Proveedores
**Objetivo:** mantener a quién se le compra mercadería.
**Contenido:**
- Listado, búsqueda, filtros y estado.
- Crear/editar: RUC, razón social, contacto, teléfono, dirección y observaciones.
- Activación/desactivación y borrado bloqueado con compras.
- Uso en compras y en el reporte de compras por proveedor.
**Figuras:** 4.

#### Capítulo 14 — Clientes y vehículos
**Objetivo:** mantener la ficha de quien recibe el servicio y de su vehículo.
**Contenido:**
- **14.1 Clientes:** DNI único de 8 dígitos, nombres, teléfono; búsqueda; consulta automática de DNI; borrado bloqueado con historial.
- **14.2 Resúmenes de frecuencia:** modal de lavados y de cambios de aceite por cliente (total, último, vehículos).
- **14.3 Vehículos:** placa como identificador, VIN único, marca, modelo, serie, color, motor, cliente dueño; consulta automática de placa.
- **14.4 Alta implícita:** cómo un ticket crea o completa cliente y vehículo automáticamente.
- **14.5 Relación con tickets, reportes e historial por vehículo.**
**Figuras:** 8.

---

### PARTE III — Operación diaria

> **Orden confirmado (stock primero):** caja → compras → ajustes → lavados → cambios de aceite → ventas → devoluciones → egresos → cierre. Así el inventario queda disponible antes de atender servicios y vender productos.

#### Capítulo 15 — Apertura de caja
**Objetivo:** habilitar el cobro del día.
**Contenido:**
- Quién puede abrir caja (permiso `gestionar-caja`) y diferencia entre **Caja General** y **Caja Chica**.
- Monto inicial: obligatorio, mayor que cero y con tope de S/ 10,000.00.
- Validación de caja ya abierta (no se permite doble apertura).
- Qué se habilita al abrir: ventas, confirmaciones, recepción de compras, devoluciones y egresos.
- Qué ve el Vendedor en Caja Chica (estado y totales, sin detalle administrativo).
**Figuras:** 4.

#### Capítulo 16 — Compras y recepción de mercadería
**Objetivo:** reponer inventario antes de atender servicios y vender productos.
**Contenido:**
- **16.1 Estados:** borrador → recibida / anulada; qué permite cada uno.
- **16.2 Crear borrador:** proveedor, fecha, tipo y número de documento, observaciones, productos, cantidades, costos y totales.
- **16.3 Editar/eliminar borrador.**
- **16.4 Recibir compra:** exige caja abierta; suma stock, registra entrada de Kardex (`CMP-`), actualiza costo y genera egreso de categoría «compra/abastecimiento».
- **16.5 Anular borrador.**
- **16.6 Anular compra recibida:** valida stock disponible, genera movimientos compensatorios y deja la compra como anulada.
- **16.7 Listado, filtros, detalle y documento imprimible.**
**Figuras:** 8.

#### Capítulo 17 — Ajustes de inventario
**Objetivo:** corregir diferencias de stock con trazabilidad antes de operar.
**Contenido:**
- **17.1 Tipos:** ajuste positivo, ajuste negativo, daño, conteo físico y consumo interno.
- **17.2 Captura por stock final:** se declara lo contado y el sistema calcula la diferencia.
- **17.3 Motivo obligatorio** para daño, consumo interno y conteo físico; observaciones opcionales.
- **17.4 Múltiples productos por ajuste.**
- **17.5 Efectos:** actualiza stock, registra Kardex (`AJU-`) y valoriza al costo promedio.
- **17.6 Listado y detalle;** los ajustes no se editan ni se eliminan.
- Diferencia entre consumo interno (insumos de lavado) y ajuste negativo.
**Figuras:** 6.

#### Capítulo 18 — Lavados
**Objetivo:** atender el servicio principal del negocio en dos etapas.
**Contenido:**
- **18.1 Concepto y estados:** pendiente (sin pago, sin caja) → confirmado (pagado, con caja).
- **18.2 Registrar un lavado pendiente:** placa, tipo de vehículo, nivel de suciedad, cliente (nombre/DNI/teléfono), fecha, foto, servicios y precio estimado.
- **18.3 Bandeja de pendientes:** orden de cola, filtros, tiempos estimados y tarjetas.
- **18.4 Confirmar y cobrar:** datos del cliente/vehículo, trabajadores (solo con asistencia del día), tiempo de atención, servicios, descuento y líneas de pago.
- **18.5 Bandeja de confirmados:** filtros, consulta y edición permitida.
- **18.6 Ticket imprimible:** qué datos salen y cuándo reimprimirlo.
- **18.7 Eliminar un pendiente** y sus consecuencias.
- Recordatorio: los lavados **no mueven stock**.
**Figuras:** 9.

#### Capítulo 19 — Cambio de aceite
**Objetivo:** atender el servicio con productos e inventario ya cargado.
**Contenido:**
- **19.1 Concepto y estados:** pendiente → confirmado.
- **19.2 Registrar pendiente:** placa, cliente, fecha, descripción, foto, productos, cantidades y precio.
- **19.3 Bandeja de pendientes** y validación de topes de stock sin descontar.
- **19.4 Confirmar y cobrar:** trabajadores, tiempos, descuentos, pagos y **descuento real de stock** con salida de Kardex.
- **19.5 Editar un ticket:** el pendiente se corrige; el confirmado restaura y vuelve a descontar stock.
- **19.6 Eliminar:** restaura stock si estaba confirmado.
- **19.7 Ticket imprimible y actualización de datos del ticket.**
**Figuras:** 9.

#### Capítulo 20 — Ventas de mostrador
**Objetivo:** vender productos con cobro inmediato.
**Contenido:**
- Listado, búsqueda, filtros y detalle de ventas.
- **20.1 Nueva venta:** buscar productos, agregar cantidades, validar stock, subtotal, descuento por porcentaje o manual, observación.
- **20.2 Cobro:** una o varias líneas de pago; la suma debe igualar el total; exige caja abierta.
- **20.3 Ticket de venta** y reimpresión.
- **20.4 Anular venta:** devuelve stock, revierte Kardex y queda bloqueada si la venta ya tiene devoluciones.
- Regla: la venta no se edita; se anula y se vuelve a registrar.
**Figuras:** 8.

#### Capítulo 21 — Devoluciones y cambios
**Objetivo:** resolver productos devueltos sin borrar la venta original.
**Contenido:**
- **21.1 Devolución parcial:** seleccionar líneas y cantidades, motivo obligatorio y cálculo del importe.
- **21.2 Cambio:** devolución + venta sustituta vinculada, en una sola operación.
- **21.3 Efectos:** reingreso de stock por Kardex (`DEV-`), egreso compensatorio en caja y prorrateo en pagos mixtos.
- **21.4 Listado e historial de devoluciones**, detalle y trazabilidad con la venta.
- Requisito de caja abierta y bloqueo de anulación de la venta original.
**Figuras:** 6.

#### Capítulo 22 — Egresos de caja
**Objetivo:** registrar salidas de dinero ajenas a compras de mercadería.
**Contenido:**
- Abrir el modal de egreso desde Caja General o Caja Chica.
- Campos: monto, descripción, tipo de pago (efectivo/Yape), categoría obligatoria y trabajador opcional.
- Categorías manuales: insumos operativos, mantenimiento, servicios básicos, transporte/movilidad, pago a trabajador y otros.
- Por qué «compra/abastecimiento» no se elige a mano (la genera Compras).
- Efecto en el efectivo esperado del arqueo; no toca inventario ni Kardex.
- Permiso requerido: `registrar-egresos-caja`.
**Figuras:** 5.

#### Capítulo 23 — Cierre de caja y arqueo
**Objetivo:** cerrar el día con el dinero cuadrado y respaldo.
**Contenido:**
- **23.1 Efectivo esperado:** monto inicial + ingresos en efectivo − egresos en efectivo; los pagos con Yape/tarjeta no son efectivo físico.
- **23.2 Arqueo obligatorio:** ingresar el efectivo contado; el sistema calcula sobrante o faltante.
- **23.3 Observación obligatoria** cuando hay diferencia; el cierre no se bloquea por diferencias.
- **23.4 Confirmar cierre:** la caja queda cerrada y el arqueo es inmutable.
- **23.5 Historial de cajas cerradas:** filtros por fecha, usuario, diferencia y monto.
- **23.6 Detalle de una caja:** ingresos por método, egresos y arqueo.
- Qué hacer si se intenta operar con la caja cerrada.
**Figuras:** 7.

---

### PARTE IV — Control, análisis y automatización

#### Capítulo 24 — Kardex
**Objetivo:** consultar la verdad única de los movimientos de inventario.
**Contenido:**
- Qué es un movimiento de Kardex y qué significa entrada/salida/saldo.
- Fuentes: venta, compra, cambio de aceite, inventario, ajustes, daño, conteo, devolución y consumo interno.
- Listado general con filtros por producto, tipo, fuente y fechas.
- Vista por producto: historial cronológico y saldo.
- Por qué el Kardex es de solo lectura y no se corrige a mano.
**Figuras:** 5.

#### Capítulo 25 — Auditoría de acciones
**Objetivo:** saber quién hizo qué y cuándo.
**Contenido:**
- Listado de acciones auditadas con filtros por usuario, acción, modelo y fecha.
- Detalle del registro: valores anteriores y posteriores, IP y agente de usuario.
- Qué acciones se auditan (altas, cambios, bajas, caja, accesos y roles).
- Uso de la auditoría para investigar diferencias.
- Carácter inmutable de los registros.
**Figuras:** 4.

#### Capítulo 26 — Reportes
**Objetivo:** analizar la operación y exportar información.
**Contenido:**
- **26.1 Aspectos comunes:** filtros de fecha, secciones, paginación, exportación CSV/PDF e impresión; universo «solo confirmado».
- **26.2 Ingresos** (consolidado por fuente y método).
- **26.3 Ventas** (resumen y detalle).
- **26.4 Lavados** (agregado por vehículo, servicio, trabajador y detalle).
- **26.5 Cambio de aceite** (productos, trabajadores y detalle).
- **26.6 Inventario** (stock y valorización).
- **26.7 Clientes y vehículos** (frecuencia y visitas por mes).
- **26.8 Caja** (balance y egresos por categoría/descripción).
- **26.9 Personal** (trabajadores y producción).
- **26.10 Kardex** (agregado y detalle).
- **26.11 Operativo** (atenciones, tiempos, recurrencia, rankings, hora pico).
- **26.12 Historial por vehículo** (trazabilidad por placa).
- **26.13 Compras por proveedor** (comparativo, evolución de precios e historial).
- Cómo leer cada reporte y qué decisión permite tomar.
**Figuras:** 14 (una por reporte + filtros comunes).

#### Capítulo 27 — Dashboard e indicadores
**Objetivo:** leer el pulso del negocio al entrar.
**Contenido:**
- Selector de periodo: 7 días, 30 días o mes actual.
- KPIs de hoy y del mes; serie diaria de ingresos por fuente.
- Distribución por método de pago; top de productos; stock bajo.
- Resumen operativo: atenciones, tiempo promedio y vehículos únicos.
- Vista previa del pronóstico de IA (si está habilitada).
- Cómo pasar de un indicador al reporte o módulo correspondiente.
**Figuras:** 6.

#### Capítulo 28 — IA operativa
**Objetivo:** usar las predicciones sin depender de ellas.
**Contenido:**
- Qué predice el sistema: demanda, tiempo de atención (ETA), cambios de aceite y dotación recomendada.
- Pantalla de pronóstico: horizonte de 7 días, histórico, salud del modelo y métricas.
- Reentrenamiento manual y cuándo hacerlo.
- Lectura de la recomendación de personal y su acierto.
- Calculadora pública de tiempo estimado (sin datos personales).
- Chatbot público: qué puede responder y cuáles son sus límites.
- La IA es apoyo: no bloquea ni reemplaza la operación.
**Figuras:** 6.

---

### PARTE V — Presencia web y clientes

#### Capítulo 29 — Editor del sitio web (panel)
**Objetivo:** administrar el contenido público sin tocar código.
**Contenido:**
- **29.1 Mi sitio:** páginas disponibles, estado borrador/publicado y accesos rápidos.
- **29.2 Editor por bloques:** agregar, editar, reordenar y quitar bloques; texto base; vista previa.
- **29.3 Identidad y contacto:** nombre del negocio, logotipo, teléfonos, WhatsApp, dirección, horario y redes.
- **29.4 Navegación y pie de página:** menú principal, enlaces del pie y datos para buscadores.
- **29.5 Vitrina:** categorías y marcas visibles, orden.
- **29.6 Equipo:** personas, cargos, fotos y orden.
- **29.7 Publicar, descartar cambios, historial de versiones y restauración.**
- **29.8 Publicar todo** y diferencia entre guardar borrador y publicar.
- Permisos: ver, editar y publicar son independientes.
**Figuras:** 10.

#### Capítulo 30 — Sitio web público (visitante)
**Objetivo:** entender qué ve el cliente y cómo llega al negocio.
**Contenido:**
- Página de inicio: hero, video, servicios, productos, marcas, sellos y llamado a la acción.
- Menú público, buscador del navbar y resultados.
- Servicios, productos por categoría, detalle de producto y marcas.
- «Quiénes somos»: misión, visión, valores y equipo.
- «Cotiza con nosotros»: formulario y derivación a WhatsApp.
- Calculadora de tiempo estimado y chatbot.
- Páginas legales: términos, privacidad/cookies y libro de reclamaciones.
- Botón flotante de WhatsApp y comportamiento en móvil.
**Figuras:** 10.

#### Capítulo 31 — Cuenta de cliente y carrito de cotización
**Objetivo:** usar la zona privada del cliente.
**Contenido:**
- **31.1 Registro** y verificación por correo (vigencia de 24 horas).
- **31.2 Inicio de sesión** local, con Google y recuperación de contraseña.
- **31.3 Panel del cliente:** datos, accesos y cierre de sesión.
- **31.4 Mis vehículos:** listado y detalle de solo lectura.
- **31.5 Carrito de cotización:** agregar productos, cambiar cantidades, quitar, vaciar; precio snapshot.
- **31.6 PDF proforma** y envío por WhatsApp; aclaración de que no reserva stock.
- **31.7 Seguridad de la cuenta:** vincular/desvincular Google y revocar otras sesiones.
**Figuras:** 10.

---

### PARTE VI — Anexos

#### Anexo A — Matriz de permisos por rol
Tabla de los 27 permisos del sistema cruzados con Administrador, Vendedor, Cliente y roles personalizados; incluye el permiso que abre cada módulo.

#### Anexo B — Diagramas de estados y flujos
- Lavado: pendiente → confirmado.
- Cambio de aceite: pendiente → confirmado (con descuento/restauración de stock).
- Compra: borrador → recibida / anulada.
- Caja: cerrada → abierta → cerrada (con arqueo).
- Venta: registrada → anulada / con devoluciones.
- Carrito: cotización → PDF/WhatsApp (sin stock).

#### Anexo C — Mensajes frecuentes y solución de problemas
Tabla «mensaje / causa / qué hacer» para: caja cerrada, stock insuficiente, DNI o VIN duplicado, trabajador sin asistencia, límite de S/ 10,000, diferencia de arqueo, API de DNI/placa sin respuesta, error al subir imagen, acceso denegado (403), demasiadas solicitudes (429), sesión vencida y compra con stock insuficiente.

#### Anexo D — Listas de verificación operativas
- Apertura del día.
- Atención y cobro.
- Cierre del día.
- Revisión semanal.
- Cierre mensual.

#### Anexo E — Glosario
Términos del negocio y del sistema: ticket, pendiente, confirmado, arqueo, efectivo esperado, Kardex, CPP/costo promedio, ajuste, consumo interno, línea de pago, método efectivo, devolución, cambio, vitrina, snapshot de precio, etc.

#### Anexo F — Preguntas frecuentes
20–30 preguntas reales de operación, con enlace al capítulo correspondiente.

#### Anexo G (opcional) — Configuración técnica y soporte
Variables de entorno relevantes (Cloudinary, APIs de DNI/placa, WhatsApp, Google OAuth, IA), cómo verificar el estado del sistema (`/ping`) y a quién escalar. **Solo si se aprueba la decisión D5.**

---

## 6. Plantilla obligatoria de cada capítulo

Cada capítulo se redactará con esta estructura, para que el manual sea homogéneo y fácil de consultar:

```markdown
## N. Título del capítulo

**Para qué sirve:** una o dos frases.
**Quién puede usarlo:** perfil y permiso requerido.
**Antes de empezar:** datos, caja abierta, stock, asistencia, etc.

### N.1 La pantalla
Descripción del listado o formulario y sus zonas principales.
[Figura N.1]

### N.2 Procedimiento paso a paso
1. Ruta de menú: **Caja → Iniciar Caja**.
2. Acción concreta.
3. Resultado esperado.

### N.3 Campos del formulario
| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|

### N.4 Estados y acciones disponibles
Tabla de estados, badges y acciones permitidas.

### N.5 Efectos en otros módulos
Qué pasa con caja, stock, Kardex, auditoría y reportes.

### N.6 Errores frecuentes
Mensaje → causa → solución.

### N.7 Buenas prácticas
2–4 recomendaciones operativas.
```

Reglas de redacción:

- Un procedimiento = una tarea concreta; no mezclar dos tareas en la misma lista.
- Cada paso empieza con un verbo en imperativo y nombra el botón exacto.
- Todo procedimiento termina indicando **el resultado visible** («Verás el ticket en estado *pendiente*»).
- Los campos se explican en tabla, no en párrafos largos.
- Las reglas del negocio se destacan en bloques de advertencia, no se esconden en el texto.

---

## 7. Convenciones editoriales

| Elemento | Convención |
|---|---|
| Tratamiento | **«Usted»** formal («Haga clic», «Ingrese»), salvo que se apruebe tuteo (D1) |
| Rutas de menú | **Negrita** con flechas: **Caja → Iniciar Caja** |
| Botones y campos | **Negrita** con el texto exacto de pantalla |
| Estados | *Cursiva*: *pendiente*, *confirmado*, *borrador*, *recibida*, *anulada* |
| Moneda | `S/ 1,234.56` (soles, dos decimales) |
| Fechas y horas | `dd/mm/aaaa` y formato 24 h (zona `America/Lima`) |
| Nombres de documentos | `VTA-`, `LAV-`, `CAM-`, `CMP-`, `DEV-`, `AJU-`, `INV-` |
| Advertencia | `> ⚠️ **Atención:** …` |
| Nota | `> 📌 **Nota:** …` |
| Consejo | `> 💡 **Consejo:** …` |
| Permiso | `> 🔒 **Requiere:** permiso …` |
| Figura | `> **📷 FIGURA N.N** — Título` + bloque de especificación |

**Iconografía estable:** 📷 imagen · ⚠️ advertencia · 📌 nota · 💡 consejo · 🔒 permiso · ✅ buena práctica · 🧭 ruta de menú.

**Términos que se mantienen en español peruano:** ticket, lavado, cambio de aceite, caja chica, arqueo, Kardex, Yape, Plin. Se definen en el glosario la primera vez que aparecen.

---

## 8. Espacios para imágenes

### 8.1 Bloque estándar de imagen en el manual

Cada captura se reservará con este bloque, que luego se reemplaza por la imagen definitiva:

```markdown
> **📷 FIGURA 18.4 — Confirmación de un lavado**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/18-04-confirmar-lavado.png`
> - **Qué debe mostrar:** formulario completo con cliente, trabajadores, servicios y panel de pagos.
> - **Resaltar:** botón **Confirmar lavado**, selector de trabajadores y línea de pago.
> - **Texto alternativo:** Formulario de confirmación de un lavado con trabajadores y pagos.
```

Cuando la imagen exista, el bloque se sustituye por:

```markdown
![Figura 18.4 — Confirmación de un lavado](img/18-04-confirmar-lavado.png)

*Figura 18.4 — Formulario de confirmación con trabajadores y líneas de pago.*
```

### 8.2 Nomenclatura de archivos

- Formato: `NN-NN-descripcion-corta.png` → `18-04-confirmar-lavado.png`.
- Minúsculas, sin tildes, sin espacios; guiones medios.
- Carpeta única `docs/manual-usuario/img/`.
- Las variantes móviles llevan sufijo `-movil`: `18-02-pendientes-movil.png`.
- Versión de la captura en el control de versiones, no en el nombre.

### 8.3 Guía de captura

- **Escritorio:** 1440 × 900 px, navegador a 100 %, sin barras personales ni pestañas ajenas.
- **Móvil:** 390 × 844 px, solo para ilustrar el comportamiento responsive.
- **Modo claro** por defecto; una captura en modo oscuro en el capítulo 4 como ejemplo.
- Usar **datos de demostración**; nunca DNI, teléfonos, correos ni montos reales de clientes.
- Recortar el navegador; mantener solo la interfaz del sistema.
- Resaltar entre 1 y 5 elementos por figura (recuadro o flecha roja), sin saturar.
- Capturas PNG optimizadas; ancho máximo 1600 px.
- Cada figura debe poder entenderse sin leer el texto (título + resaltado claros).

### 8.4 Inventario estimado de figuras

| Parte | Figuras estimadas |
|---|---:|
| Front matter | 1 |
| I — Conocer y acceder | 15 |
| II — Datos maestros | 43 |
| III — Operación diaria | 59 |
| IV — Control y análisis | 29 |
| V — Web y clientes | 20 |
| Anexos | 5 |
| **Total** | **≈ 172** |

> El número es una previsión para planificar la sesión de capturas. Durante la redacción puede reducirse consolidando pantallas similares (por ejemplo, listados de catálogos) en una figura genérica explicada en el capítulo 4.

---

## 9. Trazabilidad módulo → permiso → capítulo

| Módulo / ruta | Permiso | Capítulo |
|---|---|---|
| Dashboard (`/dashboard`) | Autenticado | 4, 27 |
| Caja General / Chica (`/caja`) | `acceso-caja` | 15, 22, 23 |
| Abrir / cerrar caja | `gestionar-caja` | 15, 23 |
| Historial y detalle de caja | `historial-caja` | 23 |
| Resumen completo de caja | `ver-resumen-caja` | 15, 23 |
| Egresos | `registrar-egresos-caja` | 22 |
| Ventas, lavados, cambio de aceite, devoluciones | `acceso-ventas` | 18–21 |
| Usuarios | `acceso-usuarios` | 5 |
| Roles | `acceso-roles` | 5 |
| Trabajadores | `acceso-trabajadores` | 6 |
| Asistencia | `acceso-asistencia` | 7 |
| Productos, categorías, marcas | `acceso-inventario` | 10, 11 |
| Servicios | `acceso-servicios` | 9 |
| Tipos de vehículo | `acceso-tipos-vehiculo` | 8 |
| Clientes | `acceso-clientes` | 14 |
| Vehículos | `acceso-vehiculos` | 14 |
| Métodos de pago | `acceso-metodos-pago` | 12 |
| Proveedores | `acceso-proveedores` | 13 |
| Compras | `acceso-compras` | 16 |
| Ajustes de inventario | `acceso-ajustes` | 17 |
| Kardex y auditoría de acciones | `acceso-auditoria` | 24, 25 |
| Reportes | `acceso-reportes` | 26 |
| IA operativa | `ver-ia` | 28 |
| Sitio web — ver | `ver-sitio-web` | 29 |
| Sitio web — editar | `editar-sitio-web` | 29 |
| Sitio web — publicar | `publicar-sitio-web` | 29 |
| Cuenta de cliente | `acceso-cuenta` | 31 |

---

## 10. Entregables y formato de publicación

1. **Manual en Markdown** (GitHub Flavored Markdown), archivo fuente único `manual-usuario.md`, con índice navegable y bloques de imagen.
2. **Carpeta `img/`** con las capturas definitivas y nombres normalizados.
3. **Versión PDF** generada desde el Markdown (Pandoc o equivalente), con portada, índice general, índice de figuras y numeración de páginas, para impresión y distribución al personal.
4. **Checklist de capturas** para que quien tome las imágenes sepa exactamente qué falta.
5. **Control de versiones** al inicio del manual y registro de cambios por versión.

---

## 11. Decisiones del manual

| # | Decisión | Resolución |
|---|---|---|
| **D1** | Tratamiento del texto | ✅ Confirmada: «Usted» formal |
| **D2** | Formato de entrega | ✅ Confirmada: Markdown + PDF desde el mismo archivo fuente |
| **D3** | Orden de la Parte III | ✅ Confirmada: stock primero (caja → compras → ajustes → lavados → cambios → ventas → devoluciones → egresos → cierre) |
| **D4** | Nivel de detalle | ✅ Confirmada: manual completo con tablas de campos y todos los módulos |
| **D5** | Anexo técnico | Recomendado: incluirlo como anexo separado y marcado como «soporte» |
| **D6** | Alcance de la web pública | ✅ Confirmada: editor del panel + web para el visitante + cuenta del cliente final |
| **D7** | Capturas | Recomendado: solo modo claro + una muestra en modo oscuro |
| **D8** | Datos de ejemplo | Recomendado: datos genéricos/demo, sin información real del negocio |
| **D9** | Ejercicios prácticos | Recomendado: no incluir ejercicios; sí listas de verificación |
| **D10** | Marca y logotipo | Recomendado: usar el nombre y logo que se indiquen; si no, título genérico |
| **D11** | Numeración | Recomendado: capítulos 1–31 + anexos A–G, figuras por capítulo |
| **D12** | Extensión objetivo | Recomendado: 60–90 páginas equivalentes, lectura por tareas |

> **Confirmadas el 30/11/2026:** D1, D2, D3, D4 y D6. Si no se indica lo contrario, D5 y D7–D12 se aplicarán según la recomendación.

---

## 12. Siguiente paso

1. El esquema ya está ajustado con las decisiones D1–D4 y D6.
2. Confirmar D5 y D7–D12 (o aceptar las recomendaciones en bloque).
3. Preparar la sesión de capturas: pantallas prioritarias y datos de demostración.
4. Redactar el manual completo por partes y validar un capítulo piloto (se sugiere el **18 — Lavados**) antes de continuar con el resto.

---

**Fin del plan.**
