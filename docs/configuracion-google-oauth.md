# Configuración de Google OAuth (login público `/cuenta/*`)

Guía para dejar operativo el botón **Continuar con Google** de `cuenta/login`,
`cuenta/registro` y `cuenta/panel`.

## Síntoma

Google muestra:

> Acceso bloqueado: la solicitud de esta aplicación no es válida
> Error 400: redirect_uri_mismatch

## Causa

Google exige que el parámetro `redirect_uri` que envía la aplicación coincida
**exactamente** (esquema, host, puerto, ruta y ausencia/presencia de `/` final)
con una de las *Authorized redirect URIs* del cliente OAuth 2.0. Antes el
sistema lo armaba con `APP_URL`; si `APP_URL` no tenía el puerto real de
`php artisan serve` (por ejemplo `http://localhost` en lugar de
`http://localhost:8000`), Google recibía una URI no registrada y respondía 400.

## Cómo lo resuelve el código

`App\Services\GoogleOidcService::redirectUri()`:

1. Si `GOOGLE_REDIRECT_URI` está definido, **manda siempre** (producción).
2. En `local`/`testing` se deriva del host real de la petición
   (`localhost:8000` o `127.0.0.1:8000`) y del mismo puerto, de modo que el
   callback vuelve al host donde vive la cookie de sesión.
3. En producción, si no hay valor explícito, usa `services.google.redirect`
   (que cae a `APP_URL`).

El canje del `code` reutiliza **la misma** URI, como exige el flujo OAuth.

## Pasos en Google Cloud Console

1. **APIs y servicios → Credenciales →** abre el cliente OAuth 2.0 tipo
   **Aplicación web** cuyo `client_id` está en `.env` (`GOOGLE_CLIENT_ID`).
2. En **URIs de redirección autorizados** agrega, uno por línea:

   ```text
   http://localhost:8000/cuenta/auth/google/callback
   http://127.0.0.1:8000/cuenta/auth/google/callback
   ```

   Usa el puerto real de `php artisan serve` (por defecto **8000**).
   No agregues `/` al final.

3. Guarda y espera unos minutos (los cambios pueden tardar en propagarse).
4. En producción agrega también la URI pública y define en `.env`:

   ```dotenv
   GOOGLE_REDIRECT_URI="https://tu-dominio.com/cuenta/auth/google/callback"
   ```

   Además, `APP_URL` debe ser la URL pública real.

## Verificación rápida

Sin abrir el navegador, confirma la URI que se está enviando:

```bash
curl -s -D - -o NUL "http://127.0.0.1:8000/cuenta/auth/google/redirect" | findstr /I "location:"
```

Debe aparecer `redirect_uri=http%3A%2F%2F127.0.0.1%3A8000%2Fcuenta%2Fauth%2Fgoogle%2Fcallback`
(y su equivalente con `localhost:8000`). Esa cadena exacta —ya decodificada— es
la que debes tener registrada en Google.

## Notas

- No uses `127.0.0.1` en `GOOGLE_REDIRECT_URI` mientras navegas por
  `localhost`: eso rompe la sesión porque la cookie pertenece a otro host.
- Los tests cubren la derivación local, el valor explícito y el fallback de
  producción en `tests/Feature/Cuenta/CuentaGoogleTest.php` y
  `tests/Unit/GoogleOidcServiceTest.php`.
