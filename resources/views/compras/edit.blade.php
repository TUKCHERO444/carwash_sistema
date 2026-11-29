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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar Compra</h1>
        <a href="{{ route('compras.show', $compra) }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form container --}}
    <div class="bg-surface rounded-lg border border-main p-6">
        <form id="form-compra" action="{{ route('compras.update', $compra) }}" method="POST" novalidate>
            @csrf
            @method('PUT')

            {{-- Validation error for detalle --}}
            @error('detalle')
                <div id="detalle-error" role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-400 text-sm text-red-600">
                    {{ $message }}
                </div>
            @enderror

            {{-- ── Proveedor (búsqueda dinámica) ── --}}
            <div class="mb-5">
                <label for="buscar-proveedor" class="label-main mb-1">
                    Proveedor <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="buscar-proveedor"
                        name="buscar-proveedor"
                        autocomplete="off"
                        placeholder="Escribe la razón social o RUC del proveedor..."
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has('proveedor_id') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        value="{{ old('proveedor_id') ? ($proveedores->firstWhere('id', old('proveedor_id')) ? $proveedores->firstWhere('id', old('proveedor_id'))->razon_social.' ('.$proveedores->firstWhere('id', old('proveedor_id'))->ruc.')' : '') : ($compra->proveedor ? $compra->proveedor->razon_social.' ('.$compra->proveedor->ruc.')' : '') }}">
                    <input type="hidden" id="proveedor_id" name="proveedor_id" value="{{ old('proveedor_id', $compra->proveedor_id) }}">
                    <div id="resultados-proveedores"
                         class="hidden absolute z-10 w-full mt-1 bg-surface border border-main rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    </div>
                </div>
                @error('proveedor_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Fecha y documento ── --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                <div>
                    <label for="fecha" class="label-main mb-1">
                        Fecha de recepción <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="date"
                        id="fecha"
                        name="fecha"
                        value="{{ old('fecha', $compra->fecha->format('Y-m-d')) }}"
                        readonly
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50 cursor-not-allowed"
                        {{ $errors->has('fecha') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}>
                    @error('fecha')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="tipo_documento" class="label-main mb-1">
                        Tipo de Documento <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="tipo_documento"
                        name="tipo_documento"
                        required
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has('tipo_documento') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}">
                        <option value="">Seleccione...</option>
                        <option value="Factura" {{ old('tipo_documento', $compra->tipo_documento) === 'Factura' ? 'selected' : '' }}>Factura</option>
                        <option value="Boleta" {{ old('tipo_documento', $compra->tipo_documento) === 'Boleta' ? 'selected' : '' }}>Boleta</option>
                        <option value="Ticket" {{ old('tipo_documento', $compra->tipo_documento) === 'Ticket' ? 'selected' : '' }}>Ticket</option>
                        <option value="Nota de venta" {{ old('tipo_documento', $compra->tipo_documento) === 'Nota de venta' ? 'selected' : '' }}>Nota de venta</option>
                        <option value="Guia de remision" {{ old('tipo_documento', $compra->tipo_documento) === 'Guia de remision' ? 'selected' : '' }}>Guía de remisión</option>
                        <option value="Otros" {{ old('tipo_documento', $compra->tipo_documento) === 'Otros' ? 'selected' : '' }}>Otros</option>
                    </select>
                    @error('tipo_documento')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                <div>
                    <label for="numero_documento" class="label-main mb-1">
                        Nº Documento <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="numero_documento"
                        name="numero_documento"
                        value="{{ old('numero_documento', $compra->numero_documento) }}"
                        maxlength="50"
                        autocomplete="off"
                        required
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has('numero_documento') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        placeholder="F001-000123">
                    @error('numero_documento')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- ── Observaciones ── --}}
            <div class="mb-5">
                <label for="observaciones" class="label-main mb-1">
                    Observaciones <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <textarea
                    id="observaciones"
                    name="observaciones"
                    rows="2"
                    maxlength="500"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('observaciones') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Notas adicionales sobre la compra...">{{ old('observaciones', $compra->observaciones) }}</textarea>
                @error('observaciones')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Detalle de productos (líneas dinámicas) ── --}}
            <div class="mb-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between mb-3">
                    <label for="buscar-producto-detalle" class="label-main mb-0">
                        Detalle de productos <span class="text-red-500">*</span>
                    </label>
                    <button type="button" id="btn-agregar-linea"
                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-medium rounded-lg hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Agregar producto
                    </button>
                </div>

                {{-- Buscador único de productos. El panel de resultados se monta
                     en <body> con position:fixed, así el overflow-x-auto de la
                     tabla ya no lo recorta. --}}
                <div class="relative mb-1">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-secondary">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                    </span>
                    <input
                        type="text"
                        id="buscar-producto-detalle"
                        role="combobox"
                        aria-expanded="false"
                        aria-controls="resultados-producto-detalle"
                        aria-autocomplete="list"
                        autocomplete="off"
                        data-buscar-url="{{ route('compras.buscar-productos') }}"
                        placeholder="Busca el producto por nombre..."
                        class="w-full pl-9 pr-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
                    <div id="resultados-producto-detalle"
                         role="listbox"
                         aria-label="Productos encontrados"
                         class="hidden w-full bg-surface border border-main rounded-lg shadow-lg overflow-y-auto">
                    </div>
                </div>
                <p id="estado-buscar-producto"
                   role="status"
                   data-ayuda="Escribe al menos 2 caracteres. Usa ↑ ↓ para navegar y Enter para agregar."
                   class="mb-3 text-xs text-secondary">
                    Escribe al menos 2 caracteres. Usa ↑ ↓ para navegar y Enter para agregar.
                </p>

                <div class="overflow-x-auto">
                    <table id="tabla-detalle"
                           data-validate-table
                           data-validate-min-rows="1"
                           data-validate-error-id="error-detalle"
                           class="min-w-full divide-y divide-main">
                        <thead class="bg-gray-50 dark:bg-slate-800/50">
                            <tr>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Producto
                                </th>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Destino
                                </th>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Cantidad
                                </th>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Costo Unit.
                                </th>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Subtotal
                                </th>
                                <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                    Eliminar
                                </th>
                            </tr>
                        </thead>
                        <tbody id="tbody-detalle" class="bg-surface divide-y divide-main">
                            {{-- Filas renderizadas por JS --}}
                        </tbody>
                    </table>
                </div>
                <p id="error-detalle" class="hidden mt-2 text-xs text-red-600 dark:text-red-400"></p>
            </div>

            {{-- ── Totales (solo lectura, calculados en JS y servidor) ── --}}
            <div class="mb-6 max-w-sm space-y-4">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="subtotal" class="label-main mb-1">Subtotal</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                            <input
                                type="number"
                                id="subtotal"
                                name="subtotal"
                                step="0.01"
                                readonly
                                class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50"
                                value="0.00">
                        </div>
                    </div>
                    <div>
                        <label for="total" class="label-main mb-1">Total</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                            <input
                                type="number"
                                id="total"
                                name="total"
                                step="0.01"
                                readonly
                                class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50 font-medium"
                                value="0.00">
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Buttons ── --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Actualizar compra"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Actualizar
                </button>
                <a href="{{ route('compras.show', $compra) }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

{{-- Hidden inputs para inicializar líneas existentes en el borrador --}}
            @if($compra->detalles->count() > 0)
                @foreach($compra->detalles as $idx => $detalle)
                    <input type="hidden" name="detalle[{{ $idx }}][producto_id]" value="{{ $detalle->producto_id }}" class="compra-hidden">
                    <input type="hidden" name="detalle[{{ $idx }}][cantidad]" value="{{ $detalle->cantidad }}" class="compra-hidden">
                    <input type="hidden" name="detalle[{{ $idx }}][costo_unitario]" value="{{ $detalle->costo_unitario }}" class="compra-hidden">
                    <input type="hidden" name="detalle[{{ $idx }}][subtotal]" value="{{ $detalle->subtotal }}" class="compra-hidden">
                    @if($detalle->destino)
                        <input type="hidden" name="detalle[{{ $idx }}][destino]" value="{{ $detalle->destino }}" class="compra-hidden">
                    @endif
                @endforeach
            @endif

        </form>
    </div>

    {{-- Data para el JS (productos activos, destinos y detalle antiguo) --}}
    <script>
        window.productos = @json($productos ?? []);
        window.destinos = @json(\App\Models\Producto::DESTINOS);
        window.oldDetalle = @json(old('detalle', []));
    </script>
</div>
@vite(['resources/js/compras/edit.js', 'resources/js/compras/buscar-proveedores.js', 'resources/js/compras/productos-picker.js'])
@endsection