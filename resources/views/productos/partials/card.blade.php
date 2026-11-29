@php
    $sinStock = $item->estaAgotado();
    $stockBajo = ! $sinStock && $item->esta_en_alerta;
    $enRiesgo = $sinStock || $stockBajo;
@endphp

<x-tarjeta-fila :titulo="$item->nombre" :subtitulo="trim(($item->categoria->nombre ?? 'Sin categoría').' · '.($item->marca?->nombre ?? 'Sin marca').' · '.($item->descripcion ?: 'Sin descripción'))" data-fila>
    <x-slot:badge>
        <span data-badge
              data-producto-id="{{ $item->id }}"
              class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $item->activo ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' }}">
            {{ $item->activo ? 'Activo' : 'Inactivo' }}
        </span>
    </x-slot:badge>

    <x-slot:datos>
        <div>
            <dt class="text-secondary">Precio venta</dt>
            <dd class="mt-0.5 font-medium text-primary">
                {{ is_null($item->precio_venta) ? '—' : 'S/ '.number_format($item->precio_venta, 2) }}
                @if ($item->precio_incoherente)
                    <span class="ml-1 inline-flex rounded bg-red-100 px-1 py-0.5 text-[10px] font-semibold uppercase text-red-600 dark:bg-red-900/40 dark:text-red-400">Incoherente</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-secondary">Precio compra</dt>
            <dd class="mt-0.5 font-medium text-primary">S/ {{ number_format($item->precio_compra, 2) }}</dd>
        </div>
        <div>
            <dt class="text-secondary">Stock</dt>
            <dd class="mt-0.5" data-stock-value="{{ $item->id }}">
                <span data-stock-display class="{{ $enRiesgo ? 'font-medium text-red-700 dark:text-red-400' : 'text-primary' }}">{{ $item->stock }}</span>
                @if ($sinStock)
                    <span data-stock-badge class="ml-1 inline-flex rounded-full bg-red-600 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-white dark:bg-red-900/60 dark:text-red-300">Sin stock</span>
                @elseif ($stockBajo)
                    <span data-stock-badge class="ml-1 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-red-700 dark:bg-red-900/30 dark:text-red-400">Stock bajo</span>
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-secondary">Destino</dt>
            <dd class="mt-0.5">
                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ ($item->destino ?? 'comercial') === 'consumo_interno' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' }}">
                    {{ \App\Models\Producto::etiquetaDestino($item->destino ?? 'comercial') }}
                </span>
            </dd>
        </div>
    </x-slot:datos>

    <x-slot:acciones>
        <a href="{{ route('productos.edit', $item) }}"
           aria-label="Editar producto {{ $item->nombre }}"
           class="inline-flex min-h-11 items-center rounded-lg bg-gray-100 px-3 py-2 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-200 dark:bg-slate-800 dark:text-text-primary-dark dark:hover:bg-slate-700">
            Editar
        </a>

        <button type="button"
                data-toggle-status
                data-url="{{ route('productos.toggleStatus', $item) }}"
                data-nombre="{{ $item->nombre }}"
                data-tipo="producto"
                aria-label="{{ $item->activo ? 'Inactivar' : 'Activar' }} producto {{ $item->nombre }}"
                class="inline-flex min-h-11 items-center rounded-lg px-3 py-2 text-xs font-medium transition-colors {{ $item->activo ? 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-400' : 'bg-green-100 text-green-800 hover:bg-green-200 dark:bg-green-900/30 dark:text-green-400' }}">
            {{ $item->activo ? 'Inactivar' : 'Activar' }}
        </button>

        <button type="button"
                data-stock-btn
                data-producto-id="{{ $item->id }}"
                data-producto-nombre="{{ $item->nombre }}"
                data-producto-stock="{{ $item->stock }}"
                data-producto-inventario="{{ $item->inventario }}"
                data-update-url="{{ route('productos.updateStock', $item) }}"
                aria-label="Actualizar stock de {{ $item->nombre }}"
                class="inline-flex min-h-11 items-center rounded-lg bg-teal-100 px-3 py-2 text-xs font-medium text-teal-700 transition-colors hover:bg-teal-200 dark:bg-teal-900/30 dark:text-teal-400">
            Stock
        </button>

        <form method="POST" action="{{ route('productos.destroy', $item) }}" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit"
                    aria-label="Eliminar producto {{ $item->nombre }}"
                    data-confirm="¿Estás seguro de que deseas eliminar este producto?"
                    class="inline-flex min-h-11 items-center rounded-lg bg-red-100 px-3 py-2 text-xs font-medium text-red-700 transition-colors hover:bg-red-200 dark:bg-red-900/30 dark:text-red-400">
                Eliminar
            </button>
        </form>
    </x-slot:acciones>
</x-tarjeta-fila>
