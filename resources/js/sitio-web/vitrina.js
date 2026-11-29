/**
 * Vitrina: visibilidad y orden de categorías y marcas.
 * Cada cambio se guarda al instante (sin formulario).
 */
const raiz = document.querySelector('[data-vitrina]');

if (raiz) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const urlSubida = raiz.dataset.uploadUrl;
    const reordenarCategorias = raiz.dataset.reordenarCategorias;
    const reordenarMarcas = raiz.dataset.reordenarMarcas;

    async function enviar(url, datos) {
        const respuesta = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(datos),
        });

        if (!respuesta.ok) throw new Error('No se pudo guardar el cambio.');
        return respuesta.json();
    }

    function reordenar(contenedor, url) {
        const ids = [...contenedor.querySelectorAll('[data-categoria], [data-marca]')]
            .map((fila) => Number(fila.dataset.id));

        enviar(url, { ids }).catch(() => alert('No se pudo guardar el orden.'));
    }

    raiz.addEventListener('change', async (evento) => {
        const fila = evento.target.closest('[data-categoria], [data-marca]');
        if (!fila) return;

        if (evento.target.matches('[data-vitrina-visible]')) {
            try {
                await enviar(fila.dataset.url, { visible_web: evento.target.checked });
            } catch (error) {
                evento.target.checked = !evento.target.checked;
                alert(error.message);
            }
            return;
        }

        if (evento.target.matches('[data-vitrina-icono]')) {
            enviar(fila.dataset.url, { icono: evento.target.value }).catch(() => alert('No se pudo guardar el ícono.'));
            return;
        }

        if (evento.target.matches('[data-vitrina-imagen]')) {
            enviar(fila.dataset.url, { imagen: evento.target.value || null }).catch(() => alert('No se pudo guardar la imagen.'));
            return;
        }

        if (evento.target.matches('[data-vitrina-archivo]')) {
            const archivo = evento.target.files?.[0];
            if (!archivo) return;

            const datos = new FormData();
            datos.append('archivo', archivo);

            try {
                const respuesta = await fetch(urlSubida, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: datos,
                });

                if (!respuesta.ok) throw new Error('No se pudo subir la imagen.');

                const resultado = await respuesta.json();
                const entrada = fila.querySelector('[data-vitrina-imagen]');
                if (entrada) entrada.value = resultado.url;
                await enviar(fila.dataset.url, { imagen: resultado.url });
            } catch (error) {
                alert(error.message);
            } finally {
                evento.target.value = '';
            }
        }
    });

    raiz.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-subir], [data-bajar]');
        if (!boton) return;

        const fila = boton.closest('[data-categoria], [data-marca]');
        const contenedor = fila?.parentElement;
        if (!fila || !contenedor) return;

        if (boton.matches('[data-subir]') && fila.previousElementSibling) {
            contenedor.insertBefore(fila, fila.previousElementSibling);
        } else if (boton.matches('[data-bajar]') && fila.nextElementSibling) {
            contenedor.insertBefore(fila.nextElementSibling, fila);
        }

        const esCategoria = fila.hasAttribute('data-categoria');
        reordenar(contenedor, esCategoria ? reordenarCategorias : reordenarMarcas);
    });
}
