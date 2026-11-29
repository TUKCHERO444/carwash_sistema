# Formulario de cotización → WhatsApp

**Vista:** `resources/views/publica/cotiza.blade.php` (sección "Cuéntanos sobre tu auto")
**Ruta:** `POST /cotiza` → `publica.cotiza.store`
**Controlador:** `PaginaInicioController@enviarCotizacion`
**Fecha:** 26/11/2026

## 1. Qué hace

1. El cliente completa nombre, celular y mensaje.
2. El servidor valida los datos (CSRF + reglas + throttle de 5 envíos por minuto).
3. Se arma un mensaje con formato de WhatsApp y se redirige a:

```
https://wa.me/{numero}?text={mensaje codificado}
```

4. WhatsApp (app o Web) se abre con el mensaje **ya escrito**; el cliente solo pulsa enviar.

No se guardan datos en la base ni se envían correos. El formulario no depende de JavaScript.

## 2. Configuración por variables de entorno

En `.env`:

```dotenv
# Número del botón flotante y contacto general (sin + ni espacios)
CARWASH_WHATSAPP=51953375434

# Número que recibe las cotizaciones del formulario.
# Si se deja vacío, se usa CARWASH_WHATSAPP.
CARWASH_WHATSAPP_COTIZACION=51953375434

# Horas mínimas entre solicitudes del mismo visitante (por IP).
CARWASH_COTIZA_LIMITE_HORAS=12
```

- Formato: solo dígitos, con código de país (`51` para Perú). `+51 999 888 777` también funciona: el controlador elimina espacios y signos.
- Si el número resultante tiene menos de 8 dígitos, el formulario vuelve con un error y no redirige a WhatsApp.
- En producción con configuración cacheada: `php artisan config:clear` (o volver a cachear) después de cambiar el `.env`.

## 3. Formato del mensaje

```
*Nueva solicitud de cotización — Carwash El Chinito*

Nombre: Juan Pérez
Celular: 987654321

Mensaje:
Busco lavado completo
para una SUV.

Enviado desde el formulario de la web.
```

El nombre del negocio sale de `config('carwash.nombre')`.

## 4. Validación y errores

| Campo | Regla |
| --- | --- |
| `nombre` | requerido, texto, máximo 100 |
| `celular` | requerido, texto, máximo 20 |
| `mensaje` | requerido, texto, máximo 2000 |

- Los errores se muestran en un bloque `role="alert"` y por campo, con `aria-invalid` y `aria-describedby`.
- Los valores enviados se conservan con `old()`.
- Si el canal no está configurado se muestra un aviso y se sugiere el botón flotante.
- `throttle:5,1` protege contra spam básico; la página `errors/429` ya existe.

### Límite de una solicitud cada 12 horas

- Se aplica **por visitante/IP** con `RateLimiter` (`cotiza-whatsapp:{sha1(ip)}`).
- Solo consume cuota un envío **válido y con WhatsApp configurado**. Un formulario con errores no bloquea al usuario.
- El segundo intento vuelve al formulario con un aviso que indica el tiempo restante ("Podrás enviar otra en 11 h 59 min").
- La ventana se configura con `CARWASH_COTIZA_LIMITE_HORAS` (12 por defecto).
- El límite usa el cache configurado (`CACHE_STORE`); en producción la tabla `cache` ya existe en las migraciones.

## 5. Privacidad

El nombre y el celular viajan en la URL de WhatsApp, que queda en el historial del navegador del cliente. No se persisten en el servidor. Si se necesita registrar leads, habría que añadir una tabla y un panel de seguimiento (fuera de alcance de esta implementación).

## 6. Por qué no se envía automáticamente

Enviar el mensaje sin intervención del usuario requiere la **WhatsApp Cloud API** (token, `phone_number_id` y plantillas aprobadas por Meta), además de un número verificado. Esta implementación usa el enlace oficial `wa.me`, que funciona con cualquier número y no necesita credenciales ni aprobación.

Si más adelante se quiere envío automático, el punto de extensión es `PaginaInicioController@enviarCotizacion`: se puede intentar la API y usar `wa.me` como respaldo.

## 7. Pruebas

`tests/Feature/CotizaWhatsappTest.php` cubre:

- Redirección a `wa.me` con nombre, celular y mensaje.
- Uso de `CARWASH_WHATSAPP` cuando el número de cotización está vacío.
- Normalización de `+51 999 888 777` → `51999888777`.
- Validación de los campos obligatorios.
- Canal sin número configurado: vuelve con error y no redirige a WhatsApp.
- **Un envío cada 12 horas**: el segundo intento vuelve con aviso y sin salir a WhatsApp.
- **Los intentos inválidos no consumen el límite**.
- El límite respeta `CARWASH_COTIZA_LIMITE_HORAS`.
- La página contiene el `action` del endpoint y el botón "Enviar por WhatsApp".

```bash
php artisan test --filter=CotizaWhatsappTest
```

## 8. Archivos tocados

- `config/carwash.php` — nueva clave `whatsapp_cotizacion`.
- `app/Http/Controllers/PaginaInicioController.php` — método `enviarCotizacion`.
- `routes/web.php` — `POST /cotiza` (`publica.cotiza.store`).
- `resources/views/publica/cotiza.blade.php` — action, errores, `old()` y botón.
- `.env` / `.env.example` — variables documentadas.
- `tests/Feature/CotizaWhatsappTest.php` - 10 pruebas.

