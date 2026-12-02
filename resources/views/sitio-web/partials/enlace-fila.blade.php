{{--
    Fila de enlace interno/externo para Navegación y pie.
    - El destino se elige de una lista; el route name no se escribe a mano.
    - Solo se envía el campo oculto `valor`; el selector y el texto son UI.
--}}
@php
    $enlace = is_array($enlace ?? null) ? $enlace : [];
    $destino = $enlace['destino'] ?? 'ruta';
    $valor = (string) ($enlace['valor'] ?? '');
    $etiqueta = (string) ($enlace['etiqueta'] ?? '');
    $visible = (bool) ($enlace['visible'] ?? true);
    $esRuta = $destino === 'ruta';
    $enLista = array_key_exists($valor, $destinos);
    $mostrarVisible = $mostrarVisible ?? true;
    $clasesGrid = $clasesGrid ?? 'sm:grid-cols-[1fr_10rem_minmax(0,1fr)_auto_auto]';
@endphp

<div data-enlace-row
     data-enlace-inicial="{{ $destino }}"
     class="grid grid-cols-1 gap-2 rounded-xl border border-main p-3 {{ $clasesGrid }}">
    <input name="{{ $base }}[etiqueta]" value="{{ $etiqueta }}" maxlength="40"
           placeholder="Etiqueta" aria-label="Etiqueta"
           class="input-main rounded-lg border px-3 py-2 text-sm">

    <select name="{{ $base }}[destino]" data-enlace-tipo aria-label="Tipo de destino"
            class="input-main rounded-lg border px-3 py-2 text-sm">
        <option value="ruta" @selected($destino === 'ruta')>Página del sitio</option>
        <option value="whatsapp" @selected($destino === 'whatsapp')>WhatsApp</option>
        <option value="url" @selected($destino === 'url')>Enlace externo</option>
        <option value="ancla" @selected($destino === 'ancla')>Sección de la página</option>
    </select>

    <div data-enlace-campo="ruta" @if (! $esRuta) hidden @endif>
        <select data-enlace-ruta aria-label="Página de destino"
                class="input-main w-full rounded-lg border px-3 py-2 text-sm">
            @if ($valor !== '' && ! $enLista)
                <option value="{{ $valor }}" selected>Personalizado ({{ $valor }})</option>
            @endif
            @foreach ($destinos as $ruta => $nombre)
                <option value="{{ $ruta }}" @selected($valor === $ruta)>{{ $nombre }}</option>
            @endforeach
        </select>
    </div>

    <input data-enlace-texto
           value="{{ $esRuta ? '' : $valor }}"
           @if ($esRuta) hidden @endif
           maxlength="300"
           placeholder="Mensaje, URL o sección"
           aria-label="Destino"
           class="input-main w-full rounded-lg border px-3 py-2 text-sm">

    <input type="hidden" name="{{ $base }}[valor]" data-enlace-valor value="{{ $valor }}">

    @if ($mostrarVisible)
        <label class="flex items-center gap-1.5 text-xs text-secondary">
            <input type="checkbox" name="{{ $base }}[visible]" value="1" @checked($visible)
                   class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
            Visible
        </label>
    @endif

    <button type="button" data-enlace-quitar
            class="rounded-lg px-2 text-xs text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20">
        Quitar
    </button>
</div>
