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
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">
            Compra {{ $compra->correlativo ?? '#' . $compra->id }}
        </h1>
        <div class="flex items-center gap-3">
            @can('acceso-compras')
            @if($compra->esBorrador())
            <button type="button" data-modal-open="modal-recibir-compra"
                    aria-label="Recibir compra {{ $compra->correlativo ?? '#'.$compra->id }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Recibir
            </button>
            <a href="{{ route('compras.edit', $compra) }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-sm font-medium rounded-lg hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Editar
            </a>
            @endif
            @if($compra->esRecibida())
            <form method="POST" action="{{ route('compras.anular-recibida', $compra) }}" class="inline">
                @csrf
                <button type="submit"
                        aria-label="Anular compra {{ $compra->correlativo ?? '#'.$compra->id }}"
                        data-confirm="¿Anular esta compra recibida? Se generará salida compensatoria en Kardex y nota de crédito en caja. Esta acción es irreversible."
                        class="inline-flex items-center gap-2 px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Anular (con reversión)
                </button>
            </form>
            @endif
            @endcan
            <a href="{{ route('compras.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Volver
            </a>
        </div>
    </div>

    {{-- Tarjeta principal --}}
    <div class="bg-surface rounded-lg border border-main p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Correlativo</p>
                <p class="text-sm font-mono text-primary">{!! $compra->correlativo ?? '<span class="text-gray-400 italic">Sin asignar (borrador)</span>' !!}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Proveedor</p>
                <p class="text-sm text-primary">{{ $compra->proveedor->razon_social }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Fecha</p>
                <p class="text-sm text-secondary">{{ $compra->fecha->format('d/m/Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Estado</p>
                <p class="text-sm">
                    @php
                        $badge = match($compra->estado) {
                            'recibida' => ['Recibida', 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'],
                            'anulada' => ['Anulada', 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'],
                            default => ['Borrador', 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400'],
                        };
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge[1] }}">
                        {{ $badge[0] }}
                    </span>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Tipo Documento</p>
                <p class="text-sm text-secondary">{{ $compra->tipo_documento ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Nº Documento</p>
                <p class="text-sm text-secondary">{{ $compra->numero_documento ?? '—' }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6 pt-4 border-t border-main">
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Subtotal</p>
                <p class="text-sm font-mono text-secondary">S/ {{ number_format($compra->subtotal, 2) }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Total</p>
                <p class="text-sm font-mono text-primary font-semibold">S/ {{ number_format($compra->total, 2) }}</p>
            </div>
        </div>

        @if($compra->observaciones)
        <div class="mb-4 pt-4 border-t border-main">
            <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Observaciones</p>
            <p class="text-sm text-secondary whitespace-pre-wrap">{{ $compra->observaciones }}</p>
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 border-t border-main">
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Creado por</p>
                <p class="text-sm text-secondary">{{ $compra->user->name ?? '—' }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Creado</p>
                <p class="text-sm text-secondary">{{ $compra->created_at->format('d/m/Y H:i') }}</p>
            </div>
            @if($compra->fecha_recepcion)
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Recibido</p>
                <p class="text-sm text-secondary">{{ $compra->fecha_recepcion->format('d/m/Y H:i') }}</p>
            </div>
            @endif
        </div>
    </div>

    {{-- Detalle de líneas --}}
    <div class="bg-surface rounded-lg border border-main overflow-x-auto">
        <table class="min-w-full divide-y divide-main">
            <thead class="bg-gray-50 dark:bg-slate-800/50">
                <tr>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                        Producto
                    </th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                        Destino
                    </th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                        Cantidad
                    </th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                        Costo Unit.
                    </th>
                    <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">
                        Subtotal
                    </th>
                </tr>
            </thead>
            <tbody class="bg-surface divide-y divide-main">
                @foreach($compra->detalles as $detalle)
                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                        <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-primary font-medium">
                            {{ $detalle->producto->nombre ?? 'Producto eliminado' }}
                        </td>
                        {{-- Destino marcado en la línea (null en compras históricas) --}}
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                            @if($detalle->destino)
                                @php
                                    $badgeDestino = $detalle->destino === 'consumo_interno'
                                        ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400'
                                        : 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400';
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badgeDestino }}">
                                    {{ $detalle->etiquetaDestino() }}
                                </span>
                            @else
                                <span class="text-sm text-secondary">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary font-mono">
                            {{ $detalle->cantidad }}
                        </td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary font-mono">
                            S/ {{ number_format($detalle->costo_unitario, 2) }}
                        </td>
                        <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary font-mono">
                            S/ {{ number_format($detalle->subtotal, 2) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Totales --}}
    <div class="mt-4 max-w-sm text-right">
        <div class="text-sm text-secondary">Subtotal: <span class="font-mono">S/ {{ number_format($compra->subtotal, 2) }}</span></div>
        <div class="text-lg font-semibold text-primary font-mono">Total: S/ {{ number_format($compra->total, 2) }}</div>
    </div>

    {{-- Pago de una compra recibida --}}
    @if($compra->esRecibida())
        <div class="mt-6 max-w-xl bg-white dark:bg-surface-dark rounded-xl border border-gray-200 dark:border-border-dark p-6">
            <h2 class="text-base font-semibold text-gray-900 dark:text-text-primary-dark">Pago</h2>

            @if($compra->pagosCompra->isNotEmpty())
                <ul class="mt-3 divide-y divide-gray-200 dark:divide-border-dark">
                    @foreach($compra->pagosCompra as $pago)
                        <li class="flex items-center justify-between py-2 text-sm">
                            <span class="text-secondary">{{ \App\Models\CompraPago::etiquetaTipo($pago->tipo_pago) }}</span>
                            <span class="font-mono font-semibold text-primary">S/ {{ number_format($pago->monto, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-xs text-secondary">
                    Pagado desde caja: S/ {{ number_format($compra->pagosCompra->sum('monto'), 2) }}
                    @if($compra->caja_id) · Caja #{{ $compra->caja_id }} @endif
                </p>
            @elseif($compra->egresoCaja)
                <p class="mt-3 text-sm text-secondary">
                    Egreso en caja: {{ \App\Models\CompraPago::etiquetaTipo($compra->egresoCaja->tipo_pago) }}
                    · S/ {{ number_format($compra->egresoCaja->monto, 2) }}
                </p>
            @else
                <p class="mt-3 text-sm text-secondary">Pago registrado fuera de caja (sin movimiento de caja).</p>
            @endif
        </div>
    @endif

    {{-- Modal recibir compra (pago desde caja o fuera de caja) --}}
    @if($compra->esBorrador())
        @php
            $origenOld = old('origen_pago', 'caja');
            $pagosOld = old('pagos');
            if (! is_array($pagosOld) || $pagosOld === []) {
                $pagosOld = [[
                    'tipo_pago' => 'efectivo',
                    'monto' => number_format((float) $compra->total, 2, '.', ''),
                ]];
            }
        @endphp
        <x-modal id="modal-recibir-compra" title="Recibir compra" subtitle="Ingresa la mercadería y define cómo se paga." maxWidth="lg" :open="$errors->any()">
            <form method="POST" action="{{ route('compras.recibir', $compra) }}" id="form-recibir-compra"
                  data-recibir-compra
                  data-total="{{ number_format((float) $compra->total, 2, '.', '') }}">
                @csrf
                <div class="space-y-5 px-6 pb-6 pt-2">
                    @if($errors->any())
                        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/40 dark:bg-red-900/10 dark:text-red-300">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="rounded-xl border border-main bg-gray-50/60 p-4 dark:bg-slate-800/30">
                        <p class="text-xs font-medium uppercase tracking-wider text-secondary">Total de la compra</p>
                        <p class="mt-1 font-mono text-2xl font-bold text-primary">S/ {{ number_format($compra->total, 2) }}</p>
                    </div>

                    <fieldset>
                        <legend class="label-main mb-2">¿De dónde sale el dinero?</legend>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-main bg-surface p-3 text-sm hover:border-blue-300 transition-colors">
                                <input type="radio" name="origen_pago" value="caja" data-origen-radio
                                       class="mt-0.5" {{ $origenOld !== 'externo' ? 'checked' : '' }}>
                                <span>
                                    <span class="block font-medium text-primary">Desde caja</span>
                                    <span class="block text-xs text-secondary">Genera egreso(s) en la caja activa.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-main bg-surface p-3 text-sm hover:border-blue-300 transition-colors">
                                <input type="radio" name="origen_pago" value="externo" data-origen-radio
                                       class="mt-0.5" {{ $origenOld === 'externo' ? 'checked' : '' }}>
                                <span>
                                    <span class="block font-medium text-primary">Fuera de caja</span>
                                    <span class="block text-xs text-secondary">No registra movimiento en caja.</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>

                    <div data-pago-caja class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-primary">Medios de pago</p>
                            <button type="button" data-agregar-pago
                                    class="inline-flex items-center gap-1 rounded-lg border border-main bg-surface px-3 py-1.5 text-xs font-medium text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                                + Agregar medio
                            </button>
                        </div>

                        <div data-pago-filas class="space-y-2">
                            @foreach($pagosOld as $i => $pago)
                                @include('compras.partials.pago-fila', [
                                    'index' => $i,
                                    'pago' => is_array($pago) ? $pago : [],
                                ])
                            @endforeach
                        </div>

                        <div class="flex items-center justify-between rounded-lg border border-main bg-gray-50/60 px-3 py-2 text-sm dark:bg-slate-800/30">
                            <span class="text-secondary">Suma de medios</span>
                            <span data-pago-suma class="font-mono font-semibold text-primary">S/ 0.00</span>
                        </div>

                        <p data-pago-error class="hidden text-xs text-red-600"></p>
                    </div>

                    <div data-pago-externo class="hidden rounded-xl border border-main bg-gray-50/60 p-4 text-sm text-secondary dark:bg-slate-800/30">
                        No se registrará ningún movimiento en caja. La compra se recibe y se actualizan stock y costos.
                    </div>
                </div>
            </form>

            <template data-pago-template>
                @include('compras.partials.pago-fila', [
                    'index' => '__index__',
                    'pago' => ['tipo_pago' => 'efectivo', 'monto' => ''],
                ])
            </template>

            <x-slot:footer>
                <button type="submit" form="form-recibir-compra"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-green-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition-colors sm:ml-3">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Recibir compra
                </button>
                <button type="button" data-modal-close
                        class="mt-3 sm:mt-0 w-full sm:w-auto inline-flex justify-center rounded-lg border border-main bg-surface px-4 py-2.5 text-sm font-medium text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                    Cancelar
                </button>
            </x-slot:footer>
        </x-modal>
    @endif

    {{-- Modal caja cerrada --}}
    @if(session('error_caja'))
    <x-modal id="modal-caja-cerrada" title="Caja Cerrada" open>
        <div class="px-6 pb-4 sm:pb-6">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-900/30 sm:h-10 sm:w-10">
                    <svg class="h-6 w-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <p class="text-sm text-secondary">No puedes recibir la compra porque no hay ninguna sesión de caja activa. Debes iniciar la caja primero.</p>
            </div>
        </div>
        <x-slot:footer>
            <a href="{{ route('caja.index') }}" class="w-full sm:w-auto inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 sm:ml-3 sm:text-sm">
                Ir a Caja
            </a>
            <a href="{{ route('compras.index') }}" class="mt-3 sm:mt-0 w-full sm:w-auto inline-flex justify-center rounded-md border border-main shadow-sm px-4 py-2 bg-surface text-base font-medium text-secondary hover:bg-slate-50 dark:hover:bg-slate-700 sm:text-sm">
                Cancelar
            </a>
        </x-slot:footer>
    </x-modal>
    @endif

</div>

@if (session('precios_incoherentes'))
    {{-- Aviso visual (SweetAlert) con los productos cuyo costo superó el precio de venta. --}}
    <script>
        window.preciosIncoherentes = @json(session('precios_incoherentes'));
    </script>
@endif

@vite(['resources/js/compras/recibir.js', 'resources/js/compras/aviso-margen.js'])
@endsection