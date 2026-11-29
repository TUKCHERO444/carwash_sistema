/**
 * Módulo: reportes/secciones.js
 * Responsabilidad: paginar de forma independiente cualquier sección de un
 * reporte sin recargar la vista completa. Cada bloque declara data-url y el
 * servidor devuelve únicamente el HTML de esa sección (10 filas por página).
 *
 * Markup esperado:
 *   <div class="reporte-seccion" data-seccion="..." data-url="...">
 *       <p class="reporte-seccion__error hidden"></p>
 *       <div class="reporte-seccion__contenido">...</div>
 *   </div>
 */

/** Parámetros de página que nunca deben viajar al endpoint de una sección. */
const CLAVES_PAGINA = [
    'page',
    'pagina_balance',
    'pagina_egresos',
    'pagina_detalle',
    'pagina_frecuencia',
    'pagina_productos',
    'pagina_personal',
    'pagina_trabajadores',
    'pagina_vehiculo',
    'pagina_servicio',
    'pagina_trabajador',
    'pagina_stock',
    'pagina_agregado',
];

/**
 * Construye el query string del endpoint conservando los filtros vigentes.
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
    const aviso = seccion.querySelector('.reporte-seccion__error');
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
    const contenido = seccion.querySelector('.reporte-seccion__contenido');
    const url = seccion.dataset.url;
    if (!contenido || !url) return;

    seccion.classList.add('opacity-60', 'pointer-events-none');
    seccion.setAttribute('aria-busy', 'true');
    mostrarError(seccion, null);

    try {
        const separador = url.includes('?') ? '&' : '?';
        const respuesta = await fetch(`${url}${separador}${parametrosSeccion(pagina)}`, {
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
        console.error('No se pudo paginar la sección del reporte.', error);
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
    document.querySelectorAll('.reporte-seccion').forEach((seccion) => {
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
