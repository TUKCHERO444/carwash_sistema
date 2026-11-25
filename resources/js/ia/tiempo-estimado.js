/**
 * Módulo: ia/tiempo-estimado.js
 * Responsabilidad: calculadora pública de tiempo de atención.
 *
 * Solo envía ids de catálogo (tipo de vehículo y servicios). No hay datos
 * personales ni cookies: el endpoint es anónimo y devuelve un agregado.
 */

document.addEventListener('DOMContentLoaded', () => {
    const config = window.iaCalculadora ?? {};
    const form = document.getElementById('ia-calculadora');

    if (!form || !config.url) {
        return;
    }

    const selectTipo = document.getElementById('ia-tipo-vehiculo');
    const checkboxes = Array.from(form.querySelectorAll('input[name="servicios"]'));
    const boton = document.getElementById('ia-calcular');
    const resultado = document.getElementById('ia-resultado');
    const minutosEl = document.getElementById('ia-minutos');
    const rangoEl = document.getElementById('ia-rango');
    const notaEl = document.getElementById('ia-nota');
    const errorEl = document.getElementById('ia-error');
    const maxServicios = Number(config.maxServicios) || 6;

    const seleccionados = () => checkboxes.filter((checkbox) => checkbox.checked);

    const mostrarError = (mensaje) => {
        errorEl.textContent = mensaje;
        errorEl.classList.remove('hidden');
        resultado.classList.add('hidden');
    };

    const limpiarError = () => {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
    };

    const validarLimite = () => {
        const excedido = seleccionados().length > maxServicios;
        boton.disabled = excedido;

        if (excedido) {
            mostrarError(`Puedes elegir hasta ${maxServicios} servicios.`);
        } else if (errorEl.textContent.startsWith('Puedes elegir')) {
            limpiarError();
        }
    };

    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', validarLimite));

    const notaOrigen = (origen, muestra) => {
        switch (origen) {
            case 'modelo':
                return `Estimado con ${muestra.toLocaleString('es-PE')} atenciones históricas.`;
            case 'modelo (muestra limitada)':
                return 'Estimación basada en historia reciente; puede variar.';
            case 'media histórica':
                return 'Basado en el promedio histórico de tu tipo de vehículo.';
            default:
                return 'Estimación inicial mientras reunimos más historial.';
        }
    };

    const pintar = (datos) => {
        minutosEl.textContent = `≈ ${datos.minutos_estimados} min`;
        rangoEl.textContent = `Entre ${datos.rango[0]} y ${datos.rango[1]} minutos`;
        notaEl.textContent = notaOrigen(datos.origen, Number(datos.n_muestra) || 0);

        resultado.classList.remove('hidden');
        resultado.setAttribute('aria-busy', 'false');
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        limpiarError();

        if (seleccionados().length > maxServicios) {
            validarLimite();
            return;
        }

        const parametros = new URLSearchParams();
        if (selectTipo.value) {
            parametros.set('tipo_vehiculo', selectTipo.value);
        }
        seleccionados().forEach((checkbox) => parametros.append('servicios[]', checkbox.value));

        const textoOriginal = boton.innerHTML;
        boton.disabled = true;
        boton.textContent = 'Calculando…';
        resultado.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(`${config.url}?${parametros.toString()}`, {
                headers: { Accept: 'application/json' },
            });

            if (respuesta.status === 429) {
                throw new Error('Recibimos muchas consultas seguidas. Espera un minuto e intenta de nuevo.');
            }

            if (!respuesta.ok) {
                throw new Error('No pudimos calcular el tiempo. Intenta nuevamente.');
            }

            pintar(await respuesta.json());
        } catch (error) {
            mostrarError(error.message || 'No pudimos calcular el tiempo.');
        } finally {
            boton.disabled = false;
            boton.innerHTML = textoOriginal;
        }
    });
});
