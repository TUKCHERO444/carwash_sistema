@props(['target', 'clave'])

@php
    $filtrosActivos = \App\Support\FiltrosListado::cantidadActivos(request());
@endphp

{{-- Botón estándar para mostrar/ocultar el bloque de filtros sin recargar. --}}
<div {{ $attributes->merge(['class' => 'mb-3 flex flex-wrap items-center gap-2']) }}>
    <button type="button"
            data-filtros-toggle
            data-filtros-target="{{ $target }}"
            data-filtros-key="{{ $clave }}"
            data-filtros-count="{{ $filtrosActivos }}"
            aria-expanded="{{ $filtrosActivos > 0 ? 'true' : 'false' }}"
            aria-controls="{{ $target }}"
            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-main bg-surface px-3 py-2 text-sm font-medium text-secondary transition-colors hover:bg-gray-50 dark:hover:bg-slate-800">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
        </svg>
        Filtros
        @if($filtrosActivos > 0)
            <span data-filtros-count
                  class="inline-flex min-w-5 items-center justify-center rounded-full bg-blue-100 px-1.5 py-0.5 text-xs font-semibold text-blue-700 dark:bg-blue-900/40 dark:text-blue-300">
                {{ $filtrosActivos }}
            </span>
        @endif
        <svg data-filtros-icon class="h-4 w-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>
</div>

<div id="{{ $target }}" data-filtros-panel class="{{ $filtrosActivos > 0 ? '' : 'hidden' }}">
    {{ $slot }}
</div>
