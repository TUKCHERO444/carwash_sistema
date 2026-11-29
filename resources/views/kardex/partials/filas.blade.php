@foreach($movimientos as $mov)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $mov->fecha_movimiento?->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-4 py-8 text-sm text-primary font-medium">
                                <a href="{{ route('kardex.porProducto', $mov->producto) }}" class="hover:text-blue-600 dark:hover:text-blue-400">
                                    {{ $mov->producto?->nombre }}
                                </a>
                            </td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm">
                                @if($mov->tipo === 'entrada')
                                    <span class="inline-flex px-2 py-0.5 rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400 text-xs font-medium">Entrada</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium">Salida</span>
                                @endif
                            </td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">{{ $mov->cantidad }}</td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">{{ $mov->stock_antes }}</td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">{{ $mov->stock_despues }}</td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $fuentes[$mov->fuente] ?? \App\Services\KardexService::etiqueta($mov->fuente) }}
                            </td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm font-mono text-secondary">{{ $mov->origen_id }}</td>
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-secondary">{{ $mov->usuario?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
