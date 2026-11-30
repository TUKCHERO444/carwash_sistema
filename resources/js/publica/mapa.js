/**
 * Mapas de ubicación del sitio público (Leaflet + OpenStreetMap).
 *
 * Inicializa todos los contenedores `[data-mapa-leaflet]` de la página:
 * el compacto del pie y el ampliado de la sección de contacto. La carga
 * de tiles se difiere hasta que el mapa entra en el viewport y el zoom
 * con rueda se activa solo al interactuar, para no secuestrar el scroll.
 *
 * Configuración por contenedor:
 *   data-lat     Latitud del centro
 *   data-lng     Longitud del centro
 *   data-zoom    Zoom inicial
 *   data-titulo  Texto del popup del marcador (la dirección)
 */
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const LAT_POR_DEFECTO = -6.771374;
const LNG_POR_DEFECTO = -79.840881;
const ZOOM_POR_DEFECTO = 15;
const TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUCION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';

const ICONO = L.divIcon({
    className: 'cw-mapa__pin',
    html: '<svg xmlns="http://www.w3.org/2000/svg" width="34" height="44" viewBox="0 0 34 44" aria-hidden="true">'
        + '<path fill="#19A9E5" stroke="#0B2638" stroke-width="2" d="M17 1C8.7 1 2 7.6 2 15.8 2 27 17 42 17 42s15-15 15-26.2C32 7.6 25.3 1 17 1z"/>'
        + '<circle cx="17" cy="15.5" r="5.5" fill="#fff"/></svg>',
    iconSize: [34, 44],
    iconAnchor: [17, 42],
    popupAnchor: [0, -38],
});

function aNumero(valor, defecto) {
    const numero = Number.parseFloat(valor);

    return Number.isFinite(numero) ? numero : defecto;
}

function escapar(texto) {
    return String(texto).replace(/[&<>"']/g, (caracter) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    }[caracter]));
}

function crearMapa(contenedor) {
    if (contenedor.dataset.mapaListo === '1') {
        return;
    }

    const lat = aNumero(contenedor.dataset.lat, LAT_POR_DEFECTO);
    const lng = aNumero(contenedor.dataset.lng, LNG_POR_DEFECTO);
    const zoom = Math.round(aNumero(contenedor.dataset.zoom, ZOOM_POR_DEFECTO));
    const titulo = (contenedor.dataset.titulo || '').trim();

    const mapa = L.map(contenedor, {
        center: [lat, lng],
        zoom,
        scrollWheelZoom: false,
        zoomControl: true,
    });

    L.tileLayer(TILE_URL, {
        maxZoom: 19,
        attribution: ATRIBUCION,
    }).addTo(mapa);

    const marcador = L.marker([lat, lng], {
        icon: ICONO,
        title: titulo,
        keyboard: true,
    }).addTo(mapa);

    if (titulo !== '') {
        marcador.bindPopup(`<span class="cw-mapa__popup">${escapar(titulo)}</span>`);
    }

    // El scroll con rueda se habilita solo cuando el visitante ya está
    // interactuando con el mapa; así la página se sigue desplazando normal.
    mapa.on('click focus', () => mapa.scrollWheelZoom.enable());
    mapa.on('mouseout blur', () => mapa.scrollWheelZoom.disable());

    if (typeof ResizeObserver !== 'undefined') {
        const observador = new ResizeObserver(() => mapa.invalidateSize());
        observador.observe(contenedor);
    }

    contenedor.dataset.mapaListo = '1';
}

function inicializar() {
    const mapas = document.querySelectorAll('[data-mapa-leaflet]');

    if (mapas.length === 0) {
        return;
    }

    // Sin IntersectionObserver (navegadores antiguos): inicializa de una vez.
    if (typeof IntersectionObserver === 'undefined') {
        mapas.forEach(crearMapa);

        return;
    }

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) {
                return;
            }

            observador.unobserve(entrada.target);
            crearMapa(entrada.target);
        });
    }, { rootMargin: '200px' });

    mapas.forEach((mapa) => observador.observe(mapa));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', inicializar, { once: true });
} else {
    inicializar();
}
