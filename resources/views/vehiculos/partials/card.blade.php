<x-tarjeta-fila :titulo="strtoupper($item->placa)" :subtitulo="$item->cliente?->nombre_completo ?? 'Sin cliente'">
    <x-slot:datos>
        <div>
            <dt class="text-secondary">Marca</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->marca ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Modelo</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->modelo ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Color</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->color ?? '—' }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('vehiculos.edit', $item) }}"
           aria-label="Editar vehículo {{ $item->placa }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>
        <form method="POST" action="{{ route('vehiculos.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar vehículo {{ $item->placa }}"
                    data-confirm="¿Estás seguro de eliminar este vehículo?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
