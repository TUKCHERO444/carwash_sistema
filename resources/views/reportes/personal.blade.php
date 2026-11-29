@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de personal</h1>
            <p class="mt-1 text-sm text-secondary">Mes consultado: <strong>{{ $resumen['mes'] }}</strong> ({{ $resumen['desde'] }} al {{ $resumen['hasta'] }})</p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    <form method="GET" action="{{ route('reportes.personal') }}"
          class="print:hidden flex flex-wrap items-end gap-3 bg-surface rounded-lg border border-main p-4 mb-6">
        <div>
            <label for="mes" class="label-main mb-1 inline-block">Mes</label>
            <input type="month" id="mes" name="mes" value="{{ $mes }}"
                   class="input-main px-3 py-2 border rounded-lg text-sm">
        </div>
        <div>
            <label for="trabajador_id" class="label-main mb-1 inline-block">Trabajador</label>
            <select id="trabajador_id" name="trabajador_id" class="input-main px-3 py-2 border rounded-lg text-sm">
                <option value="">Todos</option>
                @foreach($trabajadores as $trabajador)
                    <option value="{{ $trabajador['id'] }}" @selected(request('trabajador_id') == $trabajador['id'])>{{ $trabajador['nombre'] }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit"
                class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
            </svg>
            Filtrar
        </button>
        @if($errors->any())
            <p class="w-full text-xs text-red-600">{{ $errors->first() }}</p>
        @endif
    </form>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Trabajadores con marca</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ count($resumen['trabajadores']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Días con marcación</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ $resumen['total_dias_con_marca'] }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Total a pagar (jornales)</p>
            <p class="mt-2 text-2xl font-bold text-green-600 dark:text-green-400">S/ {{ number_format($resumen['total_pago_general'], 2) }}</p>
        </div>
    </div>

    {{-- Tabla: sección con paginación AJAX de 10 en 10 --}}
    <div class="reporte-seccion"
         data-seccion="trabajadores"
         data-url="{{ route('reportes.personal.seccion', ['seccion' => 'trabajadores']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.personal-trabajadores', ['filas' => $filas])
        </div>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection