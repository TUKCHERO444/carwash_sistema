/**
 * Tema compartido de las alertas SweetAlert2.
 *
 * SweetAlert2 monta el modal fuera del árbol de la vista, así que no hereda las
 * variables de Tailwind ni la clase `dark` del documento: hay que pasarle los
 * colores explícitamente para que respete el modo oscuro.
 *
 * @returns {{background: string, color: string}} Estilos base del modal.
 */
export function estilosAlerta() {
    const oscuro = typeof document !== 'undefined'
        && document.documentElement.classList.contains('dark');

    return {
        background: oscuro ? '#0f172a' : '#ffffff',
        color: oscuro ? '#e2e8f0' : '#1f2937',
    };
}
