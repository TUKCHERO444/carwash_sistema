@foreach ($servicios as $servicio)
    @include('servicios.partials.card', ['item' => $servicio])
@endforeach
