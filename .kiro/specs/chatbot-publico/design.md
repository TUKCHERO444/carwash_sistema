# Diseño e integración — Chatbot público con Gemini (Google AI Studio)

**Versión:** 1.3
**Estado:** implementado (fase base ampliada)
**Stack:** Laravel 12 / PHP 8.2 / Guzzle (incluido) / Blade + Vite
**Dependencias nuevas:** ninguna (no se instala SDK ni runtime Python)
**Alcance y preguntas reales:** `docs/chatbot-publico-alcance-y-preguntas.md`

---

## 1. Decisión técnica

Gemini se consume por **REST/JSON** desde PHP. No se necesita Python ni el SDK
de Google: Laravel ya incluye Guzzle y la fachada `Http`. La API key viaja en el
header `x-goog-api-key` desde el servidor.

```
Navegador ──POST /chatbot/mensaje──▶ ChatbotController
                                         │
                                         ▼
                                   ChatbotService
                                   ├─ ChatbotContextoService (BD + config, cacheado)
                                   └─ GeminiService ──HTTPS──▶ generativelanguage.googleapis.com
                                         │
Navegador ◀── JSON {respuesta, derivar_whatsapp, disponible, whatsapp_url} ──┘
```

Ventajas frente a un servicio Python:

- Un solo contenedor (`php:8.2-apache`), sin cold starts ni segundo deploy.
- La key y la lógica de negocio quedan en el mismo perímetro.
- Costo marginal de infraestructura: cero.
- El notebook de validación (si se necesita) queda como laboratorio, no como
  dependencia de producción.

## 2. Archivos del módulo

| Archivo | Responsabilidad |
|---|---|
| `config/services.php` → bloque `gemini` | Key, modelo, base URL, timeouts y reintentos. |
| `config/chatbot.php` | Interruptor, límites de entrada/salida, temperatura, cache de contexto. |
| `app/Services/IA/GeminiService.php` | POST a `generateContent`, parseo del JSON, manejo de errores y bloqueos. |
| `app/Services/IA/ChatbotContextoService.php` | Contexto verificado: catálogo cacheado 10 min + estado de atención dinámico. |
| `app/Services/IA/ChatbotService.php` | Sanitización, límites, instrucción de sistema y fallback. |
| `app/Http/Controllers/ChatbotController.php` | Validación, contrato JSON y URL de WhatsApp. |
| `routes/web.php` | `POST /chatbot/mensaje` con throttle. |
| `resources/views/publica/partials/chatbot.blade.php` | Markup accesible del widget. |
| `resources/js/publica/chatbot.js` | UI, historial en memoria y fetch. |
| `resources/css/publica/publica.css` | Estilos `cw-chat__*`. |
| `tests/Feature/ChatbotTest.php` | Pruebas con `Http::fake()`. |

## 3. Contrato del endpoint

### Petición

```http
POST /chatbot/mensaje
Content-Type: application/json
X-CSRF-TOKEN: <token de la sesión>

{
  "mensaje": "¿Cuánto cuesta el lavado premium?",
  "historial": [
    { "rol": "user", "texto": "Hola" },
    { "rol": "assistant", "texto": "¡Hola! ¿En qué te ayudo?" }
  ]
}
```

- `mensaje`: obligatorio, 1–600 caracteres.
- `historial`: opcional, máximo 8 turnos, roles `user`/`assistant`, textos ≤ 1000.

### Respuesta (siempre 200 si la entrada es válida)

```json
{
  "respuesta": "El Lavado premium cuesta S/ 35.00.",
  "derivar_whatsapp": false,
  "disponible": true,
  "whatsapp_url": "https://wa.me/51932378981?text=..."
}
```

`disponible=false` significa fallback (API apagada, sin key, timeout, 429, 5xx o
respuesta bloqueada). En ese caso `derivar_whatsapp` es `true`. Errores de
validación devuelven 422; superar el throttle devuelve 429.

## 4. Petición real a Gemini

```
POST https://generativelanguage.googleapis.com/v1beta/models/{modelo}:generateContent
x-goog-api-key: <GEMINI_API_KEY>
Content-Type: application/json
```

Cuerpo (resumido):

```json
{
  "systemInstruction": { "parts": [{ "text": "<rol + reglas + CONTEXTO VERIFICADO>" }] },
  "contents": [
    { "role": "user", "parts": [{ "text": "¿Cuánto cuesta el lavado premium?" }] }
  ],
  "generationConfig": {
    "temperature": 0.4,
    "maxOutputTokens": 400,
    "responseMimeType": "application/json",
    "responseSchema": {
      "type": "OBJECT",
      "properties": {
        "respuesta": { "type": "STRING" },
        "derivar_whatsapp": { "type": "BOOLEAN" }
      },
      "required": ["respuesta", "derivar_whatsapp"]
    },
    "thinkingConfig": { "thinkingBudget": 0 }
  }
}
```

Decisiones:

- **Salida estructurada** (`responseSchema`) para que el backend reciba un
  contrato estable y el frontend no tenga que interpretar Markdown.
- **`thinkingBudget: 0`** en modelos Flash que lo admiten: menos latencia y
  tokens. Si se cambia a un modelo que no admite 0 (p. ej. una variante Pro),
  dejar `GEMINI_THINKING_BUDGET=` vacío para omitir el bloque.
- Si el modelo no respeta el JSON, `GeminiService` usa el texto plano como
  `respuesta` (no se pierde la contestación).

> **Nota verificada al implementar (nov-2026):** `gemini-2.5-flash` respondió
> 404 *"no longer available to new users"*; `gemini-3.8-flash` y
> `gemini-flash-latest` respondieron 503; `gemini-3.5-flash` respondió pero con
> latencias de 20–40 s (timeouts frecuentes con el límite de 20 s);
> `gemini-3.1-flash-lite` respondió en ~1 s con el mismo cuerpo (incluido
> `thinkingBudget: 0`, JSON y contexto completo). Por eso el default es
> `gemini-3.1-flash-lite`. Si Google retira el modelo, listar los disponibles y
> cambiar solo `GEMINI_MODEL`:
>
> ```bash
> curl -s -H "x-goog-api-key: $GEMINI_API_KEY" \
>   https://generativelanguage.googleapis.com/v1beta/models
> ```

## 5. Contexto verificado (anti-alucinación)

`ChatbotContextoService` arma un bloque con:

- Nombre, ubicación (Chaclacayo), horario, teléfono, correo y WhatsApp de
  `config/carwash.php`.
- **Alcance del negocio:** solo lavado y cambio de aceite; no es taller
  mecánico. Atiende cualquier marca/origen de vehículo.
- Servicios activos filtrados al giro (`lavado`/`aceite`): nombre, precio y
  descripción corta. Los servicios mecánicos del catálogo se excluyen.
- **Precios de lavado por tipo de vehículo** desde `tipos_vehiculo` (nombre y
  precio base). Si un precio supera `CARWASH_LAVADO_PRECIO_MAXIMO` (1000 por
  defecto), se asume dato erróneo y se responde “precio a confirmar”.
- Productos activos (hasta `CHATBOT_MAX_PRODUCTOS`, 60 por defecto) agrupados
  por **categoría**, con descripción de la categoría y **marcas disponibles**.
  Conteo “X de Y activos en Z categorías”. Cada producto incluye nombre,
  descripción corta (100), marca, precio de venta, disponible/agotado, enlace
  relativo `/nuestros-productos/{categoria}/{id}` y **URL de foto si existe**.
  Al final, un resumen `MARCAS CON PRODUCTOS ACTIVOS`. **Nunca** se expone
  `precio_compra` ni stock exacto.
- **Métodos de pago aceptados** leídos de `metodos_pago` (solo activos).
- **Políticas comerciales:** ticket de venta (sin boleta/factura), sin cuotas,
  mayoreo previa consulta, reservas y “dejar el auto” por WhatsApp, postventa
  derivada a WhatsApp.
- **Tiempo de atención:** promedio y rango habitual real de los últimos 90 días
  para lavado; cambio de aceite sin historial se confirma por WhatsApp. No se
  usa la ETA ML genérica porque una pregunta sin tipo/servicios daría una cifra
  engañosa (ver `docs/chatbot-publico-alcance-y-preguntas.md` §3.2).
- Una lista explícita de información **no** disponible (promociones, tiempos
  exactos, envíos, pedidos/seguros, compatibilidad).

El **catálogo** se cachea (`chatbot:contexto-catalogo`, 10 min). El **estado de
atención** se calcula en cada mensaje y **no** se cachea: fecha/hora de Perú,
horario 07:00–18:00 y si existe una `Caja` abierta. La caja es una **señal
interna**: el contexto solo publica `¿Hay atención ahora?` y nunca menciona
cajas ni motivos operativos; al cliente se le dice “por el momento no estamos
atendiendo”. Tras cambiar precios o el catálogo:

```bash
php artisan cache:forget chatbot:contexto-catalogo
```

## 6. Variables de entorno

| Variable | Default | Uso |
|---|---|---|
| `GEMINI_API_KEY` | — | Key de Google AI Studio. **Solo servidor.** |
| `GEMINI_MODEL` | `gemini-3.1-flash-lite` | Modelo vigente. Cambiarlo no requiere código. |
| `GEMINI_THINKING_BUDGET` | `0` | 0 desactiva razonamiento extendido; vacío lo omite. |
| `CHATBOT_ACTIVO` | `true` | Interruptor general del widget y endpoint. |
| `GEMINI_TIMEOUT` | `20` | Timeout total en segundos. |
| `GEMINI_CONNECT_TIMEOUT` | `5` | Timeout de conexión. |
| `GEMINI_RETRIES` | `2` | Reintentos ante 429/5xx/errores de conexión. |
| `CHATBOT_MAX_CARACTERES` | `600` | Límite del mensaje. |
| `CHATBOT_MAX_TURNOS` | `8` | Turnos de historial enviados. |
| `CHATBOT_MAX_TOKENS` | `400` | Tokens máximos de salida. |
| `CHATBOT_TEMPERATURE` | `0.4` | Creatividad (baja = respuestas más fieles). |
| `CHATBOT_CONTEXTO_CACHE` | `600` | Segundos de cache del catálogo; 0 lo desactiva. |
| `CHATBOT_MAX_PRODUCTOS` | `60` | Máximo de productos activos enviados al modelo. |
| `CARWASH_HORARIO_APERTURA` | `07:00` | Inicio del horario estándar (todos los días). |
| `CARWASH_HORARIO_CIERRE` | `18:00` | Fin del horario estándar. |
| `CARWASH_LAVADO_PRECIO_MAXIMO` | `1000` | Tope de cordura para precios de lavado; evita citar valores de vehículo. |

En producción las variables se cargan en el panel de Render. `start.sh` ejecuta
`config:cache`, así que **cualquier cambio de env exige redeploy**.

## 7. Seguridad

1. **Key fuera del navegador.** El único punto que conoce la key es
   `GeminiService`. Nunca usar `VITE_GEMINI_API_KEY`.
2. **Throttle** `12,1,chatbot` por IP en la ruta pública.
3. **Límites de entrada** en validación y en `ChatbotService` (defensa en
   profundidad: el historial lo controla el cliente).
4. **Sanitización**: `strip_tags`, eliminación de caracteres de control,
   colapso de espacios y recorte por `mb_substr`.
5. **Anti prompt-injection**: la instrucción de sistema prohíbe cambiar de rol,
   revelar el prompt, pedir datos internos o de otros clientes.
6. **Sin PII**: no se envían DNI, teléfonos, placas ni datos de ventas. El
   historial vive en memoria del navegador; no se guarda en BD.
7. **XSS**: el frontend usa `textContent` y el backend devuelve texto plano.
8. **Logs**: se registran estado HTTP y mensaje de error de Google, nunca la key
   ni el prompt completo.
9. **Rotación**: si la key se expone (chat, captura, commit), revocarla en AI
   Studio y generar otra. Usar keys separadas para admin y web pública.

## 8. Cuota, costo y latencia

- La capa gratuita de AI Studio tiene límites de RPM/RPD que cambian; verificar
  los vigentes antes de una demo o exposición.
- Un mensaje típico envía ~1–2 k tokens de contexto y devuelve ≤ 400. El
  historial se recorta a 8 turnos para que el costo no crezca sin control.
- `429` se reintenta 2 veces y, si persiste, se devuelve fallback. No se
  reintentan errores 400/403 (key o payload inválidos).
- `thinkingBudget=0` reduce latencia y tokens en modelos Flash compatibles.
- Si se agota la cuota: `CHATBOT_ACTIVO=false` + redeploy; el botón de WhatsApp
  sigue funcionando.

## 9. Puesta en marcha (checklist)

1. Crear/rotar la key en [Google AI Studio](https://aistudio.google.com/apikey).
2. En local: agregar `GEMINI_API_KEY=...` al `.env` (está en `.gitignore`).
3. En Render: agregar la misma variable en *Environment* y redeploy.
4. Verificar conectividad y modelo:
   ```bash
   php artisan config:clear
   php artisan tinker --execute="dump(app(App\Services\IA\ChatbotService::class)->responder('¿Qué servicios tienen?'));"
   ```
5. Frontend: `npm run dev` (o `npm run build` si se sirve el manifest).
6. Abrir `/` y probar: abrir/cerrar, enviar, Enter, historial, caída simulada.
7. Ejecutar pruebas: `php artisan test --filter=ChatbotTest`.

## 10. Diagnóstico rápido

| Síntoma | Causa probable | Solución |
|---|---|---|
| `disponible:false` siempre | Key ausente o `config:cache` viejo | Revisar env y `php artisan config:clear` |
| 400 `API key not valid` | Key revocada/mal copiada | Generar otra en AI Studio |
| 403 `PERMISSION_DENIED` | API no habilitada o key restringida | Habilitar Generative Language API / revisar restricciones |
| 429 | Cuota RPM/RPD agotada | Esperar, bajar tráfico o desactivar el bot |
| `cURL error 60` en Windows | CA bundle de PHP | Configurar `curl.cainfo`/`openssl.cafile` |
| Respuesta lenta en local | `php artisan serve` es monohilo | Timeout bajo o usar Herd/nginx |
| Precios viejos | Cache de contexto | `php artisan cache:forget chatbot:contexto-catalogo` |
| El widget no aparece | `CHATBOT_ACTIVO=false` o manifest viejo | Revisar env y `npm run build` |

## 11. Pruebas

`tests/Feature/ChatbotTest.php` cubre:

- Contrato JSON y envío de contexto real (servicio/precio) a Gemini.
- Header `x-goog-api-key`, modelo, `responseMimeType` y `thinkingBudget`.
- Historial limitado a 8 turnos y sanitización de `<script>`.
- Fallback ante 500 y ante `finishReason=SAFETY`.
- Interruptor apagado y key ausente no llaman a la API.
- Texto plano cuando el modelo no respeta el JSON.
- Validación (mensaje vacío/largo, rol inválido) y throttle en la ruta.
- Contexto: marcas/categorías, foto, métodos de pago, políticas y tiempos.
- Widget/JS: enlaces internos, imágenes Cloudinary/`storage` y rechazo de URLs externas (`tests/js/publica/chatbot-media.test.js`).

Ninguna prueba toca la red real.

## 12. Limitaciones conocidas y mejoras futuras

- Sin persistencia de conversaciones ni métricas de intención (si se agrega,
  definir retención y aviso de privacidad — Ley 29733).
- El contexto es un resumen del catálogo, no búsqueda semántica; si el catálogo
  crece mucho, evaluar RAG con embeddings (seguiría siendo PHP + API).
- Sin *streaming*: se prioriza compatibilidad con Apache/Render y manejo simple
  de errores.
- Sin verificación de reservas: el bot deriva a WhatsApp a propósito.
