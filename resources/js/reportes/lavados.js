/**
 * Módulo: reportes/lavados.js
 * Responsabilidad: paginar de forma independiente cada sección del reporte de
 * lavados (Por vehículo, Por servicio, Por trabajador y Detalle) sin recargar
 * la vista completa. Cada bloque trae su propia URL en data-url y el servidor
 * devuelve únicamente el HTML de esa sección (10 filas por página).
 */

/** Parámetros de página que nunca deben viajar al endpoint de una sección. */
const CLAVES_PAGINA = ['page', 'pagina_vehiculo', 'pagina_servicio', 'pagina_trabajador', 'pagina_detalle'];

/**
 * Construye el query string del endpoint conservando los filtros vigentes
 * (desde, hasta, tipo de vehículo, servicio y trabajador).
 *
 * @param {number} pagina
 * @returns {string}
 */
export function parametrosSeccion(pagina) {
    const parametros = new URLSearchParams(window.location.search);

    CLAVES_PAGINA.forEach((clave) => parametros.delete(clave));
    parametros.delete('export');
    parametros.set('page', String(pagina));

    return parametros.toString();
}

/**
 * Muestra u oculta el mensaje de error de un bloque.
 *
 * @param {HTMLElement} seccion
 * @param {string|null} mensaje
 */
function mostrarError(seccion, mensaje) {
    const aviso = seccion.querySelector('.lavados-seccion__error');
    if (!aviso) return;

    aviso.textContent = mensaje ?? '';
    aviso.classList.toggle('hidden', !mensaje);
}

/**
 * Carga una página de la sección y reemplaza solo su contenido.
 *
 * @param {HTMLElement} seccion
 * @param {number} pagina
 */
async function cargarPagina(seccion, pagina) {
    const contenido = seccion.querySelector('.lavados-seccion__contenido');
    const url = seccion.dataset.url;
    if (!contenido || !url) return;

    seccion.classList.add('opacity-60', 'pointer-events-none');
    seccion.setAttribute('aria-busy', 'true');
    mostrarError(seccion, null);

    try {
        const respuesta = await fetch(`${url}?${parametrosSeccion(pagina)}`, {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        });

        if (!respuesta.ok) {
            throw new Error(`HTTP ${respuesta.status}`);
        }

        const datos = await respuesta.json();
        if (typeof datos.html !== 'string') {
            throw new Error('Respuesta sin HTML');
        }

        contenido.innerHTML = datos.html;
    } catch (error) {
        console.error('No se pudo paginar la sección del reporte de lavados.', error);
        mostrarError(seccion, 'No se pudo cargar la página solicitada. Intente nuevamente.');
    } finally {
        seccion.classList.remove('opacity-60', 'pointer-events-none');
        seccion.removeAttribute('aria-busy');
    }
}

/**
 * Activa la paginación por secciones (delegación de eventos para que siga
 * funcionando después de reemplazar el contenido).
 */
export function initPaginacionSecciones() {
    document.querySelectorAll('.lavados-seccion').forEach((seccion) => {
        seccion.addEventListener('click', (evento) => {
            const boton = evento.target.closest('[data-pagina]');
            if (!boton || boton.disabled || !seccion.contains(boton)) return;

            const pagina = Number.parseInt(boton.dataset.pagina, 10);
            if (!Number.isInteger(pagina) || pagina < 1) return;

            cargarPagina(seccion, pagina);
        });
    });
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', initPaginacionSecciones);
}
