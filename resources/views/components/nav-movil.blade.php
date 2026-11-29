@php
    $usuario = auth()->user();

    $puede = function ($permiso) use ($usuario) {
        if (blank($permiso)) {
            return true;
        }
        if (! $usuario) {
            return false;
        }

        return is_array($permiso)
            ? \Illuminate\Support\Facades\Gate::any($permiso)
            : $usuario->can($permiso);
    };

    $grupos = collect(config('navegacion'))
        ->map(function ($grupo) use ($puede) {
            if (! $puede($grupo['permiso'] ?? null)) {
                return null;
            }

            if (! empty($grupo['hijos'])) {
                $grupo['hijos'] = array_values(array_filter(
                    $grupo['hijos'],
                    fn ($hijo) => $puede($hijo['permiso'] ?? null)
                ));

                if (empty($grupo['hijos'])) {
                    return null;
                }
            }

            return $grupo;
        })
        ->filter()
        ->values();

    $rutaDe = fn ($grupo) => $grupo['ruta'] ?? $grupo['hijos'][0]['ruta'];

    // Hasta tres accesos directos; el resto vive en el menú.
    $directos = collect(['dashboard', 'ventas', 'caja'])
        ->map(fn ($clave) => $grupos->firstWhere('clave', $clave))
        ->filter()
        ->values();

    if ($directos->count() < 2) {
        $extra = $grupos->firstWhere('clave', 'productos');
        if ($extra) {
            $directos->push($extra);
        }
    }

    $directos = $directos->unique('clave')->take(3)->values();
@endphp

<div class="lg:hidden print:hidden">
    {{-- Barra inferior: 3 accesos directos como máximo + menú --}}
    <nav aria-label="Navegación móvil"
         class="fixed bottom-0 left-0 right-0 z-50 flex items-stretch border-t border-gray-800 bg-gray-900 pb-[env(safe-area-inset-bottom)]">
        @foreach ($directos as $grupo)
            @php $activo = request()->routeIs(...$grupo['activo']); @endphp
            <a href="{{ route($rutaDe($grupo)) }}"
               @class([
                   'flex h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium transition-colors',
                   $activo ? 'text-blue-400' : 'text-gray-400 hover:text-white',
               ])>
                <x-nav-icono :name="$grupo['icono']" class="h-6 w-6 shrink-0" />
                <span class="w-full truncate text-center leading-none">{{ $grupo['corto'] ?? $grupo['etiqueta'] }}</span>
            </a>
        @endforeach

        <button type="button"
                data-drawer-open
                aria-controls="menu-movil"
                aria-expanded="false"
                class="flex h-16 min-w-0 flex-1 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium text-gray-400 transition-colors hover:text-white">
            <x-nav-icono name="menu" class="h-6 w-6 shrink-0" />
            <span class="leading-none">Menú</span>
        </button>
    </nav>

    {{-- Overlay --}}
    <div data-drawer-overlay
         class="hidden fixed inset-0 z-[60] bg-black/60 backdrop-blur-[1px]"
         aria-hidden="true"></div>

    {{-- Drawer de navegación completa --}}
    <aside data-drawer
           id="menu-movil"
           role="dialog"
           aria-modal="true"
           aria-labelledby="menu-movil-titulo"
           class="hidden fixed inset-y-0 left-0 z-[70] flex w-[86%] max-w-xs flex-col bg-gray-900 shadow-2xl">
        <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-gray-800 px-4">
            <span id="menu-movil-titulo" class="truncate text-base font-semibold text-white">
                {{ config('app.name') }}
            </span>
            <button type="button"
                    data-drawer-close
                    class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-800 hover:text-white"
                    aria-label="Cerrar menú">
                <x-nav-icono name="cerrar" class="h-5 w-5" />
            </button>
        </div>

        <div class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
            @foreach ($grupos as $grupo)
                @php $activo = request()->routeIs(...$grupo['activo']); @endphp

                @if (empty($grupo['hijos']))
                    <a href="{{ route($grupo['ruta']) }}"
                       @class([
                           'flex items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition-colors',
                           $activo ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                       ])>
                        <x-nav-icono :name="$grupo['icono']" class="h-5 w-5 shrink-0" />
                        <span class="truncate">{{ $grupo['etiqueta'] }}</span>
                    </a>
                @else
                    <details class="group" @if ($activo) open @endif>
                        <summary @class([
                            'flex cursor-pointer list-none items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium transition-colors [&::-webkit-details-marker]:hidden',
                            $activo ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                        ])>
                            <x-nav-icono :name="$grupo['icono']" class="h-5 w-5 shrink-0" />
                            <span class="flex-1 truncate">{{ $grupo['etiqueta'] }}</span>
                            <svg class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </summary>

                        <div class="ml-4 mt-1 space-y-0.5 border-l border-gray-800 pl-3">
                            @foreach ($grupo['hijos'] as $hijo)
                                @php $hijoActivo = request()->routeIs(...$hijo['activo']); @endphp
                                <a href="{{ route($hijo['ruta']) }}"
                                   @class([
                                       'block rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                                       $hijoActivo ? 'bg-gray-800 text-blue-400' : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                                   ])>
                                    {{ $hijo['etiqueta'] }}
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            @endforeach
        </div>

        <div class="shrink-0 space-y-1 border-t border-gray-800 p-3">
            <button type="button"
                    data-theme-toggle
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-gray-400 transition-colors hover:bg-gray-800 hover:text-white"
                    aria-label="Cambiar tema">
                <x-nav-icono name="luna" data-theme-icon="dark" class="hidden h-5 w-5 shrink-0" />
                <x-nav-icono name="sol" data-theme-icon="light" class="hidden h-5 w-5 shrink-0" />
                <span>Cambiar tema</span>
            </button>

            <form method="POST" action="{{ route('logout') }}" data-caja-guard="always">
                @csrf
                <button type="submit"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-3 text-sm font-medium text-gray-400 transition-colors hover:bg-red-900/20 hover:text-red-400">
                    <x-nav-icono name="salir" class="h-5 w-5 shrink-0" />
                    <span>Cerrar sesión</span>
                </button>
            </form>
        </div>
    </aside>
</div>
