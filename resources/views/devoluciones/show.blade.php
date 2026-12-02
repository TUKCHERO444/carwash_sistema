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
    @if(session('warning'))
        <div role="alert" class="mb-4 px-4 py-3 rounded-lg bg-amber-100 text-amber-800 border border-amber-200 text-sm">
            {{ session('warning') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">
            {{ $devolucion->correlativo }}
            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $devolucion->tipo === 'cambio' ? 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' }}">
                {{ $devolucion->tipo === 'cambio' ? 'Cambio' : 'Devolución' }}
            </span>
            @if($devolucion->estaAnulada())
                <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-200 dark:bg-slate-700 text-gray-700 dark:text-text-secondary-dark">Anulada</span>
            @else
                <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Vigente</span>
            @endif
        </h1>
        <a href="{{ route('devoluciones.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver al listado
        </a>
    </div>

    {{-- Data card --}}
    <div class="bg-surface rounded-lg border border-main p-6 mb-6">
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Venta original</dt>
                <dd class="mt-1 text-sm text-primary">
                    <a href="{{ route('ventas.show', $devolucion->venta) }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ $devolucion->venta->correlativo }}</a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Fecha</dt>
                <dd class="mt-1 text-sm text-primary">{{ $devolucion->created_at->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Usuario</dt>
                <dd class="mt-1 text-sm text-primary">{{ $devolucion->user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Caja</dt>
                <dd class="mt-1 text-sm text-primary">{{ $devolucion->caja?->id ? '#'.$devolucion->caja->id : '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Total devuelto</dt>
                <dd class="mt-1 text-sm text-primary font-semibold {{ $devolucion->estaAnulada() ? 'line-through' : '' }}">S/ {{ number_format($devolucion->total_devuelto, 2) }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Motivo</dt>
                <dd class="mt-1 text-sm text-primary">{{ $devolucion->motivo }}</dd>
            </div>

            @if($devolucion->ventaNueva)
                <div>
                    <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Venta sustituta (cambio)</dt>
                    <dd class="mt-1 text-sm text-primary">
                        <a href="{{ route('ventas.show', $devolucion->ventaNueva) }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ $devolucion->ventaNueva->correlativo }}</a>
                        <span class="text-secondary">· S/ {{ number_format($devolucion->ventaNueva->total, 2) }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Diferencia del cambio</dt>
                    <dd class="mt-1 text-sm text-primary">
                        @if((float) $devolucion->diferencia > 0)
                            Cobro al cliente: S/ {{ number_format($devolucion->diferencia, 2) }}
                        @elseif((float) $devolucion->diferencia < 0)
                            Reembolso al cliente: S/ {{ number_format(abs((float) $devolucion->diferencia), 2) }}
                        @else
                            Sin diferencia
                        @endif
                        @if($devolucion->metodoDiferencia)
                            <span class="text-secondary">· {{ $devolucion->metodoDiferencia->nombre }}</span>
                        @endif
                    </dd>
                </div>
            @endif

            @if($devolucion->estaAnulada())
                <div>
                    <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Anulada el</dt>
                    <dd class="mt-1 text-sm text-primary">{{ $devolucion->anulada_at?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Anulada por</dt>
                    <dd class="mt-1 text-sm text-primary">{{ $devolucion->anuladaPor?->name ?? '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium text-secondary uppercase tracking-wider">Motivo de anulación</dt>
                    <dd class="mt-1 text-sm text-primary">{{ $devolucion->motivo_anulacion ?? '—' }}</dd>
                </div>
            @endif
        </dl>
    </div>

    {{-- Products table --}}
    <div class="bg-surface rounded-lg border border-main overflow-x-auto mb-6">
        <table class="min-w-full divide-y divide-main">
            <thead class="bg-gray-50 dark:bg-slate-800/50">
                <tr>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Producto devuelto</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cantidad</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio efectivo</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subtotal</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Inventario</th>
                </tr>
            </thead>
            <tbody class="bg-surface divide-y divide-main">
                @foreach($devolucion->detalles as $detalle)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $detalle->producto->nombre }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $detalle->cantidad }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                            S/ {{ number_format($detalle->precio_efectivo ?? $detalle->precio_unitario, 2) }}
                            @if(abs((float) ($detalle->precio_efectivo ?? $detalle->precio_unitario) - (float) $detalle->precio_unitario) >= 0.01)
                                <span class="block text-xs text-secondary">lista S/ {{ number_format($detalle->precio_unitario, 2) }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">S/ {{ number_format($detalle->subtotal, 2) }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                            @if($detalle->reingresa_stock)
                                Reingresó
                            @else
                                No reingresó ({{ \App\Models\DetalleDevolucionVenta::MOTIVOS_BAJA[$detalle->motivo_baja] ?? 'otro' }})
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Egresos generados --}}
    <div class="bg-surface rounded-lg border border-main overflow-x-auto mb-6">
        <div class="px-6 py-4 border-b border-main">
            <h2 class="text-sm font-semibold text-primary">Movimientos de caja</h2>
            <p class="mt-1 text-xs text-secondary">Egresos compensatorios y su reverso (si la devolución fue anulada).</p>
        </div>
        <table class="min-w-full divide-y divide-main">
            <thead class="bg-gray-50 dark:bg-slate-800/50">
                <tr>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fecha</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Descripción</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Método</th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Monto</th>
                </tr>
            </thead>
            <tbody class="bg-surface divide-y divide-main">
                @forelse($egresos as $egreso)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $egreso->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-secondary">{{ $egreso->descripcion }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ ucfirst($egreso->tipo_pago) }}</td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($egreso->monto, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin movimientos de caja.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Anulación --}}
    @if(! $devolucion->estaAnulada() && auth()->user()?->can('anular-devoluciones'))
        <div class="bg-surface rounded-lg border border-red-200 dark:border-red-900/40 p-6">
            <h2 class="text-sm font-semibold text-primary mb-1">Anular devolución</h2>
            <p class="text-xs text-secondary mb-3">
                Revierte el stock reincorporado, registra el ingreso compensatorio en la caja activa y
                @if($devolucion->esCambio()) anula también la venta sustituta. @else no toca la venta original. @endif
            </p>
            <form method="POST" action="{{ route('devoluciones.anular', $devolucion) }}" class="max-w-md">
                @csrf
                <label for="motivo_anulacion" class="label-main mb-1">Motivo de la anulación <span class="text-red-500">*</span></label>
                <textarea id="motivo_anulacion" name="motivo_anulacion" rows="2" maxlength="500" required
                          class="w-full px-3 py-2 border rounded-lg text-sm input-main {{ $errors->has('motivo_anulacion') ? 'border-red-400' : '' }}">{{ old('motivo_anulacion') }}</textarea>
                @error('motivo_anulacion')
                    <p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit"
                        data-confirm="¿Anular esta devolución? Se revertirán stock y caja."
                        class="mt-3 inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition-colors">
                    Anular devolución
                </button>
            </form>
        </div>
    @endif

</div>
@endsection
