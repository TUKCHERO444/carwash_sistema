import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-ventas',
        formId: 'ventas-filtros',
        tbodyId: 'ventas-tbody',
        tarjetasId: 'ventas-cards',
        contenedorId: 'ventas-table-wrapper',
        sinResultadosId: 'ventas-no-results',
        infoId: 'ventas-search-info',
        paginacionId: 'ventas-pagination',
    });
});
