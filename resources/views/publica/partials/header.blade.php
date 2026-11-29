@php
    // Datos del negocio desde el panel (identidad, contacto y horario).
    $telefono = $sitio->ajuste('contacto', 'telefono', '');
    $horario = $sitio->horarioTexto();
    $logo = $sitio->ajuste('identidad', 'logo') ?: \App\Services\Sitio\SitioDefaults::LOGO_URL;
    $enlacesNav = collect($sitio->ajuste('navegacion', 'enlaces', []))
        ->where('visible', true)
        ->values();
    $mostrarCategorias = (bool) $sitio->ajuste('navegacion', 'mostrar_categorias', true);
@endphp

{{-- Barra de anuncios --}}
<div class="cw-announce text-xs sm:text-sm">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 py-2 flex items-center justify-center gap-2 text-center">
        <svg aria-hidden="true" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>{{ $horario }}</span>
        @if ($telefono)
            <span class="hidden sm:inline opacity-40">|</span>
            <span class="hidden sm:inline">Atención al cliente: {{ $telefono }}</span>
        @endif
    </div>
</div>

{{-- Cabecera: fila superior (logo + búsqueda + carrito) y navegación debajo --}}
<header class="sticky top-0 z-50 bg-navy-900">
    <div class="mx-auto max-w-7xl px-4 sm:px-6">

        {{-- Fila superior --}}
        <div class="flex items-center justify-between gap-4 sm:gap-8 h-32 sm:h-40">

            {{-- Botón menú móvil --}}
            <button type="button" data-mobile-menu-toggle aria-expanded="false" aria-controls="menu-movil" aria-label="Abrir menú de navegación"
                    class="lg:hidden inline-flex items-center justify-center rounded-xl p-3.5 -ml-3.5 text-white-cold hover:text-brand-cyan-400 hover:bg-navy-800 transition-colors">
                <svg data-icon="open" aria-hidden="true" class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg data-icon="close" aria-hidden="true" class="hidden h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            {{-- Logo: PNG con fondo transparente (auto + ducha + letras), sin
                 placa de fondo. El propio arte ya incluye el nombre de la
                 marca, por eso no se repite el texto al costado. --}}
            <a href="{{ route('inicio') }}" class="flex shrink-0 items-center transition-transform duration-300 hover:scale-[1.02] focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan-400 focus-visible:ring-offset-2 focus-visible:ring-offset-navy-900" aria-label="Carwash El Chinito — Inicio">
                <img src="{{ $logo }}"
                     alt="{{ $sitio->ajuste('identidad', 'nombre', 'Carwash El Chinito') }} — {{ $sitio->ajuste('identidad', 'tagline', 'Cuidado automotriz') }}"
                     width="560" height="246"
                     fetchpriority="high" decoding="async"
                     class="h-16 w-auto drop-shadow-[0_2px_6px_rgba(0,0,0,0.35)] sm:h-20 lg:h-24">
            </a>

            {{-- Barra de búsqueda (escritorio) con resultados dinámicos --}}
            <form class="hidden md:flex flex-1 justify-center" action="{{ route('publica.buscar') }}" method="get" role="search" data-busqueda>
                <div class="relative w-full max-w-2xl">
                    <div class="flex w-full items-center overflow-hidden rounded-xl border border-navy-600 bg-navy-800 focus-within:border-brand-cyan-500 focus-within:ring-1 focus-within:ring-brand-cyan-500 transition-colors">
                        <input id="busqueda-escritorio" type="search" name="q" autocomplete="off" placeholder="Buscar productos y servicios..." aria-label="Buscar"
                               data-busqueda-input
                               aria-autocomplete="list" aria-expanded="false" aria-controls="busqueda-panel-escritorio"
                               class="w-full bg-transparent px-5 py-4 text-lg text-white-cold placeholder:text-steel-400 focus:outline-none">
                        <button type="submit" class="flex items-center justify-center bg-brand-cyan-500 px-5 py-4 text-navy-900 hover:bg-brand-cyan-400 transition-colors" aria-label="Buscar">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 21 21">
                                <g fill="none" fill-rule="evenodd">
                                    <path d="M19 19l-5-5" stroke-linecap="square"/>
                                    <circle cx="8.5" cy="8.5" r="7.5"/>
                                </g>
                            </svg>
                        </button>
                    </div>

                    <div id="busqueda-panel-escritorio"
                         data-busqueda-panel
                         aria-live="polite"
                         class="absolute inset-x-0 top-full z-[60] mt-2 hidden max-h-[70vh] overflow-y-auto rounded-xl border border-steel-200 bg-white text-left shadow-2xl"></div>
                </div>
            </form>

            {{-- Acciones: cuenta / ingresar + carrito --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                @auth
                    @if (auth()->user()->hasRole('Cliente'))
                        <a href="{{ route('cuenta.panel') }}" class="hidden xl:inline-flex items-center gap-2.5 rounded-xl px-5 py-3.5 text-lg font-semibold text-white-cold hover:text-brand-cyan-400 transition-colors">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            MI CUENTA
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden xl:inline-flex items-center gap-2.5 rounded-xl px-5 py-3.5 text-lg font-semibold text-white-cold hover:text-brand-cyan-400 transition-colors">
                            <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            INGRESAR
                        </a>
                    @endif
                @else
                    <a href="{{ route('cuenta.registro') }}" class="hidden xl:inline-flex items-center gap-2.5 rounded-xl px-5 py-3.5 text-lg font-semibold text-white-cold hover:text-brand-cyan-400 transition-colors">
                        <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        INGRESAR
                    </a>
                @endauth
                {{-- Carrito de compra: clientes van a su carrito, el resto al login. --}}
                @php
                    $carritoUrl = auth()->check() && auth()->user()->hasRole('Cliente')
                        ? route('cuenta.carrito.index')
                        : route('cuenta.login');
                    $carritoConteo = $carritoConteo ?? 0;
                @endphp
                <a href="{{ $carritoUrl }}" aria-label="Carrito de compra ({{ $carritoConteo }} artículos)"
                   class="relative inline-flex items-center gap-2.5 rounded-xl p-3 text-white-cold hover:text-brand-cyan-400 hover:bg-navy-800 transition-colors">
                    <svg aria-hidden="true" class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 27 24">
                        <g transform="translate(0 1)" fill="none" fill-rule="evenodd">
                            <circle stroke-linecap="square" cx="11" cy="20" r="2"/>
                            <circle stroke-linecap="square" cx="22" cy="20" r="2"/>
                            <path d="M7.31 5h18.27l-1.44 10H9.78L6.22 0H0" stroke-linecap="square"/>
                        </g>
                    </svg>
                    <span data-carrito-conteo class="absolute -top-1 -right-1 flex h-6 min-w-6 items-center justify-center rounded-full bg-brand-cyan-500 px-1.5 text-xs font-bold text-navy-900">{{ $carritoConteo }}</span>
                    <span class="hidden lg:inline text-lg font-semibold">CARRITO</span>
                </a>
            </div>
        </div>

        {{-- Barra de búsqueda (móvil) con resultados dinámicos --}}
        <form class="md:hidden pb-3" action="{{ route('publica.buscar') }}" method="get" role="search" data-busqueda>
            <div class="relative">
                <div class="flex items-center overflow-hidden rounded-xl border border-navy-600 bg-navy-800 focus-within:border-brand-cyan-500 focus-within:ring-1 focus-within:ring-brand-cyan-500 transition-colors">
                    <input id="busqueda-movil" type="search" name="q" autocomplete="off" placeholder="Buscar productos y servicios..." aria-label="Buscar"
                           data-busqueda-input
                           aria-autocomplete="list" aria-expanded="false" aria-controls="busqueda-panel-movil"
                           class="w-full bg-transparent px-5 py-4 text-lg text-white-cold placeholder:text-steel-400 focus:outline-none">
                    <button type="submit" class="flex items-center justify-center bg-brand-cyan-500 px-5 py-4 text-navy-900 hover:bg-brand-cyan-400 transition-colors" aria-label="Buscar">
                        <svg aria-hidden="true" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 21 21">
                            <g fill="none" fill-rule="evenodd">
                                <path d="M19 19l-5-5" stroke-linecap="square"/>
                                <circle cx="8.5" cy="8.5" r="7.5"/>
                            </g>
                        </svg>
                    </button>
                </div>

                <div id="busqueda-panel-movil"
                     data-busqueda-panel
                     aria-live="polite"
                     class="absolute inset-x-0 top-full z-[60] mt-2 hidden max-h-[70vh] overflow-y-auto rounded-xl border border-steel-200 bg-white text-left shadow-2xl"></div>
            </div>
        </form>
    </div>

    {{-- Navegación principal DEBAJO del header (solo escritorio) --}}
    <nav class="hidden lg:block bg-white border-t border-steel-200" aria-label="Navegación principal">
        <div class="mx-auto max-w-7xl px-4 sm:px-6">
            <ul class="flex items-center gap-8 h-12 sm:h-14">
                @foreach ($enlacesNav as $enlace)
                    @php
                        $esProductos = ($enlace['submenu'] ?? null) === 'categorias' && $mostrarCategorias;
                        $activo = $enlace['destino'] === 'ruta' && request()->routeIs($enlace['valor'].'*');
                        $url = $sitio->urlEnlace($enlace);
                    @endphp
                    <li @if ($esProductos) data-productos-menu class="relative" @endif>
                        <a href="{{ $url }}"
                           @if ($esProductos)
                               data-productos-trigger aria-haspopup="true" aria-expanded="false" aria-controls="productos-submenu"
                           @endif
                           class="inline-flex items-center gap-1.5 h-full text-sm font-medium text-navy-900 hover:text-brand-blue-700 transition-colors {{ $activo ? 'text-brand-blue-700 font-semibold' : '' }}">
                            {{ $enlace['etiqueta'] }}
                            @if ($esProductos)
                                <svg data-productos-chevron aria-hidden="true" class="h-3 w-3 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 12 8">
                                    <path stroke-linecap="round" d="M10 2L6 6 2 2"/>
                                </svg>
                            @endif
                        </a>

                        @if ($esProductos)
                            <div id="productos-submenu" data-productos-panel hidden role="menu"
                                 class="absolute left-0 top-full z-50 w-72 rounded-b-xl border border-t-0 border-steel-200 bg-white shadow-xl shadow-navy-900/10">
                                <ul class="py-2">
                                    <li><a href="{{ route('publica.productos') }}" class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm font-medium text-navy-900 hover:bg-white-cold hover:text-brand-blue-700 transition-colors">Todos los productos</a></li>
                                    @forelse ($categoriasMenu as $cat)
                                        <li>
                                            <a href="{{ route('publica.productos.categoria', $cat->slug) }}"
                                               class="flex items-center justify-between gap-3 px-5 py-2.5 text-sm font-medium text-navy-900 hover:bg-white-cold hover:text-brand-blue-700 transition-colors {{ request()->routeIs('publica.productos.categoria') && request()->route('categoria')?->slug === $cat->slug ? 'text-brand-blue-700 font-semibold' : '' }}">
                                                <span>{{ $cat->nombre }}</span>
                                                <span class="text-xs text-steel-400">{{ $cat->productos_count }}</span>
                                            </a>
                                        </li>
                                    @empty
                                        <li class="px-5 py-2.5 text-sm text-steel-400">Próximamente más categorías.</li>
                                    @endforelse
                                </ul>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </nav>
</header>

{{-- Menú móvil (desplegable bajo la cabecera) --}}
<nav data-mobile-menu id="menu-movil" class="cw-mobile-menu lg:hidden bg-navy-900 border-t border-navy-700" aria-label="Navegación móvil" hidden>
    <ul class="mx-auto max-w-7xl px-4 sm:px-6 py-4 space-y-1">
        @foreach ($enlacesNav as $enlace)
            @php
                $esProductos = ($enlace['submenu'] ?? null) === 'categorias' && $mostrarCategorias;
                $url = $sitio->urlEnlace($enlace);
            @endphp
            <li>
                <a href="{{ $url }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-navy-100 hover:bg-navy-800 hover:text-brand-cyan-400 transition-colors">{{ $enlace['etiqueta'] }}</a>
                @if ($esProductos)
                    <ul class="ml-3 pl-3 mt-0.5 space-y-0.5 border-l border-navy-700">
                        <li><a href="{{ route('publica.productos') }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-steel-400 hover:bg-navy-800 hover:text-brand-cyan-400 transition-colors">Todos los productos</a></li>
                        @foreach ($categoriasMenu as $cat)
                            <li>
                                <a href="{{ route('publica.productos.categoria', $cat->slug) }}" class="block rounded-lg px-3 py-2 text-sm font-medium text-steel-400 hover:bg-navy-800 hover:text-brand-cyan-400 transition-colors">{{ $cat->nombre }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
        <li class="pt-1">
            @auth
                @if (auth()->user()->hasRole('Cliente'))
                    <a href="{{ route('cuenta.panel') }}" class="flex items-center justify-center rounded-lg border border-navy-600 px-4 py-2.5 text-sm font-semibold uppercase text-white-cold hover:bg-navy-800 transition-colors">Mi cuenta</a>
                @else
                    <a href="{{ route('login') }}" class="flex items-center justify-center rounded-lg border border-navy-600 px-4 py-2.5 text-sm font-semibold uppercase text-white-cold hover:bg-navy-800 transition-colors">Ingresar al sistema</a>
                @endif
            @else
                <a href="{{ route('cuenta.registro') }}" class="flex items-center justify-center rounded-lg border border-navy-600 px-4 py-2.5 text-sm font-semibold uppercase text-white-cold hover:bg-navy-800 transition-colors">Ingresar</a>
            @endauth
        </li>
    </ul>
</nav>
