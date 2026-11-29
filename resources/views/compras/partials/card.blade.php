@php
    $estado = match ($item->estado) {
        'recibida' => ['Recibida', 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'],
        'anulada' => ['Anulada', 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'],
        default => ['Borrador', 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400'],
    };
    $referencia = $item->correlativo ?? '#'.$item->id;
@endphp

<x-tarjeta-fila :titulo="$referencia" :subtitulo="($item->proveedor->razon_social ?? 'Sin proveedor').' · '.$item->fecha->format('d/m/Y')">
    <x-slot:badge>
        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $estado[1] }}">
            {{ $estado[0] }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div>
            <dt class="text-secondary">Total</dt>
            <dd class="mt-0.5 font-semibold text-primary">S/ {{ number_format($item->total, 2) }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Subtotal</dt>
            <dd class="mt-0.5 text-primary">S/ {{ number_format($item->subtotal, 2) }}</dd>
        </div>
        <div class="col-span-2">
            <dt class="text-secondary">Documento</dt>
            <dd class="mt-0.5 text-primary">{{ $item->tipo_documento ?? '—' }} {{ $item->numero_documento ?? '' }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('compras.show', $item) }}"
           aria-label="Ver compra {{ $referencia }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Ver
        </a>

        @can('acceso-compras')
            @if ($item->esBorrador())
                <a href="{{ route('compras.edit', $item) }}"
                   aria-label="Editar compra {{ $referencia }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-blue-100 px-3 py-2 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                    Editar
                </a>

                <form method="POST" action="{{ route('compras.anular', $item) }}" class="inline">
                    @csrf
                    <button type="submit"
                            aria-label="Anular compra {{ $referencia }}"
                            data-confirm="¿Anular esta compra? Quedará en estado Anulada y no se podrá editar."
                            class="inline-flex min-h-11 items-center rounded-lg bg-yellow-100 px-3 py-2 text-xs font-medium text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">
                        Anular
                    </button>
                </form>

                <form method="POST" action="{{ route('compras.destroy', $item) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            aria-label="Eliminar compra {{ $referencia }}"
                            data-confirm="¿Estás seguro de eliminar este borrador de compra?"
                            class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                        Eliminar
                    </button>
                </form>
            @endif
        @endcan
    </x-slot:acciones>
</x-tarjeta-fila>
