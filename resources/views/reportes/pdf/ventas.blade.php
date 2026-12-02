@extends('reportes.pdf.base')

@section('titulo', 'Reporte de ventas')
@section('subtitulo', 'Rango aplicado: '.$etiqueta)

@section('contenido')
    <table class="kpis">
        <tr>
            <td>
                <div class="kpi-label">Ingreso total (bruto)</div>
                <div class="kpi-valor">S/ {{ number_format($kpis['total'], 2) }}</div>
                <div class="kpi-label">Dev. S/ {{ number_format($kpis['devoluciones'], 2) }} · Neto S/ {{ number_format($kpis['neto'], 2) }}</div>
            </td>
            <td>
                <div class="kpi-label">Operaciones</div>
                <div class="kpi-valor">{{ number_format($kpis['operaciones']) }}</div>
            </td>
            <td>
                <div class="kpi-label">Ticket promedio</div>
                <div class="kpi-valor">S/ {{ number_format($kpis['ticket_promedio'], 2) }}</div>
            </td>
        </tr>
    </table>

    <h2>Por usuario</h2>
    <table>
        <thead>
            <tr>
                <th>Usuario</th>
                <th class="derecha">Ventas</th>
                <th class="derecha">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($porUsuario as $fila)
                <tr>
                    <td>{{ $fila['usuario'] }}</td>
                    <td class="derecha">{{ $fila['operaciones'] }}</td>
                    <td class="derecha resaltado">S/ {{ number_format($fila['total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="vacio">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Por método de pago</h2>
    <table>
        <thead>
            <tr>
                <th>Método</th>
                <th class="derecha">Operaciones</th>
                <th class="derecha">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($porMetodo as $fila)
                <tr>
                    <td>{{ $fila['nombre'] ?? ucfirst($fila['metodo']) }}</td>
                    <td class="derecha">{{ $fila['operaciones'] }}</td>
                    <td class="derecha resaltado">S/ {{ number_format($fila['total'], 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="vacio">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Detalle</h2>
    <table>
        <thead>
            <tr>
                <th>Correlativo</th>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Método</th>
                <th class="derecha">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($detalle as $venta)
                <tr>
                    <td>{{ $venta->correlativo }}</td>
                    <td>{{ $venta->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $venta->user?->name ?? '—' }}</td>
                    <td>{{ $venta->pagos->count() > 1 ? 'Mixto' : ($venta->pagos->first()?->metodoPago?->nombre ?? '—') }}</td>
                    <td class="derecha resaltado">S/ {{ number_format($venta->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="vacio">No hay ventas en el período.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection