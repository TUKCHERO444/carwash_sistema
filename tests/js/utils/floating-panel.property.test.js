// Feature: compras-ux-detalle
// Property tests for the floating panel geometry
// Uses fast-check for property-based testing (150 iterations)

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    ALTO_MAX_PANEL,
    MARGEN_PANEL,
    calcularPosicion,
} from '../../../resources/js/utils/floating-panel.js';

const viewportArb = fc.record({
    width: fc.integer({ min: 320, max: 1920 }),
    height: fc.integer({ min: 480, max: 1200 }),
});

const casoArb = viewportArb.chain((viewport) =>
    fc.tuple(
        fc.constant(viewport),
        fc
            .record({
                left: fc.integer({ min: 0, max: viewport.width }),
                width: fc.integer({ min: 40, max: Math.min(800, viewport.width) }),
                top: fc.integer({ min: 0, max: Math.max(0, viewport.height - 20) }),
                height: fc.integer({ min: 20, max: 60 }),
            })
            .map((ancla) => ({
                ...ancla,
                bottom: Math.min(viewport.height, ancla.top + ancla.height),
            })),
        fc.integer({ min: 0, max: 1000 })
    )
);

const EPSILON = 0.001;

describe('utils/floating-panel.js - Property tests', () => {
    // Property 1: el panel nunca excede el ancho del viewport
    it('Property 1: el ancho del panel cabe en el viewport', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.width).toBeGreaterThanOrEqual(0);
                expect(posicion.width).toBeLessThanOrEqual(
                    Math.max(0, viewport.width - MARGEN_PANEL * 2) + EPSILON
                );
            }),
            { numRuns: 150 }
        );
    });

    // Property 2: el panel queda dentro de los márgenes horizontales
    it('Property 2: el panel queda dentro de los márgenes horizontales', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.left).toBeGreaterThanOrEqual(MARGEN_PANEL - EPSILON);
                expect(posicion.left + posicion.width).toBeLessThanOrEqual(
                    viewport.width - MARGEN_PANEL + EPSILON
                );
            }),
            { numRuns: 150 }
        );
    });

    // Property 3: la altura se limita al máximo del panel
    it('Property 3: maxHeight nunca supera ALTO_MAX_PANEL', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.maxHeight).toBeGreaterThanOrEqual(0);
                expect(posicion.maxHeight).toBeLessThanOrEqual(ALTO_MAX_PANEL + EPSILON);
            }),
            { numRuns: 150 }
        );
    });

    // Property 4: el panel nunca se sale por abajo ni por arriba
    it('Property 4: el panel queda dentro del viewport vertical', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.top).toBeGreaterThanOrEqual(MARGEN_PANEL - EPSILON);
                expect(posicion.top + posicion.maxHeight).toBeLessThanOrEqual(
                    viewport.height + EPSILON
                );
            }),
            { numRuns: 150 }
        );
    });

    // Property 5: si abajo hay espacio de sobra, se abre debajo del input
    it('Property 5: con espacio suficiente se abre debajo del ancla', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const altoDeseado = Math.min(alto, ALTO_MAX_PANEL);
                const espacioAbajo = viewport.height - ancla.bottom - MARGEN_PANEL;

                if (espacioAbajo < altoDeseado + MARGEN_PANEL) return;

                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.placement).toBe('abajo');
                expect(posicion.top).toBeCloseTo(ancla.bottom + MARGEN_PANEL, 5);
            }),
            { numRuns: 150 }
        );
    });

    // Property 6: sin espacio abajo se abre arriba del input
    it('Property 6: sin espacio debajo se abre arriba del ancla', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const altoDeseado = Math.min(alto, ALTO_MAX_PANEL);
                const espacioAbajo = Math.max(0, viewport.height - ancla.bottom - MARGEN_PANEL);
                const espacioArriba = Math.max(0, ancla.top - MARGEN_PANEL);

                if (espacioAbajo >= altoDeseado) return;
                if (espacioArriba <= espacioAbajo) return;

                const posicion = calcularPosicion(ancla, viewport, alto);

                expect(posicion.placement).toBe('arriba');
                expect(posicion.top + posicion.maxHeight).toBeLessThanOrEqual(
                    ancla.top + EPSILON
                );
            }),
            { numRuns: 150 }
        );
    });

    // Property 7: un panel más alto que el viewport se recorta al espacio libre
    it('Property 7: el panel se recorta al espacio disponible', () => {
        fc.assert(
            fc.property(casoArb, ([viewport, ancla, alto]) => {
                const posicion = calcularPosicion(ancla, viewport, alto);
                const espacioMaximo = Math.max(
                    ancla.top - MARGEN_PANEL,
                    viewport.height - ancla.bottom - MARGEN_PANEL
                );

                expect(posicion.maxHeight).toBeLessThanOrEqual(
                    Math.max(0, espacioMaximo) + EPSILON
                );
            }),
            { numRuns: 150 }
        );
    });

    it('calcula la posición esperada en una pantalla móvil', () => {
        const viewport = { width: 360, height: 640 };
        const ancla = { top: 600, bottom: 636, left: 16, width: 328 };

        const posicion = calcularPosicion(ancla, viewport, 400);

        expect(posicion.placement).toBe('arriba');
        expect(posicion.left).toBe(16);
        expect(posicion.width).toBe(328);
        expect(posicion.maxHeight).toBe(ALTO_MAX_PANEL);
        expect(posicion.top).toBe(600 - ALTO_MAX_PANEL - MARGEN_PANEL);
    });
});
