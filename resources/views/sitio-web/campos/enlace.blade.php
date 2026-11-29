{{-- Enlace: tipo de destino + valor. --}}
@php
    $enlace = is_array($valor ?? null) ? $valor : ['tipo' => 'ruta', 'valor' => ''];
    $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta);
@endphp
<div class="space-y-2">
    <p class="label-main">{{ $etiqueta }}</p>
    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <select data-campo="{{ $ruta }}.tipo" aria-label="Tipo de destino de {{ $etiqueta }}"
                class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
            <option value="ruta" @selected(($enlace['tipo'] ?? 'ruta') === 'ruta')>Página del sitio</option>
            <option value="whatsapp" @selected(($enlace['tipo'] ?? '') === 'whatsapp')>WhatsApp (mensaje)</option>
            <option value="url" @selected(($enlace['tipo'] ?? '') === 'url')>Enlace externo</option>
            <option value="ancla" @selected(($enlace['tipo'] ?? '') === 'ancla')>Sección de esta página</option>
        </select>
        <input type="text" data-campo="{{ $ruta }}.valor" value="{{ $enlace['valor'] ?? '' }}"
               placeholder="Ej. publica.servicios, https://... o un mensaje"
               aria-label="Destino de {{ $etiqueta }}"
               class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
    </div>
    <p class="text-xs text-secondary">
        Página interna: usa el nombre de la ruta (ej. <code>publica.servicios</code>). WhatsApp: escribe el mensaje que se enviará.
    </p>
</div>
