{{-- Historial de compras del proveedor (10 filas por página). Se renderiza
     también desde ReporteController::comprasProveedorSeccion(). --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Historial de compras</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'compra' : 'compras' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Correlativo</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Fecha</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Recepción</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Estado</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Productos</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Subtotal</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Total</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $compra)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $compra->correlativo ?? '—' }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $compra->fecha?->format('d/m/Y') ?? '—' }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $compra->fecha_recepcion?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $compra->estado === 'recibida' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                            {{ $compra->etiquetaEstado() }}
                        </span>
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-secondary">{{ $compra->detalles->map(fn ($d) => ($d->producto?->nombre ?? '—').' ×'.$d->cantidad.' (S/ '.number_format($d->costo_unitario, 2).')')->implode(' + ') }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($compra->subtotal, 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($compra->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">El proveedor no tiene compras en el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
