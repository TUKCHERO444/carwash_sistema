@extends('layouts.publica')

@section('content')

    {{-- La portada se compone desde el panel: cada bloque tiene su propio
         partial y respeta el orden y la visibilidad configurados. --}}
    @foreach ($bloques as $bloque)
        @php
            $tipo = $bloque['tipo'] ?? '';
            $visible = (bool) ($bloque['visible'] ?? true);
            $permitido = in_array($tipo, ['hero', 'marcas', 'servicios', 'franja', 'productos', 'video', 'sellos'], true);
        @endphp

        @if ($visible && $permitido)
            @includeIf('publica.inicio.'.$tipo, ['datos' => $bloque['datos'] ?? []])
        @endif
    @endforeach

@endsection
