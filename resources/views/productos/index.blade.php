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

    {{-- Header: título + buscador + botón nuevo --}}
    <div class="flex flex-col gap-3 mb-6 sm:flex-row sm:items-center sm:justify-between">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark shrink-0">Productos</h1>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3 w-full sm:w-auto">
            {{-- Buscador dinámico --}}
            <div class="relative w-full sm:w-64 md:w-72">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400 dark:text-text-secondary-dark">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/>
                    </svg>
                </span>
                <input
                    type="search"
                    id="buscador-productos"
                    name="q"
                    value="{{ request('q') }}"
                    data-buscar-url="{{ route('productos.buscar') }}"
                    placeholder="Buscar por nombre o descripción…"
                    autocomplete="off"
                    aria-label="Buscar productos por nombre o descripción"
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-300 dark:border-border-dark
                           bg-white dark:bg-slate-800 text-gray-900 dark:text-text-primary-dark
                           placeholder-gray-400 dark:placeholder-text-secondary-dark
                           focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent
                           transition-colors"
                >
            </div>

            {{-- Botón nuevo producto --}}
            <a href="{{ route('productos.create') }}"
               aria-label="Crear producto"
               class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Crear producto
            </a>
        </div>
    </div>

    {{-- Indicador de resultados de búsqueda --}}
    <p id="productos-search-info" class="hidden text-sm text-secondary mb-3"></p>

    {{-- Filtros del listado: una fila de combos generados desde los catálogos
         (categorías de la BD, estados, destinos y estados de stock del modelo). --}}
    <x-filtros-panel target="productos-filtros-panel" clave="productos">
    <form id="productos-filtros" method="GET" action="{{ route('productos.index') }}"
          class="filtro-grid"
          aria-label="Filtros de productos">
        <div class="flex items-center gap-2">
            <label for="filtro-categoria" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Categoría</label>
            <select name="categoria_id" id="filtro-categoria" data-auto-submit
                    aria-label="Filtrar por categoría"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todas las categorías</option>
                @foreach($categorias as $categoriaId => $categoriaNombre)
                    <option value="{{ $categoriaId }}" {{ (string) request('categoria_id') === (string) $categoriaId ? 'selected' : '' }}>
                        {{ $categoriaNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-estado" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Estado</label>
            <select name="estado" id="filtro-estado" data-auto-submit
                    aria-label="Filtrar por estado"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos los estados</option>
                @foreach($estados as $estadoValor => $estadoEtiqueta)
                    <option value="{{ $estadoValor }}" {{ request('estado') === (string) $estadoValor ? 'selected' : '' }}>
                        {{ $estadoEtiqueta }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-destino" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Destino</label>
            <select name="destino" id="filtro-destino" data-auto-submit
                    aria-label="Filtrar por destino"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos los destinos</option>
                @foreach($destinos as $destinoValor => $destinoEtiqueta)
                    <option value="{{ $destinoValor }}" {{ request('destino') === (string) $destinoValor ? 'selected' : '' }}>
                        {{ $destinoEtiqueta }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-stock" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Stock</label>
            <select name="stock" id="filtro-stock" data-auto-submit
                    aria-label="Filtrar por cantidad de stock"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todo el stock</option>
                @foreach($filtrosStock as $stockValor => $stockEtiqueta)
                    <option value="{{ $stockValor }}" {{ request('stock') === (string) $stockValor ? 'selected' : '' }}>
                        {{ $stockEtiqueta }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-marca" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Marca</label>
            <select name="marca_id" id="filtro-marca" data-auto-submit
                    aria-label="Filtrar por marca"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todas las marcas</option>
                @foreach($marcas as $marcaId => $marcaNombre)
                    <option value="{{ $marcaId }}" {{ (string) request('marca_id') === (string) $marcaId ? 'selected' : '' }}>
                        {{ $marcaNombre }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-foto" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Foto</label>
            <select name="foto" id="filtro-foto" data-auto-submit
                    aria-label="Filtrar por foto"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todas</option>
                <option value="con_foto" {{ request('foto') === 'con_foto' ? 'selected' : '' }}>Con foto</option>
                <option value="sin_foto" {{ request('foto') === 'sin_foto' ? 'selected' : '' }}>Sin foto</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-precio" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Precio</label>
            <select name="precio_incoherente" id="filtro-precio" data-auto-submit
                    aria-label="Filtrar por precio incoherente"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="">Todos</option>
                <option value="1" {{ request('precio_incoherente') === '1' ? 'selected' : '' }}>Precio incoherente</option>
                <option value="coherente" {{ request('precio_incoherente') === 'coherente' ? 'selected' : '' }}>Precio coherente</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            <label for="filtro-orden" class="text-sm font-medium text-gray-700 dark:text-text-secondary-dark shrink-0">Orden</label>
            <select name="orden" id="filtro-orden" data-auto-submit
                    aria-label="Ordenar productos"
                    class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors">
                <option value="nombre_asc" {{ request('orden', 'nombre_asc') === 'nombre_asc' ? 'selected' : '' }}>Nombre A-Z</option>
                <option value="nombre_desc" {{ request('orden') === 'nombre_desc' ? 'selected' : '' }}>Nombre Z-A</option>
                <option value="stock_asc" {{ request('orden') === 'stock_asc' ? 'selected' : '' }}>Menor stock</option>
                <option value="stock_desc" {{ request('orden') === 'stock_desc' ? 'selected' : '' }}>Mayor stock</option>
                <option value="precio_asc" {{ request('orden') === 'precio_asc' ? 'selected' : '' }}>Menor precio</option>
                <option value="precio_desc" {{ request('orden') === 'precio_desc' ? 'selected' : '' }}>Mayor precio</option>
            </select>
        </div>

        <div class="filtro-acciones">
            <button type="submit"
                    class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                Filtrar
            </button>
            <a href="{{ route('productos.index') }}"
               class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                Limpiar filtros
            </a>
        </div>

        <input type="hidden" name="q" value="{{ request('q') }}" id="productos-q-oculto">
    </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    {{-- Estado vacío sin búsqueda --}}
    @if($productos->isEmpty())
        <div id="productos-empty-state" class="text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            {{ request()->hasAny(['q', 'categoria_id', 'marca_id', 'estado', 'destino', 'stock', 'foto', 'precio_incoherente'])
                ? 'No hay productos que coincidan con los filtros.'
                : 'No hay productos registrados.' }}
        </div>
    @else
        {{-- Estado vacío de búsqueda (oculto por defecto) --}}
        <div id="productos-no-results"
             class="hidden text-center py-12 text-gray-500 dark:text-text-secondary-dark text-sm">
            <svg class="w-12 h-12 mx-auto mb-3 text-gray-300 dark:text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                      d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            No se encontraron productos con ese nombre.
        </div>

        <x-lista-movil id="productos-cards"
                       :items="$productos"
                       vista="productos.partials.card"
                       mensaje="No hay productos registrados."
                       class="mb-4" />

        <div id="productos-table-wrapper"
             class="max-md:hidden bg-surface rounded-lg border border-main overflow-x-auto transition-colors duration-300">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Foto
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Nombre
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Descripción
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Categoría
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Marca
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Destino
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Precio Compra
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Precio Venta
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Stock
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Activo
                        </th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                            Acciones
                        </th>
                    </tr>
                </thead>
                <tbody id="productos-tbody" class="bg-surface divide-y divide-main">
                    @foreach($productos as $producto)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            {{-- Foto / miniatura --}}
                            <td class="px-3 py-4 md:px-4 md:py-6 whitespace-nowrap">
                                @if($producto->foto)
                                    <img src="{{ $producto->foto_url }}"
                                         alt="Foto de {{ $producto->nombre }}"
                                         class="w-10 h-10 object-cover rounded border border-gray-200 dark:border-border-dark cursor-pointer viewer-thumbnail hover:opacity-80 transition-opacity">

                                @else
                                    <div class="w-10 h-10 rounded border border-main bg-gray-100 dark:bg-slate-800 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                @endif
                            </td>

                            {{-- Nombre --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $producto->nombre }}
                            </td>

                            {{-- Descripción --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $producto->descripcion ?? '—' }}
                            </td>

                            {{-- Categoría --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $producto->categoria->nombre ?? '—' }}
                            </td>

                            {{-- Marca --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $producto->marca?->nombre ?? '—' }}
                            </td>

                            {{-- Destino --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ ($producto->destino ?? 'comercial') === 'consumo_interno' ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' : 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' }}">
                                    {{ \App\Models\Producto::etiquetaDestino($producto->destino ?? 'comercial') }}
                                </span>
                            </td>

                            {{-- Precio Compra --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                S/ {{ number_format($producto->precio_compra, 2) }}
                            </td>

                            {{-- Precio Venta --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                <span class="flex items-center gap-1.5">
                                    @if(is_null($producto->precio_venta))
                                        -
                                    @else
                                        S/ {{ number_format($producto->precio_venta, 2) }}
                                        @if($producto->precio_incoherente)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold uppercase tracking-wide bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400"
                                                  title="Precio de compra superior al precio de venta">
                                                Incoherente
                                            </span>
                                        @endif
                                    @endif
                                </span>
                            </td>

                            {{-- Stock --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm"
                                data-stock-value="{{ $producto->id }}">
                                <span data-stock-display
                                      class="{{ $producto->estaAgotado() || $producto->esta_en_alerta ? 'text-red-700 dark:text-red-400 font-medium' : 'text-gray-700 dark:text-text-secondary-dark' }}">
                                    {{ $producto->stock }}
                                </span>
                                @if($producto->estaAgotado())
                                    <span data-stock-badge
                                          class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-600 dark:bg-red-900/60 text-white dark:text-red-300">
                                        Sin stock
                                    </span>
                                @elseif($producto->esta_en_alerta)
                                    <span data-stock-badge
                                          class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase tracking-wide bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
                                        Stock bajo
                                    </span>
                                @endif
                            </td>

                            {{-- Activo badge --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <span data-badge
                                      data-producto-id="{{ $producto->id }}"
                                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $producto->activo ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                                    {{ $producto->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>

                            {{-- Acciones --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm flex items-center gap-2">
                                <a href="{{ route('productos.edit', $producto) }}"
                                   aria-label="Editar producto {{ $producto->nombre }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Editar
                                </a>

                                <button type="button"
                                        data-toggle-status
                                        data-url="{{ route('productos.toggleStatus', $producto) }}"
                                        data-nombre="{{ $producto->nombre }}"
                                        data-tipo="producto"
                                        aria-label="{{ $producto->activo ? 'Inactivar' : 'Activar' }} producto {{ $producto->nombre }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors
                                               {{ $producto->activo
                                                    ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 hover:bg-yellow-200 dark:hover:bg-yellow-900/50'
                                                    : 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400 hover:bg-green-200 dark:hover:bg-green-900/50' }}">
                                    {{ $producto->activo ? 'Inactivar' : 'Activar' }}
                                </button>

                                <button
                                    type="button"
                                    data-stock-btn
                                    data-producto-id="{{ $producto->id }}"
                                    data-producto-nombre="{{ $producto->nombre }}"
                                    data-producto-stock="{{ $producto->stock }}"
                                    data-producto-inventario="{{ $producto->inventario }}"
                                    data-update-url="{{ route('productos.updateStock', $producto) }}"
                                    aria-label="Actualizar stock de {{ $producto->nombre }}"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-400 text-xs font-medium rounded-lg hover:bg-teal-200 dark:hover:bg-teal-900/50 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M4 7v10c0 1.1.9 2 2 2h12a2 2 0 002-2V7M4 7h16M4 7l2-3h12l2 3"/>
                                    </svg>
                                    Stock
                                </button>

                                <form method="POST" action="{{ route('productos.destroy', $producto) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Eliminar producto {{ $producto->nombre }}"
                                            data-confirm="¿Estás seguro de que deseas eliminar este producto?"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div id="productos-pagination" class="mt-4">
            {{ $productos->links() }}
        </div>
    @endif

</div>


@vite('resources/js/productos/index.js')

{{-- Stock Update Modal --}}
<x-modal id="stock-modal" title="Actualizar stock" maxWidth="sm">
    <div class="px-6 pb-4 sm:pb-6">
        <p id="stock-modal-nombre" class="text-sm text-secondary mb-4"></p>

        {{-- Advertencia: reposición provisional --}}
        <div class="mb-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-yellow-600 dark:text-yellow-400 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                </svg>
                <p class="text-xs text-yellow-800 dark:text-yellow-200">
                    <span class="font-medium">Reposición provisional:</span> esta acción ajusta el stock directamente sin generar compra ni entrada en Kardex. El abastecimiento formal se gestiona en el módulo <a href="{{ route('compras.index') }}" class="underline hover:text-yellow-700">Compras</a>.
                </p>
            </div>
        </div>

        <div class="mb-4 p-3 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
            <span class="text-xs text-secondary">Stock actual</span>
            <p id="stock-modal-stock-actual" class="text-2xl font-bold text-primary"></p>
        </div>

        <form id="stock-modal-form" novalidate>
            @csrf
            <input type="hidden" id="stock-modal-producto-id" name="producto_id">
            <input type="hidden" id="stock-modal-url" name="_url">

            <label for="stock-modal-cantidad" class="label-main mb-1">
                Cantidad adicional
            </label>
            <input type="number" id="stock-modal-cantidad" name="cantidad_adicional"
                   min="1" max="9999" step="1"
                   class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 input-main"
                   placeholder="Ej: 50">
            <p id="stock-modal-error" role="alert" class="hidden mt-1 text-xs text-red-600"></p>
        </form>
    </div>

    <x-slot:footer>
        <button type="button" id="stock-modal-submit" form="stock-modal-form"
                class="w-full sm:w-auto px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition-colors">
            Confirmar
        </button>
        <button type="button" data-modal-close
                class="mt-3 sm:mt-0 w-full sm:w-auto px-4 py-2 text-sm font-medium text-gray-700 dark:text-text-primary-dark bg-gray-100 dark:bg-slate-800 rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            Cancelar
        </button>
    </x-slot:footer>
</x-modal>
@endsection
