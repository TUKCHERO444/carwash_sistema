@php
    $p = $documento;
    $variables = [
        '{{negocio}}' => 'Nombre del negocio',
        '{{razon_social}}' => 'Razón social',
        '{{ruc}}' => 'RUC',
        '{{email}}' => 'Correo',
        '{{telefono}}' => 'Teléfono',
        '{{direccion}}' => 'Dirección',
        '{{horario}}' => 'Horario',
        '{{ultima_actualizacion}}' => 'Última actualización',
    ];
@endphp
<div class="space-y-5" data-panel-pagina>
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900/40 dark:bg-amber-900/20 dark:text-amber-200">
        Si dejas el contenido vacío, la web muestra el texto legal del sistema. Puedes usar variables para que los datos se actualicen solos.
    </div>

    <div class="space-y-4">
        <h2 class="text-base font-semibold text-primary">Página legal</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'titulo', 'etiqueta' => 'Título', 'valor' => $p['titulo'] ?? '', 'max' => 100])

        <div>
            <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                <label for="legal-contenido" class="label-main">Contenido</label>
                <div class="flex flex-wrap gap-1">
                    <button type="button" data-formato="strong" class="rounded border border-main px-2 py-0.5 text-xs font-bold text-secondary hover:bg-gray-50 dark:hover:bg-slate-800" title="Negrita">B</button>
                    <button type="button" data-formato="em" class="rounded border border-main px-2 py-0.5 text-xs italic text-secondary hover:bg-gray-50 dark:hover:bg-slate-800" title="Cursiva">I</button>
                    <button type="button" data-formato="h2" class="rounded border border-main px-2 py-0.5 text-xs font-semibold text-secondary hover:bg-gray-50 dark:hover:bg-slate-800" title="Título">H2</button>
                    <button type="button" data-formato="ul" class="rounded border border-main px-2 py-0.5 text-xs text-secondary hover:bg-gray-50 dark:hover:bg-slate-800" title="Lista">Lista</button>
                    <button type="button" data-formato="a" class="rounded border border-main px-2 py-0.5 text-xs text-secondary hover:bg-gray-50 dark:hover:bg-slate-800" title="Enlace">Enlace</button>
                </div>
            </div>
            <textarea id="legal-contenido" rows="18" data-campo="contenido" data-legal-contenido
                      class="w-full px-3 py-2 border rounded-lg font-mono text-xs leading-relaxed focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">{{ $p['contenido'] ?? '' }}</textarea>
            <p class="mt-1 text-xs text-secondary">Acepta párrafos, títulos (h2/h3), listas, negrita y enlaces. Usa los botones para dar formato o escribe las etiquetas.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-legal-cargar data-url="{{ route('sitio-web.texto-base', $pagina->slug) }}"
                    class="rounded-lg border border-main px-3 py-1.5 text-xs font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                Cargar texto actual del sistema
            </button>
            <button type="button" data-legal-restaurar
                    class="text-xs font-medium text-red-600 hover:underline">
                Quitar contenido propio y volver al texto del sistema
            </button>
        </div>

        <div class="flex flex-wrap gap-1.5" data-legal-variables>
            @foreach ($variables as $variable => $nombre)
                <button type="button" data-variable="{{ $variable }}"
                        class="rounded-md border border-main px-2 py-1 text-xs text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                    + {{ $nombre }}
                </button>
            @endforeach
        </div>

        <div>
            <label for="legal-actualizado" class="label-main mb-1">Última actualización</label>
            <input type="date" id="legal-actualizado" data-campo="actualizado_en"
                   value="{{ $p['actualizado_en'] ?? '' }}"
                   class="w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-colors input-main">
            <p class="mt-1 text-xs text-secondary">Se muestra al pie de la página.</p>
        </div>
    </div>
</div>
