<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    {{-- Datos para el modal global de eliminación bloqueada (eliminacion-bloqueada.js) --}}
    @if(session(\App\Support\EliminacionBloqueada::FLASH_KEY))
        <script>
            window.eliminacionBloqueada = @json(session(\App\Support\EliminacionBloqueada::FLASH_KEY));
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/nav-movil.js'])
    @include('partials.favicon')
    @include('partials.theme-script')
</head>
<body data-caja-abierta="{{ $cajaAbiertaGlobal ? '1' : '0' }}" data-caja-activa="{{ $cajaActivaGlobal ? '1' : '0' }}" data-caja-url="{{ route('caja.index') }}" class="flex h-dvh bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-text-primary-dark overflow-hidden transition-colors duration-300 print:overflow-visible print:h-auto">

@php
    $userManagementActive    = request()->routeIs('users.*', 'roles.*', 'trabajadores.*', 'asistencia.*');
    $productManagementActive = request()->routeIs('productos.*', 'categorias.*', 'marcas.*');
    $categoriasActive        = request()->routeIs('categorias.*');
    $ventasActive            = request()->routeIs('ventas.*');
    $lavadosActive           = request()->routeIs('lavados.*');
    $cambioAceiteActive      = request()->routeIs('cambio-aceite.*');
    $gestionVentasActive     = $ventasActive || $cambioAceiteActive || $lavadosActive;
    $cajaActive              = request()->routeIs('caja.*');
    $gestionAdministrativaActive = request()->routeIs('tipos-vehiculo.*', 'vehiculos.*', 'metodos-pago.*', 'servicios.*', 'clientes.*', 'proveedores.*', 'compras.*');
    $sitioWebActive = request()->routeIs('contenido-web.*');
    $kardexActive            = request()->routeIs('kardex.*');
    $auditoriaActive         = request()->routeIs('kardex.*', 'auditoria.*', 'reportes.*');
@endphp

    {{-- Sidebar: visible en desktop (≥1024px), oculto en móvil. Oculto al imprimir. --}}
    <aside class="hidden lg:flex flex-col w-64 bg-gray-900 border-r border-gray-800 shrink-0 print:hidden">
        <div class="flex items-center justify-between h-16 px-6 border-b border-gray-800">
            <span class="text-lg font-semibold text-white">{{ config('app.name', 'Laravel') }}</span>
            <button data-theme-toggle id="theme-toggle" class="text-gray-400 hover:text-white transition-colors p-2 rounded-lg" aria-label="Cambiar tema">
                <svg data-theme-icon="dark" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                </svg>
                <svg data-theme-icon="light" class="hidden w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path>
                </svg>
            </button>
        </div>
        <x-nav-escritorio />

        {{-- Logout button at the bottom of the sidebar --}}
        <div class="px-4 py-4 border-t border-gray-800">
            <form method="POST" action="{{ route('logout') }}" data-caja-guard="always">
                @csrf
                <button type="submit"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-gray-400 hover:bg-red-900/20 hover:text-red-400 transition-colors">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Cerrar sesión
                </button>
            </form>
        </div>
    </aside>

    {{-- Content Area: ocupa el espacio restante --}}
    <main class="flex-1 overflow-y-auto pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0 print:overflow-visible print:pb-0">
        {{-- Los flashes generados por JS se insertan aquí, dentro del área de
             contenido; nunca como hijo directo del body flex (eso los colocaba
             al costado del sidebar). --}}
        <div id="flash-container" class="px-4 sm:px-6 pt-4 sm:pt-6 empty:hidden" aria-live="polite"></div>
        @yield('content')
    </main>

    <x-nav-movil />

    {{-- Global Image Viewer Modal --}}
    <div id="image-viewer-modal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="image-viewer-title"
         data-modal
         data-modal-animated
         class="hidden fixed inset-0 z-[60] flex items-center justify-center bg-black/80 backdrop-blur-sm p-4 opacity-0 transition-opacity duration-300">
        {{-- Fixed size container --}}
        <div data-modal-panel
             class="relative bg-surface dark:bg-slate-900 rounded-2xl border border-main shadow-2xl overflow-hidden w-[95vw] h-[95vw] max-w-[500px] max-h-[500px] md:w-[500px] md:h-[500px] flex flex-col scale-95 transition-transform duration-300">

            {{-- Header --}}
            <div class="flex items-center justify-between p-4 border-b border-main bg-gray-50/50 dark:bg-slate-800/50">
                <h3 id="image-viewer-title" class="text-sm font-semibold text-primary">Vista previa de imagen</h3>
                <button type="button"
                        data-modal-close
                        class="p-2 rounded-full hover:bg-gray-200 dark:hover:bg-slate-700 text-secondary transition-colors"
                        aria-label="Cerrar vista previa">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            {{-- Image Container --}}
            <div class="flex-1 flex items-center justify-center p-2 bg-gray-100 dark:bg-slate-950/50">
                <img id="viewer-image"
                     src=""
                     alt="Vista previa"
                     class="max-w-full max-h-full object-contain rounded-lg">
            </div>
        </div>
        {{-- Click outside to close area --}}
        <div class="absolute inset-0 -z-10" data-modal-overlay></div>
    </div>
    {{-- Datos para el aviso de productos agotados (lo consume stock-agotado-alert.js) --}}
    @if(session(\App\Support\StockAgotado::FLASH_KEY))
        <script>
            window.productosAgotados = @json(session(\App\Support\StockAgotado::FLASH_KEY));
        </script>
    @endif

</body>
</html>

