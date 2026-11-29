{{-- Selector simple. --}}
@php $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta); @endphp
<div>
    <label for="{{ $id }}" class="label-main mb-1">{{ $etiqueta }}</label>
    <select id="{{ $id }}" data-campo="{{ $ruta }}"
            class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
        @foreach ($opciones as $clave => $texto)
            <option value="{{ $clave }}" @selected((string) ($valor ?? '') === (string) $clave)>{{ $texto }}</option>
        @endforeach
    </select>
    @if ($ayuda ?? null)
        <p class="mt-1 text-xs text-secondary">{{ $ayuda }}</p>
    @endif
</div>
