/**
 * Editor del sitio: estado en memoria + autoguardado del borrador.
 *
 * - Cada control declara su ruta dentro del documento con `data-campo`
 *   (ej. `bloques.hero.datos.titulo`).
 * - Los cambios se guardan con debounce y la vista previa se recarga
 *   después de guardar.
 * - El arrastre y los botones mantienen el orden de `documento.orden`.
 */
const root = document.querySelector('[data-sitio-editor]');

if (root) {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const saveUrl = root.dataset.saveUrl;
    const uploadUrl = root.dataset.uploadUrl;
    const previewFrame = root.querySelector('[data-preview-frame]');
    const previewSrc = root.dataset.previewSrc;
    const inspector = root.querySelector('[data-inspector]');
    const listaBloques = root.querySelector('[data-bloques-lista]');

    let documento = window.sitioDocumento ?? {};
    let actualizadoEn = root.dataset.updatedAt ?? '';
    let guardando = false;
    let pendiente = false;
    let cambios = false;
    let temporizadorGuardado = null;
    let temporizadorPreview = null;
    let claveArrastrada = null;

    const estadoChip = root.querySelector('[data-estado-chip]');
    const estadoTexto = root.querySelector('[data-estado-texto]');
    const estadoGuardado = root.querySelector('[data-save-status]');

    // ── Utilidades de rutas ────────────────────────────────────────────────
    function setPath(objeto, ruta, valor) {
        const partes = ruta.split('.');
        let actual = objeto;

        for (let i = 0; i < partes.length - 1; i += 1) {
            const parte = partes[i];
            if (actual[parte] === undefined || actual[parte] === null || typeof actual[parte] !== 'object') {
                actual[parte] = /^\d+$/.test(partes[i + 1]) ? [] : {};
            }
            actual = actual[parte];
        }

        actual[partes[partes.length - 1]] = valor;
    }

    function getPath(objeto, ruta) {
        return ruta.split('.').reduce((valor, parte) => (valor == null ? undefined : valor[parte]), objeto);
    }

    function escaparRegex(texto) {
        return texto.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    // ── Estado ────────────────────────────────────────────────────────────
    function marcarCambios() {
        cambios = true;
        if (estadoTexto) estadoTexto.textContent = 'Cambios sin publicar';
        if (estadoChip) {
            estadoChip.className = 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200';
        }
        if (estadoGuardado) estadoGuardado.textContent = 'Guardando…';
    }

    function programarGuardado() {
        clearTimeout(temporizadorGuardado);
        temporizadorGuardado = setTimeout(() => guardar(), 900);
    }

    function programarPreview() {
        clearTimeout(temporizadorPreview);
        temporizadorPreview = setTimeout(recargarPreview, 700);
    }

    function recargarPreview() {
        if (!previewFrame || !previewSrc) return;

        try {
            // Recarga real del iframe: cambiar solo el hash no vuelve a pedir
            // el documento y dejaría la vista previa desactualizada.
            previewFrame.contentWindow.location.reload();
        } catch (error) {
            previewFrame.src = previewSrc;
        }
    }

    // ── Guardado ──────────────────────────────────────────────────────────
    async function guardar() {
        if (guardando) {
            pendiente = true;
            return false;
        }

        guardando = true;
        if (estadoGuardado) estadoGuardado.textContent = 'Guardando…';

        try {
            const respuesta = await fetch(saveUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ documento, updated_at: actualizadoEn || null }),
            });

            if (respuesta.status === 409) {
                const datos = await respuesta.json();
                if (estadoGuardado) estadoGuardado.textContent = datos.mensaje ?? 'Conflicto de edición';
                alert(datos.mensaje ?? 'Alguien más guardó cambios. Recarga la página.');
                return false;
            }

            if (!respuesta.ok) {
                throw new Error('Error al guardar');
            }

            const datos = await respuesta.json();
            actualizadoEn = datos.updated_at ?? actualizadoEn;
            cambios = false;
            if (estadoGuardado) estadoGuardado.textContent = 'Guardado hace un momento';
            if (estadoTexto) estadoTexto.textContent = 'Cambios sin publicar';
            programarPreview();

            return true;
        } catch (error) {
            if (estadoGuardado) estadoGuardado.textContent = 'No se pudo guardar. Revisa tu conexión.';
            return false;
        } finally {
            guardando = false;
            if (pendiente) {
                pendiente = false;
                programarGuardado();
            }
        }
    }

    // ── Campos ────────────────────────────────────────────────────────────
    function manejarCampo(evento) {
        const campo = evento.target.closest('[data-campo]');
        if (!campo || !root.contains(campo)) return;

        const ruta = campo.dataset.campo;
        let valor;

        if (campo.hasAttribute('data-parrafos')) {
            valor = campo.value
                .split(/\n{2,}/)
                .map((parrafo) => parrafo.trim())
                .filter(Boolean);
        } else if (campo.type === 'checkbox') {
            valor = campo.checked;
        } else {
            valor = campo.value;
        }

        setPath(documento, ruta, valor);

        const contador = root.querySelector(`[data-contador="${ruta}"]`);
        if (contador) {
            const max = campo.getAttribute('maxlength') ?? '';
            contador.textContent = `${campo.value.length}/${max}`;
        }

        if (campo.matches('[data-media-url]')) {
            actualizarPreviewMedia(campo.closest('[data-media]'));
        }

        marcarCambios();
        programarGuardado();
    }

    // ── Selección de bloques ──────────────────────────────────────────────
    function seleccionarBloque(clave) {
        root.querySelectorAll('[data-panel-bloque]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.panelBloque !== clave);
        });

        root.querySelectorAll('[data-bloque-item]').forEach((item) => {
            item.classList.toggle('ring-2', item.dataset.clave === clave);
            item.classList.toggle('ring-brand-cyan-500/60', item.dataset.clave === clave);
        });

        if (inspector) inspector.scrollTop = 0;
    }

    function reordenarDom() {
        if (!listaBloques) return;
        (documento.orden ?? []).forEach((clave) => {
            const item = listaBloques.querySelector(`[data-bloque-item][data-clave="${clave}"]`);
            if (item) listaBloques.appendChild(item);
        });
    }

    function moverBloque(clave, direccion) {
        const orden = documento.orden ?? [];
        const indice = orden.indexOf(clave);
        const destino = indice + direccion;

        if (indice < 0 || destino < 0 || destino >= orden.length) return;

        [orden[indice], orden[destino]] = [orden[destino], orden[indice]];
        reordenarDom();
        marcarCambios();
        programarGuardado();
        programarPreview();
    }

    function alternarVisible(clave) {
        const bloque = documento.bloques?.[clave];
        if (!bloque) return;

        bloque.visible = bloque.visible === false;
        const item = listaBloques?.querySelector(`[data-bloque-item][data-clave="${clave}"]`);
        const boton = item?.querySelector('[data-bloque-visible]');

        if (item) {
            item.dataset.visible = bloque.visible ? '1' : '0';
            item.classList.toggle('opacity-50', !bloque.visible);
        }
        if (boton) {
            boton.setAttribute('aria-pressed', bloque.visible ? 'true' : 'false');
            boton.classList.toggle('opacity-40', !bloque.visible);
        }

        marcarCambios();
        programarGuardado();
        programarPreview();
    }

    // ── Referencias (servicios/productos) ─────────────────────────────────
    function actualizarReferencia(contenedor) {
        const ruta = contenedor.dataset.ruta;
        const ids = [...contenedor.querySelectorAll('[data-ref-item]')].map((item) => Number(item.dataset.id));
        setPath(documento, ruta, ids);

        const vacio = contenedor.querySelector('[data-referencia-vacio]');
        if (vacio) vacio.classList.toggle('hidden', ids.length > 0);

        marcarCambios();
        programarGuardado();
    }

    function agregarReferencia(contenedor, boton) {
        const max = Number(contenedor.dataset.max ?? 10);
        const seleccion = contenedor.querySelector('[data-referencia-seleccion]');
        const id = String(boton.dataset.id);

        if (!seleccion || contenedor.querySelector(`[data-ref-item][data-id="${id}"]`)) return;
        if (seleccion.querySelectorAll('[data-ref-item]').length >= max) {
            alert(`Puedes elegir hasta ${max}.`);
            return;
        }

        const plantilla = contenedor.querySelector('[data-ref-template]');
        const item = plantilla.content.firstElementChild.cloneNode(true);
        item.dataset.id = id;
        item.querySelector('[data-ref-nombre]').textContent = boton.dataset.nombre ?? '';
        item.querySelector('[data-ref-detalle]').textContent = boton.dataset.detalle ?? '';

        const imagen = boton.dataset.imagen ?? '';
        const img = item.querySelector('[data-ref-img]');
        const envoltura = item.querySelector('[data-ref-img-wrap]');
        if (imagen) {
            img.src = imagen;
            img.alt = boton.dataset.nombre ?? '';
        } else {
            envoltura?.remove();
        }

        seleccion.appendChild(item);
        actualizarReferencia(contenedor);
    }

    function moverReferencia(contenedor, item, direccion) {
        if (direccion < 0 && item.previousElementSibling) {
            item.parentElement.insertBefore(item, item.previousElementSibling);
        } else if (direccion > 0 && item.nextElementSibling) {
            item.parentElement.insertBefore(item.nextElementSibling, item);
        }
        actualizarReferencia(contenedor);
    }

    // ── Listas (sellos, valores) ──────────────────────────────────────────
    function reindexarLista(contenedor) {
        const ruta = contenedor.dataset.ruta;
        const patron = new RegExp(`^${escaparRegex(ruta)}\\.\\d+\\.`);

        contenedor.querySelectorAll('[data-lista-item]').forEach((fila, indice) => {
            fila.querySelectorAll('[data-campo]').forEach((campo) => {
                campo.dataset.campo = campo.dataset.campo.replace(patron, `${ruta}.${indice}.`);
            });
        });
    }

    function sincronizarLista(contenedor) {
        const ruta = contenedor.dataset.ruta;
        const items = [...contenedor.querySelectorAll('[data-lista-item]')].map((fila) => {
            const objeto = {};
            fila.querySelectorAll('[data-campo]').forEach((campo) => {
                const subcampo = campo.dataset.campo.split('.').pop();
                objeto[subcampo] = campo.type === 'checkbox' ? campo.checked : campo.value;
            });
            return objeto;
        });

        setPath(documento, ruta, items);
        marcarCambios();
        programarGuardado();
    }

    function agregarLista(contenedor) {
        const max = Number(contenedor.dataset.max ?? 10);
        const items = contenedor.querySelector('[data-lista-items]');
        const plantilla = contenedor.querySelector('[data-lista-template]');
        if (!items || !plantilla) return;

        if (items.querySelectorAll('[data-lista-item]').length >= max) {
            alert(`Puedes agregar hasta ${max}.`);
            return;
        }

        const indice = items.querySelectorAll('[data-lista-item]').length;
        const html = plantilla.innerHTML.replaceAll('__INDEX__', String(indice));
        const contenedorTemporal = document.createElement('div');
        contenedorTemporal.innerHTML = html.trim();
        items.appendChild(contenedorTemporal.firstElementChild);
        sincronizarLista(contenedor);
    }

    // ── Medios ────────────────────────────────────────────────────────────
    function actualizarPreviewMedia(contenedor) {
        if (!contenedor) return;

        const entrada = contenedor.querySelector('[data-media-url]');
        const preview = contenedor.querySelector('[data-media-preview]');
        const img = contenedor.querySelector('[data-media-img]');
        const video = contenedor.querySelector('[data-media-video]');
        const url = entrada?.value?.trim() ?? '';

        if (!preview || !img || !video) return;

        if (!url) {
            preview.classList.add('hidden');
            return;
        }

        preview.classList.remove('hidden');
        const esVideo = /\.(mp4|webm|mov)(\?|$)/i.test(url);

        img.hidden = esVideo;
        video.hidden = !esVideo;

        if (esVideo) {
            video.src = url;
            img.removeAttribute('src');
        } else {
            img.src = url;
            video.removeAttribute('src');
        }
    }

    async function subirMedio(contenedor, archivo) {
        const error = contenedor.querySelector('[data-media-error]');
        const entrada = contenedor.querySelector('[data-media-url]');
        if (error) error.classList.add('hidden');

        const datos = new FormData();
        datos.append('archivo', archivo);

        try {
            const respuesta = await fetch(uploadUrl, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: datos,
            });

            if (!respuesta.ok) {
                const cuerpo = await respuesta.json().catch(() => ({}));
                throw new Error(cuerpo.message ?? 'No se pudo subir el archivo.');
            }

            const resultado = await respuesta.json();
            if (entrada) {
                entrada.value = resultado.url;
                setPath(documento, entrada.dataset.campo, resultado.url);
                actualizarPreviewMedia(contenedor);
                marcarCambios();
                programarGuardado();
            }
        } catch (e) {
            if (error) {
                error.textContent = e.message;
                error.classList.remove('hidden');
            }
        }
    }

    // ── Legal ─────────────────────────────────────────────────────────────
    function insertarVariable(boton) {
        const area = root.querySelector('[data-legal-contenido]');
        if (!area) return;

        const variable = boton.dataset.variable ?? '';
        const inicio = area.selectionStart ?? area.value.length;
        const fin = area.selectionEnd ?? area.value.length;
        area.value = area.value.slice(0, inicio) + variable + area.value.slice(fin);
        area.focus();
        area.selectionStart = area.selectionEnd = inicio + variable.length;
        setPath(documento, area.dataset.campo, area.value);
        marcarCambios();
        programarGuardado();
    }

    function aplicarFormato(tipo) {
        const area = root.querySelector('[data-legal-contenido]');
        if (!area) return;

        const formatos = {
            strong: ['<strong>', '</strong>'],
            em: ['<em>', '</em>'],
            h2: ['<h2>', '</h2>'],
            ul: ["<ul>\n  <li>", "</li>\n</ul>"],
            a: ['<a href="https://">', '</a>'],
        };

        const formato = formatos[tipo];
        if (!formato) return;

        const inicio = area.selectionStart ?? 0;
        const fin = area.selectionEnd ?? 0;
        const seleccion = area.value.slice(inicio, fin) || 'texto';

        area.value = area.value.slice(0, inicio) + formato[0] + seleccion + formato[1] + area.value.slice(fin);
        area.focus();
        area.selectionStart = area.selectionEnd = inicio + formato[0].length + seleccion.length;
        setPath(documento, area.dataset.campo, area.value);
        marcarCambios();
        programarGuardado();
    }

    async function cargarTextoBase(boton) {
        const area = root.querySelector('[data-legal-contenido]');
        if (!area) return;

        if (!confirm('Se reemplazará el contenido actual con el texto base del sistema. ¿Continuar?')) return;

        try {
            const respuesta = await fetch(boton.dataset.url, {
                headers: { Accept: 'application/json' },
            });

            if (!respuesta.ok) throw new Error('No se pudo cargar el texto.');

            const datos = await respuesta.json();
            area.value = datos.contenido ?? '';
            setPath(documento, area.dataset.campo, area.value);
            marcarCambios();
            programarGuardado();
            programarPreview();
        } catch (error) {
            alert(error.message);
        }
    }

    // ── Eventos ───────────────────────────────────────────────────────────
    root.addEventListener('input', manejarCampo);
    root.addEventListener('change', manejarCampo);

    root.addEventListener('click', (evento) => {
        const boton = evento.target.closest('button');
        if (!boton) return;

        if (boton.matches('[data-bloque-abrir]')) {
            seleccionarBloque(boton.closest('[data-bloque-item]').dataset.clave);
            return;
        }

        if (boton.matches('[data-bloque-visible]')) {
            alternarVisible(boton.closest('[data-bloque-item]').dataset.clave);
            return;
        }

        if (boton.matches('[data-bloque-arriba]')) {
            moverBloque(boton.closest('[data-bloque-item]').dataset.clave, -1);
            return;
        }

        if (boton.matches('[data-bloque-abajo]')) {
            moverBloque(boton.closest('[data-bloque-item]').dataset.clave, 1);
            return;
        }

        if (boton.matches('[data-ref-agregar]')) {
            agregarReferencia(boton.closest('[data-referencia]'), boton);
            return;
        }

        if (boton.matches('[data-ref-quitar]')) {
            const contenedor = boton.closest('[data-referencia]');
            boton.closest('[data-ref-item]').remove();
            actualizarReferencia(contenedor);
            return;
        }

        if (boton.matches('[data-ref-subir]')) {
            const contenedor = boton.closest('[data-referencia]');
            moverReferencia(contenedor, boton.closest('[data-ref-item]'), -1);
            return;
        }

        if (boton.matches('[data-ref-bajar]')) {
            const contenedor = boton.closest('[data-referencia]');
            moverReferencia(contenedor, boton.closest('[data-ref-item]'), 1);
            return;
        }

        if (boton.matches('[data-lista-agregar]')) {
            agregarLista(boton.closest('[data-lista]'));
            return;
        }

        if (boton.matches('[data-lista-quitar]')) {
            const contenedor = boton.closest('[data-lista]');
            boton.closest('[data-lista-item]').remove();
            reindexarLista(contenedor);
            sincronizarLista(contenedor);
            return;
        }

        if (boton.matches('[data-variable]')) {
            insertarVariable(boton);
            return;
        }

        if (boton.matches('[data-formato]')) {
            aplicarFormato(boton.dataset.formato);
            return;
        }

        if (boton.matches('[data-legal-cargar]')) {
            cargarTextoBase(boton);
            return;
        }

        if (boton.matches('[data-legal-restaurar]')) {
            const area = root.querySelector('[data-legal-contenido]');
            if (!area) return;
            if (!confirm('¿Quitar el contenido propio y volver al texto del sistema?')) return;
            area.value = '';
            setPath(documento, area.dataset.campo, '');
            marcarCambios();
            programarGuardado();
            return;
        }

        if (boton.matches('[data-dispositivo]')) {
            const movil = boton.dataset.dispositivo === 'movil';
            previewFrame?.classList.toggle('max-w-[390px]', movil);
            root.querySelectorAll('[data-dispositivo]').forEach((b) => {
                const activo = b === boton;
                b.classList.toggle('bg-gray-200', activo);
                b.classList.toggle('dark:bg-slate-700', activo);
                b.classList.toggle('text-primary', activo);
                b.classList.toggle('text-secondary', !activo);
            });
        }
    });

    // Subida de archivos.
    root.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-media-file]')) {
            const contenedor = evento.target.closest('[data-media]');
            const archivo = evento.target.files?.[0];
            if (contenedor && archivo) subirMedio(contenedor, archivo);
            evento.target.value = '';
        }
    });

    // Buscador del catálogo de referencias.
    root.addEventListener('input', (evento) => {
        if (!evento.target.matches('[data-ref-buscar]')) return;
        const contenedor = evento.target.closest('[data-referencia]');
        const termino = evento.target.value.toLowerCase().trim();
        contenedor.querySelectorAll('[data-ref-agregar]').forEach((item) => {
            const texto = `${item.dataset.nombre} ${item.dataset.detalle}`.toLowerCase();
            item.classList.toggle('hidden', termino !== '' && !texto.includes(termino));
        });
    });

    // Arrastre de bloques.
    if (listaBloques) {
        listaBloques.addEventListener('dragstart', (evento) => {
            const item = evento.target.closest('[data-bloque-item]');
            if (!item) return;
            claveArrastrada = item.dataset.clave;
            item.classList.add('opacity-60');
            evento.dataTransfer.effectAllowed = 'move';
        });

        listaBloques.addEventListener('dragend', () => {
            listaBloques.querySelectorAll('[data-bloque-item]').forEach((item) => item.classList.remove('opacity-60'));
            claveArrastrada = null;
        });

        listaBloques.addEventListener('dragover', (evento) => {
            if (!claveArrastrada) return;
            const item = evento.target.closest('[data-bloque-item]');
            if (!item) return;
            evento.preventDefault();
            const rect = item.getBoundingClientRect();
            const despues = evento.clientY > rect.top + rect.height / 2;
            const orden = documento.orden ?? [];
            const desde = orden.indexOf(claveArrastrada);
            const hasta = orden.indexOf(item.dataset.clave);
            if (desde < 0 || hasta < 0 || desde === hasta) return;
            orden.splice(desde, 1);
            orden.splice(despues ? hasta + (desde < hasta ? 0 : 1) : hasta, 0, claveArrastrada);
            reordenarDom();
        });

        listaBloques.addEventListener('drop', (evento) => {
            if (!claveArrastrada) return;
            evento.preventDefault();
            marcarCambios();
            programarGuardado();
            programarPreview();
        });
    }

    // Evita que un clic en la vista previa navegue fuera del borrador.
    previewFrame?.addEventListener('load', () => {
        try {
            previewFrame.contentDocument?.addEventListener('click', (evento) => {
                const enlace = evento.target.closest('a');
                if (enlace) evento.preventDefault();
            });
            previewFrame.contentDocument?.addEventListener('submit', (evento) => {
                evento.preventDefault();
            });
        } catch (error) {
            // Sin acceso al documento (no debería ocurrir: es mismo origen).
        }
    });

    // Inicialización.
    if (listaBloques) {
        const primero = listaBloques.querySelector('[data-bloque-item]');
        if (primero) seleccionarBloque(primero.dataset.clave);
    }

    root.querySelectorAll('[data-media]').forEach(actualizarPreviewMedia);

    // Guardar antes de publicar si hay cambios pendientes.
    document.querySelectorAll('form[action*="/publicar"]').forEach((form) => {
        form.addEventListener('submit', async (evento) => {
            if (!cambios) return;
            evento.preventDefault();
            const guardado = await guardar();
            if (guardado) form.submit();
        });
    });

    window.addEventListener('beforeunload', (evento) => {
        if (!cambios) return;
        evento.preventDefault();
        evento.returnValue = '';
    });
}
