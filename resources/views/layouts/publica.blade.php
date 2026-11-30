<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Futuro: título y descripción dinámicos (SEO) desde el panel de contenidos. --}}
    @php
        $seoPagina = is_array($pagina ?? null) ? ($pagina['seo'] ?? []) : [];
        $tituloSeo = filled($seoPagina['titulo'] ?? null) ? $seoPagina['titulo'] : null;
        $descripcionSeo = filled($seoPagina['descripcion'] ?? null) ? $seoPagina['descripcion'] : null;
        $imagenSeo = $seoPagina['imagen'] ?? null;
        $robotsSeo = $seoPagina['robots'] ?? 'index';
    @endphp
    <title>{{ $tituloSeo ?? ($__env->yieldContent('titulo') ?: 'Carwash El Chinito — Cuidado automotriz de confianza') }}</title>
    <meta name="description" content="{{ $descripcionSeo ?? ($__env->yieldContent('descripcion') ?: 'Lavado especializado, detailing, cambio de aceite y productos para tu auto.') }}">
    <meta name="robots" content="{{ config('sitio.preview') ? 'noindex, nofollow' : $robotsSeo }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $tituloSeo ?? 'Carwash El Chinito' }}">
    <meta property="og:description" content="{{ $descripcionSeo ?? '' }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($imagenSeo)
        <meta property="og:image" content="{{ $imagenSeo }}">
    @endif
    <meta name="theme-color" content="#0B2638">
    @include('partials.favicon')

    {{-- Tipografía de marca: Barlow (docs/design.md §11). El tema referencia la
         self-hoste; nosotros la cargamos vía Google Fonts con fallback a sistema. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:ital,wght@0,500;0,600;0,700;1,500;1,600;1,700&display=swap" rel="stylesheet">

    {{-- Gate de animaciones de entrada (docs/design.md §13). Debe ejecutarse
         antes del primer paint: añade html.anim-listo solo si habrá animación. --}}
    @include('publica.partials.anim-script')

    @vite(['resources/css/app.css', 'resources/css/publica/publica.css', 'resources/js/publica/app.js', 'resources/js/publica/chatbot.js', 'resources/js/publica/busqueda-navbar.js', 'resources/js/publica/mapa.js'])
</head>
<body class="cw-body">

    @if (config('sitio.preview'))
        <div class="sticky top-0 z-[100] flex items-center justify-center gap-3 bg-amber-400 px-4 py-2 text-center text-xs font-semibold uppercase tracking-wide text-navy-900 sm:text-sm">
            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            Estás viendo un borrador. Los visitantes no pueden ver estos cambios.
        </div>
    @endif

    {{-- Cabecera global del sitio público --}}
    @include('publica.partials.header')

    {{-- Contenido de cada página pública --}}
    <main id="main" role="main" class="min-h-screen">
        @yield('content')
    </main>

    {{-- Pie global del sitio público --}}
    @include('publica.partials.footer')

    {{-- Botón flotante de contacto por WhatsApp --}}
    @include('publica.partials.boton-whatsapp')

    {{-- Asistente virtual (chatbot) --}}
    @include('publica.partials.chatbot')

</body>
</html>