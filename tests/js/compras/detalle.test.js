// Feature: compras-ingreso-mercaderia
// Regresión: el detalle debe rehidratarse desde `old('detalle')` (lo que escribió
// el usuario) antes que desde los hidden inputs de BD de la vista de edición.

import { describe, it, expect } from 'vitest';
import { resolverDetallePrevio } from '../../../resources/js/compras/detalle.js';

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
