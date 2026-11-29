/**
 * Búsqueda dinámica del navbar.
 *
 * - Debounce de 200 ms y mínimo de 2 caracteres.
 * - Pide los resultados a /buscar en JSON y los pinta en un panel bajo el
 *   input: imagen, nombre, detalle y precio.
 * - Productos enlazan a su detalle; servicios a /nuestros-servicios?servicio=ID
 *   (la vista de servicios abre su card y el modal).
 * - Cancela la petición anterior con AbortController para evitar respuestas
 *   fuera de orden.
 */
const DEBOUNCE_MS = 200;
const MIN_CHARS = 2;

const crearMensaje = (texto) => {
    const parrafo = document.createElement('p');
    parrafo.className = 'px-4 py-4 text-sm text-steel-600';
    parrafo.textContent = texto;

    return parrafo;
};

const crearMiniatura = (item) => {
    const contenedor = document.createElement('span');
    contenedor.className =
        'flex h-11 w-11 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-navy-100 text-sm font-semibold text-navy-600';

    if (item.imagen) {
        const imagen = document.createElement('img');
        imagen.src = item.imagen;
        imagen.alt = '';
        imagen.loading = 'lazy';
        imagen.className = 'h-full w-full object-cover';
        contenedor.appendChild(imagen);
    } else {
        contenedor.textContent = (item.nombre || '?').trim().charAt(0).toUpperCase();
    }

    return contenedor;
};

const crearItem = (item) => {
    const enlace = document.createElement('a');
    enlace.href = item.url;
    enlace.className =
        'flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-white-cold focus:bg-white-cold focus:outline-none';

    const texto = document.createElement('span');
    texto.className = 'min-w-0 flex-1';

    const nombre = document.createElement('span');
    nombre.className = 'block truncate text-sm font-medium text-navy-900';
    nombre.textContent = item.nombre;

    const detalle = document.createElement('span');
    detalle.className = 'block truncate text-xs text-steel-500';
    detalle.textContent = item.detalle || (item.tipo === 'servicio' ? 'Servicio' : 'Producto');

    texto.append(nombre, detalle);

    const precio = document.createElement('span');
    precio.className = 'shrink-0 text-sm font-semibold text-brand-blue-700';
    precio.textContent = item.precio;

    enlace.append(crearMiniatura(item), texto, precio);

    return enlace;
};

const crearGrupo = (titulo, items) => {
    const grupo = document.createElement('div');
    grupo.className = 'py-1';

    const encabezado = document.createElement('p');
    encabezado.className =
        'px-4 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-steel-500';
    encabezado.textContent = titulo;

    grupo.appendChild(encabezado);
    items.forEach((item) => grupo.appendChild(crearItem(item)));

    return grupo;
};

const iniciarFormulario = (form) => {
    const input = form.querySelector('[data-busqueda-input]');
    const panel = form.querySelector('[data-busqueda-panel]');

    if (!input || !panel) {
        return;
    }

    let temporizador = null;
    let controlador = null;
    let ultimaConsulta = '';

    const abrirPanel = () => {
        panel.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
    };

    const cerrarPanel = () => {
        panel.classList.add('hidden');
        panel.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
    };

    const pintar = (datos, consulta) => {
        const productos = Array.isArray(datos.productos) ? datos.productos : [];
        const servicios = Array.isArray(datos.servicios) ? datos.servicios : [];

        panel.replaceChildren();

        if (productos.length === 0 && servicios.length === 0) {
            panel.appendChild(crearMensaje(`No encontramos coincidencias para “${consulta}”.`));
            abrirPanel();

            return;
        }

        if (productos.length > 0) {
            panel.appendChild(crearGrupo('Productos', productos));
        }

        if (servicios.length > 0) {
            panel.appendChild(crearGrupo('Servicios', servicios));
        }

        const verTodos = document.createElement('a');
        verTodos.href = `${form.action}?q=${encodeURIComponent(consulta)}`;
        verTodos.className =
            'block border-t border-steel-200 px-4 py-3 text-center text-sm font-semibold text-brand-blue-700 transition-colors hover:bg-white-cold';
        verTodos.textContent = 'Ver todos los resultados';
        panel.appendChild(verTodos);

        abrirPanel();
    };

    const consultar = async (consulta) => {
        controlador?.abort();
        controlador = new AbortController();
        ultimaConsulta = consulta;

        panel.replaceChildren(crearMensaje('Buscando…'));
        abrirPanel();

        try {
            const url = new URL(form.action, window.location.origin);
            url.searchParams.set('q', consulta);

            const respuesta = await fetch(url.toString(), {
                headers: { Accept: 'application/json' },
                signal: controlador.signal,
            });

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const datos = await respuesta.json();

            if (ultimaConsulta !== consulta) {
                return;
            }

            pintar(datos, consulta);
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            panel.replaceChildren(crearMensaje('No se pudo completar la búsqueda. Intenta de nuevo.'));
            abrirPanel();
        }
    };

    input.addEventListener('input', () => {
        const consulta = input.value.trim();
        clearTimeout(temporizador);

        if (consulta.length < MIN_CHARS) {
            controlador?.abort();
            cerrarPanel();

            return;
        }

        temporizador = setTimeout(() => consultar(consulta), DEBOUNCE_MS);
    });

    input.addEventListener('focus', () => {
        if (input.value.trim().length >= MIN_CHARS && panel.childElementCount > 0) {
            abrirPanel();
        }
    });

    input.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            cerrarPanel();
        }
    });

    form.addEventListener('submit', cerrarPanel);

    document.addEventListener('click', (evento) => {
        if (!form.contains(evento.target)) {
            cerrarPanel();
        }
    });
};

const iniciar = () => {
    document.querySelectorAll('[data-busqueda]').forEach(iniciarFormulario);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar, { once: true });
} else {
    iniciar();
}
