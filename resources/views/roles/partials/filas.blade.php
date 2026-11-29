@foreach($roles as $role)
                        <tr class="hover:bg-gray-50 dark:hover:bg-slate-800/50 transition-colors">
                             <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm text-primary">
                                {{ $role->name }}
                            </td>
                             <td class="px-4 py-4 md:px-6 md:py-8 text-sm text-secondary">
                                <div class="flex flex-wrap gap-1.5 max-w-md">
                                    @forelse($role->permissions as $permission)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800/50">
                                            {{ str_replace('-', ' ', $permission->name) }}
                                        </span>
                                    @empty
                                        <span class="text-gray-400 italic text-xs">Sin permisos asignados</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="px-4 py-4 md:px-6 md:py-8 whitespace-nowrap text-sm flex items-center gap-2">
                                @if($role->name === \App\Support\RoleNames::ADMINISTRADOR)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        Protegido
                                    </span>
                                @else
                                    @can('update', $role)
                                        <a href="{{ route('roles.edit', $role) }}"
                                           aria-label="Editar rol {{ $role->name }}"
                                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-xs font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            Editar
                                        </a>
                                    @endcan

                                    @can('delete', $role)
                                        <form method="POST" action="{{ route('roles.destroy', $role) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    aria-label="Eliminar rol {{ $role->name }}"
                                                    data-confirm="¿Estás seguro de eliminar este rol?"
                                                    class="inline-flex items-center gap-1 px-3 py-1.5 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-medium rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                Eliminar
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
