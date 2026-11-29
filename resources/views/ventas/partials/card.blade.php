<x-tarjeta-fila :titulo="$item->correlativo" :subtitulo="$item->created_at->format('d/m/Y H:i').' · '.$item->user->name">
    <x-slot:badge>
        @include('pagos._etiqueta', ['pagable' => $item])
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
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('ventas.show', $item) }}"
           aria-label="Ver detalle de venta {{ $item->correlativo }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Ver detalle
        </a>
        <a href="{{ route('ventas.ticket', $item) }}"
           aria-label="Ticket de venta {{ $item->correlativo }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-blue-100 px-3 py-2 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
            Ticket
        </a>
        <form method="POST" action="{{ route('ventas.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar venta {{ $item->correlativo }}"
                    data-requiere-caja
                    data-confirm="¿Estás seguro de que deseas eliminar esta venta?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
