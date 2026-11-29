@foreach ($cambioAceites as $cambioAceite)
    @include('cambio-aceite.partials.card-pendiente', [
        'item' => $cambioAceite,
        'indice' => $loop->iteration,
        'estimaciones' => $estimaciones ?? [],
        'offset' => $offset ?? 0,
    ])
@endforeach
