// Feature: alerta-producto-agotado
// Module: stock-agotado-alert.js
//
// Muestra el modal de SweetAlert2 cuando una venta o un cambio de aceite dejó
// un producto sin existencias. Los datos llegan desde el layout:
// `window.productosAgotados = [{ id, nombre }, ...]` (flash de sesión que
// prepara `App\Support\StockAgotado`).

import { escapeHtml } from './utils/escape-html.js';

/**
 * Título del modal según la cantidad de productos agotados.
 * @param {number} cantidad
 * @returns {string}
 */
export function tituloAgotados(cantidad) {
    return cantidad === 1 ? 'Producto agotado' : 'Productos agotados';
}

/**
 * HTML del cuerpo del modal: lista de nombres escapados.
 * @param {Array<{id?: number, nombre: string}>} productos
 * @returns {string}
 */
export function listaAgotadosHTML(productos) {
    const items = productos
        .map(producto => `<li>${escapeHtml(producto?.nombre ?? '')}</li>`)
        .join('');

    return `
        <p class="text-sm">Se vendió el total de existencias de:</p>
        <ul class="mt-2 list-disc list-inside text-left text-sm font-semibold">${items}</ul>
        <p class="mt-3 text-xs opacity-80">Repón el stock con una compra o un ajuste de inventario.</p>
    `;
}

/**
 * Abre el modal si hay productos agotados.
 *
 * @param {Array<{id?: number, nombre: string}>} productos
 * @returns {Promise<boolean>} `true` si se mostró el modal.
 */
export async function mostrarAlertaAgotados(productos) {
    if (! Array.isArray(productos) || productos.length === 0) {
        return false;
    }

    const { default: Swal } = await import('sweetalert2');
    const oscuro = typeof document !== 'undefined' && document.documentElement.classList.contains('dark');

    await Swal.fire({
        icon: 'warning',
        title: tituloAgotados(productos.length),
        html: listaAgotadosHTML(productos),
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#dc2626',
        background: oscuro ? '#0f172a' : '#ffffff',
        color: oscuro ? '#e2e8f0' : '#1f2937',
    });

    return true;
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        mostrarAlertaAgotados(window.productosAgotados);
    });
}
