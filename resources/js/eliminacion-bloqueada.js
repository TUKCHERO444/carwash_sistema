// Feature: eliminacion-bloqueada
// Module: eliminacion-bloqueada.js
//
// Modal global de advertencia cuando una eliminación se bloquea porque el
// registro tiene datos vinculados (FK `restrict`). Los datos llegan desde el
// layout: `window.eliminacionBloqueada = { mensaje }` (flash de sesión que
// prepara `App\Support\EliminacionBloqueada`).

import { escapeHtml } from './utils/escape-html.js';

export const TITULO_ELIMINACION_BLOQUEADA = 'No se puede eliminar';

/**
 * Extrae el mensaje específico enviado por el servidor.
 *
 * @param {{mensaje?: string}|string|null|undefined} datos
 * @returns {string}
 */
export function mensajeEliminacionBloqueada(datos) {
    if (typeof datos === 'string') {
        return datos.trim();
    }

    if (!datos || typeof datos !== 'object') {
        return '';
    }

    return String(datos.mensaje ?? '').trim();
}

/**
 * HTML del cuerpo del modal: mensaje específico, explicación de la regla y
 * sugerencia de qué hacer en su lugar.
 *
 * @param {{mensaje?: string}|string|null|undefined} datos
 * @returns {string}
 */
export function htmlEliminacionBloqueada(datos) {
    const detalle = mensajeEliminacionBloqueada(datos);

    return `
        ${detalle ? `<p class="text-sm font-semibold">${escapeHtml(detalle)}</p>` : ''}
        <p class="mt-2 text-sm">El registro tiene datos vinculados en otros módulos (ventas, compras, pagos, caja, inventario o auditoría), así que eliminarlo dejaría información huérfana.</p>
        <p class="mt-3 text-xs opacity-80">Para conservar la integridad de la información, edítalo o desactívalo en lugar de eliminarlo.</p>
    `;
}

/**
 * Abre el modal si hay un aviso de eliminación bloqueada.
 *
 * @param {{mensaje?: string}|string|null|undefined} datos
 * @returns {Promise<boolean>} `true` si se mostró el modal.
 */
export async function mostrarEliminacionBloqueada(datos) {
    if (!datos || (typeof datos === 'object' && Object.keys(datos).length === 0)) {
        return false;
    }

    const { default: Swal } = await import('sweetalert2');
    const oscuro = typeof document !== 'undefined' && document.documentElement.classList.contains('dark');

    await Swal.fire({
        icon: 'warning',
        title: TITULO_ELIMINACION_BLOQUEADA,
        html: htmlEliminacionBloqueada(datos),
        confirmButtonText: 'Entendido',
        confirmButtonColor: '#dc2626',
        background: oscuro ? '#0f172a' : '#ffffff',
        color: oscuro ? '#e2e8f0' : '#1f2937',
    });

    return true;
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        mostrarEliminacionBloqueada(window.eliminacionBloqueada);
    });
}
