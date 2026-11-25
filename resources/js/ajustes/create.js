// Feature: ajustes-inventario
// Module: ajustes/create.js
// Líneas dinámicas para ajustes de inventario.
//
// Semántica del formulario: el número que se escribe por producto es el
// STOCK FINAL que debe quedar (lo que se contó), no una cantidad que entra o
// sale. El servidor calcula la diferencia contra el stock real y registra la
// entrada o salida correspondiente.

import { escapeHtml } from '../utils/escape-html.js';

/** Tipos que exigen explicar el motivo del ajuste. */
export const TIPOS_CON_MOTIVO = ['daño', 'consumo_interno', 'conteo_fisico'];

/**
 * Describe el efecto de fijar `stock` como stock final.
 * @param {number|string} cantidad - Stock final declarado ('' si está vacío)
 * @param {number|string} stock - Stock actual del producto
 * @returns {{texto: string, clase: string}} Etiqueta y clases Tailwind del chip
 */
export function describirDelta(cantidad, stock) {
    const vacio = cantidad === '' || cantidad === null || cantidad === undefined;

    if (vacio) {
        return {
            texto: '—',
            clase: 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300',
        };
    }

    const delta = Number(cantidad) - Number(stock);

    if (delta > 0) {
        return {
            texto: `Entrada +${delta}`,
            clase: 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
        };
    }

    if (delta < 0) {
        return {
            texto: `Salida −${Math.abs(delta)}`,
            clase: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
        };
    }

    return {
        texto: 'Sin cambio',
        clase: 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300',
    };
}

/**
 * HTML del cuerpo de la tabla de líneas.
 *
 * Cada fila lleva los `name` reales del formulario: no se generan inputs
 * ocultos duplicados, que hacían que PHP tomara el valor equivocado.
 *
 * @param {Array<{producto_id: string|number, nombre: string, stock: number, cantidad: number|string}>} items
 * @param {Array<{id: number, nombre: string, stock: number}>} productos
 * @returns {string}
 */
export function renderTablaHTML(items, productos) {
    if (!items.length) {
        return '<tr class="no-items-row"><td colspan="5" class="px-6 py-8 text-center text-sm text-secondary">No hay productos agregados. Haga clic en "Agregar línea".</td></tr>';
    }

    return items.map((item, idx) => {
        const opciones = productos.map(p => `<option value="${escapeHtml(p.id)}" ${String(item.producto_id) === String(p.id) ? 'selected' : ''}>${escapeHtml(p.nombre)} (Stock: ${escapeHtml(p.stock)})</option>`).join('');
        const delta = describirDelta(item.cantidad, item.stock);

        return `
        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors" data-index="${idx}">
            <td class="px-4 py-6">
                <select name="lineas[${idx}][producto_id]"
                        data-campo="producto"
                        required
                        class="w-full border border-main rounded px-2 py-1 text-sm input-main">
                    <option value="">Seleccione...</option>
                    ${opciones}
                </select>
            </td>
            <td class="px-4 py-6 text-sm">
                <span data-rol="delta"
                      class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${delta.clase}">
                    ${escapeHtml(delta.texto)}
                </span>
            </td>
            <td class="px-4 py-6 text-sm text-secondary font-mono" data-rol="stock">
                ${escapeHtml(item.stock)}
            </td>
            <td class="px-4 py-6">
                <input type="number" name="lineas[${idx}][cantidad]"
                       data-campo="cantidad"
                       min="0" max="99999" step="1"
                       value="${escapeHtml(item.cantidad ?? '')}"
                       required
                       placeholder="Stock final"
                       class="w-32 border border-main rounded px-2 py-1 text-sm input-main">
            </td>
            <td class="px-4 py-6">
                <button type="button" data-accion="eliminar"
                    class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 text-xs font-medium">Eliminar</button>
            </td>
        </tr>
    `;
    }).join('');
}

// ── Inicialización del módulo ──

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const productos = window.productos || [];
        const oldLineas = Array.isArray(window.ajusteLineas) ? window.ajusteLineas : [];

        const form         = document.getElementById('form-ajuste');
        const tbodyDetalle = document.getElementById('tbody-detalle');
        const selectTipo   = document.getElementById('tipo');
        const campoMotivo  = document.getElementById('campo-motivo');
        const ayudaMotivo  = document.getElementById('ayuda-motivo');
        const btnAgregar   = document.getElementById('btn-agregar-linea');
        const errorDetalle = document.getElementById('error-detalle');

        if (!form || !tbodyDetalle || !selectTipo || !btnAgregar) {
            return;
        }

        const buscarProducto = (id) => productos.find(p => String(p.id) === String(id));

        /** Convierte una línea de `old()` en un item del estado local. */
        function itemDesdeOld(linea) {
            const producto = buscarProducto(linea?.producto_id);
            const cantidad = linea?.cantidad;

            return {
                producto_id: linea?.producto_id ?? '',
                nombre: producto?.nombre || '',
                stock: producto?.stock ?? 0,
                cantidad: cantidad === undefined || cantidad === null ? '' : String(cantidad),
            };
        }

        let items = oldLineas.map(itemDesdeOld);

        function crearItem() {
            return { producto_id: '', nombre: '', stock: 0, cantidad: '' };
        }

        function refrescarTabla() {
            tbodyDetalle.innerHTML = renderTablaHTML(items, productos);
            if (errorDetalle) {
                errorDetalle.classList.add('hidden');
            }
        }

        /** Actualiza solo las celdas derivadas de una fila (sin re-renderizar). */
        function refrescarFila(idx) {
            const fila = tbodyDetalle.querySelector(`tr[data-index="${idx}"]`);
            if (!fila) return;

            const item = items[idx];
            const celdaStock = fila.querySelector('[data-rol="stock"]');
            const chipDelta = fila.querySelector('[data-rol="delta"]');
            const delta = describirDelta(item.cantidad, item.stock);

            if (celdaStock) celdaStock.textContent = item.stock;
            if (chipDelta) {
                chipDelta.textContent = delta.texto;
                chipDelta.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium ${delta.clase}`;
            }
        }

        function actualizarCamposPorTipo(tipo) {
            const requiereMotivo = TIPOS_CON_MOTIVO.includes(tipo);

            campoMotivo?.classList.toggle('hidden', !requiereMotivo);
            ayudaMotivo?.classList.toggle('hidden', !requiereMotivo);
        }

        btnAgregar.addEventListener('click', () => {
            items.push(crearItem());
            refrescarTabla();

            const ultima = tbodyDetalle.querySelector(`tr[data-index="${items.length - 1}"] select`);
            ultima?.focus();
        });

        // Delegación: los controles viven en el HTML generado, así que no se
        // usan atributos inline (que no ven las funciones de este módulo).
        tbodyDetalle.addEventListener('change', (evento) => {
            const fila = evento.target.closest('tr[data-index]');
            if (!fila) return;

            const idx = Number(fila.dataset.index);
            const campo = evento.target.dataset.campo;

            if (campo === 'producto') {
                const producto = buscarProducto(evento.target.value);
                const anterior = items[idx];

                items[idx] = {
                    ...anterior,
                    producto_id: evento.target.value,
                    nombre: producto?.nombre || '',
                    // Al elegir producto se propone su stock actual como punto
                    // de partida; el usuario lo corrige con lo que contó.
                    stock: producto?.stock ?? 0,
                    cantidad: anterior.cantidad === '' ? String(producto?.stock ?? '') : anterior.cantidad,
                };

                const inputCantidad = fila.querySelector('input[data-campo="cantidad"]');
                if (inputCantidad) inputCantidad.value = items[idx].cantidad;

                refrescarFila(idx);
            }

            if (campo === 'cantidad') {
                items[idx].cantidad = evento.target.value;
                refrescarFila(idx);
            }
        });

        tbodyDetalle.addEventListener('input', (evento) => {
            if (evento.target.dataset.campo !== 'cantidad') return;

            const fila = evento.target.closest('tr[data-index]');
            if (!fila) return;

            const idx = Number(fila.dataset.index);
            items[idx].cantidad = evento.target.value;
            refrescarFila(idx);
        });

        tbodyDetalle.addEventListener('click', (evento) => {
            if (!evento.target.closest('[data-accion="eliminar"]')) return;

            const fila = evento.target.closest('tr[data-index]');
            if (!fila) return;

            items.splice(Number(fila.dataset.index), 1);
            refrescarTabla();
        });

        selectTipo.addEventListener('change', (evento) => {
            actualizarCamposPorTipo(evento.target.value);
        });

        // Estado inicial (incluye el retorno con errores de validación).
        actualizarCamposPorTipo(selectTipo.value || window.tipoAjusteInicial || '');
        refrescarTabla();
    });
}
