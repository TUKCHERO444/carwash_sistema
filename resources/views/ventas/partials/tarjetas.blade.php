@foreach ($ventas as $venta)
    @include('ventas.partials.card', ['item' => $venta])
@endforeach
