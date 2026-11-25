/**
 * Módulo: proveedores/ruc-prefijo.js
 * Responsabilidad: validar en vivo, mientras se escribe, que el RUC empiece
 * con "20" (los dos primeros dígitos). El aviso se muestra debajo del campo
 * sin esperar al envío del formulario; el submit sigue validándolo en
 * validation.js y en el servidor.
 */

export const PREFIJO_RUC = '20';

/**
 * ¿El valor ya tiene dígitos suficientes y no empieza con el prefijo?
 * Con uno o cero dígitos todavía no se puede saber: no se marca error.
 * @param {string} valor
 * @param {string} [prefijo='20']
 * @returns {boolean}
 */
export function esPrefijoRucInvalido(valor, prefijo = PREFIJO_RUC) {
    const texto = String(valor ?? '');

    return texto.length >= prefijo.length && !texto.startsWith(prefijo);
}

/**
 * Activa el aviso en vivo del prefijo del RUC.
 * @param {Document|Element} root
 */
export function initRucPrefijo(root = document) {
    const input = root.querySelector('#ruc');
    if (!input) return;

    const prefijo = input.dataset.validateStartsWith || PREFIJO_RUC;
    const mensaje = input.dataset.validateStartsWithMessage || `El RUC debe empezar con ${prefijo}.`;
    const aviso = root.querySelector('[data-ruc-prefijo-error]');

    const actualizar = () => {
        const invalido = esPrefijoRucInvalido(input.value, prefijo);

        input.classList.toggle('input-error', invalido);

        if (aviso) {
            aviso.textContent = invalido ? mensaje : '';
            aviso.classList.toggle('hidden', !invalido);
        }
    };

    input.addEventListener('input', actualizar);
    actualizar();
}
