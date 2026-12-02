/**
 * tests/js/caja/conciliacion.property.test.js
 *
 * Propiedades de las funciones puras de conciliación digital.
 *
 * Feature: caja-conciliacion-arqueo-ciego
 *   - Propiedad P2: diferencia por método = confirmado − esperado (2 decimales)
 *   - Propiedad P3: estado = no_aplica | conciliada | pendiente
 */

// Feature: caja-conciliacion-arqueo-ciego, Property P2 y P3

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { diferenciaMetodo, estadoConciliacion } from '../../../resources/js/caja/conciliacion.js';

describe('diferenciaMetodo — P2: confirmado − esperado a 2 decimales', () => {
    it('coincide con la resta redondeada', () => {
        fc.assert(
            fc.property(
                fc.double({ min: 0, max: 100_000, noNaN: true }),
                fc.double({ min: 0, max: 100_000, noNaN: true }),
                (confirmado, esperado) => {
                    expect(diferenciaMetodo(confirmado, esperado)).toBe(
                        +(confirmado - esperado).toFixed(2)
                    );
                }
            ),
            { numRuns: 100 }
        );
    });

    it('un valor vacío o inválido no produce NaN', () => {
        expect(diferenciaMetodo('', 100)).toBe(0);
        expect(diferenciaMetodo('abc', 100)).toBe(0);
    });
});

describe('estadoConciliacion — P3: no_aplica / conciliada / pendiente', () => {
    it('sin métodos esperados siempre es no_aplica', () => {
        fc.assert(
            fc.property(fc.array(fc.integer({ min: 1, max: 100 })), (confirmados) => {
                expect(estadoConciliacion([], confirmados)).toBe('no_aplica');
            }),
            { numRuns: 100 }
        );
    });

    it('conciliada solo si todos los esperados están confirmados', () => {
        fc.assert(
            fc.property(
                fc.uniqueArray(fc.integer({ min: 1, max: 100 }), { minLength: 1, maxLength: 6 }),
                fc.nat({ max: 6 }),
                (esperados, cantidad) => {
                    const confirmados = esperados.slice(0, Math.min(cantidad, esperados.length));
                    const esperado = confirmados.length === esperados.length ? 'conciliada' : 'pendiente';

                    expect(estadoConciliacion(esperados, confirmados)).toBe(esperado);
                }
            ),
            { numRuns: 100 }
        );
    });

    it('un confirmado ajeno no cambia el estado', () => {
        expect(estadoConciliacion([1, 2], [1, 3])).toBe('pendiente');
    });
});
