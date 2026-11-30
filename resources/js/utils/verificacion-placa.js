/**
 * resources/js/utils/verificacion-placa.js
 *
 * Gate de verificación de placa para las vistas de creación de tickets
 * (lavados y cambio de aceite). Mantiene bloqueados los campos del ticket
 * hasta que el buscador de placa notifique una verificación vigente.
 *
 * Estados que recibe desde `buscador-placa.js`:
 *   - 'encontrada'   → vehículo registrado: datos canónicos y solo lectura.
 *   - 'noEncontrada' → placa nueva: se permite el alta normal.
 *   - 'pendiente'    → el usuario editó la placa: se rebloquea y limpia.
 *   - 'error'        → falló la consulta: se mantiene bloqueado.
 */

/**
 * Solo una verificación terminada desbloquea el formulario. Un error de red
 * o una placa editada lo mantienen bloqueado.
 */
export function debeDesbloquear(estado) {
    return estado === 'encontrada' || estado === 'noEncontrada';
}

/**
 * Asigna un dato canónico al campo solo si el cliente verificado lo tiene.
 * Si no lo tiene (cliente fantasma), conserva lo que el usuario haya escrito,
 * incluidos los valores de `old()` que vuelven tras un error de validación.
 */
export function asignarCanonico(campo, valor) {
    if (!campo) return;

    const texto = valor === null || valor === undefined ? '' : String(valor).trim();

    if (texto !== '') campo.value = texto;
}

/**
 * Inicializa el gate y devuelve el callback que consume `initBuscadorPlaca`.
 *
 * @param {{ formId: string }} opciones
 * @returns {(evento: {estado: string, cliente?: object}) => void}
 */
export function initGateVerificacion({ formId }) {
    const form = document.getElementById(formId);
    const campos = document.getElementById('campos-ticket');
    const aviso = document.getElementById('aviso-verificacion');
    const avisoBloqueo = document.getElementById('aviso-verificacion-bloqueo');
    const avisoFantasma = document.getElementById('aviso-verificacion-fantasma');
    const camposCliente = {
        nombre: document.getElementById('nombre'),
        apellido_paterno: document.getElementById('apellido_paterno'),
        apellido_materno: document.getElementById('apellido_materno'),
        dni: document.getElementById('dni'),
        telefono: document.getElementById('telefono'),
    };
    const listaCampos = Object.values(camposCliente).filter(Boolean);

    let verificado = false;

    /**
     * Muestra el aviso en modo bloqueo, en modo cliente fantasma o lo oculta.
     *
     * @param {'bloqueo'|'fantasma'|null} tipo
     */
    function mostrarAviso(tipo) {
        if (!aviso) return;

        aviso.classList.toggle('hidden', tipo === null);
        avisoBloqueo?.classList.toggle('hidden', tipo !== 'bloqueo');
        avisoFantasma?.classList.toggle('hidden', tipo !== 'fantasma');
    }

    function bloquear({ limpiar = false } = {}) {
        verificado = false;
        if (campos) campos.disabled = true;
        mostrarAviso('bloqueo');

        listaCampos.forEach((campo) => {
            campo.readOnly = false;
            if (limpiar) campo.value = '';
        });
    }

    function desbloquear() {
        verificado = true;
        if (campos) campos.disabled = false;
        mostrarAviso(null);
    }

    const onVerificacion = ({ estado, cliente }) => {
        if (!debeDesbloquear(estado)) {
            bloquear({ limpiar: estado === 'pendiente' });

            return;
        }

        if (estado === 'encontrada') {
            const tieneNombre = Boolean(cliente?.nombre);
            const tieneDni = Boolean(cliente?.dni);
            const tieneTelefono = Boolean(cliente?.telefono);

            asignarCanonico(camposCliente.nombre, cliente?.nombre);
            asignarCanonico(camposCliente.apellido_paterno, cliente?.apellido_paterno);
            asignarCanonico(camposCliente.apellido_materno, cliente?.apellido_materno);
            asignarCanonico(camposCliente.dni, cliente?.dni);
            asignarCanonico(camposCliente.telefono, cliente?.telefono);

            desbloquear();

            // Solo se bloquea el dato que el dueño realmente tiene; si tiene
            // DNI pero no nombre, el nombre debe poder completarse.
            if (camposCliente.nombre) camposCliente.nombre.readOnly = tieneNombre;
            if (camposCliente.apellido_paterno) camposCliente.apellido_paterno.readOnly = tieneNombre;
            if (camposCliente.apellido_materno) camposCliente.apellido_materno.readOnly = tieneNombre;
            if (camposCliente.dni) camposCliente.dni.readOnly = tieneDni;
            if (camposCliente.telefono) camposCliente.telefono.readOnly = tieneTelefono;

            if (!tieneNombre && !tieneDni) mostrarAviso('fantasma');

            return;
        }

        // Placa no registrada: alta normal con datos editables.
        desbloquear();
        camposCliente.forEach((campo) => {
            campo.readOnly = false;
        });
    };

    form?.addEventListener('submit', (evento) => {
        if (verificado) return;

        evento.preventDefault();
        evento.stopImmediatePropagation();
        mostrarAviso('bloqueo');
        document.getElementById('placa')?.focus();
    });

    return onVerificacion;
}
