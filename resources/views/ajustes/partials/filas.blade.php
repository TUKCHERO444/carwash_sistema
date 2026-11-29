@foreach($ajustes as $ajuste)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            {{-- Correlativo --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary font-mono">
                                {{ $ajuste->correlativo }}
                            </td>

                            {{-- Tipo --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                @php
                                    $badge = match($ajuste->tipo) {
                                        'positivo' => ['Ajuste Positivo', 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'],
                                        'negativo' => ['Ajuste Negativo', 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'],
                                        'daño' => ['Daño', 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400'],
                                        'consumo_interno' => ['Consumo Interno', 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400'],
                                        'conteo_fisico' => ['Conteo Físico', 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400'],
                                        default => ['—', 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400'],
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $badge[1] }}">
                                    {{ $badge[0] }}
                                </span>
                            </td>

                            {{-- Motivo --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-secondary">
                                {{ $ajuste->motivo ?? '—' }}
                            </td>

                            {{-- Usuario --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $ajuste->user->name ?? '—' }}
                            </td>

                            {{-- Fecha --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $ajuste->created_at->format('d/m/Y H:i') }}
                            </td>

                            {{-- Acciones --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm flex items-center gap-2">
                                <a href="{{ route('ajustes.show', $ajuste) }}"
                                   aria-label="Ver ajuste {{ $ajuste->correlativo }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    Ver
                                </a>
                            </td>
                        </tr>
                    @endforeach
