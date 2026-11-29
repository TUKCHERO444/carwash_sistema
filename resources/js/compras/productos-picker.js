// Feature: compras-ingreso-mercaderia
// Module: compras/productos-picker.js
// Buscador único de productos para el detalle de compras.
//
// Sustituye al autocomplete embebido en cada fila de la tabla: ese panel era
// `absolute` dentro de un `.overflow-x-auto`, por lo que el scroll horizontal
// del detalle lo recortaba ("queda hundido" y había que scrollear la tabla).
// Ahora el panel se monta en <body> con `position: fixed` y se maneja con
// teclado (↑ ↓ Enter Esc), así que nunca queda cortado.

import { escapeHtml } from '../utils/escape-html.js';
import { crearPanelFlotante } from '../utils/floating-panel.js';

/** Mínimo de caracteres para disparar la búsqueda. */
export const MIN_CARACTERES = 2;

/** Máximo de resultados visibles en el panel. */
export const MAX_RESULTADOS = 8;

/** Milisegundos de espera tras la última tecla. */
const DEBOUNCE_MS = 180;

/** Degradado de diacríticos para buscar sin distinguir tildes. */
const DIACRITICOS = /[\u0300-\u036f]/g;

/**
 * Normaliza un texto para compararlo: minúsculas, sin tildes y sin espacios
 * sobrantes.
 * @param {unknown} valor
 * @returns {string}
 */
export function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(DIACRITICOS, '')
        .toLowerCase()
        .trim();
}

/**
 * Filtra productos por nombre, sin distinguir mayúsculas ni tildes.
 *
 * Función pura para poder testearla en Node.
 *
 * @param {Array<{id: number|string, nombre: string}>} productos
 * @param {string} termino
 * @param {number} [limite]
 * @returns {Array}
 */
export function filtrarProductos(productos, termino, limite = MAX_RESULTADOS) {
    const consulta = normalizarTexto(termino);
    if (consulta.length < MIN_CARACTERES) return [];

    const lista = Array.isArray(productos) ? productos : [];
    return lista
        .filter((producto) => normalizarTexto(producto?.nombre).includes(consulta))
        .slice(0, Math.max(0, limite));
}

/**
 * Siguiente índice activo dentro de una lista, con vuelta circular.
 *
 * @param {number} actual - Índice actual (-1 = ninguno).
 * @param {number} total - Cantidad de elementos.
 * @param {number} [paso] - 1 para bajar, -1 para subir.
 * @returns {number} Índice válido o -1 si la lista está vacía.
 */
export function siguienteIndice(actual, total, paso = 1) {
    if (total <= 0) return -1;
    if (actual < 0) return paso > 0 ? 0 : total - 1;
    const base = ((Math.trunc(actual) % total) + total) % total;
    return ((base + paso) % total + total) % total;
}

/**
 * Agrega un producto al detalle. Si el producto ya está en una línea, suma la
 * cantidad en lugar de duplicar la fila (el backend exige `distinct`).
 *
 * Función pura: no muta el arreglo recibido.
 *
 * @param {Array<Object>} items
 * @param {{id: number|string, nombre: string, precio_compra?: number|string}} producto
 * @param {number} [cantidad]
 * @param {string} [destino]
 * @returns {{items: Array<Object>, accion: 'agregado'|'incrementado', idx: number}}
 */
export function agregarProductoAItems(items, producto, cantidad = 1, destino = 'comercial') {
    const base = Array.isArray(items) ? items : [];
    const cant = Math.max(1, parseInt(cantidad, 10) || 1);
    const indice = base.findIndex(
        (item) => String(item.producto_id) === String(producto?.id)
    );

    if (indice >= 0) {
        const existente = base[indice];
        const nuevaCantidad = (parseInt(existente.cantidad, 10) || 1) + cant;
        const actualizado = {
            ...existente,
            cantidad: nuevaCantidad,
            subtotal: +(nuevaCantidad * (parseFloat(existente.costo_unitario) || 0)).toFixed(2),
        };
        return {
            items: base.map((item, i) => (i === indice ? actualizado : item)),
            accion: 'incrementado',
            idx: indice,
        };
    }

    const costo = +(parseFloat(producto?.precio_compra) || 0).toFixed(2);
    const nuevo = {
        producto_id: producto?.id,
        nombre: producto?.nombre || '',
        cantidad: cant,
        costo_unitario: costo,
        subtotal: +(cant * costo).toFixed(2),
        destino: destino || 'comercial',
    };

    return { items: [...base, nuevo], accion: 'agregado', idx: base.length };
}

/**
 * Reemplaza el producto de una línea conservando cantidad y destino. Si el
 * producto nuevo ya está en otra línea, ambas se unifican en esa línea.
 *
 * Función pura: no muta el arreglo recibido.
 *
 * @param {Array<Object>} items
 * @param {number} indice
 * @param {{id: number|string, nombre: string, precio_compra?: number|string}} producto
 * @returns {{items: Array<Object>, accion: 'reemplazado'|'unificado'|'sin-cambios', idx: number}}
 */
export function reemplazarProductoEnItems(items, indice, producto) {
    const base = Array.isArray(items) ? items : [];
    const actual = base[indice];

    if (!actual || !producto) {
        return { items: base, accion: 'sin-cambios', idx: indice };
    }

    const cantidad = Math.max(1, parseInt(actual.cantidad, 10) || 1);
    const costo = +(parseFloat(producto.precio_compra) || 0).toFixed(2);
    const reemplazo = {
        producto_id: producto.id,
        nombre: producto.nombre || '',
        cantidad,
        costo_unitario: costo,
        subtotal: +(cantidad * costo).toFixed(2),
        destino: actual.destino || 'comercial',
    };

    const restantes = base.filter((_, i) => i !== indice);
    const duplicado = restantes.findIndex(
        (item) => String(item.producto_id) === String(producto.id)
    );

    if (duplicado >= 0) {
        const existente = restantes[duplicado];
        const cantidadFinal = (parseInt(existente.cantidad, 10) || 1) + cantidad;
        const unificado = {
            ...existente,
            cantidad: cantidadFinal,
            subtotal: +(cantidadFinal * (parseFloat(existente.costo_unitario) || 0)).toFixed(2),
        };
        return {
            items: restantes.map((item, i) => (i === duplicado ? unificado : item)),
            accion: 'unificado',
            idx: duplicado,
        };
    }

    return {
        items: base.map((item, i) => (i === indice ? reemplazo : item)),
        accion: 'reemplazado',
        idx: indice,
    };
}

/** Texto secundario de cada resultado (stock y último costo conocidos). */
function detalleProducto(producto) {
    const partes = [];
    const stock = parseFloat(producto?.stock);
    const costo = parseFloat(producto?.precio_compra);

    if (Number.isFinite(stock)) partes.push(`Stock actual: ${stock}`);
    if (Number.isFinite(costo)) partes.push(`Último costo: S/ ${costo.toFixed(2)}`);

    return partes.length ? partes.join(' · ') : 'Producto activo';
}

/**
 * Inicializa el buscador de productos del detalle de compra.
 *
 * @param {Object} [config]
 * @param {string} [config.inputId]
 * @param {string} [config.panelId]
 * @param {string} [config.estadoId]
 * @param {Array<Object>} [config.productos] - Catálogo local para búsqueda instantánea.
 * @param {string} [config.url] - Endpoint alternativo si no hay catálogo local.
 * @param {(producto: Object, contexto: {reemplazo: number|null}) => void} [config.onSeleccionar]
 * @param {(id: number|string) => boolean} [config.estaEnDetalle]
 * @returns {Object|null} API del buscador.
 */
export function initBuscadorProductos({
    inputId = 'buscar-producto-detalle',
    panelId = 'resultados-producto-detalle',
    estadoId = 'estado-buscar-producto',
    productos = [],
    url,
    onSeleccionar,
    estaEnDetalle,
} = {}) {
    const input = document.getElementById(inputId);
    const panel = document.getElementById(panelId);

    if (!input || !panel) return null;

    const estado = estadoId ? document.getElementById(estadoId) : null;
    const ayuda = estado?.dataset.ayuda?.trim() || estado?.textContent?.trim() || '';
    const flotante = crearPanelFlotante({ panel, ancla: input });
    const endpoint = url || input.dataset.buscarUrl || '';

    let resultados = [];
    let activo = -1;
    let timer = null;
    let avisoTimer = null;
    let controlador = null;
    let consulta = 0;
    let reemplazoIdx = null;

    const yaEnDetalle = (id) => (typeof estaEnDetalle === 'function' ? Boolean(estaEnDetalle(id)) : false);

    function restaurarAyuda() {
        if (!estado) return;
        estado.textContent = ayuda;
        estado.classList.remove('text-green-600', 'dark:text-green-400');
    }

    function avisar(texto) {
        if (!estado) return;
        estado.textContent = texto;
        estado.classList.add('text-green-600', 'dark:text-green-400');
        clearTimeout(avisoTimer);
        avisoTimer = setTimeout(restaurarAyuda, 4000);
    }

    function marcarActivo(indice) {
        activo = indice;
        panel.querySelectorAll('[data-indice]').forEach((opcion) => {
            const esActivo = Number(opcion.dataset.indice) === indice;
            opcion.setAttribute('aria-selected', esActivo ? 'true' : 'false');
            opcion.classList.toggle('bg-blue-50', esActivo);
            opcion.classList.toggle('dark:bg-blue-900/20', esActivo);
        });

        if (indice >= 0 && resultados.length) {
            const activoId = `opcion-producto-${indice}`;
            input.setAttribute('aria-activedescendant', activoId);

            // Scroll solo dentro del panel: `scrollIntoView` puede arrastrar la
            // página cuando el panel es `position: fixed`.
            const opcionActiva = panel.querySelector(`#${activoId}`);
            if (opcionActiva) {
                const arriba = opcionActiva.offsetTop;
                const abajo = arriba + opcionActiva.offsetHeight;
                if (arriba < panel.scrollTop) {
                    panel.scrollTop = arriba;
                } else if (abajo > panel.scrollTop + panel.clientHeight) {
                    panel.scrollTop = abajo - panel.clientHeight;
                }
            }
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function cerrar() {
        clearTimeout(timer);
        panel.classList.add('hidden');
        flotante.cerrar();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activo = -1;
    }

    function render(termino) {
        if (!resultados.length) {
            panel.innerHTML = `<p class="px-4 py-3 text-sm text-secondary">No se encontraron productos para “${escapeHtml(termino)}”.</p>`;
            activo = -1;
        } else {
            panel.innerHTML = resultados
                .map((producto, indice) => {
                    const agregado = yaEnDetalle(producto.id);
                    return `
                    <div id="opcion-producto-${indice}"
                         role="option"
                         aria-selected="false"
                         data-indice="${indice}"
                         class="flex cursor-pointer items-start justify-between gap-3 border-b border-main px-3 py-2.5 transition-colors last:border-0 hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-primary">${escapeHtml(producto.nombre)}</p>
                            <p class="text-xs text-secondary">${escapeHtml(detalleProducto(producto))}</p>
                        </div>
                        ${agregado ? '<span class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-medium text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">Ya agregado</span>' : ''}
                    </div>`;
                })
                .join('');
            activo = -1;
        }

        input.setAttribute('aria-expanded', 'true');
        flotante.abrir();
        marcarActivo(activo);
    }

    /**
     * Búsqueda local instantánea; si no hay catálogo cargado se usa el
     * endpoint. En ambos casos se descartan respuestas viejas.
     */
    async function buscar(termino) {
        const local = Array.isArray(productos) && productos.length > 0;

        if (local) {
            resultados = filtrarProductos(productos, termino);
            render(termino);
            return;
        }

        if (!endpoint) {
            resultados = [];
            render(termino);
            return;
        }

        const actual = ++consulta;
        controlador?.abort();
        controlador = new AbortController();

        try {
            const respuesta = await fetch(`${endpoint}?q=${encodeURIComponent(termino)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                signal: controlador.signal,
            });
            if (!respuesta.ok) throw new Error(`HTTP ${respuesta.status}`);
            const data = await respuesta.json();

            // Llegó tarde: el usuario ya cambió la consulta.
            if (actual !== consulta) return;

            resultados = Array.isArray(data) ? data.slice(0, MAX_RESULTADOS) : [];
            render(termino);
        } catch (error) {
            if (error?.name === 'AbortError') return;
            if (actual !== consulta) return;
            resultados = [];
            render(termino);
        }
    }

    function seleccionar(indice) {
        const producto = resultados[indice];
        if (!producto) return;

        const reemplazo = reemplazoIdx;
        const yaEstaba = yaEnDetalle(producto.id);

        reemplazoIdx = null;
        cerrar();
        input.value = '';

        const respuesta = onSeleccionar?.(producto, { reemplazo });
        const mensaje = respuesta?.mensaje
            || (reemplazo !== null
                ? `Se reemplazó la línea ${reemplazo + 1} por “${producto.nombre}”.`
                : yaEstaba
                    ? `Se sumó 1 a “${producto.nombre}”.`
                    : `Se agregó “${producto.nombre}”.`);

        avisar(mensaje);
    }

    function cancelarReemplazo() {
        if (reemplazoIdx === null) return;
        reemplazoIdx = null;
        input.value = '';
        restaurarAyuda();
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const termino = input.value.trim();

        if (termino.length < MIN_CARACTERES) {
            resultados = [];
            cerrar();
            return;
        }

        timer = setTimeout(() => buscar(termino), DEBOUNCE_MS);
    });

    input.addEventListener('keydown', (evento) => {
        switch (evento.key) {
            case 'ArrowDown':
            case 'ArrowUp': {
                if (!resultados.length) return;
                evento.preventDefault();
                marcarActivo(siguienteIndice(activo, resultados.length, evento.key === 'ArrowDown' ? 1 : -1));
                break;
            }
            case 'Enter': {
                if (!resultados.length) return;
                evento.preventDefault();
                seleccionar(activo >= 0 ? activo : 0);
                break;
            }
            case 'Escape': {
                if (panel.classList.contains('hidden') && reemplazoIdx === null) return;
                evento.preventDefault();
                cerrar();
                cancelarReemplazo();
                break;
            }
            case 'Tab':
                cerrar();
                break;
            default:
                break;
        }
    });

    panel.addEventListener('click', (evento) => {
        const opcion = evento.target.closest('[data-indice]');
        if (!opcion) return;
        seleccionar(Number(opcion.dataset.indice));
    });

    panel.addEventListener('mousemove', (evento) => {
        const opcion = evento.target.closest('[data-indice]');
        if (!opcion) return;
        const indice = Number(opcion.dataset.indice);
        if (indice !== activo) marcarActivo(indice);
    });

    document.addEventListener('click', (evento) => {
        if (input.contains(evento.target) || panel.contains(evento.target)) return;
        cancelarReemplazo();
        cerrar();
    });

    return {
        abrir() {
            input.focus();
            const termino = input.value.trim();
            if (termino.length >= MIN_CARACTERES) {
                buscar(termino);
            }
        },
        cerrar,
        cancelarReemplazo,
        iniciarReemplazo(indice, nombre) {
            reemplazoIdx = indice;
            input.value = nombre || '';
            if (estado) {
                estado.textContent = `Cambiando el producto de la línea ${indice + 1}. Elige otro o presiona Esc para cancelar.`;
                estado.classList.remove('text-green-600', 'dark:text-green-400');
            }
            input.focus();
            input.select();
            if (input.value.trim().length >= MIN_CARACTERES) {
                buscar(input.value.trim());
            }
        },
        get reemplazoIdx() {
            return reemplazoIdx;
        },
    };
}
