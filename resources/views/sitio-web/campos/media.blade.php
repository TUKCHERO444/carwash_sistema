{{-- Imagen o video: URL + subida + vista previa. --}}
@php
    $id = 'campo-'.str_replace(['.', '[', ']'], '-', $ruta);
    $url = (string) ($valor ?? '');
    $esVideo = preg_match('/\.(mp4|webm|mov)(\?|$)/i', $url) === 1;
@endphp
<div data-media data-campo="{{ $ruta }}">
    <label for="{{ $id }}" class="label-main mb-1">{{ $etiqueta }}</label>
    <div class="flex items-stretch gap-2">
        <input type="text" id="{{ $id }}" data-media-url data-campo="{{ $ruta }}" value="{{ $url }}"
               placeholder="https://... o sube un archivo"
               class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
        <label class="inline-flex cursor-pointer items-center justify-center rounded-lg border border-main px-3 text-xs font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800 transition-colors">
            Subir
            <input type="file" class="sr-only" data-media-file accept="image/*,video/mp4,video/webm">
        </label>
    </div>
    <div class="mt-2 hidden overflow-hidden rounded-lg border border-main bg-gray-50 dark:bg-slate-900" data-media-preview>
        <img src="" alt="Vista previa" class="h-32 w-full object-cover" data-media-img>
        <video src="" class="h-32 w-full object-cover" data-media-video controls muted hidden></video>
    </div>
    @if ($ayuda ?? null)
        <p class="mt-1 text-xs text-secondary">{{ $ayuda }}</p>
    @endif
    <p class="mt-1 hidden text-xs text-red-600" data-media-error></p>
</div>
