{{-- Resumen por trabajador (10 filas por página). Se renderiza también desde
     ReporteController::personalSeccion() para paginar solo esta sección. --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Resumen por trabajador</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'trabajador' : 'trabajadores' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Trabajador</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Jornal</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Asistencias</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">% asistencia</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-center text-xs font-medium text-secondary uppercase tracking-wider">Hora promedio</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Total a pagar</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Estado</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $fila)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-medium text-primary">{{ $fila['nombre'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">
                        @if($fila['sin_jornal'])
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-secondary-dark">Sin jornal</span>
                        @else
                            S/ {{ number_format($fila['pago_diario'], 2) }}
                        @endif
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ $fila['asistencias'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-right">{{ number_format($fila['porcentaje_asistencia'], 2) }}%</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary text-center">{{ $fila['hora_promedio'] ?: '—' }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">
                        @if($fila['sin_jornal'])
                            <span class="text-secondary">S/ 0.00</span>
                        @else
                            S/ {{ number_format($fila['total_pago'], 2) }}
                        @endif
                    </td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                        @if($fila['activo'])
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Activo</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">Inactivo</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">No hay marcaciones en el mes seleccionado.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
