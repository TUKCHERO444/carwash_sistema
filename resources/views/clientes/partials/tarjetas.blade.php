@foreach ($clientes as $cliente)
    @include('clientes.partials.card', ['item' => $cliente])
@endforeach
