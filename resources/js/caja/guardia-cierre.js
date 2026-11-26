const MENSAJE_CAJA_ABIERTA = 'La caja sigue abierta. Debes volver a Caja para cerrarla antes de salir.';
const CAJA_URL_POR_DEFECTO = '/caja';

let avisoVisible = false;

export function debeBloquearEnvio(guarda, destino) {
    return guarda === 'always' && (!destino || destino === '_self');
}

async function mostrarAvisoCajaAbierta(cajaUrl) {
    if (avisoVisible) {
        return;
    }

    avisoVisible = true;

    try {
        const { default: Swal } = await import('sweetalert2');
        const oscuro = document.documentElement.classList.contains('dark');

        await Swal.fire({
            icon: 'warning',
            title: 'Caja abierta',
            text: MENSAJE_CAJA_ABIERTA,
            confirmButtonText: 'Volver a Caja',
            confirmButtonColor: '#2563eb',
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCancelButton: false,
            focusConfirm: true,
            background: oscuro ? '#0f172a' : '#ffffff',
            color: oscuro ? '#e2e8f0' : '#1f2937',
        });
    } catch {
        window.alert(MENSAJE_CAJA_ABIERTA);
    } finally {
        avisoVisible = false;
    }

    window.location.assign(cajaUrl);
}

if (typeof document !== 'undefined') {
    const inicializar = () => {
        const cajaAbierta = document.body?.dataset.cajaAbierta === '1';

        if (!cajaAbierta) {
            return;
        }

        const cajaUrl = document.body?.dataset.cajaUrl || CAJA_URL_POR_DEFECTO;

        // No se registra `beforeunload`: el navegador lo dispara antes de que
        // la página pueda saber si el usuario retrocede, recarga o cierra la
        // pestaña, así que solo se bloquea el cierre de sesión explícito.
        document.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            const formulario = event.target;

            if (!(formulario instanceof HTMLFormElement)) {
                return;
            }

            if (debeBloquearEnvio(formulario.dataset.cajaGuard, formulario.target)) {
                event.preventDefault();
                mostrarAvisoCajaAbierta(cajaUrl);
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inicializar);
    } else {
        inicializar();
    }
}
