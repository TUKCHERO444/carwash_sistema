@foreach ($roles as $role)
    @include('roles.partials.card', ['item' => $role])
@endforeach
