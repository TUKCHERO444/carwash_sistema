// Feature: arqueo-cierre-caja
// Module: caja/cerrar.js
// Vista previa de la diferencia del arqueo (contado − esperado).

// ── Pure calculation function (exported for testing) ──

/**
 * Calculates the cash count difference (counted − expected).
 * @param {number|string} contado
 * @param {number|string} esperado
 * @returns {number} Difference rounded to 2 decimals.
 */
export function calcularDiferencia(contado, esperado) {
    const c = parseFloat(contado) || 0;
    const e = parseFloat(esperado) || 0;
    return +(c - e).toFixed(2);
}

/**
 * Label for the difference: sobrante, faltante o coincide.
 * @param {number} diferencia
 * @returns {string}
 */
export function etiquetaDiferencia(diferencia) {
    if (diferencia > 0) return 'Sobrante';
    if (diferencia < 0) return 'Faltante';
    return 'Coincide';
}

// ── Module initialisation ──

// Guard para entornos sin DOM (tests de Node importan este módulo para
// ejercitar las funciones puras): en el navegador siempre está definido.
if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const input = document.getElementById('efectivo_contado');
        const preview = document.getElementById('diferencia-preview');
        const etiqueta = document.getElementById('diferencia-etiqueta');
        const card = document.querySelector('[data-diferencia-card]');
        if (!input || !preview) return;

        const esperado = parseFloat(input.dataset.esperado) || 0;

        const clasesTexto = [
            'text-primary', 'text-green-600', 'text-red-600',
            'dark:text-green-400', 'dark:text-red-400',
        ];
        const clasesEtiqueta = [
            'text-secondary', 'text-green-600', 'text-red-600',
            'dark:text-green-400', 'dark:text-red-400',
        ];
        const clasesCard = [
            'border-main', 'bg-gray-50', 'dark:bg-slate-800/50',
            'border-green-200', 'bg-green-50', 'dark:border-green-900/40', 'dark:bg-green-900/10',
            'border-red-200', 'bg-red-50', 'dark:border-red-900/40', 'dark:bg-red-900/10',
        ];

        function estadoNeutro() {
            card?.classList.remove(...clasesCard);
            card?.classList.add('border-main', 'bg-gray-50', 'dark:bg-slate-800/50');
        }

        function actualizar() {
            // Sin efectivo contado todavía: estado neutro, sin mostrar un
            // faltante ficticio por el campo vacío.
            if (input.value.trim() === '') {
                preview.textContent = 'S/ 0.00';
                preview.classList.remove(...clasesTexto);
                preview.classList.add('text-primary');

                if (etiqueta) {
                    etiqueta.textContent = 'Ingresa el efectivo contado';
                    etiqueta.classList.remove(...clasesEtiqueta);
                    etiqueta.classList.add('text-secondary');
                }

                estadoNeutro();
                return;
            }

            const diferencia = calcularDiferencia(input.value, esperado);
            preview.textContent = `S/ ${diferencia.toFixed(2)}`;

            preview.classList.remove(...clasesTexto);
            etiqueta?.classList.remove(...clasesEtiqueta);
            card?.classList.remove(...clasesCard);

            if (diferencia > 0) {
                preview.classList.add('text-green-600', 'dark:text-green-400');
                etiqueta?.classList.add('text-green-600', 'dark:text-green-400');
                card?.classList.add('border-green-200', 'bg-green-50', 'dark:border-green-900/40', 'dark:bg-green-900/10');
            } else if (diferencia < 0) {
                preview.classList.add('text-red-600', 'dark:text-red-400');
                etiqueta?.classList.add('text-red-600', 'dark:text-red-400');
                card?.classList.add('border-red-200', 'bg-red-50', 'dark:border-red-900/40', 'dark:bg-red-900/10');
            } else {
                preview.classList.add('text-primary');
                etiqueta?.classList.add('text-secondary');
                estadoNeutro();
            }

            if (etiqueta) etiqueta.textContent = etiquetaDiferencia(diferencia);
        }

        input.addEventListener('input', actualizar);
        actualizar();
    });
}
