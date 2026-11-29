import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-caja-historial',
        formId: 'caja-historial-filtros',
        tbodyId: 'caja-historial-tbody',
        contenedorId: 'caja-historial-table-wrapper',
        sinResultadosId: 'caja-historial-no-results',
        infoId: 'caja-historial-search-info',
        paginacionId: 'caja-historial-pagination',
    });
});
