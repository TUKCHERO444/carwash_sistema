// Feature: compras-ingreso-mercaderia
// Module: compras/recibir.js
// Recepción de compra: origen del pago (caja / fuera de caja) y desglose por
// medio de pago, incluido el pago mixto. El servidor vuelve a validar todo.

import Swal from 'sweetalert2';

const isDarkMode = () => document.documentElement.classList.contains('dark');

const estilosAlerta = () => ({
    background: isDarkMode() ? '#0f172a' : '#ffffff',
    color: isDarkMode() ? '#e2e8f0' : '#1f2937',
});

export const ETIQUETAS_TIPO_PAGO = {
    efectivo: 'Efectivo',
    yape: 'Yape',
    transferencia: 'Transferencia',
    tarjeta: 'Tarjeta',
};

// ── Funciones puras (testeables en Node) ──

/**
 * Suma de los montos de las líneas de pago, redondeada a 2 decimales.
 * @param {Array<{monto?: string|number}>} pagos
 * @returns {number}
 */
export function sumarPagos(pagos = []) {
    const total = pagos.reduce((acc, pago) => acc + (parseFloat(pago?.monto) || 0), 0);
    return +total.toFixed(2);
}

/**
 * ¿La suma de pagos iguala el total de la compra? (tolerancia de 1 céntimo)
 * @param {string|number} suma
 * @param {string|number} total
 * @returns {boolean}
 */
export function pagosCuadran(suma, total) {
    // Se compara en céntimos enteros: restar decimales crudos deja ruido de
    // punto flotante (0.010000000000000002 > 0.01) y rompe la tolerancia.
    const diferenciaCentimos = Math.round(
        Math.abs((parseFloat(suma) || 0) - (parseFloat(total) || 0)) * 100
    );

    return diferenciaCentimos <= 1;
}

/**
 * Etiqueta legible de un medio de pago.
 * @param {string} tipo
 * @returns {string}
 */
export function etiquetaTipoPago(tipo) {
    return ETIQUETAS_TIPO_PAGO[tipo] ?? tipo;
}

/**
 * Resumen legible del desglose: "Efectivo S/ 60.00 + Yape S/ 40.00".
 * @param {Array<{tipo_pago?: string, monto?: string|number}>} pagos
 * @returns {string}
 */
export function resumenPagos(pagos = []) {
    return pagos
        .filter((pago) => (parseFloat(pago?.monto) || 0) > 0)
        .map((pago) => {
            const monto = (parseFloat(pago.monto) || 0).toFixed(2);
            return `${etiquetaTipoPago(pago.tipo_pago)} S/ ${monto}`;
        })
        .join(' + ');
}

/**
 * Mensaje del modal de confirmación según el origen y el desglose.
 * @param {'caja'|'externo'} origen
 * @param {string|number} total
 * @param {Array<{tipo_pago?: string, monto?: string|number}>} pagos
 * @returns {string}
 */
export function mensajeConfirmacion(origen, total, pagos = []) {
    const importe = `S/ ${total}`;

    if (origen === 'externo') {
        return `¿Recibir esta compra sin egreso de caja? Se ingresarán las existencias y se actualizarán los costos (${importe}). No se registrará ningún movimiento en caja. Esta acción no se puede deshacer.`;
    }

    const desglose = resumenPagos(pagos);

    if (desglose === '') {
        return `¿Recibir esta compra? Se ingresarán las existencias, se registrará el egreso en caja por ${importe} y se actualizarán los costos. Esta acción no se puede deshacer.`;
    }

    const varios = pagos.filter((pago) => (parseFloat(pago?.monto) || 0) > 0).length > 1;

    return varios
        ? `¿Recibir esta compra? Se ingresarán las existencias y se registrarán ${pagos.length} egresos en caja (${desglose}) por un total de ${importe}. Esta acción no se puede deshacer.`
        : `¿Recibir esta compra? Se ingresarán las existencias, se registrará el egreso en caja por ${desglose} y se actualizarán los costos. Esta acción no se puede deshacer.`;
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

function leerPagos(form) {
    return Array.from(form.querySelectorAll('[data-pago-fila]')).map((fila) => ({
        tipo_pago: fila.querySelector('[data-pago-tipo]')?.value ?? 'efectivo',
        monto: fila.querySelector('[data-pago-monto]')?.value ?? '',
    }));
}

function reindexarFilas(form) {
    form.querySelectorAll('[data-pago-fila]').forEach((fila, indice) => {
        fila.querySelectorAll('[name]').forEach((campo) => {
            campo.name = campo.name.replace(/pagos\[[^\]]*\]/, `pagos[${indice}]`);
        });
    });
}

function aplicarOrigen(form, origen) {
    const bloqueCaja = form.querySelector('[data-pago-caja]');
    const notaExterno = form.querySelector('[data-pago-externo]');
    const esCaja = origen !== 'externo';

    bloqueCaja?.classList.toggle('hidden', !esCaja);
    notaExterno?.classList.toggle('hidden', esCaja);

    bloqueCaja?.querySelectorAll('select, input, button').forEach((campo) => {
        campo.disabled = !esCaja;
    });
}

function actualizarSuma(form) {
    const total = parseFloat(form.dataset.total) || 0;
    const suma = sumarPagos(leerPagos(form));
    const salida = form.querySelector('[data-pago-suma]');
    const error = form.querySelector('[data-pago-error]');
    const cuadra = pagosCuadran(suma, total);

    if (salida) {
        salida.textContent = `S/ ${suma.toFixed(2)}`;
    }

    if (error) {
        const mostrar = !cuadra;
        error.textContent = mostrar
            ? `La suma de los medios (S/ ${suma.toFixed(2)}) debe igualar el total (S/ ${total.toFixed(2)}).`
            : '';
        error.classList.toggle('hidden', !mostrar);
    }

    return cuadra;
}

async function confirmarRecepcion(origen, total, pagos) {
    const resultado = await Swal.fire({
        title: mensajeConfirmacion(origen, total, pagos),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: etiquetaConfirmacion(origen),
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: true,
        confirmButtonColor: '#16a34a',
        cancelButtonColor: '#6b7280',
        ...estilosAlerta(),
    });

    return Boolean(resultado.isConfirmed);
}

export function initRecibirCompra() {
    if (typeof document === 'undefined') return;

    const form = document.querySelector('[data-recibir-compra]');
    if (!form || form.dataset.recibirInicializado === '1') return;
    form.dataset.recibirInicializado = '1';

    const total = form.dataset.total || '0.00';
    const radios = Array.from(form.querySelectorAll('[data-origen-radio]'));
    const agregar = form.querySelector('[data-agregar-pago]');
    const filas = form.querySelector('[data-pago-filas]');
    const template = form.parentElement?.querySelector('[data-pago-template]')
        ?? document.querySelector('[data-pago-template]');

    const origenActual = () => radios.find((radio) => radio.checked)?.value ?? 'caja';

    const aplicar = () => aplicarOrigen(form, origenActual());
    radios.forEach((radio) => radio.addEventListener('change', aplicar));

    if (agregar && filas) {
        agregar.addEventListener('click', () => {
            if (!template) return;

            const nodo = template.content.cloneNode(true);
            const indice = filas.querySelectorAll('[data-pago-fila]').length;

            nodo.querySelectorAll('[name]').forEach((campo) => {
                campo.name = campo.name.replace('__index__', String(indice));
            });

            filas.appendChild(nodo);
            actualizarSuma(form);
            filas.querySelector('[data-pago-fila]:last-child [data-pago-monto]')?.focus();
        });
    }

    form.addEventListener('input', (evento) => {
        if (evento.target.matches('[data-pago-monto]')) {
            actualizarSuma(form);
        }
    });

    form.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-quitar-pago]');
        if (!boton) return;

        const fila = boton.closest('[data-pago-fila]');
        const totalFilas = form.querySelectorAll('[data-pago-fila]').length;

        if (fila && totalFilas > 1) {
            fila.remove();
            reindexarFilas(form);
            actualizarSuma(form);
        }
    });

    form.addEventListener('submit', async (evento) => {
        // El segundo submit (ya confirmado) sigue su curso normal.
        if (form.dataset.recibirConfirmado === '1') return;

        evento.preventDefault();

        const origen = origenActual();
        const pagos = origen === 'caja' ? leerPagos(form) : [];

        if (origen === 'caja' && !actualizarSuma(form)) {
            form.querySelector('[data-pago-error]')?.classList.remove('hidden');
            return;
        }

        const confirmado = await confirmarRecepcion(origen, total, pagos);
        if (!confirmado) return;

        form.dataset.recibirConfirmado = '1';
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });

    aplicar();
    actualizarSuma(form);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initRecibirCompra());
    } else {
        initRecibirCompra();
    }
}
