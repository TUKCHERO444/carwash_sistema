@extends('layouts.app')

@php
    $soles = fn ($v) => 'S/ ' . number_format((float) $v, 2);
@endphp

@section('content')
<div class="p-4 sm:p-6 space-y-4 sm:space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Dashboard</h1>
            <p class="text-sm text-secondary mt-1">Resumen de ventas, lavados y cambios de aceite del local.</p>
        </div>

        {{-- Selector de período --}}
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            @foreach ([7 => '7 días', 30 => '30 días', 'mes' => 'Este mes'] as $valor => $etiqueta)
                <button type="submit"
                        name="periodo"
                        value="{{ $valor }}"
                        @class([
                            'px-3 py-1.5 rounded-lg text-sm font-medium transition-colors border',
                            'bg-blue-600 text-white border-blue-600' => (string) $periodo === (string) $valor,
                            'bg-surface border-main text-secondary hover:bg-gray-100 dark:hover:bg-slate-800' => (string) $periodo !== (string) $valor,
                        ])>
                    {{ $etiqueta }}
                </button>
            @endforeach
        </form>
    </div>

    {{-- KPIs --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Ingresos netos de hoy</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ $soles($resumen['ingresos_hoy']) }}</p>
            <p class="mt-1 text-xs text-secondary">
                Bruto {{ $soles($resumen['ingresos_brutos_hoy']) }} · Devoluciones {{ $soles($resumen['devoluciones_hoy']) }}
            </p>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Ingresos netos del mes</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ $soles($resumen['ingresos_mes']) }}</p>
            <p class="mt-1 text-xs text-secondary">
                Bruto {{ $soles($resumen['ingresos_brutos_mes']) }} · Devoluciones {{ $soles($resumen['devoluciones_mes']) }}
            </p>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Operaciones del mes</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ number_format($resumen['operaciones_mes']) }}</p>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Ticket promedio (mes)</p>
            <p class="text-2xl font-bold text-primary mt-1">{{ $soles($resumen['ticket_promedio_mes']) }}</p>
        </div>
    </div>

    {{-- Desglose mensual por fuente --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Ventas (mes)</p>
            <p class="text-xl font-semibold text-blue-600 dark:text-blue-400 mt-1">{{ $soles($resumen['ventas_mes']) }}</p>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Lavados (mes)</p>
            <p class="text-xl font-semibold text-emerald-600 dark:text-emerald-400 mt-1">{{ $soles($resumen['lavados_mes']) }}</p>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <p class="text-sm text-secondary">Cambios de aceite (mes)</p>
            <p class="text-xl font-semibold text-amber-600 dark:text-amber-400 mt-1">{{ $soles($resumen['cambios_mes']) }}</p>
        </div>
    </div>

    {{-- Operativa del período --}}
    <div>
        <div class="flex items-baseline justify-between mb-3">
            <h2 class="text-base font-semibold text-primary">Operativa del período</h2>
            <a href="{{ route('reportes.operativo') }}" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">Ver reporte operativo</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Atenciones (lavados + cambios)</p>
                <p class="text-2xl font-bold text-primary mt-1">{{ number_format($operativo['atenciones']) }}</p>
                <p class="text-xs text-secondary mt-1">{{ number_format($operativo['atenciones_por_dia'], 1) }} por día</p>
            </div>
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Tiempo prom. de atención</p>
                <p class="text-2xl font-bold text-primary mt-1">{{ $operativo['tiempo_promedio'] !== null ? number_format($operativo['tiempo_promedio'], 0).' min' : '—' }}</p>
                <p class="text-xs text-secondary mt-1">Solo tickets con tiempo registrado</p>
            </div>
            <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
                <p class="text-sm text-secondary">Vehículos únicos</p>
                <p class="text-2xl font-bold text-primary mt-1">{{ number_format($operativo['vehiculos_unicos']) }}</p>
                <p class="text-xs text-secondary mt-1">Placas distintas (sin contar “Sin placa”)</p>
            </div>
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm lg:col-span-2">
            <h2 class="text-base font-semibold text-primary mb-4">Ingresos por día</h2>
            <div class="h-72">
                <canvas id="chart-series" data-serie="{{ json_encode($serie) }}"></canvas>
            </div>
        </div>
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-semibold text-primary mb-4">Método de pago</h2>
            <div class="h-72">
                <canvas id="chart-metodo-pago" data-pagos="{{ json_encode($metodoPagoChart) }}"></canvas>
            </div>
        </div>
    </div>

    {{-- Tablas --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-semibold text-primary mb-4">Top productos más vendidos</h2>
            @if ($topProductos->isEmpty())
                <p class="text-sm text-secondary">Aún no hay ventas registradas.</p>
            @else
                <ul class="divide-y divide-main">
                    @foreach ($topProductos as $index => $producto)
                        <li class="flex items-center justify-between py-3">
                            <div class="flex items-center gap-3">
                                <span class="w-6 h-6 flex items-center justify-center rounded-full bg-gray-100 dark:bg-slate-800 text-xs font-semibold text-secondary">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-sm font-medium text-primary">{{ $producto['nombre'] }}</span>
                            </div>
                            <span class="text-sm text-secondary">{{ number_format($producto['cantidad']) }} u.</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-semibold text-primary mb-4">Productos con stock bajo</h2>
            @if ($stockBajo->isEmpty())
                <p class="text-sm text-secondary">No hay productos con stock bajo.</p>
            @else
                <ul class="divide-y divide-main">
                    @foreach ($stockBajo as $producto)
                        <li class="flex items-center justify-between py-3">
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-primary truncate">{{ $producto->nombre }}</p>
                                @if ($producto->categoria)
                                    <p class="text-xs text-secondary">{{ $producto->categoria->nombre }}</p>
                                @endif
                            </div>
                            <span @class([
                                'text-sm font-semibold',
                                'text-red-600 dark:text-red-400' => $producto->stock <= 2,
                                'text-amber-600 dark:text-amber-400' => $producto->stock > 2,
                            ])>
                                {{ $producto->stock }} u.
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if ($pronosticoIa && count($pronosticoIa['dias']) > 0)
        <div class="bg-surface border border-main rounded-xl p-5 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-semibold text-primary">Pronóstico 7 días</h2>
                    <p class="text-xs text-secondary mt-1">{{ $pronosticoIa['metodo'] }}</p>
                </div>
                <a href="{{ route('ia.pronostico') }}"
                   class="text-sm font-medium text-blue-700 hover:text-blue-800 dark:text-blue-400">
                    Ver detalle →
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($pronosticoIa['dias'] as $dia)
                    <div class="rounded-lg border border-main p-4">
                        <p class="text-xs font-medium uppercase tracking-wider text-secondary">
                            {{ $dia->diaSemana }} {{ \Carbon\Carbon::parse($dia->fecha)->format('d/m') }}
                        </p>
                        <p class="mt-1 text-xl font-semibold text-primary">
                            {{ number_format($dia->atenciones, 0) }} atenciones
                        </p>
                        <p class="text-xs text-secondary">
                            Rango {{ number_format($dia->minimo, 0) }}–{{ number_format($dia->maximo, 0) }}
                            · {{ $dia->personal }} lavadores
                        </p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
