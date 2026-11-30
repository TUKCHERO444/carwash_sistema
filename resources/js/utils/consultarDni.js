/**
 * Módulo: utils/consultarDni.js
 * Responsabilidad: Autocompletado de nombre y apellidos consultando el DNI
 * (datos locales o API de api.json.pe). Reutilizado por los módulos de
 * clientes, trabajadores y vehículos. Sigue el patrón de vehiculos/validate.js —
 * por defecto solo rellena los campos vacíos y nunca bloquea el formulario.
 */

/**
 * Configura el botón "Consultar DNI" de un formulario.
 * @param {Object} config
 * @param {string} config.endpoint  URL del endpoint interno (ej. '/clientes/consultar-dni')
 * @param {string} [config.btnId='btn-consultar-dni']  ID del botón
 * @param {string} [config.dniId='dni']  ID del input DNI
 * @param {string} [config.labelId='label-consultar-dni']  ID del span del botón
 * @param {boolean} [config.sobrescribir=false]  Si es true, reemplaza el nombre/apellidos existentes
 * @param {(datos: Object|null) => void} [config.alConsultar]  Callback con los datos encontrados (o null)
 */
export function initConsultarDni(config) {
    const {
        endpoint,
        btnId = 'btn-consultar-dni',
        dniId = 'dni',
        labelId = 'label-consultar-dni',
        sobrescribir = false,
        alConsultar,
    } = config;

    const btn = document.getElementById(btnId);
    const inputDni = document.getElementById(dniId);
    if (!btn || !inputDni) return;

    btn.addEventListener('click', async () => {
        const dni = inputDni.value.trim();
        if (dni.length !== 8) return;

        btn.disabled = true;
        const label = document.getElementById(labelId);
        const textoOriginal = label ? label.textContent : '';
        if (label) label.textContent = 'Consultando...';

        try {
            const response = await fetch(`${endpoint}?dni=${encodeURIComponent(dni)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) return;

            const data = await response.json();
            const datos = data.success && data.data ? data.data : null;

            if (datos) {
                const { nombres, apellido_paterno, apellido_materno, telefono } = datos;
                autocompletar('nombre', nombres, sobrescribir);
                autocompletar('apellido_paterno', apellido_paterno, sobrescribir);
                autocompletar('apellido_materno', apellido_materno, sobrescribir);
                autocompletar('telefono', telefono, sobrescribir);
            }

            if (typeof alConsultar === 'function') {
                alConsultar(datos);
            }
        } catch (error) {
            console.error('Error consultando DNI:', error);
        } finally {
            btn.disabled = false;
            if (label) label.textContent = textoOriginal;
        }
    });
}

function autocompletar(id, valor, sobrescribir = false) {
    const campo = document.getElementById(id);
    if (campo && valor && (sobrescribir || !campo.value)) {
        campo.value = valor;
    }
}
