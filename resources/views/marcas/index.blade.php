@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Flash messages --}}
    @if(session('success'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-green-100 text-green-800 border border-green-200 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-100 text-red-800 border border-red-200 text-sm">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header: título + buscador + botón nuevo --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Marcas</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            {{-- Buscador dinámico --}}
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input
                    type="search"
                    id="buscador-marcas"
                    name="q"
                    value="{{ request('q') }}"
                    data-buscar-url="{{ route('marcas.buscar') }}"
                    placeholder="Buscar por nombre…"
                    autocomplete="off"
                    aria-label="Buscar marcas por nombre"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark
                           bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark
                           placeholder-gray-400 dark:placeholder-text-secondary-dark
                           focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent
                           transition-colors"
                >
            </div>

            {{-- Botón nueva marca --}}
            <a href="{{ route('marcas.create') }}"
               aria-label="Crear marca"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear marca
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="marcas-filtros-panel" clave="marcas">
<form id="marcas-filtros" method="GET" action="{{ route('marcas.index') }}"
          class="filtro-grid"
          aria-label="Filtros de marcas">
        <input type="hidden" name="q" value="{{ request('q') }}" id="marcas-q-oculto">

        <div class="flex items-center gap-2">
            <label for="marcas-visible" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Web</label>
            <select name="visible_web" id="marcas-visible" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="1" {{ request('visible_web') === '1' ? 'selected' : '' }}>Visible en web</option>
                <option value="0" {{ request('visible_web') === '0' ? 'selected' : '' }}>Oculta</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="marcas-productos" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Productos</label>
            <select name="productos" id="marcas-productos" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="con_productos" {{ request('productos') === 'con_productos' ? 'selected' : '' }}>Con productos</option>
                <option value="sin_productos" {{ request('productos') === 'sin_productos' ? 'selected' : '' }}>Sin productos</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="marcas-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="marcas-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="nombre_asc" {{ request('orden', 'nombre_asc') === 'nombre_asc' ? 'selected' : '' }}>Nombre A-Z</option>
                <option value="nombre_desc" {{ request('orden') === 'nombre_desc' ? 'selected' : '' }}>Nombre Z-A</option>
                <option value="productos_desc" {{ request('orden') === 'productos_desc' ? 'selected' : '' }}>Más productos</option>
                <option value="productos_asc" {{ request('orden') === 'productos_asc' ? 'selected' : '' }}>Menos productos</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('marcas.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    {{-- Indicador de resultados de búsqueda --}}
    <p id="marcas-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'visible_web', 'productos']);
    @endphp

    {{-- Table or empty state --}}
    @if($marcas->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay marcas que coincidan con los filtros.'
                : 'No hay marcas registradas.' }}
        </div>
    @else
        {{-- Estado vacío de búsqueda (oculto por defecto) --}}
        <div id="marcas-no-results"
             class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            No se encontraron marcas con ese criterio.
        </div>

                <x-lista-movil id="marcas-cards" :items="$marcas" vista="marcas.partials.card" class="mb-4" />

        <div id="marcas-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Foto
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Nombre
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Productos
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="marcas-tbody" class="bg-surface divide-y divide-main">
                    @include('marcas.partials.filas', ['marcas' => $marcas])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="marcas-pagination" class="mt-4">
            {{ $marcas->links() }}
        </div>
    @endif

</div>
@vite('resources/js/marcas/index.js')
@endsection
