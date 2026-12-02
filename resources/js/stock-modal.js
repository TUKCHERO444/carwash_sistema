/**
 * stock-modal.js
 * Módulo JavaScript para el modal de actualización de stock de productos.
 * Requisitos: 1.2, 1.3, 1.4, 2.1, 2.2, 2.3, 2.4, 3.1, 3.2, 3.3, 4.1, 4.2, 4.3, 4.4
 */

/**
 * Cierra el modal de stock usando el gestor global de modales (focus, Escape, backdrop).
 */
function closeStockModal() {
    closeModal('stock-modal');
}

/**
 * Muestra un mensaje de error dentro del modal.
 * @param {string} message
 */
function showModalError(message) {
    const errorEl = document.getElementById('stock-modal-error');
    if (errorEl) {
        errorEl.textContent = message;
        errorEl.classList.remove('hidden');
    }
}

/**
 * Oculta el mensaje de error dentro del modal.
 */
function hideModalError() {
    const errorEl = document.getElementById('stock-modal-error');
    if (errorEl) {
        errorEl.classList.add('hidden');
        errorEl.textContent = '';
    }
}

/**
 * Muestra un mensaje flash de éxito en la página, consistente con los
 * flash messages de Blade (fondo verde, borde verde).
 * @param {string} message
 */
function showFlashSuccess(message) {
    // Eliminar cualquier flash previo generado por JS
    const existing = document.getElementById('js-flash-success');
    if (existing) {
        existing.remove();
    }

    const flash = document.createElement('div');
    flash.id = 'js-flash-success';
    flash.setAttribute('role', 'alert');
    flash.className = 'mb-4 px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm';
    flash.textContent = message;

    // Insertar dentro del área de contenido; nunca como hijo directo del body
    // flex, porque eso lo renderiza al costado del sidebar.
    const container = document.getElementById('flash-container') ?? document.querySelector('main');
    if (container) {
        container.insertBefore(flash, container.firstChild);
    } else {
        document.body.insertBefore(flash, document.body.firstChild);
    }

    flash.scrollIntoView({ block: 'nearest' });

    // Auto-eliminar tras 5 segundos
    setTimeout(() => flash.remove(), 5000);
}

/**
 * Inicializa el modal de actualización de stock.
 * Registra todos los event listeners necesarios.
 * Requisitos: 1.2, 1.3, 1.4, 4.4
 */
export function initStockModal() {
    const modal = document.getElementById('stock-modal');
    if (!modal) return;

    // ── Task 6.1: Apertura del modal ──────────────────────────────────────────
    // Escuchar clics en cualquier botón [data-stock-btn] (delegación en document
    // para soportar paginación dinámica si se añade en el futuro)
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-stock-btn]');
        if (!btn) return;

        // Poblar campos del modal con los data-attributes del botón
        const nombre    = btn.dataset.productoNombre ?? '';
        const stock     = btn.dataset.productoStock  ?? '0';
        const productoId = btn.dataset.productoId    ?? '';
        const url       = btn.dataset.updateUrl      ?? '';

        document.getElementById('stock-modal-nombre').textContent       = nombre;
        document.getElementById('stock-modal-stock-actual').textContent = stock;
        document.getElementById('stock-modal-producto-id').value        = productoId;
        document.getElementById('stock-modal-url').value                = url;

        // Limpiar campo de cantidad y ocultar error
        const cantidadField = document.getElementById('stock-modal-cantidad');
        cantidadField.value = '';
        hideModalError();

        // Mostrar el modal y enfocar el campo de cantidad
        openModal('stock-modal');
        cantidadField.focus();
    });

    // ── Task 6.2: Cierre del modal ────────────────────────────────────────────
    // El cierre (botón Cancelar, backdrop y Escape) lo gestiona modal.js
    // a través de data-modal-close, data-modal-overlay y el focus trap global.

    // ── Task 6.3: Envío del formulario con fetch PATCH ────────────────────────
    const submitBtn = document.getElementById('stock-modal-submit');

    submitBtn.addEventListener('click', async () => {
        const url       = document.getElementById('stock-modal-url').value;
        const cantidad  = document.getElementById('stock-modal-cantidad').value;
        const productoId = document.getElementById('stock-modal-producto-id').value;

        // Obtener el token CSRF del meta tag
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        // Deshabilitar el botón para evitar doble submit
        submitBtn.disabled = true;

        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ cantidad_adicional: Number(cantidad) }),
            });

            const data = await response.json();

            // ── Task 6.4: Respuesta exitosa ───────────────────────────────────
            if (response.ok && data.success) {
                // Cerrar el modal
                closeStockModal();

                // Actualizar todas las representaciones del stock: la fila de la
                // tabla y la tarjeta del listado móvil comparten los mismos hooks.
                const stockCells = document.querySelectorAll(`[data-stock-value="${productoId}"]`);

                stockCells.forEach((stockCell) => {
                    const display = stockCell.querySelector('[data-stock-display]');

                    if (display) {
                        display.textContent = data.nuevo_stock;
                    }

                    // Recalcular el estado del stock: agotado (0) manda sobre la
                    // alerta del 75 % del inventario del ciclo vigente.
                    const nuevoInventario = Number(data.nuevo_inventario ?? 0);
                    const nuevoStock      = Number(data.nuevo_stock);
                    const consumido       = nuevoInventario - nuevoStock;
                    const sinStock        = nuevoStock <= 0;
                    const enAlerta        = !sinStock && nuevoInventario > 0 && consumido >= Math.ceil(nuevoInventario * 0.75);
                    const enRiesgo        = sinStock || enAlerta;

                    if (display) {
                        display.classList.toggle('text-red-700', enRiesgo);
                        display.classList.toggle('dark:text-red-400', enRiesgo);
                        display.classList.toggle('font-medium', enRiesgo);
                        display.classList.toggle('text-gray-700', !enRiesgo);
                        display.classList.toggle('dark:text-text-secondary-dark', !enRiesgo);
                    }

                    // Reemplazar el badge por el estado actual: sin stock > stock bajo > ninguno.
                    stockCell.querySelector('[data-stock-badge]')?.remove();

                    if (sinStock || enAlerta) {
                        const newBadge = document.createElement('span');
                        newBadge.setAttribute('data-stock-badge', '');
                        newBadge.className = sinStock
                            ? 'ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-600 dark:bg-red-900/60 text-white dark:text-red-300'
                            : 'ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400';
                        newBadge.textContent = sinStock ? 'Sin stock' : 'Stock bajo';
                        stockCell.appendChild(newBadge);
                    }
                });

                // Mostrar flash de confirmación
                showFlashSuccess('Stock actualizado correctamente.');

                // Re-habilitar el botón (modal cerrado, pero por si se reabre)
                submitBtn.disabled = false;
                return;
            }

            // ── Task 6.5: Manejo de errores HTTP ─────────────────────────────

            if (response.status === 422) {
                // Mostrar el primer mensaje de error de cantidad_adicional
                const firstError =
                    data?.errors?.cantidad_adicional?.[0] ??
                    data?.message ??
                    'Error de validación.';
                showModalError(firstError);
            } else {
                // Otros errores 4xx / 5xx
                showModalError('Error al actualizar el stock. Intente nuevamente.');
            }

        } catch (_networkError) {
            // ── Task 6.5: Error de red ────────────────────────────────────────
            showModalError('Error de conexión. Intente nuevamente.');
        }

        // Re-habilitar el botón tras cualquier error
        submitBtn.disabled = false;
    });
}

// Auto-inicialización al cargar el DOM
document.addEventListener('DOMContentLoaded', () => initStockModal());
