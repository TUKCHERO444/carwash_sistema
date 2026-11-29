import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-lavados',
        formId: 'lavados-filtros',
        tbodyId: 'lavados-tbody',
        tarjetasId: 'lavados-cards',
        contenedorId: 'lavados-table-wrapper',
        sinResultadosId: 'lavados-no-results',
        infoId: 'lavados-search-info',
        paginacionId: 'lavados-pagination',
    });
});
