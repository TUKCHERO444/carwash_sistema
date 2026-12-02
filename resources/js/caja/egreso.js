// Feature: egreso-clasificado
// Module: caja/egreso.js
// Muestra el selector de trabajador solo cuando la categoría del egreso es
// "Pago a trabajador". En el resto de categorías se oculta, se deshabilita y
// se limpia para no enviar un beneficiario que no corresponde.

// ── Función pura (testeable en Node) ──

/**
 * Indica si el campo trabajador debe mostrarse para la categoría elegida.
 * @param {string} categoria
 * @returns {boolean}
 */
export function debeMostrarTrabajador(categoria) {
    return categoria === 'pago_trabajador';
}

// ── Inicialización en el navegador ──

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const categoria = document.getElementById('categoria');
        const contenedor = document.querySelector('[data-egreso-trabajador]');
        const trabajador = document.getElementById('trabajador_id');
        const grid = document.querySelector('[data-egreso-pagos-grid]');

        if (!categoria || !contenedor || !trabajador) return;

        const opcionVacia = trabajador.querySelector('option[value=""]');

        function actualizar() {
            const mostrar = debeMostrarTrabajador(categoria.value);

            contenedor.classList.toggle('hidden', !mostrar);
            trabajador.disabled = !mostrar;
            trabajador.required = mostrar;

            if (opcionVacia) {
                opcionVacia.textContent = mostrar ? 'Seleccione un trabajador…' : 'Ninguno';
                opcionVacia.disabled = mostrar;
            }

            if (grid) {
                grid.classList.toggle('sm:grid-cols-2', mostrar);
                grid.classList.toggle('sm:grid-cols-1', !mostrar);
            }

            if (!mostrar) {
                trabajador.value = '';
            }
        }

        categoria.addEventListener('change', actualizar);
        actualizar();
    });
}
