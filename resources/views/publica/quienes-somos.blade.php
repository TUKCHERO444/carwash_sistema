@extends('layouts.publica')

@section('titulo', '¿Quiénes somos? — Carwash El Chinito')

@section('descripcion', 'Conoce la historia de Carwash El Chinito: nuestra misión, visión y los valores que guían el cuidado de tu auto.')

@section('content')

    {{-- ============================================================
        1. CABECERA DE PÁGINA (breadcrumb + título)
    ============================================================ --}}
    <section class="bg-navy-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-12 sm:py-16 text-center" data-cw-group>
            <nav aria-label="Ruta de navegación" class="text-xs sm:text-sm text-steel-400" data-cw-anim="up">
                <a href="{{ route('inicio') }}" class="hover:text-brand-cyan-400 transition-colors">Inicio</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white-cold" aria-current="page">¿Quiénes somos?</span>
            </nav>
            <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
                {{ $pagina['cabecera']['h1'] ?? '¿Quiénes somos?' }}
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                {{ $pagina['cabecera']['intro'] ?? '' }}
            </p>
        </div>
    </section>

    {{-- ============================================================
        2. ACERCA DE NOSOTROS
        Arquitectura del tema de referencia (page__content rte):
        columna centrada y estrecha con párrafos justificados.
        FUTURO: historia editable desde el panel de contenidos.
    ============================================================ --}}
    <section class="bg-white-cold py-16 sm:py-20">
        <div class="mx-auto max-w-3xl px-4 sm:px-6" data-cw-group>
            <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700" data-cw-anim="up">{{ $pagina['historia']['eyebrow'] ?? '' }}</span>
            <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900" data-cw-anim="up">{{ $pagina['historia']['titulo'] ?? '' }}</h2>

            {{-- Párrafos editables desde el panel. --}}
            <div class="mt-8 space-y-5 text-base leading-relaxed text-steel-700 text-justify" data-cw-anim="up">
                @foreach (($pagina['historia']['parrafos'] ?? []) as $parrafo)
                    <p>{{ $parrafo }}</p>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================
        3. MISIÓN Y VISIÓN
        Fichas con imagen de cabecera, badge del icono montado sobre la
        foto y revelado lateral (izquierda/derecha). Las imágenes vienen
        de config('carwash.quienes_somos') hasta que sean editables.
    ============================================================ --}}
    @php
        $optimizarImagen = function (?string $url): ?string {
            if (! $url) {
                return null;
            }

            return str_starts_with($url, 'https://res.cloudinary.com/')
                ? str_replace('/image/upload/', '/image/upload/c_scale,w_900,q_auto,f_auto/', $url)
                : $url;
        };

        $imagenMision = $optimizarImagen($mv['imagen_mision'] ?? null);
        $imagenVision = $optimizarImagen($mv['imagen_vision'] ?? null);
    @endphp

    <section class="relative overflow-hidden bg-navy-900 py-16 sm:py-20">
        {{-- Resplandores decorativos: dan profundidad al bloque oscuro. --}}
        <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-28 h-72 w-72 rounded-full bg-brand-cyan-500/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-brand-blue-700/20 blur-3xl"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6">
            <div class="mx-auto max-w-2xl text-center" data-cw-group>
                <span class="text-sm font-semibold uppercase tracking-widest text-brand-cyan-500" data-cw-anim="up">{{ $mv['eyebrow'] ?? '' }}</span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-white-cold" data-cw-anim="up">{{ $mv['titulo'] ?? 'Misión y visión' }}</h2>
                <p class="mt-4 text-base leading-relaxed text-navy-100" data-cw-anim="up">
                    {{ $mv['intro'] ?? '' }}
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2" data-cw-group>
                {{-- MISIÓN: el equipo y el trabajo del día a día. --}}
                <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-navy-700 bg-navy-800 shadow-lg transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan-500/40 hover:shadow-2xl" data-cw-anim="left">
                    @if ($imagenMision)
                        <div class="relative aspect-[16/10] overflow-hidden">
                            <img src="{{ $imagenMision }}"
                                 alt="Nuestro equipo detallando el interior de un vehículo"
                                 loading="lazy"
                                 decoding="async"
                                 class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                            <div class="absolute inset-0 bg-gradient-to-t from-navy-800 via-navy-900/40 to-transparent"></div>
                            <span class="absolute left-5 top-5 rounded-full bg-navy-950/70 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-cyan-400 ring-1 ring-white/10 backdrop-blur-sm">
                                01 · Hoy
                            </span>
                        </div>
                    @endif

                    <div @class([
                        'relative flex flex-1 flex-col px-8 pb-8 sm:px-10 sm:pb-10',
                        'pt-8' => ! $imagenMision,
                    ])>
                        <span @class([
                            'relative z-10 flex h-14 w-14 items-center justify-center rounded-xl border border-brand-cyan-500/30 bg-navy-900 text-brand-cyan-400 shadow-lg ring-4 ring-navy-800/70',
                            '-mt-7' => $imagenMision,
                        ])>
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <circle cx="12" cy="12" r="5"/>
                                <circle cx="12" cy="12" r="1.5"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-xl sm:text-2xl font-semibold text-white-cold">Nuestra misión</h3>
                        <p class="mt-3 text-base leading-relaxed text-navy-100">{{ $mv['texto_mision'] ?? '' }}</p>
                    </div>
                </article>

                {{-- VISIÓN: el acabado que queremos alcanzar. --}}
                <article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-navy-700 bg-navy-800 shadow-lg transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan-500/40 hover:shadow-2xl" data-cw-anim="right">
                    @if ($imagenVision)
                        <div class="relative aspect-[16/10] overflow-hidden">
                            <img src="{{ $imagenVision }}"
                                 alt="Acabado brillante de un vehículo después del pulido"
                                 loading="lazy"
                                 decoding="async"
                                 class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105">
                            <div class="absolute inset-0 bg-gradient-to-t from-navy-800 via-navy-900/40 to-transparent"></div>
                            <span class="absolute left-5 top-5 rounded-full bg-navy-950/70 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-cyan-400 ring-1 ring-white/10 backdrop-blur-sm">
                                02 · Hacia dónde vamos
                            </span>
                        </div>
                    @endif

                    <div @class([
                        'relative flex flex-1 flex-col px-8 pb-8 sm:px-10 sm:pb-10',
                        'pt-8' => ! $imagenVision,
                    ])>
                        <span @class([
                            'relative z-10 flex h-14 w-14 items-center justify-center rounded-xl border border-brand-cyan-500/30 bg-navy-900 text-brand-cyan-400 shadow-lg ring-4 ring-navy-800/70',
                            '-mt-7' => $imagenVision,
                        ])>
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </span>
                        <h3 class="mt-5 text-xl sm:text-2xl font-semibold text-white-cold">Nuestra visión</h3>
                        <p class="mt-3 text-base leading-relaxed text-navy-100">{{ $mv['texto_vision'] ?? '' }}</p>
                    </div>
                </article>
            </div>

            <p class="mx-auto mt-10 flex max-w-2xl items-center justify-center gap-3 text-center text-sm italic text-navy-100/90 sm:text-base" data-cw-anim="fade">
                <span class="hidden h-px w-8 bg-brand-cyan-500/60 sm:inline-block" aria-hidden="true"></span>
                “{{ trim($mv['cita'] ?? '', '“”" ') }}”
                <span class="hidden h-px w-8 bg-brand-cyan-500/60 sm:inline-block" aria-hidden="true"></span>
            </p>
        </div>
    </section>

    {{-- ============================================================
        4. VALORES
        Grid de tarjetas (ícono + título + detalle), mismo lenguaje
        visual de los sellos de confianza del sitio.
        FUTURO: valores editables desde el panel de contenidos.
    ============================================================ --}}
    <section class="bg-white-cold py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <div class="mx-auto max-w-2xl text-center" data-cw-group>
                <span class="text-sm font-semibold uppercase tracking-widest text-brand-blue-700" data-cw-anim="up">{{ $pagina['valores']['eyebrow'] ?? '' }}</span>
                <h2 class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-navy-900" data-cw-anim="up">{{ $pagina['valores']['titulo'] ?? 'Nuestros valores' }}</h2>
                <p class="mt-4 text-base leading-relaxed text-steel-700" data-cw-anim="up">
                    {{ $pagina['valores']['intro'] ?? '' }}
                </p>
            </div>

            <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" data-cw-group>
                @foreach ($valores as $valor)
                    <div class="rounded-2xl bg-white border border-steel-200 p-6 shadow-sm" data-cw-anim="up">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-blue-50 text-brand-blue-700">
                            @if ($valor['icono'] === 'chat')
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                            @elseif ($valor['icono'] === 'clock')
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            @elseif ($valor['icono'] === 'shield')
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            @else
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            @endif
                        </span>
                        <p class="mt-4 text-sm font-semibold text-navy-900">{{ $valor['titulo'] }}</p>
                        <p class="mt-1.5 text-xs leading-relaxed text-steel-600">{{ $valor['detalle'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================
        5. NUESTRO EQUIPO
        Cards horizontales intercaladas (foto a un lado, información al
        otro) con nombre, rol y una línea de descripción. Usa el mismo
        sistema de reveal del sitio (data-cw-anim).
        FUTURO: equipo curado desde el panel de contenidos.
    ============================================================ --}}
    @php
        $numeroWaEquipo = $sitio->whatsapp();
        $waEquipo = $numeroWaEquipo !== ''
            ? 'https://wa.me/'.$numeroWaEquipo.'?text='.rawurlencode('Hola, quiero agendar un servicio con su equipo.')
            : '';
    @endphp

    @if (! empty($equipo) && ($pagina['equipo']['mostrar'] ?? true))
        <section class="relative overflow-hidden bg-navy-900 py-16 sm:py-20" aria-labelledby="equipo-titulo">
            <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-28 h-72 w-72 rounded-full bg-brand-cyan-500/10 blur-3xl"></div>
            <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-24 h-80 w-80 rounded-full bg-brand-blue-700/25 blur-3xl"></div>

            <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
                <div class="mx-auto max-w-2xl text-center" data-cw-group>
                    <span class="text-sm font-semibold uppercase tracking-widest text-brand-cyan-500" data-cw-anim="up">{{ $pagina['equipo']['eyebrow'] ?? '' }}</span>
                    <h2 id="equipo-titulo" class="mt-3 text-3xl sm:text-4xl font-semibold uppercase text-white-cold" data-cw-anim="up">
                        {{ $pagina['equipo']['titulo'] ?? 'Las manos detrás del brillo' }}
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-navy-100" data-cw-anim="up">
                        {{ $pagina['equipo']['intro'] ?? '' }}
                    </p>
                </div>

                <div class="mt-12 flex flex-col gap-5" data-cw-group>
                    @foreach ($equipo as $indice => $persona)
                        @php
                            $izquierda = $indice % 2 === 0;
                            $partesNombre = preg_split('/\s+/', trim($persona['nombre']));
                            $iniciales = mb_strtoupper(
                                mb_substr($partesNombre[0] ?? '', 0, 1).mb_substr($partesNombre[1] ?? '', 0, 1)
                            );
                            $fotoPersona = $persona['foto'] ?? null;

                            if ($fotoPersona && str_starts_with($fotoPersona, 'https://res.cloudinary.com/')) {
                                $fotoPersona = str_replace(
                                    '/image/upload/',
                                    '/image/upload/c_fill,g_face,w_240,h_240,q_auto,f_auto/',
                                    $fotoPersona
                                );
                            }
                        @endphp

                        <article data-equipo-item
                                 data-cw-anim="{{ $izquierda ? 'left' : 'right' }}"
                                 class="group flex flex-col overflow-hidden rounded-2xl border border-white/[0.07] bg-navy-800 shadow-lg transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan-500/40 hover:shadow-2xl md:flex-row {{ $izquierda ? '' : 'md:flex-row-reverse' }}">
                            {{-- Foto --}}
                            <div class="relative flex min-h-[210px] items-center justify-center overflow-hidden md:min-h-[268px] md:w-[320px] md:shrink-0">
                                <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-navy-700 to-navy-900"></div>
                                <div aria-hidden="true" class="absolute -left-10 top-0 h-48 w-48 rounded-full bg-brand-cyan-500/15 blur-2xl"></div>
                                <span aria-hidden="true" class="pointer-events-none absolute h-44 w-44 rounded-full border border-brand-cyan-500/15 md:h-52 md:w-52"></span>
                                <span aria-hidden="true" class="pointer-events-none absolute h-60 w-60 rounded-full border border-white/5 md:h-72 md:w-72"></span>
                                <span aria-hidden="true" class="pointer-events-none absolute left-5 top-1 text-6xl font-bold leading-none tracking-tighter text-white/[0.07] md:top-2 md:text-7xl">
                                    {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                </span>

                                <div class="relative z-10 h-[108px] w-[108px] rounded-full shadow-[0_0_0_3px_rgba(25,169,229,0.45),0_0_0_9px_rgba(255,255,255,0.04),0_22px_40px_-16px_rgba(0,0,0,0.85)] transition-transform duration-500 group-hover:scale-[1.04] md:h-[124px] md:w-[124px]">
                                    @if ($fotoPersona)
                                        <img src="{{ $fotoPersona }}"
                                             alt="{{ $persona['nombre'] }}, {{ $persona['rol'] }}"
                                             loading="lazy"
                                             decoding="async"
                                             class="h-full w-full rounded-full object-cover">
                                    @else
                                        <span class="flex h-full w-full items-center justify-center rounded-full bg-navy-900 text-2xl font-semibold text-brand-cyan-400">
                                            {{ $iniciales }}
                                        </span>
                                    @endif

                                    <span aria-hidden="true" class="absolute -bottom-1.5 -right-1.5 z-20 flex h-9 w-9 items-center justify-center rounded-full border border-brand-cyan-500/35 bg-navy-950 text-brand-cyan-400 shadow-lg">
                                        @switch($persona['icono'])
                                            @case('agua')
                                                <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a7.5 7.5 0 0 0 7.5-7.5c0-2.5-1.5-4.5-3-6.5S13.5 3 12 2.25C10.5 3 9 5 7.5 7S4.5 11 4.5 13.5A7.5 7.5 0 0 0 12 21Z"/>
                                                </svg>
                                                @break
                                            @case('aceite')
                                                <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085"/>
                                                </svg>
                                                @break
                                            @case('brillo')
                                                <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/>
                                                </svg>
                                                @break
                                            @default
                                                <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 0 0-5.78 1.128 2.25 2.25 0 0 1-2.4 2.245 4.5 4.5 0 0 0 8.4-2.245c0-.399-.078-.78-.22-1.128Zm0 0a15.998 15.998 0 0 0 3.388-1.62m-5.043-.025a15.994 15.994 0 0 1 1.622-3.395m3.42 3.42a15.995 15.995 0 0 0 4.764-4.648l3.876-5.814a1.151 1.151 0 0 0-1.597-1.597L14.146 6.32a15.996 15.996 0 0 0-4.649 4.763m3.42 3.42a6.776 6.776 0 0 0-3.42-3.42"/>
                                                </svg>
                                        @endswitch
                                    </span>
                                </div>
                            </div>

                            {{-- Información --}}
                            <div class="flex flex-1 flex-col justify-center px-6 py-7 sm:px-8 md:px-10 md:py-8">
                                <span class="inline-flex items-center gap-2 self-start rounded-full border border-brand-cyan-500/25 bg-brand-cyan-500/10 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.16em] text-brand-cyan-400">
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-brand-cyan-500"></span>
                                    {{ $persona['rol'] }}
                                </span>

                                <h3 class="mt-4 text-2xl font-semibold uppercase tracking-wide text-white-cold md:text-[28px]">
                                    {{ $persona['nombre'] }}
                                </h3>

                                <p class="mt-2.5 max-w-[48ch] text-[15px] leading-relaxed text-navy-100">
                                    {{ $persona['detalle'] }}
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($waEquipo)
                    <div class="mt-11 flex flex-wrap items-center justify-center gap-3 text-center text-[15px] text-navy-100" data-cw-anim="up">
                        <span>¿Quieres que te atendamos?</span>
                        <a href="{{ $waEquipo }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-2 rounded-xl bg-[#25D366] px-5 py-2.5 text-xs font-bold uppercase tracking-[0.1em] text-[#072C17] transition-colors hover:bg-[#1FBD5A]">
                            <svg class="h-[18px] w-[18px]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                            </svg>
                            Escríbenos por WhatsApp
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============================================================
        6. SELLOS DE CONFIANZA
    ============================================================ --}}
    @include('publica.partials.sellos-confianza')

@endsection
