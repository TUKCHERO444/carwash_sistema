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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Proveedores</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-proveedores"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('proveedores.buscar') }}"
                       placeholder="Buscar por RUC, razón social o dirección…"
                       autocomplete="off"
                       aria-label="Buscar proveedores"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('proveedores.create') }}"
               aria-label="Crear proveedor"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear proveedor
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <form id="proveedores-filtros" method="GET" action="{{ route('proveedores.index') }}"
          class="filtro-grid"
          aria-label="Filtros de proveedores">
        <input type="hidden" name="q" value="{{ request('q') }}" id="proveedores-q-oculto">

        <div class="flex items-center gap-2">
            <label for="proveedores-estado" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Estado</label>
            <select name="estado" id="proveedores-estado" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Activos</option>
                <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="proveedores-compras" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Compras</label>
            <select name="con_compras" id="proveedores-compras" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="con_compras" {{ request('con_compras') === 'con_compras' ? 'selected' : '' }}>Con compras</option>
                <option value="sin_compras" {{ request('con_compras') === 'sin_compras' ? 'selected' : '' }}>Sin compras</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="proveedores-condicion" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Condición</label>
            <select name="condicion" id="proveedores-condicion" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                @foreach($condiciones as $condicion)
                    <option value="{{ $condicion }}" {{ request('condicion') === $condicion ? 'selected' : '' }}>{{ $condicion }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="proveedores-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="proveedores-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="razon_social_asc" {{ request('orden', 'razon_social_asc') === 'razon_social_asc' ? 'selected' : '' }}>Razón social A-Z</option>
                <option value="recientes" {{ request('orden') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('proveedores.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="proveedores-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'estado', 'con_compras', 'condicion']);
    @endphp

    {{-- Table or empty state --}}
    @if($proveedores->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay proveedores que coincidan con los filtros.'
                : 'No hay proveedores registrados.' }}
        </div>
    @else
        <div id="proveedores-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron proveedores con ese criterio.
        </div>

        <x-lista-movil id="proveedores-cards" :items="$proveedores" vista="proveedores.partials.card" class="mb-4" />

        <div id="proveedores-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            RUC
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Razón Social
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Dirección
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Estado Tributario
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Condición
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Estado
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="proveedores-tbody" class="bg-surface divide-y divide-main">
                    @include('proveedores.partials.filas', ['proveedores' => $proveedores])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="proveedores-pagination" class="mt-4">
            {{ $proveedores->links() }}
        </div>
    @endif

</div>

@vite('resources/js/proveedores/index.js')
@endsection
