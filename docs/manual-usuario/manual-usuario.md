# Manual de Usuario

## Sistema de Gestión Carwash / Lubricentro

**Panel administrativo · Sitio web público · Cuenta de cliente**

| | |
|---|---|
| **Código del documento** | MAN-USR-001 |
| **Versión** | 1.0 |
| **Fecha de emisión** | 30/11/2026 |
| **Idioma** | Español (Perú) |
| **Moneda** | Soles (S/) |
| **Zona horaria** | America/Lima (UTC−5) |
| **Audiencia** | Administradores, vendedores/cajeros, personal de lavado y lubricentro, editores de contenido y clientes |
| **Estado** | Documento base para revisión y capturas |

---

## Control de versiones

| Versión | Fecha | Descripción del cambio | Autor |
|---|---|---|---|
| 0.1 | 30/11/2026 | Esquema inicial del manual | Equipo del proyecto |
| 0.2 | 30/11/2026 | Orden «stock primero», alcance web y formato MD + PDF confirmados | Equipo del proyecto |
| 1.0 | 30/11/2026 | Redacción completa del manual; imágenes pendientes de captura | Equipo del proyecto |

> **Nota sobre las imágenes:** este documento incluye bloques de figura con el nombre de archivo, lo que debe mostrarse y qué elementos resaltar. Cuando las capturas estén disponibles, cada bloque se reemplaza por la imagen definitiva en `docs/manual-usuario/img/`.

---

## Cómo usar este manual

Este manual está organizado para **aprender el sistema en el mismo orden en que se opera**, no en el orden del menú. Se puede leer completo o consultar solo el capítulo de la tarea que se necesita realizar.

### Iconografía

| Icono | Significado |
|---|---|
| 📷 | Figura o captura de pantalla |
| 📌 | Nota aclaratoria |
| 💡 | Consejo práctico |
| ⚠️ | Advertencia: una acción puede afectar caja, stock o historial |
| 🔒 | Permiso requerido para realizar la acción |
| ✅ | Buena práctica recomendada |
| 🧭 | Ruta de menú |

### Convenciones de texto

- Las rutas de menú se escriben así: **Caja → Iniciar Caja**.
- Los botones y campos de pantalla se muestran en **negrita** con el texto exacto: **Registrar lavado**.
- Los estados del sistema se muestran en *cursiva*: *pendiente*, *confirmado*, *borrador*, *recibida*, *anulada*.
- Los importes se expresan en soles con dos decimales: `S/ 25.00`.
- Las fechas usan el formato `dd/mm/aaaa` y las horas el formato de 24 horas.
- Los documentos del sistema usan su correlativo: `VTA-0001`, `LAV-0001`, `CAM-0001`, `CMP-0001`, `DEV-0001`, `AJU-0001`, `INV-0001`.

### Advertencia sobre datos de ejemplo

Las capturas y ejemplos deben usar **datos de demostración**. Nunca incluya DNI, teléfonos, correos o montos reales de clientes en las imágenes del manual.

---

## Índice general

**Parte I — Conocer el sistema y acceder**

1. Introducción y alcance
2. Cómo trabaja el negocio dentro del sistema
3. Acceso al panel
4. La interfaz del panel

**Parte II — Preparar el sistema (datos maestros)**

5. Usuarios y roles
6. Trabajadores
7. Asistencia
8. Tipos de vehículo
9. Servicios
10. Categorías y marcas
11. Productos
12. Métodos de pago
13. Proveedores
14. Clientes y vehículos

**Parte III — Operación diaria**

15. Apertura de caja
16. Compras y recepción de mercadería
17. Ajustes de inventario
18. Lavados
19. Cambio de aceite
20. Ventas de mostrador
21. Devoluciones y cambios
22. Egresos de caja
23. Cierre de caja y arqueo

**Parte IV — Control, análisis y automatización**

24. Kardex
25. Auditoría de acciones
26. Reportes
27. Dashboard e indicadores
28. IA operativa

**Parte V — Presencia web y clientes**

29. Editor del sitio web (panel)
30. Sitio web público (visitante)
31. Cuenta de cliente y carrito de cotización

**Parte VI — Anexos**

A. Matriz de permisos por rol
B. Diagramas de estados y flujos
C. Mensajes frecuentes y solución de problemas
D. Listas de verificación operativas
E. Glosario
F. Preguntas frecuentes
G. Configuración técnica y soporte

---

# PARTE I — CONOCER EL SISTEMA Y ACCEDER

## Capítulo 1 — Introducción y alcance

**Para qué sirve:** entender qué es el sistema, qué módulos tiene y cómo se relaciona con el trabajo diario del negocio.

**Quién puede usarlo:** todo el personal y los clientes que consulten el manual.

### 1.1 Qué es el sistema

El sistema es una herramienta de gestión para un **carwash y lubricentro**. Permite registrar la atención de vehículos, cobrar servicios y productos, controlar el inventario, administrar la caja del día, gestionar al personal y analizar los resultados del negocio.

El sistema tiene dos caras que comparten la misma información:

1. **El panel administrativo**, usado por el personal del local. Se accede desde `/login` y concentra la operación, la configuración y los reportes.
2. **El sitio web público y la cuenta de cliente**, usados por los visitantes. Se accede desde la página de inicio y desde `/cuenta/*`; permite ver servicios y productos, cotizar y consultar los vehículos propios.

> 📌 **Nota:** el panel y la cuenta de cliente son zonas separadas. Una cuenta de cliente no puede entrar al panel operativo y una cuenta del personal no se usa para comprar en la web.

### 1.2 Qué problema resuelve

- Evita perder de vista **quién atendió cada vehículo** y **cuánto se cobró**.
- Impide que se mueva el inventario sin un registro que lo respalde.
- Obliga a **cerrar la caja con arqueo**, de modo que el dinero del día quede cuadrado y respaldado.
- Centraliza clientes, vehículos, trabajadores, proveedores y productos.
- Deja **historial y auditoría** de las operaciones importantes.
- Permite consultar reportes para tomar decisiones de compra, personal y precios.
- Ofrece una **vitrina web** y una **cuenta de cliente** para cotizar sin mover stock.

### 1.3 Mapa de módulos

| Módulo | Qué gestiona | Capítulo |
|---|---|---|
| Dashboard | Indicadores del día, del mes y del periodo | 27 |
| Caja | Apertura, egresos, arqueo, cierre e historial | 15, 22, 23 |
| Ventas | Venta de productos con cobro inmediato | 20 |
| Lavados | Tickets de lavado en dos etapas | 18 |
| Cambio de aceite | Tickets con productos y descuento de stock | 19 |
| Devoluciones | Devoluciones parciales y cambios de productos | 21 |
| Compras | Reposición de inventario y gasto asociado | 16 |
| Ajustes | Correcciones de stock con trazabilidad | 17 |
| Productos | Catálogo comercial y de consumo interno | 11 |
| Categorías y marcas | Organización del catálogo y la vitrina | 10 |
| Servicios | Catálogo de servicios de lavado | 9 |
| Tipos de vehículo | Categorías y precio base del lavado | 8 |
| Clientes y vehículos | Fichas de clientes y vehículos | 14 |
| Proveedores | Empresas proveedoras | 13 |
| Métodos de pago | Formas de cobro y método efectivo | 12 |
| Trabajadores | Personal operativo | 6 |
| Asistencia | Marcación diaria del personal | 7 |
| Usuarios y roles | Accesos al sistema y permisos | 5 |
| Kardex | Historial de movimientos de inventario | 24 |
| Auditoría | Registro de acciones del sistema | 25 |
| Reportes | 12 reportes operativos y financieros | 26 |
| IA operativa | Pronóstico de demanda y dotación | 28 |
| Sitio web | Editor de contenido público | 29 |
| Web pública | Vitrina para visitantes | 30 |
| Cuenta de cliente | Registro, vehículos y carrito | 31 |

### 1.4 Alcance y límites

Este manual cubre el **uso funcional** del sistema. No explica instalación, configuración del servidor, código fuente ni respaldos. Esos temas se tratan en el anexo G, marcado como soporte técnico.

Tampoco reemplaza las obligaciones contables o tributarias del negocio. El sistema registra la operación interna; la declaración de impuestos y la facturación electrónica se gestionan fuera de él.

### 1.5 Soporte

Antes de pedir ayuda, reúna esta información:

- Usuario con el que ingresó.
- Módulo y pantalla donde ocurrió el problema.
- Hora aproximada del incidente.
- Correlativo del documento afectado, si existe (`VTA-`, `LAV-`, `CAM-`, `CMP-`, `DEV-`, `AJU-`).
- Texto exacto del mensaje de error.
- Captura de pantalla, si es posible.

> 💡 **Consejo:** no comparta contraseñas. El soporte puede revisar el caso con el usuario y la hora del incidente.

> **📷 FIGURA 1.1 — Mapa general del sistema**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/01-01-mapa-sistema.png`
> - **Qué debe mostrar:** las dos caras del sistema (panel y web pública) y los módulos principales.
> - **Resaltar:** panel administrativo, sitio web, cuenta de cliente.
> - **Texto alternativo:** Mapa general con el panel administrativo, el sitio web público y la cuenta de cliente.

---

## Capítulo 2 — Cómo trabaja el negocio dentro del sistema

**Para qué sirve:** comprender las reglas que afectan todas las pantallas antes de registrar la primera operación.

**Quién puede usarlo:** todo el personal.

### 2.1 Flujo general del negocio

El trabajo sigue este orden:

```
1. Preparar catálogos y accesos
2. Registrar la asistencia del personal
3. Abrir la caja del día
4. Reponer stock (compras y ajustes)
5. Atender servicios (lavados y cambios de aceite)
6. Vender productos
7. Resolver devoluciones y cambios
8. Registrar egresos
9. Hacer el arqueo y cerrar la caja
10. Revisar Kardex, auditoría y reportes
```

No todos los pasos ocurren todos los días, pero el orden muestra la dependencia entre módulos: sin caja abierta no se cobra; sin stock no se completa un cambio de aceite; sin asistencia no se puede asignar personal a un ticket.

### 2.2 Tickets en dos etapas

Los servicios de lavado y cambio de aceite usan **tickets en dos etapas**:

| Etapa | Qué significa | Efecto en caja | Efecto en stock |
|---|---|---|---|
| *Pendiente* | El vehículo fue recibido y se registró el trabajo, pero aún no se cobró. | No genera movimiento. | No descuenta stock (el cambio de aceite solo valida topes). |
| *Confirmado* | El trabajo terminó y se cobró. | Registra el ingreso en la caja activa. | El cambio de aceite descuenta stock y registra salida de Kardex. |

> ⚠️ **Atención:** un ticket *pendiente* no es un ingreso. El dinero solo entra al sistema cuando el ticket se confirma y se registran sus líneas de pago.

### 2.3 La caja es el corazón del cobro

- Solo puede existir **una caja abierta** a la vez.
- Abrir caja requiere un **monto inicial** mayor que cero.
- Las ventas, confirmaciones de tickets, devoluciones, egresos y la recepción de compras **con pago desde caja** trabajan contra la caja activa.
- Si no hay caja abierta, el sistema bloquea el cobro y muestra un aviso con acceso directo a **Caja**.
- El cierre exige un **arqueo**: se compara el efectivo esperado por el sistema con el efectivo contado físicamente.

### 2.4 El stock solo se mueve por operaciones

Nadie edita el stock a mano como si fuera un campo de texto. El stock cambia únicamente por operaciones registradas:

| Operación | Efecto |
|---|---|
| Venta de productos | Descuenta stock y registra salida de Kardex. |
| Confirmación de cambio de aceite | Descuenta stock y registra salida de Kardex. |
| Recepción de compra | Suma stock y registra entrada de Kardex. |
| Devolución de venta | Reingresa stock y registra entrada de Kardex. |
| Ajuste de inventario | Suma o resta según el conteo y registra el movimiento. |
| Anulación de venta | Devuelve el stock vendido. |
| Anulación de compra recibida | Retira el stock ingresado, si aún está disponible. |
| Reposición rápida desde Productos | Suma stock y registra una entrada de inventario. |
| Carrito de cotización | **No mueve stock.** |

> 📌 **Nota:** el **Kardex** es la historia oficial de esos movimientos. Si hay una diferencia, se investiga en el Kardex y en la auditoría, no se corrige borrando registros.

### 2.5 Pagos por líneas

El sistema no usa una sola columna “método de pago” por documento. Cada cobro se registra en **una o varias líneas de pago**:

- **Pago simple:** una línea con el método elegido.
- **Pago mixto:** dos o más líneas cuya suma debe igualar el total.

Los métodos disponibles se administran en **Métodos de pago** (capítulo 12). Uno de ellos debe estar marcado como **efectivo físico**; ese método es el que alimenta el arqueo de caja.

> ⚠️ **Atención:** si la suma de las líneas no coincide con el total, el sistema rechaza el cobro. No se puede “dejar pendiente” la diferencia.

### 2.6 Quién puede hacer qué

El sistema usa roles y permisos:

| Rol | Alcance general |
|---|---|
| **Administrador** | Acceso total: configuración, operación, caja, reportes, auditoría y publicación del sitio. |
| **Vendedor** | Operación: ventas, lavados, cambios de aceite, devoluciones, caja chica, egresos, clientes, vehículos y tipos de vehículo. |
| **Cliente** | Solo la zona pública de cliente: su panel, sus vehículos y su carrito. |

Los roles personalizados pueden combinar permisos. La matriz completa está en el **Anexo A**.

### 2.7 Estados que debe reconocer

| Documento | Estados posibles |
|---|---|
| Lavado | *pendiente* → *confirmado* |
| Cambio de aceite | *pendiente* → *confirmado* |
| Venta | registrada → anulada (se elimina el registro y se devuelve stock; solo si no tiene devoluciones) |
| Compra | *borrador* → *recibida* / *anulada* |
| Caja | *abierta* → *cerrada* |
| Ajuste | registrado (no se edita) |

### 2.8 Reglas de oro

> ✅ **Buenas prácticas**
>
> 1. Registre la asistencia antes de asignar trabajadores a un ticket.
> 2. Abra la caja al iniciar el día y ciérrela al terminar, sin dejarla abierta de un día para otro.
> 3. No confirme un ticket sin haber cobrado.
> 4. No anule una venta para “corregirla” si ya tiene devoluciones: use el módulo de devoluciones.
> 5. Revise el Kardex cuando un stock no cuadre.
> 6. Use datos reales en la operación y datos demo en las capacitaciones.

> **📷 FIGURA 2.1 — Ciclo completo de una operación**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/02-01-ciclo-operacion.png`
> - **Qué debe mostrar:** el recorrido desde la asistencia y la apertura de caja hasta el cierre y los reportes.
> - **Resaltar:** las etapas de caja, stock y atención.
> - **Texto alternativo:** Diagrama del ciclo operativo diario del carwash.

---

## Capítulo 3 — Acceso al panel

**Para qué sirve:** ingresar, salir y recuperar el acceso al panel sin errores.

**Quién puede usarlo:** usuarios con cuenta del local (Administrador, Vendedor y roles personalizados).

**Antes de empezar:** tenga su correo y contraseña. Si es su primer ingreso, el Administrador debe haber creado su usuario.

### 3.1 Requisitos

- Navegador actualizado (Chrome, Edge, Firefox o Safari).
- Conexión a internet o a la red donde esté publicado el sistema.
- Resolución mínima recomendada: 1280 × 720 en escritorio. El panel también funciona en tableta y móvil.
- Cookies y JavaScript habilitados.

### 3.2 Iniciar sesión

1. Abra la dirección del sistema y agregue `/login` al final. Ejemplo: `https://su-dominio.com/login`.
2. En **Correo electrónico**, ingrese su correo del local.
3. En **Contraseña**, ingrese su contraseña.
4. Haga clic en **Iniciar sesión**.

Si las credenciales son correctas, el sistema abre el **Dashboard**. Si su usuario tiene rol Cliente, el sistema lo envía a su panel de cliente, no al panel operativo.

> 📌 **Nota:** el correo no distingue mayúsculas de minúsculas; la contraseña sí.

> **📷 FIGURA 3.1 — Pantalla de inicio de sesión del panel**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/03-01-inicio-sesion.png`
> - **Qué debe mostrar:** formulario completo con correo, contraseña y botón **Iniciar sesión**.
> - **Resaltar:** los dos campos y el botón.
> - **Texto alternativo:** Formulario de inicio de sesión del panel administrativo.

### 3.3 Si no puede ingresar

| Situación | Qué ocurre | Qué hacer |
|---|---|---|
| Correo o contraseña incorrectos | El sistema muestra un mensaje genérico de credenciales inválidas. | Verifique mayúsculas, espacios y la contraseña. |
| Cuenta inactiva | El acceso se rechaza aunque la contraseña sea correcta. | Pida a un Administrador que reactive su usuario en **Usuarios**. |
| Varios intentos fallidos | La cuenta se bloquea temporalmente. | Espere el tiempo indicado en pantalla o pida al Administrador que restablezca el acceso. |
| Sesión vencida | El sistema lo devuelve al inicio de sesión. | Vuelva a ingresar. |
| Error 403 | Su usuario no tiene el permiso del módulo. | Solicite el permiso al Administrador. |
| Error 429 | Hizo demasiadas solicitudes en poco tiempo. | Espere un minuto y reintente. |

**Bloqueo por intentos:** después de **5 intentos fallidos**, la cuenta se bloquea **15 minutos**. Si se siguen acumulando fallos, el bloqueo puede extenderse hasta **60 minutos**.

> ⚠️ **Atención:** no comparta su usuario. La auditoría registra las acciones con el usuario que inició sesión, no con la persona física que está frente a la computadora.

### 3.4 Restablecer la contraseña

El panel operativo **no tiene autoservicio de recuperación**. Si olvidó su contraseña:

1. Pida a un Administrador que ingrese a **Usuarios**.
2. El Administrador debe editar su usuario y asignar una contraseña nueva.
3. Ingrese con la contraseña temporal y cámbiela por una propia.

La contraseña debe tener **al menos 12 caracteres** y no puede ser una contraseña común como `admin123` o `carwash123`.

> 💡 **Consejo:** use una frase larga y fácil de recordar, con mayúsculas, números y un símbolo.

### 3.5 Cerrar sesión

1. Abra el menú de usuario en la barra superior.
2. Haga clic en **Cerrar sesión**.

El sistema invalida la sesión y registra el cierre en la auditoría. Si usa una computadora compartida, cierre siempre la sesión antes de retirarse.

### 3.6 Acceso de clientes

Los clientes no usan `/login`. Su acceso está en:

- **Iniciar sesión de cliente:** `/cuenta/login`.
- **Registro:** `/cuenta/registro`.
- **Recuperación:** `/cuenta/recuperacion`.

El acceso de cliente se explica en el capítulo 31.

> **📷 FIGURA 3.2 — Bloqueo por intentos fallidos**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/03-02-bloqueo-intentos.png`
> - **Qué debe mostrar:** aviso de bloqueo temporal con el tiempo restante.
> - **Resaltar:** el mensaje y el tiempo de espera.
> - **Texto alternativo:** Aviso de bloqueo temporal por intentos fallidos.

---

## Capítulo 4 — La interfaz del panel

**Para qué sirve:** orientarse en cualquier pantalla y reconocer los controles que se repiten en todo el sistema.

**Quién puede usarlo:** todo el personal con acceso al panel.

### 4.1 Estructura de la pantalla

Todas las pantallas del panel comparten esta estructura:

1. **Barra superior:** identificación del sistema, menú de usuario, acceso al modo oscuro y cierre de sesión.
2. **Menú lateral (escritorio):** grupos de módulos según los permisos del usuario.
3. **Área de contenido:** listado, formulario o detalle del módulo.
4. **Pie o zona de acciones:** botones de guardar, cancelar, imprimir o exportar, según la pantalla.

### 4.2 Navegación

El menú lateral se organiza en grupos:

| Grupo | Contenido |
|---|---|
| Dashboard | Pantalla de indicadores. |
| Caja | Caja General o Caja Chica, según el permiso. |
| Gestión de Ventas | Ventas, Lavados y Cambio de Aceite. |
| Gestión de usuarios | Usuarios, Roles, Trabajadores y Asistencia. |
| Gestión de productos | Productos, Categorías y Marcas. |
| Gestión Administrativa | Tipos de vehículo, Servicios, Clientes, Vehículos, Métodos de pago, Proveedores, Ajustes y Compras. |
| IA operativa | Pronóstico y dotación. |
| Sitio web | Editor del sitio y vitrina. |
| Auditoría | Kardex, Acciones y Reportes. |

Solo se muestran los grupos y enlaces para los que el usuario tiene permiso.

En **móvil**, el menú se abre con el botón de menú y se muestra como un panel deslizante. Los listados cambian de tabla a tarjetas para facilitar la lectura.

> **📷 FIGURA 4.1 — Pantalla principal en escritorio**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/04-01-panel-escritorio.png`
> - **Qué debe mostrar:** barra superior, menú lateral desplegado y área de contenido del Dashboard.
> - **Resaltar:** menú lateral, barra superior y zona de contenido.
> - **Texto alternativo:** Estructura general del panel administrativo en escritorio.

> **📷 FIGURA 4.2 — Menú y listado en móvil**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/04-02-panel-movil.png`
> - **Qué debe mostrar:** menú deslizante y un listado en formato de tarjetas.
> - **Resaltar:** botón de menú y tarjeta de registro.
> - **Texto alternativo:** Panel administrativo adaptado a pantalla móvil.

### 4.3 El Dashboard como punto de partida

Al ingresar, el sistema muestra el **Dashboard**. Allí se ven los indicadores del día y del periodo, los ingresos por día, la distribución por método de pago, los productos más vendidos, el stock bajo y un resumen operativo. La interpretación detallada está en el capítulo 27.

### 4.4 Patrones comunes de las pantallas

#### Buscador y filtros

- El buscador acepta texto libre: nombre, documento, placa, correlativo o descripción, según el módulo.
- El botón **Filtros** abre un panel con campos adicionales: fechas, estado, usuario, método de pago, montos, etc.
- Los filtros se pueden combinar.
- **Limpiar filtros** devuelve el listado a su estado inicial.
- Los filtros activos se muestran como etiquetas sobre el listado para saber qué está aplicado.
- En muchos listados, cambiar un filtro actualiza los resultados automáticamente.

#### Listados, paginación y orden

- Los listados muestran **10 registros por página**.
- Use los controles de paginación para avanzar o retroceder.
- La columna **Orden** permite ordenar por fecha, nombre, total o stock, según el módulo.
- En escritorio se muestra una tabla; en móvil, tarjetas con los datos principales.

#### Acciones por registro

Según el módulo y el permiso, cada fila ofrece:

- **Ver** o abrir el detalle.
- **Editar**.
- **Activar** / **Inactivar**.
- **Eliminar**.
- **Imprimir ticket**.
- **Registrar devolución**.

Las acciones destructivas piden confirmación y explican su efecto.

#### Modales y avisos

- Los formularios cortos se abren en **modales** (por ejemplo, actualizar stock o registrar un egreso).
- Las confirmaciones usan un cuadro de diálogo con el botón de acción en rojo cuando la operación es irreversible.
- Los resultados se muestran como avisos verdes (éxito), rojos (error), amarillos (advertencia) o azules (información).

#### Modo oscuro

El botón de tema cambia entre modo claro y oscuro. La preferencia se conserva en el navegador. Las capturas del manual se hacen en modo claro, salvo una muestra comparativa.

> **📷 FIGURA 4.3 — Panel de filtros y filtros activos**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/04-03-filtros.png`
> - **Qué debe mostrar:** panel de filtros abierto y etiquetas de filtros activos.
> - **Resaltar:** botón **Filtros**, campos de fecha y botón **Limpiar filtros**.
> - **Texto alternativo:** Panel de filtros combinables de un listado.

### 4.5 Tickets e impresión

Los tickets de venta, lavado y cambio de aceite tienen una vista imprimible. Desde el detalle del documento, haga clic en **Ticket** o **Imprimir ticket**. Se abre una versión limpia, sin menú, pensada para impresora térmica o PDF.

> 💡 **Consejo:** configure la impresora en tamaño ticket (58 mm u 80 mm) y desactive encabezados y pies del navegador.

### 4.6 Exportaciones

Los reportes permiten:

- **Imprimir** la vista actual.
- **Exportar CSV** para abrir en Excel.
- **Exportar PDF** para archivar o enviar.

La exportación respeta los filtros aplicados en pantalla.

### 4.7 Buenas prácticas de uso

- Trabaje con una sola pestaña por operación para evitar envíos duplicados.
- No use el botón “Atrás” después de guardar; utilice los enlaces del sistema.
- Cierre los modales con **Cancelar** si no desea guardar.
- Verifique el estado del documento después de guardar.
- Si el sistema muestra “caja cerrada”, no insista: abra la caja o pida al Administrador que la abra.

> **📷 FIGURA 4.4 — Ticket imprimible**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/04-04-ticket.png`
> - **Qué debe mostrar:** ticket de venta o lavado con correlativo, fecha, detalle y total.
> - **Resaltar:** correlativo, total y botón de impresión.
> - **Texto alternativo:** Vista imprimible de un ticket del sistema.

---

# PARTE II — PREPARAR EL SISTEMA (DATOS MAESTROS)

> **Idea de la parte:** antes de operar, el sistema necesita sus catálogos. Esta parte se presenta en el orden recomendado para una implementación nueva: accesos, personal, servicios, productos, pagos, proveedores y clientes.

## Capítulo 5 — Usuarios y roles

**Para qué sirve:** crear las cuentas de acceso al panel y definir qué puede hacer cada una.

**Quién puede usarlo:** Administrador (`acceso-usuarios` y `acceso-roles`).

**Antes de empezar:** defina qué personas necesitan acceso y con qué responsabilidad.

### 5.1 Usuario no es lo mismo que trabajador

- Un **usuario** es una cuenta para entrar al sistema. Tiene correo, contraseña y rol.
- Un **trabajador** es una persona que atiende vehículos. Tiene DNI, foto y pago diario, pero no necesariamente acceso al sistema.

Una persona puede ser trabajador y no tener usuario, o tener usuario sin aparecer en la lista de trabajadores.

### 5.2 Listado de usuarios

🧭 **Ruta:** **Gestión de usuarios → Usuarios**

El listado permite:

- Buscar por nombre o correo.
- Filtrar por rol y estado (activo/inactivo).
- Ordenar por nombre o último acceso.
- Ver el rol y el estado de cada cuenta.
- Activar o inactivar una cuenta.
- Editar o eliminar.

> **📷 FIGURA 5.1 — Listado de usuarios**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/05-01-usuarios-listado.png`
> - **Qué debe mostrar:** tabla de usuarios con nombre, correo, rol, estado y acciones.
> - **Resaltar:** filtros de rol/estado y botón **Nuevo usuario**.
> - **Texto alternativo:** Listado de usuarios del panel con filtros y acciones.

### 5.3 Crear un usuario

1. Haga clic en **Nuevo usuario**.
2. Complete los campos.
3. Seleccione el rol.
4. Haga clic en **Guardar**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Nombre de la persona. | Máximo 20 caracteres; solo letras y espacios. |
| Correo electrónico | Sí | Correo con el que iniciará sesión. | Formato válido y no repetido. |
| Contraseña | Sí | Contraseña inicial. | Mínimo 12 caracteres; no puede ser común. |
| Confirmar contraseña | Sí | Repetición de la contraseña. | Debe coincidir. |
| Rol | Sí | Perfil de permisos. | Solo roles asignables por su usuario. |

> 📌 **Nota:** el rol **Cliente** no se asigna desde el panel. Se crea automáticamente cuando una persona se registra en la web pública.

### 5.4 Editar, restablecer contraseña y activar/desactivar

- **Editar:** permite cambiar nombre, correo, rol y contraseña.
- **Restablecer contraseña:** deje el campo vacío para conservar la actual; escriba una nueva para cambiarla.
- **Activar/Inactivar:** una cuenta inactiva no puede iniciar sesión, pero conserva su historial.

> ⚠️ **Atención:** no puede cambiar su propio rol ni eliminarse a sí mismo. Tampoco puede quitarle el rol Administrador al último administrador activo.

### 5.5 Roles

🧭 **Ruta:** **Gestión de usuarios → Roles**

El listado muestra los roles, su descripción y la cantidad de permisos y usuarios. Desde aquí puede:

- Crear un rol.
- Editar sus permisos.
- Eliminar un rol sin usuarios asignados.

**Roles predefinidos:**

| Rol | Permisos principales |
|---|---|
| **Administrador** | Todos los permisos del sistema. Protegido: no se puede eliminar ni modificar. |
| **Vendedor** | Ventas, caja, egresos, clientes, tipos de vehículo y vehículos. |
| **Cliente** | Solo `acceso-cuenta`; se crea desde el registro público. |

**Crear un rol:**

1. Haga clic en **Nuevo rol**.
2. Escriba el nombre.
3. Marque al menos un permiso.
4. Guarde.

> 📌 **Nota:** un rol sin permisos no es útil y el sistema lo rechaza. El rol Administrador está protegido y no puede editarse.

### 5.6 Buenas prácticas de accesos

- Cree una cuenta por persona; no comparta usuarios.
- Asigne el mínimo permiso necesario.
- Desactive la cuenta cuando la persona deje el negocio; no la elimine si necesita conservar su historial.
- Revise periódicamente las cuentas inactivas y los roles personalizados.
- No use la cuenta Administrador para la operación diaria.

> **📷 FIGURA 5.2 — Formulario de creación de rol**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/05-02-rol-crear.png`
> - **Qué debe mostrar:** nombre del rol y lista de permisos agrupados.
> - **Resaltar:** nombre y al menos un permiso marcado.
> - **Texto alternativo:** Formulario para crear un rol con permisos.

---

## Capítulo 6 — Trabajadores

**Para qué sirve:** mantener el registro del personal que atiende los vehículos.

**Quién puede usarlo:** Administrador y roles con `acceso-trabajadores`.

**Antes de empezar:** tenga el DNI, nombres completos, teléfono y pago diario de cada trabajador.

### 6.1 Listado

🧭 **Ruta:** **Gestión de usuarios → Trabajadores**

Permite buscar por DNI o nombre, filtrar por estado, por asistencia del día y por rango de pago diario. En móvil se muestran tarjetas.

> **📷 FIGURA 6.1 — Listado de trabajadores**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/06-01-trabajadores-listado.png`
> - **Qué debe mostrar:** tabla con foto, nombre, DNI, pago diario y estado.
> - **Resaltar:** filtro de asistencia y botón **Nuevo trabajador**.
> - **Texto alternativo:** Listado de trabajadores con filtros de estado y asistencia.

### 6.2 Crear o editar un trabajador

1. Haga clic en **Nuevo trabajador**.
2. Ingrese el DNI. Puede usar la consulta automática para traer nombres.
3. Complete los datos.
4. Suba una foto (opcional).
5. Indique el pago diario.
6. Marque el estado.
7. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| DNI | Sí | Documento de identidad. | 8 dígitos; no repetido. |
| Nombres | Sí | Nombres del trabajador. | Solo letras. |
| Apellido paterno | Sí | Primer apellido. | Solo letras. |
| Apellido materno | Sí | Segundo apellido. | Solo letras. |
| Teléfono | No | Número de contacto. | 9 dígitos. |
| Foto | No | Fotografía del trabajador. | Imagen JPG, PNG o WebP; máximo 2 MB. |
| Pago diario | Sí | Jornal diario en soles. | Mayor que cero. |
| Estado | Sí | Activo o inactivo. | — |

> 💡 **Consejo:** la foto ayuda a identificar al personal en la bandeja de tickets y en los reportes.

### 6.3 Consulta automática de DNI

Al escribir el DNI, el sistema puede consultar una base externa y completar nombres y apellidos. Si la consulta falla o no encuentra el documento:

- El formulario **no se bloquea**.
- Complete los datos manualmente.
- Verifique que el DNI tenga 8 dígitos.

### 6.4 Activar, inactivar y eliminar

- **Inactivar:** el trabajador deja de aparecer como disponible para nuevos tickets, pero conserva su historial.
- **Eliminar:** solo se permite si el trabajador no tiene tickets asociados. Si tiene historial, el sistema bloquea el borrado.

> ⚠️ **Atención:** un trabajador inactivo no puede marcarse como asistente del día. Reactive su estado antes de asignarlo.

### 6.5 Relación con otros módulos

- **Asistencia:** solo los trabajadores activos aparecen en la marcación.
- **Lavados y cambios de aceite:** solo los trabajadores con asistencia del día pueden asignarse a un ticket.
- **Reportes de personal:** usan el pago diario y las asistencias para calcular el resumen de pago por jornal.

> **📷 FIGURA 6.2 — Formulario de trabajador**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/06-02-trabajador-formulario.png`
> - **Qué debe mostrar:** campos de DNI, nombres, teléfono, foto, pago diario y estado.
> - **Resaltar:** botón de consulta de DNI y campo de pago diario.
> - **Texto alternativo:** Formulario de alta de un trabajador.

---

## Capítulo 7 — Asistencia

**Para qué sirve:** registrar qué trabajadores asistieron cada día y a qué hora ingresaron. Es un requisito para asignarlos a los tickets.

**Quién puede usarlo:** Administrador y roles con `acceso-asistencia`.

**Antes de empezar:** los trabajadores deben estar creados y activos.

### 7.1 Calendario mensual

🧭 **Ruta:** **Gestión de usuarios → Asistencia**

La pantalla muestra un calendario del mes con un color por día según la cantidad de asistentes. Los controles permiten:

- Ver el mes anterior o siguiente.
- Seleccionar un día para consultar el detalle.
- Ver el resumen de asistentes y no asistentes.
- Ver la hora de entrada registrada.

> **📷 FIGURA 7.1 — Calendario de asistencia**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/07-01-asistencia-calendario.png`
> - **Qué debe mostrar:** calendario mensual con días coloreados y resumen del día.
> - **Resaltar:** navegación de mes y leyenda de colores.
> - **Texto alternativo:** Calendario mensual de asistencia del personal.

### 7.2 Marcar la asistencia del día

1. Abra el día actual.
2. Revise la lista de trabajadores activos.
3. Marque a quienes asistieron.
4. Ajuste la hora de entrada si es necesario.
5. Guarde.

El sistema registra la asistencia del día y actualiza el calendario.

> ⚠️ **Atención:** **solo se puede modificar la asistencia del día actual**. Las fechas pasadas son de solo consulta. Si olvidó marcar a alguien ayer, no podrá corregirlo desde esta pantalla; registre la incidencia por el canal definido por el negocio.

### 7.3 Por qué la asistencia es obligatoria

Al registrar o confirmar un lavado o un cambio de aceite, el sistema valida que los trabajadores asignados tengan asistencia del día. Si un trabajador no está marcado, no aparece como disponible o el sistema rechaza la asignación.

Flujo recomendado:

```
Marcar asistencia → Registrar ticket → Asignar trabajadores → Confirmar y cobrar
```

### 7.4 Consulta histórica

Al seleccionar una fecha pasada, el sistema muestra:

- Trabajadores asistentes.
- Hora de entrada.
- Trabajadores no asistentes.
- Total de activos y porcentaje de asistencia.

> 💡 **Consejo:** marque la asistencia al inicio del turno, antes de abrir la caja y registrar tickets.

> **📷 FIGURA 7.2 — Marcación del día**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/07-02-asistencia-marcar.png`
> - **Qué debe mostrar:** lista de trabajadores con casillas y hora de entrada.
> - **Resaltar:** botón de guardado y aviso de “solo hoy”.
> - **Texto alternativo:** Formulario para marcar la asistencia del día actual.

---

## Capítulo 8 — Tipos de vehículo

**Para qué sirve:** definir las categorías de vehículo que fijan el precio base del lavado.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-tipos-vehiculo`.

**Antes de empezar:** defina los precios base por tipo (auto, camioneta, moto, etc.).

### 8.1 Listado

🧭 **Ruta:** **Gestión Administrativa → Tipos de vehículo**

Permite buscar por nombre, filtrar por rango de precio y por uso (con o sin lavados). Muestra el precio base y si el tipo está en uso.

### 8.2 Crear o editar

1. Haga clic en **Nuevo tipo de vehículo**.
2. Ingrese el nombre.
3. Escriba una descripción opcional.
4. Defina el precio base del lavado.
5. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Categoría del vehículo. | Máximo 30 caracteres; letras y números. |
| Descripción | No | Detalle del tipo. | Máximo 100 caracteres. |
| Precio | Sí | Precio base del lavado. | Mayor que cero. |

### 8.3 Dónde se usa

- **Lavados:** el precio base del ticket se toma del tipo de vehículo.
- **Calculadora pública de tiempo:** el visitante elige el tipo para estimar la atención.
- **Reportes de lavados:** agrupan por tipo de vehículo.
- **IA operativa:** usa el tipo para estimar tiempos.

> ⚠️ **Atención:** no se puede eliminar un tipo de vehículo que tenga lavados asociados. Si ya no se usa, déjelo registrado para conservar el historial.

> **📷 FIGURA 8.1 — Tipos de vehículo**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/08-01-tipos-vehiculo.png`
> - **Qué debe mostrar:** listado con nombre, precio base y uso.
> - **Resaltar:** precio base y botón **Nuevo tipo de vehículo**.
> - **Texto alternativo:** Listado de tipos de vehículo con su precio base.

---

## Capítulo 9 — Servicios

**Para qué sirve:** mantener el catálogo de servicios que se agregan a un lavado y que se muestran en la web.

**Quién puede usarlo:** Administrador y roles con `acceso-servicios`.

**Antes de empezar:** defina los servicios, precios y si se cobran por unidad.

### 9.1 Listado

🧭 **Ruta:** **Gestión Administrativa → Servicios**

Permite buscar por nombre o descripción, filtrar por estado, por tipo de cobro (por unidad) y por rango de precio. Muestra si el servicio está activo y si tiene uso en lavados.

### 9.2 Crear o editar

1. Haga clic en **Nuevo servicio**.
2. Complete el nombre y la descripción.
3. Defina el precio.
4. Indique si se cobra **por unidad**.
5. Ajuste el orden de aparición.
6. Elija un icono e imagen para la web (opcional).
7. Marque el estado.
8. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Nombre del servicio. | Máximo 50 caracteres; letras y números. |
| Descripción | No | Detalle del servicio. | Máximo 100 caracteres. |
| Precio | Sí | Precio del servicio. | Mayor que cero. |
| Por unidad | No | Si el precio se multiplica por cantidad. | Sí/No. |
| Orden | No | Posición en la web y listados. | Número entero. |
| Icono | No | Icono para la vitrina. | Catálogo del sistema. |
| Imagen | No | Imagen del servicio. | JPG, PNG o WebP. |
| Activo | Sí | Visible y disponible. | Sí/No. |

### 9.3 Diferencia con el precio base

- El **tipo de vehículo** aporta el precio base del lavado.
- Los **servicios** se suman al precio base.
- Si un servicio es **por unidad**, el precio se multiplica por la cantidad indicada en el ticket.

### 9.4 Uso en la web

Los servicios activos aparecen en la página pública de servicios y en el modal de cada servicio. El orden y la imagen definen cómo se presentan.

> ⚠️ **Atención:** no se puede eliminar un servicio con lavados asociados. Inactívelo para que deje de ofrecerse sin perder el historial.

> **📷 FIGURA 9.1 — Catálogo de servicios**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/09-01-servicios-listado.png`
> - **Qué debe mostrar:** listado con precio, estado y uso.
> - **Resaltar:** filtros de estado y precio.
> - **Texto alternativo:** Listado de servicios del carwash con precios y estado.

---

## Capítulo 10 — Categorías y marcas

**Para qué sirve:** ordenar el catálogo de productos y controlar qué se muestra en la vitrina web.

**Quién puede usarlo:** Administrador y roles con `acceso-inventario`.

### 10.1 Categorías

🧭 **Ruta:** **Gestión de productos → Categorías**

Cada categoría agrupa productos y se muestra como un mosaico en la web.

**Crear una categoría:**

1. Haga clic en **Nueva categoría**.
2. Ingrese el nombre.
3. Agregue una descripción opcional.
4. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Nombre de la categoría. | Único; solo letras. |
| Descripción | No | Detalle de la categoría. | Máximo 100 caracteres. |

La categoría se crea con un contador de productos en cero. El contador se actualiza cuando se asignan productos.

> 📌 **Nota:** la visibilidad web, el icono, la imagen y el orden de las categorías se administran en **Sitio web → Vitrina** (capítulo 29).

### 10.2 Marcas

🧭 **Ruta:** **Gestión de productos → Marcas**

**Crear una marca:**

1. Haga clic en **Nueva marca**.
2. Ingrese el nombre.
3. Agregue una descripción opcional.
4. Suba el logotipo (opcional).
5. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Nombre de la marca. | Único; solo letras. |
| Descripción | No | Detalle de la marca. | Máximo 100 caracteres. |
| Foto | No | Logotipo de la marca. | JPG, PNG o WebP; máximo 2 MB. |

### 10.3 Borrado y visibilidad

- No se puede eliminar una categoría o marca que tenga productos asociados.
- La visibilidad en la web se controla desde la vitrina.
- Una categoría o marca oculta sigue existiendo para el panel y los reportes, pero no se muestra al visitante.

> **📷 FIGURA 10.1 — Categorías y marcas**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/10-01-categorias-marcas.png`
> - **Qué debe mostrar:** listado de categorías con contador de productos y listado de marcas con logotipo.
> - **Resaltar:** contador de productos y estado web.
> - **Texto alternativo:** Listados de categorías y marcas del catálogo.

---

## Capítulo 11 — Productos

**Para qué sirve:** mantener el catálogo de productos comerciales y de consumo interno, con su precio, costo y stock.

**Quién puede usarlo:** Administrador y roles con `acceso-inventario`.

**Antes de empezar:** deben existir las categorías y marcas que usará.

### 11.1 Listado y filtros

🧭 **Ruta:** **Gestión de productos → Productos**

El listado permite:

- Buscar por nombre o descripción.
- Filtrar por categoría, marca, estado, destino y situación de stock.
- Ordenar por nombre o stock.
- Ver la alerta de stock bajo o agotado.
- Distinguir productos **comerciales** de productos de **consumo interno**.
- Actualizar el stock desde el propio listado.
- Activar o inactivar un producto.

> **📷 FIGURA 11.1 — Listado de productos**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/11-01-productos-listado.png`
> - **Qué debe mostrar:** tabla con producto, categoría, marca, destino, stock, precio y estado.
> - **Resaltar:** badge de stock bajo y botón **Stock**.
> - **Texto alternativo:** Listado de productos con indicadores de stock y destino.

### 11.2 Crear un producto

1. Haga clic en **Nuevo producto**.
2. Complete nombre y descripción.
3. Seleccione categoría y marca.
4. Elija el destino: **Comercial** o **Consumo interno**.
5. Ingrese el costo y el precio de venta.
6. Suba una foto (opcional).
7. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Nombre del producto. | Máximo 150 caracteres; sin caracteres especiales. |
| Descripción | No | Detalle del producto. | Máximo 100 caracteres. |
| Categoría | Sí | Categoría del catálogo. | Debe existir. |
| Marca | Sí | Marca del producto. | Debe existir. |
| Destino | Sí | Comercial o consumo interno. | Valor válido. |
| Precio de compra | No | Costo unitario. | Mayor o igual a cero. |
| Precio de venta | Sí (comercial) | Precio al público. | Mayor que cero y mayor que el costo si el costo es mayor que cero. |
| Foto | No | Imagen del producto. | JPG, PNG o WebP; máximo 2 MB. |

> 📌 **Nota:** el producto nace con **stock 0**. El stock inicial se carga con una compra o un ajuste de inventario, no editando un campo.

### 11.3 Destino: comercial o consumo interno

- **Comercial:** se vende en **Ventas** y se usa en **Cambio de aceite**. Aparece en la web.
- **Consumo interno:** es un insumo de operación (por ejemplo, insumos de lavado). **No se puede vender ni usar en cambios de aceite**; solo se descuenta mediante **Ajustes de inventario** (tipo consumo interno). Puede registrarse sin precio de venta.

El destino no es solo informativo: el sistema bloquea la venta y el uso en tickets de un producto marcado como consumo interno.

### 11.4 Regla de precios

El precio de venta debe ser **mayor que el costo** cuando el costo es mayor que cero. Si una compra posterior deja el costo por encima del precio de venta, el sistema marca el producto con **precio incoherente** para que se revise.

> ⚠️ **Atención:** no venda por debajo del costo sin una decisión comercial consciente. El sistema lo permite, pero lo señala para revisión.

### 11.5 Actualizar stock desde el listado

1. Localice el producto.
2. Haga clic en **Stock**.
3. Ingrese la cantidad adicional.
4. Confirme.

El sistema suma la cantidad, actualiza el inventario y registra una **entrada de inventario** en el Kardex. Esta reposición es provisional; el abastecimiento formal se registra en **Compras**.

> 💡 **Consejo:** use la reposición rápida solo para corregir una diferencia operativa. Para compras reales, use **Compras** y reciba la mercadería.

### 11.6 Alertas de stock

El sistema muestra:

- **Sin stock:** cuando el stock es cero o negativo.
- **Stock bajo:** cuando se ha consumido al menos el 75 % del inventario del ciclo vigente.
- **Precio incoherente:** cuando el costo supera el precio de venta.

### 11.7 Activar, inactivar y eliminar

- **Inactivar:** el producto deja de venderse y de aparecer en la web, pero conserva su historial.
- **Eliminar:** solo si no tiene movimientos. Si tiene ventas, compras o Kardex, el sistema bloquea el borrado.

> **📷 FIGURA 11.2 — Formulario de producto**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/11-02-producto-formulario.png`
> - **Qué debe mostrar:** campos de nombre, categoría, marca, destino, costos, precio y foto.
> - **Resaltar:** selector de destino y regla de precio.
> - **Texto alternativo:** Formulario de alta de producto con destino y precios.

> **📷 FIGURA 11.3 — Modal de actualización de stock**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/11-03-stock-modal.png`
> - **Qué debe mostrar:** stock actual, cantidad adicional y botón de confirmación.
> - **Resaltar:** campo de cantidad y aviso de reposición.
> - **Texto alternativo:** Modal para actualizar el stock de un producto.

---

## Capítulo 12 — Métodos de pago

**Para qué sirve:** definir las formas de cobro que se ofrecen y cuál representa el efectivo físico.

**Quién puede usarlo:** Administrador y roles con `acceso-metodos-pago`.

### 12.1 Listado

🧭 **Ruta:** **Gestión Administrativa → Métodos de pago**

Muestra el nombre, código, orden, estado y si el método es efectivo físico. Permite filtrar por estado, por método efectivo y por uso en pagos.

### 12.2 Crear o editar

1. Haga clic en **Nuevo método de pago**.
2. Ingrese el nombre visible (por ejemplo, **Yape**).
3. Defina el código interno (minúsculas, números y guion bajo).
4. Indique el orden de aparición.
5. Marque si es **efectivo**.
6. Marque el estado.
7. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Nombre | Sí | Texto que ve el cajero. | Máximo 50 caracteres. |
| Código | Sí | Identificador interno. | Minúsculas, números y `_`; único. |
| Orden | No | Posición en los formularios. | Número entero. |
| Es efectivo | No | Si el dinero es físico. | Solo un método puede tenerlo. |
| Activo | No | Disponible para cobrar. | Sí/No. |

### 12.3 Regla del efectivo físico

Solo **un** método puede estar marcado como efectivo. Si marca otro, el sistema desmarca el anterior. Ese método es el que el arqueo compara contra el dinero contado.

> ⚠️ **Atención:** si marca un método equivocado como efectivo, el arqueo de caja dará diferencias. Verifique esta configuración antes de operar.

### 12.4 Desactivar en lugar de eliminar

- **Inactivar:** el método deja de aparecer en los formularios de cobro, pero los pagos históricos se conservan.
- **Eliminar:** solo se permite si el método no tiene pagos asociados.

### 12.5 Impacto en otros módulos

- **Ventas, lavados y cambios:** muestran los métodos activos.
- **Caja:** agrupa los ingresos por método.
- **Arqueo:** usa el método efectivo para calcular el efectivo esperado.
- **Dashboard y reportes:** agrupan por método y usan el nombre configurado.

> **📷 FIGURA 12.1 — Métodos de pago**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/12-01-metodos-pago.png`
> - **Qué debe mostrar:** listado con nombre, código, efectivo, orden y estado.
> - **Resaltar:** badge de efectivo físico y botón de nuevo método.
> - **Texto alternativo:** Listado de métodos de pago con configuración de efectivo.

---

## Capítulo 13 — Proveedores

**Para qué sirve:** mantener a las empresas a las que se les compra mercadería.

**Quién puede usarlo:** Administrador y roles con `acceso-proveedores`.

### 13.1 Listado

🧭 **Ruta:** **Gestión Administrativa → Proveedores**

Permite buscar por RUC o razón social, filtrar por estado y ordenar por nombre. Muestra si el proveedor está activo y si tiene compras.

### 13.2 Crear o editar

1. Haga clic en **Nuevo proveedor**.
2. Ingrese el RUC.
3. Complete la razón social.
4. Agregue dirección, estado tributario y condición (opcional).
5. Marque el estado.
6. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| RUC | Sí | Documento tributario. | 11 dígitos; único; prefijo válido. |
| Razón social | Sí | Nombre de la empresa. | Máximo 150 caracteres. |
| Dirección | No | Domicilio fiscal o comercial. | Máximo 200 caracteres. |
| Estado tributario | No | Situación tributaria. | Texto. |
| Condición | No | Condición del contribuyente. | Texto. |
| Estado | Sí | Activo o inactivo. | — |

### 13.3 Uso y borrado

- Los proveedores activos aparecen al crear una compra.
- El reporte **Compras por proveedor** usa esta ficha.
- No se puede eliminar un proveedor con compras registradas. Inactívelo.

> **📷 FIGURA 13.1 — Proveedores**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/13-01-proveedores.png`
> - **Qué debe mostrar:** listado con RUC, razón social, estado y compras.
> - **Resaltar:** filtro de estado y botón **Nuevo proveedor**.
> - **Texto alternativo:** Listado de proveedores con RUC y estado.

---

## Capítulo 14 — Clientes y vehículos

**Para qué sirve:** mantener la ficha de quien recibe el servicio y de su vehículo, y consultar su frecuencia de atención.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-clientes` y `acceso-vehiculos`.

### 14.1 Clientes

🧭 **Ruta:** **Gestión Administrativa → Clientes**

**Listado:**

- Buscar por nombre, DNI o teléfono.
- Filtrar por estado.
- Ver el resumen de lavados y de cambios de aceite con el botón correspondiente.
- Crear, editar y eliminar.

**Crear un cliente:**

1. Haga clic en **Nuevo cliente**.
2. Ingrese el DNI. Puede usar la consulta automática.
3. Complete nombres y apellidos.
4. Ingrese el teléfono.
5. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| DNI | No | Documento de identidad. | 8 dígitos; único si se ingresa. |
| Nombre | Sí | Nombres del cliente. | Máximo 50 caracteres; solo letras. |
| Apellido paterno | No | Primer apellido. | Solo letras. |
| Apellido materno | No | Segundo apellido. | Solo letras. |
| Teléfono | No | Número de contacto. | 9 dígitos. |

> 📌 **Nota:** el DNI es opcional, pero si se ingresa debe ser único. Dos clientes no pueden compartir el mismo DNI.

**Resumen de frecuencia:**

- **Lavados:** total de lavados confirmados, último lavado y vehículos atendidos.
- **Cambios de aceite:** total de cambios confirmados, último cambio y vehículos atendidos.

> **📷 FIGURA 14.1 — Clientes y resumen de frecuencia**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/14-01-clientes.png`
> - **Qué debe mostrar:** listado de clientes y modal de resumen de lavados.
> - **Resaltar:** botón de resumen y datos de frecuencia.
> - **Texto alternativo:** Listado de clientes y modal con el resumen de lavados.

### 14.2 Vehículos

🧭 **Ruta:** **Gestión Administrativa → Vehículos**

La **placa** es el identificador principal del vehículo. El vehículo pertenece a un cliente.

**Crear un vehículo:**

1. Haga clic en **Nuevo vehículo**.
2. Ingrese la placa. Puede usar la consulta automática.
3. Ingrese el DNI del dueño o los datos del cliente.
4. Complete marca, modelo, serie, color, motor y VIN.
5. Guarde.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Placa | Sí | Identificador del vehículo. | 6 a 7 caracteres alfanuméricos; única. |
| DNI del dueño | No | Documento del cliente. | 8 dígitos. |
| Nombre del cliente | Sí | Dueño o responsable. | Solo letras. |
| Teléfono | No | Contacto del cliente. | 9 dígitos. |
| Marca | No | Marca del vehículo. | Texto. |
| Modelo | No | Modelo del vehículo. | Texto. |
| Serie | No | Serie o chasis. | Texto y guiones. |
| Color | No | Color del vehículo. | Solo letras. |
| Motor | No | Número de motor. | Texto y guiones. |
| VIN | No | Número VIN. | Único si se ingresa. |

### 14.3 Alta implícita desde los tickets

Al registrar un lavado o un cambio de aceite:

- Si la placa no existe, el sistema crea el vehículo.
- Si el DNI no existe, crea el cliente.
- Si el vehículo ya existe, lo reutiliza y valida que los datos del dueño coincidan.
- Si la placa existe con otro dueño, el sistema rechaza los datos inconsistentes.

Esto permite atender rápido sin salir a crear el cliente y el vehículo por separado.

### 14.4 Consulta de placa y DNI

Las consultas externas son **resilientes**: si el servicio no responde, el formulario sigue funcionando y los datos se completan a mano. Nunca dependa de la consulta para guardar.

### 14.5 Borrado y relación con el historial

- No se puede eliminar un cliente con ventas, lavados o cambios asociados.
- No se puede eliminar un vehículo con tickets asociados.
- El historial por vehículo se consulta en **Reportes → Historial por vehículo**.

> **📷 FIGURA 14.2 — Formulario de vehículo**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/14-02-vehiculo-formulario.png`
> - **Qué debe mostrar:** placa, datos del dueño, marca, modelo, serie, color, motor y VIN.
> - **Resaltar:** botón de consulta de placa y campo VIN.
> - **Texto alternativo:** Formulario de alta de vehículo con datos del dueño.

---

# PARTE III — OPERACIÓN DIARIA

> **Orden confirmado (stock primero):** caja → compras → ajustes → lavados → cambios de aceite → ventas → devoluciones → egresos → cierre. Así el inventario queda disponible antes de atender servicios y vender productos.

## Capítulo 15 — Apertura de caja

**Para qué sirve:** habilitar el cobro y los movimientos de dinero del día.

**Quién puede usarlo:** roles con `acceso-caja`. Abrir y cerrar requiere `gestionar-caja`.

**Antes de empezar:** tenga el monto inicial en efectivo y confirme la fecha de operación.

### 15.1 Caja General y Caja Chica

El módulo de caja tiene dos vistas sobre la misma sesión:

- **Caja General:** muestra el resumen completo, ingresos por método, egresos, balance y arqueo. Requiere el permiso `ver-resumen-caja`.
- **Caja Chica:** muestra el estado y los totales operativos, y permite registrar egresos si se tiene el permiso. Es la vista del Vendedor.

> 📌 **Nota:** ambas vistas trabajan sobre la **misma caja activa**. No son cajas distintas.

### 15.2 Abrir la caja

1. Ingrese a **Caja**.
2. Si no hay una caja abierta, haga clic en **Iniciar Caja**.
3. Ingrese el **Monto Inicial (S/)**.
4. Confirme.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Monto Inicial | Sí | Efectivo con el que se abre la caja. | Mayor que cero; máximo S/ 10,000.00. |

El sistema registra la apertura con fecha, hora y usuario.

### 15.3 Reglas de apertura

- No se permite abrir una caja si ya hay otra abierta.
- El monto inicial debe ser mayor que cero.
- El tope operativo es de **S/ 10,000.00**.
- La apertura queda registrada en la auditoría.

### 15.4 Qué se habilita al abrir

Con la caja abierta se puede:

- Confirmar y cobrar lavados.
- Confirmar y cobrar cambios de aceite.
- Registrar ventas de mostrador.
- Recibir compras con pago desde caja.
- Registrar devoluciones y cambios.
- Registrar egresos.
- Anular compras recibidas con reversión.

> ⚠️ **Atención:** si intenta cualquiera de estas operaciones sin caja abierta, el sistema muestra el aviso **Caja Cerrada** y un enlace a **Caja**. La operación no se guarda.

### 15.5 Qué ve el Vendedor

En **Caja Chica** el Vendedor ve:

- Estado de la caja (abierta o cerrada).
- Monto inicial.
- Acumulado de ingresos y egresos.
- Botón para registrar egreso, si tiene permiso.
- Aviso de que un Administrador debe aperturar la caja.

No ve el detalle completo de ingresos, métodos, balance ni arqueo.

> **📷 FIGURA 15.1 — Apertura de caja**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/15-01-abrir-caja.png`
> - **Qué debe mostrar:** modal **Iniciar Caja** con el campo de monto inicial.
> - **Resaltar:** campo de monto y botón de confirmación.
> - **Texto alternativo:** Modal para aperturar la caja con monto inicial.

> **📷 FIGURA 15.2 — Caja General abierta**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/15-02-caja-general.png`
> - **Qué debe mostrar:** resumen con monto inicial, ingresos, egresos y balance.
> - **Resaltar:** botones **Registrar egreso** y **Cerrar Caja**.
> - **Texto alternativo:** Panel de Caja General con el resumen de la caja activa.

---

## Capítulo 16 — Compras y recepción de mercadería

**Para qué sirve:** reponer inventario y registrar el gasto de la mercadería.

**Quién puede usarlo:** Administrador y roles con `acceso-compras`.

**Antes de empezar:** deben existir el proveedor y los productos.

### 16.1 Estados de una compra

| Estado | Qué significa | Efecto |
|---|---|---|
| *Borrador* | La compra está en preparación. | No mueve stock, caja ni Kardex. |
| *Recibida* | La mercadería ingresó al almacén. | Suma stock, registra Kardex y, si se paga desde caja, genera egreso. |
| *Anulada* | La compra se anuló. | Si estaba recibida, revierte stock y caja. |

### 16.2 Crear un borrador

🧭 **Ruta:** **Gestión Administrativa → Compras → Nueva compra**

1. Seleccione el proveedor.
2. Indique la fecha de la compra.
3. Seleccione el tipo de documento.
4. Ingrese el número de documento.
5. Agregue los productos y cantidades.
6. Revise costos y totales.
7. Agregue observaciones (opcional).
8. Haga clic en **Guardar compra como borrador**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Proveedor | Sí | Empresa proveedora. | Debe existir. |
| Fecha | Sí | Fecha de la compra. | Fecha válida. |
| Tipo de documento | Sí | Factura, boleta, ticket, nota de venta, guía de remisión u otros. | Valor permitido. |
| Número de documento | Sí | Correlativo del comprobante. | Máximo 50 caracteres. |
| Observaciones | No | Notas de la compra. | Máximo 500 caracteres. |
| Productos | Sí | Al menos una línea. | Producto no repetido. |
| Cantidad | Sí | Unidades compradas. | Entero mayor que cero. |
| Costo unitario | Sí | Costo por unidad. | Mayor o igual a cero. |
| Destino | No | Comercial o consumo interno por línea. | Valor permitido. |

> 📌 **Nota:** el borrador no afecta el stock. Puede editarlo o eliminarlo mientras siga en ese estado.

### 16.3 Editar o eliminar un borrador

- **Editar:** abra la compra y use **Editar**. Solo se permite en *borrador*.
- **Eliminar:** solo se permite en *borrador*. Una compra recibida no se elimina; se anula con reversión.

### 16.4 Recibir una compra

1. Abra la compra en estado *borrador*.
2. Haga clic en **Recibir**.
3. Indique de dónde sale el pago:
   - **Desde caja:** requiere caja abierta y genera un egreso en caja.
   - **Fuera de caja:** la compra se recibe sin movimiento de caja.
4. Confirme.

Al recibir, el sistema:

- Suma el stock y actualiza el inventario.
- Registra una entrada de Kardex por cada producto.
- Actualiza el costo del producto.
- Marca **precio incoherente** si el nuevo costo supera el precio de venta.
- Genera el egreso de categoría **Compra / Abastecimiento** si el pago salió de caja.
- Asigna el correlativo `CMP-`.

> ⚠️ **Atención:** recibir una compra es irreversible. Si se equivocó, use **Anular (con reversión)**.

### 16.5 Anular un borrador

En el detalle del borrador, use **Anular**. La compra pasa a *anulada* sin mover stock ni caja.

### 16.6 Anular una compra recibida

1. Abra la compra en estado *recibida*.
2. Haga clic en **Anular (con reversión)**.
3. Confirme.

El sistema:

- Verifica que haya stock suficiente para retirar lo ingresado.
- Registra movimientos compensatorios en el Kardex.
- Registra un ingreso compensatorio (nota de crédito) en la caja activa.
- Marca la compra como *anulada*.

> ⚠️ **Atención:** la anulación con reversión exige caja abierta. Si parte del stock ya se vendió, el sistema rechaza la operación por stock insuficiente.

### 16.7 Listado, filtros y detalle

El listado permite filtrar por proveedor, estado, usuario, fechas y montos. El detalle muestra proveedor, documento, líneas, totales, usuario y estado.

> **📷 FIGURA 16.1 — Nueva compra**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/16-01-compra-crear.png`
> - **Qué debe mostrar:** proveedor, documento, fecha y tabla de productos.
> - **Resaltar:** botón **Guardar compra como borrador** y totales.
> - **Texto alternativo:** Formulario de registro de una compra en borrador.

> **📷 FIGURA 16.2 — Confirmación de recepción**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/16-02-compra-recibir.png`
> - **Qué debe mostrar:** diálogo que pregunta si el pago sale de caja o fuera de caja.
> - **Resaltar:** botones **Desde caja** y **Fuera de caja**.
> - **Texto alternativo:** Diálogo para elegir el origen del pago al recibir una compra.

---

## Capítulo 17 — Ajustes de inventario

**Para qué sirve:** corregir diferencias de stock con un registro trazable.

**Quién puede usarlo:** Administrador y roles con `acceso-ajustes`.

**Antes de empezar:** tenga el conteo físico o el sustento del ajuste.

### 17.1 Tipos de ajuste

| Tipo | Uso | Movimiento |
|---|---|---|
| **Ajuste positivo** | Se encontró más stock del registrado. | Entrada. |
| **Ajuste negativo** | Se encontró menos stock del registrado. | Salida. |
| **Daño** | Producto dañado, vencido o merma. | Salida. |
| **Conteo físico** | Reemplazo del stock por lo contado. | Entrada o salida según la diferencia. |
| **Consumo interno** | Insumo usado en la operación (por ejemplo, lavado). | Salida. |

### 17.2 Captura por stock final

El formulario no pide “cuánto sumar” o “cuánto restar”: pide el **stock final** que debe quedar. El sistema calcula la diferencia contra el stock real.

Ejemplo:

- Stock actual: 10.
- Usted contó: 7.
- Stock final ingresado: 7.
- Diferencia: −3.
- El sistema registra una salida de 3.

> 📌 **Nota:** el stock final no puede ser negativo.

### 17.3 Crear un ajuste

1. Ingrese a **Gestión Administrativa → Ajustes → Nuevo ajuste**.
2. Seleccione el tipo.
3. Agregue los productos.
4. Indique el stock final de cada uno.
5. Escriba el motivo cuando corresponda.
6. Agregue observaciones (opcional).
7. Haga clic en **Guardar ajuste**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Tipo | Sí | Uno de los cinco tipos. | Valor permitido. |
| Motivo | Según tipo | Explicación del ajuste. | Obligatorio para daño, consumo interno y conteo físico. |
| Observaciones | No | Notas adicionales. | Máximo 500 caracteres. |
| Productos | Sí | Al menos una línea. | Producto no repetido. |
| Stock final | Sí | Lo que debe quedar. | Entero mayor o igual a cero. |

### 17.4 Efectos

- Actualiza el stock y el inventario del producto.
- Registra un movimiento de Kardex (`AJU-`).
- Valoriza el movimiento al costo promedio.
- Queda asociado al usuario que lo registró.

### 17.5 Listado y detalle

El listado permite filtrar por tipo, usuario y fechas. El detalle muestra las líneas, el stock antes y después, y los movimientos generados.

> ⚠️ **Atención:** los ajustes **no se editan ni se eliminan**. Si se equivocó, registre un ajuste inverso y documente el motivo.

> **📷 FIGURA 17.1 — Nuevo ajuste de inventario**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/17-01-ajuste-crear.png`
> - **Qué debe mostrar:** selector de tipo, motivo y tabla de productos con stock final.
> - **Resaltar:** columna **Stock Final** y botón **Guardar ajuste**.
> - **Texto alternativo:** Formulario para registrar un ajuste de inventario por stock final.

---

## Capítulo 18 — Lavados

**Para qué sirve:** atender el servicio principal del negocio en dos etapas: recibir el vehículo y luego cobrar.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-ventas`.

**Antes de empezar:** debe haber trabajadores con asistencia del día y, para confirmar, caja abierta.

### 18.1 Concepto y estados

| Estado | Qué significa | Caja | Stock |
|---|---|---|---|
| *Pendiente* | Vehículo recibido, trabajo registrado, aún no cobrado. | No genera ingreso. | No mueve stock. |
| *Confirmado* | Trabajo terminado y cobrado. | Registra el ingreso. | No mueve stock. |

Los lavados **no descuentan productos**. Solo los cambios de aceite mueven stock.

### 18.2 Registrar un lavado pendiente

🧭 **Ruta:** **Gestión de Ventas → Lavados → Nuevo lavado**

1. Ingrese la placa.
2. Seleccione el tipo de vehículo.
3. Seleccione el nivel de suciedad.
4. Complete nombre, DNI y teléfono del cliente (opcional).
5. Confirme la fecha.
6. Suba una foto del vehículo (opcional).
7. Agregue los servicios.
8. Asigne al menos un trabajador con asistencia del día.
9. Haga clic en **Registrar lavado**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Placa | Sí | Identificador del vehículo. | 6 a 7 caracteres; única. |
| Tipo de vehículo | Sí | Define el precio base. | Debe existir. |
| Nivel de suciedad | Sí | Limpio, normal o muy sucio. | Valor permitido. |
| Nombre del cliente | No | Nombre del responsable. | Solo letras. |
| DNI | No | Documento del cliente. | 8 dígitos. |
| Teléfono | No | Contacto. | 9 dígitos. |
| Fecha | Sí | Fecha del servicio. | Fecha válida. |
| Foto | No | Foto del vehículo. | Imagen de hasta 5 MB. |
| Servicios | No | Servicios adicionales. | Deben existir. |
| Trabajadores | Sí | Al menos uno con asistencia hoy. | Asistencia validada. |

El precio estimado se calcula en el servidor: **precio base del tipo de vehículo + servicios**.

> 💡 **Consejo:** registre el ticket al recibir el vehículo, aunque el cliente pague al final. Así la cola de atención refleja la realidad.

### 18.3 Bandeja de pendientes

La bandeja muestra los tickets *pendientes* con:

- Orden de cola de atención.
- Tiempo estimado de atención.
- Placa, tipo de vehículo, cliente y servicios.
- Fecha y trabajadores asignados.
- Acciones para ver, editar, confirmar o eliminar.

Puede filtrar por placa, cliente, tipo de vehículo, nivel de suciedad, trabajador, método de pago o fecha, y ordenar por cola, registro, recientes, antiguos, total o tiempo.

> **📷 FIGURA 18.1 — Bandeja de lavados pendientes**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/18-01-lavados-pendientes.png`
> - **Qué debe mostrar:** tarjetas o filas con placa, cliente, tipo, servicios y tiempo estimado.
> - **Resaltar:** botón **Confirmar** y orden de cola.
> - **Texto alternativo:** Bandeja de lavados pendientes con tiempos estimados.

### 18.4 Confirmar y cobrar un lavado

1. Abra el ticket *pendiente*.
2. Haga clic en **Confirmar**.
3. Revise o corrija los datos del cliente y del vehículo.
4. Ajuste el tipo de vehículo, la fecha y la foto si es necesario.
5. Revise los servicios y el precio.
6. Aplique un descuento por porcentaje o manual, si corresponde.
7. Verifique el total.
8. Seleccione el método de pago.
9. Si es mixto, ingrese los montos por método hasta igualar el total.
10. Haga clic en **Confirmar Lavado**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Placa | Sí | Placa del vehículo. | 6 a 7 caracteres. |
| Tipo de vehículo | Sí | Precio base. | Debe existir. |
| Fecha | Sí | Fecha del servicio. | Fecha válida. |
| Trabajadores | Sí | Al menos uno con asistencia hoy. | Asistencia validada. |
| Servicios | No | Servicios realizados. | Deben existir. |
| Precio | Sí | Precio base + servicios. | Mayor o igual a cero. |
| Total | Sí | Total a cobrar. | Mayor que cero. |
| Método de pago | Sí | Efectivo, Yape, tarjeta, etc., o mixto. | Método activo. |
| Montos del mixto | Sí, si es mixto | Importe por método. | La suma debe igualar el total. |

Al confirmar, el sistema:

- Cambia el estado a *confirmado*.
- Asigna la caja activa.
- Registra las líneas de pago.
- Registra el ingreso en caja.
- Guarda el tiempo de atención.

> ⚠️ **Atención:** si no hay caja abierta, el sistema muestra **Caja Cerrada** y no confirma. Abra la caja primero.

### 18.5 Bandeja de confirmados

Muestra los tickets ya cobrados. Permite filtrar por placa, cliente, tipo, trabajador, método de pago y fechas, y consultar el detalle. Desde aquí se reimprime el ticket.

### 18.6 Ticket imprimible

El ticket incluye:

- Datos del negocio.
- Fecha.
- Placa y datos del cliente.
- Tipo de vehículo y nivel de suciedad.
- Servicios y precios.
- Trabajadores asignados.
- Totales y descuento.
- Foto del vehículo, si se registró.

> 💡 **Consejo:** entregue el ticket al cliente al recibir el vehículo y reimprímalo al cobrar si el negocio lo requiere.

### 18.7 Editar o eliminar un ticket

- **Editar:** está disponible para tickets *pendientes* y *confirmados*. En un pendiente se corrigen datos, servicios y trabajadores. En un confirmado, la edición también actualiza las líneas de pago y puede cambiar el total; el ticket sigue vinculado a la caja donde se confirmó, por lo que **los totales de esa caja y los reportes se recalculan**.
- **Eliminar:** está disponible para tickets *pendientes* y *confirmados*. En un confirmado, el sistema elimina sus líneas de pago y el ingreso deja de contar en la caja. Los lavados no mueven stock, así que no hay stock que restaurar.
- Con la caja cerrada, la interfaz bloquea estas acciones y muestra el aviso para abrir la caja.

> ⚠️ **Atención:** editar o eliminar un ticket confirmado altera el historial de caja y los reportes. Use estas acciones solo para corregir un error real y documente el motivo. Si la caja ya está cerrada, prefiera un procedimiento administrativo autorizado antes que borrar el registro.

> **📷 FIGURA 18.2 — Confirmación de lavado con pagos**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/18-02-confirmar-lavado.png`
> - **Qué debe mostrar:** datos del cliente, trabajadores, servicios, descuento y panel de pagos.
> - **Resaltar:** botón **Confirmar Lavado** y línea de pago.
> - **Texto alternativo:** Formulario de confirmación y cobro de un lavado.

> **📷 FIGURA 18.3 — Ticket de lavado**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/18-03-ticket-lavado.png`
> - **Qué debe mostrar:** ticket con placa, servicios, trabajadores y total.
> - **Resaltar:** total y datos del vehículo.
> - **Texto alternativo:** Ticket imprimible de un lavado.

---

## Capítulo 19 — Cambio de aceite

**Para qué sirve:** atender un cambio de aceite con productos, cantidades y control de stock.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-ventas`.

**Antes de empezar:** debe haber productos con stock y trabajadores con asistencia del día.

### 19.1 Concepto y estados

| Estado | Qué significa | Stock |
|---|---|---|
| *Pendiente* | Ticket registrado, aún no cobrado. | Solo valida topes; no descuenta. |
| *Confirmado* | Ticket cobrado. | Descuenta stock y registra Kardex. |

### 19.2 Registrar un cambio pendiente

🧭 **Ruta:** **Gestión de Ventas → Cambio de Aceite → Nuevo cambio**

1. Ingrese la placa.
2. Complete los datos del cliente.
3. Confirme la fecha.
4. Escriba una descripción u observaciones.
5. Suba una foto (opcional).
6. Agregue los productos, cantidades y precios.
7. Asigne al menos un trabajador con asistencia del día.
8. Haga clic en **Guardar ticket pendiente**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Placa | Sí | Vehículo atendido. | 6 a 7 caracteres. |
| Nombre del cliente | No | Responsable. | Solo letras. |
| DNI | No | Documento. | 8 dígitos. |
| Teléfono | No | Contacto. | 9 dígitos. |
| Fecha | Sí | Fecha del servicio. | Fecha válida. |
| Descripción | No | Observaciones del trabajo. | Máximo 1,000 caracteres. |
| Foto | No | Foto del vehículo o del trabajo. | Imagen de hasta 5 MB. |
| Productos | Sí | Al menos uno. | Producto vendible. |
| Cantidad | Sí | Unidades. | Entero mayor que cero; no supera el stock. |
| Precio | Sí | Precio unitario. | Mayor que cero. |
| Trabajadores | Sí | Al menos uno con asistencia hoy. | Asistencia validada. |

El precio estimado es la suma de los productos. El precio final se confirma al cobrar.

> 📌 **Nota:** en esta etapa el stock **no se descuenta**. Solo se valida que la cantidad no supere lo disponible.

### 19.3 Bandeja de pendientes

Muestra los tickets pendientes con placa, cliente, productos, total estimado y trabajadores. Permite filtrar y ordenar igual que en lavados.

### 19.4 Confirmar y cobrar

1. Abra el ticket *pendiente*.
2. Haga clic en **Confirmar**.
3. Revise o corrija los datos.
4. Revise los productos y cantidades.
5. Aplique un descuento si corresponde.
6. Verifique el total.
7. Seleccione el método de pago y, si es mixto, distribuya los montos.
8. Haga clic en **Confirmar Cambio de Aceite**.

Al confirmar, el sistema:

- Cambia el estado a *confirmado*.
- Asigna la caja activa.
- Descuenta el stock de cada producto.
- Registra la salida de Kardex (`CAM-`).
- Registra las líneas de pago y el ingreso en caja.
- Guarda el tiempo de atención.

> ⚠️ **Atención:** la confirmación es el **único punto** que descuenta stock. Si el stock cambió mientras el ticket estaba pendiente, el sistema rechaza la operación y muestra el producto afectado.

### 19.5 Editar un ticket

- **Pendiente:** se corrige sin efecto en stock.
- **Confirmado:** el sistema restaura el stock anterior y vuelve a descontar el nuevo al guardar. Use esta edición con cuidado y solo para corregir errores reales.

### 19.6 Eliminar un ticket

- **Pendiente:** se elimina sin mover stock.
- **Confirmado:** al eliminar, el sistema restaura el stock y registra el movimiento compensatorio.

> ⚠️ **Atención:** eliminar un ticket confirmado afecta caja, stock y reportes. Si el problema es el cobro, revise primero si corresponde una devolución o un ajuste.

### 19.7 Ticket y actualización de datos

El ticket imprimible incluye placa, cliente, fecha, productos, cantidades, precios, trabajadores y total. Desde la confirmación también se puede **Actualizar** el ticket pendiente sin cobrarlo.

> **📷 FIGURA 19.1 — Cambio de aceite pendiente**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/19-01-cambio-crear.png`
> - **Qué debe mostrar:** placa, cliente, productos con cantidades y total estimado.
> - **Resaltar:** tabla de productos y selector de trabajadores.
> - **Texto alternativo:** Formulario de registro de un cambio de aceite pendiente.

> **📷 FIGURA 19.2 — Confirmación de cambio de aceite**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/19-02-cambio-confirmar.png`
> - **Qué debe mostrar:** productos, descuento, total y panel de pagos.
> - **Resaltar:** aviso de descuento de stock y botón de confirmación.
> - **Texto alternativo:** Formulario de confirmación y cobro de un cambio de aceite.

---

## Capítulo 20 — Ventas de mostrador

**Para qué sirve:** vender productos con cobro inmediato, sin etapa pendiente.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-ventas`.

**Antes de empezar:** debe haber caja abierta y productos con stock.

> 📌 **Nota:** las ventas de mostrador son **solo de productos**. Los servicios de lavado y cambio de aceite se cobran en sus propios módulos.

### 20.1 Listado y filtros

🧭 **Ruta:** **Gestión de Ventas → Ventas**

Permite buscar por correlativo o producto, filtrar por usuario, método de pago, fechas, rango de total y presencia de devoluciones. Muestra el correlativo, la fecha, el usuario, el total, el método y si tiene devoluciones.

### 20.2 Registrar una venta

1. Haga clic en **Nueva venta**.
2. Busque el producto por nombre.
3. Agregue la cantidad.
4. Repita para cada producto.
5. Revise el subtotal.
6. Aplique un descuento por porcentaje o manual, si corresponde.
7. Verifique el total.
8. Seleccione el método de pago.
9. Si es mixto, distribuya los montos.
10. Agregue una observación (opcional).
11. Haga clic en **Registrar venta**.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Productos | Sí | Al menos uno. | Producto vendible y con stock. |
| Cantidad | Sí | Unidades vendidas. | Entero mayor que cero; no supera el stock. |
| Precio unitario | Sí | Precio del producto. | Mayor que cero. |
| Subtotal | Sí | Suma de las líneas. | Calculado por el sistema. |
| Descuento | No | Porcentaje o monto manual. | No puede dejar el total en cero o negativo. |
| Total | Sí | Importe a cobrar. | Mayor que cero. |
| Método de pago | Sí | Simple o mixto. | Método activo. |
| Montos del mixto | Sí, si es mixto | Importe por método. | La suma debe igualar el total. |
| Observación | No | Nota de la venta. | Máximo 500 caracteres. |

Al guardar, el sistema:

- Crea la venta con correlativo `VTA-`.
- Registra el detalle.
- Descuenta stock.
- Registra la salida de Kardex.
- Registra las líneas de pago y el ingreso en caja.
- Abre el detalle de la venta.

> ⚠️ **Atención:** si la cantidad supera el stock, el sistema rechaza la venta e indica el producto y las unidades disponibles.

### 20.3 Descuentos

- **Descuento por porcentaje:** aplica un porcentaje al subtotal.
- **Descuento manual:** permite escribir el total final.

El formulario limita el total al subtotal; el servidor valida que el total sea coherente con el detalle y que no sea cero.

### 20.4 Ticket de venta

El ticket incluye correlativo, fecha, usuario que atendió, productos, cantidades, precios, subtotal, descuento y total. Se reimprime desde el detalle de la venta.

### 20.5 Anular una venta

1. Abra la venta.
2. Haga clic en **Anular venta**.
3. Confirme.

Al anular, el sistema:

- Devuelve el stock de cada producto.
- Registra el movimiento compensatorio en el Kardex.
- Elimina la venta del listado (anulación completa).

**Restricción:** no se puede anular una venta que ya tiene devoluciones. En ese caso, use el módulo de devoluciones para completar el ajuste.

> ⚠️ **Atención:** la venta no se edita. Si se equivocó, anúlela y registre una nueva.

> **📷 FIGURA 20.1 — Nueva venta**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/20-01-venta-crear.png`
> - **Qué debe mostrar:** buscador de productos, tabla de líneas, descuento, total y pagos.
> - **Resaltar:** botón **Registrar venta** y panel de pago.
> - **Texto alternativo:** Formulario de registro de una venta de mostrador.

> **📷 FIGURA 20.2 — Detalle de venta**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/20-02-venta-detalle.png`
> - **Qué debe mostrar:** correlativo, productos, totales, pagos y devoluciones.
> - **Resaltar:** botón **Anular venta** y botón de ticket.
> - **Texto alternativo:** Detalle de una venta con sus productos y pagos.

---

## Capítulo 21 — Devoluciones y cambios

**Para qué sirve:** resolver productos devueltos o cambiados sin borrar la venta original.

**Quién puede usarlo:** Administrador, Vendedor y roles con `acceso-ventas`.

**Antes de empezar:** debe existir la venta original y una caja abierta.

### 21.1 Devolución parcial

1. Abra la venta original.
2. Haga clic en **Devolver productos**.
3. Seleccione el tipo **Devolución**.
4. Indique la cantidad a devolver por cada línea.
5. Escriba el motivo.
6. Revise el total a devolver.
7. Confirme.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Tipo | Sí | Devolución o cambio. | Valor permitido. |
| Líneas | Sí | Al menos un producto. | Pertenecen a la venta. |
| Cantidad | Sí | Unidades devueltas. | No supera lo vendido menos lo ya devuelto. |
| Motivo | Sí | Razón de la devolución. | Máximo 500 caracteres. |

### 21.2 Cambio por otro producto

1. Abra la venta original.
2. Haga clic en **Devolver productos**.
3. Seleccione **Cambio por otro producto**.
4. Indique las líneas devueltas.
5. Busque el producto sustituto.
6. Indique la cantidad nueva.
7. Escriba el motivo.
8. Confirme.

El sistema registra en una sola operación:

- La devolución (`DEV-`).
- La venta sustituta vinculada.
- El reingreso de stock de lo devuelto.
- La salida de stock de lo nuevo.

### 21.3 Efectos en caja y stock

- **Stock:** reingresa lo devuelto mediante Kardex.
- **Caja:** registra uno o varios egresos compensatorios por el importe devuelto.
- **Pagos mixtos:** el egreso se prorratea según los métodos originales.
- **Venta original:** no se modifica ni se anula.

> ⚠️ **Atención:** la devolución exige caja abierta. Si la caja está cerrada, el sistema bloquea la operación.

### 21.4 Listado e historial

🧭 **Ruta:** **Gestión de Ventas → Devoluciones**

El listado permite buscar por correlativo, venta, motivo o usuario, y filtrar por fechas. El detalle muestra la venta original, las líneas devueltas, el importe, los egresos generados y, si es cambio, la venta nueva.

> 💡 **Consejo:** registre siempre el motivo real. Es la principal fuente de información para detectar problemas de calidad o de cobro.

> **📷 FIGURA 21.1 — Formulario de devolución**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/21-01-devolucion-crear.png`
> - **Qué debe mostrar:** líneas de la venta con cantidades, tipo de operación, motivo y total.
> - **Resaltar:** selector **Cambio por otro producto** y campo de motivo.
> - **Texto alternativo:** Formulario para registrar una devolución o cambio de productos.

---

## Capítulo 22 — Egresos de caja

**Para qué sirve:** registrar salidas de dinero que no corresponden a compras de mercadería.

**Quién puede usarlo:** roles con `registrar-egresos-caja`.

**Antes de empezar:** debe haber caja abierta.

### 22.1 Registrar un egreso

1. Ingrese a **Caja**.
2. Haga clic en **Registrar egreso**.
3. Complete los campos.
4. Confirme.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Monto | Sí | Importe del gasto. | Mayor que cero. |
| Descripción | Sí | Detalle del gasto. | Máximo 500 caracteres. |
| Tipo de pago | Sí | Efectivo o Yape. | Valor permitido. |
| Categoría | Sí | Clasificación del gasto. | Categoría manual permitida. |
| Trabajador | No | Persona relacionada con el gasto. | Debe existir. |

### 22.2 Categorías

| Categoría | Uso |
|---|---|
| Insumos operativos | Insumos menores del local. |
| Mantenimiento | Reparaciones y mantenimiento. |
| Servicios básicos | Luz, agua, internet, etc. |
| Transporte / Movilidad | Movilidad y transporte. |
| Pago a trabajador | Adelantos o pagos puntuales. |
| Otros | Gastos no clasificados. |

> 📌 **Nota:** **Compra / Abastecimiento** no se elige a mano. Esa categoría la genera el módulo de Compras al recibir mercadería con pago desde caja.

### 22.3 Efectos

- Disminuye el efectivo esperado del arqueo si el egreso es en efectivo.
- No mueve inventario ni Kardex.
- Queda registrado con usuario, fecha y categoría.
- Aparece en el detalle de caja y en el reporte de caja.

> ⚠️ **Atención:** un egreso mal registrado no se edita. Si se equivocó, registre la corrección con el Administrador y documente el caso.

> **📷 FIGURA 22.1 — Modal de egreso**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/22-01-egreso-modal.png`
> - **Qué debe mostrar:** monto, descripción, tipo de pago, categoría y trabajador.
> - **Resaltar:** selector de categoría y botón de confirmación.
> - **Texto alternativo:** Modal para registrar un egreso de caja clasificado.

---

## Capítulo 23 — Cierre de caja y arqueo

**Para qué sirve:** cerrar el día con el dinero cuadrado, dejando respaldo del conteo.

**Quién puede usarlo:** `gestionar-caja` para cerrar; `historial-caja` para consultar el historial y el detalle.

**Antes de empezar:** cuente el efectivo físico y tenga a mano las observaciones si hay diferencias.

### 23.1 Efectivo esperado

El sistema calcula:

```
Efectivo esperado = monto inicial
                  + ingresos en efectivo
                  − egresos en efectivo
```

Los pagos con Yape, tarjeta o transferencia **no son efectivo físico** y no entran en el arqueo.

### 23.2 Hacer el arqueo

1. Ingrese a **Caja**.
2. Haga clic en **Cerrar Caja**.
3. Revise el **Esperado** que muestra el sistema.
4. Ingrese el **Contado (S/)**.
5. El sistema calcula la **Diferencia**.
6. Si hay diferencia, escriba una **Observación**.
7. Confirme el cierre.

| Campo | Obligatorio | Descripción | Validación |
|---|---|---|---|
| Efectivo contado | Sí | Dinero físico contado. | Mayor o igual a cero; máximo S/ 10,000.00. |
| Observación | Si hay diferencia | Explicación del sobrante o faltante. | Máximo 500 caracteres. |

### 23.3 Sobrante y faltante

- **Diferencia positiva:** sobrante.
- **Diferencia negativa:** faltante.
- **Diferencia cero:** caja cuadrada.

El cierre **no se bloquea** por una diferencia, pero exige la observación. El arqueo queda registrado con usuario, fecha y hora, y no se puede modificar.

> ⚠️ **Atención:** si la diferencia es grande, revise los egresos, los pagos mixtos y los métodos configurados antes de cerrar.

### 23.4 Historial de cajas cerradas

🧭 **Ruta:** **Caja → Historial**

Permite filtrar por fechas, usuario, tipo de diferencia (cuadrada, sobrante, faltante) y rango de monto inicial. Muestra la fecha de cierre, el usuario, el monto inicial, el balance y la diferencia.

### 23.5 Detalle de una caja

El detalle muestra:

- Monto inicial.
- Ingresos por método.
- Ingresos por origen (ventas, lavados, cambios).
- Egresos.
- Balance.
- Arqueo: esperado, contado, diferencia y observación.
- Usuario que abrió y usuario que cerró.

> 📌 **Nota:** el historial y el detalle requieren el permiso `historial-caja`. El Vendedor no los ve.

> **📷 FIGURA 23.1 — Cierre de caja con arqueo**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/23-01-cerrar-caja.png`
> - **Qué debe mostrar:** esperado, contado, diferencia y observación.
> - **Resaltar:** campo **Contado** y aviso de observación obligatoria.
> - **Texto alternativo:** Modal de cierre de caja con arqueo y diferencia.

> **📷 FIGURA 23.2 — Historial de cajas**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/23-02-caja-historial.png`
> - **Qué debe mostrar:** listado de cajas cerradas con diferencia y usuario.
> - **Resaltar:** filtro de diferencia y columna de arqueo.
> - **Texto alternativo:** Historial de cajas cerradas con filtros de diferencia.

---

# PARTE IV — CONTROL, ANÁLISIS Y AUTOMATIZACIÓN

## Capítulo 24 — Kardex

**Para qué sirve:** consultar la historia oficial de los movimientos de inventario.

**Quién puede usarlo:** roles con `acceso-auditoria`.

### 24.1 Qué es un movimiento de Kardex

Cada movimiento registra:

- Producto.
- Tipo: entrada o salida.
- Cantidad.
- Stock antes y después.
- Fuente.
- Documento de origen.
- Usuario.
- Fecha y hora.

### 24.2 Fuentes de movimiento

| Fuente | Origen |
|---|---|
| Venta | Venta de mostrador o anulación. |
| Compra | Recepción o anulación de compra. |
| Cambio de aceite | Confirmación, edición o eliminación. |
| Inventario | Reposición rápida desde Productos. |
| Ajuste positivo | Ajuste de inventario. |
| Ajuste negativo | Ajuste de inventario. |
| Daño | Ajuste por daño. |
| Conteo físico | Ajuste por conteo. |
| Devolución | Devolución de venta. |
| Consumo interno | Salida de insumos. |

### 24.3 Listado general

🧭 **Ruta:** **Auditoría → Kardex**

Permite filtrar por producto, tipo, fuente, usuario, origen, fechas y orden. El origen acepta correlativos (`VTA-0001`, `AJU-0001`) o placas.

### 24.4 Kardex por producto

Desde el listado o desde un producto, abra **Kardex por producto** para ver:

- Stock actual.
- Historial cronológico.
- Entradas y salidas.
- Documento de origen.
- Saldo después de cada movimiento.

> 📌 **Nota:** el Kardex es de **solo lectura**. No se edita ni se elimina. Si hay un error, se corrige con una operación nueva (ajuste, devolución o anulación) que también queda registrada.

> **📷 FIGURA 24.1 — Kardex general**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/24-01-kardex.png`
> - **Qué debe mostrar:** tabla de movimientos con producto, tipo, stock antes/después, fuente y origen.
> - **Resaltar:** filtros de fuente y origen.
> - **Texto alternativo:** Listado general de movimientos de Kardex.

---

## Capítulo 25 — Auditoría de acciones

**Para qué sirve:** saber quién hizo qué, cuándo y sobre qué registro.

**Quién puede usarlo:** roles con `acceso-auditoria`.

### 25.1 Listado

🧭 **Ruta:** **Auditoría → Acciones**

Permite filtrar por:

- Módulo.
- Acción.
- Usuario.
- Fecha desde/hasta.
- Orden.

La tabla muestra fecha y hora, acción, usuario y registro afectado.

### 25.2 Detalle de una acción

El detalle muestra:

- Fecha y hora exacta.
- Usuario.
- Módulo.
- Acción.
- Registro afectado (tipo e identificador).
- Valores anteriores.
- Valores posteriores.

Los valores anteriores y posteriores permiten reconstruir qué cambió. En una creación, no hay valores anteriores; en una eliminación, no hay valores posteriores.

### 25.3 Qué se audita

- Altas, cambios y bajas de modelos configurables.
- Apertura y cierre de caja.
- Registro de egresos.
- Acciones de usuarios, roles y accesos.
- Inicios y cierres de sesión.
- Operaciones de inventario y ventas.

> 📌 **Nota:** la auditoría es un registro histórico. No se edita ni se elimina desde la interfaz.

> 💡 **Consejo:** para investigar una diferencia de stock, cruce el Kardex con la auditoría del producto y del usuario en la misma fecha.

> **📷 FIGURA 25.1 — Detalle de auditoría**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/25-01-auditoria-detalle.png`
> - **Qué debe mostrar:** datos de la acción y tablas de valores anteriores y posteriores.
> - **Resaltar:** usuario, acción y campos modificados.
> - **Texto alternativo:** Detalle de un registro de auditoría con valores anteriores y posteriores.

---

## Capítulo 26 — Reportes

**Para qué sirve:** analizar la operación y exportar información para decisiones y archivo.

**Quién puede usarlo:** roles con `acceso-reportes`.

### 26.1 Aspectos comunes

🧭 **Ruta:** **Auditoría → Resumen de reportes**

Todos los reportes comparten:

- Filtros de fecha **Desde** y **Hasta**.
- Secciones o pestañas internas.
- Paginación.
- **Imprimir** la vista.
- **Exportar CSV**.
- **Exportar PDF**.
- Universo de datos **solo confirmado** para ventas, lavados y cambios.

> 📌 **Nota:** un ticket *pendiente* no aparece en los reportes de ingresos ni de producción. Primero debe confirmarse.

### 26.2 Ingresos

**Qué muestra:** consolidado por día, por método de pago y días de mayor ingreso.

**Para qué sirve:** saber cuánto entró, cuándo y por qué medio.

### 26.3 Ventas

**Qué muestra:** KPIs, agregados por usuario y método de pago, y detalle con filtros.

**Para qué sirve:** evaluar el desempeño de ventas de productos y detectar devoluciones.

### 26.4 Lavados

**Qué muestra:** lavados confirmados por vehículo, servicio y trabajador, más el detalle.

**Para qué sirve:** medir producción, servicios más solicitados y carga por trabajador.

### 26.5 Cambio de aceite

**Qué muestra:** cambios confirmados por producto y trabajador, más el detalle.

**Para qué sirve:** analizar productos usados, trabajadores y ticket promedio.

### 26.6 Inventario

**Qué muestra:** top de productos, stock actual y resúmenes por categoría y marca.

**Para qué sirve:** decidir reposiciones y detectar productos detenidos.

### 26.7 Clientes y vehículos

**Qué muestra:** gasto por cliente, vehículos más atendidos y frecuencia de visita.

**Para qué sirve:** identificar clientes frecuentes y oportunidades de fidelización.

### 26.8 Caja

**Qué muestra:** cajas cerradas, balance por jornada y egresos del periodo, con categorías y descripciones.

**Para qué sirve:** revisar la consistencia del efectivo y clasificar los gastos.

### 26.9 Personal

**Qué muestra:** asistencias del mes, porcentaje de asistencia y resumen de pago por jornal.

**Para qué sirve:** calcular pagos y detectar ausentismo.

### 26.10 Kardex

**Qué muestra:** movimientos por producto, entradas, salidas y saldo neto.

**Para qué sirve:** auditar el inventario y explicar diferencias.

### 26.11 Operativo

**Qué muestra:** atenciones (lavados + cambios), vehículos únicos, atenciones por día, tiempo promedio, ticket operativo, recurrencia, ranking por trabajador/servicio/tipo/placa, hora pico y tiempos por tipo.

**Para qué sirve:** medir eficiencia y planificar personal.

### 26.12 Historial por vehículo

**Qué muestra:** ficha del vehículo, KPIs, servicios y productos usados, e historial unificado por placa.

**Para qué sirve:** atender reclamos y conocer el historial de un vehículo.

> 📌 **Nota:** si no se ingresa una placa, el reporte muestra un mensaje de búsqueda, no un error.

### 26.13 Compras por proveedor

**Qué muestra:** comparativo general, ficha por proveedor, KPIs, frecuencia de productos, evolución de precios (mínimo, máximo y variación) e historial con estados.

**Para qué sirve:** negociar precios y evaluar proveedores.

> **📷 FIGURA 26.1 — Resumen de reportes**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/26-01-reportes-index.png`
> - **Qué debe mostrar:** mosaico con los 12 reportes y su descripción.
> - **Resaltar:** accesos a **Operativo**, **Historial por vehículo** y **Compras por proveedor**.
> - **Texto alternativo:** Panel de acceso a los doce reportes del sistema.

> **📷 FIGURA 26.2 — Reporte con filtros y exportación**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/26-02-reporte-filtros.png`
> - **Qué debe mostrar:** filtros de fecha y botones **Imprimir**, **Exportar CSV** y **Exportar PDF**.
> - **Resaltar:** rango de fechas y botones de exportación.
> - **Texto alternativo:** Reporte con filtros de fecha y opciones de exportación.

---

## Capítulo 27 — Dashboard e indicadores

**Para qué sirve:** leer el pulso del negocio al iniciar la jornada.

**Quién puede usarlo:** usuarios autenticados del panel. Los clientes son redirigidos a su cuenta.

### 27.1 Periodo

El selector permite ver:

- **7 días.**
- **30 días.**
- **Este mes.**

El periodo afecta la serie diaria, los métodos de pago y el resumen operativo.

### 27.2 Indicadores principales

| Indicador | Qué mide |
|---|---|
| Ingresos de hoy | Dinero ingresado en la fecha actual. |
| Ingresos del mes | Acumulado del mes. |
| Ventas (mes) | Importe cobrado por ventas de productos. |
| Lavados (mes) | Importe de lavados confirmados. |
| Cambios de aceite (mes) | Importe de cambios de aceite confirmados. |

### 27.3 Operativa del periodo

- **Atenciones:** lavados + cambios.
- **Tiempo promedio de atención.**
- **Vehículos únicos.**

### 27.4 Gráficos y listas

- **Ingresos por día:** serie diaria por fuente.
- **Método de pago:** distribución del periodo.
- **Top productos más vendidos.**
- **Productos con stock bajo.**
- **Pronóstico 7 días** (si la IA está habilitada).

### 27.5 Cómo usar el Dashboard

1. Revise los ingresos de hoy y del mes.
2. Compare la serie diaria con días anteriores.
3. Identifique el método de pago predominante.
4. Revise el stock bajo y planifique compras.
5. Use el resumen operativo para ajustar personal.
6. Si algo llama la atención, abra el reporte correspondiente.

> 💡 **Consejo:** el Dashboard es un resumen. Para decisiones formales, use los reportes con filtros de fecha y exportación.

> **📷 FIGURA 27.1 — Dashboard**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/27-01-dashboard.png`
> - **Qué debe mostrar:** KPIs, selector de periodo, gráficos de ingresos y métodos, top productos y stock bajo.
> - **Resaltar:** selector 7/30/mes y tarjetas de ingresos.
> - **Texto alternativo:** Dashboard con indicadores de ingresos, operación y stock.

---

## Capítulo 28 — IA operativa

**Para qué sirve:** usar las predicciones de demanda, tiempos y dotación como apoyo a la operación.

**Quién puede usarlo:** roles con `ver-ia`.

> 📌 **Nota:** la IA es un apoyo. No bloquea la operación ni reemplaza el criterio del administrador.

### 28.1 Qué predice el sistema

- Demanda de atenciones.
- Tiempo estimado de atención (ETA) para lavados y cambios.
- Dotación recomendada de trabajadores.
- Acierto histórico de la recomendación.

### 28.2 Pantalla de pronóstico

🧭 **Ruta:** **IA operativa**

Muestra:

- Próximos 7 días y total de atenciones previstas.
- Día pico.
- Trabajadores sugeridos.
- Error medio (MAE).
- Histórico y pronóstico.
- Dotación recomendada y faltante contra trabajadores activos.
- Salud del modelo de ETA y de cambios de aceite.

### 28.3 Salud del modelo

Cada modelo muestra:

- MAE vivo (error real).
- Tickets medidos.
- MAE de entrenamiento.
- Umbral de alerta.

Si el error real supera el umbral, el sistema recomienda reentrenar.

### 28.4 Reentrenar

1. Haga clic en **Reentrenar**.
2. Confirme la acción.

El sistema vuelve a entrenar los modelos con los datos actuales. Hágalo cuando haya suficiente historial nuevo o cuando la alerta de salud lo indique.

### 28.5 Calculadora pública de tiempo

En la web pública, el visitante puede elegir el tipo de vehículo y los servicios para obtener un tiempo estimado. No requiere datos personales y no reserva turno.

### 28.6 Chatbot público

El asistente virtual responde preguntas sobre servicios, productos, horarios y contacto. Está limitado por la información publicada y puede cometer errores; el propio chat invita a confirmar precios y reservas por WhatsApp.

> ⚠️ **Atención:** no use el chatbot para confirmar precios, stock o reservas. Es una ayuda informativa.

> **📷 FIGURA 28.1 — IA operativa**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/28-01-ia-operativa.png`
> - **Qué debe mostrar:** pronóstico de 7 días, día pico, trabajadores sugeridos, salud del modelo y dotación.
> - **Resaltar:** botón **Reentrenar** y métricas de error.
> - **Texto alternativo:** Pantalla de IA operativa con pronóstico y recomendación de dotación.

---

# PARTE V — PRESENCIA WEB Y CLIENTES

## Capítulo 29 — Editor del sitio web (panel)

**Para qué sirve:** administrar el contenido del sitio público sin tocar código.

**Quién puede usarlo:** `ver-sitio-web` para consultar, `editar-sitio-web` para editar y `publicar-sitio-web` para publicar.

### 29.1 Mi sitio

🧭 **Ruta:** **Sitio web → Mi sitio**

Muestra:

- Porcentaje de avance del sitio.
- Recomendaciones pendientes.
- Páginas disponibles: Inicio, Servicios, Productos, Marcas, Quiénes somos, Contacto, Términos y condiciones, Privacidad y cookies, Libro de reclamaciones.
- Estado de cada página: *publicado*, *con cambios* o *sin publicar*.
- Acceso al editor y al historial.

### 29.2 Editor por bloques

1. Abra una página.
2. Revise la lista de secciones.
3. Agregue, edite, oculte o reordene bloques.
4. Use la vista previa para ver el resultado.
5. Guarde el borrador.
6. Publique los cambios.

Acciones del editor:

- **Agregar bloque:** incorpora una sección disponible.
- **Editar:** abre el formulario del bloque.
- **Ocultar/mostrar:** controla si se ve en la web.
- **Subir/bajar:** cambia el orden.
- **Guardar borrador:** conserva los cambios sin publicarlos.
- **Vista previa:** abre una versión de prueba.
- **Descartar:** elimina los cambios no publicados.
- **Publicar cambios:** hace visible la versión nueva.

> ⚠️ **Atención:** guardar no es publicar. Mientras no publique, los cambios no se ven en la web.

### 29.3 Identidad y contacto

🧭 **Ruta:** **Sitio web → Identidad y contacto**

Permite configurar:

- Nombre del negocio.
- Logotipo.
- Teléfonos y WhatsApp.
- Dirección.
- Horario de atención.
- Redes sociales.

### 29.4 Navegación y pie de página

🧭 **Ruta:** **Sitio web → Navegación y pie**

Permite configurar:

- Menú principal.
- Enlaces del pie de página.
- Datos para buscadores (título y descripción).

### 29.5 Vitrina

🧭 **Ruta:** **Sitio web → Vitrina**

Permite:

- Elegir las categorías visibles en el mosaico.
- Cambiar icono, imagen y orden.
- Elegir las marcas visibles.
- Reordenar categorías y marcas.

> 📌 **Nota:** una categoría o marca oculta no se muestra en la web, pero sigue disponible en el panel y en los reportes.

### 29.6 Equipo

🧭 **Ruta:** **Sitio web → Equipo**

Permite agregar personas con:

- Nombre.
- Cargo.
- Foto.
- Orden.

Se muestran en la página **Quiénes somos**.

### 29.7 Historial y publicación

- **Historial:** muestra las versiones publicadas de una página y permite restaurar una anterior.
- **Publicar todo:** publica todas las páginas con cambios pendientes.
- **Descartar:** elimina los cambios no publicados.
- **Restaurar:** vuelve a una versión anterior.

> ⚠️ **Atención:** publicar es una acción visible para los clientes. Revise la vista previa antes de publicar.

> **📷 FIGURA 29.1 — Editor de página**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/29-01-editor-sitio.png`
> - **Qué debe mostrar:** lista de secciones, formulario de edición y vista previa.
> - **Resaltar:** **Vista previa**, **Guardar borrador** y **Publicar cambios**.
> - **Texto alternativo:** Editor del sitio web con bloques y vista previa.

> **📷 FIGURA 29.2 — Vitrina**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/29-02-vitrina.png`
> - **Qué debe mostrar:** categorías y marcas con visibilidad y orden.
> - **Resaltar:** interruptores de visibilidad y controles de orden.
> - **Texto alternativo:** Configuración de vitrina con categorías y marcas visibles.

---

## Capítulo 30 — Sitio web público (visitante)

**Para qué sirve:** conocer qué ve el cliente y cómo llega al negocio.

**Quién puede usarlo:** cualquier visitante, sin iniciar sesión.

### 30.1 Página de inicio

La página de inicio presenta:

- Portada con mensaje principal y llamado a la acción.
- Video o imagen de fondo, si está configurado.
- Servicios destacados.
- Productos destacados.
- Marcas.
- Sellos de confianza.
- Acceso a cotización y WhatsApp.

### 30.2 Menú y búsqueda

El menú público permite navegar a:

- Inicio.
- Servicios.
- Productos.
- Marcas.
- Quiénes somos.
- Contacto.
- Páginas legales.

El buscador del navbar permite buscar productos y servicios. Muestra resultados en un panel dinámico y una vista de respaldo si no hay JavaScript.

### 30.3 Servicios

Muestra los servicios activos con nombre, descripción, precio e imagen. Cada servicio puede abrir un modal con detalle y un enlace a WhatsApp.

### 30.4 Productos

- **Productos:** catálogo general con filtros por categoría y marca.
- **Categoría:** productos de una categoría.
- **Marca:** productos de una marca.
- **Detalle:** nombre, imagen, descripción, precio y stock visible.

> 📌 **Nota:** el catálogo público muestra productos activos. Si un producto no tiene stock, la web lo indica; el carrito valida el tope al agregar.

### 30.5 Quiénes somos

Presenta misión, visión, valores y equipo. El contenido se administra desde el editor del sitio.

### 30.6 Cotiza con nosotros

El formulario solicita:

- Nombre.
- Celular.
- Mensaje.

Al enviar, el sistema arma un mensaje y deriva a **WhatsApp** con el número configurado. No crea una reserva ni un pedido.

### 30.7 Calculadora de tiempo y chatbot

- **Calculadora:** el visitante elige tipo de vehículo y servicios; el sistema muestra un tiempo estimado.
- **Chatbot:** asistente virtual para preguntas frecuentes, con aviso de que puede cometer errores.

### 30.8 Páginas legales

- Términos y condiciones.
- Privacidad y cookies.
- Libro de reclamaciones.

El contenido es editable desde el panel y debe mantenerse actualizado.

### 30.9 WhatsApp y móvil

El botón flotante de WhatsApp abre una conversación con el número del negocio. En móvil, el menú se adapta y las tarjetas se apilan para facilitar la lectura.

> **📷 FIGURA 30.1 — Página de inicio pública**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/30-01-inicio-publico.png`
> - **Qué debe mostrar:** hero, servicios, productos, marcas y botón de WhatsApp.
> - **Resaltar:** menú, buscador y llamado a la acción.
> - **Texto alternativo:** Página de inicio del sitio web público del carwash.

> **📷 FIGURA 30.2 — Catálogo público de productos**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/30-02-productos-publicos.png`
> - **Qué debe mostrar:** grilla de productos con filtros de categoría y marca.
> - **Resaltar:** filtros y tarjeta de producto.
> - **Texto alternativo:** Catálogo público de productos con filtros.

---

## Capítulo 31 — Cuenta de cliente y carrito de cotización

**Para qué sirve:** usar la zona privada del cliente para consultar vehículos y preparar una cotización.

**Quién puede usarlo:** clientes registrados.

### 31.1 Registro

🧭 **Ruta:** `/cuenta/registro`

1. Ingrese su nombre.
2. Ingrese su correo.
3. Ingrese DNI y teléfono (opcional).
4. Cree una contraseña.
5. Confirme la contraseña.
6. Acepte y envíe.

El sistema envía un correo de verificación. El enlace tiene una vigencia de **24 horas**.

| Campo | Obligatorio | Descripción |
|---|---|---|
| Nombre | Sí | Nombre del cliente. |
| Correo | Sí | Correo único. |
| DNI | No | Documento de identidad. |
| Teléfono | No | Número de contacto. |
| Contraseña | Sí | Mínimo 8 caracteres. |
| Confirmar contraseña | Sí | Debe coincidir. |

### 31.2 Verificación de correo

1. Abra el correo recibido.
2. Haga clic en el enlace de verificación.
3. El sistema confirma la cuenta.

Si el enlace venció, solicite un reenvío desde la pantalla de verificación.

### 31.3 Inicio de sesión

🧭 **Ruta:** `/cuenta/login`

Opciones:

- **Correo y contraseña.**
- **Google.**

Si ya existe una cuenta con el mismo correo, el sistema **no vincula automáticamente** Google: pide una prueba de control desde la sesión local.

### 31.4 Recuperación de contraseña

1. Ingrese su correo en `/cuenta/recuperacion`.
2. Abra el enlace recibido (vigencia de 60 minutos).
3. Cree una nueva contraseña.
4. El sistema revoca las sesiones anteriores.

### 31.5 Panel del cliente

El panel muestra:

- Bienvenida.
- Estado de la vinculación con Google.
- Acceso a **Mis vehículos**.
- Acceso a **Mi carrito**.
- Opción de cerrar sesión.
- Opción de revocar otras sesiones.

### 31.6 Mis vehículos

🧭 **Ruta:** **Mi cuenta → Mis vehículos**

Muestra los vehículos asociados al cliente, con placa, marca, modelo y datos del vehículo. La consulta es de **solo lectura**: el cliente no edita ni elimina vehículos desde aquí.

### 31.7 Carrito de cotización

🧭 **Ruta:** **Mi cuenta → Mi carrito**

1. Desde el catálogo, agregue un producto.
2. Indique la cantidad.
3. Revise subtotales y total.
4. Ajuste cantidades o quite productos.
5. Genere el **PDF proforma**.
6. Envíe la cotización por **WhatsApp**.

Reglas:

- El carrito guarda un **precio snapshot** al momento de agregar.
- La cantidad se limita al stock vigente.
- El carrito **no reserva stock**.
- El PDF es una proforma, no una venta.
- Si el producto cambia de precio o stock, el carrito lo valida al actualizar.

> ⚠️ **Atención:** el carrito no genera una venta ni bloquea inventario. La compra se concreta en el local.

### 31.8 Seguridad de la cuenta

- **Vincular Google:** desde el panel, con prueba de control.
- **Desvincular Google:** requiere confirmación.
- **Revocar otras sesiones:** cierra todas las sesiones abiertas menos la actual.
- **Cerrar sesión:** finaliza la sesión actual.

> **📷 FIGURA 31.1 — Carrito de cotización**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/31-01-carrito.png`
> - **Qué debe mostrar:** productos, cantidades, subtotales, total y botones de PDF/WhatsApp.
> - **Resaltar:** aviso de que no reserva stock y botón de PDF.
> - **Texto alternativo:** Carrito de cotización del cliente con productos y total.

> **📷 FIGURA 31.2 — Panel del cliente**
>
> _Espacio reservado para la captura._
>
> - **Archivo:** `img/31-02-panel-cliente.png`
> - **Qué debe mostrar:** bienvenida, accesos a vehículos y carrito, y seguridad de la cuenta.
> - **Resaltar:** vincular Google y revocar sesiones.
> - **Texto alternativo:** Panel privado del cliente con accesos a vehículos y carrito.

---

# PARTE VI — ANEXOS

## Anexo A — Matriz de permisos por rol

| Permiso | Administrador | Vendedor | Cliente |
|---|---|---|---|
| `acceso-usuarios` | Sí | No | No |
| `acceso-roles` | Sí | No | No |
| `acceso-trabajadores` | Sí | No | No |
| `acceso-asistencia` | Sí | No | No |
| `acceso-inventario` | Sí | No | No |
| `acceso-servicios` | Sí | No | No |
| `acceso-contenido-web` | Sí | No | No |
| `ver-sitio-web` | Sí | No | No |
| `editar-sitio-web` | Sí | No | No |
| `publicar-sitio-web` | Sí | No | No |
| `acceso-metodos-pago` | Sí | No | No |
| `acceso-tipos-vehiculo` | Sí | Sí | No |
| `acceso-clientes` | Sí | Sí | No |
| `acceso-vehiculos` | Sí | Sí | No |
| `acceso-proveedores` | Sí | No | No |
| `acceso-ajustes` | Sí | No | No |
| `acceso-ventas` | Sí | Sí | No |
| `acceso-compras` | Sí | No | No |
| `acceso-caja` | Sí | Sí | No |
| `gestionar-caja` | Sí | No | No |
| `ver-resumen-caja` | Sí | No | No |
| `registrar-egresos-caja` | Sí | Sí | No |
| `historial-caja` | Sí | No | No |
| `acceso-cuenta` | No | No | Sí |
| `acceso-auditoria` | Sí | No | No |
| `acceso-reportes` | Sí | No | No |
| `ver-ia` | Sí | No | No |

> 📌 **Nota:** el rol Administrador tiene bypass total; la matriz muestra los permisos asignados. Los roles personalizados pueden combinar permisos según la necesidad del negocio.

---

## Anexo B — Diagramas de estados y flujos

### B.1 Lavado

```
Nuevo → Pendiente → Confirmado
              ↘ Eliminado (pendiente o confirmado; en confirmado se recalculan caja y reportes)
```

### B.2 Cambio de aceite

```
Nuevo → Pendiente → Confirmado
              ↘ Eliminado (restaura stock si estaba confirmado)
```

### B.3 Venta

```
Registrada → Anulada/eliminada (devuelve stock; bloqueado si tiene devoluciones)
Registrada → Con devoluciones (parciales o cambio)
```

### B.4 Compra

```
Borrador → Recibida → Anulada (con reversión)
Borrador → Anulada (sin movimiento)
```

### B.5 Caja

```
Cerrada → Abierta → Cerrada (con arqueo)
```

### B.6 Carrito

```
Cotización → PDF / WhatsApp
(no reserva stock, no genera venta)
```

---

## Anexo C — Mensajes frecuentes y solución de problemas

| Mensaje o situación | Causa probable | Qué hacer |
|---|---|---|
| **Caja Cerrada** | No hay una caja abierta. | Abra la caja o pida al Administrador que la abra. |
| **Stock insuficiente** | La cantidad supera el stock disponible. | Revise el stock, reponga con compra o ajuste, o reduzca la cantidad. |
| **DNI duplicado** | Ya existe un cliente con ese DNI. | Busque al cliente y edítelo en lugar de crear otro. |
| **VIN duplicado** | Ya existe un vehículo con ese VIN. | Busque el vehículo por placa y edítelo. |
| **Trabajador sin asistencia** | El trabajador no está marcado hoy. | Registre su asistencia en **Asistencia** o elija otro trabajador. |
| **Monto inicial inválido** | Es cero o supera S/ 10,000.00. | Ingrese un monto mayor que cero y menor o igual al tope. |
| **Diferencia de arqueo** | El contado no coincide con el esperado. | Revise egresos y pagos; escriba la observación. |
| **La API de DNI/placa no responde** | Servicio externo no disponible. | Complete los datos a mano; el formulario no se bloquea. |
| **Error al subir imagen** | Formato o tamaño no permitido. | Use JPG, PNG o WebP dentro del límite. |
| **Acceso denegado (403)** | Falta el permiso del módulo. | Solicite el permiso al Administrador. |
| **Demasiadas solicitudes (429)** | Se superó el límite de intentos. | Espere un minuto y reintente. |
| **Sesión vencida** | La sesión expiró. | Vuelva a iniciar sesión. |
| **No se puede eliminar** | El registro tiene historial asociado. | Inactívelo en lugar de eliminarlo. |
| **La compra no se puede anular** | El stock ya se vendió o no alcanza. | Revise el stock y el Kardex; ajuste si corresponde. |

---

## Anexo D — Listas de verificación operativas

### D.1 Apertura del día

- [ ] Marcar la asistencia del personal.
- [ ] Verificar que los trabajadores que atenderán estén activos.
- [ ] Abrir la caja con el monto inicial.
- [ ] Revisar productos con stock bajo.
- [ ] Confirmar que los métodos de pago estén activos.
- [ ] Revisar tickets pendientes del día anterior.

### D.2 Atención y cobro

- [ ] Registrar el ticket al recibir el vehículo.
- [ ] Asignar trabajadores con asistencia.
- [ ] Verificar servicios y precios.
- [ ] Confirmar solo cuando el trabajo esté cobrado.
- [ ] Entregar o imprimir el ticket.
- [ ] Revisar que el pago coincida con el total.

### D.3 Cierre del día

- [ ] Confirmar todos los tickets cobrados.
- [ ] Registrar los egresos del día.
- [ ] Revisar ingresos por método.
- [ ] Contar el efectivo físico.
- [ ] Registrar el arqueo y la observación si hay diferencia.
- [ ] Cerrar la caja.
- [ ] Revisar el reporte de caja.

### D.4 Revisión semanal

- [ ] Revisar stock bajo y programar compras.
- [ ] Revisar tickets pendientes antiguos.
- [ ] Revisar devoluciones y motivos.
- [ ] Revisar asistencia y pagos por jornal.
- [ ] Revisar las cajas cerradas y sus diferencias.

### D.5 Cierre mensual

- [ ] Revisar los 12 reportes.
- [ ] Comparar ingresos por fuente.
- [ ] Revisar top productos y productos detenidos.
- [ ] Revisar compras por proveedor y evolución de precios.
- [ ] Revisar el historial por vehículo de clientes frecuentes.
- [ ] Exportar los reportes necesarios en CSV o PDF.

---

## Anexo E — Glosario

| Término | Significado |
|---|---|
| **Ajuste** | Corrección de stock con un motivo y registro en Kardex. |
| **Arqueo** | Conteo físico del efectivo comparado con el esperado por el sistema. |
| **Borrador** | Compra en preparación que aún no mueve stock ni caja. |
| **Caja Chica** | Vista operativa de la caja para el Vendedor. |
| **Caja General** | Vista completa de la caja para el Administrador. |
| **Cambio** | Devolución de un producto y venta de otro en la misma operación. |
| **CPP** | Costo promedio ponderado usado para valorizar el inventario. |
| **Confirmado** | Ticket cobrado; en cambios de aceite, descuenta stock. |
| **Consumo interno** | Salida de insumos usados en la operación, no vendidos. |
| **Correlativo** | Número único del documento (`VTA-`, `LAV-`, etc.). |
| **Efectivo esperado** | Dinero que el sistema calcula que debería haber en caja. |
| **Egreso** | Salida de dinero de la caja. |
| **Kardex** | Historial de movimientos de inventario. |
| **Línea de pago** | Cada método y monto con el que se cubre un cobro. |
| **Mixto** | Pago compuesto por dos o más líneas. |
| **Pendiente** | Ticket registrado pero aún no cobrado. |
| **Proforma** | Documento de cotización que no genera venta ni reserva stock. |
| **Snapshot** | Precio guardado al momento de agregar un producto al carrito. |
| **Ticket** | Documento de atención de un lavado o cambio de aceite. |
| **Vitrina** | Configuración de categorías y marcas visibles en la web. |

---

## Anexo F — Preguntas frecuentes

**¿Puedo abrir dos cajas el mismo día?**
No. Solo puede existir una caja abierta a la vez. Debe cerrar la anterior antes de abrir otra.

**¿Puedo cobrar sin caja abierta?**
No. Ventas, confirmaciones, recepciones de compra, devoluciones y egresos requieren caja abierta.

**¿Un lavado descuenta stock?**
No. Los lavados no mueven stock. El cambio de aceite sí, al confirmarse.

**¿Puedo editar un ticket confirmado?**
En cambio de aceite, sí, con recálculo de stock. En lavados, también es posible, pero la edición afecta las líneas de pago, la caja y los reportes; úsela solo para corregir un error real.

**¿Puedo eliminar una venta?**
No se edita: se anula. La anulación elimina el registro, devuelve el stock y queda trazada en el Kardex, salvo que la venta tenga devoluciones.

**¿Qué hago si me equivoqué en un ajuste?**
Registre un ajuste inverso con el motivo correspondiente. Los ajustes no se editan.

**¿Qué hago si la diferencia de arqueo es grande?**
Revise egresos, pagos mixtos y métodos de pago antes de cerrar. Si persiste, registre la observación.

**¿Por qué no aparece un trabajador para asignarlo?**
Porque no tiene asistencia del día o está inactivo. Registre la asistencia o reactive su estado.

**¿Por qué un producto no aparece en la web?**
Porque está inactivo, su categoría está oculta o no tiene stock visible. Revise Productos y Vitrina.

**¿El carrito reserva stock?**
No. Es una cotización. El stock se descuenta solo con una venta confirmada.

**¿Puedo cambiar mi propia contraseña?**
En el panel, un Administrador debe restablecerla. En la cuenta de cliente, use la recuperación de contraseña.

**¿Dónde veo quién cambió un precio?**
En **Auditoría → Acciones**, filtrando por módulo, usuario y fecha.

---

## Anexo G — Configuración técnica y soporte

> ⚠️ **Aviso:** este anexo está dirigido al responsable técnico. No es necesario para la operación diaria.

### G.1 Variables de entorno relevantes

| Variable | Uso |
|---|---|
| `APP_URL` | Dirección base del sistema. |
| `APP_ENV` | Entorno (`local`, `production`). |
| `APP_DEBUG` | Debe ser `false` en producción. |
| `DB_*` | Conexión a la base de datos. |
| `CLOUDINARY_URL` | Almacenamiento de imágenes. |
| `VEHICLE_API_TOKEN` | Consulta de DNI y placa. |
| `CARWASH_WHATSAPP_COTIZACION` | Número de WhatsApp para cotizaciones. |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | Acceso con Google de clientes. |
| `IA_*` | Configuración del módulo de IA. |

### G.2 Verificación de estado

- `GET /ping` responde con estado y hora del servidor.
- Úselo para monitoreo básico y para confirmar que la aplicación está en línea.

### G.3 Soporte

Recopile usuario, módulo, hora, correlativo y mensaje de error. Para problemas de datos, adjunte el resultado del filtro de Kardex o auditoría correspondiente.

---

**Fin del manual.**

> **Pendiente de producción editorial:** reemplazar los bloques de figura por las capturas definitivas, revisar la numeración de figuras y regenerar el PDF con `php docs/manual-usuario/generar-html.php` y la impresión del navegador. La versión PDF actual tiene 97 páginas y no incluye las capturas.
