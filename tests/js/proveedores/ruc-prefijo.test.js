// El RUC de un proveedor debe empezar con "20". El aviso se muestra mientras
// se escribe (proveedores/ruc-prefijo.js); esta prueba cubre la regla pura.

import { describe, expect, it } from 'vitest';
import * as fc from 'fast-check';
import { esPrefijoRucInvalido } from '../../../resources/js/proveedores/ruc-prefijo.js';

describe('esPrefijoRucInvalido', () => {
    it('no marca error mientras no haya dos dígitos', () => {
        expect(esPrefijoRucInvalido('')).toBe(false);
        expect(esPrefijoRucInvalido('2')).toBe(false);
    });

    it('acepta los RUC que empiezan con 20', () => {
        expect(esPrefijoRucInvalido('20')).toBe(false);
        expect(esPrefijoRucInvalido('20123456789')).toBe(false);
    });

    it('marca error en cuanto los dos primeros dígitos no son 20', () => {
        expect(esPrefijoRucInvalido('10')).toBe(true);
        expect(esPrefijoRucInvalido('10123456789')).toBe(true);
        expect(esPrefijoRucInvalido('11')).toBe(true);
        expect(esPrefijoRucInvalido('00234567890')).toBe(true);
    });

    it('respeta un prefijo distinto si se indica', () => {
        expect(esPrefijoRucInvalido('20', '10')).toBe(true);
        expect(esPrefijoRucInvalido('10', '10')).toBe(false);
    });

    it('para cualquier texto, solo es inválido si tiene el largo del prefijo y no coincide', () => {
        fc.assert(
            fc.property(fc.string(), (texto) => {
                const esperado = texto.length >= 2 && !texto.startsWith('20');

                expect(esPrefijoRucInvalido(texto)).toBe(esperado);
            }),
            { numRuns: 200 }
        );
    });
});
