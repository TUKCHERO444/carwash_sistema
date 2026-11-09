@props([
    'trabajadores' => collect(),
    'sinAsistencia' => collect(),
    'seleccionados' => [],
])

@php
    $trabajadores = collect($trabajadores);
    $sinAsistencia = collect($sinAsistencia);
    $seleccionados = array_map('intval', (array) $seleccionados);
@endphp

<div class="mb-5" data-selector-trabajadores>
    <label class="label-main mb-2">
        Trabajadores <span class="text-red-500">*</span>
        <span class="text-xs font-normal text-secondary">(al menos 1)</span>
    </label>

    @error('trabajadores_ids')
        <p class="mb-2 text-xs text-red-600">{{ $message }}</p>
    @enderror

    @if($trabajadores->isEmpty() && $sinAsistencia->isEmpty())
        <div class="rounded-lg border border-main bg-surface px-4 py-3 text-sm text-secondary">
            <p>No hay trabajadores con asistencia registrada hoy.</p>
            @can('acceso-asistencia')
                <a href="{{ route('asistencia.index') }}" class="mt-1 inline-block text-sm font-medium text-blue-600 hover:underline dark:text-blue-400">
                    Registrar asistencia
                </a>
            @else
                <p class="mt-1 text-xs text-secondary">
                    Solicita al administrador que registre la asistencia del día.
                </p>
            @endcan
        </div>
    @else
        @if($trabajadores->isNotEmpty())
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach($trabajadores as $trabajador)
                    <label class="trabajador-option flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-slate-800/50
                                  {{ in_array((int) $trabajador->id, $seleccionados) ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-main' }}">
                        <input
                            type="checkbox"
                            name="trabajadores_ids[]"
                            value="{{ $trabajador->id }}"
                            class="trabajador-checkbox w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800"
                            @checked(in_array((int) $trabajador->id, $seleccionados))
                        >
                        <span class="text-sm text-secondary">{{ $trabajador->nombre }}</span>
                    </label>
                @endforeach
            </div>
        @endif

        @if($sinAsistencia->isNotEmpty())
            <div class="mt-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 dark:border-amber-700/60 dark:bg-amber-900/20">
                <p class="text-xs font-medium text-amber-800 dark:text-amber-300">
                    @if($trabajadores->isEmpty())
                        Hoy no hay asistencia registrada. Solo se muestran los trabajadores ya asignados.
                    @else
                        Asignados previamente (sin asistencia registrada hoy)
                    @endif
                </p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-400">
                    Se conservan para no perder el historial. Puedes mantenerlos o quitarlos.
                </p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach($sinAsistencia as $trabajador)
                        <label class="trabajador-option flex items-center gap-2 px-3 py-2 border rounded-lg cursor-pointer transition-colors hover:bg-amber-100/60 dark:hover:bg-amber-900/30
                                      {{ in_array((int) $trabajador->id, $seleccionados) ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-main' }}">
                            <input
                                type="checkbox"
                                name="trabajadores_ids[]"
                                value="{{ $trabajador->id }}"
                                class="trabajador-checkbox w-4 h-4 text-blue-600 border-main rounded focus:ring-blue-500 dark:bg-slate-800"
                                @checked(in_array((int) $trabajador->id, $seleccionados))
                            >
                            <span class="text-sm text-secondary">{{ $trabajador->nombre }}</span>
                            <span class="ml-auto rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                {{ $trabajador->estado ? 'Sin asistencia hoy' : 'Inactivo' }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    <p id="error-trabajadores" class="hidden mt-1 text-xs text-red-600">Debe seleccionar al menos un trabajador.</p>
</div>
