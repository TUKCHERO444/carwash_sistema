@extends('layouts.publica')

@section('titulo', 'Productos '.$marca->nombre.' — Carwash El Chinito')

@section('descripcion', 'Productos de la marca '.$marca->nombre.' disponibles en Carwash El Chinito.')

@section('content')

    {{-- ============================================================
        1. CABECERA DE PÁGINA (breadcrumb + marca)
        Llega desde los logos de marcas del inicio o de /nuestras-marcas.
    ============================================================ --}}
    @php
        $fotoMarca = $marca->foto_url;

        if ($fotoMarca && str_starts_with($fotoMarca, 'https://res.cloudinary.com/')) {
            $fotoMarca = str_replace('/image/upload/', '/image/upload/c_scale,w_240,q_auto/', $fotoMarca);
        }
    @endphp

    <section class="bg-navy-900">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 py-12 sm:py-16 text-center" data-cw-group>
            <nav aria-label="Ruta de navegación" class="text-xs sm:text-sm text-steel-400" data-cw-anim="up">
                <a href="{{ route('inicio') }}" class="hover:text-brand-cyan-400 transition-colors">Inicio</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <a href="{{ route('publica.productos') }}" class="hover:text-brand-cyan-400 transition-colors">Productos</a>
                <span class="mx-2" aria-hidden="true">/</span>
                <span class="text-white-cold" aria-current="page">{{ $marca->nombre }}</span>
            </nav>

            @if ($fotoMarca)
                <span class="mx-auto mt-6 inline-flex items-center justify-center rounded-2xl bg-white px-6 py-3 shadow-sm" data-cw-anim="up">
                    <img src="{{ $fotoMarca }}"
                         alt="Marca {{ $marca->nombre }}"
                         class="h-10 w-auto max-w-[12rem] object-contain">
                </span>
            @endif

            <h1 class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-semibold uppercase tracking-tight text-white-cold leading-tight" data-cw-anim="up">
                {{ mb_strtoupper('Productos '.$marca->nombre) }}
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base sm:text-lg text-navy-100 leading-relaxed" data-cw-anim="up">
                {{ $marca->descripcion ?: 'Explora los productos '.$marca->nombre.' disponibles para el cuidado de tu auto.' }}
            </p>

            <a href="{{ route('publica.productos') }}"
               class="mt-6 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-cyan-400 hover:text-brand-cyan-500 transition-colors" data-cw-anim="up">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                Ver todas las categorías
            </a>
        </div>
    </section>

    {{-- ============================================================
        2. LISTADO DE PRODUCTOS DE LA MARCA
        Mismos filtros que la vista por categoría (alfabético, stock y
        búsqueda), con la marca fija en el query string.
    ============================================================ --}}
    <section class="bg-white-cold py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">

            <div class="border-b border-steel-200 pb-5">
                <h2 class="text-center text-2xl sm:text-3xl font-semibold uppercase tracking-tight text-navy-900">
                    {{ $marca->nombre }}
                </h2>

                <form id="filtros-productos" action="{{ route('publica.productos') }}" method="GET"
                      class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                    <input type="hidden" name="marca" value="{{ $marca->id }}">

                    {{-- Filtros (esquina izquierda). --}}
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="letra" class="block text-xs font-semibold uppercase tracking-widest text-steel-600 mb-1">
                                Orden alfabético
                            </label>
                            <select id="letra" name="letra" data-auto-submit
                                    class="rounded-lg border border-steel-300 bg-white px-3 py-2 text-sm text-navy-900 focus:outline-none focus:ring-1 focus:ring-brand-cyan-500">
                                <option value="" {{ $letra === '' ? 'selected' : '' }}>Sin orden</option>
                                <option value="asc" {{ $letra === 'asc' ? 'selected' : '' }}>A → Z</option>
                                <option value="desc" {{ $letra === 'desc' ? 'selected' : '' }}>Z → A</option>
                            </select>
                        </div>

                        <div>
                            <label for="stock" class="block text-xs font-semibold uppercase tracking-widest text-steel-600 mb-1">
                                Stock disponible
                            </label>
                            <select id="stock" name="stock" data-auto-submit
                                    class="rounded-lg border border-steel-300 bg-white px-3 py-2 text-sm text-navy-900 focus:outline-none focus:ring-1 focus:ring-brand-cyan-500">
                                <option value="" {{ $stock === '' ? 'selected' : '' }}>Sin orden</option>
                                <option value="mayor" {{ $stock === 'mayor' ? 'selected' : '' }}>Mayor cantidad</option>
                                <option value="menor" {{ $stock === 'menor' ? 'selected' : '' }}>Menor cantidad</option>
                            </select>
                        </div>

                        <div class="min-w-[200px] flex-1 sm:min-w-[240px] sm:flex-none">
                            <label for="q" class="block text-xs font-semibold uppercase tracking-widest text-steel-600 mb-1">
                                Buscar
                            </label>
                            <input type="search" id="q" name="q" value="{{ $q }}"
                                   placeholder="Buscar en {{ $marca->nombre }}"
                                   autocomplete="off"
                                   data-auto-search
                                   class="w-full rounded-lg border border-steel-300 bg-white px-3 py-2 text-sm text-navy-900 placeholder:text-steel-400 focus:outline-none focus:ring-1 focus:ring-brand-cyan-500">
                        </div>

                        <a href="{{ route('publica.productos', ['marca' => $marca->id]) }}"
                           class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-blue-700 hover:text-brand-blue-800 transition-colors">
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                            Limpiar filtros
                        </a>
                    </div>

                    <p class="text-sm text-steel-600 lg:text-right lg:shrink-0">
                        <span class="font-semibold text-navy-900">{{ $totalMarca }}</span>
                        {{ $totalMarca === 1 ? 'producto' : 'productos' }}
                        <span class="text-steel-400">—</span>
                        mostrando <span class="font-semibold text-navy-900">{{ $productos->count() }}</span>
                    </p>
                </form>
            </div>

            @if ($productos->isEmpty())
                @if ($letra !== '' || $stock !== '' || $q !== '')
                    <div class="mt-16 mb-8 flex flex-col items-center gap-5 text-center">
                        <span class="flex h-20 w-20 items-center justify-center rounded-full bg-steel-100 text-steel-500">
                            <svg aria-hidden="true" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-xl font-semibold text-navy-900">No se encontraron productos de {{ $marca->nombre }} con los filtros aplicados</h2>
                            <p class="mt-2 text-sm text-steel-600">Prueba con otra búsqueda o limpia los filtros para ver todos los productos de la marca.</p>
                        </div>
                        <a href="{{ route('publica.productos', ['marca' => $marca->id]) }}"
                           class="inline-flex items-center justify-center rounded-xl bg-brand-cyan-500 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 hover:bg-brand-cyan-400 transition-colors">
                            Limpiar filtros
                        </a>
                    </div>
                @else
                    <div class="mt-16 mb-8 flex flex-col items-center gap-5 text-center">
                        <span class="flex h-20 w-20 items-center justify-center rounded-full bg-steel-100 text-steel-500">
                            <svg aria-hidden="true" class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-xl font-semibold text-navy-900">Aún no hay productos de {{ $marca->nombre }} disponibles</h2>
                            <p class="mt-2 text-sm text-steel-600">Estamos reponiendo el stock. Explora las demás categorías mientras tanto.</p>
                        </div>
                        <a href="{{ route('publica.productos') }}"
                           class="inline-flex items-center justify-center rounded-xl bg-brand-cyan-500 px-6 py-3 text-sm font-semibold uppercase tracking-wide text-navy-900 hover:bg-brand-cyan-400 transition-colors">
                            Ver todas las categorías
                        </a>
                    </div>
                @endif
            @else
                <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-px bg-steel-200 border border-steel-200 rounded-2xl overflow-hidden shadow-sm" data-cw-group>
                    @foreach ($productos as $producto)
                        @include('publica.partials.card-producto-grande', [
                            'producto' => $producto,
                            'junta' => true,
                        ])
                    @endforeach
                </div>

                @if ($productos->hasPages())
                    <div class="mt-10">
                        {{ $productos->links() }}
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

@vite('resources/js/publica/productos-filtros.js')
