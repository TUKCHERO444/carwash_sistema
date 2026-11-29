import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-compras',
        formId: 'compras-filtros',
        tbodyId: 'compras-tbody',
        tarjetasId: 'compras-cards',
        contenedorId: 'compras-table-wrapper',
        sinResultadosId: 'compras-no-results',
        infoId: 'compras-search-info',
        paginacionId: 'compras-pagination',
    });
});
