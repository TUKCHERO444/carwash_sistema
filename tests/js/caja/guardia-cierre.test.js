// Feature: guardia-cierre-caja
// Reglas puras de la guardia de cierre de sesión con caja abierta.

import { describe, it, expect } from 'vitest';
import { debeBloquearEnvio } from '../../../resources/js/caja/guardia-cierre.js';

describe('debeBloquearEnvio', () => {
    it('bloquea solo el formulario marcado con data-caja-guard="always"', () => {
        expect(debeBloquearEnvio('always', '')).toBe(true);
        expect(debeBloquearEnvio('always', undefined)).toBe(true);
        expect(debeBloquearEnvio('always', '_self')).toBe(true);
        expect(debeBloquearEnvio(undefined, '')).toBe(false);
        expect(debeBloquearEnvio('otro', '')).toBe(false);
    });

    it('permite los formularios que se envían a otra ventana o pestaña', () => {
        expect(debeBloquearEnvio('always', '_blank')).toBe(false);
        expect(debeBloquearEnvio(undefined, '_blank')).toBe(false);
    });
});
