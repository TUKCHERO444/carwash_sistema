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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Clientes</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-clientes"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('clientes.buscar') }}"
                       placeholder="Buscar por DNI, nombre, teléfono o placa…"
                       autocomplete="off"
                       aria-label="Buscar clientes"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('clientes.create') }}"
               aria-label="Crear cliente"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear cliente
            </a>
        </div>
    </div>

    @include('clientes.partials.tabs', ['cuentasWebCount' => $cuentasWebCount])

    {{-- Filtros --}}
    <x-filtros-panel target="clientes-filtros-panel" clave="clientes">
<form id="clientes-filtros" method="GET" action="{{ route('clientes.index') }}"
          class="filtro-grid"
          aria-label="Filtros de clientes">
        <input type="hidden" name="q" value="{{ request('q') }}" id="clientes-q-oculto">

        <div class="flex items-center gap-2">
            <label for="clientes-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="clientes-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-hasta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Hasta</label>
            <input type="date" name="hasta" id="clientes-hasta" value="{{ request('hasta') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-vehiculos" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Vehículos</label>
            <select name="con_vehiculos" id="clientes-vehiculos" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="con_vehiculos" {{ request('con_vehiculos') === 'con_vehiculos' ? 'selected' : '' }}>Con vehículos</option>
                <option value="sin_vehiculos" {{ request('con_vehiculos') === 'sin_vehiculos' ? 'selected' : '' }}>Sin vehículos</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-cuenta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Cuenta web</label>
            <select name="con_cuenta" id="clientes-cuenta" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="con_cuenta" {{ request('con_cuenta') === 'con_cuenta' ? 'selected' : '' }}>Con cuenta</option>
                <option value="sin_cuenta" {{ request('con_cuenta') === 'sin_cuenta' ? 'selected' : '' }}>Sin cuenta</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-lavados" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Lavados</label>
            <select name="lavados" id="clientes-lavados" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="con_lavados" {{ request('lavados') === 'con_lavados' ? 'selected' : '' }}>Con lavados</option>
                <option value="sin_lavados" {{ request('lavados') === 'sin_lavados' ? 'selected' : '' }}>Sin lavados</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-cambios" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Cambios</label>
            <select name="cambios" id="clientes-cambios" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                <option value="con_cambios" {{ request('cambios') === 'con_cambios' ? 'selected' : '' }}>Con cambios</option>
                <option value="sin_cambios" {{ request('cambios') === 'sin_cambios' ? 'selected' : '' }}>Sin cambios</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="clientes-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="clientes-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="alfabetico" {{ request('orden', 'alfabetico') === 'alfabetico' ? 'selected' : '' }}>Nombre A-Z</option>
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
            <a href="{{ route('clientes.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="clientes-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'desde', 'hasta', 'con_vehiculos', 'con_cuenta', 'lavados', 'cambios',
        ]);
    @endphp

    {{-- Table or empty state --}}
    @if($clientes->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay clientes que coincidan con los filtros.'
                : 'No hay clientes registrados.' }}
        </div>
    @else
        <div id="clientes-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron clientes con ese criterio.
        </div>

        <x-lista-movil id="clientes-cards" :items="$clientes" vista="clientes.partials.card" class="mb-4" />

        <div id="clientes-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            DNI
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Nombre
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Cuenta web
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="clientes-tbody" class="bg-surface divide-y divide-main">
                    @include('clientes.partials.filas', ['clientes' => $clientes])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="clientes-pagination" class="mt-4">
            {{ $clientes->links() }}
        </div>
    @endif

    {{-- Modal de frecuencia de lavados (contenido vía Ajax, sin recargar) --}}
    <x-modal id="modal-lavados-cliente" title="Lavados del cliente">
        <div class="px-6 pb-4 sm:pb-6">
            <p id="lavados-cargando" class="text-sm text-secondary">Cargando resumen…</p>
            <p id="lavados-error" class="hidden text-sm text-red-600 dark:text-red-400">No se pudo cargar el resumen. Intente nuevamente.</p>
            <div id="lavados-contenido" class="hidden">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Cliente</dt>
                        <dd id="lavados-nombre" class="mt-1 text-sm text-primary font-medium"></dd>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">DNI</p>
                        <p id="lavados-dni" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Teléfono</p>
                        <p id="lavados-telefono" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Total de lavados confirmados</p>
                        <p id="lavados-total" class="mt-1 text-2xl font-bold text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Último lavado</p>
                        <p id="lavados-ultimo" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Vehículos</p>
                        <ul id="lavados-vehiculos" class="mt-1 text-sm text-primary list-disc list-inside"></ul>
                    </div>
                </dl>
            </div>
        </div>
        <x-slot:footer>
            <button type="button" data-modal-close class="w-full sm:w-auto inline-flex justify-center rounded-md border border-main shadow-sm px-4 py-2 bg-surface text-base font-medium text-secondary hover:bg-slate-50 dark:hover:bg-slate-700 sm:text-sm">
                Cerrar
            </button>
        </x-slot:footer>
    </x-modal>

    {{-- Modal de cambios de aceite (contenido vía Ajax, sin recargar) --}}
    <x-modal id="modal-cambios-cliente" title="Cambios de aceite del cliente">
        <div class="px-6 pb-4 sm:pb-6">
            <p id="cambios-cargando" class="text-sm text-secondary">Cargando resumen…</p>
            <p id="cambios-error" class="hidden text-sm text-red-600 dark:text-red-400">No se pudo cargar el resumen. Intente nuevamente.</p>
            <div id="cambios-contenido" class="hidden">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Cliente</dt>
                        <dd id="cambios-nombre" class="mt-1 text-sm text-primary font-medium"></dd>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">DNI</p>
                        <p id="cambios-dni" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Teléfono</p>
                        <p id="cambios-telefono" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Total de cambios confirmados</p>
                        <p id="cambios-total" class="mt-1 text-2xl font-bold text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Último cambio</p>
                        <p id="cambios-ultimo" class="mt-1 text-sm text-primary"></p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-secondary uppercase tracking-wider">Vehículos</p>
                        <ul id="cambios-vehiculos" class="mt-1 text-sm text-primary list-disc list-inside"></ul>
                    </div>
                </dl>
            </div>
        </div>
        <x-slot:footer>
            <button type="button" data-modal-close class="w-full sm:w-auto inline-flex justify-center rounded-md border border-main shadow-sm px-4 py-2 bg-surface text-base font-medium text-secondary hover:bg-slate-50 dark:hover:bg-slate-700 sm:text-sm">
                Cerrar
            </button>
        </x-slot:footer>
    </x-modal>

</div>
@vite('resources/js/clientes/index.js')
@endsection
