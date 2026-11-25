/**
 * Módulo: marcas/index.js
 * Responsabilidad: buscador dinámico del listado de marcas (mismo
 * comportamiento que el de productos).
 */

import { initBuscadorLista } from '../utils/buscador-lista.js';

document.addEventListener('DOMContentLoaded', () => {
    initBuscadorLista({
        inputId: 'buscador-marcas',
        tbodyId: 'marcas-tbody',
        contenedorId: 'marcas-table-wrapper',
        sinResultadosId: 'marcas-no-results',
        infoId: 'marcas-search-info',
        paginacionId: 'marcas-pagination',
    });
});
