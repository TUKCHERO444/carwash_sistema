@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de clientes</h1>
            <p class="mt-1 text-sm text-secondary">Rango aplicado: <strong>{{ $etiqueta }}</strong></p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    @include('reportes.partials.filtros', ['ruta' => 'reportes.clientes'])

    @php
        $totalGastoTop = collect($topClientes)->sum('gasto');
    @endphp

    {{-- Top clientes --}}
    <div class="bg-surface rounded-lg border border-main overflow-x-auto mb-6">
        <div class="px-6 py-4 border-b border-main">
            <h2 class="text-sm font-semibold text-primary">Top clientes por gasto</h2>
            <p class="text-xs text-secondary">Lavados confirmados y cambios de aceite confirmados del rango. Vehículos: distintos atendidos. Total: S/ {{ number_format($totalGastoTop, 2) }}</p>
        </div>
        <table class="min-w-full divide-y divide-main">
            <thead class="bg-gray-50 dark:bg-slate-800/50">
                <tr>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Cliente</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Gasto</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Visitas</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Vehículos</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Lavados</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Cambio de aceite</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Visitas / mes</th>
                </tr>
            </thead>
            <tbody class="bg-surface divide-y divide-main">
                @forelse($topClientes as $fila)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-medium text-primary">{{ $fila['nombre'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($fila['gasto'], 2) }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['visitas'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['vehiculos'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['lavados'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['cambio_aceite'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ number_format($fila['visitas_por_mes'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin datos en el período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        {{-- Top vehículos --}}
        <div class="bg-surface rounded-lg border border-main overflow-x-auto">
            <div class="px-6 py-4 border-b border-main">
                <h2 class="text-sm font-semibold text-primary">Vehículos más atendidos</h2>
            </div>
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Placa</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Cliente</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Visitas</th>
                    </tr>
                </thead>
                <tbody class="bg-surface divide-y divide-main">
                    @forelse($topVehiculos as $fila)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-medium text-primary">{{ $fila['placa'] }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $fila['cliente'] }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['visitas'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin datos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Detalle frecuencias (paginación AJAX de 10 en 10) --}}
        <div class="reporte-seccion"
             data-seccion="frecuencia"
             data-url="{{ route('reportes.clientes.seccion', ['seccion' => 'frecuencia']) }}">
            <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
            <div class="reporte-seccion__contenido">
                @include('reportes.partials.clientes-frecuencia', ['filas' => $detalle])
            </div>
        </div>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection