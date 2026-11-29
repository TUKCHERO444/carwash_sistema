@foreach ($users as $user)
    @include('users.partials.card', ['item' => $user])
@endforeach
