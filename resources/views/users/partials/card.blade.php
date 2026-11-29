<x-tarjeta-fila :titulo="$item->name" :subtitulo="$item->email">
    <x-slot:badge>
        <span data-user-id="{{ $item->id }}"
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->activo ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400' }}">
            {{ $item->activo ? 'Activo' : 'Inactivo' }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div>
            <dt class="text-secondary">Rol</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->getRoleNames()->first() ?? '—' }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        @can('update', $item)
            <a href="{{ route('users.edit', $item) }}"
               aria-label="Editar usuario {{ $item->name }}"
               class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
                Editar
            </a>
        @endcan

        @can('toggle', $item)
            <button type="button"
                    data-toggle-url="{{ route('users.toggle', $item) }}"
                    data-user-id="{{ $item->id }}"
                    data-user-nombre="{{ $item->name }}"
                    aria-label="{{ $item->activo ? 'Inactivar' : 'Activar' }} usuario {{ $item->name }}"
                    class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-medium {{ $item->activo ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' }}">
                {{ $item->activo ? 'Inactivar' : 'Activar' }}
            </button>
        @endcan

        @can('delete', $item)
            <form method="POST" action="{{ route('users.destroy', $item) }}" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                        aria-label="Eliminar usuario {{ $item->name }}"
                        data-confirm="¿Estás seguro de eliminar este usuario?"
                        class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                    Eliminar
                </button>
            </form>
        @endcan
    </x-slot:acciones>
</x-tarjeta-fila>
