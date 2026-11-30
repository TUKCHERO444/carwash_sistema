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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar vehículo</h1>
        <a href="{{ route('vehiculos.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-surface rounded-lg border border-main p-4 sm:p-6 max-w-3xl">
        <form id="form-vehiculo" action="{{ route('vehiculos.update', $vehiculo) }}" method="POST" novalidate>
            @csrf

            <div class="mt-5 grid grid-cols-1 gap-x-4 gap-y-5 sm:grid-cols-2">
            @method('PUT')

            {{-- Placa --}}
            <div>
                <label for="placa" class="label-main mb-1">
                    Placa <span class="text-red-500">*</span>
                </label>
                <div class="flex gap-2">
                    <input
                        type="text"
                        id="placa"
                        name="placa"
                        value="{{ old('placa', $vehiculo->placa) }}"
                        maxlength="7"
                        required
                        autocomplete="off"
                        data-filter="alphanumeric"
                        data-length="7"
                        class="flex-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main uppercase
                               {{ $errors->has('placa') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        placeholder="ABC1234"
                    >
                    <button
                        type="button"
                        id="btn-consultar-placa"
                        aria-label="Consultar placa"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors whitespace-nowrap"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <span id="label-consultar-placa">Consultar placa</span>
                    </button>
                </div>
                <p class="mt-1 text-xs text-secondary">Letras y números. Máximo 7 caracteres.</p>
                @error('placa')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cliente --}}
            <div>
                <label for="dni" class="label-main mb-1">
                    DNI del cliente
                </label>
                <div class="flex gap-2">
                    <input
                        type="text"
                        id="dni"
                        name="dni"
                        value="{{ old('dni', $vehiculo->cliente->dni ?? '') }}"
                        inputmode="numeric"
                        maxlength="8"
                        data-length="8"
                        data-filter="digits"
                        data-validate-length="8"
                        autocomplete="off"
                        class="flex-1 px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                               {{ $errors->has('dni') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                        placeholder="12345678"
                    >
                    <button
                        type="button"
                        id="btn-consultar-dni"
                        aria-label="Consultar DNI"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors whitespace-nowrap"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <span id="label-consultar-dni">Consultar DNI</span>
                    </button>
                </div>
                <p id="cliente-dni-estado" class="mt-1 hidden text-xs" aria-live="polite"></p>
                <p class="mt-1 text-xs text-secondary">Busca al cliente por su DNI; si no está registrado, sus nombres se consultan en la API.</p>
                @error('dni')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Nombre del cliente --}}
            <div>
                <label for="nombre" class="label-main mb-1">
                    Nombre del cliente <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre', $vehiculo->cliente->nombre ?? '') }}"
                    required
                    maxlength="50"
                    data-length="50"
                    autocomplete="off"
                    data-filter="letters"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nombre') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Nombre del cliente"
                >
                <p class="mt-1 text-xs text-secondary">Si el DNI no está registrado, se creará un cliente con este nombre.</p>
                @error('nombre')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Teléfono del cliente --}}
            <div>
                <label for="telefono" class="label-main mb-1">
                    Teléfono <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="telefono"
                    name="telefono"
                    value="{{ old('telefono', $vehiculo->cliente->telefono ?? '') }}"
                    inputmode="numeric"
                    maxlength="9"
                    data-length="9"
                    data-filter="digits"
                    autocomplete="off"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('telefono') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="987654321"
                >
                @error('telefono')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Marca --}}
            <div>
                <label for="marca" class="label-main mb-1">
                    Marca <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="marca"
                    name="marca"
                    value="{{ old('marca', $vehiculo->marca) }}"
                    maxlength="100"
                    autocomplete="off"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('marca') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Marca del vehículo"
                >
                <p class="mt-1 text-xs text-secondary">Solo letras y números. Máximo 100 caracteres.</p>
                @error('marca')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Modelo --}}
            <div>
                <label for="modelo" class="label-main mb-1">
                    Modelo <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="modelo"
                    name="modelo"
                    value="{{ old('modelo', $vehiculo->modelo) }}"
                    maxlength="100"
                    autocomplete="off"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('modelo') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Modelo del vehículo"
                >
                <p class="mt-1 text-xs text-secondary">Solo letras y números. Máximo 100 caracteres.</p>
                @error('modelo')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Serie --}}
            <div>
                <label for="serie" class="label-main mb-1">
                    Serie <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="serie"
                    name="serie"
                    value="{{ old('serie', $vehiculo->serie) }}"
                    maxlength="100"
                    autocomplete="off"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('serie') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="N° de serie o chasis"
                >
                <p class="mt-1 text-xs text-secondary">Máximo 100 caracteres.</p>
                @error('serie')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Color --}}
            <div>
                <label for="color" class="label-main mb-1">
                    Color <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="color"
                    name="color"
                    value="{{ old('color', $vehiculo->color) }}"
                    maxlength="50"
                    autocomplete="off"
                    data-filter="letters"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('color') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="Color del vehículo"
                >
                <p class="mt-1 text-xs text-secondary">Solo letras. Máximo 50 caracteres.</p>
                @error('color')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Motor --}}
            <div class="mb-6">
                <label for="motor" class="label-main mb-1">
                    Motor <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="motor"
                    name="motor"
                    value="{{ old('motor', $vehiculo->motor) }}"
                    maxlength="100"
                    autocomplete="off"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('motor') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="N° de motor"
                >
                <p class="mt-1 text-xs text-secondary">Máximo 100 caracteres.</p>
                @error('motor')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Vin --}}
            <div class="mb-6">
                <label for="vin" class="label-main mb-1">
                    Vin <span class="text-gray-400 font-normal">(opcional)</span>
                </label>
                <input
                    type="text"
                    id="vin"
                    name="vin"
                    value="{{ old('vin', $vehiculo->vin) }}"
                    maxlength="100"
                    autocomplete="off"
                    data-filter="alphanumeric"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('vin') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                    placeholder="N° de VIN del vehículo"
                >
                <p class="mt-1 text-xs text-secondary">Máximo 100 caracteres.</p>
                @error('vin')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            </div>


            {{-- Submit --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Guardar cambios del vehículo"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar cambios
                </button>
                <a href="{{ route('vehiculos.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>
@vite('resources/js/vehiculos/validate.js')
@endsection
