@php($entrega = $estimaciones[$item->id] ?? null)

<x-tarjeta-fila :titulo="$item->vehiculo->placa ?? 'N/A'"
                :subtitulo="'N.º '.($offset + $indice).' · Registro '.($item->created_at?->format('d/m H:i') ?? '—')">
    <x-slot:datos>
        <div>
            <dt class="text-secondary">Entrega estimada</dt>
            <dd class="mt-0.5 font-semibold text-primary">
                @if ($entrega)
                    {{ $entrega['hora'] }}
                    <span class="block text-xs font-normal text-secondary">±{{ $entrega['margen'] }} min</span>
                @else
                    —
                @endif
            </dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('cambio-aceite.confirmar', $item) }}"
           aria-label="Abrir ticket de cambio de aceite"
           class="inline-flex min-h-11 items-center rounded-lg bg-blue-100 px-3 py-2 text-xs font-medium text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
            Abrir ticket
        </a>
    </x-slot:acciones>
</x-tarjeta-fila>
