@php $p = $documento; @endphp
<div class="space-y-5" data-panel-pagina>
    <div class="space-y-4">
        <h2 class="text-base font-semibold text-primary">Cabecera</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'cabecera.h1', 'etiqueta' => 'Título de la página', 'valor' => $p['cabecera']['h1'] ?? '', 'max' => 100])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'cabecera.intro', 'etiqueta' => 'Introducción', 'valor' => $p['cabecera']['intro'] ?? '', 'max' => 600, 'filas' => 3])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Sección de servicios</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'seccion.eyebrow', 'etiqueta' => 'Frase pequeña', 'valor' => $p['seccion']['eyebrow'] ?? '', 'max' => 60])
        @include('sitio-web.campos.texto', ['ruta' => 'seccion.titulo', 'etiqueta' => 'Título', 'valor' => $p['seccion']['titulo'] ?? '', 'max' => 120])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'seccion.intro', 'etiqueta' => 'Introducción', 'valor' => $p['seccion']['intro'] ?? '', 'max' => 300, 'filas' => 2])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Estado vacío</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'vacio', 'etiqueta' => 'Mensaje si no hay servicios', 'valor' => $p['vacio'] ?? '', 'max' => 160])
    </div>
</div>
