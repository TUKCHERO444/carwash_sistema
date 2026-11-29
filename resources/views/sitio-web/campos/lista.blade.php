{{-- Lista editable (sellos, valores). $campos define los subcampos. --}}
@php
    $items = is_array($valor) ? array_values($valor) : [];
@endphp
<div data-lista data-ruta="{{ $ruta }}" data-max="{{ $max ?? 10 }}">
    <p class="label-main mb-1">{{ $etiqueta }}</p>
    @if ($ayuda ?? null)
        <p class="text-xs text-secondary">{{ $ayuda }}</p>
    @endif

    <div data-lista-items class="mt-3 space-y-3">
        @foreach ($items as $i => $item)
            <div data-lista-item class="rounded-xl border border-main bg-white p-3 dark:bg-slate-900">
                <div class="space-y-2">
                    @foreach ($campos as $clave => $campo)
                        @if ($campo['tipo'] === 'icono')
                            <div>
                                <label class="label-main mb-1">Ícono</label>
                                <select data-campo="{{ $ruta }}.{{ $i }}.{{ $clave }}"
                                        class="w-full rounded-lg border px-3 py-1.5 text-sm input-main focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    @foreach ($iconos as $icono => $nombreIcono)
                                        <option value="{{ $icono }}" @selected(($item[$clave] ?? '') === $icono)>{{ $nombreIcono }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            @include('sitio-web.campos.texto', [
                                'ruta' => $ruta.'.'.$i.'.'.$clave,
                                'etiqueta' => $campo['etiqueta'],
                                'valor' => $item[$clave] ?? '',
                                'max' => $campo['max'] ?? 120,
                            ])
                        @endif
                    @endforeach
                </div>
                <div class="mt-2 text-right">
                    <button type="button" data-lista-quitar class="text-xs font-medium text-red-600 hover:underline">Eliminar</button>
                </div>
            </div>
        @endforeach
    </div>

    <button type="button" data-lista-agregar
            class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-dashed border-main px-3 py-2 text-sm font-medium text-secondary hover:border-brand-cyan-500 hover:text-brand-cyan-600 transition-colors">
        + Agregar
    </button>

    <template data-lista-template>
        <div data-lista-item class="rounded-xl border border-main bg-white p-3 dark:bg-slate-900">
            <div class="space-y-2">
                @foreach ($campos as $clave => $campo)
                    @if ($campo['tipo'] === 'icono')
                        <div>
                            <label class="label-main mb-1">Ícono</label>
                            <select data-campo="{{ $ruta }}.__INDEX__.{{ $clave }}"
                                    class="w-full rounded-lg border px-3 py-1.5 text-sm input-main focus:outline-none focus:ring-2 focus:ring-blue-500">
                                @foreach ($iconos as $icono => $nombreIcono)
                                    <option value="{{ $icono }}">{{ $nombreIcono }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div>
                            <label class="label-main mb-1">{{ $campo['etiqueta'] }}</label>
                            <input type="text" data-campo="{{ $ruta }}.__INDEX__.{{ $clave }}"
                                   maxlength="{{ $campo['max'] ?? 120 }}"
                                   class="w-full rounded-lg border px-3 py-1.5 text-sm input-main focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-2 text-right">
                <button type="button" data-lista-quitar class="text-xs font-medium text-red-600 hover:underline">Eliminar</button>
            </div>
        </div>
    </template>
</div>
