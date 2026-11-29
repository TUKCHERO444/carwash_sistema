@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de kardex</h1>
            <p class="mt-1 text-sm text-secondary">Rango aplicado: <strong>{{ $etiqueta }}</strong></p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    @push('filtros-reporte')
        <div>
            <label for="producto_id" class="label-main mb-1 inline-block">Producto</label>
            <select id="producto_id" name="producto_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($productos as $producto)
                    <option value="{{ $producto->id }}" @selected(request('producto_id') == $producto->id)>{{ $producto->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tipo" class="label-main mb-1 inline-block">Tipo</label>
            <select id="tipo" name="tipo" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                <option value="entrada" @selected(request('tipo') === 'entrada')>Entrada</option>
                <option value="salida" @selected(request('tipo') === 'salida')>Salida</option>
            </select>
        </div>
    @endpush
    @include('reportes.partials.filtros', ['ruta' => 'reportes.kardex'])

    {{-- Agregado por producto: sección con paginación AJAX de 10 en 10 --}}
    <div class="reporte-seccion mb-6"
         data-seccion="agregado"
         data-url="{{ route('reportes.kardex.seccion', ['seccion' => 'agregado']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.kardex-agregado', ['filas' => $agregado])
        </div>
    </div>

    {{-- Detalle: sección con paginación AJAX de 10 en 10 --}}
    <div class="reporte-seccion"
         data-seccion="detalle"
         data-url="{{ route('reportes.kardex.seccion', ['seccion' => 'detalle']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.kardex-detalle', ['filas' => $detalle])
        </div>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection