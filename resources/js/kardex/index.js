import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-kardex',
        formId: 'kardex-filtros',
        tbodyId: 'kardex-tbody',
        contenedorId: 'kardex-table-wrapper',
        sinResultadosId: 'kardex-no-results',
        infoId: 'kardex-search-info',
        paginacionId: 'kardex-pagination',
    });
});
