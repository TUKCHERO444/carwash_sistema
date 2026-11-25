/**
 * Utilidades puras para enriquecer las respuestas del chatbot.
 *
 * Se separan del DOM para poder probarlas con Vitest (entorno Node).
 * Reglas:
 *  - Las rutas internas de producto se vuelven enlaces.
 *  - Solo se aceptan imágenes de Cloudinary o del propio /storage.
 *  - Cualquier otra URL se deja como texto (sin crear enlaces externos).
 */

const RUTA_PRODUCTO = /^\/nuestros-productos\/[a-z0-9-]+\/\d+$/i;

export function esImagenPermitida(url, origen = 'http://localhost') {
    try {
        const destino = new URL(url, origen);
        const base = new URL(origen);

        if (destino.protocol !== 'http:' && destino.protocol !== 'https:') {
            return false;
        }

        if (destino.origin === base.origin) {
            return destino.pathname.startsWith('/storage/');
        }

        return destino.hostname === 'res.cloudinary.com'
            || destino.hostname.endsWith('.cloudinary.com');
    } catch {
        return false;
    }
}

export function tokenizarTexto(texto, origen = 'http://localhost') {
    const separador = /(https?:\/\/[^\s<>"']+|\/nuestros-productos\/[a-z0-9-]+\/\d+)/gi;
    const tokens = [];

    String(texto).split(separador).forEach((parte) => {
        if (!parte) {
            return;
        }

        const limpio = parte.replace(/[.,;:]+$/, '');
        const sufijo = parte.slice(limpio.length);

        if (RUTA_PRODUCTO.test(limpio)) {
            tokens.push({ tipo: 'enlace', valor: limpio, sufijo });

            return;
        }

        if (/^https?:\/\//i.test(limpio) && esImagenPermitida(limpio, origen)) {
            tokens.push({ tipo: 'imagen', valor: limpio, sufijo });

            return;
        }

        tokens.push({ tipo: 'texto', valor: parte, sufijo: '' });
    });

    return tokens;
}
