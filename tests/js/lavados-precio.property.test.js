/**
 * tests/js/lavados-precio.property.test.js
 *
 * Tests de propiedades para el cálculo de precios de lavados con servicios
 * cobrados por unidad (resources/js/lavados/shared.js).
 *
 * Feature: servicios-por-unidad
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { calcularPrecio, totalLineaServicio } from '../../resources/js/lavados/shared.js';

const itemArb = fc.record({
    precio: fc.integer({ min: 0, max: 500 }),
    cantidad: fc.integer({ min: 1, max: 99 }),
    por_unidad: fc.boolean(),
});

describe('lavados/shared.js - precios con cantidad', () => {
    // Feature: servicios-por-unidad, Property 1: la línea respeta la cantidad
    it('multiplica el precio por la cantidad solo en servicios por unidad', () => {
        fc.assert(
            fc.property(itemArb, (item) => {
                const esperado = item.por_unidad ? item.precio * item.cantidad : item.precio;

                expect(totalLineaServicio(item)).toBe(esperado);
            }),
            { numRuns: 200 }
        );
    });

    // Feature: servicios-por-unidad, Property 2: el precio base suma las líneas
    it('calcula el precio base como la suma del vehículo y las líneas', () => {
        fc.assert(
            fc.property(
                fc.integer({ min: 0, max: 1000 }),
                fc.array(itemArb, { maxLength: 10 }),
                (precioVehiculo, items) => {
                    const esperado = items.reduce(
                        (acc, item) => acc + (item.por_unidad ? item.precio * item.cantidad : item.precio),
                        precioVehiculo
                    );

                    expect(calcularPrecio(precioVehiculo, items)).toBe(esperado);
                }
            ),
            { numRuns: 200 }
        );
    });
});
