/**
 * Asistente virtual del sitio público.
 *
 * - Solo UI: la llamada a Gemini la hace el servidor (la API key no se expone).
 * - El historial vive en memoria del navegador y se envía acotado al backend.
 * - Todo el texto del modelo se inserta con textContent (sin innerHTML) para
 *   evitar XSS.
 */

import { tokenizarTexto } from './chatbot-media.js';

const MAX_HISTORIAL = 8;
const MAX_HISTORIAL_LOCAL = 24;

document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-cw-chat]');

    if (!root) {
        return;
    }

    const toggle = root.querySelector('[data-cw-chat-toggle]');
    const panel = root.querySelector('[data-cw-chat-panel]');
    const form = root.querySelector('[data-cw-chat-form]');
    const input = root.querySelector('[data-cw-chat-input]');
    const sendBtn = root.querySelector('[data-cw-chat-send]');
    const log = root.querySelector('[data-cw-chat-log]');
    const endpoint = root.dataset.endpoint;
    const whatsappInicial = root.dataset.whatsapp || '#';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    if (!toggle || !panel || !form || !input || !sendBtn || !log || !endpoint) {
        return;
    }

    const historial = [];
    let enviando = false;

    const agregarImagen = (contenedor, url) => {
        const enlace = document.createElement('a');
        enlace.href = url;
        enlace.target = '_blank';
        enlace.rel = 'noopener';

        const imagen = document.createElement('img');
        imagen.className = 'cw-chat__img';
        imagen.src = url;
        imagen.alt = 'Foto del producto';
        imagen.loading = 'lazy';
        imagen.addEventListener('error', () => enlace.remove());

        enlace.appendChild(imagen);
        contenedor.appendChild(enlace);
    };

    const escribirTextoEnriquecido = (contenedor, texto) => {
        tokenizarTexto(texto, window.location.origin).forEach((token) => {
            if (token.tipo === 'enlace') {
                const enlace = document.createElement('a');
                enlace.className = 'cw-chat__link';
                enlace.href = token.valor;
                enlace.textContent = token.valor;
                contenedor.appendChild(enlace);
                contenedor.appendChild(document.createTextNode(token.sufijo));

                return;
            }

            if (token.tipo === 'imagen') {
                agregarImagen(contenedor, token.valor);
                contenedor.appendChild(document.createTextNode(token.sufijo));

                return;
            }

            contenedor.appendChild(document.createTextNode(token.valor));
        });
    };

    const ajustarAltura = () => {
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 96)}px`;
    };

    const alFinal = () => {
        log.scrollTop = log.scrollHeight;
    };

    const agregarMensaje = (texto, autor, claseExtra = '') => {
        const parrafo = document.createElement('p');
        parrafo.className = `cw-chat__msg cw-chat__msg--${autor}${claseExtra ? ` ${claseExtra}` : ''}`;

        if (autor === 'bot') {
            escribirTextoEnriquecido(parrafo, texto);
        } else {
            parrafo.textContent = texto;
        }

        log.appendChild(parrafo);
        alFinal();

        return parrafo;
    };

    const agregarWhatsApp = (url = whatsappInicial) => {
        const enlace = document.createElement('a');
        enlace.className = 'cw-chat__wa';
        enlace.href = url;
        enlace.target = '_blank';
        enlace.rel = 'noopener';
        enlace.textContent = 'Continuar por WhatsApp';
        log.appendChild(enlace);
        alFinal();
    };

    const mostrarEscribiendo = () => {
        const burbuja = document.createElement('p');
        burbuja.className = 'cw-chat__msg cw-chat__msg--bot cw-chat__typing';
        burbuja.setAttribute('aria-label', 'El asistente está escribiendo');

        for (let i = 0; i < 3; i += 1) {
            burbuja.appendChild(document.createElement('span'));
        }

        log.appendChild(burbuja);
        alFinal();

        return burbuja;
    };

    const abrir = () => {
        panel.hidden = false;
        root.classList.add('cw-chat--abierto');
        toggle.setAttribute('aria-expanded', 'true');
        toggle.setAttribute('aria-label', 'Cerrar asistente virtual');
        alFinal();
        input.focus();
    };

    const cerrar = () => {
        panel.hidden = true;
        root.classList.remove('cw-chat--abierto');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Abrir asistente virtual');
        toggle.focus();
    };

    toggle.addEventListener('click', () => {
        if (panel.hidden) {
            abrir();
        } else {
            cerrar();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) {
            cerrar();
        }
    });

    input.addEventListener('input', ajustarAltura);

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (enviando) {
            return;
        }

        const mensaje = input.value.replace(/\s+/g, ' ').trim();

        if (!mensaje) {
            return;
        }

        enviando = true;
        sendBtn.disabled = true;
        input.value = '';
        ajustarAltura();

        agregarMensaje(mensaje, 'user');
        const escribiendo = mostrarEscribiendo();
        let whatsappUrl = whatsappInicial;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    mensaje,
                    historial: historial.slice(-MAX_HISTORIAL),
                }),
            });

            const datos = await response.json().catch(() => null);

            if (!response.ok || !datos || typeof datos.respuesta !== 'string') {
                throw new Error('Respuesta inválida del servidor');
            }

            escribiendo.remove();
            agregarMensaje(datos.respuesta, 'bot');

            if (typeof datos.whatsapp_url === 'string' && datos.whatsapp_url !== '') {
                whatsappUrl = datos.whatsapp_url;
            }

            if (datos.derivar_whatsapp) {
                agregarWhatsApp(whatsappUrl);
            }

            historial.push({ rol: 'user', texto: mensaje });
            historial.push({ rol: 'assistant', texto: datos.respuesta });

            if (historial.length > MAX_HISTORIAL_LOCAL) {
                historial.splice(0, historial.length - MAX_HISTORIAL_LOCAL);
            }
        } catch (error) {
            escribiendo.remove();
            agregarMensaje(
                'No pude conectarme en este momento. Escríbenos por WhatsApp y te atendemos de inmediato.',
                'bot',
                'cw-chat__msg--error',
            );
            agregarWhatsApp(whatsappUrl);
        } finally {
            enviando = false;
            sendBtn.disabled = false;
            input.focus();
        }
    });
});
