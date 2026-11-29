<x-tarjeta-fila :titulo="$item->nombre" :subtitulo="$item->descripcion ?: 'Sin descripción'">
    <x-slot:datos>
        <div>
            <dt class="text-secondary">Productos</dt>
            <dd class="mt-0.5 font-semibold text-primary">{{ number_format($item->productos_count) }}</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('categorias.edit', $item) }}"
           aria-label="Editar categoría {{ $item->nombre }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>
        <form method="POST" action="{{ route('categorias.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar categoría {{ $item->nombre }}"
                    data-confirm="¿Eliminar esta categoría?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
