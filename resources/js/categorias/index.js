/**
 * Módulo: categorias/index.js
 * Responsabilidad: búsqueda y filtros del listado de categorías.
 */

import { initBuscadorListado } from '../utils/buscador-listado.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorListado({
        inputId: 'buscador-categorias',
        formId: 'categorias-filtros',
        tbodyId: 'categorias-tbody',
        contenedorId: 'categorias-table-wrapper',
        sinResultadosId: 'categorias-no-results',
        infoId: 'categorias-search-info',
        tarjetasId: 'categorias-cards',
    });
});
