// Feature: proveedor-crud
// Regla de consulta del RUC (11 dígitos) usada antes de llamar a la API.

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { rucConsultable } from '../../../resources/js/proveedores/consultar-ruc.js';

describe('rucConsultable', () => {
    it('solo acepta exactamente 11 dígitos', () => {
        fc.assert(
            fc.property(fc.string(), (valor) => {
                expect(rucConsultable(valor)).toBe(/^\d{11}$/.test(valor.trim()));
            }),
            { numRuns: 100 }
        );
    });

    it('casos deterministas', () => {
        expect(rucConsultable('20123456789')).toBe(true);
        expect(rucConsultable(' 20123456789 ')).toBe(true);
        expect(rucConsultable('2012345678')).toBe(false);
        expect(rucConsultable('201234567890')).toBe(false);
        expect(rucConsultable('2012345678A')).toBe(false);
        expect(rucConsultable('')).toBe(false);
    });
});
