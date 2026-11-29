import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-cambio-aceite',
        formId: 'cambio-aceite-filtros',
        tbodyId: 'cambio-aceite-tbody',
        tarjetasId: 'cambio-aceite-cards',
        contenedorId: 'cambio-aceite-table-wrapper',
        sinResultadosId: 'cambio-aceite-no-results',
        infoId: 'cambio-aceite-search-info',
        paginacionId: 'cambio-aceite-pagination',
    });
});
