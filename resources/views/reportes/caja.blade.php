@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6 sm:gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Reporte de caja</h1>
            <p class="mt-1 text-sm text-secondary">Cajas cerradas con fecha de cierre en: <strong>{{ $etiqueta }}</strong></p>
        </div>
        @include('reportes.partials.acciones')
    </div>

    {{-- Filtros --}}
    @include('reportes.partials.filtros', ['ruta' => 'reportes.caja'])

    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Cajas cerradas</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ number_format($kpis['cajas']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Ingresos</p>
            <p class="mt-2 text-2xl font-bold text-green-600 dark:text-green-400">S/ {{ number_format($kpis['ingresos'], 2) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Egresos operativos</p>
            <p class="mt-2 text-2xl font-bold text-red-600 dark:text-red-400">S/ {{ number_format($kpis['egresos_operativos'], 2) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Devoluciones</p>
            <p class="mt-2 text-2xl font-bold text-amber-600 dark:text-amber-400">S/ {{ number_format($kpis['devoluciones'], 2) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Saldo neto</p>
            <p class="mt-2 text-2xl font-bold text-primary">S/ {{ number_format($kpis['saldo_neto'], 2) }}</p>
        </div>
    </div>

    {{-- KPIs de arqueo --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Cajas con faltante</p>
            <p class="mt-2 text-2xl font-bold text-red-600 dark:text-red-400">{{ number_format($kpis['faltantes']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Cajas con sobrante</p>
            <p class="mt-2 text-2xl font-bold text-green-600 dark:text-green-400">{{ number_format($kpis['sobrantes']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Cajas cuadradas</p>
            <p class="mt-2 text-2xl font-bold text-primary">{{ number_format($kpis['cuadradas']) }}</p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Diferencia neta</p>
            <p class="mt-2 text-2xl font-bold {{ $kpis['diferencia_neta'] < 0 ? 'text-red-600 dark:text-red-400' : ($kpis['diferencia_neta'] > 0 ? 'text-green-600 dark:text-green-400' : 'text-primary') }}">
                S/ {{ number_format($kpis['diferencia_neta'], 2) }}
            </p>
        </div>
        <div class="bg-surface rounded-lg border border-main p-5">
            <p class="text-xs font-medium text-secondary uppercase tracking-wider">Pendientes de conciliar</p>
            <p class="mt-2 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($kpis['pendientes_conciliacion']) }}</p>
        </div>
    </div>

    {{-- Detalle de cajas: sección con paginación AJAX de 10 en 10 --}}
    <div class="reporte-seccion mb-6"
         data-seccion="balance"
         data-url="{{ route('reportes.caja.seccion', ['seccion' => 'balance']) }}">
        <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
        <div class="reporte-seccion__contenido">
            @include('reportes.partials.caja-balance', ['filas' => $detalle])
        </div>
    </div>

    {{-- Egresos --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
        <div class="bg-surface rounded-lg border border-main overflow-x-auto">
            <div class="px-6 py-4 border-b border-main">
                <h2 class="text-sm font-semibold text-primary">Egresos por categoría</h2>
            </div>
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Categoría</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Cantidad</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Total</th>
                    </tr>
                </thead>
                <tbody class="bg-surface divide-y divide-main">
                    @forelse($egresosPorCategoria as $fila)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $fila['etiqueta'] }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['cantidad'] }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($fila['total'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin egresos en el período.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="reporte-seccion"
             data-seccion="egresos"
             data-url="{{ route('reportes.caja.seccion', ['seccion' => 'egresos']) }}">
            <p class="reporte-seccion__error hidden mb-2 text-xs text-red-600 dark:text-red-400" role="alert"></p>
            <div class="reporte-seccion__contenido">
                @include('reportes.partials.caja-egresos', ['filas' => $egresos])
            </div>
        </div>
    </div>

    {{-- Egresos por descripción --}}
    <div class="bg-surface rounded-lg border border-main overflow-x-auto">
        <div class="px-6 py-4 border-b border-main">
            <h2 class="text-sm font-semibold text-primary">Egresos por descripción</h2>
        </div>
        <table class="min-w-full divide-y divide-main">
            <thead class="bg-gray-50 dark:bg-slate-800/50">
                <tr>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Descripción</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Tipo de pago</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Cantidad</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Total</th>
                </tr>
            </thead>
            <tbody class="bg-surface divide-y divide-main">
                @forelse($egresosPorDescripcion as $fila)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $fila['descripcion'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $fila['tipo_pago'] ?: '—' }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['cantidad'] }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($fila['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin egresos en el período.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

</div>
@vite(['resources/js/reportes/secciones.js', 'resources/js/reportes/print.js'])
@endsection