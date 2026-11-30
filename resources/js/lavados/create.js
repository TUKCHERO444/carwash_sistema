/**
 * resources/js/lavados/create.js
 *
 * Lógica específica de la vista lavados/create.
 * Importa funciones compartidas desde ./shared.js.
 */

import {
    initBusquedaServicios,
    renderTablaServicios,
    sincronizarHiddens,
    initFotoPreview,
    calcularPrecio,
} from './shared.js';
import { initBuscadorPlaca } from '../buscador-placa.js';
import { Validation } from '../utils/validation.js';
import { initTrabajadoresSelector } from '../utils/trabajadores-selector.js';
import { initGateVerificacion } from '../utils/verificacion-placa.js';
import { initConsultaDniTicket } from '../utils/consulta-dni-ticket.js';

// ── Estado local ──
let items = []; // [{servicio_id, nombre, precio}]

// ── Indicador visual de precio estimado ──
// (no usa recalcularTotales completo — no hay descuento ni total en create)
function actualizarPrecioDisplay() {
    const vehiculoSelect = document.getElementById('tipo_vehiculo_id');
    const precioTipoVehiculo = parseFloat(
        vehiculoSelect?.options[vehiculoSelect.selectedIndex]?.dataset.precio ?? 0
    );
    const precio = calcularPrecio(precioTipoVehiculo, items);
    const display = document.getElementById('precio-display');
    if (display) display.value = precio.toFixed(2);

    sincronizarHiddens(items, 'form-lavado');
}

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
    actualizarPrecioDisplay();

    const inputBuscar = document.getElementById('buscar-servicio');
    if (inputBuscar) inputBuscar.value = '';
}

// ── Cambiar la cantidad de un servicio por unidad ──
function cambiarCantidad(idx, cantidad) {
    const item = items[idx];
    if (!item) return;

    item.cantidad = cantidad;
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    actualizarPrecioDisplay();
}

// ── Eliminar item de la tabla ──
function eliminarItem(idx) {
    items.splice(idx, 1);
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    actualizarPrecioDisplay();
}

// ── Inicialización al cargar el DOM ──
document.addEventListener('DOMContentLoaded', () => {
    const catalogoServicios = Array.isArray(window.catalogoServicios) ? window.catalogoServicios : [];
    items = (Array.isArray(window.oldServicios) ? window.oldServicios : [])
        .map((item) => {
            const servicio = catalogoServicios.find((s) => String(s.id) === String(item.servicio_id));
            if (!servicio) return null;

            return {
                servicio_id: servicio.id,
                nombre: servicio.nombre,
                precio: +parseFloat(servicio.precio).toFixed(2),
                cantidad: servicio.por_unidad ? Math.max(1, parseInt(item.cantidad ?? 1, 10) || 1) : 1,
                por_unidad: Boolean(servicio.por_unidad),
            };
        })
        .filter(Boolean);

    // Búsqueda de servicios con debounce
    initBusquedaServicios({
        inputId:      'buscar-servicio',
        resultadosId: 'resultados-busqueda',
        onAgregar:    onAgregarServicio,
    });

    // Buscador de placa para cliente frecuente (obligatorio en creación).
    // autoVerificar: tras un error de validación, la placa guardada se
    // reverifica sola en lugar de exigir otro clic en «Buscar cliente».
    initBuscadorPlaca({
        onVerificacion: initGateVerificacion({ formId: 'form-lavado' }),
        autoVerificar: true,
    });

    initConsultaDniTicket();

    // Selector de trabajadores (estilos + al menos 1 seleccionado)
    initTrabajadoresSelector('form-lavado');

    // Preview de foto (sin currentId — no hay foto previa en create)
    initFotoPreview('foto', 'foto-preview');

    // Actualizar precio al cambiar vehículo
    const vehiculoSelect = document.getElementById('tipo_vehiculo_id');
    if (vehiculoSelect) {
        vehiculoSelect.addEventListener('change', actualizarPrecioDisplay);
    }

    // Renderizar tabla y precio inicial
    renderTablaServicios(items, 'tbody-servicios', eliminarItem, cambiarCantidad);
    actualizarPrecioDisplay();

    // Validación del formulario
    const form = document.getElementById('form-lavado');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!Validation.validate(form)) {
                e.preventDefault();
            }
        });
    }
});
