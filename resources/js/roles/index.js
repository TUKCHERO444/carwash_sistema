import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-roles',
        formId: 'roles-filtros',
        tbodyId: 'roles-tbody',
        tarjetasId: 'roles-cards',
        contenedorId: 'roles-table-wrapper',
        sinResultadosId: 'roles-no-results',
        infoId: 'roles-search-info',
    });
});
