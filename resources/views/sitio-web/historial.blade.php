@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">
    <a href="{{ route('sitio-web.index') }}" class="text-xs font-medium text-secondary hover:text-brand-cyan-600">← Mi sitio</a>
    <div class="mt-1 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-primary">Historial · {{ $pagina->nombre }}</h1>
            <p class="mt-1 text-sm text-secondary">Cada publicación guarda una versión. Puedes restaurar una como borrador para revisarla antes de publicar.</p>
        </div>
        <a href="{{ route('sitio-web.pagina.edit', $pagina->slug) }}"
           class="inline-flex items-center gap-2 rounded-lg border border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
            Volver al editor
        </a>
    </div>

    @if (session('success'))
        <div role="alert" class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900/40 dark:bg-green-900/20 dark:text-green-200">
            {{ session('success') }}
        </div>
    @endif

    <div class="mt-6 overflow-x-auto rounded-2xl border border-main bg-surface">
        <table class="min-w-full text-sm">
            <thead>
                <tr class="border-b border-main text-left text-xs uppercase tracking-wide text-secondary">
                    <th class="px-4 py-3">Versión</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Autor</th>
                    <th class="px-4 py-3">Motivo</th>
                    <th class="px-4 py-3 text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-main">
                @forelse ($versiones as $version)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-primary">v{{ $version->version }}</td>
                        <td class="px-4 py-3 text-secondary">{{ $version->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-secondary">{{ $version->user?->name ?? 'Sistema' }}</td>
                        <td class="px-4 py-3 text-secondary">{{ $version->motivo }}</td>
                        <td class="px-4 py-3 text-right">
                            @if ($version->version !== $pagina->version)
                                <form method="POST" action="{{ route('sitio-web.restaurar', [$pagina->slug, $version->version]) }}"
                                      onsubmit="return confirm('¿Restaurar la versión {{ $version->version }} como borrador? Luego podrás revisarla y publicar.');">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-main px-3 py-1.5 text-xs font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
                                        Restaurar como borrador
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-secondary">Publicada actualmente</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-secondary">Aún no hay publicaciones de esta página.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
