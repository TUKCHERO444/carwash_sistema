@foreach($devoluciones as $devolucion)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $devolucion->correlativo }}
                                @if($devolucion->estaAnulada())
                                    <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-text-secondary-dark">Anulada</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $devolucion->venta->correlativo }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $devolucion->tipo === 'cambio' ? 'bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400' : 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' }}">
                                    {{ $devolucion->tipo === 'cambio' ? 'Cambio' : 'Devolución' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-secondary max-w-xs truncate" title="{{ $devolucion->motivo }}">{{ $devolucion->motivo }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary {{ $devolucion->estaAnulada() ? 'line-through' : '' }}">S/ {{ number_format($devolucion->total_devuelto, 2) }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $devolucion->user->name }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">{{ $devolucion->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <a href="{{ route('devoluciones.show', $devolucion) }}"
                                   aria-label="Ver detalle de devolución {{ $devolucion->correlativo }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                    Ver detalle
                                </a>
                            </td>
                        </tr>
                    @endforeach
