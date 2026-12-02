import './bootstrap';
import './modal';
import './stock-modal';
import './image-viewer';
import './confirmations';
import './stock-agotado-alert';
import './eliminacion-bloqueada';
import './caja/guardia-cierre';
import './dashboard';
import { initInputFilters } from './utils/input-filters.js';
import { initFiltrosColapsables } from './utils/filtros-colapsables.js';


// Toggle para dropdowns del sidebar (escritorio)
document.addEventListener('DOMContentLoaded', () => {
    // Filtrado en vivo global para inputs/textarea con [data-filter]
    initInputFilters();

    // Botones estándar para colapsar los bloques de filtros de los listados.
    initFiltrosColapsables();

    const menus = () => document.querySelectorAll('[data-dropdown-menu]');

    // Cierra todos los submenús (o todos menos uno).
    const cerrarMenus = (excepto = null) => {
        menus().forEach(menu => {
            if (menu === excepto) return;
            menu.classList.add('hidden');
            menu.closest('[data-dropdown]')
                ?.querySelector('[data-chevron]')
                ?.classList.remove('rotate-180');
        });
    };

    document.querySelectorAll('[data-dropdown-toggle]').forEach(button => {
        button.addEventListener('click', (event) => {
            event.stopPropagation();

            const menu = document.querySelector(`[data-dropdown-menu="${button.dataset.dropdownToggle}"]`);
            if (!menu) return;

            const estabaAbierto = !menu.classList.contains('hidden');
            cerrarMenus();

            if (!estabaAbierto) {
                menu.classList.remove('hidden');
                button.querySelector('[data-chevron]')?.classList.add('rotate-180');
            }
        });
    });

    // Cerrar al hacer clic fuera: aplica también a la sección activa
    // (antes `data-persistent` lo impedía y el menú quedaba tapando el contenido).
    document.addEventListener('click', (event) => {
        document.querySelectorAll('[data-dropdown]').forEach(container => {
            if (container.contains(event.target)) return;

            const menu = container.querySelector('[data-dropdown-menu]');
            if (!menu || menu.classList.contains('hidden')) return;

            menu.classList.add('hidden');
            container.querySelector('[data-chevron]')?.classList.remove('rotate-180');
        });
    });

    // Escape cierra los menús abiertos.
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') cerrarMenus();
    });

    // Al desplazar el contenido los menús flotantes dejan de tener sentido.
    document.querySelector('main')?.addEventListener('scroll', () => cerrarMenus(), { passive: true });
});

