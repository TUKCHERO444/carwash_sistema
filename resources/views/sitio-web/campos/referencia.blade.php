{{-- Selector de servicios/productos con orden por botones. --}}
@php
    $seleccion = array_values(array_map('intval', is_array($valor) ? $valor : []));
    $items = $catalogo[$entidad] ?? [];
    $porId = collect($items)->keyBy('id');
@endphp

<div data-referencia data-ruta="{{ $ruta }}" data-max="{{ $max }}">
    <p class="label-main mb-1">{{ $etiqueta }}</p>
    @if ($ayuda ?? null)
        <p class="text-xs text-secondary">{{ $ayuda }}</p>
    @endif

    <div class="mt-3 grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-secondary">En la portada</p>
            <ul data-referencia-seleccion class="space-y-2">
                @foreach ($seleccion as $id)
                    @php $item = $porId->get($id); @endphp
                    @if ($item)
                        <li data-ref-item data-id="{{ $item['id'] }}"
                            class="flex items-center gap-2 rounded-lg border border-main bg-white p-2 dark:bg-slate-900">
                            <span class="h-9 w-9 shrink-0 overflow-hidden rounded-md bg-slate-100 dark:bg-slate-800">
                                @if ($item['imagen'])
                                    <img src="{{ $item['imagen'] }}" alt="" class="h-full w-full object-cover">
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm text-primary">{{ $item['nombre'] }}</span>
                                <span class="block truncate text-xs text-secondary">{{ $item['detalle'] ?? '' }}</span>
                            </span>
                            <button type="button" data-ref-subir aria-label="Subir {{ $item['nombre'] }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
                            <button type="button" data-ref-bajar aria-label="Bajar {{ $item['nombre'] }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
                            <button type="button" data-ref-quitar aria-label="Quitar {{ $item['nombre'] }}" class="rounded p-1 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20">×</button>
                        </li>
                    @endif
                @endforeach
            </ul>
            <p data-referencia-vacio class="mt-2 text-xs text-secondary {{ count($seleccion) > 0 ? 'hidden' : '' }}">
                Sin selección: se muestran automáticamente los primeros activos.
            </p>
        </div>

        <div>
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-secondary">Catálogo</p>
            <input type="search" data-ref-buscar placeholder="Buscar..."
                   class="mb-2 w-full rounded-lg border px-3 py-1.5 text-sm input-main focus:outline-none focus:ring-2 focus:ring-blue-500">
            <div class="max-h-64 space-y-1 overflow-y-auto pr-1">
                @foreach ($items as $item)
                    <button type="button"
                            data-ref-agregar
                            data-id="{{ $item['id'] }}"
                            data-nombre="{{ $item['nombre'] }}"
                            data-detalle="{{ $item['detalle'] ?? '' }}"
                            data-imagen="{{ $item['imagen'] ?? '' }}"
                            class="flex w-full items-center gap-2 rounded-lg border border-transparent p-1.5 text-left transition-colors hover:border-main hover:bg-gray-50 dark:hover:bg-slate-800">
                        <span class="h-8 w-8 shrink-0 overflow-hidden rounded-md bg-slate-100 dark:bg-slate-800">
                            @if ($item['imagen'])
                                <img src="{{ $item['imagen'] }}" alt="" class="h-full w-full object-cover">
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm text-primary">{{ $item['nombre'] }}</span>
                            <span class="block truncate text-xs text-secondary">{{ $item['detalle'] ?? '' }}</span>
                        </span>
                        <span class="text-lg leading-none text-brand-cyan-600">+</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <template data-ref-template>
        <li data-ref-item data-id="" class="flex items-center gap-2 rounded-lg border border-main bg-white p-2 dark:bg-slate-900">
            <span class="h-9 w-9 shrink-0 overflow-hidden rounded-md bg-slate-100 dark:bg-slate-800" data-ref-img-wrap>
                <img src="" alt="" class="h-full w-full object-cover" data-ref-img>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm text-primary" data-ref-nombre></span>
                <span class="block truncate text-xs text-secondary" data-ref-detalle></span>
            </span>
            <button type="button" data-ref-subir aria-label="Subir" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
            <button type="button" data-ref-bajar aria-label="Bajar" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
            <button type="button" data-ref-quitar aria-label="Quitar" class="rounded p-1 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20">×</button>
        </li>
    </template>
</div>
