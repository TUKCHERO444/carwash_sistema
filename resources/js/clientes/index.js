// Feature: frecuencia-lavados-cliente
// Module: clientes/index.js
// Modales de resumen por cliente (lavados confirmados y cambios de aceite
// confirmados, solo lectura) y búsqueda/filtros del listado.

import { initBuscadorListado } from '../utils/buscador-listado.js';

// ── Pure rendering functions (exported for testing) ──

/**
 * Renders the vehicle list items for the lavados summary modal.
 * @param {Array<{placa: string, lavados: number}>} vehiculos
 * @returns {string} HTML string for <ul> content.
 */
export function renderVehiculosHTML(vehiculos) {
    if (!vehiculos.length) {
        return '<li>Sin vehículos registrados.</li>';
    }
    return vehiculos
        .map((v) => `<li>${v.placa} — ${v.lavados} ${v.lavados === 1 ? 'lavado' : 'lavados'}</li>`)
        .join('');
}

/**
 * Renders the vehicle list items for the cambios de aceite summary modal.
 * @param {Array<{placa: string, cambios: number}>} vehiculos
 * @returns {string} HTML string for <ul> content.
 */
export function renderVehiculosCambiosHTML(vehiculos) {
    if (!vehiculos.length) {
        return '<li>Sin vehículos registrados.</li>';
    }
    return vehiculos
        .map((v) => `<li>${v.placa} — ${v.cambios} ${v.cambios === 1 ? 'cambio' : 'cambios'}</li>`)
        .join('');
}

// ── Module initialisation ──

// Guard para entornos sin DOM (tests de Node importan este módulo para
// ejercitar las funciones puras): en el navegador siempre está definido.
if (typeof document !== 'undefined') {
    /**
     * Conecta un botón delegado con un modal de resumen cargado por Ajax.
     *
     * @param {Object} config
     * @param {string} config.atributo - Atributo que identifica el botón (ej. data-cliente-lavados).
     * @param {string} config.modalId
     * @param {string} config.cargandoId
     * @param {string} config.errorId
     * @param {string} config.contenidoId
     * @param {(datos: Object) => void} config.rellenar
     */
    function initModalResumen({ atributo, modalId, cargandoId, errorId, contenidoId, rellenar }) {
        const elCargando = document.getElementById(cargandoId);
        const elError = document.getElementById(errorId);
        const elContenido = document.getElementById(contenidoId);

        if (!elCargando || !elError || !elContenido) return;

        function mostrarEstado(estado) {
            elCargando.classList.toggle('hidden', estado !== 'cargando');
            elError.classList.toggle('hidden', estado !== 'error');
            elContenido.classList.toggle('hidden', estado !== 'listo');
        }

        // Delegación: las filas y tarjetas se reemplazan al buscar.
        document.addEventListener('click', async (event) => {
            const btn = event.target.closest(`[${atributo}]`);

            if (!btn) return;

            mostrarEstado('cargando');
            window.openModal(modalId);

            try {
                const res = await fetch(btn.dataset.url, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                const datos = await res.json();
                if (!datos.success) throw new Error('Respuesta inválida');
                rellenar(datos);
                mostrarEstado('listo');
            } catch (e) {
                mostrarEstado('error');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initBuscadorListado({
            inputId: 'buscador-clientes',
            formId: 'clientes-filtros',
            tbodyId: 'clientes-tbody',
            tarjetasId: 'clientes-cards',
            contenedorId: 'clientes-table-wrapper',
            sinResultadosId: 'clientes-no-results',
            infoId: 'clientes-search-info',
            paginacionId: 'clientes-pagination',
        });

        initModalResumen({
            atributo: 'data-cliente-lavados',
            modalId: 'modal-lavados-cliente',
            cargandoId: 'lavados-cargando',
            errorId: 'lavados-error',
            contenidoId: 'lavados-contenido',
            rellenar(datos) {
                document.getElementById('lavados-nombre').textContent = datos.cliente.nombre_completo ?? '—';
                document.getElementById('lavados-dni').textContent = datos.cliente.dni ?? 'No registrado';
                document.getElementById('lavados-telefono').textContent = datos.cliente.telefono ?? 'No registrado';
                document.getElementById('lavados-total').textContent = datos.resumen.total_lavados;

                const ultimo = datos.resumen.ultimo_lavado;
                document.getElementById('lavados-ultimo').textContent = ultimo
                    ? `${ultimo.fecha}${ultimo.placa ? ` · ${ultimo.placa}` : ''}${ultimo.vehiculo ? ` (${ultimo.vehiculo})` : ''}`
                    : 'Sin lavados confirmados';

                document.getElementById('lavados-vehiculos').innerHTML = renderVehiculosHTML(datos.resumen.vehiculos ?? []);
            },
        });

        initModalResumen({
            atributo: 'data-cliente-cambios',
            modalId: 'modal-cambios-cliente',
            cargandoId: 'cambios-cargando',
            errorId: 'cambios-error',
            contenidoId: 'cambios-contenido',
            rellenar(datos) {
                document.getElementById('cambios-nombre').textContent = datos.cliente.nombre_completo ?? '—';
                document.getElementById('cambios-dni').textContent = datos.cliente.dni ?? 'No registrado';
                document.getElementById('cambios-telefono').textContent = datos.cliente.telefono ?? 'No registrado';
                document.getElementById('cambios-total').textContent = datos.resumen.total_cambios;

                const ultimo = datos.resumen.ultimo_cambio;
                document.getElementById('cambios-ultimo').textContent = ultimo
                    ? `${ultimo.fecha}${ultimo.placa ? ` · ${ultimo.placa}` : ''}${ultimo.descripcion ? ` (${ultimo.descripcion})` : ''}`
                    : 'Sin cambios confirmados';

                document.getElementById('cambios-vehiculos').innerHTML = renderVehiculosCambiosHTML(datos.resumen.vehiculos ?? []);
            },
        });
    });
}
