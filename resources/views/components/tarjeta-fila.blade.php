@props(['titulo', 'subtitulo' => null])

{{--
    Tarjeta de fila para listados en móvil.
    Slots: badge (estado), datos (dl con pares), acciones (botones).
--}}
<article {{ $attributes->merge(['class' => 'rounded-xl border border-main bg-surface p-4 transition-colors duration-300']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="truncate text-sm font-semibold text-primary">{{ $titulo }}</p>
            @if ($subtitulo)
                <p class="mt-0.5 truncate text-xs text-secondary">{{ $subtitulo }}</p>
            @endif
        </div>

        @isset($badge)
            <div class="shrink-0">{{ $badge }}</div>
        @endisset
    </div>

    @isset($datos)
        <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
            {{ $datos }}
        </dl>
    @endisset

    @isset($acciones)
        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-main pt-3">
            {{ $acciones }}
        </div>
    @endisset
</article>
