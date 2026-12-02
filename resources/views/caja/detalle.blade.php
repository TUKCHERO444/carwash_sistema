@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-text-primary-dark">Detalle de Caja Cerrada</h1>
            <p class="text-sm text-gray-500 dark:text-text-secondary-dark mt-1">Apertura: {{ $caja->fecha_apertura->format('d/m/Y H:i') }} | Cierre: {{ $caja->fecha_cierre->format('d/m/Y H:i') }} | Usuario: {{ $caja->user->name }}</p>
        </div>
        <a href="{{ route('caja.historial') }}" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-text-primary-dark bg-white dark:bg-slate-800 border border-gray-300 dark:border-border-dark rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver al Historial
        </a>
    </div>

    <!-- Tarjetas de Resumen -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
            <p class="text-sm font-medium text-gray-500 dark:text-text-secondary-dark mb-1">Monto Inicial</p>
            <p class="text-2xl font-bold text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($caja->monto_inicial, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
            <p class="text-sm font-medium text-gray-500 dark:text-text-secondary-dark mb-1">Total Ingresos</p>
            <p class="text-2xl font-bold text-green-600 dark:text-green-400">S/ {{ number_format($resumen['total_ingresos'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
            <p class="text-sm font-medium text-gray-500 dark:text-text-secondary-dark mb-1">Total Egresos</p>
            <p class="text-2xl font-bold text-red-600 dark:text-red-400">S/ {{ number_format($resumen['total_egresos'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border-blue-500 dark:border-blue-700/50 p-6 relative overflow-hidden transition-colors duration-300">
            <div class="absolute right-0 top-0 w-24 h-24 bg-blue-50 dark:bg-blue-900/10 rounded-full -mr-8 -mt-8 opacity-50"></div>
            <p class="text-sm font-medium text-blue-800 dark:text-blue-400 mb-1 relative z-10">Balance Final</p>
            <p class="text-2xl font-bold text-blue-900 dark:text-blue-300 relative z-10">S/ {{ number_format($resumen['balance_final'], 2) }}</p>
        </div>
    </div>

    <!-- Distribución de Pagos -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
            <h3 class="text-base font-semibold text-gray-900 dark:text-text-primary-dark mb-4">Ingresos por Método de Pago</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @forelse($resumen['por_metodo'] as $codigoMetodo => $montoMetodo)
                    <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
                        <span class="text-sm font-medium text-gray-600 dark:text-text-secondary-dark">{{ $nombresMetodos[$codigoMetodo] ?? ucfirst($codigoMetodo) }}</span>
                        <span class="text-lg font-bold text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($montoMetodo, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-500 dark:text-text-secondary-dark">Sin ingresos por método en esta caja.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
            <h3 class="text-base font-semibold text-gray-900 dark:text-text-primary-dark mb-4">Ingresos por Origen</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="flex flex-col p-4 bg-orange-50 dark:bg-orange-900/10 rounded-lg border border-orange-100 dark:border-orange-900/30">
                    <span class="text-xs font-medium text-orange-800 dark:text-orange-400 uppercase tracking-wider mb-1">Ventas</span>
                    <span class="text-lg font-bold text-orange-900 dark:text-orange-300">S/ {{ number_format($resumen['total_ventas'], 2) }}</span>
                </div>
                <div class="flex flex-col p-4 bg-green-50 dark:bg-green-900/10 rounded-lg border border-green-100 dark:border-green-900/30">
                    <span class="text-xs font-medium text-green-800 dark:text-green-400 uppercase tracking-wider mb-1">Vehicular</span>
                    <span class="text-lg font-bold text-green-900 dark:text-green-300">S/ {{ number_format($resumen['total_ingresos_vehiculares'], 2) }}</span>
                </div>
                <div class="flex flex-col p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-100 dark:border-blue-900/30">
                    <span class="text-xs font-medium text-blue-800 dark:text-blue-400 uppercase tracking-wider mb-1">Aceite</span>
                    <span class="text-lg font-bold text-blue-900 dark:text-blue-300">S/ {{ number_format($resumen['total_cambios'], 2) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Arqueo de Caja -->
    <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
        <h3 class="text-base font-semibold text-gray-900 dark:text-text-primary-dark mb-4">Arqueo de Caja</h3>
        @if($caja->fecha_arqueo)
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                <div class="p-4 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Efectivo Esperado</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($caja->efectivo_esperado, 2) }}</p>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Efectivo Contado</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($caja->efectivo_contado, 2) }}</p>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-slate-800/50 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Diferencia</p>
                    <p class="mt-1 text-xl font-bold {{ (float) $caja->diferencia > 0 ? 'text-green-600 dark:text-green-400' : ((float) $caja->diferencia < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-text-primary-dark') }}">
                        S/ {{ number_format($caja->diferencia, 2) }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-text-secondary-dark">
                        @if((float) $caja->diferencia > 0) Sobrante
                        @elseif((float) $caja->diferencia < 0) Faltante
                        @else Coincide @endif
                    </p>
                </div>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Responsable</dt>
                    <dd class="mt-1 text-gray-900 dark:text-text-primary-dark">{{ $caja->arqueoUser?->name ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fecha y Hora</dt>
                    <dd class="mt-1 text-gray-900 dark:text-text-primary-dark">{{ $caja->fecha_arqueo->format('d/m/Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Observación</dt>
                    <dd class="mt-1 text-gray-900 dark:text-text-primary-dark">{{ $caja->observacion_arqueo ?: '—' }}</dd>
                </div>
            </dl>
            @if($caja->conteo_user_id)
                <p class="mt-4 text-xs text-gray-500 dark:text-text-secondary-dark">
                    Conteo declarado por {{ $caja->conteoUser?->name ?? '—' }}
                    @if($caja->fecha_conteo) el {{ $caja->fecha_conteo->format('d/m/Y H:i') }} @endif
                    por S/ {{ number_format($caja->conteo_declarado, 2) }}.
                </p>
            @endif
        @else
            <p class="text-sm text-gray-500 dark:text-text-secondary-dark">Cerrada sin arqueo (régimen anterior al arqueo obligatorio).</p>
        @endif
    </div>

    <!-- Conciliación de Medios de Pago -->
    <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark p-6 transition-colors duration-300">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h3 class="text-base font-semibold text-gray-900 dark:text-text-primary-dark">Conciliación de medios de pago</h3>
            @php
                $etiquetasConciliacion = [
                    'conciliada' => ['Conciliada', 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'],
                    'pendiente' => ['Pendiente', 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'],
                    'no_aplica' => ['No aplica', 'bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-secondary-dark'],
                ];
            @endphp
            @if($caja->conciliacion_estado && isset($etiquetasConciliacion[$caja->conciliacion_estado]))
                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-medium {{ $etiquetasConciliacion[$caja->conciliacion_estado][1] }}">
                    {{ $etiquetasConciliacion[$caja->conciliacion_estado][0] }}
                </span>
            @endif
        </div>

        @if($caja->conciliacion_estado === null)
            <p class="text-sm text-gray-500 dark:text-text-secondary-dark">
                Cerrada sin conciliación digital (régimen anterior al control de billeteras).
            </p>
        @elseif($caja->conciliacion_estado === 'no_aplica')
            <p class="text-sm text-gray-500 dark:text-text-secondary-dark">
                La caja no registró cobros por medios de pago digitales.
            </p>
        @else
            @if($caja->conciliaciones->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-border-dark">
                        <thead>
                            <tr>
                                <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-text-secondary-dark">Método</th>
                                <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-text-secondary-dark">Esperado</th>
                                <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-text-secondary-dark">Confirmado</th>
                                <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-text-secondary-dark">Diferencia</th>
                                <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-text-secondary-dark">Concilió</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-border-dark">
                            @foreach($caja->conciliaciones as $conciliacion)
                                <tr>
                                    <td class="px-3 py-4 text-sm text-gray-900 dark:text-text-primary-dark">{{ $conciliacion->metodoPago?->nombre ?? '—' }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-gray-600 dark:text-text-secondary-dark">S/ {{ number_format($conciliacion->esperado, 2) }}</td>
                                    <td class="px-3 py-4 text-sm text-right text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($conciliacion->confirmado, 2) }}</td>
                                    <td class="px-3 py-4 text-sm text-right font-semibold {{ (float) $conciliacion->diferencia > 0 ? 'text-green-600 dark:text-green-400' : ((float) $conciliacion->diferencia < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-text-primary-dark') }}">
                                        S/ {{ number_format($conciliacion->diferencia, 2) }}
                                    </td>
                                    <td class="px-3 py-4 text-xs text-gray-500 dark:text-text-secondary-dark">
                                        {{ $conciliacion->user?->name ?? '—' }}<br>
                                        {{ $conciliacion->created_at->format('d/m/Y H:i') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($caja->conciliacion_estado === 'pendiente')
                @can('gestionar-caja')
                    @if($esperadoPorMetodo !== [])
                        <form action="{{ route('caja.conciliar', $caja) }}" method="POST" class="mt-6 space-y-4">
                            @csrf
                            <p class="text-sm text-gray-600 dark:text-text-secondary-dark">
                                Confirma lo que realmente entró en cada app o cuenta. La diferencia se calcula automáticamente.
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                @foreach($esperadoPorMetodo as $metodoId => $metodo)
                                    <div>
                                        <label for="conciliar-{{ $metodoId }}" class="label-main mb-1">
                                            {{ $metodo['nombre'] }}
                                            <span class="text-xs font-normal text-gray-400">(esperado S/ {{ number_format($metodo['esperado'], 2) }})</span>
                                        </label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
                                            <input type="number" step="0.01" min="0" max="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                                                   name="conciliacion[{{ $metodoId }}]" id="conciliar-{{ $metodoId }}"
                                                   value="{{ old('conciliacion.'.$metodoId) }}"
                                                   class="input-main w-full rounded-lg border py-2 pl-9 pr-3 text-sm"
                                                   placeholder="0.00">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @error('conciliacion')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            <div class="flex justify-end">
                                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition-colors">
                                    Guardar conciliación
                                </button>
                            </div>
                        </form>
                    @endif
                @else
                    <p class="mt-4 text-sm text-gray-500 dark:text-text-secondary-dark">
                        Pendiente de conciliar por un administrador.
                    </p>
                @endcan
            @endif
        @endif
    </div>

    <!-- Tablas de Detalle -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Ingresos -->
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark overflow-hidden flex flex-col transition-colors duration-300">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-border-dark bg-gray-50 dark:bg-slate-800/50">
                <h3 class="font-semibold text-gray-900 dark:text-text-primary-dark">Detalle de Ingresos</h3>
            </div>
            <div class="flex-1 overflow-y-auto" style="max-height: 400px;">
                <ul class="divide-y divide-gray-200 dark:divide-border-dark">
                    @php
                        $todosIngresos = collect()
                            ->concat($caja->ventas->map(fn($v) => ['tipo' => 'Venta', 'total' => $v->total, 'modelo' => $v, 'hora' => $v->created_at]))
                            ->concat($caja->cambioAceites->map(fn($c) => ['tipo' => 'Cambio de Aceite', 'total' => $c->total, 'modelo' => $c, 'hora' => $c->created_at]))
                            ->concat($caja->lavados->where('estado', 'confirmado')->map(fn($i) => ['tipo' => 'Lavado Vehicular', 'total' => $i->total, 'modelo' => $i, 'hora' => $i->created_at]))
                            ->sortByDesc('hora');
                    @endphp
                    
                    @forelse($todosIngresos as $ing)
                        <li class="px-6 py-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-text-primary-dark">{{ $ing['tipo'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-text-secondary-dark">{{ $ing['hora']->format('H:i:s') }} - @include('pagos._etiqueta', ['pagable' => $ing['modelo']])</p>
                            </div>
                            <span class="text-sm font-bold text-green-600 dark:text-green-400">+ S/ {{ number_format($ing['total'], 2) }}</span>
                        </li>
                    @empty
                        <li class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-gray-500">
                            No se registraron ingresos.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- Egresos -->
        <div class="bg-white dark:bg-surface-dark rounded-xl shadow-sm border border-gray-200 dark:border-border-dark overflow-hidden flex flex-col transition-colors duration-300">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-border-dark bg-gray-50 dark:bg-slate-800/50">
                <h3 class="font-semibold text-gray-900 dark:text-text-primary-dark">Detalle de Egresos</h3>
            </div>
            <div class="flex-1 overflow-y-auto" style="max-height: 400px;">
                <ul class="divide-y divide-gray-200 dark:divide-border-dark">
                    @forelse($caja->egresos as $egreso)
                        <li class="px-6 py-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-text-primary-dark">{{ $egreso->descripcion }}</p>
                                <p class="text-xs text-gray-500 dark:text-text-secondary-dark">{{ $egreso->created_at->format('H:i:s') }} - {{ ucfirst($egreso->tipo_pago) }} · {{ \App\Models\EgresoCaja::etiquetaCategoria($egreso->categoria) }} | Usuario: {{ $egreso->user->name }}</p>
                            </div>
                            <span class="text-sm font-bold text-red-600 dark:text-red-400">- S/ {{ number_format($egreso->monto, 2) }}</span>
                        </li>
                    @empty
                        <li class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-gray-500">
                            No se registraron egresos.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
