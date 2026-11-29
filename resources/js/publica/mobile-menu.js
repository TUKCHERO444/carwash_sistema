/**
 * Menú móvil del sitio público.
 *
 * Controla el menú desplegable de la cabecera (botón hamburguesa →
 * panel de navegación). No depende del DOM del panel admin.
 */

export function initMobileMenu() {
    const toggle = document.querySelector('[data-mobile-menu-toggle]');
    const menu = document.querySelector('[data-mobile-menu]');

    if (!toggle || !menu) {
        return;
    }

    const iconsOpen = toggle.querySelector('[data-icon="open"]');
    const iconsClose = toggle.querySelector('[data-icon="close"]');

    const header = toggle.closest('header');

    // El menú se fija debajo del header sticky; su altura puede cambiar
    // (barra de búsqueda móvil, orientación), así que se recalcula al abrir.
    const calcularOffset = () => {
        if (header) {
            // Borde inferior real del header en el viewport: con la barra de
            // anuncios visible es mayor que su altura; ya sticky, coincide.
            const bordeInferior = Math.max(0, Math.round(header.getBoundingClientRect().bottom));
            menu.style.setProperty('--cw-menu-top', `${bordeInferior}px`);
        }
    };

    function setOpen(open) {
        if (open) {
            calcularOffset();
        }

        menu.hidden = !open;
        menu.classList.toggle('is-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Cerrar menú de navegación' : 'Abrir menú de navegación');

        if (iconsOpen) iconsOpen.classList.toggle('hidden', open);
        if (iconsClose) iconsClose.classList.toggle('hidden', !open);
    }

    toggle.addEventListener('click', () => {
        setOpen(menu.hidden);
    });

    window.addEventListener('resize', () => {
        if (!menu.hidden) {
            calcularOffset();
        }
    });

    // Cerrar al elegir una opción del menú
    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    // Cerrar con Escape
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !menu.hidden) {
            setOpen(false);
            toggle.focus();
        }
    });
}