@php
    $fondo = $datos['fondo_url'] ?? '';
    $tipoFondo = $datos['fondo_tipo'] ?? 'video';
    $poster = $datos['fondo_poster'] ?? '';
    $boton1 = $sitio->urlEnlace($datos['boton_1'] ?? null);
    $boton2 = $sitio->urlEnlace($datos['boton_2'] ?? null);
@endphp

<section class="relative overflow-hidden bg-navy-900" data-bg-video-section>
    @if ($fondo && $tipoFondo === 'video')
        <video data-bg-video
               muted
               loop
               playsinline
               preload="metadata"
               @if ($poster) poster="{{ $poster }}" @endif
               aria-hidden="true"
               class="absolute inset-0 h-full w-full object-cover">
            <source src="{{ $fondo }}" type="video/mp4">
        </video>
    @elseif ($fondo)
        <img src="{{ $fondo }}" alt="" aria-hidden="true"
             class="absolute inset-0 h-full w-full object-cover">
    @endif

    {{-- Capas de marca: contraste del texto y tono navy sobre el video. --}}
    <div aria-hidden="true" class="absolute inset-0 bg-navy-950/60"></div>
    <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/80 via-navy-950/25 to-transparent"></div>
    <div aria-hidden="true" class="absolute inset-0"
         style="background:
             radial-gradient(60rem 30rem at 85% 10%, rgba(25, 169, 229, 0.16), transparent 60%),
             radial-gradient(40rem 24rem at 10% 90%, rgba(7, 91, 138, 0.35), transparent 60%);">
    </div>

    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 py-24 sm:py-32 text-center" data-cw-group>
        @if (filled($datos['distintivo'] ?? null))
            <p class="inline-flex items-center gap-2 rounded-full border border-brand-cyan-500/40 bg-navy-800/60 px-4 py-1.5 text-xs sm:text-sm font-semibold uppercase tracking-widest text-cyan-400" data-cw-anim="up">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
                {{ $datos['distintivo'] }}
            </p>
        @endif

        <h1 class="mt-6 text-4xl sm:text-5xl lg:text-6xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
            {{ $datos['titulo'] ?? '' }}@if (filled($datos['titulo_resaltado'] ?? null))<br class="hidden sm:block">
            <span class="text-cyan-400">{{ $datos['titulo_resaltado'] }}</span>@endif
        </h1>

        @if (filled($datos['subtitulo'] ?? null))
            <p class="mx-auto mt-6 max-w-2xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                {{ $datos['subtitulo'] }}
            </p>
        @endif

        @if (filled($datos['boton_1_texto'] ?? null) || filled($datos['boton_2_texto'] ?? null))
            <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3" data-cw-anim="up">
                @if (filled($datos['boton_1_texto'] ?? null) && $boton1 !== '#')
                    <a href="{{ $boton1 }}" @if (str_starts_with($boton1, 'http')) target="_blank" rel="noopener" @endif
                       class="cw-btn-primary w-full sm:w-auto text-center">
                        {{ $datos['boton_1_texto'] }}
                    </a>
                @endif
                @if (filled($datos['boton_2_texto'] ?? null) && $boton2 !== '#')
                    <a href="{{ $boton2 }}" class="cw-btn-secondary w-full sm:w-auto text-center">
                        {{ $datos['boton_2_texto'] }}
                    </a>
                @endif
            </div>
        @endif
    </div>
</section>

@vite('resources/js/publica/videos-fondo.js')
