import { Validation } from '../utils/validation.js';
import { initFotoPreview } from '../productos/shared.js';
import { initConsultarDni } from '../utils/consultarDni.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('form-trabajador');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (!Validation.validate(form)) {
                e.preventDefault();
            }
        });
    }

    initFotoPreview('foto', 'preview-foto', 'bloque-preview');
    initConsultarDni({ endpoint: '/trabajadores/consultar-dni' });
});
