/**
 * Módulo: productos/index.js
 * Responsabilidad: Manejo de la UI en el listado de productos.
 * - Filtros combinables por categoría, estado, destino y stock (auto-envío del GET).
 * - Toggle de estado activo/inactivo via AJAX (módulo compartido toggle-status.js).
 * - Búsqueda dinámica por nombre via AJAX con debounce.
 */

import { initToggleStatus } from '../toggle-status';
import { escapeHtml as escHtml } from '../utils/escape-html.js';

// ─── Filtros del listado ──────────────────────────────────────────────────────

/**
 * Construye la URL de búsqueda combinando el texto y los filtros activos.
 * Los filtros vacíos se omiten para no ensuciar la query string.
 *
 * @param {string} q - Texto buscado.
 * @param {Object<string, string|number>} [filtros] - Valores del formulario de filtros.
 * @returns {string} URL relativa del endpoint de búsqueda.
 */
export function construirUrlBusqueda(q, filtros = {}) {
    const params = new URLSearchParams();

    if (q) params.set('q', q);

    Object.entries(filtros).forEach(([clave, valor]) => {
        if (valor !== undefined && valor !== null && String(valor).trim() !== '') {
            params.set(clave, valor);
        }
    });

    return `/productos/buscar?${params.toString()}`;
}

/**
 * Lee los filtros seleccionados en el formulario del listado.
 * @returns {Object<string, string>} Mapa nombre → valor (incluye vacíos).
 */
export function leerFiltros() {
    const form = document.getElementById('productos-filtros');

    if (!form) return {};

    return Object.fromEntries(new FormData(form).entries());
}

/**
 * Auto-envía el formulario de filtros al cambiar cualquier combo.
 */
export function initFiltros() {
    const form = document.getElementById('productos-filtros');

    if (!form) return;

    form.querySelectorAll('[data-auto-submit]').forEach((elemento) => {
        elemento.addEventListener('change', () => {
            if (form.checkValidity()) {
                form.requestSubmit();
            }
        });
    });

    const qOculto = form.querySelector('input[type="hidden"][name="q"]');
    const input = document.getElementById('buscador-productos');

    if (qOculto && input) {
        input.addEventListener('input', () => {
            qOculto.value = input.value;
        });
    }
}

// ─── Búsqueda dinámica AJAX ────────────────────────────────────────────────────

/**
 * Construye el HTML de una fila <tr> para un producto recibido por AJAX.
 * Replica la estructura exacta del template Blade para garantizar consistencia visual.
 * @param {Object} p - Objeto producto del JSON de respuesta.
 * @returns {string} HTML de la fila.
 */
function buildRow(p) {
    const fotoHtml = p.foto
        ? `<img src="${p.foto}" alt="Foto de ${escHtml(p.nombre)}"
               class="w-10 h-10 object-cover rounded border border-gray-200 dark:border-border-dark cursor-pointer viewer-thumbnail hover:opacity-80 transition-opacity">`

        : `<div class="w-10 h-10 rounded border border-main bg-gray-100 dark:bg-slate-800 flex items-center justify-center">
               <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                         d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
               </svg>
           </div>`;

    const badgeClass = p.activo
        ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400'
        : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400';

    const toggleClass = p.activo
        ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 hover:bg-yellow-200 dark:hover:bg-yellow-900/50'
        : 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400 hover:bg-green-200 dark:hover:bg-green-900/50';

    const toggleLabel = p.activo ? 'Inactivar' : 'Activar';
    const csrfToken   = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    // Un producto agotado siempre prevalece sobre la alerta del 75 %: el
    // badge "Sin stock" reemplaza a "Stock bajo" cuando stock = 0.
    const sinStock  = Boolean(p.sin_stock);
    const stockBajo = !sinStock && Boolean(p.stock_bajo);
    const enRiesgo  = sinStock || stockBajo;

    return `
        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
            <td class="px-4 py-6 whitespace-nowrap">${fotoHtml}</td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-primary">
                ${escHtml(p.nombre)}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                ${escHtml(p.descripcion ?? '—')}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                ${escHtml(p.categoria)}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                ${escHtml(p.marca ?? '—')}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                ${escHtml(p.destino ?? '—')}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                S/ ${p.precio_compra}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm text-secondary">
                ${p.precio_venta === '-' ? '-' : `S/ ${p.precio_venta}`}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm" data-stock-value="${p.id}">
                <span data-stock-display
                      class="${enRiesgo ? 'text-red-700 dark:text-red-400 font-medium' : 'text-gray-700 dark:text-text-secondary-dark'}">
                    ${p.stock}
                </span>
                ${sinStock
                    ? '<span data-stock-badge class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-600 dark:bg-red-900/60 text-white dark:text-red-300">Sin stock</span>'
                    : stockBajo
                        ? '<span data-stock-badge class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">Stock bajo</span>'
                        : ''}
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm">
                <span data-badge
                      data-producto-id="${p.id}"
                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${badgeClass}">
                    ${p.activo ? 'Activo' : 'Inactivo'}
                </span>
            </td>

            <td class="px-6 py-8 whitespace-nowrap text-sm flex items-center gap-2">
                <a href="${p.edit_url}"
                   aria-label="Editar producto ${escHtml(p.nombre)}"
                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Editar
                </a>

                <button type="button"
                        data-toggle-status
                        data-url="${p.toggle_url}"
                        data-nombre="${escHtml(p.nombre)}"
                        data-tipo="producto"
                        aria-label="${toggleLabel} producto ${escHtml(p.nombre)}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors ${toggleClass}">
                    ${toggleLabel}
                </button>

                <button type="button"
                        data-stock-btn
                        data-producto-id="${p.id}"
                        data-producto-nombre="${escHtml(p.nombre)}"
                        data-producto-stock="${p.stock}"
                        data-producto-inventario="${p.inventario}"
                        data-update-url="${p.stock_url}"
                        aria-label="Actualizar stock de ${escHtml(p.nombre)}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400 text-xs font-medium rounded-lg hover:bg-teal-200 dark:hover:bg-teal-900/50 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 7v10c0 1.1.9 2 2 2h12a2 2 0 002-2V7M4 7h16M4 7l2-3h12l2 3"/>
                    </svg>
                    Stock
                </button>

                <form method="POST" action="${p.destroy_url}" class="inline">
                    <input type="hidden" name="_token" value="${escHtml(csrfToken)}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit"
                            aria-label="Eliminar producto ${escHtml(p.nombre)}"
                            data-confirm="¿Estás seguro de que deseas eliminar este producto?"
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Eliminar
                    </button>
                </form>
            </td>
        </tr>`;
}

/**
 * Construye el HTML de una tarjeta para el listado móvil (mismos hooks que
 * `productos/partials/card.blade.php`: data-fila, data-badge, data-stock-*).
 * @param {Object} p - Objeto producto del JSON de respuesta.
 * @returns {string} HTML de la tarjeta.
 */
function buildCard(p) {
    const sinStock  = Boolean(p.sin_stock);
    const stockBajo = !sinStock && Boolean(p.stock_bajo);
    const enRiesgo  = sinStock || stockBajo;
    const badgeClass = p.activo
        ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'
        : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400';
    const toggleClass = p.activo
        ? 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-400'
        : 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/30 dark:text-green-400';
    const toggleLabel = p.activo ? 'Inactivar' : 'Activar';
    const precioVenta = p.precio_venta === '-' ? '—' : `S/ ${p.precio_venta}`;
    const stockBadge = sinStock
        ? '<span data-stock-badge class="ml-1 inline-flex rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white dark:bg-red-900/60 dark:text-red-300">Sin stock</span>'
        : stockBajo
            ? '<span data-stock-badge class="ml-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700 dark:bg-red-900/30 dark:text-red-400">Stock bajo</span>'
            : '';

    return `
        <article data-fila class="rounded-xl border border-main bg-surface p-4">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-primary">${escHtml(p.nombre)}</p>
                    <p class="mt-0.5 truncate text-xs text-secondary">${escHtml(p.categoria)} · ${escHtml(p.marca ?? '—')} · ${escHtml(p.descripcion ?? 'Sin descripción')}</p>
                </div>
                <span data-badge data-producto-id="${p.id}"
                      class="shrink-0 inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${badgeClass}">
                    ${p.activo ? 'Activo' : 'Inactivo'}
                </span>
            </div>

            <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                <div><dt class="text-secondary">Precio venta</dt><dd class="mt-0.5 font-medium text-primary">${precioVenta}</dd></div>
                <div><dt class="text-secondary">Precio compra</dt><dd class="mt-0.5 font-medium text-primary">S/ ${p.precio_compra}</dd></div>
                <div>
                    <dt class="text-secondary">Stock</dt>
                    <dd class="mt-0.5" data-stock-value="${p.id}">
                        <span data-stock-display class="${enRiesgo ? 'font-medium text-red-700 dark:text-red-400' : 'text-primary'}">${p.stock}</span>
                        ${stockBadge}
                    </dd>
                </div>
                <div>
                    <dt class="text-secondary">Destino</dt>
                    <dd class="mt-0.5 text-primary">${escHtml(p.destino ?? '—')}</dd>
                </div>
            </dl>

            <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-main pt-3">
                <a href="${p.edit_url}" aria-label="Editar producto ${escHtml(p.nombre)}"
                   class="inline-flex min-h-10 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">Editar</a>
                <button type="button" data-toggle-status data-url="${p.toggle_url}" data-nombre="${escHtml(p.nombre)}"
                        data-tipo="producto" aria-label="${toggleLabel} producto ${escHtml(p.nombre)}"
                        class="inline-flex min-h-10 items-center rounded-lg px-3 py-2 text-xs font-medium ${toggleClass}">${toggleLabel}</button>
                <button type="button" data-stock-btn data-producto-id="${p.id}" data-producto-nombre="${escHtml(p.nombre)}"
                        data-producto-stock="${p.stock}" data-producto-inventario="${p.inventario}" data-update-url="${p.stock_url}"
                        aria-label="Actualizar stock de ${escHtml(p.nombre)}"
                        class="inline-flex min-h-10 items-center rounded-lg bg-teal-100 px-3 py-2 text-xs font-medium text-teal-700 dark:bg-teal-900/30 dark:text-teal-400">Stock</button>
                <form method="POST" action="${p.destroy_url}" class="inline">
                    <input type="hidden" name="_token" value="${escHtml(document.querySelector('meta[name="csrf-token"]')?.content ?? '')}">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" aria-label="Eliminar producto ${escHtml(p.nombre)}"
                            data-confirm="¿Estás seguro de que deseas eliminar este producto?"
                            class="inline-flex min-h-10 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">Eliminar</button>
                </form>
            </div>
        </article>`;
}
export function initBuscador() {
    const input       = document.getElementById('buscador-productos');
    const tbody       = document.getElementById('productos-tbody');
    const noResults   = document.getElementById('productos-no-results');
    const searchInfo  = document.getElementById('productos-search-info');
    const pagination  = document.getElementById('productos-pagination');
    const tableWrapper = document.getElementById('productos-table-wrapper');
    const cards       = document.getElementById('productos-cards');

    // Si alguno de los elementos clave no existe (ej: listado vacío), salir
    if (!input || !tbody) return;

    // Guardar el HTML original del tbody y la paginación para restaurarlos
    const originalTbody      = tbody.innerHTML;
    const originalPagination = pagination ? pagination.innerHTML : '';
    const originalCards      = cards ? cards.innerHTML : '';

    let debounceTimer;
    let lastQuery = '';

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const q = input.value.trim();

        // Si el query no cambió, no hacer nada
        if (q === lastQuery) return;

        debounceTimer = setTimeout(() => ejecutarBusqueda(q), 400);
    });

    async function ejecutarBusqueda(q) {
        lastQuery = q;

        // Campo vacío → restaurar estado original con paginación
        if (q === '') {
            tbody.innerHTML = originalTbody;
            if (pagination) pagination.innerHTML = originalPagination;
            if (cards) {
                cards.innerHTML = originalCards;
                cards.classList.remove('hidden');
            }
            if (tableWrapper) tableWrapper.classList.remove('hidden');
            if (noResults)   noResults.classList.add('hidden');
            if (searchInfo)  searchInfo.classList.add('hidden');
            return;
        }

        try {
            const url      = construirUrlBusqueda(q, leerFiltros());
            const response = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const data = await response.json();

            if (!data.success) throw new Error('Respuesta no exitosa del servidor');

            // Ocultar paginación durante búsqueda activa
            if (pagination) pagination.innerHTML = '';

            if (data.productos.length === 0) {
                // Sin resultados
                tbody.innerHTML = '';
                if (cards) {
                    cards.innerHTML = '';
                    cards.classList.add('hidden');
                }
                if (tableWrapper) tableWrapper.classList.add('hidden');
                if (noResults)    noResults.classList.remove('hidden');
                if (searchInfo) {
                    searchInfo.textContent = `Sin resultados para "${q}"`;
                    searchInfo.classList.remove('hidden');
                }
            } else {
                // Renderizar resultados
                if (cards) {
                    cards.innerHTML = data.productos.map(buildCard).join('');
                    cards.classList.remove('hidden');
                }
                if (tableWrapper) tableWrapper.classList.remove('hidden');
                if (noResults)    noResults.classList.add('hidden');

                tbody.innerHTML = data.productos.map(buildRow).join('');

                if (searchInfo) {
                    const total = Number(data.total ?? data.productos.length);
                    const mostrados = Number(data.mostrados ?? data.productos.length);
                    searchInfo.textContent = data.truncado
                        ? `Mostrando ${mostrados} de ${total} resultados para "${q}"`
                        : `${total} resultado${total !== 1 ? 's' : ''} para "${q}"`;
                    searchInfo.classList.remove('hidden');
                }
            }
        } catch (error) {
            console.error('[buscador-productos] Error en la búsqueda:', error);
        }
    }
}

// ─── Inicialización automática ─────────────────────────────────────────────────

// Guard para entornos sin DOM (los tests de Node importan este módulo para
// ejercitar las funciones puras): en el navegador siempre está definido.
if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        initFiltros();
        initToggleStatus();
        initBuscador();
    });
}
