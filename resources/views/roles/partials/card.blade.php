@php
    $protegido = $item->name === \App\Support\RoleNames::ADMINISTRADOR;
    $permisos = $item->permissions;
@endphp

<x-tarjeta-fila :titulo="$item->name" :subtitulo="number_format($permisos->count()).' permisos asignados'">
    @if ($protegido)
        <x-slot:badge>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                Protegido
            </span>
        </x-slot:badge>
    @endif

    <x-slot:datos>
        <div class="col-span-2">
            <dt class="text-secondary">Permisos</dt>
            <dd class="mt-1 flex flex-wrap gap-1.5">
                @forelse ($permisos->take(3) as $permiso)
                    <span class="inline-flex rounded border border-blue-200 bg-blue-100 px-2 py-0.5 text-[10px] font-medium text-blue-800 dark:border-blue-800/50 dark:bg-blue-900/30 dark:text-blue-300">
                        {{ str_replace('-', ' ', $permiso->name) }}
                    </span>
                @empty
                    <span class="text-xs italic text-secondary">Sin permisos asignados</span>
                @endforelse
                @if ($permisos->count() > 3)
                    <span class="text-[10px] text-secondary">+{{ $permisos->count() - 3 }}</span>
                @endif
            </dd>
        </div>
    </x-slot:datos>

    @unless ($protegido)
        <x-slot:acciones>
            @can('update', $item)
                <a href="{{ route('roles.edit', $item) }}"
                   aria-label="Editar rol {{ $item->name }}"
                   class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
                    Editar
                </a>
            @endcan
            @can('delete', $item)
                <form method="POST" action="{{ route('roles.destroy', $item) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            aria-label="Eliminar rol {{ $item->name }}"
                            data-confirm="¿Estás seguro de eliminar este rol?"
                            class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                        Eliminar
                    </button>
                </form>
            @endcan
        </x-slot:acciones>
    @endunless
</x-tarjeta-fila>
