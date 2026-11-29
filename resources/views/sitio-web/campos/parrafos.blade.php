{{-- Párrafos separados por una línea en blanco. --}}
@php
    $texto = implode("\n\n", is_array($valor) ? $valor : []);
    $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta);
    $max = $max ?? 8;
@endphp
<div>
    <label for="{{ $id }}" class="label-main mb-1">{{ $etiqueta }}</label>
    <textarea id="{{ $id }}" rows="7" data-parrafos data-campo="{{ $ruta }}"
              class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main"
              placeholder="Escribe un párrafo y deja una línea en blanco para separar el siguiente.">{{ $texto }}</textarea>
    <p class="mt-1 text-xs text-secondary">Separa los párrafos con una línea en blanco (máximo {{ $max }}).</p>
</div>
