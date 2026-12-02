/**
 * Módulo: vehiculos/validate.js
 * Responsabilidad: Validación en submit para los formularios de vehículos (create y edit),
 * autocompletado de datos del vehículo desde la API de consulta de placa y consulta
 * del cliente por DNI (registrado localmente o, si no existe, en la API).
 * Sigue el patrón de validation.js — bloquea el envío si el formulario no es válido.
 */

import { Validation } from '../utils/validation.js';
import { initConsultarDni } from '../utils/consultarDni.js';
import { sanitizeValue } from '../utils/input-filters.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-vehiculo');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!Validation.validate(form)) {
                e.preventDefault();
            }
        });
    }

    initConsultarPlaca();
    initConsultarDniCliente();
});

/**
 * Autocompleta los campos del vehículo consultando la placa (datos locales o API).
 * Solo rellena los campos que estén vacíos.
 */
function initConsultarPlaca() {
    const btn = document.getElementById('btn-consultar-placa');
    const inputPlaca = document.getElementById('placa');
    if (!btn || !inputPlaca) return;

    btn.addEventListener('click', async () => {
        const placa = inputPlaca.value.trim();
        if (placa.length < 6) return;

        btn.disabled = true;
        const label = document.getElementById('label-consultar-placa');
        const textoOriginal = label ? label.textContent : '';
        if (label) label.textContent = 'Consultando...';

        try {
            const response = await fetch(`/vehiculos/consultar-placa?placa=${encodeURIComponent(placa)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) return;

            const data = await response.json();
            if (!data.success || !data.data) return;

            const { marca, modelo, serie, color, motor, vin } = data.data;
            autocompletar('marca', marca);
            autocompletar('modelo', modelo);
            autocompletar('serie', serie);
            autocompletar('color', color);
            autocompletar('motor', motor);
            autocompletar('vin', vin);
        } catch (error) {
            console.error('Error consultando placa:', error);
        } finally {
            btn.disabled = false;
            if (label) label.textContent = textoOriginal;
        }
    });
}

/**
 * Consulta el DNI del cliente: primero busca un cliente registrado y, si no
 * existe, pide los nombres a la API. El nombre se sobrescribe porque el DNI
 * es la identidad del dueño que se está asignando al vehículo.
 */
function initConsultarDniCliente() {
    const estado = document.getElementById('cliente-dni-estado');
    const inputDni = document.getElementById('dni');

    if (!inputDni) return;

    inputDni.addEventListener('input', () => mostrarEstado(''));

    initConsultarDni({
        endpoint: '/vehiculos/consultar-dni',
        sobrescribir: true,
        alConsultar: (datos) => {
            const nombre = datos
                ? (datos.nombre_completo
                    || [datos.nombres, datos.apellido_paterno, datos.apellido_materno].filter(Boolean).join(' '))
                : '';

            if (datos && datos.registrado) {
                mostrarEstado(`Cliente registrado: ${nombre}`, 'text-green-600 dark:text-green-400');
                completarTelefono(datos.telefono);
            } else if (nombre !== '') {
                mostrarEstado(`Datos de la API: ${nombre}`, 'text-blue-600 dark:text-blue-400');
            } else {
                mostrarEstado(
                    'No se encontró el DNI. Ingresa el nombre manualmente.',
                    'text-amber-600 dark:text-amber-400'
                );
            }
        },
    });

    function mostrarEstado(texto, color = 'text-secondary') {
        if (!estado) return;

        estado.textContent = texto;
        estado.className = `mt-1 text-xs ${color}`;
        estado.classList.toggle('hidden', texto === '');
    }

    function completarTelefono(telefono) {
        const campo = document.getElementById('telefono');
        if (campo && telefono && !campo.value.trim()) {
            campo.value = telefono;
        }
    }
}

function autocompletar(id, valor) {
    const campo = document.getElementById(id);
    if (!campo || !valor || campo.value) return;

    // La API puede devolver espacios o caracteres invisibles que el regex del
    // backend rechaza. Se aplica el mismo filtro del input para mostrarlo limpio.
    campo.value = sanitizeValue(campo, String(valor));
}
