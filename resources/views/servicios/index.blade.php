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

    {{-- Header: título + buscador + acción principal --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Servicios</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-servicios"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('servicios.buscar') }}"
                       placeholder="Buscar por nombre o descripción…"
                       autocomplete="off"
                       aria-label="Buscar servicios"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('servicios.create') }}"
               aria-label="Crear servicio"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear servicio
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="servicios-filtros-panel" clave="servicios">
<form id="servicios-filtros" method="GET" action="{{ route('servicios.index') }}"
          class="filtro-grid"
          aria-label="Filtros de servicios">
        <input type="hidden" name="q" value="{{ request('q') }}" id="servicios-q-oculto">

        <div class="flex items-center gap-2">
            <label for="servicios-activo" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Estado</label>
            <select name="activo" id="servicios-activo" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="1" {{ request('activo') === '1' ? 'selected' : '' }}>Activos</option>
                <option value="0" {{ request('activo') === '0' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="servicios-por-unidad" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Cobro</label>
            <select name="por_unidad" id="servicios-por-unidad" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="1" {{ request('por_unidad') === '1' ? 'selected' : '' }}>Por unidad</option>
                <option value="0" {{ request('por_unidad') === '0' ? 'selected' : '' }}>Por servicio</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="servicios-precio-min" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Precio mín.</label>
            <input type="number" name="precio_min" id="servicios-precio-min" value="{{ request('precio_min') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="servicios-precio-max" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Precio máx.</label>
            <input type="number" name="precio_max" id="servicios-precio-max" value="{{ request('precio_max') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="servicios-uso" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Uso</label>
            <select name="uso" id="servicios-uso" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="con_uso" {{ request('uso') === 'con_uso' ? 'selected' : '' }}>Con uso</option>
                <option value="sin_uso" {{ request('uso') === 'sin_uso' ? 'selected' : '' }}>Sin uso</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="servicios-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="servicios-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="nombre_asc" {{ request('orden', 'nombre_asc') === 'nombre_asc' ? 'selected' : '' }}>Nombre A-Z</option>
                <option value="nombre_desc" {{ request('orden') === 'nombre_desc' ? 'selected' : '' }}>Nombre Z-A</option>
                <option value="precio_asc" {{ request('orden') === 'precio_asc' ? 'selected' : '' }}>Menor precio</option>
                <option value="precio_desc" {{ request('orden') === 'precio_desc' ? 'selected' : '' }}>Mayor precio</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('servicios.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="servicios-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'activo', 'por_unidad', 'precio_min', 'precio_max', 'uso',
        ]);
    @endphp

    {{-- Table or empty state --}}
    @if($servicios->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay servicios que coincidan con los filtros.'
                : 'No hay servicios registrados.' }}
        </div>
    @else
        <div id="servicios-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron servicios con ese criterio.
        </div>

        <x-lista-movil id="servicios-cards" :items="$servicios" vista="servicios.partials.card" class="mb-4" />

        <div id="servicios-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Imagen
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Nombre
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Precio
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Estado
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="servicios-tbody" class="bg-surface divide-y divide-main">
                    @include('servicios.partials.filas', ['servicios' => $servicios])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="servicios-pagination" class="mt-4">
            {{ $servicios->links() }}
        </div>
    @endif

</div>
@vite(['resources/js/servicios/index.js'])
@endsection
