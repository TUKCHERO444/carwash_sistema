@php
    $videoId = $sitio->youtubeId($datos['url'] ?? null);
    $videoUrl = $datos['url'] ?? '';
@endphp

@if ($videoId)
    <section class="bg-white-cold pb-20 sm:pb-24">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 text-center" data-cw-group>
            @if (filled($datos['eyebrow'] ?? null))
                <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700" data-cw-anim="up">{{ $datos['eyebrow'] }}</span>
            @endif
            <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900" data-cw-anim="up">{{ $datos['titulo'] ?? '' }}</h2>

            <div data-video-facade
                 data-video-id="{{ $videoId }}"
                 class="group relative mt-10 aspect-video rounded-2xl overflow-hidden bg-navy-900 shadow-sm"
                 data-cw-anim="up">
                <img data-video-thumb
                     src="https://i.ytimg.com/vi/{{ $videoId }}/hqdefault.jpg"
                     data-fallback="https://i.ytimg.com/vi/{{ $videoId }}/mqdefault.jpg"
                     alt="Miniatura del video: nuestro último proyecto"
                     loading="lazy"
                     decoding="async"
                     class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                <div class="absolute inset-0 bg-slate-950/15 transition-colors duration-300 group-hover:bg-slate-950/5"></div>

                <button type="button"
                        data-video-play
                        aria-label="Reproducir video de nuestro último proyecto"
                        class="cw-play-btn">
                    <svg class="h-7 w-7 ml-1" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M8 5.14v13.72L19 12 8 5.14z"/>
                    </svg>
                </button>

                <noscript>
                    <a href="{{ $videoUrl }}" target="_blank" rel="noopener"
                       class="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-navy-900">
                        Ver video en YouTube
                    </a>
                </noscript>
            </div>
        </div>
    </section>

    @vite('resources/js/publica/video.js')
@endif
