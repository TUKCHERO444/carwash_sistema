@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Mi sitio</h1>
            <p class="mt-1 text-sm text-secondary">
                Controla la página pública sin tocar código. Los cambios se guardan como borrador y recién se ven al publicar.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('inicio') }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                Ver mi sitio
            </a>
            @can('publicar-sitio-web')
                <form method="POST" action="{{ route('sitio-web.publicar-todo') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 transition-colors">
                        Publicar todo
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div role="alert" class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    {{-- Estado general --}}
    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="rounded-2xl border border-main bg-surface p-5 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-secondary">Configuración del sitio</p>
                    <p class="mt-1 text-2xl font-semibold text-primary">{{ 100 - (int) round($pendientes / max(1, count($checklist)) * 100) }}% completa</p>
                </div>
                @if ($pendientes > 0)
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-900/30 dark:text-amber-200">
                        {{ $pendientes }} recomendación(es)
                    </span>
                @else
                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800 dark:bg-green-900/30 dark:text-green-200">
                        Todo listo
                    </span>
                @endif
            </div>

            <div class="mt-4 h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-slate-700">
                <div class="h-full rounded-full bg-brand-cyan-500" style="width: {{ 100 - (int) round($pendientes / max(1, count($checklist)) * 100) }}%"></div>
            </div>

            <ul class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach ($checklist as $item)
                    <li>
                        <a href="{{ $item['url'] }}" class="flex items-start gap-2 rounded-lg p-2 text-sm transition-colors hover:bg-gray-50 dark:hover:bg-slate-800">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $item['ok'] ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' }}">
                                @if ($item['ok'])
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                @else
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/></svg>
                                @endif
                            </span>
                            <span>
                                <span class="block font-medium text-primary">{{ $item['etiqueta'] }}</span>
                                <span class="block text-xs text-secondary">{{ $item['detalle'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="rounded-2xl border border-main bg-surface p-5">
            <p class="text-xs font-semibold uppercase tracking-widest text-secondary">Accesos rápidos</p>
            <div class="mt-3 space-y-2">
                <a href="{{ route('sitio-web.identidad') }}" class="flex items-center justify-between rounded-lg border border-main px-3 py-2.5 text-sm font-medium text-primary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                    Identidad y contacto
                    <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('sitio-web.navegacion') }}" class="flex items-center justify-between rounded-lg border border-main px-3 py-2.5 text-sm font-medium text-primary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                    Navegación y pie de página
                    <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('sitio-web.vitrina') }}" class="flex items-center justify-between rounded-lg border border-main px-3 py-2.5 text-sm font-medium text-primary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                    Vitrina: categorías y marcas
                    <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('sitio-web.equipo') }}" class="flex items-center justify-between rounded-lg border border-main px-3 py-2.5 text-sm font-medium text-primary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                    Equipo de la web
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="mt-5 rounded-xl bg-blue-50 p-3 text-xs text-blue-800 dark:bg-blue-900/20 dark:text-blue-200">
                <p class="font-semibold">Flujo recomendado</p>
                <p class="mt-1">Elige una página, edita con la vista previa al costado y publica cuando esté lista. Puedes deshacer desde el historial.</p>
            </div>
        </div>
    </div>

    {{-- Páginas --}}
    <h2 class="mt-8 text-lg font-semibold text-primary">Páginas</h2>
    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($paginas as $item)
            <article class="flex flex-col rounded-2xl border border-main bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="truncate text-base font-semibold text-primary">{{ $item['nombre'] }}</h3>
                        <p class="mt-1 text-xs text-secondary">
                            @if ($item['publicado_en'])
                                Publicado {{ $item['publicado_en']->diffForHumans() }} · v{{ $item['version'] }}
                            @else
                                Aún no publicado
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold
                        {{ $item['estado'] === 'borrador'
                            ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200'
                            : ($item['estado'] === 'publicado'
                                ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200'
                                : 'bg-gray-100 text-gray-700 dark:bg-slate-800 dark:text-slate-200') }}">
                        {{ $item['estado'] === 'borrador' ? 'Con cambios' : ($item['estado'] === 'publicado' ? 'Publicado' : 'Sin publicar') }}
                    </span>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <a href="{{ $item['url'] }}"
                       class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-700 transition-colors">
                        Editar
                    </a>
                    <a href="{{ route('sitio-web.historial', $item['slug']) }}"
                       class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                        Historial
                    </a>
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
