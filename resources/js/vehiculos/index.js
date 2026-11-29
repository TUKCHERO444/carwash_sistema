import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-vehiculos',
        formId: 'vehiculos-filtros',
        tbodyId: 'vehiculos-tbody',
        tarjetasId: 'vehiculos-cards',
        contenedorId: 'vehiculos-table-wrapper',
        sinResultadosId: 'vehiculos-no-results',
        infoId: 'vehiculos-search-info',
        paginacionId: 'vehiculos-pagination',
    });
});
