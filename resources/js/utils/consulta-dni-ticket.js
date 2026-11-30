/**
 * Consulta DNI para los tickets de lavado y cambio de aceite.
 *
 * Reutiliza `utils/consultarDni.js` con el endpoint de tickets y muestra
 * un estado no bloqueante: cliente registrado, datos de la API o sin datos.
 */
import { initConsultarDni } from './consultarDni.js';

export function initConsultaDniTicket() {
    const estado = document.getElementById('dni-estado');

    initConsultarDni({
        endpoint: '/consulta-dni',
        btnId: 'btn-consultar-dni',
        dniId: 'dni',
        labelId: 'label-consultar-dni',
        alConsultar: (datos) => {
            if (!estado) {
                return;
            }

            estado.classList.remove('hidden');

            if (datos) {
                estado.textContent = datos.registrado
                    ? 'Cliente registrado: datos cargados.'
                    : 'Datos obtenidos de la API.';
                estado.className = 'mt-1 text-xs text-green-600';

                return;
            }

            estado.textContent = 'No se encontraron datos para ese DNI. Puedes completar el nombre manualmente.';
            estado.className = 'mt-1 text-xs text-amber-600';
        },
    });
}
