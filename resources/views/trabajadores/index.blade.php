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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Trabajadores</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-trabajadores"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('trabajadores.buscar') }}"
                       placeholder="Buscar por DNI o nombre…"
                       autocomplete="off"
                       aria-label="Buscar trabajadores"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('trabajadores.create') }}"
               aria-label="Crear trabajador"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear trabajador
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="trabajadores-filtros-panel" clave="trabajadores">
<form id="trabajadores-filtros" method="GET" action="{{ route('trabajadores.index') }}"
          class="filtro-grid"
          aria-label="Filtros de trabajadores">
        <input type="hidden" name="q" value="{{ request('q') }}" id="trabajadores-q-oculto">

        <div class="flex items-center gap-2">
            <label for="trabajadores-estado" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Estado</label>
            <select name="estado" id="trabajadores-estado" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>Activos</option>
                <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="trabajadores-asistencia" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Asistencia</label>
            <select name="asistencia" id="trabajadores-asistencia" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="hoy" {{ request('asistencia') === 'hoy' ? 'selected' : '' }}>Asistió hoy</option>
                <option value="sin_asistencia_hoy" {{ request('asistencia') === 'sin_asistencia_hoy' ? 'selected' : '' }}>Sin asistencia hoy</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="trabajadores-pago-min" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Pago mín.</label>
            <input type="number" name="pago_min" id="trabajadores-pago-min" value="{{ request('pago_min') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="trabajadores-pago-max" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Pago máx.</label>
            <input type="number" name="pago_max" id="trabajadores-pago-max" value="{{ request('pago_max') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="trabajadores-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="trabajadores-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="nombre_asc" {{ request('orden', 'nombre_asc') === 'nombre_asc' ? 'selected' : '' }}>Nombre A-Z</option>
                <option value="nombre_desc" {{ request('orden') === 'nombre_desc' ? 'selected' : '' }}>Nombre Z-A</option>
                <option value="recientes" {{ request('orden') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                <option value="antiguos" {{ request('orden') === 'antiguos' ? 'selected' : '' }}>Más antiguos</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('trabajadores.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="trabajadores-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'estado', 'asistencia', 'pago_min', 'pago_max',
        ]);
    @endphp

    {{-- Table or empty state --}}
    @if($trabajadores->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay trabajadores que coincidan con los filtros.'
                : 'No hay trabajadores registrados.' }}
        </div>
    @else
        <div id="trabajadores-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron trabajadores con ese criterio.
        </div>

        <x-lista-movil id="trabajadores-cards" :items="$trabajadores" vista="trabajadores.partials.card" class="mb-4" />

        <div id="trabajadores-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Foto
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            DNI
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Trabajador
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Estado
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="trabajadores-tbody" class="bg-surface divide-y divide-main">
                    @include('trabajadores.partials.filas', ['trabajadores' => $trabajadores])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="trabajadores-pagination" class="mt-4">
            {{ $trabajadores->links() }}
        </div>
    @endif

</div>
@vite('resources/js/trabajadores/index.js')
@endsection
