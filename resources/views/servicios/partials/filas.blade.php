@foreach($servicios as $servicio)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            {{-- Imagen / miniatura (placeholder de la vista pública si no hay) --}}
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap">
                                @if($servicio->imagen)
                                    <img src="{{ $servicio->imagen }}"
                                         alt="Imagen de {{ $servicio->nombre }}"
                                         class="w-10 h-10 object-cover rounded border border-main">
                                @else
                                    <div class="w-10 h-10 rounded border border-main bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-gray-400">
                                        @include('publica.partials.icono-servicio', ['icono' => $servicio->icono, 'clase' => 'w-5 h-5'])
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $servicio->nombre }}
                            </td>
                             <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                {{ $servicio->descripcion ?? '—' }}
                            </td>
                             <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-secondary">
                                S/ {{ number_format($servicio->precio, 2) }}
                                @if($servicio->por_unidad)
                                    <span class="ml-1 text-xs text-secondary">(por unidad)</span>
                                @endif
                            </td>

                            {{-- Estado --}}
                             <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <span data-badge
                                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $servicio->activo ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                                    {{ $servicio->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>

                             <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm flex items-center gap-2">
                                <a href="{{ route('servicios.edit', $servicio) }}"
                                   aria-label="Editar servicio {{ $servicio->nombre }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Editar
                                </a>

                                <button type="button"
                                        data-toggle-status
                                        data-url="{{ route('servicios.toggleStatus', $servicio) }}"
                                        data-nombre="{{ $servicio->nombre }}"
                                        data-tipo="servicio"
                                        aria-label="{{ $servicio->activo ? 'Inactivar' : 'Activar' }} servicio {{ $servicio->nombre }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors
                                               {{ $servicio->activo
                                                    ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 hover:bg-yellow-200 dark:hover:bg-yellow-900/50'
                                                    : 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400 hover:bg-green-200 dark:hover:bg-green-900/50' }}">
                                    {{ $servicio->activo ? 'Inactivar' : 'Activar' }}
                                </button>

                                <form method="POST" action="{{ route('servicios.destroy', $servicio) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Eliminar servicio {{ $servicio->nombre }}"
                                            data-confirm="¿Estás seguro de que deseas eliminar este servicio?"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Eliminar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
