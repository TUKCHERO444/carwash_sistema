@foreach ($lavados as $lavado)
    @include('lavados.partials.card', ['item' => $lavado])
@endforeach
