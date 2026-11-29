/**
 * Equipo de la web: reordenar con flechas, guardar el orden y jalar los datos
 * de un trabajador activo al formulario de alta.
 */
const raiz = document.querySelector('[data-equipo]');

if (raiz) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const url = raiz.dataset.reordenarUrl;

    raiz.addEventListener('click', async (evento) => {
        const boton = evento.target.closest('[data-subir], [data-bajar]');
        if (!boton) return;

        const fila = boton.closest('[data-miembro]');
        const contenedor = fila?.parentElement;
        if (!fila || !contenedor) return;

        if (boton.matches('[data-subir]') && fila.previousElementSibling) {
            contenedor.insertBefore(fila, fila.previousElementSibling);
        } else if (boton.matches('[data-bajar]') && fila.nextElementSibling) {
            contenedor.insertBefore(fila.nextElementSibling, fila);
        }

        const ids = [...contenedor.querySelectorAll('[data-miembro]')].map((item) => Number(item.dataset.id));

        try {
            const respuesta = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ ids }),
            });

            if (!respuesta.ok) throw new Error();
        } catch {
            alert('No se pudo guardar el orden.');
        }
    });

    // Alta desde un trabajador activo: completa nombre y muestra su foto.
    const selector = raiz.querySelector('[data-equipo-trabajador]');
    const nombre = raiz.querySelector('[data-equipo-nombre]');
    const preview = raiz.querySelector('[data-equipo-preview]');
    const previewImg = raiz.querySelector('[data-equipo-preview-img]');

    if (selector && nombre) {
        let nombrePrevio = '';

        selector.addEventListener('change', () => {
            const opcion = selector.selectedOptions[0];
            const nombreNuevo = opcion?.dataset.nombre ?? '';

            if (nombre.value.trim() === '' || nombre.value === nombrePrevio) {
                nombre.value = nombreNuevo;
            }

            nombrePrevio = nombreNuevo;

            if (!preview || !previewImg) return;

            const foto = opcion?.dataset.foto ?? '';

            if (foto) {
                previewImg.src = foto;
                preview.classList.remove('hidden');
                preview.classList.add('flex');
            } else {
                previewImg.removeAttribute('src');
                preview.classList.add('hidden');
                preview.classList.remove('flex');
            }
        });
    }
}
