/**
 * tests/js/compras/destino.property.test.js
 *
 * Tests de propiedades del selector de destino por línea de compra
 * (resources/js/compras/create.js y edit.js comparten la misma lógica).
 *
 * Feature: compras-destino-por-linea
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    DESTINO_POR_DEFECTO,
    opcionesDestinoHTML,
    renderTablaHTML,
} from '../../../resources/js/compras/create.js';
import { renderTablaHTML as renderTablaEdit } from '../../../resources/js/compras/edit.js';
import { escapeHtml } from '../../../resources/js/utils/escape-html.js';

const DESTINOS = {
    comercial: 'Comercialización / Operación',
    consumo_interno: 'Consumo interno',
};

const claveArb = fc.string({ minLength: 1, maxLength: 12 }).filter((s) => s.trim() !== '');
const catalogoArb = fc.dictionary(claveArb, fc.string({ maxLength: 20 }), {
    minKeys: 1,
    maxKeys: 6,
});

const itemArb = fc.record({
    producto_id: fc.integer({ min: 1, max: 500 }),
    cantidad: fc.integer({ min: 1, max: 50 }),
    costo_unitario: fc.float({ min: 0, max: 5000, noNaN: true, noDefaultInfinity: true }),
    subtotal: fc.float({ min: 0, max: 250000, noNaN: true, noDefaultInfinity: true }),
    destino: fc.constantFrom('comercial', 'consumo_interno', undefined),
});

const contarSeleccionados = (html) => (html.match(/ selected>/g) || []).length;

describe('compras - destino por línea', () => {
    // Feature: compras-destino-por-linea, Property 1: una sola opción seleccionada
    it('marca exactamente el destino indicado cuando existe en el catálogo', () => {
        fc.assert(
            fc.property(catalogoArb, claveArb, (destinos, buscado) => {
                const html = opcionesDestinoHTML(destinos, buscado);
                const existe = Object.prototype.hasOwnProperty.call(destinos, buscado);

                expect(contarSeleccionados(html)).toBe(existe ? 1 : 0);

                if (existe) {
                    expect(html.includes(`value="${escapeHtml(buscado)}" selected>`)).toBe(true);
                }
            }),
            { numRuns: 150 }
        );
    });

    // Feature: compras-destino-por-linea, Property 2: se renderiza todo el catálogo
    it('renderiza una opción escapada por cada destino del catálogo', () => {
        fc.assert(
            fc.property(catalogoArb, (destinos) => {
                const html = opcionesDestinoHTML(destinos, DESTINO_POR_DEFECTO);

                Object.entries(destinos).forEach(([valor, etiqueta]) => {
                    expect(html.includes(`value="${escapeHtml(valor)}"`)).toBe(true);
                    expect(html.includes(`>${escapeHtml(etiqueta)}</option>`)).toBe(true);
                });

                expect(html.match(/<option /g) || []).toHaveLength(
                    Object.keys(destinos).length
                );
            }),
            { numRuns: 150 }
        );
    });

    // Feature: compras-destino-por-linea, Property 3: cada fila tiene su selector
    it('cada línea agregada incluye un selector con su destino seleccionado', () => {
        fc.assert(
            fc.property(fc.array(itemArb, { minLength: 1, maxLength: 8 }), (items) => {
                [renderTablaHTML, renderTablaEdit].forEach((render) => {
                    const html = render(items, [], DESTINOS);

                    expect(html.match(/<select data-destino/g) || []).toHaveLength(items.length);
                    expect(contarSeleccionados(html)).toBe(items.length);

                    items.forEach((item) => {
                        const esperado = item.destino || DESTINO_POR_DEFECTO;
                        expect(
                            html.includes(`value="${esperado}" selected>`)
                        ).toBe(true);
                    });
                });
            }),
            { numRuns: 150 }
        );
    });

    // Feature: compras-destino-por-linea, Property 4: sin catálogo hay opción por defecto
    it('sin catálogo garantiza la opción comercial seleccionada', () => {
        [undefined, {}].forEach((destinos) => {
            const html = opcionesDestinoHTML(destinos);

            expect(html).toContain(`value="${DESTINO_POR_DEFECTO}" selected>`);
            expect(contarSeleccionados(html)).toBe(1);
        });

        expect(DESTINO_POR_DEFECTO).toBe('comercial');
    });

    // Feature: compras-destino-por-linea, Property 5: tabla vacía mantiene 6 columnas
    it('la fila vacía abarca las seis columnas del detalle', () => {
        [renderTablaHTML, renderTablaEdit].forEach((render) => {
            const html = render([], [], DESTINOS);

            expect(html).toContain('colspan="6"');
            expect(html).not.toContain('data-destino');
        });
    });
});
