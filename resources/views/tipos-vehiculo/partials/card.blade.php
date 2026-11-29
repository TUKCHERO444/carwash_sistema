<x-tarjeta-fila :titulo="$item->nombre" :subtitulo="$item->descripcion ?: 'Sin descripción'">
    <x-slot:datos>
        <div>
            <dt class="text-secondary">Precio base</dt>
            <dd class="mt-0.5 font-semibold text-primary">S/ {{ number_format($item->precio, 2) }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('tipos-vehiculo.edit', $item) }}"
           aria-label="Editar tipo de vehículo {{ $item->nombre }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>
        <form method="POST" action="{{ route('tipos-vehiculo.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar tipo de vehículo {{ $item->nombre }}"
                    data-confirm="¿Estás seguro de que deseas eliminar este tipo de vehículo?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
