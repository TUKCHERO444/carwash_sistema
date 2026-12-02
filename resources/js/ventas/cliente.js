// Feature: venta-cliente-dni
// Módulo: ventas/cliente.js
// Búsqueda por DNI, alta rápida y cliente genérico.

/**
 * Inicializa el bloque Cliente del formulario de venta.
 */
export function initClienteVenta() {
    const form = document.getElementById('form-venta');
    if (!form) return;

    const data = window.ventaCliente || {};
    const generico = data.generico || null;
    const urls = data.urls || {};

    const inputDni = document.getElementById('cliente-dni');
    const hidden = document.getElementById('cliente_id');
    const estado = document.getElementById('cliente-estado');
    const badge = document.getElementById('cliente-badge');
    const seleccionado = document.getElementById('cliente-seleccionado');
    const nombreSeleccionado = document.getElementById('cliente-seleccionado-nombre');
    const dniSeleccionado = document.getElementById('cliente-seleccionado-dni');
    const alta = document.getElementById('cliente-alta');
    const altaError = document.getElementById('cliente-alta-error');
    const btnBuscar = document.getElementById('btn-buscar-cliente');
    const btnGenerico = document.getElementById('btn-cliente-generico');
    const btnCambiar = document.getElementById('btn-cambiar-cliente');
    const btnGuardar = document.getElementById('btn-guardar-cliente');

    const campos = {
        nombre: document.getElementById('cliente-nombre'),
        apellidoPaterno: document.getElementById('cliente-apellido-paterno'),
        apellidoMaterno: document.getElementById('cliente-apellido-materno'),
        telefono: document.getElementById('cliente-telefono'),
    };

    if (!inputDni || !hidden) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content
        || form.querySelector('input[name="_token"]')?.value
        || '';

    const setEstado = (mensaje, tipo = '') => {
        if (!estado) return;
        estado.textContent = mensaje;
        estado.className = 'mt-2 text-xs ' + (
            tipo === 'error'
                ? 'text-red-600 dark:text-red-400'
                : tipo === 'warn'
                    ? 'text-amber-600 dark:text-amber-400'
                    : tipo === 'ok'
                        ? 'text-green-600 dark:text-green-400'
                        : 'text-secondary'
        );
    };

    const setAltaError = (mensaje = '') => {
        if (!altaError) return;
        altaError.textContent = mensaje;
        altaError.classList.toggle('hidden', mensaje === '');
    };

    const mostrarSeleccion = (cliente) => {
        hidden.value = cliente.id;
        if (nombreSeleccionado) {
            nombreSeleccionado.textContent = cliente.generico ? 'Cliente genérico' : cliente.nombre;
        }
        if (dniSeleccionado) {
            dniSeleccionado.textContent = cliente.generico
                ? 'DNI 00000001'
                : `DNI ${cliente.dni}`;
        }
        seleccionado?.classList.remove('hidden');
        badge?.classList.remove('hidden');
        alta?.classList.add('hidden');
        setAltaError('');
        inputDni.value = cliente.generico ? '' : (cliente.dni || '');
        setEstado('Cliente listo para la venta.', 'ok');
    };

    const limpiarSeleccion = (enfocar = true) => {
        hidden.value = '';
        seleccionado?.classList.add('hidden');
        badge?.classList.add('hidden');
        alta?.classList.add('hidden');
        setAltaError('');
        setEstado('', '');
        if (enfocar) inputDni.focus();
    };

    const mostrarAlta = (dni, sugerencia = {}) => {
        inputDni.value = dni;
        if (campos.nombre) campos.nombre.value = sugerencia.nombres || '';
        if (campos.apellidoPaterno) campos.apellidoPaterno.value = sugerencia.apellido_paterno || '';
        if (campos.apellidoMaterno) campos.apellidoMaterno.value = sugerencia.apellido_materno || '';
        if (campos.telefono) campos.telefono.value = sugerencia.telefono || '';
        alta?.classList.remove('hidden');
        seleccionado?.classList.add('hidden');
        badge?.classList.add('hidden');
        setAltaError('');
        campos.nombre?.focus();
    };

    const buscar = async () => {
        const dni = inputDni.value.trim();

        if (!/^\d{8}$/.test(dni)) {
            setEstado('Ingresa un DNI de 8 dígitos.', 'error');
            inputDni.focus();
            return;
        }

        setEstado('Buscando DNI…');

        try {
            const respuesta = await fetch(
                `${urls.buscar}?dni=${encodeURIComponent(dni)}`,
                { headers: { Accept: 'application/json' } },
            );

            if (!respuesta.ok) {
                throw new Error('consulta');
            }

            const json = await respuesta.json();
            const datos = json.data || {};

            if (datos.cliente_id) {
                mostrarSeleccion({
                    id: datos.cliente_id,
                    dni: datos.numero || datos.dni || dni,
                    nombre: datos.nombre_completo || datos.nombres || 'Cliente',
                    generico: false,
                });

                return;
            }

            mostrarAlta(dni, datos);
            setEstado('DNI no registrado. Completa los datos para crearlo.', 'warn');
        } catch (error) {
            mostrarAlta(dni);
            setEstado('No se pudo consultar la API. Registra el cliente manualmente.', 'warn');
        }
    };

    const guardar = async () => {
        const payload = {
            dni: inputDni.value.trim(),
            nombre: campos.nombre?.value.trim() || '',
            apellido_paterno: campos.apellidoPaterno?.value.trim() || '',
            apellido_materno: campos.apellidoMaterno?.value.trim() || '',
            telefono: campos.telefono?.value.trim() || '',
        };

        setAltaError('');
        btnGuardar?.setAttribute('disabled', 'disabled');

        try {
            const respuesta = await fetch(urls.crear, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });

            if (respuesta.status === 422) {
                const json = await respuesta.json();
                const errores = json.errors || {};
                const primero = Object.values(errores)[0];
                setAltaError(Array.isArray(primero) ? primero[0] : 'Revisa los datos del cliente.');
                return;
            }

            if (!respuesta.ok) {
                setAltaError('No se pudo registrar el cliente. Intenta nuevamente.');
                return;
            }

            const json = await respuesta.json();
            const cliente = json.cliente || {};

            mostrarSeleccion({
                id: cliente.id,
                dni: cliente.dni || payload.dni,
                nombre: cliente.nombre_completo || payload.nombre,
                generico: Boolean(cliente.generico),
            });
        } catch (error) {
            setAltaError('No se pudo registrar el cliente. Revisa tu conexión.');
        } finally {
            btnGuardar?.removeAttribute('disabled');
        }
    };

    btnBuscar?.addEventListener('click', buscar);
    inputDni.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            buscar();
        }
    });

    btnGenerico?.addEventListener('click', () => {
        if (!generico) {
            setEstado('El cliente genérico no está disponible. Contacta al administrador.', 'error');
            return;
        }

        mostrarSeleccion({
            id: generico.id,
            dni: generico.dni,
            nombre: generico.nombre,
            generico: true,
        });
    });

    btnCambiar?.addEventListener('click', () => limpiarSeleccion());
    btnGuardar?.addEventListener('click', guardar);

    if (data.seleccionado) {
        mostrarSeleccion(data.seleccionado);
    }

    form.addEventListener('submit', (event) => {
        if (hidden.value) return;

        event.preventDefault();
        setEstado('Selecciona un cliente por DNI o usa el cliente genérico.', 'error');
        inputDni.focus();
        inputDni.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
}
