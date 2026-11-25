import { describe, expect, it } from 'vitest';
import { esImagenPermitida, tokenizarTexto } from '../../../resources/js/publica/chatbot-media.js';

const ORIGEN = 'https://carwash.test';
const CLOUDINARY = 'https://res.cloudinary.com/demo/image/upload/v1/aceite.jpg';

describe('chatbot-media — enlaces e imágenes del asistente', () => {
    it('convierte rutas de producto en enlaces y conserva la puntuación', () => {
        expect(tokenizarTexto('Ver /nuestros-productos/aceites-y-lubricantes/1.', ORIGEN)).toEqual([
            { tipo: 'texto', valor: 'Ver ', sufijo: '' },
            { tipo: 'enlace', valor: '/nuestros-productos/aceites-y-lubricantes/1', sufijo: '' },
            { tipo: 'texto', valor: '.', sufijo: '' },
        ]);
    });

    it('detecta imágenes de Cloudinary', () => {
        expect(esImagenPermitida(CLOUDINARY, ORIGEN)).toBe(true);
        expect(tokenizarTexto(`Foto: ${CLOUDINARY}`, ORIGEN)).toEqual([
            { tipo: 'texto', valor: 'Foto: ', sufijo: '' },
            { tipo: 'imagen', valor: CLOUDINARY, sufijo: '' },
        ]);
    });

    it('acepta imágenes propias servidas desde /storage', () => {
        const url = 'https://carwash.test/storage/productos/aceite.jpg';

        expect(esImagenPermitida(url, ORIGEN)).toBe(true);
        expect(tokenizarTexto(url, ORIGEN)).toEqual([
            { tipo: 'imagen', valor: url, sufijo: '' },
        ]);
    });

    it('deja como texto URLs externas o peligrosas', () => {
        expect(esImagenPermitida('https://evil.test/foto.jpg', ORIGEN)).toBe(false);
        expect(esImagenPermitida('javascript:alert(1)', ORIGEN)).toBe(false);
        expect(tokenizarTexto('https://evil.test/foto.jpg', ORIGEN)).toEqual([
            { tipo: 'texto', valor: 'https://evil.test/foto.jpg', sufijo: '' },
        ]);
    });

    it('no altera texto normal', () => {
        expect(tokenizarTexto('Hola, ¿en qué te ayudo?', ORIGEN)).toEqual([
            { tipo: 'texto', valor: 'Hola, ¿en qué te ayudo?', sufijo: '' },
        ]);
    });
});
