// Feature: limite-monto-caja
// Module: caja/limite-monto.js
// Recorta automáticamente el monto de apertura y del arqueo cuando lo
// digitado supera el límite permitido de dinero dentro de caja.

// ── Pure calculation function (exported for testing) ──

/**
 * Devuelve el valor a escribir en el input: el mismo texto si está dentro
 * del límite (o no es numérico), o el límite cuando lo supera.
 *
 * @param {string|number} valor Texto digitado en el input.
 * @param {number} limite Monto máximo permitido.
 * @returns {string|number} Valor original o el límite como texto.
 */
export function limitarMonto(valor, limite) {
    const numero = Number.parseFloat(valor);

    if (!Number.isFinite(numero) || numero <= limite) {
        return valor;
    }

    return String(Number(limite));
}

// ── Module initialisation ──

// Guard para entornos sin DOM (los tests de Node importan este módulo para
// ejercitar la función pura): en el navegador siempre está definido.
if (typeof document !== 'undefined') {
    const inicializar = () => {
        const inputs = document.querySelectorAll('input[data-limite-monto]');

        inputs.forEach((input) => {
            const limite = Number.parseFloat(input.dataset.limiteMonto);

            if (!Number.isFinite(limite)) {
                return;
            }

            const aplicarLimite = () => {
                const recortado = limitarMonto(input.value, limite);

                if (String(recortado) !== input.value) {
                    input.value = recortado;
                }
            };

            input.addEventListener('input', aplicarLimite);
            // Cubre valores precargados por old() o pegados con el mouse.
            input.addEventListener('change', aplicarLimite);
            aplicarLimite();
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }
}
