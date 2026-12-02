@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6" data-vitrina
     data-upload-url="{{ route('sitio-web.medios.store') }}"
     data-reordenar-categorias="{{ route('sitio-web.vitrina.categorias.reordenar') }}"
     data-reordenar-marcas="{{ route('sitio-web.vitrina.marcas.reordenar') }}">
    <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
    <div class="mt-1">
        <h1 class="text-2xl font-semibold text-primary">Vitrina</h1>
        <p class="mt-1 text-sm text-secondary">Elige qué categorías y marcas se ven en la web y en qué orden. Los cambios se aplican al instante.</p>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
        {{-- Categorías --}}
        <section class="rounded-2xl border border-main bg-surface p-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-primary">Categorías del mosaico</h2>
                    <p class="mt-1 text-sm text-secondary">Solo se publican las que tienen productos activos.</p>
                </div>
                <a href="{{ route('categorias.index') }}" class="text-xs font-medium text-brand-cyan-600 hover:underline">Gestionar</a>
            </div>

            <div class="mt-4 space-y-2" data-lista-categorias>
                @forelse ($categorias as $categoria)
                    <div class="rounded-xl border border-main bg-white p-3 dark:bg-slate-900" data-categoria data-id="{{ $categoria->id }}"
                         data-url="{{ route('sitio-web.vitrina.categoria', $categoria) }}">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-secondary" aria-hidden="true">⠿</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-primary">{{ $categoria->nombre }}</span>
                                <span class="block text-xs text-secondary">{{ $categoria->activos_count }} producto(s) activo(s)</span>
                            </span>
                            <label class="flex items-center gap-1.5 text-xs text-secondary">
                                <input type="checkbox" data-vitrina-visible value="1" @checked($categoria->visible_web)
                                       class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                                Visible
                            </label>
                            <button type="button" data-subir aria-label="Subir {{ $categoria->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
                            <button type="button" data-bajar aria-label="Bajar {{ $categoria->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
                        </div>

                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <label class="text-xs text-secondary">
                                Ícono
                                <select data-vitrina-icono class="input-main mt-1 w-full rounded-lg border px-2 py-1.5 text-sm">
                                    @foreach ($iconos as $icono => $nombre)
                                        <option value="{{ $icono }}" @selected($categoria->icono === $icono)>{{ $nombre }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-xs text-secondary">
                                Imagen del tile
                                <span class="mt-1 flex gap-1">
                                    <input data-vitrina-imagen value="{{ $categoria->imagen }}" placeholder="https://..." class="input-main w-full rounded-lg border px-2 py-1.5 text-sm">
                                    <label class="cursor-pointer rounded-lg border border-main px-2 py-1 text-xs text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">
                                        Subir
                                        <input type="file" class="sr-only" data-vitrina-archivo accept="image/*">
                                    </label>
                                </span>
                            </label>
                        </div>

                        @if ($categoria->activos_count === 0)
                            <p class="mt-2 text-xs text-amber-700 dark:text-amber-300">Sin productos activos: no se mostrará aunque esté visible.</p>
                        @endif
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-main p-6 text-center text-sm text-secondary">Aún no hay categorías.</p>
                @endforelse
            </div>
        </section>

        {{-- Marcas --}}
        <section class="rounded-2xl border border-main bg-surface p-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-primary">Marcas visibles</h2>
                    <p class="mt-1 text-sm text-secondary">Aparecen en la portada y en la página de marcas.</p>
                </div>
                <a href="{{ route('marcas.index') }}" class="text-xs font-medium text-brand-cyan-600 hover:underline">Gestionar</a>
            </div>

            <div class="mt-4 space-y-2" data-lista-marcas>
                @forelse ($marcas as $marca)
                    <div class="flex items-center gap-2 rounded-xl border border-main bg-white p-2 dark:bg-slate-900" data-marca data-id="{{ $marca->id }}"
                         data-url="{{ route('sitio-web.vitrina.marca', $marca) }}">
                        <span class="text-secondary" aria-hidden="true">⠿</span>
                        <span class="flex h-9 w-12 shrink-0 items-center justify-center overflow-hidden rounded-md bg-gray-50 dark:bg-slate-800">
                            @if ($marca->foto_url)
                                <img src="{{ $marca->foto_url }}" alt="{{ $marca->nombre }}" class="h-full w-full object-contain">
                            @else
                                <span class="text-[10px] font-bold text-navy-900">{{ $marca->nombre }}</span>
                            @endif
                        </span>
                        <span class="min-w-0 flex-1 truncate text-sm font-medium text-primary">{{ $marca->nombre }}</span>
                        <label class="flex items-center gap-1.5 text-xs text-secondary">
                            <input type="checkbox" data-vitrina-visible value="1" @checked($marca->visible_web)
                                   class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                            Visible
                        </label>
                        <button type="button" data-subir aria-label="Subir {{ $marca->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
                        <button type="button" data-bajar aria-label="Bajar {{ $marca->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-main p-6 text-center text-sm text-secondary">Aún no hay marcas.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@vite('resources/js/sitio-web/vitrina.js')
