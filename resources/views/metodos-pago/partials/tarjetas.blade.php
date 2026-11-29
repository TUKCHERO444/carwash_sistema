@foreach ($metodosPago as $metodoPago)
    @include('metodos-pago.partials.card', ['item' => $metodoPago])
@endforeach
