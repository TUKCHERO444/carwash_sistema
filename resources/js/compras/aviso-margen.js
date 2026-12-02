// Feature: compras-ingreso-mercaderia
// Module: compras/aviso-margen.js
// Aviso visual (SweetAlert) de los productos cuyo costo quedó por encima del
// precio de venta al recibir una compra. Reemplaza el texto plano "⚠ Productos
// con costo > precio de venta" del flash por un modal legible con el detalle
// de cada producto. El servidor envía la lista en `window.preciosIncoherentes`.

import Swal from 'sweetalert2';
import { escapeHtml } from '../utils/escape-html.js';
import { estilosAlerta } from '../utils/alerta-tema.js';

/**
 * HTML del listado de productos con margen negativo.
 *
 * Función pura para poder testearla en Node.
 *
 * @param {Array<{nombre: string, costo: number|string, precio_venta: number|string}>} lista
 * @returns {string}
 */
export function htmlPreciosIncoherentes(lista = []) {
    const filas = (Array.isArray(lista) ? lista : [])
        .map((producto) => {
            const costo = (parseFloat(producto?.costo) || 0).toFixed(2);
            const venta = (parseFloat(producto?.precio_venta) || 0).toFixed(2);

            return `<li><strong>${escapeHtml(producto?.nombre)}</strong>: costo S/ ${costo} · venta S/ ${venta}</li>`;
        })
        .join('');

    return `<ul style="text-align:left;margin:0;padding-left:1.1rem;line-height:1.6">${filas}</ul>`;
}

/**
 * Muestra el modal con los productos afectados. Sin datos no hace nada.
 *
 * @param {Array<Object>} [lista]
 * @returns {Promise<boolean>} `true` si se mostró el modal.
 */
export function mostrarAvisoMargen(lista = []) {
    const productos = Array.isArray(lista) ? lista : [];
    if (!productos.length) return Promise.resolve(false);

    return Swal.fire({
        icon: 'warning',
        title: 'Precios incoherentes detectados',
        html: `
            <p style="text-align:left;margin:0 0 0.75rem">
                La compra se recibió correctamente, pero el costo de estos productos
                supera su precio de venta. El sistema los marcó con el badge
                <strong>Precio incoherente</strong> hasta que ajustes el precio de venta.
            </p>
            ${htmlPreciosIncoherentes(productos)}`,
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#2563eb',
        ...estilosAlerta(),
    }).then(() => true);
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        mostrarAvisoMargen(window.preciosIncoherentes);
    });
}
