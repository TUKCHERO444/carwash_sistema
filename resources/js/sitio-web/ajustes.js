/**
 * Ajustes del sitio: subida de imágenes con vista previa/validación y listas
 * de enlaces dinámicas.
 */
const raiz = document.querySelector('[data-ajustes]');

if (raiz) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const urlSubida = raiz.dataset.uploadUrl;

    const PLACEHOLDERS = {
        whatsapp: 'Mensaje que se enviará por WhatsApp',
        url: 'https://...',
        ancla: 'id-de-la-seccion',
    };

    const REGLAS = {
        logo: {
            tipos: ['image/png', 'image/jpeg', 'image/webp'],
            maxBytes: 2 * 1024 * 1024,
            minAncho: 100,
            minAlto: 40,
            maxAncho: 4000,
            maxAlto: 4000,
            cuadrado: false,
            formato: 'PNG, JPG o WebP de máximo 2 MB y mínimo 100×40 px.',
        },
        favicon: {
            tipos: ['image/png'],
            maxBytes: 512 * 1024,
            minAncho: 32,
            minAlto: 32,
            maxAncho: 1024,
            maxAlto: 1024,
            cuadrado: true,
            formato: 'PNG cuadrado de 32 a 1024 px y máximo 512 KB.',
        },
    };

    function reindexar(contenedor) {
        const prefijo = contenedor.dataset.prefijo;
        if (!prefijo) return;

        const patron = new RegExp(`^${prefijo.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\[\\d+\\]`);

        contenedor.querySelectorAll('[data-enlace-row]').forEach((fila, indice) => {
            fila.querySelectorAll('[name]').forEach((campo) => {
                campo.name = campo.name.replace(patron, `${prefijo}[${indice}]`);
            });
        });
    }

    function prepararFilaEnlace(fila) {
        if (!fila || fila.dataset.enlaceListo === '1') return;

        const tipo = fila.querySelector('[data-enlace-tipo]');
        const cajaRuta = fila.querySelector('[data-enlace-campo="ruta"]');
        const ruta = fila.querySelector('[data-enlace-ruta]');
        const texto = fila.querySelector('[data-enlace-texto]');
        const oculto = fila.querySelector('[data-enlace-valor]');

        if (!tipo || !cajaRuta || !ruta || !texto || !oculto) return;

        fila.dataset.enlaceListo = '1';
        let anterior = tipo.value;

        const sincronizar = () => {
            const esRuta = tipo.value === 'ruta';
            cajaRuta.hidden = !esRuta;
            texto.hidden = esRuta;
            texto.placeholder = PLACEHOLDERS[tipo.value] ?? '';
            oculto.value = esRuta ? ruta.value : texto.value;
        };

        tipo.addEventListener('change', () => {
            if (tipo.value !== 'ruta' && anterior === 'ruta') {
                texto.value = '';
            }
            anterior = tipo.value;
            sincronizar();
        });

        ruta.addEventListener('change', sincronizar);
        texto.addEventListener('input', sincronizar);

        if (tipo.value !== 'ruta' && texto.value === '') {
            texto.value = oculto.value;
        }

        sincronizar();
    }

    function estado(elemento, texto, tipo = 'info') {
        if (!elemento) return;

        elemento.textContent = texto;
        elemento.classList.toggle('text-red-600', tipo === 'error');
        elemento.classList.toggle('text-green-600', tipo === 'ok');
        elemento.classList.toggle('text-secondary', tipo === 'info');
    }

    function medirImagen(archivo) {
        return new Promise((resolve) => {
            const url = URL.createObjectURL(archivo);
            const imagen = new Image();

            imagen.onload = () => resolve({
                ancho: imagen.naturalWidth,
                alto: imagen.naturalHeight,
                url,
            });

            imagen.onerror = () => {
                URL.revokeObjectURL(url);
                resolve(null);
            };

            imagen.src = url;
        });
    }

    function validar(regla, archivo, medidas) {
        if (!regla.tipos.includes(archivo.type)) {
            return `Formato no permitido. Usa ${regla.formato}`;
        }

        if (archivo.size > regla.maxBytes) {
            return `La imagen pesa demasiado. Usa ${regla.formato}`;
        }

        if (!medidas) {
            return 'No se pudo leer la imagen. Intenta con otro archivo.';
        }

        if (medidas.ancho < regla.minAncho || medidas.alto < regla.minAlto) {
            return `La imagen es muy pequeña. Usa ${regla.formato}`;
        }

        if (medidas.ancho > regla.maxAncho || medidas.alto > regla.maxAlto) {
            return `La imagen es muy grande. Usa ${regla.formato}`;
        }

        if (regla.cuadrado && medidas.ancho !== medidas.alto) {
            return `El favicon debe ser cuadrado. Usa ${regla.formato}`;
        }

        return null;
    }

    raiz.querySelectorAll('[data-enlace-row]').forEach(prepararFilaEnlace);

    raiz.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-enlace-agregar], [data-enlace-quitar]');
        if (!boton) return;

        if (boton.matches('[data-enlace-agregar]')) {
            const contenedor = boton.parentElement.querySelector('[data-lista-enlaces]');
            const plantilla = contenedor?.querySelector('[data-enlace-template]');
            if (!contenedor || !plantilla) return;

            const indice = contenedor.querySelectorAll('[data-enlace-row]').length;
            const html = plantilla.innerHTML.replaceAll('__INDEX__', String(indice));
            const temporal = document.createElement('div');
            temporal.innerHTML = html.trim();
            const fila = contenedor.insertBefore(temporal.firstElementChild, plantilla);
            prepararFilaEnlace(fila);
            reindexar(contenedor);
            return;
        }

        const fila = boton.closest('[data-enlace-row]');
        const contenedor = boton.closest('[data-lista-enlaces]');
        fila?.remove();
        if (contenedor) reindexar(contenedor);
    });

    raiz.addEventListener('change', async (evento) => {
        const input = evento.target.closest('[data-ajuste-archivo]');
        if (!input) return;

        const archivo = input.files?.[0];
        const formulario = input.closest('form');
        const tipo = input.dataset.ajusteTipo || 'media';
        const entrada = formulario?.querySelector(`[data-ajuste-media="${tipo}"]`)
            ?? formulario?.querySelector('[data-ajuste-media]');
        const estadoElemento = formulario?.querySelector(`[data-ajuste-estado="${tipo}"]`)
            ?? input.parentElement?.querySelector('[data-ajuste-estado]');
        const preview = formulario?.querySelector(`[data-ajuste-preview="${tipo}"]`);
        const placeholder = formulario?.querySelector(`[data-ajuste-placeholder="${tipo}"]`);

        if (!archivo || !entrada) return;

        const regla = REGLAS[tipo] ?? null;
        const anterior = entrada.value;
        let objectUrl = null;

        if (regla) {
            const medidas = await medirImagen(archivo);
            const error = validar(regla, archivo, medidas);

            if (error) {
                if (medidas?.url) URL.revokeObjectURL(medidas.url);
                estado(estadoElemento, error, 'error');
                input.value = '';
                return;
            }

            objectUrl = medidas.url;

            if (preview) {
                preview.src = objectUrl;
                preview.classList.remove('hidden');
                placeholder?.classList.add('hidden');
            }
        } else if (preview) {
            objectUrl = URL.createObjectURL(archivo);
            preview.src = objectUrl;
            preview.classList.remove('hidden');
            placeholder?.classList.add('hidden');
        }

        estado(estadoElemento, 'Subiendo…');

        const datos = new FormData();
        datos.append('archivo', archivo);

        if (regla) {
            datos.append('tipo', tipo);
        }

        try {
            const respuesta = await fetch(urlSubida, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: datos,
            });

            const cuerpo = await respuesta.json().catch(() => ({}));

            if (!respuesta.ok) {
                const mensaje = cuerpo.errors?.archivo?.[0]
                    ?? cuerpo.message
                    ?? 'No se pudo subir la imagen.';
                throw new Error(mensaje);
            }

            entrada.value = cuerpo.url;

            if (preview) {
                preview.src = cuerpo.url;
                preview.classList.remove('hidden');
                placeholder?.classList.add('hidden');
            }

            estado(estadoElemento, 'Imagen subida. Recuerda guardar.', 'ok');
        } catch (error) {
            if (preview) {
                preview.src = anterior || '';

                if (anterior) {
                    preview.classList.remove('hidden');
                    placeholder?.classList.add('hidden');
                } else {
                    preview.classList.add('hidden');
                    placeholder?.classList.remove('hidden');
                }
            }

            estado(estadoElemento, error.message, 'error');
        } finally {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            input.value = '';
        }
    });
}
