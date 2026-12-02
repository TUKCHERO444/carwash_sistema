// Feature: compras-ingreso-mercaderia
// Property tests for compras/recibir.js pure functions (pago por medio / mixto).

import { describe, test, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    ETIQUETAS_TIPO_PAGO,
    etiquetaConfirmacion,
    etiquetaTipoPago,
    mensajeConfirmacion,
    pagosCuadran,
    resumenPagos,
    sumarPagos,
} from '../../../resources/js/compras/recibir.js';

const monto = () => fc.double({ min: 0, max: 100_000, noNaN: true, noDefaultInfinity: true });

describe('compras/recibir.js - pago por medio', () => {
    // Property 1: la suma de líneas es la suma de sus montos a 2 decimales.
    test('Property 1: sumarPagos acumula los montos', () => {
        fc.assert(
            fc.property(fc.array(fc.record({ monto: monto() }), { maxLength: 8 }), (pagos) => {
                const esperado = +pagos.reduce((acc, pago) => acc + pago.monto, 0).toFixed(2);
                expect(sumarPagos(pagos)).toBe(esperado);
            }),
            { numRuns: 200 }
        );
    });

    // Property 2: cuadra si la diferencia es de un céntimo o menos.
    test('Property 2: pagosCuadran tolera un céntimo', () => {
        fc.assert(
            fc.property(monto(), monto(), (suma, total) => {
                const diferencia = Math.abs(+suma.toFixed(2) - +total.toFixed(2));
                expect(pagosCuadran(suma, total)).toBe(diferencia <= 0.01);
            }),
            { numRuns: 200 }
        );
    });

    test('pagosCuadran tolera el ruido de punto flotante en el borde del céntimo', () => {
        expect(pagosCuadran(0.010000000000000002, 0)).toBe(true);
        expect(pagosCuadran(0.02, 0)).toBe(false);
    });

    // Property 3: el resumen lista cada línea positiva con su etiqueta y monto.
    test('Property 3: resumenPagos describe el desglose', () => {
        fc.assert(
            fc.property(
                fc.array(
                    fc.record({
                        tipo_pago: fc.constantFrom(...Object.keys(ETIQUETAS_TIPO_PAGO)),
                        monto: fc.double({ min: 0.01, max: 10_000, noNaN: true }),
                    }),
                    { minLength: 1, maxLength: 3 }
                ),
                (pagos) => {
                    const resumen = resumenPagos(pagos);

                    pagos.forEach((pago) => {
                        expect(resumen).toContain(etiquetaTipoPago(pago.tipo_pago));
                        expect(resumen).toContain(pago.monto.toFixed(2));
                    });
                }
            ),
            { numRuns: 200 }
        );
    });

    // Property 4: el mensaje distingue caja de fuera de caja y conserva el total.
    test('Property 4: el mensaje refleja el origen elegido', () => {
        fc.assert(
            fc.property(fc.float({ min: 0, max: 1e6, noNaN: true }).map((n) => n.toFixed(2)), (total) => {
                const enCaja = mensajeConfirmacion('caja', total);
                const externo = mensajeConfirmacion('externo', total);

                expect(enCaja).toContain('egreso en caja');
                expect(enCaja).toContain(total);
                expect(externo).toContain('sin egreso de caja');
                expect(externo).toContain(total);
                expect(externo).not.toContain('se registrará el egreso en caja');
            }),
            { numRuns: 200 }
        );
    });

    // Property 5: cualquier origen distinto de "externo" conserva el flujo de caja.
    test('Property 5: orígenes desconocidos conservan el flujo de caja', () => {
        fc.assert(
            fc.property(
                fc.string().filter((valor) => valor !== 'externo'),
                (origen) => {
                    expect(etiquetaConfirmacion(origen)).toBe('Sí, recibir compra');
                    expect(mensajeConfirmacion(origen, '100.00')).toContain('egreso en caja');
                }
            ),
            { numRuns: 100 }
        );
    });

    // Property 6: etiquetas conocidas y fallback del código.
    test('Property 6: etiquetaTipoPago mapea el catálogo', () => {
        Object.entries(ETIQUETAS_TIPO_PAGO).forEach(([codigo, etiqueta]) => {
            expect(etiquetaTipoPago(codigo)).toBe(etiqueta);
        });
        expect(etiquetaTipoPago('otro')).toBe('otro');
    });
});
