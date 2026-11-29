<x-tarjeta-fila :titulo="$item->nombre_completo" :subtitulo="'DNI '.$item->dni">
    <x-slot:badge>
        <span data-trabajador-id="{{ $item->id }}"
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->estado ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
            {{ $item->estado ? 'Activo' : 'Inactivo' }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div>
            <dt class="text-secondary">Alta</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->created_at?->format('d/m/Y') ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Jornal</dt>
            <dd class="mt-0.5 font-medium text-primary">S/ {{ number_format($item->pago_diario ?? 0, 2) }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('trabajadores.edit', $item) }}"
           aria-label="Editar trabajador {{ $item->nombre_completo }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>

        <button type="button"
                data-toggle-status
                data-url="{{ route('trabajadores.toggleStatus', $item) }}"
                data-trabajador-id="{{ $item->id }}"
                data-trabajador-nombre="{{ $item->nombre_completo }}"
                aria-label="{{ $item->estado ? 'Inactivar' : 'Activar' }} trabajador {{ $item->nombre_completo }}"
                class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-medium {{ $item->estado ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' }}">
            {{ $item->estado ? 'Inactivar' : 'Activar' }}
        </button>

        <form method="POST" action="{{ route('trabajadores.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar trabajador {{ $item->nombre_completo }}"
                    data-confirm="¿Estás seguro de eliminar este trabajador?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
