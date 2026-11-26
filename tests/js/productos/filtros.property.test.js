/**
 * tests/js/productos/filtros.property.test.js
 *
 * Tests de propiedades para `construirUrlBusqueda`
 * (resources/js/productos/index.js), que combina el texto del buscador con
 * los filtros de categoría, estado, destino y stock del listado de productos.
 *
 * Feature: productos-filtros-listado
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { construirUrlBusqueda } from '../../../resources/js/productos/index.js';

const valoresFiltro = fc.oneof(
    fc.constant(''),
    fc.constantFrom('1', '2', 'activo', 'inactivo', 'comercial', 'consumo_interno', 'normal', 'bajo', 'sin_stock'),
    fc.string({ maxLength: 20 })
);

const filtrosArb = fc.record({
    categoria_id: valoresFiltro,
    estado: valoresFiltro,
    destino: valoresFiltro,
    stock: valoresFiltro,
});

function paramsDe(url) {
    return new URLSearchParams(url.split('?')[1] ?? '');
}

describe('construirUrlBusqueda', () => {
    // Feature: productos-filtros-listado, Property 1: solo incluye filtros con valor
    it('incluye exactamente los filtros no vacíos', () => {
        fc.assert(
            fc.property(fc.string(), filtrosArb, (q, filtros) => {
                const params = paramsDe(construirUrlBusqueda(q, filtros));

                Object.entries(filtros).forEach(([clave, valor]) => {
                    if (String(valor).trim() === '' || valor === undefined || valor === null) {
                        expect(params.has(clave)).toBe(false);
                    } else {
                        expect(params.get(clave)).toBe(String(valor));
                    }
                });
            }),
            { numRuns: 200 }
        );
    });

    // Feature: productos-filtros-listado, Property 2: q solo aparece cuando hay texto
    it('incluye q únicamente si hay texto de búsqueda', () => {
        fc.assert(
            fc.property(fc.string(), filtrosArb, (q, filtros) => {
                const params = paramsDe(construirUrlBusqueda(q, filtros));

                if (q === '') {
                    expect(params.has('q')).toBe(false);
                } else {
                    expect(params.get('q')).toBe(q);
                }
            }),
            { numRuns: 200 }
        );
    });

    // Feature: productos-filtros-listado, Property 3: la URL siempre apunta al endpoint
    it('siempre devuelve una URL del endpoint de búsqueda de productos', () => {
        fc.assert(
            fc.property(fc.string(), filtrosArb, (q, filtros) => {
                const url = construirUrlBusqueda(q, filtros);

                expect(url.startsWith('/productos/buscar?')).toBe(true);
            }),
            { numRuns: 100 }
        );
    });

    // Feature: productos-filtros-listado, Property 4: los valores sobreviven al encode
    it('conserva los valores con espacios y caracteres especiales', () => {
        fc.assert(
            fc.property(
                fc.string({ minLength: 1, maxLength: 25 }).filter((s) => s.trim() !== ''),
                (nombreCategoria) => {
                    const params = paramsDe(construirUrlBusqueda('shampoo', {
                        categoria_id: nombreCategoria,
                    }));

                    expect(params.get('categoria_id')).toBe(nombreCategoria);
                    expect(params.get('q')).toBe('shampoo');
                }
            ),
            { numRuns: 100 }
        );
    });

    it('combina búsqueda y los cuatro filtros en una sola query string', () => {
        const url = construirUrlBusqueda('cera', {
            categoria_id: '3',
            estado: 'activo',
            destino: 'comercial',
            stock: 'bajo',
        });
        const params = paramsDe(url);

        expect(params.get('q')).toBe('cera');
        expect(params.get('categoria_id')).toBe('3');
        expect(params.get('estado')).toBe('activo');
        expect(params.get('destino')).toBe('comercial');
        expect(params.get('stock')).toBe('bajo');
    });
});
