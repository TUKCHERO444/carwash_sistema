/**
 * Módulo: utils/filtros-colapsables.js
 * Responsabilidad: mostrar/ocultar el bloque de filtros de un listado sin
 * recargar la página. Recuerda la preferencia por módulo en localStorage.
 */

const STORAGE_PREFIX = 'filtros-listado:';

function leerEstado(key) {
    try {
        return window.localStorage.getItem(STORAGE_PREFIX + key);
    } catch (error) {
        return null;
    }
}

function guardarEstado(key, expandido) {
    try {
        window.localStorage.setItem(STORAGE_PREFIX + key, expandido ? '1' : '0');
    } catch (error) {
        // Si el navegador bloquea localStorage, el toggle sigue funcionando
        // durante la sesión actual.
    }
}

/**
 * Inicializa todos los botones [data-filtros-toggle] de la página.
 *
 * El panel se abre por defecto si hay filtros activos o si el usuario lo dejó
 * abierto la última vez. El estado se guarda por `data-filtros-key`.
 */
export function initFiltrosColapsables(root = document) {
    if (typeof document === 'undefined') return;

    root.querySelectorAll('[data-filtros-toggle]').forEach((toggle) => {
        const targetId = toggle.dataset.filtrosTarget;
        const panel = targetId ? document.getElementById(targetId) : null;

        if (!panel) return;

        const key = toggle.dataset.filtrosKey || targetId;
        const filtrosActivos = Number(toggle.dataset.filtrosCount || 0);
        const icono = toggle.querySelector('[data-filtros-icon]');
        const guardado = leerEstado(key);

        let expandido = guardado === null ? filtrosActivos > 0 : guardado === '1';

        const render = () => {
            panel.classList.toggle('hidden', !expandido);
            toggle.setAttribute('aria-expanded', expandido ? 'true' : 'false');
            icono?.classList.toggle('rotate-180', expandido);
        };

        render();

        toggle.addEventListener('click', () => {
            expandido = !expandido;
            render();
            guardarEstado(key, expandido);
        });
    });
}
