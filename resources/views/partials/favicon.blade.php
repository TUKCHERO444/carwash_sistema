@php
    $servicioSitio = $sitio ?? app(\App\Services\Sitio\SitioWebService::class);
    $favicon = $servicioSitio->ajuste('identidad', 'favicon');
    $faviconPropio = filled($favicon)
        && $favicon !== '/favicon.ico'
        && $favicon !== asset('favicon.ico');
@endphp

@if ($faviconPropio)
    {{-- Favicon subido desde Identidad y contacto (Cloudinary). --}}
    <link rel="icon" href="{{ $favicon }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ $favicon }}">
@else
    <!-- Favicon por defecto: arte del logo (auto + ducha) sobre placa blanca redondeada. -->
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
@endif
