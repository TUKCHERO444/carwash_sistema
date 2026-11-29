import { initBuscadorListado } from '../utils/buscador-listado.js';
import { initToggleStatus } from './toggle.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-users',
        formId: 'users-filtros',
        tbodyId: 'users-tbody',
        tarjetasId: 'users-cards',
        contenedorId: 'users-table-wrapper',
        sinResultadosId: 'users-no-results',
        infoId: 'users-search-info',
        paginacionId: 'users-pagination',
    });

    initToggleStatus();
});
