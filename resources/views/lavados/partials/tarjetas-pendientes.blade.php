@foreach ($lavados as $lavado)
    @include('lavados.partials.card-pendiente', [
        'item' => $lavado,
        'indice' => $loop->iteration,
        'estimaciones' => $estimaciones ?? [],
        'offset' => $offset ?? 0,
    ])
@endforeach
