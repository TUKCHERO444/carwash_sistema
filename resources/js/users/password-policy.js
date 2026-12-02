/**
 * Módulo: users/password-policy.js
 * Responsabilidad: evaluar la política de contraseñas del panel administrativo
 * y reflejarla en los formularios de creación/edición de usuarios.
 */

export const PASSWORD_MIN_LENGTH = 12;
export const PASSWORD_MAX_LENGTH = 64;

const SIMBOLOS_REGEX = /[!@#$%^&*()\-_=+\[\]{};:,.?\/]/;

/**
 * Evalúa una contraseña contra la política del panel administrativo.
 * @param {string} password
 * @returns {{length: boolean, uppercase: boolean, lowercase: boolean, number: boolean, symbol: boolean}}
 */
export function evaluarPassword(password = '') {
    const valor = String(password ?? '');

    return {
        length: valor.length >= PASSWORD_MIN_LENGTH && valor.length <= PASSWORD_MAX_LENGTH,
        uppercase: /\p{Lu}/u.test(valor),
        lowercase: /\p{Ll}/u.test(valor),
        number: /\p{N}/u.test(valor),
        symbol: SIMBOLOS_REGEX.test(valor),
    };
}

/**
 * Compara la contraseña con su confirmación.
 * @param {string} password
 * @param {string} confirmacion
 * @returns {{estado: 'vacio'|'coincide'|'no-coincide', mensaje: string}}
 */
export function evaluarCoincidencia(password = '', confirmacion = '') {
    const pass = String(password ?? '');
    const conf = String(confirmacion ?? '');

    if (pass === '' && conf === '') {
        return { estado: 'vacio', mensaje: '' };
    }

    if (pass === conf) {
        return { estado: 'coincide', mensaje: 'Las contraseñas coinciden.' };
    }

    return { estado: 'no-coincide', mensaje: 'Las contraseñas no coinciden.' };
}

/**
 * Habilita los campos de contraseña del formulario de edición, que llegan
 * bloqueados para no cambiar la clave actual por accidente. El botón "Cambiar"
 * que vive dentro del campo es el que los desbloquea.
 * @param {Document|Element} root
 */
export function initPasswordUnlock(root = document) {
    const boton = root.querySelector('[data-password-cambiar]');
    const password = root.querySelector('input[name="password"]');
    const confirmacion = root.querySelector('input[name="password_confirmation"]');
    const ayuda = root.querySelector('[data-password-ayuda]');

    if (!boton || !password) return;

    boton.addEventListener('click', () => {
        password.disabled = false;

        if (confirmacion) {
            confirmacion.disabled = false;
        }

        boton.classList.add('hidden');

        root.querySelectorAll('[data-password-eye]').forEach((ojo) => {
            ojo.classList.remove('hidden');
        });

        if (ayuda) {
            ayuda.textContent = 'Dejar en blanco para conservar la contraseña actual';
        }

        password.focus();
    });
}

/**
 * Muestra debajo del campo de confirmación si las contraseñas coinciden
 * (texto verde) o si todavía no coinciden (texto rojo).
 * @param {Document|Element} root
 */
export function initPasswordMatch(root = document) {
    const password = root.querySelector('input[name="password"]');
    const confirmacion = root.querySelector('input[name="password_confirmation"]');
    const mensaje = root.querySelector('[data-password-coincide]');

    if (!password || !confirmacion || !mensaje) return;

    const clases = ['text-green-600', 'dark:text-green-400', 'text-red-600', 'dark:text-red-400'];

    const actualizar = () => {
        const { estado, mensaje: texto } = evaluarCoincidencia(password.value, confirmacion.value);

        mensaje.classList.remove(...clases);

        if (estado === 'vacio') {
            mensaje.textContent = '';
            mensaje.classList.add('hidden');
            return;
        }

        mensaje.classList.remove('hidden');
        mensaje.textContent = texto;
        mensaje.classList.add(
            ...(estado === 'coincide'
                ? ['text-green-600', 'dark:text-green-400']
                : ['text-red-600', 'dark:text-red-400'])
        );
    };

    password.addEventListener('input', actualizar);
    confirmacion.addEventListener('input', actualizar);
    actualizar();
}

/**
 * Inicializa la lista de requisitos y el indicador de fortaleza.
 * @param {Document|Element} root
 */
export function initPasswordPolicy(root = document) {
    const input = root.querySelector('[data-password-policy] input[name="password"]');

    if (!input) return;

    const policy = input.closest('[data-password-policy]');
    const requisitos = policy.querySelectorAll('[data-password-requisito]');
    const barra = policy.querySelector('[data-password-fuerza-barra]');
    const texto = policy.querySelector('[data-password-fuerza-texto]');

    const actualizar = () => {
        const checks = evaluarPassword(input.value);

        requisitos.forEach((elemento) => {
            const cumple = Boolean(checks[elemento.dataset.passwordRequisito]);

            elemento.classList.toggle('text-green-600', cumple);
            elemento.classList.toggle('dark:text-green-400', cumple);
            elemento.classList.toggle('text-secondary', !cumple);
        });

        if (!barra || !texto) return;

        if (input.value.length === 0) {
            barra.style.width = '0%';
            barra.className = 'h-full rounded-full transition-all bg-slate-400';
            texto.textContent = 'Ingresa una contraseña para evaluar su fortaleza.';
            texto.className = 'mt-1 text-xs text-secondary';
            return;
        }

        const cumplidos = Object.values(checks).filter(Boolean).length;

        if (cumplidos <= 2) {
            barra.style.width = '33%';
            barra.className = 'h-full rounded-full transition-all bg-red-500';
            texto.textContent = 'Contraseña débil.';
            texto.className = 'mt-1 text-xs text-red-600 dark:text-red-400';
        } else if (cumplidos <= 4) {
            barra.style.width = '66%';
            barra.className = 'h-full rounded-full transition-all bg-yellow-500';
            texto.textContent = 'Contraseña media. Aún faltan requisitos.';
            texto.className = 'mt-1 text-xs text-yellow-600 dark:text-yellow-400';
        } else {
            barra.style.width = '100%';
            barra.className = 'h-full rounded-full transition-all bg-green-500';
            texto.textContent = 'Contraseña fuerte.';
            texto.className = 'mt-1 text-xs text-green-600 dark:text-green-400';
        }
    };

    input.addEventListener('input', actualizar);
    actualizar();
}
