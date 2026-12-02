// Feature: proveedor-crud
// Module: proveedores/consultar-ruc.js
// Consulta el RUC en api.json.pe desde el formulario de proveedores y, cuando
// devuelve datos, completa y bloquea los campos de identidad tributaria para
// que no se editen a mano.

const CAMPOS_RUC = ['razon_social', 'direccion', 'estado_tributario', 'condicion'];

const LIMITES_CAMPO = {
    razon_social: 150,
    direccion: 200,
    estado_tributario: 100,
    condicion: 100,
};

/**
 * Indica si el RUC tiene el formato consultable (11 dígitos).
 * @param {string} ruc
 * @returns {boolean}
 */
export function rucConsultable(ruc) {
    return /^\d{11}$/.test(String(ruc).trim());
}

/**
 * Inicializa la consulta de RUC del formulario de proveedores.
 */
export function initConsultarRuc() {
    if (typeof document === 'undefined') return;

    const form = document.getElementById('form-proveedor');
    const inputRuc = document.getElementById('ruc');
    const boton = document.getElementById('btn-consultar-ruc');
    const label = document.getElementById('label-consultar-ruc');
    const estado = document.getElementById('ruc-api-estado');

    if (!form || !inputRuc || !boton) return;

    const endpoint = form.dataset.consultarRucUrl;
    if (!endpoint) return;

    const campos = CAMPOS_RUC
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    let consultando = false;
    let ultimoRucConsultado = null;
    let timer;

    function mostrarEstado(texto, tipo = 'info') {
        if (!estado) return;

        estado.textContent = texto;
        estado.classList.remove(
            'hidden', 'text-secondary', 'text-green-600', 'text-red-600',
            'dark:text-green-400', 'dark:text-red-400'
        );

        if (tipo === 'exito') {
            estado.classList.add('text-green-600', 'dark:text-green-400');
        } else if (tipo === 'error') {
            estado.classList.add('text-red-600', 'dark:text-red-400');
        } else {
            estado.classList.add('text-secondary');
        }
    }

    function bloquearCampos(bloquear) {
        campos.forEach((campo) => {
            campo.readOnly = bloquear;
            campo.classList.toggle('cursor-not-allowed', bloquear);
            campo.classList.toggle('opacity-75', bloquear);
            campo.classList.toggle('ring-1', bloquear);
            campo.classList.toggle('ring-inset', bloquear);
            campo.classList.toggle('ring-gray-200', bloquear);
            campo.classList.toggle('dark:ring-slate-700', bloquear);
            campo.setAttribute('aria-readonly', bloquear ? 'true' : 'false');
        });
    }

    function limpiarCampos() {
        campos.forEach((campo) => {
            campo.value = '';
        });
    }

    function aplicarDatos(datos) {
        campos.forEach((campo) => {
            const limite = LIMITES_CAMPO[campo.id] ?? null;
            const valor = String(datos[campo.id] ?? '');

            campo.value = limite ? valor.slice(0, limite) : valor;
        });
    }

    async function consultar(ruc, { forzar = false } = {}) {
        if (consultando) return;
        if (!rucConsultable(ruc)) return;
        if (!forzar && ruc === ultimoRucConsultado) return;

        consultando = true;
        boton.disabled = true;
        if (label) label.textContent = 'Consultando…';
        mostrarEstado('Consultando SUNAT…', 'info');

        try {
            const respuesta = await fetch(`${endpoint}?ruc=${encodeURIComponent(ruc)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);

            const payload = await respuesta.json();
            const datos = payload.success && payload.data ? payload.data : null;

            if (datos && Object.keys(datos).length > 0) {
                aplicarDatos(datos);
                bloquearCampos(true);
                ultimoRucConsultado = ruc;
                mostrarEstado('Datos obtenidos de SUNAT. Los campos quedaron bloqueados.', 'exito');
            } else {
                bloquearCampos(false);
                ultimoRucConsultado = null;
                mostrarEstado('No se encontró información para este RUC. Puedes completar los datos manualmente.', 'error');
            }
        } catch (error) {
            console.error('Error consultando RUC:', error);
            bloquearCampos(false);
            ultimoRucConsultado = null;
            mostrarEstado('No se pudo consultar el RUC. Puedes completar los datos manualmente.', 'error');
        } finally {
            consultando = false;
            boton.disabled = false;
            if (label) label.textContent = 'Consultar RUC';
        }
    }

    boton.addEventListener('click', () => {
        consultar(inputRuc.value.trim(), { forzar: true });
    });

    inputRuc.addEventListener('input', () => {
        clearTimeout(timer);

        const ruc = inputRuc.value.trim();

        if (ruc !== ultimoRucConsultado) {
            // Si el RUC cambió después de una consulta exitosa, los datos
            // anteriores ya no corresponden: se desbloquean y se limpian.
            if (ultimoRucConsultado !== null) {
                bloquearCampos(false);
                limpiarCampos();
            }

            ultimoRucConsultado = null;
        }

        if (rucConsultable(ruc)) {
            timer = setTimeout(() => consultar(ruc), 500);
        }
    });

    inputRuc.addEventListener('blur', () => {
        const ruc = inputRuc.value.trim();

        if (rucConsultable(ruc) && ruc !== ultimoRucConsultado) {
            consultar(ruc);
        }
    });
}
