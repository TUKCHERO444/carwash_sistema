/**
 * tests/js/verificacion-placa.property.test.js
 *
 * Tests de propiedades para el gate de verificación de placa: solo una
 * verificación terminada (encontrada o no encontrada) desbloquea el ticket.
 *
 * Feature: verificacion-placa-tickets, Property 1: debeDesbloquear
 */

import { describe, it, expect } from 'vitest';
import * as fc from 'fast-check';
import { debeDesbloquear, asignarCanonico } from '../../resources/js/utils/verificacion-placa.js';

const estadosConocidos = fc.constantFrom('encontrada', 'noEncontrada', 'pendiente', 'error');

describe('debeDesbloquear', () => {
    // Feature: verificacion-placa-tickets, Property 1: solo desbloquea una verificación terminada
    it('es true únicamente para encontrada y noEncontrada', () => {
        fc.assert(
            fc.property(estadosConocidos, (estado) => {
                expect(debeDesbloquear(estado)).toBe(estado === 'encontrada' || estado === 'noEncontrada');
            }),
            { numRuns: 100 }
        );
    });

    it('ante estados arbitrarios solo responde true para los dos estados válidos', () => {
        fc.assert(
            fc.property(fc.string(), (estado) => {
                const esperado = estado === 'encontrada' || estado === 'noEncontrada';
                expect(debeDesbloquear(estado)).toBe(esperado);
            }),
            { numRuns: 200 }
        );
    });
});

describe('asignarCanonico', () => {
    // Feature: verificacion-placa-tickets, Property 2: los datos canónicos no borran lo escrito
    it('reemplaza el valor cuando el cliente verificado tiene el dato', () => {
        fc.assert(
            fc.property(fc.string({ minLength: 1 }), fc.string(), (canonico, previo) => {
                const campo = { value: previo };
                asignarCanonico(campo, canonico);
                expect(campo.value).toBe(canonico.trim() === '' ? previo : canonico.trim());
            }),
            { numRuns: 200 }
        );
    });

    it('conserva lo escrito (incluido old()) cuando el dato canónico viene vacío', () => {
        fc.assert(
            fc.property(fc.string(), fc.constantFrom(null, undefined, '', '   '), (previo, canonico) => {
                const campo = { value: previo };
                asignarCanonico(campo, canonico);
                expect(campo.value).toBe(previo);
            }),
            { numRuns: 100 }
        );
    });

    it('ignora campos ausentes', () => {
        expect(() => asignarCanonico(null, 'dato')).not.toThrow();
    });
});
