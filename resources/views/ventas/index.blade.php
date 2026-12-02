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

    {{-- Header: título + buscador + acción principal --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Ventas</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-ventas"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('ventas.buscar') }}"
                       placeholder="Buscar por correlativo o producto…"
                       autocomplete="off"
                       aria-label="Buscar ventas"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('ventas.create') }}"
               aria-label="Nueva venta"
               data-requiere-caja
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Nueva venta
            </a>
        </div>
    </div>

    {{-- Filtros: mismo formulario que el buscador --}}
    <x-filtros-panel target="ventas-filtros-panel" clave="ventas">
<form id="ventas-filtros" method="GET" action="{{ route('ventas.index') }}"
          class="filtro-grid"
          aria-label="Filtros de ventas">
        <input type="hidden" name="q" value="{{ request('q') }}" id="ventas-q-oculto">

        <div class="flex items-center gap-2">
            <label for="ventas-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="ventas-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-hasta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Hasta</label>
            <input type="date" name="hasta" id="ventas-hasta" value="{{ request('hasta') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-usuario" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Usuario</label>
            <select name="usuario_id" id="ventas-usuario" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos los usuarios</option>
                @foreach($usuarios as $usuarioId => $usuarioNombre)
                    <option value="{{ $usuarioId }}" {{ (string) request('usuario_id') === (string) $usuarioId ? 'selected' : '' }}>
                        {{ $usuarioNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-metodo" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Pago</label>
            <select name="metodo_pago" id="ventas-metodo" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos los métodos</option>
                @foreach($metodosPago as $metodoCodigo => $metodoNombre)
                    <option value="{{ $metodoCodigo }}" {{ request('metodo_pago') === $metodoCodigo ? 'selected' : '' }}>
                        {{ $metodoNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-con" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Devolución</label>
            <select name="con" id="ventas-con" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todas</option>
                <option value="devolucion" {{ request('con') === 'devolucion' ? 'selected' : '' }}>Con devolución</option>
                <option value="devuelta_total" {{ request('con') === 'devuelta_total' ? 'selected' : '' }}>Devuelta total</option>
                <option value="sin_devolucion" {{ request('con') === 'sin_devolucion' ? 'selected' : '' }}>Sin devolución</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-total-min" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Total mín.</label>
            <input type="number" name="total_min" id="ventas-total-min" value="{{ request('total_min') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-total-max" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Total máx.</label>
            <input type="number" name="total_max" id="ventas-total-max" value="{{ request('total_max') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
        </div>

        <div class="flex items-center gap-2">
            <label for="ventas-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="ventas-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="recientes" {{ request('orden', 'recientes') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                <option value="antiguos" {{ request('orden') === 'antiguos' ? 'selected' : '' }}>Más antiguos</option>
                <option value="total_desc" {{ request('orden') === 'total_desc' ? 'selected' : '' }}>Total mayor</option>
                <option value="total_asc" {{ request('orden') === 'total_asc' ? 'selected' : '' }}>Total menor</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('ventas.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="ventas-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'desde', 'hasta', 'usuario_id', 'metodo_pago', 'con', 'total_min', 'total_max']);
    @endphp

    {{-- Table or empty state --}}
    @if($ventas->isEmpty())
        <div class="text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            {{ $hayFiltros
                ? 'No hay ventas que coincidan con los filtros.'
                : 'No hay ventas registradas.' }}
        </div>
    @else
        <div id="ventas-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            No se encontraron ventas con ese criterio.
        </div>

        <x-lista-movil id="ventas-cards" :items="$ventas" vista="ventas.partials.card" class="mb-4" />

        <div id="ventas-table-wrapper" class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Correlativo
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Fecha
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Usuario
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Subtotal
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Total
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Pago
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="ventas-tbody" class="bg-surface divide-y divide-main">
                    @include('ventas.partials.filas', ['ventas' => $ventas])
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="ventas-pagination" class="mt-4">
            {{ $ventas->links() }}
        </div>
    @endif

</div>

@vite('resources/js/ventas/index.js')
@endsection
