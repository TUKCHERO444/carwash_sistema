// Feature: caja-conciliacion-arqueo-ciego
// Module: caja/conciliacion.js
// Diferencia por método digital (confirmado − esperado) y estado de conciliación.

// ── Funciones puras (exportadas para tests) ──

/**
 * Diferencia de un método digital: confirmado − esperado.
 * @param {number|string} confirmado
 * @param {number|string} esperado
 * @returns {number} Diferencia redondeada a 2 decimales.
 */
export function diferenciaMetodo(confirmado, esperado) {
    const c = parseFloat(confirmado);
    const e = parseFloat(esperado);
    if (Number.isNaN(c) || Number.isNaN(e)) return 0;
    return +(c - e).toFixed(2);
}

/**
 * Estado de conciliación a partir de los ids esperados y confirmados.
 * @param {Array<number|string>} esperados
 * @param {Array<number|string>} confirmados
 * @returns {'no_aplica'|'conciliada'|'pendiente'}
 */
export function estadoConciliacion(esperados = [], confirmados = []) {
    if (esperados.length === 0) return 'no_aplica';

    const setConfirmados = new Set(confirmados.map(String));
    const falta = esperados.some((id) => !setConfirmados.has(String(id)));

    return falta ? 'pendiente' : 'conciliada';
}

// ── Inicialización en el navegador ──

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const filas = document.querySelectorAll('[data-conciliacion-fila]');
        if (filas.length === 0) return;

        const clases = [
            'text-primary', 'text-green-600', 'text-red-600',
            'dark:text-green-400', 'dark:text-red-400',
        ];

        filas.forEach((fila) => {
            const input = fila.querySelector('input[type="number"]');
            const salida = fila.querySelector('[data-conciliacion-diferencia]');
            const esperado = parseFloat(fila.dataset.esperadoMetodo) || 0;
            if (!input || !salida) return;

            const actualizar = () => {
                salida.classList.remove(...clases);

                if (input.value.trim() === '') {
                    salida.textContent = '—';
                    salida.classList.add('text-primary');
                    return;
                }

                const diferencia = diferenciaMetodo(input.value, esperado);
                const signo = diferencia > 0 ? '+' : '';
                salida.textContent = `${signo}S/ ${diferencia.toFixed(2)}`;

                if (diferencia > 0) {
                    salida.classList.add('text-green-600', 'dark:text-green-400');
                } else if (diferencia < 0) {
                    salida.classList.add('text-red-600', 'dark:text-red-400');
                } else {
                    salida.classList.add('text-primary');
                }
            };

            input.addEventListener('input', actualizar);
            actualizar();
        });
    });
}
