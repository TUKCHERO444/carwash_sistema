@foreach ($tiposVehiculo as $tipoVehiculo)
    @include('tipos-vehiculo.partials.card', ['item' => $tipoVehiculo])
@endforeach
