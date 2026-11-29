@extends('layouts.publica')

@section('titulo', 'Búsqueda — Carwash El Chinito')

@section('descripcion', 'Resultados de búsqueda de productos y servicios en Carwash El Chinito.')

@section('content')

    @php
        $miniatura = function (?string $url): ?string {
            if ($url && str_starts_with($url, 'https://res.cloudinary.com/')) {
                return str_replace('/image/upload/', '/image/upload/c_fill,w_240,h_240,q_auto,f_auto/', $url);
            }

            return $url;
        };

        $hayResultados = $productos->isNotEmpty() || $servicios->isNotEmpty();
    @endphp

    {{-- ============================================================
        1. CABECERA DE BÚSQUEDA
    ============================================================ --}}
    <section class="bg-navy-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-12 sm:py-16 text-center" data-cw-group>
            <nav aria-label="Ruta de navegación" class="text-xs sm:text-sm text-steel-400" data-cw-anim="up">
                <a href="{{ route('inicio') }}" class="hover:text-brand-cyan-400 transition-colors">Inicio</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white-cold" aria-current="page">Búsqueda</span>
            </nav>
            <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
                Resultados de búsqueda
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                @if (mb_strlen($termino) >= 2)
                    Coincidencias para <span class="font-semibold text-white-cold">“{{ $termino }}”</span>.
                @else
                    Escribe al menos 2 caracteres en el buscador para encontrar productos y servicios.
                @endif
            </p>
        </div>
    </section>

    {{-- ============================================================
        2. RESULTADOS
    ============================================================ --}}
    <section class="bg-white-cold py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            @if (mb_strlen($termino) < 2)
                <div class="rounded-2xl border border-dashed border-steel-300 bg-white p-10 text-center">
                    <p class="text-base font-medium text-navy-900">Empieza a escribir en la barra de búsqueda.</p>
                    <p class="mt-2 text-sm text-steel-600">Puedes buscar por nombre de producto o de servicio.</p>
                </div>
            @elseif (! $hayResultados)
                <div class="rounded-2xl border border-dashed border-steel-300 bg-white p-10 text-center">
                    <p class="text-xl font-semibold text-navy-900">No encontramos coincidencias para “{{ $termino }}”.</p>
                    <p class="mt-2 text-sm text-steel-600">Prueba con otro nombre o explora el catálogo completo.</p>
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ route('publica.productos') }}"
                           class="inline-flex items-center justify-center rounded-xl bg-brand-cyan-500 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 hover:bg-brand-cyan-400 transition-colors">
                            Ver productos
                        </a>
                        <a href="{{ route('publica.servicios') }}"
                           class="inline-flex items-center justify-center rounded-xl border border-navy-200 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 hover:border-brand-cyan-500 hover:text-brand-blue-700 transition-colors">
                            Ver servicios
                        </a>
                    </div>
                </div>
            @else
                @if ($productos->isNotEmpty())
                    <div>
                        <h2 class="text-2xl sm:text-3xl font-semibold uppercase tracking-tight text-navy-900">Productos</h2>
                        <div class="mt-6 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-px bg-steel-200 border border-steel-200 rounded-2xl overflow-hidden shadow-sm" data-cw-group>
                            @foreach ($productos as $producto)
                                @include('publica.partials.card-producto-grande', [
                                    'producto' => $producto,
                                    'junta' => true,
                                ])
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($servicios->isNotEmpty())
                    <div class="{{ $productos->isNotEmpty() ? 'mt-14' : '' }}">
                        <h2 class="text-2xl sm:text-3xl font-semibold uppercase tracking-tight text-navy-900">Servicios</h2>
                        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3" data-cw-group>
                            @foreach ($servicios as $servicio)
                                <a href="{{ route('publica.servicios', ['servicio' => $servicio->id]) }}"
                                   class="group flex gap-4 rounded-2xl border border-steel-200 bg-white p-4 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md"
                                   data-cw-anim="up">
                                    <span class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-navy-100">
                                        @if ($miniatura($servicio->imagen))
                                            <img src="{{ $miniatura($servicio->imagen) }}"
                                                 alt="{{ $servicio->nombre }}"
                                                 loading="lazy"
                                                 decoding="async"
                                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                        @endif
                                    </span>
                                    <span class="flex min-w-0 flex-1 flex-col">
                                        <span class="text-[11px] font-semibold uppercase tracking-widest text-brand-blue-700">Servicio</span>
                                        <span class="mt-1 text-lg font-semibold leading-snug text-navy-900 line-clamp-2">{{ $servicio->nombre }}</span>
                                        <span class="mt-1 text-sm leading-relaxed text-steel-600 line-clamp-2">{{ $servicio->descripcion }}</span>
                                        <span class="mt-auto pt-2 text-xl font-semibold text-navy-900">
                                            S/ {{ number_format((float) $servicio->precio, 2) }}
                                        </span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>

    {{-- ============================================================
        3. SELLOS DE CONFIANZA
    ============================================================ --}}
    @include('publica.partials.sellos-confianza')

@endsection
