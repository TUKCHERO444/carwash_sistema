<x-tarjeta-fila :titulo="$item->nombre_completo" :subtitulo="'DNI '.$item->dni">
    <x-slot:datos>
        <div>
            <dt class="text-secondary">Teléfono</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->telefono ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Alta</dt>
            <dd class="mt-0.5 font-medium text-primary">{{ $item->created_at?->format('d/m/Y') ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Cuenta web</dt>
            <dd class="mt-0.5">@include('clientes.partials.estado-cuenta', ['cliente' => $item])</dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('clientes.edit', $item) }}"
           aria-label="Editar cliente {{ $item->nombre_completo }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>

        <button type="button"
                aria-label="Ver lavados del cliente {{ $item->nombre_completo }}"
                data-cliente-lavados="{{ $item->id }}"
                data-url="{{ route('clientes.resumenLavados', $item) }}"
                class="inline-flex min-h-11 items-center rounded-lg bg-sky-100 px-3 py-2 text-xs font-medium text-sky-700 dark:bg-sky-900/30 dark:text-sky-400">
            Lavados
        </button>

        <button type="button"
                aria-label="Ver cambios de aceite del cliente {{ $item->nombre_completo }}"
                data-cliente-cambios="{{ $item->id }}"
                data-url="{{ route('clientes.resumenCambiosAceite', $item) }}"
                class="inline-flex min-h-11 items-center rounded-lg bg-amber-100 px-3 py-2 text-xs font-medium text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
            Cambios
        </button>

        <form method="POST" action="{{ route('clientes.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar cliente {{ $item->nombre_completo }}"
                    data-confirm="¿Estás seguro de que deseas eliminar este cliente?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
