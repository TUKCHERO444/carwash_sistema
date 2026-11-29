// Feature: compras-ingreso-mercaderia
// Module: compras/recibir.js
// Antes de confirmar la recepción de una compra se pregunta si el pago saldrá
// de la caja. Si sale de caja se mantiene el flujo original (egreso en caja);
// si se paga fuera de caja la compra se recibe igual, sin movimiento de caja.

import Swal from 'sweetalert2';

const isDarkMode = () => document.documentElement.classList.contains('dark');

const estilosAlerta = () => ({
    background: isDarkMode() ? '#0f172a' : '#ffffff',
    color: isDarkMode() ? '#e2e8f0' : '#1f2937',
});

// ── Funciones puras (testeables en Node) ──

/**
 * Traduce el resultado de la primera alerta (3 botones) al origen de pago.
 * @param {{isConfirmed?: boolean, isDenied?: boolean}} resultado
 * @returns {'caja'|'externo'|null}
 */
export function origenDesdeResultado(resultado) {
    if (resultado?.isConfirmed) return 'caja';
    if (resultado?.isDenied) return 'externo';
    return null;
}

/**
 * Texto del modal de confirmación según el origen del pago.
 * @param {'caja'|'externo'} origen
 * @param {string|number} total
 * @returns {string}
 */
export function mensajeConfirmacion(origen, total) {
    const importe = `S/ ${total}`;

    if (origen === 'externo') {
        return `¿Recibir esta compra sin egreso de caja? Se ingresarán las existencias y se actualizarán los costos (${importe}). No se registrará ningún movimiento en caja. Esta acción no se puede deshacer.`;
    }

    return `¿Recibir esta compra? Se ingresarán las existencias, se registrará el egreso en caja por ${importe} y se actualizarán los costos. Esta acción no se puede deshacer.`;
}

/**
 * Etiqueta del botón de confirmación según el origen del pago.
 * @param {'caja'|'externo'} origen
 * @returns {string}
 */
export function etiquetaConfirmacion(origen) {
    return origen === 'externo' ? 'Sí, recibir sin caja' : 'Sí, recibir compra';
}

// ── Inicialización en el navegador ──

/**
 * Pide el origen del pago. Devuelve 'caja', 'externo' o null si cancela.
 * @param {string} total
 * @returns {Promise<'caja'|'externo'|null>}
 */
async function preguntarOrigen(total) {
    const resultado = await Swal.fire({
        title: '¿De dónde saldrá el pago?',
        html: `El total de la compra es <b>S/ ${total}</b>.<br>Indica si el dinero saldrá de la caja o se pagará fuera de ella.`,
        icon: 'question',
        showDenyButton: true,
        showCancelButton: true,
        confirmButtonText: 'Desde caja',
        denyButtonText: 'Fuera de caja',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        confirmButtonColor: '#2563eb',
        denyButtonColor: '#6b7280',
        cancelButtonColor: '#9ca3af',
        ...estilosAlerta(),
    });

    return origenDesdeResultado(resultado);
}

/**
 * Confirma la recepción con el flujo que corresponde al origen elegido.
 * @param {'caja'|'externo'} origen
 * @param {string} total
 * @returns {Promise<boolean>}
 */
async function confirmarRecepcion(origen, total) {
    const resultado = await Swal.fire({
        title: mensajeConfirmacion(origen, total),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: etiquetaConfirmacion(origen),
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        ...estilosAlerta(),
    });

    return Boolean(resultado.isConfirmed);
}

/**
 * Inicializa el formulario de recepción de compra.
 */
export function initRecibirCompra() {
    if (typeof document === 'undefined') return;

    const form = document.querySelector('[data-recibir-compra]');
    if (!form || form.dataset.recibirInicializado === '1') return;
    form.dataset.recibirInicializado = '1';

    const inputOrigen = form.querySelector('[data-origen-pago]');
    const total = form.dataset.total || '0.00';

    form.addEventListener('submit', async (evento) => {
        // El segundo submit (ya confirmado) sigue su curso normal.
        if (form.dataset.recibirConfirmado === '1') return;

        evento.preventDefault();

        const origen = await preguntarOrigen(total);
        if (!origen) return;

        const confirmado = await confirmarRecepcion(origen, total);
        if (!confirmado) return;

        if (inputOrigen) inputOrigen.value = origen;

        form.dataset.recibirConfirmado = '1';
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initRecibirCompra());
    } else {
        initRecibirCompra();
    }
}
