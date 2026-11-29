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

    @include('partials.caja-cerrada')

    {{-- Header: título + buscador + acciones --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Cambios de Aceite Pendientes</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-cambio-aceite"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('cambio-aceite.buscar') }}"
                       placeholder="Buscar por placa o cliente…"
                       autocomplete="off"
                       aria-label="Buscar cambios de aceite pendientes"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('cambio-aceite.create') }}"
                   aria-label="Nuevo cambio de aceite"
                   data-requiere-caja
                   class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Nuevo cambio
                </a>
                <a href="{{ route('cambio-aceite.confirmados') }}"
                   aria-label="Listado de cambios de aceite culminados"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors shrink-0">
                    Confirmados
                </a>
            </div>
        </div>
    </div>

    {{-- Filtros de la cola: sin fechas ni montos para no alargar la operación --}}
    <form id="cambio-aceite-filtros" method="GET" action="{{ route('cambio-aceite.index') }}"
          class="filtro-grid"
          aria-label="Filtros de cambios de aceite pendientes">
        <input type="hidden" name="q" value="{{ request('q') }}" id="cambio-aceite-q-oculto">
        <input type="hidden" name="vista" value="pendientes">

        <div class="flex items-center gap-2">
            <label for="cambio-trabajador" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Trabajador</label>
            <select name="trabajador_id" id="cambio-trabajador" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos</option>
                @foreach($trabajadores as $trabajadorId => $trabajadorNombre)
                    <option value="{{ $trabajadorId }}" {{ (string) request('trabajador_id') === (string) $trabajadorId ? 'selected' : '' }}>
                        {{ $trabajadorNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-eta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Entrega</label>
            <select name="eta" id="cambio-eta" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todas</option>
                <option value="en_curso" {{ request('eta') === 'en_curso' ? 'selected' : '' }}>En curso</option>
                <option value="vencido" {{ request('eta') === 'vencido' ? 'selected' : '' }}>Vencido</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="cambio-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="cola" {{ request('orden', 'cola') === 'cola' ? 'selected' : '' }}>Cola de atención</option>
                <option value="registro" {{ request('orden') === 'registro' ? 'selected' : '' }}>Más antiguos primero</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('cambio-aceite.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>

    @include('partials.filtros-activos', ['excepto' => ['page', 'vista']])

    <p id="cambio-aceite-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'trabajador_id', 'eta']);
    @endphp

    @if($cambioAceites->isEmpty())
        <div class="text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            {{ $hayFiltros
                ? 'No hay cambios de aceite pendientes que coincidan con los filtros.'
                : 'No hay cambios de aceite pendientes.' }}
        </div>
    @else
        <div id="cambio-aceite-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron cambios de aceite pendientes con ese criterio.
        </div>

        <x-lista-movil id="cambio-aceite-cards"
                       :items="$cambioAceites"
                       vista="cambio-aceite.partials.card-pendiente"
                       :extra="['estimaciones' => $estimaciones, 'offset' => ($cambioAceites->firstItem() ?? 1) - 1]"
                       class="mb-4" />

        <div id="cambio-aceite-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            N.º
                        </th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Foto
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Placa
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Registro
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Entrega est.
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="cambio-aceite-tbody" class="bg-surface divide-y divide-main">
                    @include('cambio-aceite.partials.filas-pendientes', [
                        'cambioAceites' => $cambioAceites,
                        'estimaciones' => $estimaciones,
                        'offset' => ($cambioAceites->firstItem() ?? 1) - 1,
                    ])
                </tbody>
            </table>
        </div>

        <div id="cambio-aceite-pagination" class="mt-4">
            {{ $cambioAceites->links() }}
        </div>
    @endif

</div>

@vite('resources/js/cambio-aceite/listado.js')
@endsection
