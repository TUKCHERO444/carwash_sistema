/**
 * Módulo: utils/buscador-lista.js
 * Responsabilidad: búsqueda dinámica por nombre para listados simples
 * (categorías, marcas…), con el mismo comportamiento del buscador de productos:
 * debounce de 400 ms, petición AJAX y contador de resultados. Al vaciar el campo
 * se restaura el listado original.
 *
 * El backend devuelve las filas ya renderizadas (`html`) para no duplicar en
 * JavaScript el markup de cada listado.
 */

const DEBOUNCE_MS = 400;

/**
 * Inicializa un buscador AJAX sobre un listado con filas reemplazables.
 *
 * @param {Object} config
 * @param {string} config.inputId        Id del input de búsqueda.
 * @param {string} config.tbodyId        Id del <tbody> que se reemplaza.
 * @param {string} config.contenedorId   Id del contenedor de la tabla (se oculta sin resultados).
 * @param {string} config.sinResultadosId Id del aviso de "sin resultados".
 * @param {string} [config.infoId]       Id del texto con el conteo de resultados.
 * @param {string} [config.paginacionId] Id del bloque de paginación (se oculta al buscar).
 * @param {string} [config.tarjetasId]   Id del contenedor de tarjetas móviles (se sincroniza por AJAX).
 * @param {string} [config.url]          URL del endpoint; por defecto data-buscar-url del input.
 */
export function initBuscadorLista({
    inputId,
    tbodyId,
    contenedorId,
    sinResultadosId,
    infoId,
    paginacionId,
    tarjetasId,
    url,
}) {
    const input = document.getElementById(inputId);
    const tbody = document.getElementById(tbodyId);

    if (!input || !tbody) return;

    const endpoint = url ?? input.dataset.buscarUrl;
    if (!endpoint) return;

    const contenedor = document.getElementById(contenedorId);
    const sinResultados = document.getElementById(sinResultadosId);
    const info = infoId ? document.getElementById(infoId) : null;
    const paginacion = paginacionId ? document.getElementById(paginacionId) : null;
    const tarjetas = tarjetasId ? document.getElementById(tarjetasId) : null;

    const tbodyOriginal = tbody.innerHTML;
    const tarjetasOriginal = tarjetas ? tarjetas.innerHTML : '';
    let debounceTimer;
    let ultimaConsulta = null;

    const mostrarInfo = (texto) => {
        if (!info) return;
        info.textContent = texto;
        info.classList.remove('hidden');
    };

    function restaurar() {
        tbody.innerHTML = tbodyOriginal;
        if (tarjetas) {
            tarjetas.innerHTML = tarjetasOriginal;
            tarjetas.classList.remove('hidden');
        }
        contenedor?.classList.remove('hidden');
        sinResultados?.classList.add('hidden');
        paginacion?.classList.remove('hidden');
        info?.classList.add('hidden');
        if (info) info.textContent = '';
        ultimaConsulta = null;
    }

    async function buscar(q) {
        ultimaConsulta = q;

        if (q === '') {
            restaurar();
            return;
        }

        try {
            const respuesta = await fetch(`${endpoint}?q=${encodeURIComponent(q)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);

            const data = await respuesta.json();

            if (!data.success) throw new Error('Respuesta no exitosa del servidor');

            // Ignorar respuestas que llegaron tarde: el usuario ya cambió el texto.
            if (q !== ultimaConsulta) return;

            // Mientras hay búsqueda activa el listado no está paginado.
            paginacion?.classList.add('hidden');

            if (!data.total) {
                tbody.innerHTML = '';
                if (tarjetas) {
                    tarjetas.innerHTML = '';
                    tarjetas.classList.add('hidden');
                }
                contenedor?.classList.add('hidden');
                sinResultados?.classList.remove('hidden');
                mostrarInfo(`Sin resultados para "${q}"`);
                return;
            }

            tbody.innerHTML = data.html;
            if (tarjetas) {
                tarjetas.innerHTML = data.html_tarjetas ?? '';
                tarjetas.classList.remove('hidden');
            }
            contenedor?.classList.remove('hidden');
            sinResultados?.classList.add('hidden');
            mostrarInfo(`${data.total} resultado${data.total !== 1 ? 's' : ''} para "${q}"`);
        } catch (error) {
            console.error('[buscador-lista] Error en la búsqueda:', error);
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const q = input.value.trim();

        if (q === ultimaConsulta) return;

        debounceTimer = setTimeout(() => buscar(q), DEBOUNCE_MS);
    });
}
