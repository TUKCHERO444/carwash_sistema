@php
    $servicioSitio = $sitio ?? app(\App\Services\Sitio\SitioWebService::class);
    $favicon = $servicioSitio->ajuste('identidad', 'favicon');
    $faviconPropio = filled($favicon)
        && $favicon !== '/favicon.ico'
        && $favicon !== asset('favicon.ico');
@endphp

@if ($faviconPropio)
    {{-- Favicon configurado en Identidad y contacto (Cloudinary). Por defecto
         es el mismo PNG del logo del navbar público. --}}
    <link rel="icon" type="image/png" href="{{ $favicon }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ $favicon }}">
@else
    {{-- Favicon por defecto en Cloudinary (no depende de archivos locales). --}}
    <link rel="icon" type="image/png" href="{{ \App\Services\Sitio\SitioDefaults::FAVICON_URL }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ \App\Services\Sitio\SitioDefaults::FAVICON_URL }}">
@endif
