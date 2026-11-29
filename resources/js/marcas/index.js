/**
 * Módulo: marcas/index.js
 * Responsabilidad: búsqueda y filtros del listado de marcas.
 */

import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-marcas',
        formId: 'marcas-filtros',
        tbodyId: 'marcas-tbody',
        contenedorId: 'marcas-table-wrapper',
        sinResultadosId: 'marcas-no-results',
        infoId: 'marcas-search-info',
        paginacionId: 'marcas-pagination',
        tarjetasId: 'marcas-cards',
    });
});
