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
    {{-- Favicon por defecto en Cloudinary (no depende de archivos locales). --}}
    <link rel="icon" href="{{ \App\Services\Sitio\SitioDefaults::FAVICON_URL }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ \App\Services\Sitio\SitioDefaults::FAVICON_URL }}">
@endif
