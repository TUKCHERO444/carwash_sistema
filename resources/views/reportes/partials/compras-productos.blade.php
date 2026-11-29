{{-- Productos con mayor frecuencia por proveedor (10 filas por página).
     Se renderiza también desde ReporteController::comprasProveedorSeccion(). --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Productos con mayor frecuencia</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'producto' : 'productos' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Producto</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Unidades</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Veces</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Último costo</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $fila)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $fila['nombre'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['cantidad'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['veces'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($fila['ultimo_costo'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
