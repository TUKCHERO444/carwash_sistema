{{-- Stock actual valorizado (10 productos por página). Se renderiza también
     desde ReporteController::inventarioSeccion() para paginar solo esta sección. --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-primary">Stock actual valorizado</h2>
            <p class="text-xs text-secondary">Stock × precio de compra (independiente del rango).</p>
        </div>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'producto' : 'productos' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Producto</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Stock</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Valorizado</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $producto)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $producto->nombre }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $producto->stock }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">
                        S/ {{ number_format($producto->stock * $producto->precio_compra, 2) }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin productos.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
