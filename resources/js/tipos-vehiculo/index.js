import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-tipos-vehiculo',
        formId: 'tipos-vehiculo-filtros',
        tbodyId: 'tipos-vehiculo-tbody',
        tarjetasId: 'tipos-vehiculo-cards',
        contenedorId: 'tipos-vehiculo-table-wrapper',
        sinResultadosId: 'tipos-vehiculo-no-results',
        infoId: 'tipos-vehiculo-search-info',
        paginacionId: 'tipos-vehiculo-pagination',
    });
});
