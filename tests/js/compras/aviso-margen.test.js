// Feature: compras-ingreso-mercaderia
// Aviso de margen negativo: el modal de la recepción debe listar el costo y el
// precio de venta de cada producto afectado, escapando el nombre.

import { describe, it, expect } from 'vitest';
import { htmlPreciosIncoherentes } from '../../../resources/js/compras/aviso-margen.js';

describe('compras/aviso-margen.js', () => {
    it('lista nombre, costo y precio de venta con dos decimales', () => {
        const html = htmlPreciosIncoherentes([
            { nombre: 'Aceite 20W50', costo: 60, precio_venta: 50 },
        ]);

        expect(html).toContain('Aceite 20W50');
        expect(html).toContain('costo S/ 60.00');
        expect(html).toContain('venta S/ 50.00');
    });

    it('escapa el nombre del producto', () => {
        const html = htmlPreciosIncoherentes([
            { nombre: '<script>alert(1)</script>', costo: '10.5', precio_venta: '9' },
        ]);

        expect(html).not.toContain('<script>');
        expect(html).toContain('&lt;script&gt;');
        expect(html).toContain('costo S/ 10.50');
    });

    it('devuelve una lista vacía sin productos', () => {
        expect(htmlPreciosIncoherentes([])).toBe(
            '<ul style="text-align:left;margin:0;padding-left:1.1rem;line-height:1.6"></ul>'
        );
        expect(htmlPreciosIncoherentes(null)).toContain('<ul');
    });
});
