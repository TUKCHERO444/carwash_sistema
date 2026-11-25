// Los nombres compuestos ("JUAN CARLOS") deben poder escribirse con espacio,
// también cuando llegan desde la consulta de DNI. Ver utils/input-filters.js.

import { describe, expect, it } from 'vitest';
import * as fc from 'fast-check';
import { sanitizeValue } from '../../../resources/js/utils/input-filters.js';

const inputCon = (filter) => ({ dataset: { filter } });

describe('sanitizeValue — filtro letters', () => {
    it('permite espacios simples entre nombres y apellidos', () => {
        expect(sanitizeValue(inputCon('letters'), 'JUAN CARLOS')).toBe('JUAN CARLOS');
        expect(sanitizeValue(inputCon('letters'), 'MARÍA JOSÉ')).toBe('MARÍA JOSÉ');
        expect(sanitizeValue(inputCon('letters'), 'PEREZ GARCIA')).toBe('PEREZ GARCIA');
    });

    it('colapsa espacios múltiples y quita el espacio inicial', () => {
        expect(sanitizeValue(inputCon('letters'), 'JUAN  CARLOS')).toBe('JUAN CARLOS');
        expect(sanitizeValue(inputCon('letters'), '   JUAN CARLOS')).toBe('JUAN CARLOS');
    });

    it('descarta números, símbolos y saltos de línea', () => {
        expect(sanitizeValue(inputCon('letters'), 'JUAN1')).toBe('JUAN');
        expect(sanitizeValue(inputCon('letters'), 'JUAN@CARLOS')).toBe('JUANCARLOS');
        expect(sanitizeValue(inputCon('letters'), 'JUAN\nCARLOS')).toBe('JUANCARLOS');
    });

    it('admite acentos, diéresis y ñ', () => {
        expect(sanitizeValue(inputCon('letters'), 'MUÑOZ ÁGUEDA Ü')).toBe('MUÑOZ ÁGUEDA Ü');
    });

    it('para cualquier texto solo deja letras y espacios simples', () => {
        fc.assert(
            fc.property(fc.string(), (texto) => {
                const limpio = sanitizeValue(inputCon('letters'), texto);

                // Puede quedar un espacio final mientras se escribe (el servidor
                // lo recorta con TrimStrings), pero nunca dobles ni al inicio.
                expect(limpio).toMatch(/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ]*(?: [A-Za-zÁÉÍÓÚÜÑáéíóúüñ]+)* ?$/);
                expect(limpio).not.toMatch(/^ /);
                expect(limpio).not.toMatch(/ {2}/);
            }),
            { numRuns: 200 }
        );
    });
});

describe('sanitizeValue — otros filtros', () => {
    it('alphanumeric conserva letras, números y espacios', () => {
        expect(sanitizeValue(inputCon('alphanumeric'), 'ABC 123')).toBe('ABC 123');
        expect(sanitizeValue(inputCon('alphanumeric'), 'A@B#1')).toBe('AB1');
    });

    it('digits solo deja números', () => {
        expect(sanitizeValue(inputCon('digits'), '12a3-4')).toBe('1234');
    });

    it('sin filtro devuelve el valor intacto', () => {
        expect(sanitizeValue(inputCon(''), 'A B@1')).toBe('A B@1');
    });
});
