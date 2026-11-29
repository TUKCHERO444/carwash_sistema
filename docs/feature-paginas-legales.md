# Páginas legales y transparencia de datos

**Fecha:** 27/11/2026
**Rutas:**
- `/terminos-y-condiciones` — `publica.terminos`
- `/privacidad-y-cookies` — `publica.privacidad`
- `/libro-de-reclamaciones` — `publica.reclamaciones`

## Qué se hizo

1. Se eliminó el enlace **“Acceso al sistema”** del bloque Legal del footer.
2. Los tres enlaces legales dejaron de ser `#` y ahora abren páginas reales.
3. Se redactaron las páginas a partir de una **auditoría del código** (qué
   captura la web, dónde queda y a quién se envía).

> Los textos son una base funcional y transparente. Conviene que un abogado
> los revise antes de publicarlos como política legal definitiva.

## Términos y condiciones

Explica:

- Qué ofrece el sitio y que **no se procesan pagos en línea** ni se piden
  datos de tarjetas.
- Uso lícito, propiedad intelectual y enlaces externos.
- Precios en soles, stock y disponibilidad sujetos a confirmación.
- El carrito es una **cotización referencial**: no reserva stock ni genera
  venta; el PDF y WhatsApp solo inician la confirmación.
- Cuenta de cliente, responsabilidad sobre la contraseña y Google Login.
- Resumen de datos personales con enlace a la política de privacidad.
- Reclamos y ley aplicable (Perú).

## Privacidad y cookies

Detalla los flujos reales:

| Flujo | Datos | Destino / retención |
| --- | --- | --- |
| Navegación | IP, navegador, URL y fecha | Logs del servidor para seguridad |
| Buscador | Término de búsqueda | Solo en memoria; no se guarda |
| Cotización | Nombre, celular y mensaje | No se guarda en BD; se envía a WhatsApp; hash de IP 12 h para spam |
| Registro | Nombre, email, contraseña cifrada, DNI/teléfono opcionales | Base de datos |
| Google Login | Email, nombre, `sub`, email verificado | `users` + `social_identities` |
| Carrito | Productos, cantidades, precios, total; nombre y email en el PDF | BD + PDF en almacenamiento público; un PDF vigente por usuario |
| Chatbot | Mensaje + últimos turnos | Se envían a Google Gemini; no se guarda el historial en la web |
| Calculadora de tiempo | Tipo de vehículo y servicios | Cálculo en servidor; sin datos personales |
| Reclamos | Datos de contacto y detalle del caso | Solo para atender y dejar constancia |

Cookies documentadas: sesión de Laravel (`carwash-el-chinito-session`,
120 min) y `XSRF-TOKEN` (seguridad). No hay cookies de publicidad ni
analítica de terceros. Se explican los terceros: Google (login, Gemini,
tipografía), WhatsApp/Meta, Cloudinary, Pexels, YouTube y el proveedor de
hosting/correo.

Incluye base legal, conservación, derechos ARCO, seguridad, menores y
contacto con la ANPD.

## Libro de Reclamaciones

- Diferencia entre **reclamo** y **queja**.
- Datos necesarios (nombre, documento, domicilio, contacto, producto/servicio,
  detalle y pedido).
- Canales reales: **correo** con formato prellenado, **WhatsApp** con mensaje
  guía y atención en el local.
- Plazo de respuesta de **15 días hábiles**.
- Uso de los datos solo para atender el caso y derecho a acudir a INDECOPI.

No se implementó un formulario con almacenamiento porque el pedido era
explicar el tratamiento de datos y habilitar las páginas; si se requiere un
libro virtual con constancia automática, el siguiente paso es una tabla
`reclamaciones` con su panel de gestión.

## Auditoría de funcionamiento

Se verificaron las rutas públicas (`/`, servicios, productos, marcas, quiénes
somos, cotiza, búsqueda y las tres legales) con respuesta 200, y el JSON de
`/buscar` con productos reales. También se corrigió un **BOM en
`config/app.php`** que se emitía antes de las respuestas y ensuciaba el JSON
de la búsqueda.

## Archivos

- `config/carwash.php` — datos de contacto usados en las páginas.
- `routes/web.php` — tres rutas legales.
- `app/Http/Controllers/PaginaInicioController.php` — `terminos()`,
  `privacidad()`, `reclamaciones()`.
- `resources/views/publica/legal/` — páginas y parciales de cabecera/contacto.
- `resources/views/publica/partials/footer.blade.php` — enlaces legales y
  eliminación de “Acceso al sistema”.
- `tests/Feature/PublicaLegalTest.php` — rutas, contenido y footer.

## Pruebas

- Las tres páginas responden 200 con su título.
- El footer enlaza las tres rutas y ya no muestra “Acceso al sistema”.
- Términos menciona la ausencia de pagos en línea y la cotización referencial.
- Privacidad menciona la cookie de sesión, `XSRF-TOKEN`, Google, WhatsApp y la
  ANPD.
- Reclamaciones menciona reclamo/queja, DNI, 15 días hábiles, INDECOPI y los
  botones de correo/WhatsApp.
