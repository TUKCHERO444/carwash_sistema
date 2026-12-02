@extends('layouts.app')

@section('content')
@php
    $nav = $ajustes['navegacion'];
    $pie = $ajustes['pie'];
    $seo = $ajustes['seo'];
    $destinosPie = collect($destinos)
        ->except(['publica.terminos', 'publica.privacidad', 'publica.reclamaciones'])
        ->all();
@endphp
<div class="p-4 sm:p-6" data-ajustes data-upload-url="{{ route('sitio-web.medios.store') }}">
    <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
    <div class="mt-1">
        <h1 class="text-2xl font-semibold text-primary">Navegación y pie de página</h1>
        <p class="mt-1 text-sm text-secondary">Menú principal, enlaces del pie y datos para buscadores.</p>
    </div>

    @if (session('success'))
        <div role="alert" class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="mt-6 space-y-6">
        {{-- Menú --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'navegacion') }}" class="rounded-2xl border border-main bg-surface p-5" data-enlaces-form>
            @csrf
            <h2 class="text-lg font-semibold text-primary">Menú principal</h2>
            <p class="mt-1 text-sm text-secondary">Arrastra o usa las flechas para ordenar. El submenú de Productos se genera con las categorías activas.</p>

            <label class="mt-4 flex items-center gap-2 text-sm text-primary">
                <input type="checkbox" name="datos[mostrar_categorias]" value="1" @checked(! empty($nav['mostrar_categorias'])) class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                Mostrar categorías en el submenú de Productos
            </label>

            <div class="mt-4 space-y-2" data-lista-enlaces data-prefijo="datos[enlaces]">
                @foreach ($nav['enlaces'] as $i => $enlace)
                    @include('sitio-web.partials.enlace-fila', [
                        'base' => "datos[enlaces][{$i}]",
                        'enlace' => $enlace,
                        'destinos' => $destinos,
                        'mostrarVisible' => true,
                    ])
                @endforeach

                <template data-enlace-template>
                    @include('sitio-web.partials.enlace-fila', [
                        'base' => 'datos[enlaces][__INDEX__]',
                        'enlace' => [],
                        'destinos' => $destinos,
                        'mostrarVisible' => true,
                    ])
                </template>
            </div>

            <button type="button" data-enlace-agregar class="mt-3 rounded-lg border border-dashed border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600">+ Agregar enlace</button>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>

        {{-- Pie --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'pie') }}" class="rounded-2xl border border-main bg-surface p-5">
            @csrf
            <h2 class="text-lg font-semibold text-primary">Pie de página</h2>
            <p class="mt-1 text-sm text-secondary">Frase de marca y columnas de enlaces.</p>

            <div class="mt-4">
                <label class="label-main mb-1" for="pie-frase">Frase de marca</label>
                <textarea id="pie-frase" name="datos[frase]" rows="3" maxlength="400" class="input-main w-full rounded-lg border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">{{ $pie['frase'] }}</textarea>
            </div>

            {{-- Columnas editables --}}
            <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                @foreach (($pie['columnas'] ?? []) as $ci => $columna)
                    <div class="rounded-xl border border-main p-4">
                        <label class="label-main mb-1" for="pie-col-{{ $ci }}">Título de la columna</label>
                        <input id="pie-col-{{ $ci }}" name="datos[columnas][{{ $ci }}][titulo]" value="{{ $columna['titulo'] }}" maxlength="40" class="input-main mb-3 w-full rounded-lg border px-3 py-2 text-sm">

                        <div class="space-y-2" data-lista-enlaces data-prefijo="datos[columnas][{{ $ci }}][enlaces]">
                            @foreach (($columna['enlaces'] ?? []) as $ei => $enlace)
                                @include('sitio-web.partials.enlace-fila', [
                                    'base' => "datos[columnas][{$ci}][enlaces][{$ei}]",
                                    'enlace' => $enlace,
                                    'destinos' => $destinosPie,
                                    'mostrarVisible' => false,
                                    'clasesGrid' => 'sm:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1fr)_auto]',
                                ])
                            @endforeach

                            <template data-enlace-template>
                                @include('sitio-web.partials.enlace-fila', [
                                    'base' => "datos[columnas][{$ci}][enlaces][__INDEX__]",
                                    'enlace' => [],
                                    'destinos' => $destinosPie,
                                    'mostrarVisible' => false,
                                    'clasesGrid' => 'sm:grid-cols-[minmax(0,1fr)_9rem_minmax(0,1fr)_auto]',
                                ])
                            </template>
                        </div>
                        <button type="button" data-enlace-agregar class="mt-2 text-xs font-medium text-brand-cyan-600 hover:underline">+ Agregar enlace</button>
                    </div>
                @endforeach
            </div>

            {{-- Enlaces legales fijos --}}
            <div class="mt-4 rounded-xl border border-dashed border-main bg-gray-50 p-4 dark:bg-slate-900/40">
                <p class="text-sm font-semibold text-primary">Enlaces legales (fijos del sistema)</p>
                <p class="mt-1 text-xs text-secondary">
                    Se mantienen siempre publicados para evitar que un cambio accidental deje la web sin sus páginas legales. No se editan aquí.
                </p>
                <ul class="mt-3 space-y-1 text-sm text-secondary">
                    @foreach ($enlacesLegales as $enlace)
                        <li class="flex items-center gap-2">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan-500" aria-hidden="true"></span>
                            {{ $enlace['etiqueta'] }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>

        {{-- SEO global --}}
        <form method="POST" action="{{ route('sitio-web.ajustes.guardar', 'seo') }}" class="rounded-2xl border border-main bg-surface p-5">
            @csrf
            <h2 class="text-lg font-semibold text-primary">Datos para buscadores</h2>
            <p class="mt-1 text-sm text-secondary">Se usan cuando una página no define su propio SEO.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="label-main mb-1" for="seo-titulo">Título del sitio</label>
                    <input id="seo-titulo" name="datos[titulo_sitio]" value="{{ $seo['titulo_sitio'] }}" maxlength="70" class="input-main w-full rounded-lg border px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="label-main mb-1" for="seo-descripcion">Descripción</label>
                    <textarea id="seo-descripcion" name="datos[descripcion]" rows="3" maxlength="180" class="input-main w-full rounded-lg border px-3 py-2 text-sm">{{ $seo['descripcion'] }}</textarea>
                </div>
                <div>
                    <label class="label-main mb-1" for="seo-imagen">Imagen al compartir</label>
                    <input id="seo-imagen" name="datos[imagen]" value="{{ $seo['imagen'] }}" data-ajuste-media class="input-main w-full rounded-lg border px-3 py-2 text-sm">
                    <label class="mt-2 inline-flex cursor-pointer rounded-lg border border-main px-3 py-1.5 text-xs font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">
                        Subir imagen
                        <input type="file" class="sr-only" data-ajuste-archivo accept="image/*">
                    </label>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button type="submit" name="accion" value="borrador" class="rounded-lg border border-main px-4 py-2 text-sm font-medium text-secondary hover:bg-gray-50 dark:hover:bg-slate-800">Guardar borrador</button>
                @can('publicar-sitio-web')
                    <button type="submit" name="accion" value="publicar" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Publicar</button>
                @endcan
            </div>
        </form>
    </div>
</div>
@endsection

@vite('resources/js/sitio-web/ajustes.js')
