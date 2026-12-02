{{-- Balance por jornada (10 filas por página). Se renderiza también desde
     ReporteController::cajaSeccion() para paginar solo esta sección. --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Balance por jornada</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'caja' : 'cajas' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Caja</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Usuario</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Apertura</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Cierre</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Monto inicial</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Ingresos</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Egresos</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Devoluciones</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Balance final</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Efvo. esperado</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Efvo. contado</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Diferencia</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Conciliación</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $caja)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">#{{ $caja['id'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $caja['usuario'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $caja['fecha_apertura'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $caja['fecha_cierre'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($caja['monto_inicial'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($caja['total_ingresos'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">S/ {{ number_format($caja['total_egresos'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-amber-600 dark:text-amber-400 text-right">S/ {{ number_format($caja['devoluciones'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($caja['balance_final'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">
                        {{ $caja['efectivo_esperado'] === null ? '—' : 'S/ '.number_format($caja['efectivo_esperado'], 2) }}
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">
                        {{ $caja['efectivo_contado'] === null ? '—' : 'S/ '.number_format($caja['efectivo_contado'], 2) }}
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-right font-semibold {{ $caja['diferencia'] === null ? 'text-secondary' : ((float) $caja['diferencia'] > 0 ? 'text-green-600 dark:text-green-400' : ((float) $caja['diferencia'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-primary')) }}">
                        {{ $caja['diferencia'] === null ? '—' : 'S/ '.number_format($caja['diferencia'], 2) }}
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                        @php
                            $badge = match ($caja['conciliacion_estado']) {
                                'conciliada' => ['Conciliada', 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'],
                                'pendiente' => ['Pendiente', 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'],
                                'no_aplica' => ['No aplica', 'bg-gray-100 dark:bg-slate-800 text-secondary'],
                                default => null,
                            };
                        @endphp
                        @if($badge)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $badge[1] }}">{{ $badge[0] }}</span>
                        @else
                            <span class="text-secondary">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="13" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">No hay cajas cerradas en el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
