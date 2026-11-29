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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Roles</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-roles"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('roles.buscar') }}"
                       placeholder="Buscar por rol o permiso…"
                       autocomplete="off"
                       aria-label="Buscar roles"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            @can('create', \Spatie\Permission\Models\Role::class)
                <a href="{{ route('roles.create') }}"
                   aria-label="Crear rol"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Crear rol
                </a>
            @endcan
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="roles-filtros-panel" clave="roles">
<form id="roles-filtros" method="GET" action="{{ route('roles.index') }}"
          class="filtro-grid"
          aria-label="Filtros de roles">
        <input type="hidden" name="q" value="{{ request('q') }}" id="roles-q-oculto">

        <div class="flex items-center gap-2">
            <label for="roles-protegido" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Protección</label>
            <select name="protegido" id="roles-protegido" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="1" {{ request('protegido') === '1' ? 'selected' : '' }}>Protegidos</option>
                <option value="0" {{ request('protegido') === '0' ? 'selected' : '' }}>Editables</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('roles.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="roles-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'protegido']);
    @endphp

    {{-- Table or empty state --}}
    @if($roles->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay roles que coincidan con los filtros.'
                : 'No hay roles registrados.' }}
        </div>
    @else
        <div id="roles-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron roles con ese criterio.
        </div>

        <x-lista-movil id="roles-cards" :items="$roles" vista="roles.partials.card" class="mb-4" />

        <div id="roles-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Nombre del Rol
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Permisos
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="roles-tbody" class="bg-surface divide-y divide-main">
                    @include('roles.partials.filas', ['roles' => $roles])
                </tbody>
            </table>
        </div>
    @endif

</div>

@vite('resources/js/roles/index.js')
@endsection
