# Requisitos — Chatbot público (Google AI Studio / Gemini)

**Módulo:** asistente virtual de la web pública
**Stack:** Laravel 12 / PHP 8.2 (sin Python) + API REST de Gemini
**Estado:** implementado

---

## 1. Objetivo

Permitir que un visitante de la web pública pregunte por servicios, precios,
productos, horarios y ubicación, y reciba una respuesta breve, en español y
basada **solo** en el catálogo real del negocio. Cuando el asistente no pueda
resolver la consulta, debe derivar a WhatsApp.

## 2. Requisitos funcionales

| ID | Requisito |
|---|---|
| RF-01 | El widget del asistente se muestra en todas las páginas públicas, encima del botón de WhatsApp, y puede abrirse y cerrarse con ratón y teclado. |
| RF-02 | El navegador envía la consulta a `POST /chatbot/mensaje`; la comunicación con Google ocurre solo en el servidor. |
| RF-03 | La respuesta incluye `respuesta`, `derivar_whatsapp`, `disponible` y `whatsapp_url`. |
| RF-04 | El asistente usa como única fuente de verdad los servicios del giro, los productos activos agrupados por categoría (con marca, descripción, precio, disponibilidad y enlace), los tipos de vehículo y los datos de `config/carwash.php`. |
| RF-05 | Si el dato no está en el contexto, el asistente lo dice y deriva a WhatsApp; no inventa precios ni disponibilidad. |
| RF-06 | El historial se limita a los últimos 8 turnos; cada mensaje se limita a 600 caracteres y cada turno del historial a 800. |
| RF-07 | Si la API falla, no hay key, se agota la cuota o la respuesta es bloqueada, se devuelve un mensaje de fallback con enlace a WhatsApp. |
| RF-08 | `CHATBOT_ACTIVO=false` oculta el widget y desactiva las consultas sin romper la web. |
| RF-09 | El modelo y los tiempos se configuran por entorno (`GEMINI_MODEL`, `GEMINI_TIMEOUT`, ...), sin tocar código. |
| RF-10 | El asistente responde si hay atención combinando el horario estándar (7:00-18:00 todos los días) con la caja abierta como señal interna. Nunca menciona la caja ni motivos operativos: dice “por el momento no estamos atendiendo” y comparte el horario. |
| RF-11 | Los precios de lavado provienen de `tipos_vehiculo`; si un precio parece un valor de vehículo (supera el tope configurado), no se cita y se pide confirmar por WhatsApp. |
| RF-12 | El asistente solo ofrece lavado y cambio de aceite; no ofrece trabajos de taller mecánico y atiende cualquier marca/origen de vehículo. |
| RF-13 | El asistente responde marcas por categoría, lista de categorías con conteo de productos y enlaces públicos, sin exponer costo ni stock exacto. |
| RF-14 | Los métodos de pago se leen del módulo `metodos_pago`; el asistente no confirma métodos que no estén activos. |
| RF-15 | Si el producto tiene foto, el contexto incluye su URL y el widget la muestra; si no tiene o falla, muestra información y enlace al detalle. |
| RF-16 | Políticas: ticket de venta (no boleta/factura), sin cuotas, mayoreo solo previa consulta, reservas y “dejar el auto” por WhatsApp, postventa derivada. |
| RF-17 | El tiempo de lavado se informa con promedio y rango real de los últimos 90 días; cambio de aceite se confirma por WhatsApp mientras no haya historial. |

## 3. Requisitos no funcionales

| ID | Requisito |
|---|---|
| RNF-01 | La API key nunca llega al navegador: no se usa `VITE_*`, ni Blade, ni logs. |
| RNF-02 | La ruta pública tiene `throttle:12,1,chatbot` para proteger la cuota gratuita. |
| RNF-03 | La latencia se acota con `connectTimeout` (5 s), `timeout` (20 s), `maxOutputTokens` (400) y `thinkingBudget=0` en modelos Flash compatibles. |
| RNF-04 | El texto del modelo se inserta con `textContent` (sin `innerHTML`) para evitar XSS. |
| RNF-05 | No se envían datos personales (DNI, teléfonos, placas, ventas) a Google. El historial no se persiste en BD. |
| RNF-06 | Cumple las convenciones del proyecto: módulo JS separado en `vite.config.js`, sin `<script>` inline, todo en español. |
| RNF-07 | Las pruebas usan `Http::fake()`; no se llama a la red real ni se consume cuota. |
| RNF-08 | La web pública sigue funcionando aunque Gemini esté caído (degradación elegante). |

## 4. Fuera de alcance

- Reservas o pagos desde el chat.
- Consulta de estado de un pedido o de datos de clientes.
- Voz, imágenes o archivos adjuntos.
- Entrenamiento/fine-tuning del modelo.
- Persistencia y analítica de conversaciones (queda como mejora futura).
