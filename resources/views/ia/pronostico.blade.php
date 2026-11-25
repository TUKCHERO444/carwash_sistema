@extends('layouts.app')

@section('content')
<div class="p-6 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Pronóstico de demanda</h1>
            <p class="text-sm text-secondary mt-1">
                Atenciones previstas para los próximos 7 días, con su margen de error.
            </p>
        </div>
    </div>

    <div class="bg-surface border border-main rounded-xl p-10 shadow-sm text-center">
        <div class="mx-auto w-12 h-12 rounded-full bg-gray-100 dark:bg-slate-800 flex items-center justify-center mb-4">
            <svg class="w-6 h-6 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 17l5-6 4 4 5-7 4 5M3 21h18"/>
            </svg>
        </div>

        <p class="text-primary font-medium">Aún no hay datos suficientes para pronosticar</p>
        <p class="text-sm text-secondary mt-1 max-w-md mx-auto">
            El pronóstico se activa cuando existan al menos seis semanas de atenciones
            confirmadas. Mientras tanto, el sistema no inventa una cifra.
        </p>
    </div>

    <div class="text-xs text-secondary">
        <p>
            Método: {{ $metodo === 'sin_datos' ? 'sin datos' : $metodo }}.
            Los parámetros y el error del modelo se mostrarán aquí cuando esté entrenado.
        </p>
    </div>
</div>
@endsection
