/**
 * Modal de detalle de servicio en la página pública.
 * Abre una ficha con imagen, nombre, precio, descripción y WhatsApp con el
 * mensaje del servicio seleccionado ya redactado.
 */
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.querySelector('[data-servicio-modal]');
    if (!modal) return;

    const panel = modal.querySelector('[data-servicio-modal-panel]');
    const imagen = modal.querySelector('[data-servicio-modal-imagen]');
    const fallback = modal.querySelector('[data-servicio-modal-fallback]');
    const nombre = modal.querySelector('[data-servicio-modal-nombre]');
    const precio = modal.querySelector('[data-servicio-modal-precio]');
    const descripcion = modal.querySelector('[data-servicio-modal-descripcion]');
    const whatsapp = modal.querySelector('[data-servicio-modal-wa]');
    const cerrar = modal.querySelector('[data-servicio-modal-close]');
    const overlay = modal.querySelector('[data-servicio-modal-overlay]');

    let ultimoFoco = null;

    const enfocables = () =>
        Array.from(panel.querySelectorAll(FOCUSABLE)).filter(
            (el) => el.offsetParent !== null || el === document.activeElement,
        );

    function mostrarFallback() {
        if (!imagen || !fallback) return;
        imagen.classList.add('hidden');
        fallback.classList.remove('hidden');
        fallback.classList.add('flex');
    }

    function mostrarImagen(src, alt) {
        if (!imagen || !fallback) return;

        fallback.classList.add('hidden');
        fallback.classList.remove('flex');
        imagen.classList.remove('hidden');
        imagen.src = src;
        imagen.alt = alt;

        imagen.onerror = mostrarFallback;
    }

    function abrir(trigger) {
        const datos = trigger.dataset;

        ultimoFoco = document.activeElement;
        nombre.textContent = datos.servicioNombre ?? '';
        precio.textContent = datos.servicioPrecio ?? '';
        descripcion.textContent = datos.servicioDescripcion ?? '';

        if (datos.servicioImagen) {
            mostrarImagen(datos.servicioImagen, datos.servicioNombre ?? 'Servicio');
        } else {
            mostrarFallback();
        }

        if (datos.servicioWhatsapp) {
            whatsapp.href = datos.servicioWhatsapp;
            whatsapp.classList.remove('hidden');
        } else {
            whatsapp.classList.add('hidden');
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        // Fuerza el reflow inicial para que la transición se vea aunque la
        // pestaña esté en segundo plano (rAF puede quedar pausado).
        void panel.offsetHeight;
        panel.classList.remove('scale-95', 'opacity-0');
        panel.classList.add('scale-100', 'opacity-100');

        cerrar?.focus();
    }

    function cerrarModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
        panel.classList.add('scale-95', 'opacity-0');
        panel.classList.remove('scale-100', 'opacity-100');
        limpiarServicioEnUrl();

        if (ultimoFoco instanceof HTMLElement) {
            ultimoFoco.focus();
        }
        ultimoFoco = null;
    }

    // Si el modal se abrió desde la búsqueda (?servicio=ID), al cerrar se
    // quita el parámetro para que refrescar no vuelva a abrirlo.
    function limpiarServicioEnUrl() {
        const url = new URL(window.location.href);

        if (!url.searchParams.has('servicio')) {
            return;
        }

        url.searchParams.delete('servicio');
        history.replaceState(null, '', url.pathname + (url.search ? url.search : '') + url.hash);
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-servicio-open]');
        if (trigger) {
            event.preventDefault();
            abrir(trigger);
        }
    });

    cerrar?.addEventListener('click', cerrarModal);
    overlay?.addEventListener('click', cerrarModal);

    document.addEventListener('keydown', (event) => {
        if (modal.classList.contains('hidden')) return;

        if (event.key === 'Escape') {
            event.preventDefault();
            cerrarModal();
            return;
        }

        if (event.key !== 'Tab') return;

        const items = enfocables();
        if (!items.length) return;

        const primero = items[0];
        const ultimo = items[items.length - 1];

        if (event.shiftKey && document.activeElement === primero) {
            event.preventDefault();
            ultimo.focus();
        } else if (!event.shiftKey && document.activeElement === ultimo) {
            event.preventDefault();
            primero.focus();
        }
    });

    // Resultado de la búsqueda del navbar: /nuestros-servicios?servicio=ID
    const servicioSolicitado = new URLSearchParams(window.location.search).get('servicio');

    if (servicioSolicitado && /^\d+$/.test(servicioSolicitado)) {
        const trigger = document.querySelector(
            `[data-servicio-open][data-servicio-id="${servicioSolicitado}"]`,
        );

        if (trigger) {
            trigger.closest('article')?.scrollIntoView({ block: 'center' });
            abrir(trigger);
        }
    }
});
