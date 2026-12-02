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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Nueva venta</h1>
        <a href="{{ route('ventas.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form container --}}
    <div class="bg-surface rounded-lg border border-main p-6">
        <form id="form-venta" action="{{ route('ventas.store') }}" method="POST" novalidate>
            @csrf

            {{-- Validation error for productos --}}
            @error('productos')
                <div id="productos-error" role="alert" class="mb-4 px-4 py-3 rounded-lg bg-red-50 border border-red-400 text-sm text-red-600">
                    {{ $message }}
                </div>
            @enderror

            {{-- ── Cliente ── --}}
            <div class="mb-6 rounded-lg border border-main bg-gray-50/60 dark:bg-slate-800/30 p-4 sm:p-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-primary">
                            Cliente <span class="text-red-500">*</span>
                        </h2>
                        <p class="text-xs text-secondary mt-1">
                            Busca por DNI o registra la venta con el cliente genérico.
                        </p>
                    </div>
                    <span id="cliente-badge"
                          class="hidden inline-flex w-fit items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">
                        Cliente seleccionado
                    </span>
                </div>

                <div class="mt-3 flex flex-col sm:flex-row gap-2">
                    <input
                        type="text"
                        id="cliente-dni"
                        inputmode="numeric"
                        maxlength="8"
                        autocomplete="off"
                        placeholder="DNI de 8 dígitos"
                        class="w-full sm:max-w-xs px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
                    >
                    <button type="button" id="btn-buscar-cliente"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                        Buscar
                    </button>
                    <button type="button" id="btn-cliente-generico"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 border border-main bg-surface text-secondary text-sm font-medium rounded-lg hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors">
                        Cliente genérico
                    </button>
                </div>

                <p id="cliente-estado" role="status" aria-live="polite" class="mt-2 text-xs text-secondary"></p>

                <div id="cliente-seleccionado" class="hidden mt-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 rounded-lg border border-main bg-surface px-4 py-3">
                    <div>
                        <p id="cliente-seleccionado-nombre" class="text-sm font-semibold text-primary"></p>
                        <p id="cliente-seleccionado-dni" class="text-xs text-secondary"></p>
                    </div>
                    <button type="button" id="btn-cambiar-cliente"
                            class="text-sm font-medium text-blue-700 hover:text-blue-800 dark:text-blue-400">
                        Cambiar
                    </button>
                </div>

                <div id="cliente-alta" class="hidden mt-4 rounded-lg border border-main bg-surface p-4">
                    <p class="text-sm font-semibold text-primary">El DNI no está registrado</p>
                    <p class="text-xs text-secondary mt-1">Completa los datos para registrarlo y usarlo en esta venta.</p>

                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label for="cliente-nombre" class="label-main mb-1">Nombres <span class="text-red-500">*</span></label>
                            <input type="text" id="cliente-nombre" maxlength="50" autocomplete="off"
                                   class="w-full px-3 py-2 border rounded-lg text-sm input-main">
                        </div>
                        <div>
                            <label for="cliente-apellido-paterno" class="label-main mb-1">Apellido paterno</label>
                            <input type="text" id="cliente-apellido-paterno" maxlength="50" autocomplete="off"
                                   class="w-full px-3 py-2 border rounded-lg text-sm input-main">
                        </div>
                        <div>
                            <label for="cliente-apellido-materno" class="label-main mb-1">Apellido materno</label>
                            <input type="text" id="cliente-apellido-materno" maxlength="50" autocomplete="off"
                                   class="w-full px-3 py-2 border rounded-lg text-sm input-main">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="cliente-telefono" class="label-main mb-1">Teléfono <span class="text-secondary font-normal">(opcional)</span></label>
                            <input type="text" id="cliente-telefono" maxlength="9" inputmode="numeric" autocomplete="off"
                                   class="w-full px-3 py-2 border rounded-lg text-sm input-main">
                        </div>
                    </div>

                    <p id="cliente-alta-error" class="hidden mt-2 text-xs text-red-600 dark:text-red-400"></p>

                    <div class="mt-3">
                        <button type="button" id="btn-guardar-cliente"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                            Guardar y usar
                        </button>
                    </div>
                </div>

                <input type="hidden" name="cliente_id" id="cliente_id" value="{{ old('cliente_id') }}">

                @error('cliente_id')
                    <p id="cliente-error" role="alert" class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Search section ── --}}
            <div class="mb-6">
                <label for="buscar-producto" class="label-main mb-1">
                    Buscar producto
                </label>
                <div class="relative">
                    <input
                        type="text"
                        id="buscar-producto"
                        autocomplete="off"
                        placeholder="Escribe el nombre del producto..."
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
                    >
                    <div id="resultados-busqueda"
                         class="hidden absolute z-10 w-full mt-1 bg-surface border border-main rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    </div>
                </div>
            </div>

            {{-- ── Detail table ── --}}
            <div class="mb-6 overflow-x-auto">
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
                                Cantidad
                            </th>
                            <th scope="col" class="px-3 py-4 md:px-4 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                                Precio Unit.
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
                        {{-- Rows rendered by JS --}}
                    </tbody>
                </table>
                <p id="error-detalle" class="hidden mt-2 text-xs text-red-600 dark:text-red-400"></p>
            </div>

            {{-- ── Totals section ── --}}
            <div class="mb-6 max-w-sm space-y-4">

                {{-- Subtotal (read-only) --}}
                <div>
                    <label for="subtotal" class="label-main mb-1">
                        Subtotal
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                        <input
                            type="number"
                            id="subtotal"
                            name="subtotal"
                            step="0.01"
                            max="99999999.99"
                            readonly
                            class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none input-main bg-slate-50 dark:bg-slate-800/50"
                            value="0.00"
                        >
                    </div>
                </div>

                {{-- Discount toggle --}}
                <div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input
                            type="checkbox"
                            id="toggle-descuento"
                            name="descuento_porcentaje"
                            value="1"
                            @checked(old('descuento_porcentaje'))
                            class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800"
                        >
                        <span class="text-sm text-secondary">Aplicar descuento por porcentaje</span>
                    </label>
                </div>

                {{-- Percentage field (hidden by default) --}}
                <div id="campo-porcentaje" class="hidden">
                    <label for="porcentaje" class="label-main mb-1">
                        Porcentaje de descuento (%)
                    </label>
                    <input
                        type="number"
                        id="porcentaje"
                        name="porcentaje"
                        min="0"
                        max="100"
                        step="0.01"
                        placeholder="0.00"
                        value="{{ old('porcentaje') }}"
                        class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
                    >
                    <p id="error-porcentaje" class="hidden mt-1 text-xs text-red-600">El porcentaje no puede superar 100.</p>
                </div>

                {{-- Descuento manual --}}
                <div>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="toggle-descuento-manual"
                               name="descuento_manual"
                               value="1"
                               @checked(old('descuento_manual'))
                               class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800">
                        <span class="text-sm text-secondary">Aplicar descuento manual</span>
                    </label>
                </div>

                {{-- Total (editable) --}}
                <div>
                    <label for="total" class="label-main mb-1">
                        Total <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-sm text-secondary">S/</span>
                        <input
                            type="number"
                            id="total"
                            name="total"
                            step="0.01"
                            max="99999999.99"
                            readonly
                            @error('total') aria-describedby="total-error" aria-invalid="true" @enderror
                            class="w-full pl-8 pr-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main bg-slate-50 dark:bg-slate-800/50
                                   {{ $errors->has('total') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                            value="{{ old('total', '0.00') }}"
                        >
                    </div>
                    @error('total')
                        <p id="total-error" role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                @include('pagos._form', ['metodosPago' => $metodosPago, 'metodoActual' => old('metodo_pago', 'efectivo'), 'montos' => []])
            </div>

            {{-- ── Observation field ── --}}
            <div class="mb-6">
                <label for="observacion" class="label-main mb-1">
                    Observación <span class="text-secondary font-normal">(opcional)</span>
                </label>
                <textarea
                    id="observacion"
                    name="observacion"
                    rows="3"
                    maxlength="500"
                    placeholder="Notas adicionales sobre la venta..."
                    @error('observacion') aria-describedby="observacion-error" aria-invalid="true" @enderror
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('observacion') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >{{ old('observacion') }}</textarea>
                @error('observacion')
                    <p id="observacion-error" role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- ── Submit button ── --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Registrar venta"
                    data-requiere-caja
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Registrar venta
                </button>
                <a href="{{ route('ventas.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>

@php
    $ventaClienteData = [
        'generico' => [
            'id' => $clienteGenerico->id,
            'dni' => $clienteGenerico->dni,
            'nombre' => $clienteGenerico->nombre_completo,
        ],
        'seleccionado' => $clienteSeleccionado ? [
            'id' => $clienteSeleccionado->id,
            'dni' => $clienteSeleccionado->dni,
            'nombre' => $clienteSeleccionado->nombre_completo,
            'generico' => $clienteSeleccionado->esGenerico(),
        ] : null,
        'urls' => [
            'buscar' => route('tickets.consultarDni'),
            'crear' => route('ventas.cliente.store'),
        ],
    ];
@endphp
<script>
    window.oldProductos = @json(old('productos', []));
    window.oldTotal = @json(old('total'));
    window.catalogoProductos = @json($catalogoProductos ?? []);
    window.ventaCliente = @json($ventaClienteData);
</script>
@vite('resources/js/ventas/create.js')
@if(session('error_caja'))
<x-modal id="modal-caja-cerrada" title="Caja Cerrada" open>
    <div class="px-6 pb-4 sm:pb-6">
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-900/30 sm:h-10 sm:w-10">
                <svg class="h-6 w-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <p class="text-sm text-secondary">No puedes registrar cobros porque no hay ninguna sesión de caja activa. Debes iniciar la caja primero.</p>
        </div>
    </div>
    <x-slot:footer>
        <a href="{{ route('caja.index') }}" class="w-full sm:w-auto inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 sm:ml-3 sm:text-sm">
            Ir a Caja
        </a>
        <a href="{{ route('ventas.index') }}" class="mt-3 sm:mt-0 w-full sm:w-auto inline-flex justify-center rounded-md border border-main shadow-sm px-4 py-2 bg-surface text-base font-medium text-secondary hover:bg-slate-50 dark:hover:bg-slate-700 sm:text-sm">
            Cancelar
        </a>
    </x-slot:footer>
</x-modal>
@endif

@endsection
