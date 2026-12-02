/**
 * tests/js/eliminacion-bloqueada.test.js
 *
 * Funciones puras del modal global de eliminación bloqueada.
 *
 * Feature: eliminacion-bloqueada
 */

import { describe, it, expect } from 'vitest';
import {
    TITULO_ELIMINACION_BLOQUEADA,
    htmlEliminacionBloqueada,
    mensajeEliminacionBloqueada,
    mostrarEliminacionBloqueada,
} from '../../resources/js/eliminacion-bloqueada.js';

describe('mensajeEliminacionBloqueada', () => {
    it('extrae el mensaje enviado por el servidor', () => {
        expect(mensajeEliminacionBloqueada({ mensaje: 'No se puede eliminar el producto.' }))
            .toBe('No se puede eliminar el producto.');
    });

    it('acepta un texto plano y recorta espacios', () => {
        expect(mensajeEliminacionBloqueada('  Bloqueado  ')).toBe('Bloqueado');
    });

    it('devuelve una cadena vacía cuando no hay datos', () => {
        expect(mensajeEliminacionBloqueada(null)).toBe('');
        expect(mensajeEliminacionBloqueada(undefined)).toBe('');
        expect(mensajeEliminacionBloqueada({})).toBe('');
    });
});

describe('htmlEliminacionBloqueada', () => {
    it('incluye el detalle y la explicación global', () => {
        const html = htmlEliminacionBloqueada({ mensaje: 'No se puede eliminar la marca.' });

        expect(html).toContain('No se puede eliminar la marca.');
        expect(html).toContain('datos vinculados');
        expect(html).toContain('desactívalo');
    });

    it('escapa el mensaje para que no inyecte HTML', () => {
        const html = htmlEliminacionBloqueada({ mensaje: '<img src=x onerror="alert(1)">' });

        expect(html).not.toContain('<img');
        expect(html).toContain('&lt;img');
    });

    it('muestra la explicación incluso sin detalle', () => {
        expect(htmlEliminacionBloqueada(null)).toContain('datos vinculados');
    });
});

describe('mostrarEliminacionBloqueada', () => {
    it('no hace nada cuando no hay aviso', async () => {
        await expect(mostrarEliminacionBloqueada(null)).resolves.toBe(false);
        await expect(mostrarEliminacionBloqueada(undefined)).resolves.toBe(false);
        await expect(mostrarEliminacionBloqueada({})).resolves.toBe(false);
    });

    it('usa el título de advertencia esperado', () => {
        expect(TITULO_ELIMINACION_BLOQUEADA).toBe('No se puede eliminar');
    });
});
