@extends('layouts.app')

@section('content')
@php
    $esInicio = $pagina->slug === 'inicio';
    $bloques = $documento['bloques'] ?? [];
    $orden = $documento['orden'] ?? array_keys($bloques);
    $publicUrl = match ($pagina->slug) {
        'inicio' => route('inicio'),
        'servicios' => route('publica.servicios'),
        'productos' => route('publica.productos'),
        'marcas' => route('publica.marcas'),
        'quienes-somos' => route('publica.quienes-somos'),
        'cotiza' => route('publica.cotiza'),
        'legal-terminos' => route('publica.terminos'),
        'legal-privacidad' => route('publica.privacidad'),
        'legal-reclamaciones' => route('publica.reclamaciones'),
        default => route('inicio'),
    };
@endphp

<div class="flex min-h-full flex-col p-4 sm:p-6"
     data-sitio-editor
     data-pagina="{{ $pagina->slug }}"
     data-save-url="{{ route('sitio-web.borrador', $pagina->slug) }}"
     data-upload-url="{{ route('sitio-web.medios.store') }}"
     data-updated-at="{{ $pagina->updated_at?->toIso8601String() }}"
     data-preview-src="{{ $previewUrl }}">

    {{-- Encabezado --}}
    <div class="mb-4 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="min-w-0">
            <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-semibold text-primary">{{ $pagina->nombre }}</h1>
                <span data-estado-chip
                      class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $cambios ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200' : ($pagina->publicado_en ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200' : 'bg-gray-100 text-gray-700 dark:bg-slate-800 dark:text-slate-200') }}">
                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                    <span data-estado-texto>{{ $cambios ? 'Cambios sin publicar' : ($pagina->publicado_en ? 'Publicado' : 'Sin publicar') }}</span>
                </span>
                <span class="text-xs text-secondary" data-save-status aria-live="polite"></span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $previewUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                Vista previa
            </a>
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                Ver en la web
            </a>
            <a href="{{ route('sitio-web.historial', $pagina->slug) }}"
               class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                Historial
            </a>
            @if ($cambios)
                <form method="POST" action="{{ route('sitio-web.descartar', $pagina->slug) }}"
                      onsubmit="return confirm('¿Descartar los cambios sin publicar? Esta acción no se puede deshacer.');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 dark:border-red-900/40 dark:hover:bg-red-900/20 transition-colors">
                        Descartar
                    </button>
                </form>
            @endif
            @can('publicar-sitio-web')
                <form method="POST" action="{{ route('sitio-web.publicar', $pagina->slug) }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 transition-colors">
                        Publicar cambios
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div role="alert" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900/40 dark:bg-red-900/20 dark:text-red-200">
            Revisa los datos: {{ $errors->first() }}
        </div>
    @endif

    <div class="grid flex-1 grid-cols-1 gap-4 xl:items-start {{ $esInicio ? 'xl:grid-cols-[240px_minmax(0,1fr)_420px]' : 'xl:grid-cols-[minmax(0,1fr)_460px]' }}">

        {{-- Lista de secciones (solo portada) --}}
        @if ($esInicio)
            <aside class="rounded-xl border border-main bg-surface p-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-widest text-secondary">Secciones</h2>
                    <span class="text-[11px] text-secondary">Arrastra para ordenar</span>
                </div>
                <ul class="mt-3 space-y-1.5" data-bloques-lista>
                    @foreach ($orden as $clave)
                        @php
                            $bloque = $bloques[$clave] ?? null;
                            $def = $bloquesDef[$clave] ?? null;
                        @endphp
                        @if ($bloque && $def)
                            <li draggable="true"
                                data-bloque-item
                                data-clave="{{ $clave }}"
                                data-visible="{{ ($bloque['visible'] ?? true) ? '1' : '0' }}"
                                class="flex items-center gap-1.5 rounded-lg border border-main bg-white p-1.5 dark:bg-slate-900">
                                <span data-arrastre class="cursor-grab select-none px-1 text-secondary" aria-hidden="true">⠿</span>
                                <button type="button" data-bloque-abrir
                                        class="min-w-0 flex-1 truncate text-left text-sm font-medium text-primary hover:text-brand-cyan-600">
                                    {{ $def['etiqueta'] }}
                                </button>
                                <button type="button" data-bloque-visible
                                        aria-label="Mostrar u ocultar {{ $def['etiqueta'] }}"
                                        aria-pressed="{{ ($bloque['visible'] ?? true) ? 'true' : 'false' }}"
                                        class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800 {{ ($bloque['visible'] ?? true) ? '' : 'opacity-40' }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                                <button type="button" data-bloque-arriba aria-label="Subir {{ $def['etiqueta'] }}"
                                        class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↑</button>
                                <button type="button" data-bloque-abajo aria-label="Bajar {{ $def['etiqueta'] }}"
                                        class="rounded p-1 text-secondary hover:bg-gray-100 dark:hover:bg-slate-800">↓</button>
                            </li>
                        @endif
                    @endforeach
                </ul>

                <div class="mt-4 rounded-lg bg-blue-50 p-3 text-xs text-blue-800 dark:bg-blue-900/20 dark:text-blue-200">
                    <p class="font-semibold">¿Cómo funciona?</p>
                    <p class="mt-1">Edita a la derecha, mira la vista previa y pulsa <strong>Publicar cambios</strong>. Nada se ve en la web hasta publicar.</p>
                </div>
            </aside>
        @endif

        {{-- Vista previa --}}
        <section class="flex min-h-[420px] flex-col overflow-hidden rounded-xl border border-main bg-gray-100 dark:bg-slate-950 xl:sticky xl:top-4 xl:h-[calc(100vh-9rem)]">
            <div class="flex items-center justify-between gap-2 border-b border-main bg-surface px-3 py-2">
                <p class="text-xs font-semibold uppercase tracking-widest text-secondary">Vista previa</p>
                <div class="flex items-center gap-1">
                    <button type="button" data-dispositivo="escritorio" class="rounded-md px-2 py-1 text-xs font-medium text-primary bg-gray-200 dark:bg-slate-700">Escritorio</button>
                    <button type="button" data-dispositivo="movil" class="rounded-md px-2 py-1 text-xs font-medium text-secondary hover:bg-gray-200 dark:hover:bg-slate-700">Celular</button>
                </div>
            </div>
            <div class="flex flex-1 justify-center bg-gray-200 p-2 dark:bg-slate-950 sm:p-4">
                <iframe src="{{ $previewUrl }}" title="Vista previa de {{ $pagina->nombre }}"
                        data-preview-frame
                        class="h-full min-h-[520px] w-full rounded-lg bg-white shadow-inner transition-[max-width] duration-300 xl:min-h-[640px]"></iframe>
            </div>
        </section>

        {{-- Inspector --}}
        <aside class="rounded-xl border border-main bg-surface p-4" data-inspector>
            @if ($esInicio)
                @foreach ($orden as $clave)
                    @php $bloque = $bloques[$clave] ?? null; @endphp
                    @if ($bloque)
                        @include('sitio-web.inspectores.bloque', ['bloque' => $bloque, 'clave' => $clave, 'indice' => null])
                    @endif
                @endforeach
            @else
                @if (str_starts_with($pagina->slug, 'legal-'))
                    @include('sitio-web.paginas.legal')
                @else
                    @includeIf('sitio-web.paginas.'.$pagina->slug)
                @endif
            @endif
        </aside>
    </div>

    <div class="mt-4 text-center text-xs text-secondary">
        Los cambios se guardan como borrador automáticamente. La web sigue mostrando la versión publicada.
    </div>

    <script>
        window.sitioDocumento = @json($documento);
        window.sitioPaginaSlug = @json($pagina->slug);
    </script>
</div>

@vite('resources/js/sitio-web/editor.js')
@endsection
