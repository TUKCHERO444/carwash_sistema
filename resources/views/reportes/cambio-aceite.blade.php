@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de cambio de aceite</h1>
            <p class="mt-1 text-sm text-secondary">Rango aplicado: <strong>{{ $etiqueta }}</strong></p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    @push('filtros-reporte')
        <div>
            <label for="trabajador_id" class="label-main mb-1 inline-block">Trabajador</label>
            <select id="trabajador_id" name="trabajador_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($trabajadores as $trabajador)
                    <option value="{{ $trabajador->id }}" @selected(request('trabajador_id') == $trabajador->id)>{{ $trabajador->nombre_completo }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="producto_id" class="label-main mb-1 inline-block">Producto (aceite)</label>
            <select id="producto_id" name="producto_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($productos as $producto)
                    <option value="{{ $producto->id }}" @selected(request('producto_id') == $producto->id)>{{ $producto->nombre }}</option>
                @endforeach
            </select>
        </div>
    @endpush
    @include('reportes.partials.filtros', ['ruta' => 'reportes.cambioAceite'])

    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Ingreso total</p>
            <p class="mt-2 text-2xl font-bold text-primary">S/ {{ number_format($kpis['total'], 2) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Cambios confirmados</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ number_format($kpis['operaciones']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Ticket promedio</p>
            <p class="mt-2 text-2xl font-bold text-primary">S/ {{ number_format($kpis['ticket_promedio'], 2) }}</p>
        </div>
    </div>

    {{-- Agregados: secciones con paginación AJAX de 10 en 10 --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        <div class="reporte-seccion"
             data-seccion="productos"
             data-url="{{ route('reportes.cambioAceite.seccion', ['seccion' => 'productos']) }}">
            <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
            <div class="reporte-seccion__contenido">
                @include('reportes.partials.cambio-aceite-productos', ['filas' => $porProducto])
            </div>
        </div>

        <div class="reporte-seccion"
             data-seccion="trabajadores"
             data-url="{{ route('reportes.cambioAceite.seccion', ['seccion' => 'trabajadores']) }}">
            <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
            <div class="reporte-seccion__contenido">
                @include('reportes.partials.cambio-aceite-trabajadores', ['filas' => $porTrabajador])
            </div>
        </div>
    </div>

    {{-- Detalle: sección con paginación AJAX de 10 en 10 --}}
    <div class="reporte-seccion"
         data-seccion="detalle"
         data-url="{{ route('reportes.cambioAceite.seccion', ['seccion' => 'detalle']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.cambio-aceite-detalle', ['filas' => $detalle])
        </div>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection