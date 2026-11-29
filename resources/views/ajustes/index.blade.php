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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Ajustes de Inventario</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input type="search"
                       id="buscador-ajustes"
                       name="q"
                       value="{{ request('q') }}"
                       data-buscar-url="{{ route('ajustes.buscar') }}"
                       placeholder="Buscar por correlativo, motivo o producto…"
                       autocomplete="off"
                       aria-label="Buscar ajustes"
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark placeholder-gray-400 dark:placeholder-text-secondary-dark focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
            </div>

            <a href="{{ route('ajustes.create') }}"
               aria-label="Crear ajuste"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Nuevo ajuste
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="ajustes-filtros-panel" clave="ajustes">
<form id="ajustes-filtros" method="GET" action="{{ route('ajustes.index') }}"
          class="filtro-grid"
          aria-label="Filtros de ajustes">
        <input type="hidden" name="q" value="{{ request('q') }}" id="ajustes-q-oculto">

        <div class="flex items-center gap-2">
            <label for="ajustes-desde" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Desde</label>
            <input type="date" name="desde" id="ajustes-desde" value="{{ request('desde') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="ajustes-hasta" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Hasta</label>
            <input type="date" name="hasta" id="ajustes-hasta" value="{{ request('hasta') }}"
                   class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
        </div>

        <div class="flex items-center gap-2">
            <label for="ajustes-tipo" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Tipo</label>
            <select name="tipo" id="ajustes-tipo" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="">Todos</option>
                @foreach($tipos as $tipoValor => $tipoEtiqueta)
                    <option value="{{ $tipoValor }}" {{ request('tipo') === $tipoValor ? 'selected' : '' }}>
                        {{ $tipoEtiqueta }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="ajustes-usuario" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Usuario</label>
            <select name="usuario_id" id="ajustes-usuario" data-auto-submit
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
            <label for="ajustes-producto" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Producto</label>
            <select name="producto_id" id="ajustes-producto" data-auto-submit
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
            <label for="ajustes-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="ajustes-orden" data-auto-submit
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                <option value="recientes" {{ request('orden', 'recientes') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                <option value="antiguos" {{ request('orden') === 'antiguos' ? 'selected' : '' }}>Más antiguos</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('ajustes.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar
            </a>
        </div>
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    <p id="ajustes-search-info" class="hidden text-sm text-secondary mb-3" aria-live="polite"></p>

    @php
        $hayFiltros = request()->hasAny(['q', 'desde', 'hasta', 'tipo', 'usuario_id', 'producto_id']);
    @endphp

    @if($ajustes->isEmpty())
        <div class="text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            {{ $hayFiltros
                ? 'No hay ajustes que coincidan con los filtros.'
                : 'No hay ajustes registrados.' }}
        </div>
    @else
        <div id="ajustes-no-results" class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            No se encontraron ajustes con ese criterio.
        </div>

        <div id="ajustes-table-wrapper" class="bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Correlativo
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Tipo
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Motivo
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Usuario
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Fecha
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="ajustes-tbody" class="bg-surface divide-y divide-main">
                    @include('ajustes.partials.filas', ['ajustes' => $ajustes])
                </tbody>
            </table>
        </div>

        <div id="ajustes-pagination" class="mt-4">
            {{ $ajustes->links() }}
        </div>
    @endif

</div>

@vite('resources/js/ajustes/index.js')
@endsection
