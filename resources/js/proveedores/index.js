import { initBuscadorListado } from '../utils/buscador-listado.js';
import { initToggleStatus } from '../toggle-status.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-proveedores',
        formId: 'proveedores-filtros',
        tbodyId: 'proveedores-tbody',
        tarjetasId: 'proveedores-cards',
        contenedorId: 'proveedores-table-wrapper',
        sinResultadosId: 'proveedores-no-results',
        infoId: 'proveedores-search-info',
        paginacionId: 'proveedores-pagination',
    });

    initToggleStatus();
});
