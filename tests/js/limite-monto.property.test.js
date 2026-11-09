/**
 * tests/js/limite-monto.property.test.js
 *
 * Tests de propiedades para `limitarMonto` (resources/js/caja/limite-monto.js),
 * la función que recorta en vivo el monto de apertura y del arqueo cuando
 * supera el límite de dinero dentro de caja.
 *
 * Feature: limite-monto-caja
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { limitarMonto } from '../../resources/js/caja/limite-monto.js';

const limites = fc.constantFrom(10000, 5000, 1234.56, 0.01);
const numeros = fc.double({ noNaN: true, noDefaultInfinity: true, min: -1e7, max: 1e7 });
const entradas = fc.oneof(numeros, fc.string(), fc.integer());

describe('limitarMonto', () => {
    // Feature: limite-monto-caja, Property 1: el resultado nunca supera el límite
    it('nunca devuelve un monto mayor al límite', () => {
        fc.assert(
            fc.property(entradas, limites, (valor, limite) => {
                const resultado = limitarMonto(valor, limite);
                const numero = Number.parseFloat(resultado);

                if (Number.isFinite(numero)) {
                    expect(numero).toBeLessThanOrEqual(limite);
                }
            }),
            { numRuns: 200 }
        );
    });

    // Feature: limite-monto-caja, Property 2: valores dentro del límite no cambian
    it('mantiene intacto el valor digitado si no supera el límite', () => {
        fc.assert(
            fc.property(
                fc.double({ noNaN: true, noDefaultInfinity: true, min: -1e7, max: 10000 }),
                (valor) => {
                    expect(limitarMonto(valor, 10000)).toBe(valor);
                }
            ),
            { numRuns: 200 }
        );
    });

    // Feature: limite-monto-caja, Property 3: al exceder, recorta exactamente al límite
    it('recorta al límite exacto cuando el valor lo supera', () => {
        fc.assert(
            fc.property(
                fc.double({ noNaN: true, noDefaultInfinity: true, min: 10000.01, max: 1e7 }),
                limites,
                (valor, limite) => {
                    fc.pre(valor > limite);

                    expect(Number.parseFloat(limitarMonto(valor, limite))).toBe(limite);
                }
            ),
            { numRuns: 200 }
        );
    });

    // Feature: limite-monto-caja, Property 4: entradas no numéricas se conservan
    it('no altera textos no numéricos (campo vacío o incompleto)', () => {
        const noNumericos = fc.string().filter((s) => Number.isNaN(Number.parseFloat(s)));

        fc.assert(
            fc.property(noNumericos, limites, (texto, limite) => {
                expect(limitarMonto(texto, limite)).toBe(texto);
            }),
            { numRuns: 100 }
        );
    });

    // Feature: limite-monto-caja, Property 5: el valor recortado es un número limpio
    it('devuelve el límite sin decimales innecesarios', () => {
        expect(limitarMonto('10000.01', 10000)).toBe('10000');
        expect(limitarMonto('99999', 10000)).toBe('10000');
        expect(limitarMonto('1500.5', 10000)).toBe('1500.5');
    });
});
