@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-4 sm:space-y-6">

    {{-- Header: título + buscador + volver --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-text-primary-dark shrink-0">Historial de Cajas</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-caja-historial"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('caja.historial.buscar') }}"
                       placeholder="Buscar por usuario u observación…"
                       autocomplete="off"
                       aria-label="Buscar en el historial de cajas"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('caja.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-text-primary-dark bg-white dark:bg-slate-800 border border-gray-300 dark:border-border-dark rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Volver a Caja
            </a>
        </div>
    </div>

    <x-filtros-panel target="caja-historial-filtros-panel" clave="caja-historial">
<form id="caja-historial-filtros" method="GET" action="{{ route('caja.historial') }}"
          class="filtro-grid"
          aria-label="Filtros del historial de cajas">
        <input type="hidden" name="q" value="{{ request('q') }}" id="caja-historial-q-oculto">

        <div class="flex items-center gap-2">
            <label for="caja-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="caja-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-hasta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Hasta</label>
            <input type="date" name="hasta" id="caja-hasta" value="{{ request('hasta') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-usuario" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Usuario</label>
            <select name="usuario_id" id="caja-usuario" data-auto-submit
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
            <label for="caja-diferencia" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Diferencia</label>
            <select name="diferencia" id="caja-diferencia" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="cuadrada" {{ request('diferencia') === 'cuadrada' ? 'selected' : '' }}>Cuadrada</option>
                <option value="sobrante" {{ request('diferencia') === 'sobrante' ? 'selected' : '' }}>Sobrante</option>
                <option value="faltante" {{ request('diferencia') === 'faltante' ? 'selected' : '' }}>Faltante</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-conciliacion" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Conciliación</label>
            <select name="conciliacion" id="caja-conciliacion" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todas</option>
                <option value="pendiente" {{ request('conciliacion') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                <option value="conciliada" {{ request('conciliacion') === 'conciliada' ? 'selected' : '' }}>Conciliada</option>
                <option value="no_aplica" {{ request('conciliacion') === 'no_aplica' ? 'selected' : '' }}>No aplica</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-monto-min" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Monto mín.</label>
            <input type="number" name="monto_min" id="caja-monto-min" value="{{ request('monto_min') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-monto-max" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Monto máx.</label>
            <input type="number" name="monto_max" id="caja-monto-max" value="{{ request('monto_max') }}"
                   min="0" step="0.01" placeholder="0.00"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="caja-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="caja-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="cierre_desc" {{ request('orden', 'cierre_desc') === 'cierre_desc' ? 'selected' : '' }}>Cierre más reciente</option>
                <option value="cierre_asc" {{ request('orden') === 'cierre_asc' ? 'selected' : '' }}>Cierre más antiguo</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('caja.historial') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="caja-historial-search-info" class="hidden text-sm text-secondary" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'desde', 'hasta', 'usuario_id', 'diferencia', 'conciliacion', 'monto_min', 'monto_max',
        ]);
    @endphp

    <div class="bg-surface rounded-xl shadow-sm border border-main overflow-hidden transition-colors duration-300">
        <div id="caja-historial-table-wrapper" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fecha / Usuario</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Monto Inicial</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-green-600">Ingresos</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-red-600">Egresos</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-blue-800">Balance Final</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Diferencia</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Conciliación</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody id="caja-historial-tbody" class="bg-surface divide-y divide-main">
                    @include('caja.partials.filas-historial', ['cajas' => $cajas])
                </tbody>
            </table>
        </div>

        <div id="caja-historial-no-results" class="hidden px-6 py-12 text-center text-sm text-gray-500 dark:text-text-secondary-dark">
            No se encontraron cajas con ese criterio.
        </div>

        @if($cajas->hasPages())
            <div id="caja-historial-pagination" class="px-6 py-4 border-t border-main">
                {{ $cajas->links() }}
            </div>
        @endif
    </div>

    @if($cajas->isEmpty() && $hayFiltros)
        <p class="text-center text-sm text-gray-500 dark:text-text-secondary-dark">
            No hay cajas que coincidan con los filtros.
        </p>
    @elseif($cajas->isEmpty())
        <p class="text-center text-sm text-gray-500 dark:text-text-secondary-dark">
            No hay cajas cerradas en el historial.
        </p>
    @endif

</div>

@vite('resources/js/caja/historial.js')
@endsection
