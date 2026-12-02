@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6 max-w-4xl mx-auto space-y-4 sm:space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-text-primary-dark">Cerrar caja</h1>
            <p class="text-sm text-gray-500 dark:text-text-secondary-dark">
                {{ $verEsperado ? 'Arqueo de efectivo y conciliación de medios de pago.' : 'Cuenta el efectivo físico de la caja y confirma el cierre.' }}
            </p>
        </div>
        <a href="{{ route('caja.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-text-primary-dark bg-white dark:bg-slate-800 border border-gray-300 dark:border-border-dark rounded-lg hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Volver a caja
        </a>
    </div>

    @include('caja.partials.mensajes')

    <div class="rounded-xl border border-amber-100 bg-amber-50/80 p-4 dark:border-amber-900/40 dark:bg-amber-900/10">
        <div class="flex gap-3">
            <svg class="h-5 w-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <p class="text-sm text-amber-900 dark:text-amber-200">
                <span class="font-medium">Antes de cerrar:</span> verifica que todos los movimientos del día estén registrados. El cierre no se puede deshacer.
            </p>
        </div>
    </div>

    @if($verEsperado)
        {{-- Modo administrador: esperado visible y conciliación digital --}}
        <form action="{{ route('caja.cerrar') }}" method="POST" id="form-cerrar-caja" class="space-y-4 sm:space-y-6">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-main bg-gray-50 p-4 dark:bg-slate-800/50">
                    <p class="text-xs font-medium uppercase tracking-wider text-secondary">Esperado</p>
                    <p class="mt-1 font-mono text-xl font-bold text-primary">S/ {{ number_format($esperado, 2) }}</p>
                    <p class="mt-1 text-xs text-secondary">Según el sistema</p>
                </div>
                <div class="rounded-xl border border-main bg-surface p-4">
                    <label for="efectivo_contado" class="text-xs font-medium uppercase tracking-wider text-secondary">
                        Contado <span class="text-red-500">*</span>
                    </label>
                    <div class="relative mt-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
                        <input type="number" step="0.01" min="0" max="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                               data-limite-monto="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                               name="efectivo_contado" id="efectivo_contado" required
                               data-esperado="{{ number_format($esperado, 2, '.', '') }}"
                               value="{{ old('efectivo_contado', $conteoDeclarado) }}"
                               class="input-main w-full rounded-lg border py-2.5 pl-10 pr-3 text-sm font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="0.00">
                    </div>
                    <p class="mt-1 text-xs text-secondary">Efectivo físico contado</p>
                    @error('efectivo_contado')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div data-diferencia-card class="rounded-xl border border-main bg-gray-50 p-4 transition-colors dark:bg-slate-800/50">
                    <p class="text-xs font-medium uppercase tracking-wider text-secondary">Diferencia</p>
                    <p id="diferencia-preview" class="mt-1 font-mono text-xl font-bold text-primary">S/ 0.00</p>
                    <p id="diferencia-etiqueta" class="mt-1 text-xs font-medium text-secondary"></p>
                </div>
            </div>

            @if($conteoDeclarado !== null)
                <div class="rounded-xl border border-blue-100 bg-blue-50/80 p-4 dark:border-blue-900/40 dark:bg-blue-900/10">
                    <p class="text-sm text-blue-900 dark:text-blue-200">
                        <span class="font-medium">Conteo declarado por {{ $conteoUser?->name ?? 'el vendedor' }}:</span>
                        S/ {{ number_format($conteoDeclarado, 2) }}
                        @if($caja->fecha_conteo) · {{ $caja->fecha_conteo->format('d/m/Y H:i') }} @endif
                    </p>
                    <p class="mt-1 text-xs text-blue-800/80 dark:text-blue-300/80">
                        El campo está precargado con ese conteo. Si lo cambias, el conteo original queda registrado en el historial.
                    </p>
                </div>
            @endif

            @if($esperadoPorMetodo !== [])
                <div class="bg-surface rounded-xl border border-main overflow-hidden">
                    <div class="px-6 py-4 border-b border-main">
                        <h2 class="text-sm font-semibold text-primary">Conciliación de medios de pago</h2>
                        <p class="mt-1 text-xs text-secondary">
                            Confirma lo que realmente entró en cada app o cuenta. No bloquea el cierre: si queda pendiente, podrás conciliarlo después.
                        </p>
                    </div>
                    <div class="divide-y divide-main">
                        @foreach($esperadoPorMetodo as $metodoId => $metodo)
                            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-3 gap-3 items-center"
                                 data-conciliacion-fila data-esperado-metodo="{{ number_format($metodo['esperado'], 2, '.', '') }}">
                                <div>
                                    <p class="text-sm font-medium text-primary">{{ $metodo['nombre'] }}</p>
                                    <p class="text-xs text-secondary">Esperado: S/ {{ number_format($metodo['esperado'], 2) }}</p>
                                </div>
                                <div>
                                    <label for="conciliacion-{{ $metodoId }}" class="label-main mb-1">Confirmado</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
                                        <input type="number" step="0.01" min="0" max="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                                               data-limite-monto="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                                               name="conciliacion[{{ $metodoId }}]" id="conciliacion-{{ $metodoId }}"
                                               class="input-main w-full rounded-lg border py-2 pl-9 pr-3 text-sm"
                                               placeholder="0.00">
                                    </div>
                                </div>
                                <div class="text-sm">
                                    <p class="text-xs font-medium uppercase tracking-wider text-secondary">Diferencia</p>
                                    <p data-conciliacion-diferencia class="mt-1 font-mono text-base font-semibold text-primary">—</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div>
                <label for="observacion_arqueo" class="label-main mb-1.5">
                    Observación <span class="text-xs font-normal text-gray-400">(obligatoria si hay diferencia)</span>
                </label>
                <textarea name="observacion_arqueo" id="observacion_arqueo" rows="3" maxlength="500"
                          class="input-main w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="Ej. Faltante por vuelto mal dado...">{{ old('observacion_arqueo') }}</textarea>
                @error('observacion_arqueo')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('caja.index') }}"
                   class="inline-flex justify-center rounded-lg border border-main bg-surface px-4 py-2.5 text-sm font-medium text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Registrar arqueo y cerrar
                </button>
            </div>
        </form>
    @else
        {{-- Modo ciego: sin esperado, sin totales, sin diferencia --}}
        <form action="{{ route('caja.cerrar') }}" method="POST" id="form-cerrar-caja" class="space-y-4 sm:space-y-6">
            @csrf

            @if($pideObservacion)
                <div class="rounded-xl border border-red-100 bg-red-50/80 p-4 dark:border-red-900/40 dark:bg-red-900/10">
                    <div class="flex gap-3">
                        <svg class="h-5 w-5 shrink-0 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <p class="text-sm text-red-900 dark:text-red-200">
                            El conteo no coincide con el sistema. Registra una observación para continuar. El conteo ya quedó registrado y no se puede modificar.
                        </p>
                    </div>
                </div>
            @endif

            <div class="bg-surface rounded-xl border border-main p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <svg class="h-6 w-6 shrink-0 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <div>
                        <h2 class="text-sm font-semibold text-primary">Cuenta el efectivo físico</h2>
                        <p class="mt-1 text-xs text-secondary">
                            Declara el total que hay en la caja. El sistema verificará el conteo al confirmar.
                        </p>
                    </div>
                </div>

                @if($conteoDeclarado === null)
                    <div>
                        <label for="efectivo_contado" class="label-main mb-1.5">Efectivo contado <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-medium text-gray-500 dark:text-text-secondary-dark">S/</span>
                            <input type="number" step="0.01" min="0" max="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                                   data-limite-monto="{{ \App\Services\CajaService::LIMITE_MONTO_CAJA }}"
                                   name="efectivo_contado" id="efectivo_contado" required
                                   value="{{ old('efectivo_contado') }}"
                                   class="input-main w-full rounded-lg border py-2.5 pl-10 pr-3 text-sm font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="0.00">
                        </div>
                        @error('efectivo_contado')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @else
                    <div class="rounded-lg border border-main bg-gray-50 p-4 dark:bg-slate-800/50">
                        <p class="text-xs font-medium uppercase tracking-wider text-secondary">Conteo registrado</p>
                        <p class="mt-1 font-mono text-xl font-bold text-primary">S/ {{ number_format($conteoDeclarado, 2) }}</p>
                        <p class="mt-1 text-xs text-secondary">
                            Por {{ $conteoUser?->name ?? 'tu usuario' }}
                            @if($caja->fecha_conteo) a las {{ $caja->fecha_conteo->format('H:i') }} @endif
                        </p>
                    </div>
                @endif
            </div>

            <div>
                <label for="observacion_arqueo" class="label-main mb-1.5">
                    Observación <span class="text-xs font-normal text-gray-400">(obligatoria si el conteo no coincide)</span>
                </label>
                <textarea name="observacion_arqueo" id="observacion_arqueo" rows="3" maxlength="500"
                          class="input-main w-full rounded-lg border px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                          placeholder="Explica qué pasó durante el turno...">{{ old('observacion_arqueo') }}</textarea>
                @error('observacion_arqueo')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('caja.index') }}"
                   class="inline-flex justify-center rounded-lg border border-main bg-surface px-4 py-2.5 text-sm font-medium text-secondary hover:text-primary hover:bg-gray-50 dark:hover:bg-slate-700 transition-colors">
                    Cancelar
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    {{ $pideObservacion ? 'Registrar observación y cerrar' : 'Registrar conteo y cerrar' }}
                </button>
            </div>
        </form>
    @endif
</div>

@vite('resources/js/caja/limite-monto.js')
@if($verEsperado)
    @vite('resources/js/caja/cerrar.js')
    @if($esperadoPorMetodo !== [])
        @vite('resources/js/caja/conciliacion.js')
    @endif
@endif

@endsection
