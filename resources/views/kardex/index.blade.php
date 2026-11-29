@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header: título + buscador --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Kardex de movimientos</h1>
            <p class="text-sm text-secondary mt-1">Control de movimientos de productos y sus existencias.</p>
        </div>

        <div class="relative w-full sm:w-64 md:w-72">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                </svg>
            </span>
            <input type="search"
                   id="buscador-kardex"
                   name="q"
                   value="{{ request('q') }}"
                   data-buscar-url="{{ route('kardex.buscar') }}"
                   placeholder="Buscar por producto u origen…"
                   autocomplete="off"
                   aria-label="Buscar en el Kardex"
                   class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="kardex-filtros-panel" clave="kardex">
<form id="kardex-filtros" method="GET" action="{{ route('kardex.index') }}"
          class="filtro-grid"
          aria-label="Filtros del Kardex">
        <input type="hidden" name="q" value="{{ request('q') }}" id="kardex-q-oculto">

        <div>
            <label for="kardex-producto" class="block text-xs font-medium text-secondary mb-1">Producto</label>
            <select name="producto_id" id="kardex-producto" data-auto-submit
                    class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
                <option value="">Todos</option>
                @foreach($productos as $productoId => $productoNombre)
                    <option value="{{ $productoId }}" @selected((string) ($filtros['producto_id'] ?? '') === (string) $productoId)>
                        {{ $productoNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="kardex-tipo" class="block text-xs font-medium text-secondary mb-1">Tipo</label>
            <select name="tipo" id="kardex-tipo" data-auto-submit
                    class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
                <option value="">Todos</option>
                <option value="entrada" @selected(($filtros['tipo'] ?? '') === 'entrada')>Entrada</option>
                <option value="salida" @selected(($filtros['tipo'] ?? '') === 'salida')>Salida</option>
            </select>
        </div>

        <div>
            <label for="kardex-fuente" class="block text-xs font-medium text-secondary mb-1">Fuente</label>
            <select name="fuente" id="kardex-fuente" data-auto-submit
                    class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
                <option value="">Todas</option>
                @foreach($fuentes as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(($filtros['fuente'] ?? '') === $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="kardex-usuario" class="block text-xs font-medium text-secondary mb-1">Usuario</label>
            <select name="usuario_id" id="kardex-usuario" data-auto-submit
                    class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
                <option value="">Todos</option>
                @foreach($usuarios as $usuarioId => $usuarioNombre)
                    <option value="{{ $usuarioId }}" @selected((string) ($filtros['usuario_id'] ?? '') === (string) $usuarioId)>
                        {{ $usuarioNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="kardex-origen" class="block text-xs font-medium text-secondary mb-1">Origen</label>
            <input type="text" name="origen_id" id="kardex-origen" value="{{ $filtros['origen_id'] ?? '' }}"
                   placeholder="VTA-0001, AJU-0001 o placa"
                   class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
        </div>

        <div>
            <label for="kardex-desde" class="block text-xs font-medium text-secondary mb-1">Desde</label>
            <input type="date" name="desde" id="kardex-desde" value="{{ $filtros['desde'] ?? '' }}"
                   class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
        </div>

        <div>
            <label for="kardex-hasta" class="block text-xs font-medium text-secondary mb-1">Hasta</label>
            <input type="date" name="hasta" id="kardex-hasta" value="{{ $filtros['hasta'] ?? '' }}"
                   class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
        </div>

        <div>
            <label for="kardex-orden" class="block text-xs font-medium text-secondary mb-1">Orden</label>
            <select name="orden" id="kardex-orden" data-auto-submit
                    class="w-full rounded-lg border border-main bg-surface text-sm px-3 py-2">
                <option value="fecha_desc" @selected(($filtros['orden'] ?? 'fecha_desc') === 'fecha_desc')>Más reciente</option>
                <option value="fecha_asc" @selected(($filtros['orden'] ?? '') === 'fecha_asc')>Más antiguo</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('kardex.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="kardex-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny([
            'q', 'producto_id', 'tipo', 'fuente', 'origen_id',
            'usuario_id', 'desde', 'hasta',
        ]);
    @endphp

    @if($movimientos->isEmpty())
        <div class="text-center py-12 text-gray-500 text-sm">
            {{ $hayFiltros
                ? 'No hay movimientos que coincidan con los filtros.'
                : 'No hay movimientos registrados.' }}
        </div>
    @else
        <div id="kardex-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron movimientos con ese criterio.
        </div>

        <div id="kardex-table-wrapper" class="bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fecha / hora</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Producto</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Tipo</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Cantidad</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Stock antes</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Stock después</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fuente</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Origen</th>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Usuario</th>
                    </tr>
                </thead>
                <tbody id="kardex-tbody" class="bg-surface divide-y divide-main">
                    @include('kardex.partials.filas', ['movimientos' => $movimientos])
                </tbody>
            </table>
        </div>

        <div id="kardex-pagination" class="mt-4">
            {{ $movimientos->links() }}
        </div>
    @endif

</div>

@vite('resources/js/kardex/index.js')
@endsection
