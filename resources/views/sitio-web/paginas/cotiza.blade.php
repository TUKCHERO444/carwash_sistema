@php $p = $documento; @endphp
<div class="space-y-5" data-panel-pagina>
    <div class="space-y-4">
        <h2 class="text-base font-semibold text-primary">Cabecera</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'cabecera.h1', 'etiqueta' => 'Título de la página', 'valor' => $p['cabecera']['h1'] ?? '', 'max' => 100])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'cabecera.intro', 'etiqueta' => 'Introducción', 'valor' => $p['cabecera']['intro'] ?? '', 'max' => 800, 'filas' => 4])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Formulario</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'formulario.titulo', 'etiqueta' => 'Título del formulario', 'valor' => $p['formulario']['titulo'] ?? '', 'max' => 90])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'formulario.intro', 'etiqueta' => 'Introducción del formulario', 'valor' => $p['formulario']['intro'] ?? '', 'max' => 400, 'filas' => 2])
        @include('sitio-web.campos.texto', ['ruta' => 'formulario.boton', 'etiqueta' => 'Texto del botón', 'valor' => $p['formulario']['boton'] ?? '', 'max' => 50])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'formulario.nota', 'etiqueta' => 'Nota debajo del botón', 'valor' => $p['formulario']['nota'] ?? '', 'max' => 240, 'filas' => 2])
    </div>
</div>
