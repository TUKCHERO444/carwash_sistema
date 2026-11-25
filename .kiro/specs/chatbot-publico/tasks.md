# Tareas — Chatbot público (Gemini / Google AI Studio)

**Feature:** `chatbot-publico`
**Estado:** implementado
**Verificación:** `php artisan test --filter=ChatbotTest` + prueba manual en `/`

---

- [x] 1. Configuración
  - [x] 1.1 Agregar bloque `gemini` en `config/services.php` (key, modelo, base URL, timeouts, reintentos).
  - [x] 1.2 Crear `config/chatbot.php` (interruptor, límites, temperatura, cache de contexto).
  - [x] 1.3 Documentar `GEMINI_API_KEY`, `GEMINI_MODEL`, `CHATBOT_ACTIVO`, etc. en `.env.example`.
  - [x] 1.4 Cargar la key real solo en `.env` local (gitignored) y en Render.

- [x] 2. Servicios de IA
  - [x] 2.1 `GeminiService`: POST a `generateContent`, header `x-goog-api-key`, timeout/reintentos y parseo de candidatos.
  - [x] 2.2 Manejar `finishReason` de seguridad, HTTP no exitoso, JSON inválido y respuesta vacía devolviendo `null`.
  - [x] 2.3 `ChatbotContextoService`: contexto verificado desde `config/carwash.php`, servicios del giro, tipos de vehículo y productos agrupados por categoría.
  - [x] 2.4 Cachear el contexto (10 min) y documentar cómo invalidarlo.
  - [x] 2.5 `ChatbotService`: sanitizar entrada, limitar historial, construir instrucción de sistema y fallback.

- [x] 3. Endpoint
  - [x] 3.1 `ChatbotController@responder` con validación en español y contrato `{respuesta, derivar_whatsapp, disponible, whatsapp_url}`.
  - [x] 3.2 Ruta `POST /chatbot/mensaje` con `throttle:12,1,chatbot` en la zona pública (antes de resources).
  - [x] 3.3 Cabecera `Cache-Control: no-store`.

- [x] 4. Frontend
  - [x] 4.1 Partial `publica/partials/chatbot.blade.php` accesible (aria-expanded, role=log, aria-live, focus).
  - [x] 4.2 Incluirlo en `layouts/publica.blade.php` sobre el botón de WhatsApp.
  - [x] 4.3 `resources/js/publica/chatbot.js` (abrir/cerrar, Enter/Shift+Enter, Escape, historial en memoria, fetch con CSRF).
  - [x] 4.4 Insertar respuestas con `textContent` y mostrar enlace a WhatsApp cuando corresponda.
  - [x] 4.5 Registrar el módulo en `vite.config.js` y cargarlo con `@vite` en el layout.
  - [x] 4.6 Estilos `cw-chat__*` en `publica.css` con tokens del sitio y `prefers-reduced-motion`.

- [x] 5. Pruebas (sin red real)
  - [x] 5.1 Contrato JSON y contexto real enviado a Gemini.
  - [x] 5.2 Historial limitado y sanitizado.
  - [x] 5.3 Fallback por 500, por bloqueo de seguridad, por bot apagado y por falta de key.
  - [x] 5.4 Texto plano si el modelo no respeta el JSON.
  - [x] 5.5 Validación de entrada y presencia del throttle en la ruta.

- [x] 6. Documentación
  - [x] 6.1 `requirements.md`, `design.md` y `tasks.md` en `.kiro/specs/chatbot-publico/`.
  - [x] 6.2 Checklist de despliegue, diagnóstico y rotación de key.
  - [x] 6.3 Verificación local con la API real (`gemini-3.1-flash-lite`): respuesta correcta, marcas/categorías y derivación a WhatsApp.
  - [x] 6.4 Documento de alcance, preguntas reales y hoja de expansión (`docs/chatbot-publico-alcance-y-preguntas.md`).

- [x] 7. Expansión de contexto (fase base ampliada)
  - [x] 7.1 Horario diario 7:00–18:00 y ubicación Chaclacayo.
  - [x] 7.2 Estado de atención dinámico: fecha/hora + horario + caja (señal interna, nunca se menciona).
  - [x] 7.3 Alcance del negocio: solo lavado y cambio de aceite; no taller mecánico; cualquier marca/origen.
  - [x] 7.4 Precios de lavado desde `tipos_vehiculo` con tope de cordura.
  - [x] 7.5 Marcas por categoría, descripciones, enlaces y resumen de marcas.
  - [x] 7.6 Hasta 60 productos (`CHATBOT_MAX_PRODUCTOS`) agrupados por categoría.
  - [x] 7.7 Corrección de “Filtro de Aceite” y del seeder de categorías.
  - [x] 7.8 Pruebas de contexto (marcas, categorías, links, caja, horario).
  - [x] 7.9 Documento de alcance actualizado.
  - [x] 7.10 Regla de comunicación: nunca mencionar la caja; decir “por el momento no estamos atendiendo”.
  - [x] 7.11 Fotos de producto en contexto y render seguro en el widget; si no hay foto, información + enlace.
  - [x] 7.12 Métodos de pago leídos del módulo `metodos_pago`.
  - [x] 7.13 Políticas: ticket de venta, sin cuotas, mayoreo, reservas, dejar el auto y postventa.
  - [x] 7.14 Referencia de tiempo de lavado con promedio/rango real; cambio de aceite por WhatsApp.
  - [x] 7.15 Pruebas PHP y JS de fotos, enlaces, pagos, políticas y tiempos.

- [ ] 8. Pendiente operativo (usuario)
  - [ ] 8.1 Rotar la key compartida por chat y actualizarla en `.env` + Render.
  - [ ] 8.2 Cargar `GEMINI_API_KEY` en Render y redeploy.
  - [ ] 8.3 Cargar precios reales de lavado en `tipos_vehiculo` y stock actualizado.
  - [ ] 8.4 Agregar “Moto” si se atiende.
  - [ ] 8.5 Prueba manual en producción con cuota real.
