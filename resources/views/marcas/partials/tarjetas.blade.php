@foreach ($marcas as $marca)
    @include('marcas.partials.card', ['item' => $marca])
@endforeach
