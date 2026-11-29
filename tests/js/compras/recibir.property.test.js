// Feature: compras-ingreso-mercaderia
// Property tests for compras/recibir.js pure functions
// Uses fast-check for property-based testing (100+ iterations)

import { describe, test, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    etiquetaConfirmacion,
    mensajeConfirmacion,
    origenDesdeResultado,
} from '../../../resources/js/compras/recibir.js';

describe('compras/recibir.js - Property tests', () => {
    // Property 1: Solo el botón "Desde caja" se traduce a origen caja.
    test('Property 1: origenDesdeResultado mapea la elección del usuario', () => {
        fc.assert(
            fc.property(fc.boolean(), fc.boolean(), (isConfirmed, isDenied) => {
                const origen = origenDesdeResultado({ isConfirmed, isDenied });
                const esperado = isConfirmed ? 'caja' : (isDenied ? 'externo' : null);

                expect(origen).toBe(esperado);
            }),
            { numRuns: 200 }
        );
    });

    // Property 2: Cancelar (ni confirmado ni denegado) no elige origen.
    test('Property 2: un resultado cancelado no define origen', () => {
        fc.assert(
            fc.property(
                fc.oneof(
                    fc.constant({}),
                    fc.constant({ isConfirmed: false, isDenied: false }),
                    fc.constant(null),
                    fc.constant(undefined)
                ),
                (resultado) => {
                    expect(origenDesdeResultado(resultado)).toBeNull();
                }
            ),
            { numRuns: 200 }
        );
    });

    // Property 3: El mensaje de caja menciona el egreso; el externo lo niega.
    test('Property 3: el mensaje refleja el origen elegido', () => {
        fc.assert(
            fc.property(
                fc.float({ min: 0, max: 1e6, noNaN: true, noDefaultInfinity: true }).map((n) => n.toFixed(2)),
                (total) => {
                    const mensajeCaja = mensajeConfirmacion('caja', total);
                    const mensajeExterno = mensajeConfirmacion('externo', total);

                    expect(mensajeCaja).toContain('egreso en caja');
                    expect(mensajeCaja).toContain(total);
                    expect(mensajeExterno).toContain('sin egreso de caja');
                    expect(mensajeExterno).toContain(total);
                    expect(mensajeExterno).not.toContain('se registrará el egreso en caja');
                }
            ),
            { numRuns: 200 }
        );
    });

    // Property 4: Cualquier origen distinto de "externo" conserva el flujo de caja.
    test('Property 4: orígenes desconocidos conservan el flujo de caja', () => {
        fc.assert(
            fc.property(
                fc.string().filter((valor) => valor !== 'externo'),
                (origen) => {
                    expect(etiquetaConfirmacion(origen)).toBe('Sí, recibir compra');
                    expect(mensajeConfirmacion(origen, '100.00')).toContain('egreso en caja');
                }
            ),
            { numRuns: 200 }
        );
    });
});
