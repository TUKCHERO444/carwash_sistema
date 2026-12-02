/**
 * tests/js/ajustes/create.test.js
 *
 * Tests de las funciones puras de `resources/js/ajustes/create.js`.
 *
 * Modelo: la cantidad de cada línea es el STOCK FINAL, así que el chip de la
 * fila debe describir la diferencia contra el stock actual.
 *
 * Feature: ajustes-inventario
 */

import { describe, it, expect } from 'vitest';
import {
    describirDelta,
    productosPermitidos,
    renderTablaHTML,
    TIPOS_CON_MOTIVO,
} from '../../../resources/js/ajustes/create.js';

describe('describirDelta', () => {
    it('marca entrada cuando el stock final supera al actual', () => {
        expect(describirDelta(15, 10).texto).toBe('Entrada +5');
    });

    it('marca salida cuando el stock final es menor al actual', () => {
        expect(describirDelta(7, 10).texto).toBe('Salida −3');
    });

    it('marca sin cambio cuando coinciden', () => {
        expect(describirDelta('10', 10).texto).toBe('Sin cambio');
    });

    it('no inventa un delta cuando la cantidad está vacía', () => {
        expect(describirDelta('', 10).texto).toBe('—');
        expect(describirDelta(null, 10).texto).toBe('—');
    });
});

describe('renderTablaHTML', () => {
    const productos = [{ id: 7, nombre: 'Shampoo', stock: 10 }];

    it('usa nombres únicos y reales (sin inputs ocultos duplicados)', () => {
        const html = renderTablaHTML(
            [{ producto_id: 7, nombre: 'Shampoo', stock: 10, cantidad: '8' }],
            productos
        );

        // Un solo name por campo y por índice.
        expect(html.match(/name="lineas\[0\]\[producto_id\]"/g)).toHaveLength(1);
        expect(html.match(/name="lineas\[0\]\[cantidad\]"/g)).toHaveLength(1);
        // Nada de inputs ocultos de sincronización.
        expect(html).not.toContain('ajuste-hidden');
        // El valor declarado se conserva y el campo es obligatorio.
        expect(html).toContain('value="8"');
        expect(html).toContain('required');
        // La fila muestra el stock actual y el delta calculado.
        expect(html).toContain('data-rol="stock"');
        expect(html).toContain('Salida −2');
    });

    it('reindexa los names según la posición actual de la fila', () => {
        const html = renderTablaHTML(
            [
                { producto_id: 7, nombre: 'Shampoo', stock: 10, cantidad: '9' },
                { producto_id: 8, nombre: 'Cera', stock: 4, cantidad: '4' },
            ],
            [...productos, { id: 8, nombre: 'Cera', stock: 4 }]
        );

        expect(html).toContain('name="lineas[0][producto_id]"');
        expect(html).toContain('name="lineas[1][producto_id]"');
        expect(html).toContain('name="lineas[1][cantidad]"');
    });

    it('escapa nombres de producto no confiables', () => {
        const html = renderTablaHTML(
            [{ producto_id: 9, nombre: '<img onerror="x">', stock: 0, cantidad: '1' }],
            [{ id: 9, nombre: '<img onerror="x">', stock: 0 }]
        );

        expect(html).not.toContain('<img onerror');
        expect(html).toContain('&lt;img');
    });

    it('muestra el estado vacío con la clase que el validador ignora', () => {
        const html = renderTablaHTML([], productos);

        expect(html).toContain('no-items-row');
    });
});

describe('productosPermitidos', () => {
    const productos = [
        { id: 1, nombre: 'Cera comercial', stock: 5, destino: 'comercial' },
        { id: 2, nombre: 'Shampoo interno', stock: 10, destino: 'consumo_interno' },
    ];

    it('limita el consumo interno a los productos con destino consumo_interno', () => {
        expect(productosPermitidos(productos, 'consumo_interno').map((p) => p.id)).toEqual([2]);
    });

    it('mantiene el catálogo completo para el resto de tipos', () => {
        expect(productosPermitidos(productos, 'positivo')).toHaveLength(2);
        expect(productosPermitidos(productos, 'conteo_fisico')).toHaveLength(2);
    });
});

describe('renderTablaHTML con tipo consumo_interno', () => {
    it('solo ofrece productos de consumo interno en el selector', () => {
        const productos = [
            { id: 1, nombre: 'Cera comercial', stock: 5, destino: 'comercial' },
            { id: 2, nombre: 'Shampoo interno', stock: 10, destino: 'consumo_interno' },
        ];

        const html = renderTablaHTML(
            [{ producto_id: 2, nombre: 'Shampoo interno', stock: 10, cantidad: '8' }],
            productos,
            'consumo_interno'
        );

        expect(html).toContain('Shampoo interno');
        expect(html).not.toContain('Cera comercial');
    });
});

describe('TIPOS_CON_MOTIVO', () => {
    it('exige motivo en daño, consumo interno y conteo físico', () => {
        expect(TIPOS_CON_MOTIVO).toEqual(['daño', 'consumo_interno', 'conteo_fisico']);
    });
});
