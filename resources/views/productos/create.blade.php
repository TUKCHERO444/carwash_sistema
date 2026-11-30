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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Crear producto</h1>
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
        <form id="form-producto" action="{{ route('productos.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- Nombre --}}
            <div class="mb-5">
                <label for="nombre" class="label-main mb-1">
                    Nombre <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre') }}"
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
                    value="{{ old('descripcion') }}"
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

            {{-- Categoría (create) --}}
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
                        <option value="{{ $cat->id }}" {{ old('categoria_id') == $cat->id ? 'selected' : '' }}>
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
                        <option value="{{ $marca->id }}" {{ old('marca_id') == $marca->id ? 'selected' : '' }}>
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
                    <option value="comercial" {{ old('destino', 'comercial') === 'comercial' ? 'selected' : '' }}>Comercialización / Operación</option>
                    <option value="consumo_interno" {{ old('destino') === 'consumo_interno' ? 'selected' : '' }}>Consumo interno</option>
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
                    value="{{ old('precio_compra') }}"
                    step="0.01"
                    min="0"
                    max="99999999.99"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('precio_compra') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="0.00"
                >
                <p class="mt-1 text-xs text-secondary">Se completa con el costo de la última compra registrada. Déjalo en 0 si aún no conoces el costo.</p>
                @error('precio_compra')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Precio Venta --}}
            @php $esConsumoInterno = old('destino', 'comercial') === 'consumo_interno'; @endphp
            <div class="mb-5">
                <label for="precio_venta" class="label-main mb-1">
                    Precio de venta
                    <span class="text-red-500 {{ $esConsumoInterno ? 'hidden' : '' }}" data-precio-venta-asterisco>*</span>
                </label>
                <input
                    type="number"
                    id="precio_venta"
                    name="precio_venta"
                    value="{{ old('precio_venta') }}"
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

            {{-- Existencia --}}
            <div class="mb-5 px-3 py-2 border rounded-lg input-main">
                <p class="text-sm text-primary">
                    El producto se crea sin existencias.
                </p>
                <p class="mt-1 text-xs text-secondary">
                    La existencia se repone con una compra, que la registra como entrada de inventario
                    en el Kardex. Para una reposición directa, usa el botón del listado de productos.
                </p>
            </div>

            {{-- Foto --}}
            <div class="mb-6">
                <label for="foto" class="label-main mb-1">
                    Foto del producto
                </label>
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

                {{-- Preview --}}
                <div id="bloque-preview" class="hidden mt-3 p-2 border border-main rounded-lg bg-gray-50 dark:bg-slate-800/50 inline-block">
                    <p class="text-[10px] uppercase font-bold text-secondary mb-1">Vista previa</p>
                    <img id="preview-foto" src="#" alt="Vista previa" class="w-32 h-32 object-cover rounded shadow-sm border border-main">
                </div>
            </div>

            {{-- Submit --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Guardar nuevo producto"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar
                </button>
                <a href="{{ route('productos.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>

@vite('resources/js/productos/create.js')
@endsection
