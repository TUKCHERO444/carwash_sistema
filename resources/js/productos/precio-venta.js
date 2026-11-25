/**
 * Módulo: productos/precio-venta.js
 * Responsabilidad: habilitar el precio de venta solo para productos
 * comercializables. Un producto de consumo interno no se vende, así que el
 * campo se bloquea, se vacía y se deja fuera del envío (el backend lo guarda
 * como NULL y el listado lo muestra como "-").
 */

/**
 * Sincroniza el campo de precio de venta con el destino seleccionado.
 * @param {Document|Element} root
 */
export function initPrecioVentaPorDestino(root = document) {
    const destino = root.querySelector('select[name="destino"]');
    const precio = root.querySelector('input[name="precio_venta"]');
    const ayuda = root.querySelector('[data-precio-venta-ayuda]');
    const asterisco = root.querySelector('[data-precio-venta-asterisco]');

    if (!destino || !precio) return;

    const actualizar = () => {
        const esConsumoInterno = destino.value === 'consumo_interno';

        precio.disabled = esConsumoInterno;
        precio.required = !esConsumoInterno;

        if (esConsumoInterno) {
            precio.value = '';
        }

        precio.placeholder = esConsumoInterno ? '-' : '0.00';
        ayuda?.classList.toggle('hidden', !esConsumoInterno);
        asterisco?.classList.toggle('hidden', esConsumoInterno);
    };

    destino.addEventListener('change', actualizar);
    actualizar();
}
