/**
 * Videos de fondo del sitio público (hero y franja de invitación).
 *
 * - Sin `autoplay` en el HTML: se reproducen solo si el usuario no pidió
 *   movimiento reducido (`prefers-reduced-motion`).
 * - Se pausan cuando su sección sale del viewport o la pestaña queda oculta,
 *   para no gastar CPU/batería de fondo.
 * - Si el navegador bloquea la reproducción automática, queda el fondo navy
 *   del contenedor sin romper la página.
 */
const iniciarVideo = (video) => {
    if (video.dataset.bgVideoIniciado === '1') {
        return;
    }

    video.dataset.bgVideoIniciado = '1';

    const seccion = video.closest('[data-bg-video-section]') ?? video;
    const reducido = window.matchMedia('(prefers-reduced-motion: reduce)');

    let reproduciendo = false;

    const estaEnPantalla = () => {
        const rect = seccion.getBoundingClientRect();
        const altoVentana = window.innerHeight || document.documentElement.clientHeight;

        return rect.top < altoVentana && rect.bottom > 0;
    };

    const sincronizar = () => {
        const deberia = !reducido.matches && !document.hidden && estaEnPantalla();

        if (deberia === reproduciendo) {
            return;
        }

        reproduciendo = deberia;

        if (deberia) {
            video.play().catch(() => {
                // Autoplay bloqueado: se queda el fondo navy.
                reproduciendo = false;
            });
        } else {
            video.pause();
        }
    };

    window.addEventListener('scroll', sincronizar, { passive: true });
    window.addEventListener('resize', sincronizar);
    document.addEventListener('visibilitychange', sincronizar);
    reducido.addEventListener?.('change', sincronizar);

    // Refuerzo: el observer reacciona antes que el scroll en algunos
    // navegadores y mantiene el estado correcto al cambiar el layout.
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(() => sincronizar(), { threshold: 0.15 }).observe(seccion);
    }

    sincronizar();
};

const iniciar = () => {
    document.querySelectorAll('[data-bg-video]').forEach(iniciarVideo);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar, { once: true });
} else {
    iniciar();
}
