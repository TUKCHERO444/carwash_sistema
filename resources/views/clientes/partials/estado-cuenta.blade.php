@php
    $cuentaWeb = $cliente->customerLink?->user;
    $estadoCuenta = $cuentaWeb?->estadoCuentaWeb() ?? 'sin_cuenta';
    $etiquetaCuenta = $cuentaWeb?->etiquetaEstadoCuentaWeb() ?? 'Sin cuenta';
    $clasesCuenta = match ($estadoCuenta) {
        'activa' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'pendiente' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
        'bloqueada' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
        'inactiva' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
        default => 'bg-gray-100 text-gray-500 dark:bg-slate-800 dark:text-slate-500',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $clasesCuenta }}">
    {{ $etiquetaCuenta }}
</span>
