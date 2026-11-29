{{-- Historial cronológico por vehículo (10 filas por página). Se renderiza
     también desde ReporteController::vehiculoSeccion() para paginar solo esta sección. --}}
<div class="bg-surface rounded-lg border border-main overflow-x-auto">
    <div class="px-6 py-4 border-b border-main flex items-start justify-between gap-3">
        <h2 class="text-sm font-semibold text-primary">Historial cronológico</h2>
        <span class="text-xs text-secondary whitespace-nowrap">
            {{ number_format($filas->total()) }} {{ $filas->total() === 1 ? 'atención' : 'atenciones' }}
        </span>
    </div>
    <table class="min-w-full divide-y divide-main">
        <thead class="bg-gray-50 dark:bg-slate-800/50">
            <tr>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Fecha</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Tipo</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Cliente</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Servicios / Productos</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Trabajadores</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-right text-xs font-medium text-secondary uppercase tracking-wider">Importe</th>
                <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-secondary uppercase tracking-wider">Estado</th>
            </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-main">
            @forelse($filas as $atencion)
                <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $atencion['fecha'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">{{ $atencion['tipo_etiqueta'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $atencion['cliente'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $atencion['detalle'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $atencion['trabajadores'] }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm font-semibold text-primary text-right">S/ {{ number_format($atencion['total'], 2) }}</td>
                    <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                            {{ ucfirst($atencion['estado']) }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-4 py-4 md:px-6 md:py-8 text-center text-sm text-secondary">El vehículo no tiene atenciones confirmadas en el período.</td></tr>
            @endforelse
        </tbody>
    </table>

    @include('reportes.partials.seccion-paginacion', ['filas' => $filas])
</div>
