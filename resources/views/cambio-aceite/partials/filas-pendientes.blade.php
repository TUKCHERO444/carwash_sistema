@foreach($cambioAceites as $cambioAceite)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            {{-- Orden de atención: correlativo en la cola --}}
                            <td class="px-4 py-8 whitespace-nowrap text-sm text-primary font-bold">
                                #{{ ($offset ?? 0) + $loop->index + 1 }}
                            </td>
                            {{-- Foto --}}
                            <td class="px-3 py-4 md:px-4 md:py-6 whitespace-nowrap">
                                @if($cambioAceite->foto)
                                    <img src="{{ $cambioAceite->foto_url }}"
                                         alt="Foto del cambio"
                                         class="w-10 h-10 object-cover rounded border border-main cursor-pointer viewer-thumbnail hover:opacity-80 transition-opacity">

                                @else
                                    <div class="w-10 h-10 rounded border border-main bg-gray-100 dark:bg-slate-800 flex items-center justify-center">
                                        <svg class="w-5 h-5 text-gray-400 dark:text-text-secondary-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary font-medium">
                                {{ $cambioAceite->vehiculo->placa ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $cambioAceite->created_at?->format('d/m H:i') ?? '—' }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                @php($entrega = $estimaciones[$cambioAceite->id] ?? null)
                                @if ($entrega)
                                    <span class="font-semibold text-primary" title="Origen: {{ $entrega['origen'] }}">
                                        {{ $entrega['hora'] }}
                                    </span>
                                    <span class="block text-xs text-secondary">±{{ $entrega['margen'] }} min</span>
                                @else
                                    <span class="text-secondary">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <a href="{{ route('cambio-aceite.confirmar', $cambioAceite) }}"
                                   aria-label="Abrir ticket de cambio de aceite"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-100 text-blue-700 text-xs font-medium rounded-lg hover:bg-blue-200 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    Abrir ticket
                                </a>
                            </td>
                        </tr>
                    @endforeach
