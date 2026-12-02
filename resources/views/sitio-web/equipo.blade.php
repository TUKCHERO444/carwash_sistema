@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6" data-equipo data-reordenar-url="{{ route('sitio-web.equipo.reordenar') }}">
    <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
    <div class="mt-1">
        <h1 class="text-2xl font-semibold text-primary">Equipo de la web</h1>
        <p class="mt-1 text-sm text-secondary">Las personas que se muestran en "Quiénes somos". Puedes ordenarlas y ocultarlas.</p>
    </div>

    @if (session('success'))
        <div role="alert" class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
        {{-- Listado --}}
        <section class="rounded-2xl border border-main bg-surface p-5">
            <h2 class="text-lg font-semibold text-primary">Personas</h2>
            <p class="mt-1 text-sm text-secondary">Ordena con las flechas. La primera persona aparece arriba.</p>

            <div class="mt-4 space-y-3" data-lista-equipo>
                @forelse ($equipo as $persona)
                    @php
                        $formKey = 'equipo-'.$persona->id;
                        $formEditado = old('form_key') === $formKey;
                    @endphp
                    <article class="rounded-xl border border-main bg-white p-3 dark:bg-slate-900" data-miembro data-id="{{ $persona->id }}">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-100 text-sm font-semibold text-navy-900 dark:bg-slate-800 dark:text-slate-100">
                                @if ($persona->foto)
                                    <img src="{{ $persona->foto }}" alt="{{ $persona->nombre }}" class="h-full w-full object-cover">
                                @else
                                    {{ mb_strtoupper(mb_substr($persona->nombre, 0, 1)) }}
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-primary">
                                    {{ $persona->nombre }}
                                    @if ($persona->trabajador_id)
                                        <span class="ml-1 rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-blue-700 dark:bg-blue-900/30 dark:text-blue-200">Trabajador</span>
                                    @endif
                                </p>
                                <p class="truncate text-xs text-secondary">{{ $persona->rol }}</p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $persona->visible ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200' : 'bg-gray-100 text-gray-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $persona->visible ? 'Visible' : 'Oculto' }}
                            </span>
                            <button type="button" data-subir aria-label="Subir {{ $persona->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
                            <button type="button" data-bajar aria-label="Bajar {{ $persona->nombre }}" class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
                        </div>

                        <details class="mt-3"{{ $formEditado ? ' open' : '' }}>
                            <summary class="cursor-pointer text-xs font-medium text-brand-cyan-600 hover:underline">Editar datos</summary>

                            <form method="POST" action="{{ route('sitio-web.equipo.update', $persona) }}" enctype="multipart/form-data"
                                  class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="form_key" value="{{ $formKey }}">
                                <input type="hidden" name="trabajador_id" value="{{ $formEditado ? old('trabajador_id', $persona->trabajador_id) : $persona->trabajador_id }}">
                                <input name="nombre" value="{{ $formEditado ? old('nombre', $persona->nombre) : $persona->nombre }}" maxlength="80" aria-label="Nombre" class="input-main rounded-lg border px-3 py-2 text-sm">
                                <input name="rol" value="{{ $formEditado ? old('rol', $persona->rol) : $persona->rol }}" maxlength="80" aria-label="Rol" class="input-main rounded-lg border px-3 py-2 text-sm">
                                <textarea name="detalle" rows="3" maxlength="300" aria-label="Descripción" class="input-main rounded-lg border px-3 py-2 text-sm sm:col-span-2">{{ $formEditado ? old('detalle', $persona->detalle) : $persona->detalle }}</textarea>
                                <div class="sm:col-span-2">
                                    <label class="text-xs text-secondary">Foto (opcional: sube un archivo o pega una URL)</label>
                                    <div class="mt-1 flex flex-wrap items-center gap-2">
                                        <input type="file" name="foto" accept="image/*" class="input-main rounded-lg border px-3 py-1.5 text-xs">
                                        <input name="foto_url" value="{{ $formEditado ? old('foto_url', $persona->foto) : $persona->foto }}" placeholder="https://..." aria-label="URL de la foto" class="input-main min-w-[12rem] flex-1 rounded-lg border px-3 py-1.5 text-sm">
                                    </div>
                                </div>
                                <select name="icono" aria-label="Ícono" class="input-main rounded-lg border px-3 py-2 text-sm">
                                    @foreach ($iconos as $icono => $nombreIcono)
                                        <option value="{{ $icono }}" @selected(($formEditado ? old('icono', $persona->icono) : $persona->icono) === $icono)>{{ $nombreIcono }}</option>
                                    @endforeach
                                </select>
                                <label class="flex items-center gap-2 text-sm text-primary">
                                    <input type="checkbox" name="visible" value="1" @checked($formEditado ? old('visible') : $persona->visible) class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                                    Mostrar en la web
                                </label>
                                @if ($formEditado && $errors->any())
                                    <ul class="list-inside list-disc rounded-lg border border-red-200 bg-red-50 p-2 text-xs text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200 sm:col-span-2">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                <div class="flex items-center gap-2 sm:col-span-2">
                                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Guardar</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('sitio-web.equipo.destroy', $persona) }}" class="mt-2"
                                  onsubmit="return confirm('¿Retirar a {{ $persona->nombre }} del equipo de la web?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-red-600 hover:underline">Retirar del equipo</button>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="rounded-lg border border-dashed border-main p-6 text-center text-sm text-secondary">Aún no hay personas. Agrega la primera a la derecha.</p>
                @endforelse
            </div>
        </section>

        {{-- Alta --}}
        <section class="rounded-2xl border border-main bg-surface p-5">
            <h2 class="text-lg font-semibold text-primary">Agregar persona</h2>
            <p class="mt-1 text-sm text-secondary">Se suma al final; luego puedes ordenarla.</p>

            @php $formNuevo = old('form_key') === 'equipo-nuevo'; @endphp
            <form method="POST" action="{{ route('sitio-web.equipo.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                @csrf
                <input type="hidden" name="form_key" value="equipo-nuevo">
                <div>
                    <label class="label-main mb-1" for="equipo-trabajador">Trabajador activo (opcional)</label>
                    @if ($trabajadores->isEmpty())
                        <p class="rounded-lg border border-dashed border-main px-3 py-2 text-xs text-secondary">
                            No hay trabajadores activos disponibles para vincular. Puedes agregar a alguien manualmente.
                        </p>
                    @else
                        <select id="equipo-trabajador" name="trabajador_id" data-equipo-trabajador class="input-main w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="">Agregar manualmente</option>
                            @foreach ($trabajadores as $trabajador)
                                <option value="{{ $trabajador->id }}"
                                        data-nombre="{{ $trabajador->nombre_completo }}"
                                        data-foto="{{ $trabajador->foto_url }}"
                                        @selected($formNuevo && (string) old('trabajador_id') === (string) $trabajador->id)>
                                    {{ $trabajador->nombre_completo }} — DNI {{ $trabajador->dni }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-secondary">
                            Toma nombre y foto del módulo de Trabajadores (solo activos). El rol y la descripción se completan aquí.
                        </p>
                        <div data-equipo-preview class="mt-2 hidden items-center gap-2">
                            <img data-equipo-preview-img src="" alt="" class="h-12 w-12 rounded-full border border-main object-cover">
                            <span class="text-xs text-secondary">Foto del trabajador seleccionado</span>
                        </div>
                    @endif
                </div>
                <div>
                    <label class="label-main mb-1" for="equipo-nombre">Nombre</label>
                    <input id="equipo-nombre" name="nombre" maxlength="80" data-equipo-nombre class="input-main w-full rounded-lg border px-3 py-2 text-sm" value="{{ $formNuevo ? old('nombre') : '' }}">
                </div>
                <div>
                    <label class="label-main mb-1" for="equipo-rol">Rol</label>
                    <input id="equipo-rol" name="rol" required maxlength="80" placeholder="Ej. Lavador y detallista" class="input-main w-full rounded-lg border px-3 py-2 text-sm" value="{{ $formNuevo ? old('rol') : '' }}">
                </div>
                <div>
                    <label class="label-main mb-1" for="equipo-detalle">Descripción</label>
                    <textarea id="equipo-detalle" name="detalle" rows="3" maxlength="300" class="input-main w-full rounded-lg border px-3 py-2 text-sm">{{ $formNuevo ? old('detalle') : '' }}</textarea>
                </div>
                <div>
                    <label class="label-main mb-1" for="equipo-foto">Foto</label>
                    <input id="equipo-foto" type="file" name="foto" accept="image/*" class="input-main w-full rounded-lg border px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-secondary">Ideal cuadrada. Si eliges un trabajador, se usa su foto; si subes una, prevalece. Sin foto se muestran las iniciales.</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label-main mb-1" for="equipo-icono">Ícono</label>
                        <select id="equipo-icono" name="icono" class="input-main w-full rounded-lg border px-3 py-2 text-sm">
                            @foreach ($iconos as $icono => $nombreIcono)
                                <option value="{{ $icono }}" @selected($formNuevo && old('icono') === $icono)>{{ $nombreIcono }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="mt-6 flex items-center gap-2 text-sm text-primary">
                        <input type="checkbox" name="visible" value="1" @checked($formNuevo ? old('visible') : true) class="h-4 w-4 rounded border-main dark:bg-slate-800 text-blue-600 focus:ring-blue-500">
                        Visible
                    </label>
                </div>
                @if ($formNuevo && $errors->any())
                    <ul class="list-inside list-disc rounded-lg border border-red-200 bg-red-50 p-2 text-xs text-red-700 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Agregar al equipo</button>
            </form>
        </section>
    </div>
</div>
@endsection

@vite('resources/js/sitio-web/equipo.js')
