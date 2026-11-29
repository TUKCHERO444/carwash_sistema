@foreach ($categorias as $categoria)
    @include('categorias.partials.card', ['item' => $categoria])
@endforeach
