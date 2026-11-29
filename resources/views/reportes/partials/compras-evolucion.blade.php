{{-- Evolución de precios de compra por producto (10 filas por página).
     Se renderiza también desde ReporteController::comprasProveedorSeccion(). --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Evolución de precios de compra</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'producto' : 'productos' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Producto</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Primero → Último</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Variación</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $evo)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-primary">
                        {{ $evo['nombre'] }}
                        <span class="block text-xs text-secondary font-normal">{{ count($evo['registros']) }} registros · mín S/ {{ number_format($evo['minimo'], 2) }} · máx S/ {{ number_format($evo['maximo'], 2) }}</span>
                        <span class="block text-xs text-secondary font-normal">{{ collect($evo['registros'])->map(fn ($r) => $r['fecha'].': S/ '.number_format($r['costo'], 2))->implode(' · ') }}</span>
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($evo['primero'], 2) }} → S/ {{ number_format($evo['ultimo'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-right font-semibold {{ is_null($evo['variacion_pct']) ? 'text-secondary' : ($evo['variacion_pct'] > 0 ? 'text-red-600 dark:text-red-400' : ($evo['variacion_pct'] < 0 ? 'text-green-600 dark:text-green-400' : 'text-secondary')) }}">
                        {{ is_null($evo['variacion_pct']) ? '—' : ($evo['variacion_pct'] > 0 ? '+' : '').$evo['variacion_pct'].' %' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">Sin datos suficientes.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
