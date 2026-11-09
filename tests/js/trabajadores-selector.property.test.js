/**
 * tests/js/trabajadores-selector.property.test.js
 *
 * Feature: asistencia-trabajadores-lavados-cambio-aceite, Property 7:
 * `clasificarTrabajadores` no duplica ids, no pierde asistentes y solo
 * clasifica como conservado lo que no es asistente.
 */

import { describe, test, expect } from 'vitest';
import * as fc from 'fast-check';
import { clasificarTrabajadores } from '../../resources/js/utils/trabajadores-selector.js';

const trabajadorArb = fc.record({
    id: fc.integer({ min: 1, max: 50 }),
    nombre: fc.string({ maxLength: 20 }),
});

describe('trabajadores-selector.js - Property tests', () => {
    test('Property 7: clasificación sin duplicados ni pérdidas', () => {
        fc.assert(
            fc.property(
                fc.array(trabajadorArb, { minLength: 0, maxLength: 12 }),
                fc.array(trabajadorArb, { minLength: 0, maxLength: 12 }),
                (asistentes, conservados) => {
                    const resultado = clasificarTrabajadores(asistentes, conservados);

                    const idsAsistentes = new Set(asistentes.map((t) => Number(t.id)));
                    const idsConservados = resultado.conservados.map((t) => Number(t.id));

                    // No se duplican ids en el grupo conservado.
                    expect(new Set(idsConservados).size).toBe(idsConservados.length);

                    // Ningún conservado es también asistente.
                    idsConservados.forEach((id) => {
                        expect(idsAsistentes.has(id)).toBe(false);
                    });

                    // No se pierde ningún asistente (se devuelve la lista tal cual).
                    expect(resultado.asistentes).toEqual(asistentes);
                    expect(resultado.ids).toEqual(idsAsistentes);

                    // Se conservan exactamente los ids únicos que no son asistentes.
                    const esperados = [...new Set(conservados.map((t) => Number(t.id)))]
                        .filter((id) => !idsAsistentes.has(id))
                        .sort((a, b) => a - b);

                    expect([...idsConservados].sort((a, b) => a - b)).toEqual(esperados);
                }
            ),
            { numRuns: 200 }
        );
    });

    test('Property 7b: sin conservados, el grupo queda vacío', () => {
        fc.assert(
            fc.property(
                fc.array(trabajadorArb, { minLength: 0, maxLength: 12 }),
                (asistentes) => {
                    const resultado = clasificarTrabajadores(asistentes, []);
                    expect(resultado.conservados).toEqual([]);
                    expect(resultado.asistentes).toEqual(asistentes);
                }
            ),
            { numRuns: 100 }
        );
    });
});
