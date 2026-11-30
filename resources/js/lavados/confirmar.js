/**
 * resources/js/lavados/confirmar.js
 *
 * Lógica específica de la vista lavados/confirmar.
 * Importa funciones compartidas desde ./shared.js.
 * Lee datos iniciales desde variables globales expuestas por la vista Blade.
 */

import {
    initBusquedaServicios,
    renderTablaServicios,
    sincronizarHiddens,
    initFotoPreview,
    initMetodoPago,
    validarMixto,
    recalcularTotales,
} from './shared.js';
import { initBuscadorPlaca } from '../buscador-placa.js';
import { initConsultaDniTicket } from '../utils/consulta-dni-ticket.js';
import { initTrabajadoresSelector, validarTrabajadoresSeleccionados } from '../utils/trabajadores-selector.js';

// ── Datos iniciales desde la vista Blade ──
const serviciosConfirmar  = window.serviciosConfirmar  ?? [];
const confirmarMetodoPago = window.confirmarMetodoPago ?? 'efectivo';
const confirmarMontos     = window.confirmarMontos     ?? {};

// ── Estado local ──
let items = serviciosConfirmar.map(s => ({
    servicio_id: s.id,
    nombre:      s.nombre,
    precio:      +parseFloat(s.precio).toFixed(2),
    cantidad:    s.por_unidad ? Math.max(1, parseInt(s.cantidad ?? 1, 10) || 1) : 1,
    por_unidad:  Boolean(s.por_unidad),
}));

// ── Funciones específicas de confirmar expuestas en window ──

/**
 * Cambia la acción del formulario a la ruta de actualización (PUT)
 * y lo envía para guardar cambios sin confirmar el lavado.
 */
window.submitActualizar = function submitActualizar() {
    const form = document.getElementById('form-lavado');
    if (!form) return;

    if (!validarTrabajadoresSeleccionados(form)) return;

    form.action = window._confirmarUpdateUrl ?? form.action;

    // Agregar _method=PUT si no existe ya
    if (!form.querySelector('input[name="_method"]')) {
        const methodInput   = document.createElement('input');
        methodInput.type    = 'hidden';
        methodInput.name    = '_method';
        methodInput.value   = 'PUT';
        form.appendChild(methodInput);
    }

    form.submit();
};

/**
 * Solicita confirmación al usuario y, si acepta, envía el formulario
 * de eliminación del lavado.
 */
window.confirmarEliminacion = function confirmarEliminacion() {
    if (confirm('¿Estás seguro de eliminar este lavado? Esta acción no se puede deshacer.')) {
        const formEliminar = document.getElementById('form-eliminar');
        if (formEliminar) {
            formEliminar.submit();
        }
    }
};

// ── Callback para agregar un servicio desde la búsqueda ──
function onAgregarServicio(servicio) {
    if (items.find(i => i.servicio_id === servicio.id)) return; // sin duplicados

    items.push({
        servicio_id: servicio.id,
        nombre:      servicio.nombre,
        precio:      +parseFloat(servicio.precio).toFixed(2),
        cantidad:    1,
        por_unidad:  Boolean(servicio.por_unidad),
    });

    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
    sincronizarHiddens(items, 'form-lavado');

    const inputBuscar = document.getElementById('buscar-servicio');
    if (inputBuscar) inputBuscar.value = '';
}

// ── Cambiar la cantidad de un servicio por unidad ──
function cambiarCantidad(idx, cantidad) {
    const item = items[idx];
    if (!item) return;

    item.cantidad = cantidad;
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
    sincronizarHiddens(items, 'form-lavado');
}

// ── Eliminar item de la tabla ──
function eliminarItem(idx) {
    items.splice(idx, 1);
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
    sincronizarHiddens(items, 'form-lavado');
}

// ── Inicialización al cargar el DOM ──
document.addEventListener('DOMContentLoaded', () => {
    // Renderizar tabla con servicios pre-cargados
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);

    // Sincronizar hidden inputs con el estado inicial
    sincronizarHiddens(items, 'form-lavado');

    // Búsqueda de servicios con debounce
    initBusquedaServicios({
        inputId:      'buscar-servicio',
        resultadosId: 'resultados-busqueda',
        onAgregar:    onAgregarServicio,
    });

    // Buscador de placa para cliente frecuente
    initBuscadorPlaca();
    initConsultaDniTicket();

    // Selector de trabajadores (estilos + al menos 1 seleccionado)
    initTrabajadoresSelector('form-lavado');

    // Preview de foto con foto actual (currentId = 'foto-current')
    initFotoPreview('foto', 'foto-preview', 'foto-current');

    // Método de pago
    const options          = document.querySelectorAll('.metodo-pago-option');
    const radios           = document.querySelectorAll('.metodo-pago-radio');
    const bloqueMixto      = document.getElementById('bloque-mixto');
    const inputTotal       = document.getElementById('total');
    const inputAncla       = document.getElementById('precio');
    const toggleDescManual = document.getElementById('toggle-descuento-manual');

    const { actualizarUI } = initMetodoPago({
        options,
        radios,
        bloqueMixto,
        inputTotal,
        inputAncla,
        toggleDescManual,
    });

    // Restaurar método de pago guardado
    radios.forEach(r => {
        if (r.value === confirmarMetodoPago) r.checked = true;
    });

    // Restaurar montos mixtos guardados
    Object.entries(confirmarMontos ?? {}).forEach(([codigo, monto]) => {
        if (monto == null) return;
        const el = document.getElementById(`monto_${codigo}`);
        if (el) el.value = parseFloat(monto).toFixed(2);
    });

    // Actualizar UI de método de pago con el valor restaurado
    actualizarUI();

    const idsMontos = () => [...document.querySelectorAll('[data-monto-metodo]')].map(el => el.id);

    // Validación de mixto al cambiar montos
    idsMontos().forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', () =>
                validarMixto(inputTotal, idsMontos(), 'alerta-mixto')
            );
        }
    });

    // Re-validar mixto cuando el total cambia (evento emitido por initMetodoPago)
    if (inputTotal) {
        inputTotal.addEventListener('mixto:revalidar', () =>
            validarMixto(inputTotal, idsMontos(), 'alerta-mixto')
        );
    }

    // Vehículo cambia → recalcular
    const vehiculoSelect = document.getElementById('tipo_vehiculo_id');
    if (vehiculoSelect) {
        vehiculoSelect.addEventListener('change', () => {
            recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
            sincronizarHiddens(items, 'form-lavado');
        });
    }

    // Toggle descuento por porcentaje
    const toggleDescuento = document.getElementById('toggle-descuento');
    if (toggleDescuento) {
        toggleDescuento.addEventListener('change', function () {
            document.getElementById('campo-porcentaje')?.classList.toggle('hidden', !this.checked);
            if (this.checked) {
                if (inputTotal) {
                    inputTotal.readOnly = false;
                    inputTotal.classList.remove('bg-slate-50', 'dark:bg-slate-800/50');
                }
            } else if (!toggleDescManual?.checked) {
                if (inputTotal) {
                    inputTotal.readOnly = true;
                    inputTotal.classList.add('bg-slate-50', 'dark:bg-slate-800/50');
                }
            }
            recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
            sincronizarHiddens(items, 'form-lavado');
        });
    }

    // Porcentaje de descuento
    const porcentajeInput = document.getElementById('porcentaje');
    if (porcentajeInput) {
        porcentajeInput.addEventListener('input', function () {
            const errorEl = document.getElementById('error-porcentaje');
            if (parseFloat(this.value) > 100) {
                this.value = 100;
                if (errorEl) errorEl.classList.remove('hidden');
            } else {
                if (errorEl) errorEl.classList.add('hidden');
            }
            recalcularTotales(items, 'tipo_vehiculo_id', 'precio', 'total', 'toggle-descuento', 'porcentaje');
            sincronizarHiddens(items, 'form-lavado');
        });
    }

    // No recalcular totales en carga — preservar precio/total guardados del servidor
});
