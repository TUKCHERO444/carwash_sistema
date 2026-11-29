/**
 * Módulo: servicios/index.js
 * Responsabilidad: Inicializa el toggle de estado activo/inactivo
 * del listado de servicios (módulo compartido toggle-status.js) y la
 * búsqueda/filtros del listado.
 */

import { initToggleStatus } from '../toggle-status';
import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-servicios',
        formId: 'servicios-filtros',
        tbodyId: 'servicios-tbody',
        tarjetasId: 'servicios-cards',
        contenedorId: 'servicios-table-wrapper',
        sinResultadosId: 'servicios-no-results',
        infoId: 'servicios-search-info',
        paginacionId: 'servicios-pagination',
    });

    initToggleStatus();
});
