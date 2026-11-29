@foreach ($trabajadores as $trabajador)
    @include('trabajadores.partials.card', ['item' => $trabajador])
@endforeach
