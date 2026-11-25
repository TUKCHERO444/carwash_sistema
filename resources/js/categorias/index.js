/**
 * Módulo: categorias/index.js
 * Responsabilidad: buscador dinámico del listado de categorías (mismo
 * comportamiento que el de productos).
 */

import { initBuscadorLista } from '../utils/buscador-lista.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorLista({
        inputId: 'buscador-categorias',
        tbodyId: 'categorias-tbody',
        contenedorId: 'categorias-table-wrapper',
        sinResultadosId: 'categorias-no-results',
        infoId: 'categorias-search-info',
    });
});
