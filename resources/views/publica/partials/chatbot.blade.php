{{-- Asistente virtual del sitio público (Google AI Studio / Gemini).
     Se muestra en todas las páginas; la lógica vive en
     resources/js/publica/chatbot.js y el endpoint en ChatbotController.
     La API key NUNCA se imprime aquí: solo el servidor la conoce. --}}
@if (config('chatbot.activo'))
    @php
        $numeroWa = preg_replace('/\D+/', '', (string) config('carwash.telefono_whatsapp', ''));
        $urlWa = $numeroWa !== ''
            ? 'https://wa.me/'.$numeroWa.'?text='.urlencode('Hola, vengo del asistente virtual y quisiera más información.')
            : '#';
    @endphp

    <div class="cw-chat" data-cw-chat
         data-endpoint="{{ route('chatbot.responder') }}"
         data-whatsapp="{{ $urlWa }}">

        <button type="button" class="cw-chat__toggle" data-cw-chat-toggle
                aria-expanded="false" aria-controls="cw-chat-panel"
                aria-label="Abrir asistente virtual">
            <svg class="cw-chat__icono-abrir" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.84L3 21l1.3-3.9A7.9 7.9 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
            </svg>
            <svg class="cw-chat__icono-cerrar" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <section id="cw-chat-panel" class="cw-chat__panel" data-cw-chat-panel hidden
                 aria-label="Asistente virtual">
            <header class="cw-chat__head">
                <p class="cw-chat__title">
                    Asistente virtual
                    <span class="cw-chat__estado" aria-hidden="true"></span>
                </p>
                <p class="cw-chat__subtitle">Respuestas automáticas sobre servicios y productos</p>
            </header>

            <div class="cw-chat__log" data-cw-chat-log role="log" aria-live="polite">
                <p class="cw-chat__msg cw-chat__msg--bot">
                    ¡Hola! Soy el asistente virtual de {{ config('carwash.nombre') }}.
                    Pregúntame por servicios, precios, productos u horarios.
                </p>
            </div>

            <form class="cw-chat__form" data-cw-chat-form novalidate>
                <label class="sr-only" for="cw-chat-input">Escribe tu mensaje</label>
                <textarea id="cw-chat-input" class="cw-chat__input" data-cw-chat-input
                          rows="1" maxlength="{{ (int) config('chatbot.max_caracteres_mensaje', 600) }}"
                          placeholder="Escribe tu pregunta..." required></textarea>
                <button type="submit" class="cw-chat__send" data-cw-chat-send
                        aria-label="Enviar mensaje">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>

            <p class="cw-chat__legal">
                Asistente con IA. Puede cometer errores; confirma precios y reservas por WhatsApp.
            </p>
        </section>
    </div>
@endif
