@props(['items', 'vista', 'mensaje' => 'No hay registros.', 'extra' => []])

{{--
    Listado móvil basado en tarjetas.
    La tabla de escritorio permanece intacta (visible desde `md`).
    `$vista` apunta al partial que dibuja una tarjeta por registro.
--}}
<div {{ $attributes->merge(['class' => 'space-y-3 md:hidden']) }}>
    @forelse ($items as $item)
        @include($vista, array_merge(['item' => $item, 'indice' => $loop->iteration], $extra))
    @empty
        <p class="rounded-xl border border-main bg-surface px-4 py-8 text-center text-sm text-secondary">
            {{ $mensaje }}
        </p>
    @endforelse
</div>
