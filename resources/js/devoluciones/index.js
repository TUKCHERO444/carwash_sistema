import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-devoluciones',
        formId: 'devoluciones-filtros',
        tbodyId: 'devoluciones-tbody',
        contenedorId: 'devoluciones-table-wrapper',
        sinResultadosId: 'devoluciones-no-results',
        infoId: 'devoluciones-search-info',
        paginacionId: 'devoluciones-pagination',
    });
});
