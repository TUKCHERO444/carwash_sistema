@php
    // Fail-open: si una vista no recibe el flag, no se inventa el aviso.
    $cajaCerrada = ! ($cajaActivaGlobal ?? true);
@endphp

@if($cajaCerrada)
    <div role="alert"
         data-aviso-caja-cerrada
         class="mb-6 flex items-start gap-4 rounded-xl border-2 border-red-300 bg-red-50 px-6 py-5 shadow-sm transition-colors dark:border-red-900/60 dark:bg-red-950/40">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-600 text-white">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
        </span>
        <div class="min-w-0">
            <p class="text-lg font-bold text-red-700 dark:text-red-400">No hay caja abierta</p>
            <p class="mt-1 text-sm text-red-700/90 dark:text-red-300">
                Las acciones de este módulo están congeladas hasta que se abra la caja.
                @can('acceso-caja')
                    <a href="{{ route('caja.index') }}"
                       class="font-semibold underline hover:no-underline">Ir a Caja</a>
                @endcan
            </p>
        </div>
    </div>
@endif
