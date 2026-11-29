/**
 * Módulo: utils/buscador-listado.js
 * Responsabilidad: búsqueda dinámica y filtros combinables para cualquier
 * listado del panel. Generaliza el patrón de `productos/index.js`:
 * - construye la URL con `q` + filtros no vacíos;
 * - lee los filtros desde el formulario GET;
 * - debounce de 400 ms y cancelación de peticiones anteriores;
 * - actualiza tabla, tarjetas, contador, paginación y estados vacíos.
 */

const DEBOUNCE_MS = 400;

/**
 * Construye la URL del endpoint combinando el texto y los filtros activos.
 * Excluye `q` del objeto de filtros (va aparte) y `page` (la búsqueda no
 * pagina). Los valores vacíos, nulos o indefinidos se omiten.
 *
 * @param {string} endpoint - URL base del endpoint, por ejemplo `/ventas/buscar`.
 * @param {string} q - Texto buscado.
 * @param {Object<string, string|number|boolean>} [filtros] - Filtros activos.
 * @returns {string} URL con query string.
 */
export function construirUrlBusqueda(endpoint, q, filtros = {}) {
    const params = new URLSearchParams();
    const texto = String(q ?? '').trim();

    if (texto !== '') {
        params.set('q', texto);
    }

    Object.entries(filtros).forEach(([clave, valor]) => {
        if (clave === 'q' || clave === 'page') return;
        if (valor === undefined || valor === null) return;
        if (String(valor).trim() === '') return;

        params.set(clave, valor);
    });

    const separador = endpoint.includes('?') ? '&' : '?';
    const query = params.toString();

    if (query === '') return endpoint;

    return `${endpoint}${separador}${query}`;
}

/**
 * Lee los campos de un formulario como objeto nombre → valor.
 *
 * @param {HTMLFormElement|null} form
 * @returns {Object<string, string>}
 */
export function leerFiltros(form) {
    if (!form) return {};

    return Object.fromEntries(new FormData(form).entries());
}

/**
 * Inicializa búsqueda + filtros de un listado.
 *
 * @param {Object} config
 * @param {string} config.inputId - Id del input de búsqueda.
 * @param {string} [config.formId] - Id del formulario de filtros.
 * @param {string} config.tbodyId - Id del <tbody> que se reemplaza.
 * @param {string} [config.tarjetasId] - Id del contenedor de tarjetas móviles.
 * @param {string} [config.contenedorId] - Id del wrapper de la tabla.
 * @param {string} [config.sinResultadosId] - Id del aviso de “sin resultados”.
 * @param {string} [config.infoId] - Id del contador de resultados.
 * @param {string} [config.paginacionId] - Id del bloque de paginación.
 * @param {string} [config.url] - Endpoint; por defecto `data-buscar-url`.
 */
export function initBuscadorListado({
    inputId,
    formId,
    tbodyId,
    tarjetasId,
    contenedorId,
    sinResultadosId,
    infoId,
    paginacionId,
    url,
}) {
    if (typeof document === 'undefined') return;

    const input = document.getElementById(inputId);
    const tbody = document.getElementById(tbodyId);

    if (!input || !tbody) return;

    const endpoint = url ?? input.dataset.buscarUrl;
    if (!endpoint) return;

    const form = formId ? document.getElementById(formId) : null;
    const tarjetas = tarjetasId ? document.getElementById(tarjetasId) : null;
    const contenedor = contenedorId ? document.getElementById(contenedorId) : null;
    const sinResultados = sinResultadosId ? document.getElementById(sinResultadosId) : null;
    const info = infoId ? document.getElementById(infoId) : null;
    const paginacion = paginacionId ? document.getElementById(paginacionId) : null;

    const original = {
        tbody: tbody.innerHTML,
        tarjetas: tarjetas?.innerHTML ?? '',
        paginacion: paginacion?.innerHTML ?? '',
    };

    let timer;
    let ultimaConsulta = input.value.trim();
    let controlador;

    const mostrarInfo = (texto) => {
        if (!info) return;

        info.textContent = texto;
        info.classList.remove('hidden');
    };

    function restaurar() {
        // Si la página se cargó con `?q=...`, el HTML original ya viene
        // filtrado. Al limpiar el buscador hay que volver a la URL sin `q`
        // para recuperar el listado completo (conservando los demás filtros).
        if (typeof window !== 'undefined') {
            const actual = new URL(window.location.href);

            if (actual.searchParams.has('q')) {
                actual.searchParams.delete('q');
                window.location.assign(actual.toString());

                return;
            }
        }

        tbody.innerHTML = original.tbody;

        if (tarjetas) {
            tarjetas.innerHTML = original.tarjetas;
            tarjetas.classList.remove('hidden');
        }

        if (paginacion) {
            paginacion.innerHTML = original.paginacion;
            paginacion.classList.remove('hidden');
        }

        contenedor?.classList.remove('hidden');
        sinResultados?.classList.add('hidden');
        info?.classList.add('hidden');

        if (info) info.textContent = '';

        ultimaConsulta = input.value.trim();
    }

    async function buscar(q) {
        ultimaConsulta = q;

        if (q === '') {
            restaurar();

            return;
        }

        controlador?.abort();
        controlador = new AbortController();

        try {
            const filtros = leerFiltros(form);
            const respuesta = await fetch(construirUrlBusqueda(endpoint, q, filtros), {
                signal: controlador.signal,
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

            paginacion?.classList.add('hidden');

            if (!data.total) {
                tbody.innerHTML = '';

                if (tarjetas) {
                    tarjetas.innerHTML = '';
                    tarjetas.classList.add('hidden');
                }

                contenedor?.classList.add('hidden');
                sinResultados?.classList.remove('hidden');
                mostrarInfo(`Sin resultados para «${q}»`);

                return;
            }

            tbody.innerHTML = data.html;

            if (tarjetas) {
                tarjetas.innerHTML = data.html_tarjetas ?? '';
                tarjetas.classList.remove('hidden');
            }

            contenedor?.classList.remove('hidden');
            sinResultados?.classList.add('hidden');

            const total = data.total;
            const texto = data.truncado
                ? `Mostrando ${data.mostrados} de ${total} resultados para «${q}»`
                : `${total} resultado${total !== 1 ? 's' : ''} para «${q}»`;

            mostrarInfo(texto);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('[buscador-listado] Error en la búsqueda:', error);
            }
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);

        const q = input.value.trim();

        if (q === ultimaConsulta) return;

        timer = setTimeout(() => buscar(q), DEBOUNCE_MS);
    });

    if (form) {
        form.querySelectorAll('[data-auto-submit]').forEach((elemento) => {
            elemento.addEventListener('change', () => {
                if (form.checkValidity()) {
                    form.requestSubmit();
                }
            });
        });

        const qOculto = form.querySelector('input[type="hidden"][name="q"]');

        if (qOculto) {
            input.addEventListener('input', () => {
                qOculto.value = input.value;
            });
        }
    }
}
