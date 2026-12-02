// Feature: compras-ingreso-mercaderia
// Module: compras/detalle.js
// Lógica compartida por los formularios de alta y edición de compras: líneas
// del detalle, totales, validación por fila y buscador de productos.
//
// La tabla ya no contiene un autocomplete por fila. El producto se elige en un
// único buscador encima del detalle, así ningún panel queda atrapado por el
// `overflow-x-auto` de la tabla.

import Swal from 'sweetalert2';
import { escapeHtml } from '../utils/escape-html.js';
import { estilosAlerta } from '../utils/alerta-tema.js';
import { initBusquedaProveedores } from './buscar-proveedores.js';
import {
    initBuscadorProductos,
    agregarProductoAItems,
    reemplazarProductoEnItems,
} from './productos-picker.js';

/**
 * Destino por defecto de una línea de compra: mercadería destinada a
 * comercialización / operación facturable.
 */
export const DESTINO_POR_DEFECTO = 'comercial';

/** Campos que viajan como inputs ocultos de cada línea de detalle. */
const CAMPOS_DETALLE = ['producto_id', 'cantidad', 'costo_unitario', 'subtotal', 'destino'];

/** Clases que marcan visualmente un campo inválido. */
const CLASES_CAMPO_INVALIDO = ['border-red-400', 'focus:ring-red-500'];

// ── Funciones puras (testeables en Node) ──

/**
 * Calcula el total a partir de los subtotales.
 * @param {Array<{subtotal: number}>} items
 * @returns {number}
 */
export function calcularTotal(items) {
    return +items.reduce((acc, item) => acc + item.subtotal, 0).toFixed(2);
}

/**
 * Calcula el subtotal de una línea.
 * @param {number} cantidad
 * @param {number} costoUnitario
 * @returns {number}
 */
export function calcularSubtotal(cantidad, costoUnitario) {
    return +(cantidad * costoUnitario).toFixed(2);
}

/**
 * ¿El costo unitario deja el margen en negativo frente al precio de venta?
 *
 * Solo aplica cuando ambos importes son positivos: los productos de consumo
 * interno no tienen precio de venta y no pueden quedar "incoherentes".
 *
 * Función pura para poder testearla en Node.
 *
 * @param {number|string} costoUnitario
 * @param {number|string|null|undefined} precioVenta
 * @returns {boolean}
 */
export function margenNegativo(costoUnitario, precioVenta) {
    const costo = parseFloat(costoUnitario);
    const venta = parseFloat(precioVenta);

    return Number.isFinite(costo) && Number.isFinite(venta)
        && costo > 0 && venta > 0 && costo > venta;
}

/**
 * Construye las <option> del selector de destino de una línea.
 * @param {Object<string, string>} destinos - Catálogo destino → etiqueta.
 * @param {string} [seleccionado] - Destino marcado en la línea.
 * @returns {string} HTML de las opciones.
 */
export function opcionesDestinoHTML(destinos, seleccionado = DESTINO_POR_DEFECTO) {
    const catalogo = Object.entries(destinos || {});
    // Sin catálogo disponible se garantiza al menos la opción por defecto.
    const opciones = catalogo.length
        ? catalogo
        : [[DESTINO_POR_DEFECTO, 'Comercialización / Operación']];
    const valor = seleccionado || DESTINO_POR_DEFECTO;

    return opciones
        .map(([valorOpcion, etiqueta]) => {
            const selected = valorOpcion === valor ? ' selected' : '';
            return `<option value="${escapeHtml(valorOpcion)}"${selected}>${escapeHtml(etiqueta)}</option>`;
        })
        .join('');
}

/**
 * Renderiza el cuerpo de la tabla de detalle.
 *
 * @param {Array<{producto_id: number, nombre: string, cantidad: number, costo_unitario: number, subtotal: number, destino: string}>} items
 * @param {Array<{id: number, nombre: string, stock?: number}>} productos
 * @param {Object<string, string>} [destinos]
 * @returns {string} HTML de las filas.
 */
export function renderTablaHTML(items, productos = [], destinos = {}) {
    if (!items.length) {
        return `
        <tr class="no-items-row">
            <td colspan="6" class="px-6 py-10 text-center">
                <svg class="mx-auto mb-2 h-8 w-8 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-1.6 8h13.2M10 21a1 1 0 11-2 0 1 1 0 012 0zm8 0a1 1 0 11-2 0 1 1 0 012 0z"/>
                </svg>
                <p class="text-sm font-medium text-primary">Aún no hay productos en la compra</p>
                <p class="mt-1 text-xs text-secondary">Usa el buscador de arriba para agregar la primera línea.</p>
            </td>
        </tr>`;
    }

    return items
        .map((item, idx) => {
            const producto = item.producto_id
                ? productos.find((p) => p.id == item.producto_id)
                : null;
            const nombre = producto?.nombre || item.nombre || 'Producto sin nombre';
            const stock = producto?.stock;
            const metaStock = stock !== undefined && stock !== null && stock !== ''
                ? `<p class="mt-0.5 text-xs text-secondary">Stock actual: ${escapeHtml(stock)}</p>`
                : '';
            const incoherente = margenNegativo(item.costo_unitario, producto?.precio_venta);
            const badgeMargen = `
                        <p class="mt-1 ${incoherente ? '' : 'hidden'}" data-margen-wrap>
                            <span data-margen-badge
                                  title="El costo de compra supera el precio de venta"
                                  class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700 dark:bg-red-900/30 dark:text-red-400">
                                Costo &gt; precio de venta
                            </span>
                        </p>`;
            const subtotal = item.costo_unitario > 0
                ? `S/ ${Number(item.subtotal || 0).toFixed(2)}`
                : '';

            return `
        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors" data-idx="${idx}">
            <td class="min-w-[12rem] px-3 py-4 md:px-4 md:py-6">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-primary">${escapeHtml(nombre)}</p>
                        ${metaStock}
                        ${badgeMargen}
                    </div>
                    <button type="button" data-accion="cambiar-producto" data-idx="${idx}"
                        class="shrink-0 text-xs font-medium text-blue-600 transition-colors hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300">
                        Cambiar
                    </button>
                </div>
            </td>
            <td class="px-3 py-4 md:px-4 md:py-6">
                <select data-destino data-idx="${idx}"
                    aria-label="Destino de la línea ${idx + 1}"
                    class="w-44 border border-main rounded px-2 py-1 text-sm input-main">
                    ${opcionesDestinoHTML(destinos, item.destino)}
                </select>
            </td>
            <td class="px-3 py-4 md:px-4 md:py-6">
                <input type="number" min="1" max="999999" step="1" inputmode="numeric"
                    value="${escapeHtml(item.cantidad ?? 1)}"
                    data-campo="cantidad"
                    aria-label="Cantidad de la línea ${idx + 1}"
                    class="w-24 border border-main rounded px-2 py-1 text-sm input-main"
                    required>
            </td>
            <td class="px-3 py-4 md:px-4 md:py-6">
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-2 text-sm text-secondary">S/</span>
                    <input type="number" min="0" max="9999999.99" step="0.01" inputmode="decimal"
                        value="${escapeHtml(item.costo_unitario > 0 ? item.costo_unitario.toFixed(2) : '')}"
                        data-campo="costo"
                        aria-label="Costo unitario de la línea ${idx + 1}"
                        class="w-28 pl-6 pr-2 py-1 border border-main rounded text-sm input-main"
                        required
                        placeholder="0.00">
                </div>
            </td>
            <td class="px-3 py-4 md:px-4 md:py-6 text-sm text-secondary font-mono">
                <span data-subtotal>${subtotal}</span>
            </td>
            <td class="px-3 py-4 md:px-4 md:py-6">
                <button type="button" data-accion="eliminar" data-idx="${idx}"
                    class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 text-xs font-medium">
                    Eliminar
                </button>
            </td>
        </tr>`;
        })
        .join('');
}

/**
 * Decide el conjunto de líneas con el que arranca el detalle.
 *
 * Prioridad:
 * 1. `opciones.detalle` (consumidores explícitos / pruebas).
 * 2. `old('detalle')` tras un error de validación: lo escrito por el usuario.
 * 3. Hidden inputs impresos por la vista de edición (líneas de BD).
 *
 * Es una función pura para poder testearla en Node, sin DOM.
 *
 * @param {Array<Object>|undefined} detalleOpciones
 * @param {Array<Object>|undefined} detalleOld
 * @param {Array<Object>} detalleHiddens
 * @returns {Array<Object>}
 */
export function resolverDetallePrevio(detalleOpciones, detalleOld, detalleHiddens) {
    if (Array.isArray(detalleOpciones) && detalleOpciones.length) {
        return detalleOpciones;
    }

    if (Array.isArray(detalleOld) && detalleOld.length) {
        return detalleOld;
    }

    return Array.isArray(detalleHiddens) ? detalleHiddens : [];
}

/**
 * Sincroniza los inputs ocultos del formulario con el arreglo de líneas.
 * @param {Array<Object>} items
 * @param {HTMLFormElement} form
 * @param {string} className - Clase que identifica los inputs a reemplazar.
 * @param {string[]} fields
 */
export function sincronizarHiddens(items, form, className, fields) {
    form.querySelectorAll(`.${className}`).forEach((el) => el.remove());
    items.forEach((item, idx) => {
        fields.forEach((field) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `detalle[${idx}][${field}]`;
            input.value = item[field];
            input.className = className;
            form.appendChild(input);
        });
    });
}

// ── Inicialización en el navegador ──

/**
 * Arma el arreglo de líneas a partir del detalle previo (old input) o de los
 * inputs ocultos que dejó el servidor.
 * @param {Array<Object>} lista
 * @param {Array<Object>} productos
 * @returns {Array<Object>}
 */
function normalizarDetalle(lista, productos) {
    return (Array.isArray(lista) ? lista : [])
        .filter((item) => item && (item.producto_id || item.cantidad || item.costo_unitario))
        .map((item) => {
            const productoId = item.producto_id || '';
            const producto = productoId
                ? productos.find((p) => p.id == productoId)
                : null;
            const cantidad = parseInt(item.cantidad, 10) || 1;
            const costo = parseFloat(item.costo_unitario) || 0;

            return {
                producto_id: productoId,
                nombre: producto?.nombre || '',
                cantidad,
                costo_unitario: costo,
                subtotal: calcularSubtotal(cantidad, costo),
                destino: item.destino || DESTINO_POR_DEFECTO,
            };
        });
}

/**
 * Inicializa el detalle dinámico del formulario de compra.
 *
 * @param {Object} [opciones]
 * @param {Array<Object>} [opciones.productos]
 * @param {Object<string, string>} [opciones.destinos]
 * @param {Array<Object>} [opciones.detalle]
 * @returns {{refrescar: Function, obtenerItems: Function}|null}
 */
export function initDetalleCompra(opciones = {}) {
    if (typeof document === 'undefined') return null;

    const form = document.getElementById('form-compra');
    const tbody = document.getElementById('tbody-detalle');

    if (!form || !tbody || form.dataset.detalleInicializado === '1') return null;
    form.dataset.detalleInicializado = '1';

    const productos = opciones.productos
        ?? (typeof window !== 'undefined' ? window.productos : [])
        ?? [];
    const destinos = opciones.destinos
        ?? (typeof window !== 'undefined' ? window.destinos : {})
        ?? {};
    const inputSubtotal = document.getElementById('subtotal');
    const inputTotal = document.getElementById('total');
    const errorDetalle = document.getElementById('error-detalle');
    const btnAgregar = document.getElementById('btn-agregar-linea');

    // El detalle previo puede venir por opciones, por `old('detalle')` después
    // de un error de validación o por los hidden inputs que imprime la vista de
    // edición con las líneas guardadas en BD. Lo que escribió el usuario
    // siempre debe ganar sobre la BD.
    const detallePrevio = resolverDetallePrevio(
        opciones.detalle,
        typeof window !== 'undefined' ? window.oldDetalle : undefined,
        leerHiddens(),
    );

    let items = normalizarDetalle(detallePrevio, productos);

    // Autocomplete de proveedores (cabecera del formulario). Vive en su propio
    // módulo y debe inicializarse aquí: create.js y edit.js delegan todo el
    // formulario en esta función compartida.
    initBusquedaProveedores({
        inputId: 'buscar-proveedor',
        resultadosId: 'resultados-proveedores',
        hiddenInputId: 'proveedor_id',
    });

    const picker = initBuscadorProductos({
        productos,
        estaEnDetalle: (id) => items.some((item) => String(item.producto_id) === String(id)),
        onSeleccionar: (producto, { reemplazo } = {}) => {
            if (reemplazo !== null && reemplazo !== undefined && items[reemplazo]) {
                const resultado = reemplazarProductoEnItems(items, reemplazo, producto);
                items = resultado.items;
                refrescar();
                avisarPrecioIncoherente(resultado.idx);

                return {
                    mensaje: resultado.accion === 'unificado'
                        ? `Se unificó la línea con “${producto.nombre}” (cantidad sumada).`
                        : `Se reemplazó la línea ${reemplazo + 1} por “${producto.nombre}”.`,
                };
            }

            const resultado = agregarProductoAItems(items, producto, 1, DESTINO_POR_DEFECTO);
            items = resultado.items;
            refrescar();
            avisarPrecioIncoherente(resultado.idx);

            return {
                mensaje: resultado.accion === 'incrementado'
                    ? `Se sumó 1 a “${producto.nombre}”.`
                    : `Se agregó “${producto.nombre}”.`,
            };
        },
    });

    // ── Estado y render ──

    function leerHiddens() {
        const temporales = [];
        form.querySelectorAll('input[name^="detalle["]').forEach((input) => {
            const match = input.name.match(/detalle\[(\d+)\]\[(\w+)\]/);
            if (!match) return;
            const [, idx, campo] = match;
            if (!temporales[idx]) temporales[idx] = {};
            temporales[idx][campo] = input.value;
        });
        return temporales.filter(Boolean);
    }

    function recalcularTotales() {
        const total = calcularTotal(items);
        if (inputSubtotal) inputSubtotal.value = total.toFixed(2);
        if (inputTotal) inputTotal.value = total.toFixed(2);
    }

    function refrescar() {
        tbody.innerHTML = renderTablaHTML(items, productos, destinos);
        recalcularTotales();
        sincronizarHiddens(items, form, 'compra-hidden', CAMPOS_DETALLE);
    }

    function actualizarSubtotalFila(idx) {
        const fila = tbody.querySelector(`tr[data-idx="${idx}"]`);
        const celda = fila?.querySelector('[data-subtotal]');
        const item = items[idx];
        if (!celda || !item) return;
        celda.textContent = item.costo_unitario > 0
            ? `S/ ${Number(item.subtotal || 0).toFixed(2)}`
            : '';
    }

    /**
     * Producto del catálogo asociado a una línea del detalle.
     * @param {Object} item
     * @returns {Object|null}
     */
    function productoDeItem(item) {
        return item?.producto_id
            ? productos.find((producto) => producto.id == item.producto_id) ?? null
            : null;
    }

    // Evita repetir el modal para el mismo producto y costo durante la edición.
    const alertasPrecio = new Set();

    /**
     * Lanza un SweetAlert cuando la línea deja el margen en negativo. El aviso
     * no bloquea el guardado: la compra puede ser legítima y el producto queda
     * marcado como "precio incoherente" para revisarlo después.
     *
     * @param {number} idx
     */
    function avisarPrecioIncoherente(idx) {
        const item = items[idx];
        const producto = productoDeItem(item);
        if (!item || !producto) return;

        const costo = parseFloat(item.costo_unitario) || 0;
        const venta = parseFloat(producto.precio_venta) || 0;
        if (!margenNegativo(costo, venta)) return;

        const clave = `${item.producto_id}:${costo.toFixed(2)}`;
        if (alertasPrecio.has(clave)) return;
        alertasPrecio.add(clave);

        Swal.fire({
            icon: 'warning',
            title: 'Precio de compra mayor al de venta',
            html: `
                El costo de <strong>${escapeHtml(producto.nombre || item.nombre)}</strong>
                es <strong>S/ ${costo.toFixed(2)}</strong> y su precio de venta es
                <strong>S/ ${venta.toFixed(2)}</strong>.<br><br>
                Puedes guardar la compra, pero el producto quedará marcado con
                <strong>precio incoherente</strong> hasta que ajustes su precio de venta.`,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#2563eb',
            ...estilosAlerta(),
        });
    }

    /**
     * Muestra u oculta el badge "Costo > precio de venta" de una fila.
     * @param {number} idx
     */
    function actualizarMargenFila(idx) {
        const fila = tbody.querySelector(`tr[data-idx="${idx}"]`);
        const item = items[idx];
        if (!fila || !item) return;

        const incoherente = margenNegativo(item.costo_unitario, productoDeItem(item)?.precio_venta);
        fila.querySelector('[data-margen-wrap]')?.classList.toggle('hidden', !incoherente);
    }

    function mostrarError(texto) {
        if (!errorDetalle) return;
        errorDetalle.textContent = texto;
        errorDetalle.classList.remove('hidden');
    }

    function ocultarError() {
        errorDetalle?.classList.add('hidden');
    }

    function marcarCampoInvalido(input, invalido) {
        if (!input) return;
        if (invalido) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.add(...CLASES_CAMPO_INVALIDO);
        } else {
            input.removeAttribute('aria-invalid');
            input.classList.remove(...CLASES_CAMPO_INVALIDO);
        }
    }

    // ── Mutaciones de líneas ──

    function actualizarCantidad(idx, valor, inputEl) {
        const item = items[idx];
        if (!item) return;

        const cantidad = parseInt(valor, 10);
        item.cantidad = Number.isFinite(cantidad) ? Math.max(0, cantidad) : 0;
        item.subtotal = calcularSubtotal(item.cantidad, item.costo_unitario);

        actualizarSubtotalFila(idx);
        recalcularTotales();
        sincronizarHiddens(items, form, 'compra-hidden', CAMPOS_DETALLE);
        if (inputEl) marcarCampoInvalido(inputEl, String(valor).trim() !== '' && !(item.cantidad >= 1));
    }

    function actualizarCosto(idx, valor, inputEl) {
        const item = items[idx];
        if (!item) return;

        const costo = parseFloat(valor);
        item.costo_unitario = Number.isFinite(costo) ? Math.max(0, costo) : 0;
        item.subtotal = calcularSubtotal(item.cantidad, item.costo_unitario);

        actualizarSubtotalFila(idx);
        actualizarMargenFila(idx);
        recalcularTotales();
        sincronizarHiddens(items, form, 'compra-hidden', CAMPOS_DETALLE);
        if (inputEl) marcarCampoInvalido(inputEl, String(valor).trim() !== '' && !(costo > 0));
    }

    function actualizarDestino(idx, valor) {
        const item = items[idx];
        if (!item) return;
        item.destino = valor || DESTINO_POR_DEFECTO;
        sincronizarHiddens(items, form, 'compra-hidden', CAMPOS_DETALLE);
    }

    function eliminarItem(idx) {
        if (!items[idx]) return;
        items.splice(idx, 1);
        picker?.cancelarReemplazo();
        refrescar();
        ocultarError();
    }

    function cambiarProducto(idx) {
        const item = items[idx];
        if (!item) return;
        const producto = productos.find((p) => p.id == item.producto_id);
        picker?.iniciarReemplazo(idx, producto?.nombre || item.nombre || '');
    }

    // ── Validación ──

    function validarDetalle() {
        const filas = Array.from(tbody.querySelectorAll('tr[data-idx]'));

        if (!filas.length) {
            mostrarError('Debe agregar al menos un producto a la compra.');
            picker?.abrir();
            return false;
        }

        let mensaje = '';
        let primerInvalido = null;

        filas.forEach((fila) => {
            const idx = Number(fila.dataset.idx);
            const item = items[idx] || {};
            const inputCantidad = fila.querySelector('[data-campo="cantidad"]');
            const inputCosto = fila.querySelector('[data-campo="costo"]');
            const numeroLinea = idx + 1;

            const productoValido = Boolean(item.producto_id);
            const cantidadValida = Boolean(inputCantidad)
                && inputCantidad.value !== ''
                && parseInt(inputCantidad.value, 10) >= 1;
            const costoValido = Boolean(inputCosto)
                && inputCosto.value !== ''
                && parseFloat(inputCosto.value) > 0;

            if (inputCantidad) marcarCampoInvalido(inputCantidad, !cantidadValida);
            if (inputCosto) marcarCampoInvalido(inputCosto, !costoValido);

            if (!mensaje) {
                if (!productoValido) {
                    mensaje = `Línea ${numeroLinea}: selecciona un producto.`;
                } else if (!cantidadValida) {
                    mensaje = `Línea ${numeroLinea}: la cantidad debe ser al menos 1.`;
                } else if (!costoValido) {
                    mensaje = `Línea ${numeroLinea}: el costo unitario debe ser mayor a 0.`;
                }
            }

            if (!primerInvalido) {
                if (!productoValido) {
                    primerInvalido = fila.querySelector('[data-accion="cambiar-producto"]');
                } else if (!cantidadValida) {
                    primerInvalido = inputCantidad;
                } else if (!costoValido) {
                    primerInvalido = inputCosto;
                }
            }
        });

        if (mensaje) {
            mostrarError(mensaje);
            primerInvalido?.focus?.();
            return false;
        }

        ocultarError();
        return true;
    }

    // ── Eventos (delegados en el tbody: sobreviven a cada re-render) ──

    tbody.addEventListener('input', (evento) => {
        const campo = evento.target.dataset.campo;
        if (!campo) return;

        const fila = evento.target.closest('tr[data-idx]');
        if (!fila) return;
        const idx = Number(fila.dataset.idx);

        if (campo === 'cantidad') actualizarCantidad(idx, evento.target.value, evento.target);
        if (campo === 'costo') actualizarCosto(idx, evento.target.value, evento.target);

        ocultarError();
    });

    tbody.addEventListener('change', (evento) => {
        if (!evento.target.matches('select[data-destino]')) return;
        const fila = evento.target.closest('tr[data-idx]');
        if (!fila) return;
        actualizarDestino(Number(fila.dataset.idx), evento.target.value);
    });

    // Al salir del campo se valida aunque esté vacío: así el usuario ve el
    // error antes de intentar guardar.
    tbody.addEventListener('focusout', (evento) => {
        const campo = evento.target.dataset.campo;
        const fila = evento.target.closest('tr[data-idx]');

        if (campo === 'cantidad') {
            marcarCampoInvalido(evento.target, !(parseInt(evento.target.value, 10) >= 1));
        } else if (campo === 'costo') {
            marcarCampoInvalido(evento.target, !(parseFloat(evento.target.value) > 0));
            if (fila) avisarPrecioIncoherente(Number(fila.dataset.idx));
        }
    });

    tbody.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;

        const idx = Number(boton.dataset.idx);
        if (boton.dataset.accion === 'eliminar') eliminarItem(idx);
        if (boton.dataset.accion === 'cambiar-producto') {
            // Evita que el listener global del picker cierre el panel que se
            // acaba de abrir con este mismo clic.
            evento.stopPropagation();
            cambiarProducto(idx);
        }
    });

    btnAgregar?.addEventListener('click', (evento) => {
        evento.stopPropagation();
        picker?.abrir();
    });

    form.addEventListener('submit', (evento) => {
        if (!validarDetalle()) {
            evento.preventDefault();
            return;
        }
        sincronizarHiddens(items, form, 'compra-hidden', CAMPOS_DETALLE);
    });

    refrescar();

    return {
        refrescar,
        obtenerItems: () => items,
    };
}
