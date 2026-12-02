@foreach($cajas as $c)
                        @php
                            // Se asume que total_ingresos y total_egresos podrían ser agregados si es necesario, 
                            // pero es mejor tener una forma rápida de verlos sin calcular por registro.
                            // Si el controlador no los pasa calculados en el index, se debe usar calcularResumen o guardarlo en la tabla.
                            // Dado el diseño, el balance final no se guarda en la tabla cajas, se calcula al vuelo.
                            // Por rendimiento, en historial sería ideal que estuvieran guardados, 
                            // pero según el diseño, usamos calcularResumen.
                            $resumenHistorial = app(App\Services\CajaService::class)->calcularResumen($c);
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900 dark:text-text-primary-dark">{{ $c->fecha_apertura->format('d/m/Y') }}</div>
                                <div class="text-xs text-gray-500 dark:text-text-secondary-dark">{{ $c->fecha_apertura->format('H:i') }} - {{ $c->fecha_cierre ? $c->fecha_cierre->format('H:i') : 'En curso' }}</div>
                                <div class="text-xs text-gray-500 dark:text-text-secondary-dark">Por: {{ $c->user->name }}</div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <div class="text-sm text-gray-900 dark:text-text-primary-dark">S/ {{ number_format($c->monto_inicial, 2) }}</div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <div class="text-sm text-green-600 font-medium">+ S/ {{ number_format($resumenHistorial['total_ingresos'], 2) }}</div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <div class="text-sm text-red-600 dark:text-red-400 font-medium">- S/ {{ number_format($resumenHistorial['total_egresos'], 2) }}</div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <div class="text-sm text-blue-900 dark:text-blue-400 font-bold">S/ {{ number_format($resumenHistorial['balance_final'], 2) }}</div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                @if(is_null($c->diferencia))
                                    <span class="text-xs text-gray-400">—</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ (float) $c->diferencia > 0 ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : ((float) $c->diferencia < 0 ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-secondary-dark') }}">
                                        S/ {{ number_format($c->diferencia, 2) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                @php
                                    $estadoConciliacion = match ($c->conciliacion_estado) {
                                        'conciliada' => ['Conciliada', 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'],
                                        'pendiente' => ['Pendiente', 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400'],
                                        'no_aplica' => ['No aplica', 'bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-secondary-dark'],
                                        default => null,
                                    };
                                @endphp
                                @if($estadoConciliacion)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $estadoConciliacion[1] }}">
                                        {{ $estadoConciliacion[0] }}
                                    </span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-right text-sm font-medium">
                                <a href="{{ route('caja.detalle', $c->id) }}" class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300">Ver Detalle</a>
                            </td>
                        </tr>
@endforeach
