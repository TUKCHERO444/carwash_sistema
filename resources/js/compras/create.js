// Feature: compras-ingreso-mercaderia
// Module: compras/create.js
// Punto de entrada del formulario de alta de compras. Toda la lógica del
// detalle vive en ./detalle.js y se comparte con la edición.

import { initDetalleCompra } from './detalle.js';

// Se re-exportan las funciones puras para no romper los tests existentes ni
// los consumidores que importan desde el módulo del formulario.
export {
    calcularTotal,
    calcularSubtotal,
    DESTINO_POR_DEFECTO,
    opcionesDestinoHTML,
    renderTablaHTML,
    sincronizarHiddens,
} from './detalle.js';

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initDetalleCompra());
    } else {
        initDetalleCompra();
    }
}
