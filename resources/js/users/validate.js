/**
 * Módulo: users/validate.js
 * Responsabilidad: Validación en submit para los formularios de usuarios (create y edit).
 * Sigue el patrón de validation.js — bloquea el envío si el formulario no es válido.
 */

import { Validation } from '../utils/validation.js';
import { initPasswordMatch, initPasswordPolicy, initPasswordUnlock } from './password-policy.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-usuario');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!Validation.validate(form)) {
                e.preventDefault();
            }
        });
    }

    initPasswordPolicy();
    initPasswordUnlock();
    initPasswordMatch();
});
