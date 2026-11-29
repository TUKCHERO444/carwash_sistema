{{-- Inspector genérico de un bloque de la portada. --}}
@php
    $definicion = $bloquesDef[$bloque['tipo']] ?? null;
@endphp

@if ($definicion)
    <div data-panel-bloque="{{ $clave }}" class="hidden">
        <header class="mb-4 border-b border-main pb-3">
            <h2 class="text-base font-semibold text-primary">{{ $definicion['etiqueta'] }}</h2>
            <p class="mt-1 text-xs text-secondary">{{ $definicion['descripcion'] }}</p>
            @if ($definicion['ayuda'] ?? null)
                <p class="mt-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800 dark:bg-blue-900/20 dark:text-blue-200">
                    {{ $definicion['ayuda'] }}
                </p>
            @endif
        </header>

        <div class="space-y-4">
            @foreach ($definicion['campos'] as $campoClave => $campo)
                @php $ruta = "bloques.{$clave}.datos.{$campoClave}"; @endphp

                @switch($campo['tipo'])
                    @case('texto')
                        @include('sitio-web.campos.texto', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? '',
                            'max' => $campo['max'] ?? 120,
                            'ayuda' => $campo['ayuda'] ?? null,
                        ])
                        @break

                    @case('textoLargo')
                        @include('sitio-web.campos.texto-largo', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? '',
                            'max' => $campo['max'] ?? 2000,
                            'ayuda' => $campo['ayuda'] ?? null,
                        ])
                        @break

                    @case('select')
                        @include('sitio-web.campos.select', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? '',
                            'opciones' => $campo['opciones'],
                            'ayuda' => $campo['ayuda'] ?? null,
                        ])
                        @break

                    @case('enlace')
                        @include('sitio-web.campos.enlace', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? null,
                        ])
                        @break

                    @case('media')
                        @include('sitio-web.campos.media', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? '',
                            'ayuda' => $campo['ayuda'] ?? null,
                        ])
                        @break

                    @case('referencia')
                        @include('sitio-web.campos.referencia', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? [],
                            'entidad' => $campo['entidad'],
                            'max' => $campo['max'] ?? 6,
                            'ayuda' => $campo['ayuda'] ?? null,
                            'catalogo' => $catalogo,
                        ])
                        @break

                    @case('lista')
                        @include('sitio-web.campos.lista', [
                            'ruta' => $ruta,
                            'etiqueta' => $campo['etiqueta'],
                            'valor' => $bloque['datos'][$campoClave] ?? [],
                            'campos' => $campo['campos'],
                            'max' => $campo['max'] ?? 6,
                            'iconos' => $iconos,
                        ])
                        @break
                @endswitch
            @endforeach
        </div>
    </div>
@endif
