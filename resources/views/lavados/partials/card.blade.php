<x-tarjeta-fila :titulo="$item->vehiculo->placa ?? 'N/A'"
                :subtitulo="$item->fecha->format('d/m/Y').' · '.($item->tipoVehiculo->nombre ?? '—')">
    <x-slot:badge>
        @include('pagos._etiqueta', ['pagable' => $item])
    </x-slot:badge>

    <x-slot:datos>
        <div class="col-span-2">
            <dt class="text-secondary">Cliente / trabajadores</dt>
            <dd class="mt-0.5 text-primary">
                {{ $item->cliente->nombre_completo ?? 'Sin cliente' }}
                @if ($item->trabajadores->isNotEmpty())
                    <span class="block text-xs text-secondary">{{ $item->trabajadores->pluck('nombre')->implode(', ') }}</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-secondary">Total</dt>
            <dd class="mt-0.5 font-semibold text-primary">S/ {{ number_format($item->total, 2) }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Precio</dt>
            <dd class="mt-0.5 text-primary">S/ {{ number_format($item->precio, 2) }}</dd>
        </div>
        @if ($item->tiempo_atencion_label ?? null)
            <div class="col-span-2">
                <dt class="text-secondary">Tiempo de atención</dt>
                <dd class="mt-0.5 text-primary">{{ $item->tiempo_atencion_label }}</dd>
            </div>
        @endif
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('lavados.show', $item) }}"
           aria-label="Ver detalle del lavado"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Ver detalle
        </a>
        <a href="{{ route('lavados.ticket', $item) }}"
           aria-label="Ticket del lavado"
           class="inline-flex min-h-11 items-center rounded-lg bg-blue-100 px-3 py-2 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
            Ticket
        </a>
        <a href="{{ route('lavados.edit', $item) }}"
           aria-label="Editar lavado"
           data-requiere-caja
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 dark:bg-slate-800 dark:text-text-primary-dark">
            Editar
        </a>
        <form method="POST" action="{{ route('lavados.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar lavado"
                    data-requiere-caja
                    data-confirm="¿Está seguro de eliminar este lavado?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
