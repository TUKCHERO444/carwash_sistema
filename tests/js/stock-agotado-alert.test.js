/**
 * tests/js/stock-agotado-alert.test.js
 *
 * Funciones puras del aviso de producto agotado.
 *
 * Feature: alerta-producto-agotado
 */

import { describe, it, expect } from 'vitest';
import { listaAgotadosHTML, mostrarAlertaAgotados, tituloAgotados } from '../../resources/js/stock-agotado-alert.js';

describe('tituloAgotados', () => {
    it('usa singular para un producto', () => {
        expect(tituloAgotados(1)).toBe('Producto agotado');
    });

    it('usa plural para varios', () => {
        expect(tituloAgotados(2)).toBe('Productos agotados');
        expect(tituloAgotados(10)).toBe('Productos agotados');
    });
});

describe('listaAgotadosHTML', () => {
    it('lista los nombres recibidos', () => {
        const html = listaAgotadosHTML([
            { id: 1, nombre: 'Shampoo' },
            { id: 2, nombre: 'Cera' },
        ]);

        expect(html).toContain('<li>Shampoo</li>');
        expect(html).toContain('<li>Cera</li>');
        expect(html).toContain('Repón el stock');
    });

    it('escapa nombres no confiables', () => {
        const html = listaAgotadosHTML([{ id: 1, nombre: '<img src=x onerror="alert(1)">' }]);

        expect(html).not.toContain('<img');
        expect(html).toContain('&lt;img');
    });

    it('tolera un nombre ausente sin romper el HTML', () => {
        expect(listaAgotadosHTML([{ id: 1 }])).toContain('<li></li>');
    });
});

describe('mostrarAlertaAgotados', () => {
    it('no hace nada cuando no hay productos agotados', async () => {
        await expect(mostrarAlertaAgotados([])).resolves.toBe(false);
        await expect(mostrarAlertaAgotados(null)).resolves.toBe(false);
        await expect(mostrarAlertaAgotados(undefined)).resolves.toBe(false);
    });
});
