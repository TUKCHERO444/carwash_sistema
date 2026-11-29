@props(['name' => 'dashboard', 'class' => 'w-5 h-5'])

@php
    $trazo = 'stroke-linecap="round" stroke-linejoin="round" stroke-width="2"';
@endphp

<svg {{ $attributes->merge([
    'class' => $class,
    'fill' => 'none',
    'stroke' => 'currentColor',
    'viewBox' => '0 0 24 24',
    'aria-hidden' => 'true',
]) }}>
    @switch($name)
        @case('dashboard')
            <path {!! $trazo !!} d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            @break

        @case('caja')
            <path {!! $trazo !!} d="M9 14h6m2 0a2 2 0 002-2V9a2 2 0 00-2-2h-2m-6 0H7a2 2 0 00-2 2v3a2 2 0 002 2m0 0v2a2 2 0 002 2h6a2 2 0 002-2v-2m-8 0h6"/>
            @break

        @case('ventas')
            <path {!! $trazo !!} d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
            @break

        @case('usuarios')
            <path {!! $trazo !!} d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            @break

        @case('productos')
            <path {!! $trazo !!} d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
            @break

        @case('administrativa')
            <path {!! $trazo !!} d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2 2h8l2-2z"/>
            @break

        @case('sitio-web')
            <path {!! $trazo !!} d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
            @break

        @case('auditoria')
            <path {!! $trazo !!} d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            @break

        @case('ia')
            <path {!! $trazo !!} d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
            @break

        @case('menu')
            <path {!! $trazo !!} d="M4 6h16M4 12h16M4 18h16"/>
            @break

        @case('cerrar')
            <path {!! $trazo !!} d="M6 18L18 6M6 6l12 12"/>
            @break

        @case('salir')
            <path {!! $trazo !!} d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
            @break

        @case('sol')
            <path fill="currentColor" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/>
            @break

        @case('luna')
            <path fill="currentColor" d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
            @break

        @default
            <path {!! $trazo !!} d="M12 8v4m0 4h.01M4 12a8 8 0 1116 0 8 8 0 01-16 0z"/>
    @endswitch
</svg>
