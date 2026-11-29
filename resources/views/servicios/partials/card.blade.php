<x-tarjeta-fila :titulo="$item->nombre" :subtitulo="$item->descripcion ?: 'Sin descripción'" data-fila>
    <x-slot:badge>
        <span data-badge
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->activo ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
            {{ $item->activo ? 'Activo' : 'Inactivo' }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div>
            <dt class="text-secondary">Precio</dt>
            <dd class="mt-0.5 font-semibold text-primary">
                S/ {{ number_format($item->precio, 2) }}
                @if ($item->por_unidad)
                    <span class="text-xs font-normal text-secondary">(por unidad)</span>
                @endif
            </dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('servicios.edit', $item) }}"
           aria-label="Editar servicio {{ $item->nombre }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>

        <button type="button"
                data-toggle-status
                data-url="{{ route('servicios.toggleStatus', $item) }}"
                data-nombre="{{ $item->nombre }}"
                data-tipo="servicio"
                aria-label="{{ $item->activo ? 'Inactivar' : 'Activar' }} servicio {{ $item->nombre }}"
                class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-medium {{ $item->activo ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' }}">
            {{ $item->activo ? 'Inactivar' : 'Activar' }}
        </button>

        <form method="POST" action="{{ route('servicios.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar servicio {{ $item->nombre }}"
                    data-confirm="¿Estás seguro de que deseas eliminar este servicio?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
