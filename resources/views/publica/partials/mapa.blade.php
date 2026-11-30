{{--
    Mapa de ubicación con Leaflet + OpenStreetMap.
    Parámetros:
      - $variante: 'footer' (compacto) | 'contacto' (más grande y con más detalle)
      - $contacto: ajuste "contacto" del sitio (dirección y enlace de mapa)

    La dirección se muestra ENCIMA del mapa. El enlace de Google Maps guardado
    en el panel puede aportar coordenadas exactas; si no, se usa el centro
    referencial de config('carwash.mapa').
--}}
@php
    $variante = $variante ?? 'footer';
    $esContacto = $variante === 'contacto';
    $contacto = $contacto ?? [];
    $direccion = trim((string) ($contacto['direccion'] ?? ''));
    $mapaUrl = trim((string) ($contacto['mapa'] ?? ''));

    $lat = (float) config('carwash.mapa.lat');
    $lng = (float) config('carwash.mapa.lng');

    // Google Maps suele exponer coordenadas como "@lat,lng,15z", "?q=lat,lng",
    // "?ll=lat,lng" o "!3d<lat>!4d<lng>". Si aparecen, centramos ahí el mapa.
    foreach ([
        '/@(-?\d{1,2}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/',
        '/[?&](?:q|ll|sll)=(-?\d{1,2}(?:\.\d+)?),(-?\d{1,3}(?:\.\d+)?)/',
        '/!3d(-?\d{1,2}(?:\.\d+)?)!4d(-?\d{1,3}(?:\.\d+)?)/',
    ] as $patron) {
        if (preg_match($patron, $mapaUrl, $coincidencias) === 1) {
            $lat = (float) $coincidencias[1];
            $lng = (float) $coincidencias[2];
            break;
        }
    }

    $lat = max(-90, min(90, $lat));
    $lng = max(-180, min(180, $lng));

    $zoomBase = (int) config('carwash.mapa.zoom');
    $zoom = $esContacto ? min(19, $zoomBase + 2) : $zoomBase;
    $alto = $esContacto ? 'h-[420px] sm:h-[480px]' : 'h-56 sm:h-64';

    $enlaceExterno = filter_var($mapaUrl, FILTER_VALIDATE_URL) !== false
        ? $mapaUrl
        : 'https://www.openstreetmap.org/?mlat='.$lat.'&mlon='.$lng.'#map='.$zoom.'/'.$lat.'/'.$lng;
@endphp

<div class="cw-mapa">
    @if ($esContacto)
        {{-- Espacio fijo para la dirección en texto, encima del mapa. --}}
        <div class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-brand-blue-700">Dirección</p>
            <p class="mt-1 text-base leading-relaxed {{ $direccion !== '' ? 'text-steel-700' : 'italic text-steel-500' }}">
                {{ $direccion !== '' ? $direccion : 'Próximamente publicaremos aquí nuestra ubicación exacta.' }}
            </p>
        </div>
    @else
        <div class="mb-3">
            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-steel-400">Ubícanos</p>
            @if ($direccion !== '')
                <p class="mt-1 text-sm leading-relaxed text-navy-100">{{ $direccion }}</p>
            @endif
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border bg-steel-100 {{ $esContacto ? 'border-steel-200' : 'border-navy-700' }}">
        <div
            class="{{ $alto }} w-full"
            data-mapa-leaflet
            data-lat="{{ $lat }}"
            data-lng="{{ $lng }}"
            data-zoom="{{ $zoom }}"
            data-titulo="{{ $direccion !== '' ? $direccion : config('carwash.nombre') }}"
            role="region"
            aria-label="Mapa de ubicación de {{ config('carwash.nombre') }}"
        ></div>
    </div>

    <p class="mt-3 text-xs {{ $esContacto ? 'text-steel-500' : 'text-steel-400' }}">
        <a href="{{ $enlaceExterno }}" target="_blank" rel="noopener" class="font-medium underline underline-offset-2 hover:text-brand-cyan-500">
            Abrir mapa en una pestaña nueva
        </a>
    </p>
</div>
