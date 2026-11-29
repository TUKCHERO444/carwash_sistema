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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Editar método de pago</h1>
        <a href="{{ route('metodos-pago.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-surface rounded-lg border border-main p-6 max-w-lg">
        <form action="{{ route('metodos-pago.update', $metodoPago) }}" method="POST" novalidate>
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
                    value="{{ old('nombre', $metodoPago->nombre) }}"
                    autocomplete="off"
                    required
                    maxlength="50"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('nombre') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('nombre')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Código --}}
            <div class="mb-5">
                <label for="codigo" class="label-main mb-1">
                    Código <span class="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    id="codigo"
                    name="codigo"
                    value="{{ old('codigo', $metodoPago->codigo) }}"
                    autocomplete="off"
                    required
                    maxlength="30"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('codigo') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                <p class="mt-1 text-xs text-secondary">Minúsculas, números y guion bajo. No cambia tras crear.</p>
                @error('codigo')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Orden --}}
            <div class="mb-5">
                <label for="orden" class="label-main mb-1">
                    Orden
                </label>
                <input
                    type="number"
                    id="orden"
                    name="orden"
                    value="{{ old('orden', $metodoPago->orden) }}"
                    min="0"
                    step="1"
                    class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main
                           {{ $errors->has('orden') ? 'border-red-400 bg-red-50 dark:bg-red-900/20' : '' }}"
                >
                @error('orden')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Activo --}}
            <div class="mb-5">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="activo" value="1" {{ old('activo', $metodoPago->activo) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800">
                    <span class="text-sm text-secondary">Activo (visible en los formularios de pago)</span>
                </label>
            </div>

            {{-- Efectivo físico --}}
            <div class="mb-6">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="es_efectivo" value="1" {{ old('es_efectivo', $metodoPago->es_efectivo) ? 'checked' : '' }}
                           class="w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800">
                    <span class="text-sm text-secondary">Es dinero en efectivo (arqueo de caja)</span>
                </label>
                <p class="mt-1 text-xs text-secondary">Solo un método puede ser efectivo físico.</p>
            </div>

            {{-- Submit --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    aria-label="Guardar cambios del método de pago"
                    class="inline-flex items-center gap-2 px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Guardar cambios
                </button>
                <a href="{{ route('metodos-pago.index') }}"
                   class="px-5 py-2 text-sm font-medium text-gray-600 dark:text-text-secondary-dark hover:text-gray-900 dark:hover:text-text-primary-dark transition-colors">
                    Cancelar
                </a>
            </div>

        </form>
    </div>

</div>
@endsection
