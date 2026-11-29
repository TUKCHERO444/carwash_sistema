@php
    $p = $documento;
    $mv = $p['mision_vision'] ?? [];
@endphp
<div class="space-y-5" data-panel-pagina>
    <div class="space-y-4">
        <h2 class="text-base font-semibold text-primary">Cabecera</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'cabecera.h1', 'etiqueta' => 'Título de la página', 'valor' => $p['cabecera']['h1'] ?? '', 'max' => 100])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'cabecera.intro', 'etiqueta' => 'Introducción', 'valor' => $p['cabecera']['intro'] ?? '', 'max' => 600, 'filas' => 2])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Nuestra empresa</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'historia.eyebrow', 'etiqueta' => 'Frase pequeña', 'valor' => $p['historia']['eyebrow'] ?? '', 'max' => 60])
        @include('sitio-web.campos.texto', ['ruta' => 'historia.titulo', 'etiqueta' => 'Título', 'valor' => $p['historia']['titulo'] ?? '', 'max' => 120])
        @include('sitio-web.campos.parrafos', ['ruta' => 'historia.parrafos', 'etiqueta' => 'Historia', 'valor' => $p['historia']['parrafos'] ?? [], 'max' => 8])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Misión y visión</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'mision_vision.eyebrow', 'etiqueta' => 'Frase pequeña', 'valor' => $mv['eyebrow'] ?? '', 'max' => 60])
        @include('sitio-web.campos.texto', ['ruta' => 'mision_vision.titulo', 'etiqueta' => 'Título', 'valor' => $mv['titulo'] ?? '', 'max' => 120])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'mision_vision.intro', 'etiqueta' => 'Introducción', 'valor' => $mv['intro'] ?? '', 'max' => 400, 'filas' => 2])

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <div class="space-y-3 rounded-xl border border-main p-3">
                <p class="text-sm font-semibold text-primary">Misión</p>
                @include('sitio-web.campos.media', ['ruta' => 'mision_vision.imagen_mision', 'etiqueta' => 'Imagen', 'valor' => $mv['imagen_mision'] ?? '', 'ayuda' => 'Horizontal, ideal 900 × 560 px.'])
                @include('sitio-web.campos.texto-largo', ['ruta' => 'mision_vision.texto_mision', 'etiqueta' => 'Texto', 'valor' => $mv['texto_mision'] ?? '', 'max' => 800, 'filas' => 3])
            </div>
            <div class="space-y-3 rounded-xl border border-main p-3">
                <p class="text-sm font-semibold text-primary">Visión</p>
                @include('sitio-web.campos.media', ['ruta' => 'mision_vision.imagen_vision', 'etiqueta' => 'Imagen', 'valor' => $mv['imagen_vision'] ?? '', 'ayuda' => 'Horizontal, ideal 900 × 560 px.'])
                @include('sitio-web.campos.texto-largo', ['ruta' => 'mision_vision.texto_vision', 'etiqueta' => 'Texto', 'valor' => $mv['texto_vision'] ?? '', 'max' => 800, 'filas' => 3])
            </div>
        </div>

        @include('sitio-web.campos.texto', ['ruta' => 'mision_vision.cita', 'etiqueta' => 'Cita destacada', 'valor' => $mv['cita'] ?? '', 'max' => 200])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Valores</h2>
        @include('sitio-web.campos.texto', ['ruta' => 'valores.eyebrow', 'etiqueta' => 'Frase pequeña', 'valor' => $p['valores']['eyebrow'] ?? '', 'max' => 60])
        @include('sitio-web.campos.texto', ['ruta' => 'valores.titulo', 'etiqueta' => 'Título', 'valor' => $p['valores']['titulo'] ?? '', 'max' => 120])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'valores.intro', 'etiqueta' => 'Introducción', 'valor' => $p['valores']['intro'] ?? '', 'max' => 400, 'filas' => 2])
        @include('sitio-web.campos.lista', [
            'ruta' => 'valores.items',
            'etiqueta' => 'Valores',
            'valor' => $p['valores']['items'] ?? [],
            'campos' => [
                'icono' => ['tipo' => 'icono', 'etiqueta' => 'Ícono'],
                'titulo' => ['tipo' => 'texto', 'etiqueta' => 'Título', 'max' => 60],
                'detalle' => ['tipo' => 'texto', 'etiqueta' => 'Detalle', 'max' => 160],
            ],
            'max' => 8,
            'iconos' => $iconos,
        ])
    </div>

    <div class="space-y-4 border-t border-main pt-5">
        <h2 class="text-base font-semibold text-primary">Equipo</h2>
        @include('sitio-web.campos.booleano', ['ruta' => 'equipo.mostrar', 'etiqueta' => 'Mostrar la sección del equipo', 'valor' => $p['equipo']['mostrar'] ?? true])
        @include('sitio-web.campos.texto', ['ruta' => 'equipo.eyebrow', 'etiqueta' => 'Frase pequeña', 'valor' => $p['equipo']['eyebrow'] ?? '', 'max' => 60])
        @include('sitio-web.campos.texto', ['ruta' => 'equipo.titulo', 'etiqueta' => 'Título', 'valor' => $p['equipo']['titulo'] ?? '', 'max' => 120])
        @include('sitio-web.campos.texto-largo', ['ruta' => 'equipo.intro', 'etiqueta' => 'Introducción', 'valor' => $p['equipo']['intro'] ?? '', 'max' => 400, 'filas' => 2])
        <a href="{{ route('sitio-web.equipo') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-cyan-500 px-4 py-2 text-sm font-semibold text-navy-900 hover:bg-brand-cyan-400 transition-colors">
            Gestionar personas del equipo
        </a>
    </div>
</div>
