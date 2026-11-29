@foreach($trabajadores as $trabajador)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="px-4 py-8 whitespace-nowrap">
                                @if($trabajador->foto)
                                    <img src="{{ $trabajador->foto_url }}"
                                         alt="Foto de {{ $trabajador->nombre_completo }}"
                                         class="w-10 h-10 object-cover rounded-full border border-main cursor-pointer viewer-thumbnail hover:opacity-80 transition-opacity">
                                @else
                                    <div class="w-10 h-10 rounded-full border border-main bg-gray-100 dark:bg-slate-800 flex items-center justify-center overflow-hidden"
                                         title="Sin foto">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $trabajador->dni }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $trabajador->nombre_completo }}
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm">
                                <span data-trabajador-id="{{ $trabajador->id }}"
                                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $trabajador->estado ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                                    {{ $trabajador->estado ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm flex items-center gap-2">
                                <a href="{{ route('trabajadores.edit', $trabajador) }}"
                                   aria-label="Editar trabajador {{ $trabajador->nombre_completo }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Editar
                                </a>

                                <button type="button"
                                        data-toggle-status
                                        data-url="{{ route('trabajadores.toggleStatus', $trabajador) }}"
                                        data-trabajador-id="{{ $trabajador->id }}"
                                        data-trabajador-nombre="{{ $trabajador->nombre_completo }}"
                                        aria-label="{{ $trabajador->estado ? 'Inactivar' : 'Activar' }} trabajador {{ $trabajador->nombre_completo }}"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-medium rounded-lg transition-colors
                                               {{ $trabajador->estado
                                                    ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400 hover:bg-yellow-200 dark:hover:bg-yellow-900/50'
                                                    : 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400 hover:bg-green-200 dark:hover:bg-green-900/50' }}">
                                    {{ $trabajador->estado ? 'Inactivar' : 'Activar' }}
                                </button>

                                <form method="POST" action="{{ route('trabajadores.destroy', $trabajador) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            aria-label="Eliminar trabajador {{ $trabajador->nombre_completo }}"
                                            data-confirm="¿Estás seguro de eliminar este trabajador?"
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
