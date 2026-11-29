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

    {{-- Header: título + buscador + volver --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Cambios de Aceite Confirmados</h1>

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
                       placeholder="Buscar por placa, cliente o producto…"
                       autocomplete="off"
                       aria-label="Buscar cambios de aceite confirmados"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('cambio-aceite.index') }}"
               aria-label="Volver a pendientes"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                Volver a pendientes
            </a>
        </div>
    </div>

    {{-- Filtros del histórico --}}
    <x-filtros-panel target="cambio-aceite-filtros-panel" clave="cambio-aceite">
<form id="cambio-aceite-filtros" method="GET" action="{{ route('cambio-aceite.confirmados') }}"
          class="filtro-grid"
          aria-label="Filtros de cambios de aceite confirmados">
        <input type="hidden" name="q" value="{{ request('q') }}" id="cambio-aceite-q-oculto">
        <input type="hidden" name="vista" value="confirmados">

        <div class="flex items-center gap-2">
            <label for="cambio-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="cambio-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-hasta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Hasta</label>
            <input type="date" name="hasta" id="cambio-hasta" value="{{ request('hasta') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-trabajador" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Trabajador</label>
            <select name="trabajador_id" id="cambio-trabajador" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                @foreach($trabajadores as $trabajadorId => $trabajadorNombre)
                    <option value="{{ $trabajadorId }}" {{ (string) request('trabajador_id') === (string) $trabajadorId ? 'selected' : '' }}>
                        {{ $trabajadorNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-producto" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Producto</label>
            <select name="producto_id" id="cambio-producto" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                @foreach($productos as $productoId => $productoNombre)
                    <option value="{{ $productoId }}" {{ (string) request('producto_id') === (string) $productoId ? 'selected' : '' }}>
                        {{ $productoNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-metodo" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Pago</label>
            <select name="metodo_pago" id="cambio-metodo" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                @foreach($metodosPago as $metodo)
                    <option value="{{ $metodo->codigo }}" {{ request('metodo_pago') === $metodo->codigo ? 'selected' : '' }}>
                        {{ $metodo->nombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-usuario" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Usuario</label>
            <select name="usuario_id" id="cambio-usuario" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                @foreach($usuarios as $usuarioId => $usuarioNombre)
                    <option value="{{ $usuarioId }}" {{ (string) request('usuario_id') === (string) $usuarioId ? 'selected' : '' }}>
                        {{ $usuarioNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-total-min" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Total mín.</label>
            <input type="number" name="total_min" id="cambio-total-min" value="{{ request('total_min') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-total-max" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Total máx.</label>
            <input type="number" name="total_max" id="cambio-total-max" value="{{ request('total_max') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="cambio-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="cambio-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="recientes" {{ request('orden', 'recientes') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                <option value="antiguos" {{ request('orden') === 'antiguos' ? 'selected' : '' }}>Más antiguos</option>
                <option value="total_desc" {{ request('orden') === 'total_desc' ? 'selected' : '' }}>Total mayor</option>
                <option value="total_asc" {{ request('orden') === 'total_asc' ? 'selected' : '' }}>Total menor</option>
                <option value="tiempo_desc" {{ request('orden') === 'tiempo_desc' ? 'selected' : '' }}>Mayor tiempo</option>
                <option value="tiempo_asc" {{ request('orden') === 'tiempo_asc' ? 'selected' : '' }}>Menor tiempo</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('cambio-aceite.confirmados') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page', 'vista']])

    <p id="cambio-aceite-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'desde', 'hasta', 'trabajador_id', 'producto_id',
            'metodo_pago', 'usuario_id', 'total_min', 'total_max',
        ]);
    @endphp

    @if($cambioAceites->isEmpty())
        <div class="text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            {{ $hayFiltros
                ? 'No hay cambios de aceite confirmados que coincidan con los filtros.'
                : 'No hay cambios de aceite confirmados.' }}
        </div>
    @else
        <div id="cambio-aceite-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron cambios de aceite confirmados con ese criterio.
        </div>

        <x-lista-movil id="cambio-aceite-cards" :items="$cambioAceites" vista="cambio-aceite.partials.card" class="mb-4" />

        <div id="cambio-aceite-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Foto
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Fecha
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Cliente
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Trabajador
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Precio
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Total
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Pago
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Tiempo atención
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="cambio-aceite-tbody" class="bg-surface divide-y divide-main">
                    @include('cambio-aceite.partials.filas-confirmados', ['cambioAceites' => $cambioAceites])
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
