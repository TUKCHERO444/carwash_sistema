import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-ajustes',
        formId: 'ajustes-filtros',
        tbodyId: 'ajustes-tbody',
        contenedorId: 'ajustes-table-wrapper',
        sinResultadosId: 'ajustes-no-results',
        infoId: 'ajustes-search-info',
        paginacionId: 'ajustes-pagination',
    });
});
