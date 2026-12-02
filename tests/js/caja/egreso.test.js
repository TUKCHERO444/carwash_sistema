// Feature: egreso-clasificado
// Tests de la regla de visibilidad del campo trabajador.

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { debeMostrarTrabajador } from '../../../resources/js/caja/egreso.js';

describe('debeMostrarTrabajador', () => {
    it('solo es true para la categoría pago_trabajador', () => {
        fc.assert(
            fc.property(fc.string(), (categoria) => {
                expect(debeMostrarTrabajador(categoria)).toBe(categoria === 'pago_trabajador');
            }),
            { numRuns: 100 }
        );
    });

    it('categorías de gasto comunes no muestran el campo', () => {
        ['insumos_operativos', 'mantenimiento', 'servicios_basicos', 'otros', ''].forEach((categoria) => {
            expect(debeMostrarTrabajador(categoria)).toBe(false);
        });
    });
});
