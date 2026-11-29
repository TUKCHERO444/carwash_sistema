@foreach ($vehiculos as $vehiculo)
    @include('vehiculos.partials.card', ['item' => $vehiculo])
@endforeach
