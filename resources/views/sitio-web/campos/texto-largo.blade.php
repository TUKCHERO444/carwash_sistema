{{-- Campo de texto largo. --}}
@php
    $max = $max ?? 2000;
    $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta);
@endphp
<div>
    <label for="{{ $id }}" class="label-main mb-1">{{ $etiqueta }}</label>
    <textarea id="{{ $id }}"
              rows="{{ $filas ?? 4 }}"
              maxlength="{{ $max }}"
              data-campo="{{ $ruta }}"
              class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">{{ $valor ?? '' }}</textarea>
    <div class="mt-1 flex items-center justify-between gap-3">
        @if ($ayuda ?? null)
            <p class="text-xs text-secondary">{{ $ayuda }}</p>
        @endif
        <span class="ml-auto text-xs text-secondary" data-contador="{{ $ruta }}">{{ mb_strlen((string) ($valor ?? '')) }}/{{ $max }}</span>
    </div>
</div>
