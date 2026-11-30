@php
    $identidad = $sitio->ajuste('identidad');
    $contacto = $sitio->ajuste('contacto');
    $pie = $sitio->ajuste('pie');
    $columnasPie = $sitio->columnasPie();
    $logo = $identidad['logo'] ?? \App\Services\Sitio\SitioDefaults::LOGO_URL;
@endphp
<footer class="bg-navy-900 text-white-cold" role="contentinfo">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 pt-14 pb-8">

        {{-- Bloques del pie --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-10" data-cw-group>

            {{-- Marca --}}
            <div data-cw-anim="fade">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center overflow-hidden rounded-xl bg-white p-1.5">
                        <img src="{{ $logo }}" alt="{{ $identidad['nombre'] ?? 'Carwash El Chinito' }}" class="h-full w-auto object-contain">
                    </span>
                    <span class="text-lg font-bold tracking-wide">{{ $identidad['nombre'] ?? config('carwash.nombre') }}</span>
                </div>
                <p class="mt-4 text-sm leading-relaxed text-navy-100">
                    {{ $pie['frase'] ?? '' }}
                </p>
                <p class="mt-4 text-sm">
                    <span class="text-steel-400">Escríbenos:</span>
                    @if (filled($contacto['telefono'] ?? null))
                        <a href="tel:{{ preg_replace('/\s+/', '', $contacto['telefono']) }}" class="text-white-cold hover:text-brand-cyan-400 transition-colors font-medium">
                            {{ $contacto['telefono'] }}
                        </a>
                    @endif
                    @if (filled($contacto['email'] ?? null))
                        <span class="block mt-1">
                            <a href="mailto:{{ $contacto['email'] }}" class="text-navy-100 hover:text-brand-cyan-400 transition-colors text-sm">
                                {{ $contacto['email'] }}
                            </a>
                        </span>
                    @endif
                </p>
            </div>

            {{-- Columnas de enlaces: editables + legal fija del sistema. --}}
            @foreach ($columnasPie as $columna)
                <div data-cw-anim="fade">
                    <h3 class="text-sm font-semibold uppercase tracking-widest text-white-cold">{{ $columna['titulo'] ?? '' }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @foreach (($columna['enlaces'] ?? []) as $enlace)
                            <li>
                                <a href="{{ $sitio->urlEnlace($enlace) }}" class="text-navy-100 hover:text-brand-cyan-400 transition-colors">
                                    {{ $enlace['etiqueta'] ?? '' }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        {{-- Mapa de ubicación (referencial hasta cargar la ubicación exacta). --}}
        <div class="mt-12" data-cw-anim="fade">
            @include('publica.partials.mapa', ['variante' => 'footer', 'contacto' => $contacto])
        </div>

        {{-- Línea inferior --}}
        <div class="mt-12 pt-6 border-t border-navy-700 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-steel-400">
            <p>&copy; {{ now()->format('Y') }} {{ $identidad['nombre'] ?? config('carwash.nombre') }}. Todos los derechos reservados.</p>

            {{-- Redes sociales --}}
            <ul class="flex items-center gap-4">
                @foreach (($identidad['redes'] ?? []) as $nombre => $url)
                    <li>
                        <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Síguenos en {{ ucfirst($nombre) }}"
                           class="flex h-9 w-9 items-center justify-center rounded-lg border border-navy-700 text-navy-100 hover:text-brand-cyan-400 hover:border-brand-cyan-500 transition-colors">
                            @if ($nombre === 'facebook')
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987H7.898v-2.891h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.891h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/></svg>
                            @elseif ($nombre === 'instagram')
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zm0 10.162a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                            @elseif ($nombre === 'youtube')
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            @elseif ($nombre === 'tiktok')
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12.53.02C13.84 0 15.14.01 16.44 0c.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.78.19-.4.29-.85.29-1.3 0-3.83.01-7.66.02-11.49z"/></svg>
                            @else
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 15.5v-3.5H7.5L8.5 12H11V9.5c0-1.5.5-3 3-3H16v3h-1.5c-.5 0-1 .5-1 1V12H16l-.5 2.5H13.5V17.5H11z"/></svg>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
