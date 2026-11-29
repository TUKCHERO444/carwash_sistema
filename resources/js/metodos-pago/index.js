import { initBuscadorListado } from '../utils/buscador-listado.js';
import { initToggleStatus } from '../toggle-status.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-metodos-pago',
        formId: 'metodos-pago-filtros',
        tbodyId: 'metodos-pago-tbody',
        tarjetasId: 'metodos-pago-cards',
        contenedorId: 'metodos-pago-table-wrapper',
        sinResultadosId: 'metodos-pago-no-results',
        infoId: 'metodos-pago-search-info',
        paginacionId: 'metodos-pago-pagination',
    });

    initToggleStatus();
});
