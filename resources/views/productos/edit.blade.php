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

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar producto</h1>
        <a href="{{ route('productos.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-surface rounded-lg border border-main p-6 max-w-lg">
        <form id="form-producto" action="{{ route('productos.update', $producto) }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            {{-- Nombre --}}
            <div class="mb-5">
                <label for="nombre" class="label-main mb-1">
                    Nombre <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre', $producto->nombre) }}"
                    autocomplete="off"
                    maxlength="150"
                    data-length="150"
                    required
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nombre') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Nombre del producto"
                >
                @error('nombre')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Descripción --}}
            <div class="mb-5">
                <label for="descripcion" class="label-main mb-1">
                    Descripción
                </label>
                <input
                    type="text"
                    id="descripcion"
                    name="descripcion"
                    value="{{ old('descripcion', $producto->descripcion) }}"
                    autocomplete="off"
                    maxlength="100"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('descripcion') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Descripción del producto (letras y números)"
                >
                <p class="mt-1 text-xs text-secondary">Solo letras y números. Máximo 100 caracteres.</p>
                @error('descripcion')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Categoría (edit) --}}
            <div class="mb-5">
                <label for="categoria_id" class="label-main mb-1">
                    Categoría <span class="text-red-500">*</span>
                </label>
                <select
                    id="categoria_id"
                    name="categoria_id"
                    required
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('categoria_id') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    <option value="">Seleccione una categoría</option>
                    @foreach($categorias as $cat)
                        <option value="{{ $cat->id }}" {{ old('categoria_id', $producto->categoria_id) == $cat->id ? 'selected' : '' }}>
                            {{ $cat->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('categoria_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Marca --}}
            <div class="mb-5">
                <label for="marca_id" class="label-main mb-1">
                    Marca <span class="text-red-500">*</span>
                </label>
                <select
                    id="marca_id"
                    name="marca_id"
                    required
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('marca_id') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    <option value="">Seleccione una marca</option>
                    @foreach($marcas as $marca)
                        <option value="{{ $marca->id }}" {{ old('marca_id', $producto->marca_id) == $marca->id ? 'selected' : '' }}>
                            {{ $marca->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('marca_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Destino --}}
            <div class="mb-5">
                <label for="destino" class="label-main mb-1">
                    Destino
                </label>
                <select
                    id="destino"
                    name="destino"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('destino') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                    <option value="comercial" {{ old('destino', $producto->destino ?? 'comercial') === 'comercial' ? 'selected' : '' }}>Comercialización / Operación</option>
                    <option value="consumo_interno" {{ old('destino', $producto->destino ?? 'comercial') === 'consumo_interno' ? 'selected' : '' }}>Consumo interno</option>
                </select>
                <p class="mt-1 text-xs text-secondary">Insumos de operación interna (p. ej. shampoo de lavado). Es informativo: no bloquea ventas ni servicios.</p>
                @error('destino')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Precio Compra --}}
            <div class="mb-5">
                <label for="precio_compra" class="label-main mb-1">
                    Precio de compra
                    <span class="text-xs font-normal text-secondary">(opcional)</span>
                </label>
                <input
                    type="number"
                    id="precio_compra"
                    name="precio_compra"
                    value="{{ old('precio_compra', $producto->precio_compra) }}"
                    step="0.01"
                    min="0"
                    max="99999999.99"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('precio_compra') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="0.00"
                >
                <p class="mt-1 text-xs text-secondary">
                    Se completa con el costo de la última compra registrada. Déjalo en 0 si aún no conoces el costo.
                </p>
                @error('precio_compra')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Precio Venta --}}
            @php $esConsumoInterno = old('destino', $producto->destino ?? 'comercial') === 'consumo_interno'; @endphp
            <div class="mb-5">
                <label for="precio_venta" class="label-main mb-1">
                    Precio de venta
                    <span class="text-red-500 {{ $esConsumoInterno ? 'hidden' : '' }}" data-precio-venta-asterisco>*</span>
                </label>
                <input
                    type="number"
                    id="precio_venta"
                    name="precio_venta"
                    value="{{ $esConsumoInterno ? '' : old('precio_venta', $producto->precio_venta) }}"
                    step="0.01"
                    min="0.01"
                    max="99999999.99"
                    @required(! $esConsumoInterno)
                    @disabled($esConsumoInterno)
                    data-validate-gt="precio_compra"
                    data-validate-gt-message="El precio de venta debe ser mayor al precio de compra."
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main disabled:opacity-60 disabled:cursor-not-allowed
                           {{ $errors->has('precio_venta') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="{{ $esConsumoInterno ? '-' : '0.00' }}"
                >
                <p class="mt-1 text-xs text-secondary {{ $esConsumoInterno ? '' : 'hidden' }}" data-precio-venta-ayuda>
                    Producto de consumo interno: no lleva precio de venta.
                </p>
                @error('precio_venta')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Existencia (solo lectura) --}}
            @php
                $stockActual = (int) $producto->stock;
                $cicloInicial = (int) $producto->inventario;
                $consumido = $stockActual <= 0 ? 0 : round((($cicloInicial - $stockActual) / $cicloInicial) * 100);
                $consumido = max(0, min(100, (int) $consumido));
            @endphp
            <div class="mb-5">
                <span class="label-main mb-1 block">Existencia actual</span>

                <div class="flex items-baseline justify-between px-3 py-2 border rounded-lg input-main">
                    <span class="text-sm text-primary">{{ $stockActual }} {{ $stockActual === 1 ? 'unidad' : 'unidades' }}</span>
                    @if ($cicloInicial > 0)
                        <span class="text-xs {{ $consumido >= 75 ? 'text-red-600 dark:text-red-400 font-medium' : 'text-secondary' }}">
                            {{ $consumido }}% del ciclo consumido
                        </span>
                    @else
                        <span class="text-xs text-secondary">Sin ciclo activo</span>
                    @endif
                </div>

                @if ($cicloInicial > 0)
                    <div class="mt-2 h-1.5 w-full rounded-full bg-gray-200 dark:bg-slate-700 overflow-hidden">
                        <div class="h-full rounded-full {{ $consumido >= 75 ? 'bg-red-500' : 'bg-blue-500' }}"
                             style="width: {{ $consumido }}%"></div>
                    </div>
                @endif

                <p class="mt-2 text-xs text-secondary">
                    La existencia no se edita aquí: cambia con las operaciones de inventario
                    (compras, ventas y cambio de aceite), todas registradas en el Kardex.
                </p>
            </div>

            {{-- Foto --}}
            <div class="mb-6">
                <label class="label-main mb-2">
                    Imagen del producto
                </label>

                {{-- Imagen actual o placeholder --}}
                <div class="mb-3">
                    @if($producto->foto)
                        <div class="flex flex-col items-start gap-1">
                            <img
                                src="{{ $producto->foto_url }}"
                                alt="Imagen actual del producto"
                                class="w-32 h-32 object-cover rounded-lg border border-main"
                            >
                            <span class="text-xs text-secondary">Imagen actual</span>
                        </div>
                    @else
                        <div class="flex flex-col items-start gap-1">
                            <div class="w-32 h-32 flex items-center justify-center rounded-lg border border-main bg-gray-50 dark:bg-slate-800/50">
                                <svg class="w-10 h-10 text-gray-300 dark:text-text-secondary-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <span class="text-xs text-gray-400">Sin imagen</span>
                        </div>
                    @endif
                </div>

                {{-- Bloque nueva imagen (oculto por defecto) --}}
                <div id="bloque-nueva" class="hidden mb-3">
                    <div class="flex flex-col items-start gap-1">
                        <img
                            id="preview-nueva"
                            src=""
                            alt="Vista previa de la nueva imagen"
                            class="w-32 h-32 object-cover rounded-lg border border-blue-200 dark:border-blue-800"
                        >
                        <span class="text-xs text-secondary">Nueva imagen</span>
                    </div>
                </div>

                {{-- Input de archivo --}}
                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept="image/jpeg,image/jpg,image/png,image/webp"
                    class="w-full text-sm text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-medium file:bg-gray-100 dark:file:bg-slate-800 file:text-primary dark:file:text-text-primary-dark hover:file:bg-gray-200 dark:hover:file:bg-slate-700 transition-colors
                           {{ $errors->has('foto') ? 'border border-red-400 rounded-lg bg-red-50 dark:bg-red-900/20 p-1' : '' }}"
                >
                <p class="mt-1 text-xs text-secondary">JPG, PNG o WebP. Máximo 2 MB.</p>
                @error('foto')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Guardar cambios del producto"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar cambios
                </button>
                <a href="{{ route('productos.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>

@vite('resources/js/productos/edit.js')
@endsection
