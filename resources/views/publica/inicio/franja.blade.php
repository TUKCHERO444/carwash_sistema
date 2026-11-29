@php
    $fondo = $datos['fondo_url'] ?? '';
    $botones = [
        ['texto' => $datos['boton_1_texto'] ?? '', 'enlace' => $datos['boton_1'] ?? null],
        ['texto' => $datos['boton_2_texto'] ?? '', 'enlace' => $datos['boton_2'] ?? null],
        ['texto' => $datos['boton_3_texto'] ?? '', 'enlace' => $datos['boton_3'] ?? null],
    ];
@endphp

<section class="relative overflow-hidden bg-navy-900 py-16 sm:py-20" data-bg-video-section>
    @if ($fondo)
        <video data-bg-video
               muted
               loop
               playsinline
               preload="metadata"
               aria-hidden="true"
               class="absolute inset-0 h-full w-full object-cover">
            <source src="{{ $fondo }}" type="video/mp4">
        </video>
    @endif

    <div aria-hidden="true" class="absolute inset-0 bg-navy-950/70"></div>
    <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-navy-950/70 via-navy-950/20 to-transparent"></div>

    <span aria-hidden="true" class="pointer-events-none absolute -right-20 -top-24 h-56 w-56 rounded-full bg-brand-cyan-500/10 blur-3xl"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -bottom-28 -left-20 h-64 w-64 rounded-full bg-brand-blue-700/25 blur-3xl"></span>

    <div class="relative mx-auto max-w-2xl px-4 sm:px-6 text-center" data-cw-group>
        <h2 class="text-2xl sm:text-3xl font-semibold uppercase text-white-cold" data-cw-anim="up">
            {{ $datos['titulo'] ?? '' }}
        </h2>
        @if (filled($datos['texto'] ?? null))
            <p class="mt-3 text-base leading-relaxed text-navy-100" data-cw-anim="up">
                {{ $datos['texto'] }}
            </p>
        @endif

        <div class="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center sm:flex-wrap" data-cw-anim="up">
            @foreach ($botones as $indice => $boton)
                @php $url = $sitio->urlEnlace($boton['enlace']); @endphp
                @continue($boton['texto'] === '' || $url === '#')

                @if ($indice === 2)
                    <a href="{{ $url }}" target="_blank" rel="noopener"
                       class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] px-6 py-3.5 text-sm font-semibold uppercase tracking-wide text-[#072C17] transition-colors hover:bg-[#1FBD5A] sm:w-auto">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                        </svg>
                        {{ $boton['texto'] }}
                    </a>
                @else
                    <a href="{{ $url }}"
                       class="{{ $indice === 0
                           ? 'w-full rounded-xl bg-brand-cyan-500 px-6 py-3.5 text-sm font-semibold uppercase tracking-wide text-navy-900 transition-colors hover:bg-brand-cyan-400 sm:w-auto'
                           : 'w-full rounded-xl border border-navy-600 px-6 py-3.5 text-sm font-semibold uppercase tracking-wide text-white-cold transition-colors hover:border-brand-cyan-500 hover:text-brand-cyan-400 sm:w-auto' }}">
                        {{ $boton['texto'] }}
                    </a>
                @endif
            @endforeach
        </div>
    </div>
</section>
