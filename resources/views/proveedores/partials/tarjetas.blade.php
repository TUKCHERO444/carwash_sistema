@foreach ($proveedores as $proveedor)
    @include('proveedores.partials.card', ['item' => $proveedor])
@endforeach
