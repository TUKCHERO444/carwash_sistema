@php $p = $documento; @endphp
<div class="space-y-5" data-panel-pagina>
    <div class="space-y-4">
        <h2 class="text-base font-semibold text-primary">Cabecera</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'cabecera.h1', 'etiqueta' => 'Título de la página', 'valor' => $p['cabecera']['h1'] ?? '', 'max' => 100])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'cabecera.intro', 'etiqueta' => 'Introducción', 'valor' => $p['cabecera']['intro'] ?? '', 'max' => 600, 'filas' => 3])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Mosaico</h2>
        @include('sitio-web.campos.booleano', ['ruta' => 'mosaico.visible', 'etiqueta' => 'Mostrar el mosaico de categorías', 'valor' => $p['mosaico']['visible'] ?? true, 'ayuda' => 'Las categorías y su orden se administran en Vitrina.'])
        @include('sitio-web.campos.texto', ['ruta' => 'vacio', 'etiqueta' => 'Mensaje si no hay categorías', 'valor' => $p['vacio'] ?? '', 'max' => 160])
    </div>
</div>
