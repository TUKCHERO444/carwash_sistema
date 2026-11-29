@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de lavados</h1>
            <p class="mt-1 text-sm text-secondary">Rango aplicado: <strong>{{ $etiqueta }}</strong></p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    @push('filtros-reporte')
        <div>
            <label for="tipo_vehiculo_id" class="label-main mb-1 inline-block">Vehículo</label>
            <select id="tipo_vehiculo_id" name="tipo_vehiculo_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($tiposVehiculo as $tipoVehiculo)
                    <option value="{{ $tipoVehiculo->id }}" @selected(request('tipo_vehiculo_id') == $tipoVehiculo->id)>{{ $tipoVehiculo->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="servicio_id" class="label-main mb-1 inline-block">Servicio</label>
            <select id="servicio_id" name="servicio_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($servicios as $servicio)
                    <option value="{{ $servicio->id }}" @selected(request('servicio_id') == $servicio->id)>{{ $servicio->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="trabajador_id" class="label-main mb-1 inline-block">Trabajador</label>
            <select id="trabajador_id" name="trabajador_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($trabajadores as $trabajador)
                    <option value="{{ $trabajador->id }}" @selected(request('trabajador_id') == $trabajador->id)>{{ $trabajador->nombre_completo }}</option>
                @endforeach
            </select>
        </div>
    @endpush
    @include('reportes.partials.filtros', ['ruta' => 'reportes.lavados'])

    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Ingreso total</p>
            <p class="mt-2 text-2xl font-bold text-primary">S/ {{ number_format($kpis['total'], 2) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Lavados confirmados</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ number_format($kpis['operaciones']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Ticket promedio</p>
            <p class="mt-2 text-2xl font-bold text-primary">S/ {{ number_format($kpis['ticket_promedio'], 2) }}</p>
        </div>
    </div>

    {{-- Agregados: cada bloque pagina 10 filas de forma independiente. Al
         paginar, recursos/js/reportes/secciones.js reemplaza solo el contenido
         de la sección correspondiente (sin recargar la vista completa). --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
        @foreach([
            ['seccion' => 'vehiculo', 'titulo' => 'Por vehículo', 'columna' => 'Placa', 'campo' => 'placa', 'filas' => $porVehiculo],
            ['seccion' => 'servicio', 'titulo' => 'Por servicio', 'columna' => 'Nombre', 'campo' => 'nombre', 'filas' => $porServicio],
            ['seccion' => 'trabajador', 'titulo' => 'Por trabajador', 'columna' => 'Nombre', 'campo' => 'nombre', 'filas' => $porTrabajador],
        ] as $bloque)
            <div class="reporte-seccion"
                 data-seccion="{{ $bloque['seccion'] }}"
                 data-url="{{ route('reportes.lavados.seccion', ['seccion' => $bloque['seccion']]) }}">
                <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
                <div class="reporte-seccion__contenido">
                    @include('reportes.partials.lavados-agregado', $bloque)
                </div>
            </div>
        @endforeach
    </div>

    {{-- Detalle --}}
    <div class="reporte-seccion"
         data-seccion="detalle"
         data-url="{{ route('reportes.lavados.seccion', ['seccion' => 'detalle']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.lavados-detalle', ['filas' => $detalle])
        </div>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection