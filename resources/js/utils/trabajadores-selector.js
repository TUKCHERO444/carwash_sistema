/**
 * resources/js/utils/trabajadores-selector.js
 *
 * Comportamiento compartido del selector de trabajadores de lavados y
 * cambios de aceite. La validación de asistencia vive en el backend; aquí
 * solo se controla el estado visual y que haya al menos un trabajador
 * seleccionado antes de enviar.
 */

/**
 * Clasifica las opciones del selector separando asistentes y conservados.
 * Es una función pura (sin DOM) para poder probarla con Vitest.
 *
 * @param {Array<{id: number|string}>} asistentes
 * @param {Array<{id: number|string}>} conservados
 * @returns {{asistentes: Array, conservados: Array, ids: Set<number>}}
 */
export function clasificarTrabajadores(asistentes = [], conservados = []) {
    const ids = new Set(asistentes.map((trabajador) => Number(trabajador.id)));

    const conservadosUnicos = conservados
        .filter((trabajador) => !ids.has(Number(trabajador.id)))
        .filter((trabajador, indice, lista) => (
            lista.findIndex((otro) => Number(otro.id) === Number(trabajador.id)) === indice
        ));

    return { asistentes, conservados: conservadosUnicos, ids };
}

/**
 * Alterna las clases visuales de una opción según su checkbox.
 *
 * @param {HTMLInputElement} checkbox
 */
function actualizarEstilo(checkbox) {
    const opcion = checkbox.closest('.trabajador-option');
    if (!opcion) return;

    opcion.classList.toggle('border-blue-500', checkbox.checked);
    opcion.classList.toggle('bg-blue-50', checkbox.checked);
    opcion.classList.toggle('dark:bg-blue-900/20', checkbox.checked);
    opcion.classList.toggle('border-main', !checkbox.checked);
}

/**
 * Valida que el formulario tenga al menos un trabajador seleccionado.
 * Muestra u oculta el bloque de error existente.
 *
 * @param {HTMLFormElement} form
 * @returns {boolean}
 */
export function validarTrabajadoresSeleccionados(form) {
    if (!form) return false;

    const error = form.querySelector('#error-trabajadores');
    const haySeleccionados = form.querySelectorAll('.trabajador-checkbox:checked').length > 0;

    if (error) {
        error.classList.toggle('hidden', haySeleccionados);
    }

    if (!haySeleccionados && error) {
        error.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    return haySeleccionados;
}

/**
 * Inicializa el comportamiento del selector de trabajadores:
 * - alterna las clases visuales al marcar/desmarcar;
 * - bloquea el envío si no hay ningún trabajador seleccionado.
 *
 * @param {string} formId Id del formulario que contiene el selector.
 */
export function initTrabajadoresSelector(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.querySelectorAll('.trabajador-checkbox').forEach((checkbox) => {
        checkbox.addEventListener('change', () => actualizarEstilo(checkbox));
    });

    form.addEventListener('submit', (evento) => {
        if (!validarTrabajadoresSeleccionados(form)) {
            evento.preventDefault();
        }
    });
}
