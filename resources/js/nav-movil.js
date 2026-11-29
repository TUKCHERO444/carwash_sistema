const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

let ultimoFoco = null;

const panel = () => document.querySelector('[data-drawer]');
const overlay = () => document.querySelector('[data-drawer-overlay]');
const disparador = () => document.querySelector('[data-drawer-open]');
const contenido = () => document.querySelector('main');

function enfocables(nodo) {
    return Array.from(nodo.querySelectorAll(FOCUSABLE)).filter(
        (el) => el.offsetParent !== null || el === document.activeElement,
    );
}

function abrirMenu() {
    const drawer = panel();
    const fondo = overlay();
    const boton = disparador();
    if (!drawer || !fondo) return;

    ultimoFoco = document.activeElement;
    drawer.classList.remove('hidden');
    fondo.classList.remove('hidden');
    boton?.setAttribute('aria-expanded', 'true');

    // El scroll real vive en <main>, no en <body>.
    if (contenido()) contenido().style.overflow = 'hidden';

    enfocables(drawer)[0]?.focus();
}

function cerrarMenu() {
    const drawer = panel();
    const fondo = overlay();
    const boton = disparador();
    if (!drawer || drawer.classList.contains('hidden')) return;

    drawer.classList.add('hidden');
    fondo?.classList.add('hidden');
    boton?.setAttribute('aria-expanded', 'false');

    if (contenido()) contenido().style.overflow = '';

    if (ultimoFoco instanceof HTMLElement) ultimoFoco.focus();
    ultimoFoco = null;
}

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-drawer-open]')) {
        event.preventDefault();
        abrirMenu();
        return;
    }

    if (event.target.closest('[data-drawer-close]')) {
        event.preventDefault();
        cerrarMenu();
        return;
    }

    if (event.target.closest('[data-drawer-overlay]')) {
        event.preventDefault();
        cerrarMenu();
        return;
    }

    // Al elegir un destino el drawer se cierra (la navegación recarga igual).
    if (event.target.closest('[data-drawer] a[href]')) {
        cerrarMenu();
    }
});

document.addEventListener('keydown', (event) => {
    const drawer = panel();
    if (!drawer || drawer.classList.contains('hidden')) return;

    if (event.key === 'Escape') {
        event.preventDefault();
        cerrarMenu();
        return;
    }

    if (event.key !== 'Tab') return;

    const items = enfocables(drawer);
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

// Si se pasa a escritorio con el menú abierto, se cierra.
window.matchMedia('(min-width: 1024px)').addEventListener('change', (evento) => {
    if (evento.matches) cerrarMenu();
});
