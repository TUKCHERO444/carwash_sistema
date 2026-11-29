{{-- Campo de texto corto con contador. --}}
@php
    $max = $max ?? null;
    $ayuda = $ayuda ?? null;
    $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta);
@endphp
<div>
    <label for="{{ $id }}" class="label-main mb-1">{{ $etiqueta }}</label>
    <input type="text"
           id="{{ $id }}"
           value="{{ $valor ?? '' }}"
           @if ($max) maxlength="{{ $max }}" @endif
           autocomplete="off"
           data-campo="{{ $ruta }}"
           class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
    <div class="mt-1 flex items-center justify-between gap-3">
        @if ($ayuda)
            <p class="text-xs text-secondary">{{ $ayuda }}</p>
        @endif
        @if ($max)
            <span class="ml-auto text-xs text-secondary" data-contador="{{ $ruta }}">{{ mb_strlen((string) ($valor ?? '')) }}/{{ $max }}</span>
        @endif
    </div>
</div>
