<x-tarjeta-fila :titulo="$item->razon_social" :subtitulo="'RUC '.$item->ruc" data-fila>
    <x-slot:badge>
        <span data-badge
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->estado === 1 ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
            {{ $item->estado === 1 ? 'Activo' : 'Inactivo' }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div class="col-span-2">
            <dt class="text-secondary">Dirección</dt>
            <dd class="mt-0.5 text-primary">{{ $item->direccion ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Condición</dt>
            <dd class="mt-0.5 text-primary">{{ $item->condicion ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Estado tributario</dt>
            <dd class="mt-0.5 text-primary">{{ $item->estado_tributario ?? '—' }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('proveedores.edit', $item) }}"
           aria-label="Editar proveedor {{ $item->razon_social }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>
        <button type="button"
                data-toggle-status
                data-url="{{ route('proveedores.toggleStatus', $item) }}"
                data-nombre="{{ $item->razon_social }}"
                data-tipo="proveedor"
                aria-label="{{ $item->estado === 1 ? 'Inactivar' : 'Activar' }} proveedor {{ $item->razon_social }}"
                class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-medium {{ $item->estado === 1 ? 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' }}">
            {{ $item->estado === 1 ? 'Inactivar' : 'Activar' }}
        </button>
        <form method="POST" action="{{ route('proveedores.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar proveedor {{ $item->razon_social }}"
                    data-confirm="¿Estás seguro de eliminar este proveedor?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
