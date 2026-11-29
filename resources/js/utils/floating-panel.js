/**
 * Módulo: utils/floating-panel.js
 * Responsabilidad: mostrar paneles flotantes (autocompletados, listas de
 * resultados) anclados a un input, sin que los recorte un contenedor con
 * `overflow`.
 *
 * Motivo: en CSS, un ancestro con `overflow-x: auto` computa `overflow-y` como
 * `auto` (no puede quedarse en `visible`). Por eso un panel `absolute` dentro de
 * una tabla envuelta en `.overflow-x-auto` aparece cortado y obliga a hacer
 * scroll sobre la propia tabla. La solución es mover el panel a `<body>` y
 * posicionarlo con `position: fixed` usando las coordenadas del input.
 */

/** Separación mínima entre el panel y el ancla / los bordes del viewport. */
export const MARGEN_PANEL = 8;

/** Altura máxima del panel (equivale a `max-h-80` de Tailwind). */
export const ALTO_MAX_PANEL = 320;

/**
 * Ancho mínimo usable del panel. Evita que una medición transitoria del ancla
 * (layout aún sin asentar tras un refresco forzado) deje el listado reducido a
 * una franja de pocos píxeles.
 */
export const ANCHO_MINIMO_PANEL = 240;

/**
 * Calcula la geometría del panel flotante para un ancla dada.
 *
 * Función pura (no toca el DOM) para poder testearla en Node.
 *
 * @param {{top: number, bottom: number, left: number, width: number}} ancla
 * @param {{width: number, height: number}} viewport
 * @param {number} altoContenido - Altura natural del contenido del panel.
 * @param {number} [margen]
 * @returns {{top: number, left: number, width: number, maxHeight: number, placement: 'arriba'|'abajo'}}
 */
export function calcularPosicion(ancla, viewport, altoContenido, margen = MARGEN_PANEL) {
    const altoDeseado = Math.max(0, Math.min(Number(altoContenido) || 0, ALTO_MAX_PANEL));
    const anchoDisponible = Math.max(0, viewport.width - margen * 2);
    const ancho = Math.max(0, Math.min(Number(ancla.width) || 0, anchoDisponible));

    const espacioAbajo = Math.max(0, viewport.height - ancla.bottom - margen);
    const espacioArriba = Math.max(0, ancla.top - margen);

    // Si abajo no cabe el contenido y arriba hay más espacio, se abre hacia arriba.
    const abreArriba = espacioAbajo < altoDeseado && espacioArriba > espacioAbajo;
    const espacioDisponible = abreArriba ? espacioArriba : espacioAbajo;
    const maxHeight = Math.max(0, Math.min(altoDeseado, espacioDisponible));

    const left = Math.min(
        Math.max(ancla.left, margen),
        Math.max(margen, viewport.width - ancho - margen)
    );

    const top = abreArriba
        ? Math.max(margen, ancla.top - maxHeight - margen)
        : Math.min(ancla.bottom + margen, Math.max(margen, viewport.height - maxHeight - margen));

    return {
        top,
        left,
        width: ancho,
        maxHeight,
        placement: abreArriba ? 'arriba' : 'abajo',
    };
}

/**
 * Controla un panel flotante anclado a un input.
 *
 * El panel se monta en `<body>` la primera vez que se abre y se posiciona con
 * `position: fixed`, de modo que ningún ancestro con scroll lo recorta. Se
 * recalcula al hacer scroll de la página, al redimensionar, al cambiar el
 * tamaño del ancla y cuando el layout inicial termina de asentarse. El scroll
 * interno del propio listado no lo reposiciona.
 *
 * @param {{panel: HTMLElement, ancla: HTMLElement, anchoMinimo?: number}} config
 */
export function crearPanelFlotante({ panel, ancla, anchoMinimo = ANCHO_MINIMO_PANEL }) {
    let abierto = false;
    let revisionTimers = [];

    function medirAncla() {
        return ancla.getBoundingClientRect();
    }

    function posicionar() {
        if (!abierto || !panel) return;

        const rect = medirAncla();
        const viewport = { width: window.innerWidth, height: window.innerHeight };

        // Medir con el ancho ya aplicado para que el texto envuelva igual que
        // cuando el panel está visible.
        const anchoDisponible = Math.max(0, viewport.width - MARGEN_PANEL * 2);
        const anchoAncla = Math.max(0, Math.min(rect.width, anchoDisponible));
        // Si el ancla mide poquísimo (medición antes del primer reflujo), se usa
        // un ancho usable en lugar de mostrar una franja; cuando el layout
        // asienta se vuelve a medir y el panel adopta el ancho real.
        const ancho = anchoAncla < anchoMinimo / 2
            ? Math.min(anchoMinimo, anchoDisponible)
            : anchoAncla;

        // No tocar `maxHeight` aquí: cuando el navegador recalcula el rango de
        // scroll, cambiar la altura del contenedor reajusta `scrollTop` a 0 y
        // el listado parece que "no deja scrollear". `scrollHeight` ya devuelve
        // el alto total del contenido aunque `max-height` lo recorte.
        panel.style.width = `${ancho}px`;
        const alto = Math.min(panel.scrollHeight || ALTO_MAX_PANEL, ALTO_MAX_PANEL);

        // `getBoundingClientRect` devuelve un DOMRect con getters en el
        // prototipo: hay que construir un objeto plano para ajustar el ancho.
        const posicion = calcularPosicion(
            { top: rect.top, bottom: rect.bottom, left: rect.left, width: ancho },
            viewport,
            alto
        );

        panel.style.position = 'fixed';
        panel.style.zIndex = '80';
        panel.style.top = `${posicion.top}px`;
        panel.style.left = `${posicion.left}px`;
        panel.style.width = `${posicion.width}px`;
        panel.style.maxHeight = `${posicion.maxHeight}px`;
        panel.dataset.placement = posicion.placement;
    }

    function actualizar() {
        if (!abierto) return;

        // Medición directa: en ventanas minimizadas o pestañas en segundo plano
        // `requestAnimationFrame` puede quedar pausado y el panel se quedaría
        // con la geometría vieja (el glitch del primer render).
        posicionar();
    }

    // El scroll del propio listado no debe reposicionar el panel (hacerlo
    // interrumpe el scroll del usuario).
    function alDesplazar(evento) {
        if (evento?.target instanceof Node && panel.contains(evento.target)) return;
        actualizar();
    }

    // El primer `posicionar` puede ocurrir antes de que el layout termine de
    // estabilizarse (fuentes, menú lateral, primer pintado tras un refresco
    // forzado). Por eso se vuelve a medir ante cualquier cambio de tamaño del
    // ancla, al cargar las fuentes y cuando la pestaña vuelve a ser visible.
    window.addEventListener('resize', actualizar);
    window.addEventListener('scroll', alDesplazar, true);
    document.addEventListener('visibilitychange', actualizar);

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(actualizar).observe(ancla);
    }

    if (document.fonts?.ready) {
        document.fonts.ready.then(actualizar).catch(() => {});
    }

    // Revisiones de cortesía mientras el layout inicial termina de asentarse.
    function programarRevisiones() {
        cancelarRevisiones();
        revisionTimers = [120, 400, 900, 1500].map((ms) =>
            setTimeout(() => {
                if (abierto) posicionar();
            }, ms)
        );
    }

    function cancelarRevisiones() {
        revisionTimers.forEach(clearTimeout);
        revisionTimers = [];
    }

    function abrir() {
        if (!panel) return;
        if (panel.parentElement !== document.body) {
            document.body.appendChild(panel);
        }
        abierto = true;
        panel.classList.remove('hidden');
        posicionar();
        programarRevisiones();
    }

    function cerrar() {
        if (!abierto) return;
        abierto = false;
        cancelarRevisiones();
        panel.classList.add('hidden');
    }

    return { abrir, cerrar, actualizar };
}
