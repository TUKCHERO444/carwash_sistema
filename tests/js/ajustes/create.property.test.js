// Feature: ajustes-kardex-completo
// Property tests for ajustes/create.js — signo del ajuste según el tipo.

import { describe, test, expect } from 'vitest';
import * as fc from 'fast-check';
import {
    TIPOS_ENTRADA,
    TIPOS_SALIDA,
    validarSignoLinea,
} from '../../../resources/js/ajustes/create.js';

const stock = () => fc.integer({ min: 0, max: 10_000 });
const cantidad = () => fc.integer({ min: 0, max: 10_000 });

describe('ajustes/create.js — signo por tipo', () => {
    test('Property 1: los tipos de salida rechazan cualquier aumento', () => {
        fc.assert(
            fc.property(
                fc.constantFrom(...TIPOS_SALIDA),
                cantidad(),
                stock(),
                (tipo, cant, actual) => {
                    const aviso = validarSignoLinea(tipo, cant, actual);

                    if (cant > actual) {
                        expect(aviso).not.toBeNull();
                    } else {
                        expect(aviso).toBeNull();
                    }
                }
            ),
            { numRuns: 200 }
        );
    });

    test('Property 2: el ajuste positivo rechaza cualquier reducción', () => {
        fc.assert(
            fc.property(
                fc.constantFrom(...TIPOS_ENTRADA),
                cantidad(),
                stock(),
                (tipo, cant, actual) => {
                    const aviso = validarSignoLinea(tipo, cant, actual);

                    if (cant < actual) {
                        expect(aviso).not.toBeNull();
                    } else {
                        expect(aviso).toBeNull();
                    }
                }
            ),
            { numRuns: 200 }
        );
    });

    test('Property 3: el conteo físico nunca es incompatible', () => {
        fc.assert(
            fc.property(cantidad(), stock(), (cant, actual) => {
                expect(validarSignoLinea('conteo_fisico', cant, actual)).toBeNull();
            }),
            { numRuns: 200 }
        );
    });

    test('Property 4: sin cantidad no hay conflicto', () => {
        fc.assert(
            fc.property(
                fc.constantFrom('positivo', 'negativo', 'daño', 'consumo_interno', 'conteo_fisico'),
                stock(),
                (tipo, actual) => {
                    expect(validarSignoLinea(tipo, '', actual)).toBeNull();
                    expect(validarSignoLinea(tipo, null, actual)).toBeNull();
                    expect(validarSignoLinea(tipo, undefined, actual)).toBeNull();
                }
            ),
            { numRuns: 100 }
        );
    });

    test('la sugerencia apunta al tipo correcto', () => {
        const salida = validarSignoLinea('daño', 9, 5);
        expect(salida.mensaje).toContain('solo registra salidas');
        expect(salida.sugerencia).toContain('Ajuste Positivo');

        const entrada = validarSignoLinea('positivo', 3, 10);
        expect(entrada.mensaje).toContain('solo registra entradas');
        expect(entrada.sugerencia).toContain('Ajuste Negativo');
    });
});
