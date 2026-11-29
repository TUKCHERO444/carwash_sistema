@foreach ($compras as $compra)
    @include('compras.partials.card', ['item' => $compra])
@endforeach
