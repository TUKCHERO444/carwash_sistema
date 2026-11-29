/**
 * tests/js/utils/buscador-listado.property.test.js
 *
 * Tests de propiedades del constructor de URL del helper compartido de
 * búsqueda y filtros.
 *
 * Feature: filtros-busqueda-listados
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    construirUrlBusqueda,
    initBuscadorListado,
} from '../../../resources/js/utils/buscador-listado.js';

const valorFiltro = fc.oneof(
    fc.constant(''),
    fc.constant(null),
    fc.string({ maxLength: 20 }),
    fc.integer({ min: 0, max: 99 })
);

const filtrosArb = fc.record({
    estado: valorFiltro,
    categoria_id: valorFiltro,
    desde: valorFiltro,
    metodo_pago: valorFiltro,
    orden: valorFiltro,
    con: valorFiltro,
});

const qArb = fc.oneof(fc.constant(''), fc.string({ maxLength: 30 }));

function paramsDe(url) {
    return new URLSearchParams(url.split('?')[1] ?? '');
}

describe('construirUrlBusqueda', () => {
    // Feature: filtros-busqueda-listados, Property 5: constructor de URL
    it('incluye exactamente los filtros no vacíos y excluye q/page', () => {
        fc.assert(
            fc.property(qArb, filtrosArb, (q, filtros) => {
                const params = paramsDe(construirUrlBusqueda('/ventas/buscar', q, filtros));

                Object.entries(filtros).forEach(([clave, valor]) => {
                    if (valor === null || String(valor).trim() === '') {
                        expect(params.has(clave)).toBe(false);
                    } else {
                        expect(params.get(clave)).toBe(String(valor));
                    }
                });

                expect(params.has('page')).toBe(false);
            }),
            { numRuns: 200 }
        );
    });

    it('incluye q solo cuando hay texto y lo normaliza con trim', () => {
        fc.assert(
            fc.property(qArb, (q) => {
                const params = paramsDe(construirUrlBusqueda('/ventas/buscar', q));
                const texto = String(q).trim();

                if (texto === '') {
                    expect(params.has('q')).toBe(false);
                } else {
                    expect(params.get('q')).toBe(texto);
                    expect(params.getAll('q')).toHaveLength(1);
                }
            }),
            { numRuns: 200 }
        );
    });

    it('siempre devuelve una URL del endpoint solicitado', () => {
        fc.assert(
            fc.property(
                fc.constantFrom('/ventas/buscar', '/lavados/buscar', '/productos/buscar'),
                qArb,
                filtrosArb,
                (endpoint, q, filtros) => {
                    const url = construirUrlBusqueda(endpoint, q, filtros);

                    expect(url.startsWith(endpoint)).toBe(true);
                }
            ),
            { numRuns: 100 }
        );
    });

    it('conserva valores con espacios y caracteres especiales', () => {
        fc.assert(
            fc.property(
                fc.string({ minLength: 1, maxLength: 25 }).filter((s) => s.trim() !== ''),
                (nombreCategoria) => {
                    const params = paramsDe(
                        construirUrlBusqueda('/productos/buscar', 'shampoo', {
                            categoria_id: nombreCategoria,
                        })
                    );

                    expect(params.get('categoria_id')).toBe(nombreCategoria);
                    expect(params.get('q')).toBe('shampoo');
                }
            ),
            { numRuns: 100 }
        );
    });

    it('no duplica q aunque venga dentro del objeto de filtros', () => {
        const url = construirUrlBusqueda('/ventas/buscar', 'shampoo', {
            q: 'otro',
            page: '2',
            estado: 'activo',
        });
        const params = paramsDe(url);

        expect(params.getAll('q')).toEqual(['shampoo']);
        expect(params.has('page')).toBe(false);
        expect(params.get('estado')).toBe('activo');
    });

    it('devuelve el endpoint limpio cuando no hay búsqueda ni filtros', () => {
        expect(construirUrlBusqueda('/ventas/buscar', '', { estado: '', desde: null }))
            .toBe('/ventas/buscar');
    });

    it('no falla al inicializarse sin DOM', () => {
        expect(initBuscadorListado({ inputId: 'buscador-x', tbodyId: 'x-tbody' }))
            .toBeUndefined();
    });
});
