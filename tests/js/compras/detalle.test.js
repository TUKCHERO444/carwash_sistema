// Feature: compras-ingreso-mercaderia
// Regresión: el detalle debe rehidratarse desde `old('detalle')` (lo que escribió
// el usuario) antes que desde los hidden inputs de BD de la vista de edición.

import { describe, it, expect } from 'vitest';
import { margenNegativo, resolverDetallePrevio } from '../../../resources/js/compras/detalle.js';

describe('compras/detalle.js - rehidratación del detalle', () => {
    const deOpciones = [{ producto_id: 1, cantidad: 2, costo_unitario: 10 }];
    const deOld = [{ producto_id: 2, cantidad: 3, costo_unitario: 20 }];
    const deBd = [{ producto_id: 9, cantidad: 1, costo_unitario: 5 }];

    it('prioriza las líneas explícitas de opciones', () => {
        expect(resolverDetallePrevio(deOpciones, deOld, deBd)).toBe(deOpciones);
    });

    it('usa old() por encima de las líneas guardadas en BD', () => {
        expect(resolverDetallePrevio(undefined, deOld, deBd)).toBe(deOld);
    });

    it('cae a las líneas de BD cuando no hay old()', () => {
        expect(resolverDetallePrevio(undefined, [], deBd)).toBe(deBd);
    });

    it('devuelve [] cuando no hay ninguna fuente', () => {
        expect(resolverDetallePrevio(undefined, undefined, [])).toEqual([]);
    });

    it('ignora valores que no son arreglos', () => {
        expect(resolverDetallePrevio(null, null, null)).toEqual([]);
    });
});

describe('compras/detalle.js - coherencia entre costo y precio de venta', () => {
    it('detecta margen negativo cuando el costo supera la venta', () => {
        expect(margenNegativo(60, 50)).toBe(true);
        expect(margenNegativo('60.00', '50.00')).toBe(true);
    });

    it('acepta costo igual o menor al precio de venta', () => {
        expect(margenNegativo(50, 50)).toBe(false);
        expect(margenNegativo(40, 50)).toBe(false);
    });

    it('ignora productos sin precio de venta (consumo interno)', () => {
        expect(margenNegativo(60, null)).toBe(false);
        expect(margenNegativo(60, 0)).toBe(false);
    });

    it('ignora costos inválidos o no positivos', () => {
        expect(margenNegativo('', 50)).toBe(false);
        expect(margenNegativo(0, 50)).toBe(false);
        expect(margenNegativo('abc', 50)).toBe(false);
    });
});
