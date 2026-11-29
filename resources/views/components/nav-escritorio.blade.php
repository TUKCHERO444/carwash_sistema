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
@endphp

<nav aria-label="Navegación principal" class="flex-1 px-3 py-4 md:px-4 md:py-6 space-y-1 overflow-y-auto">
    @foreach ($grupos as $grupo)
        @php
            $activo = request()->routeIs(...$grupo['activo']);
            $clasesBase = 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors';
            $clasesActivo = 'bg-gray-800 text-white font-semibold';
            $clasesInactivo = 'text-gray-400 hover:bg-gray-800 hover:text-white';
        @endphp

        @if (empty($grupo['hijos']))
            <a href="{{ route($grupo['ruta']) }}"
               @class([$clasesBase, $activo ? $clasesActivo : $clasesInactivo])>
                <x-nav-icono :name="$grupo['icono']" class="w-5 h-5 shrink-0" />
                <span class="truncate">{{ $grupo['etiqueta'] }}</span>
            </a>
        @else
            <div data-dropdown="{{ $grupo['clave'] }}">
                <button type="button"
                        data-dropdown-toggle="{{ $grupo['clave'] }}"
                        aria-expanded="{{ $activo ? 'true' : 'false' }}"
                        aria-controls="menu-{{ $grupo['clave'] }}"
                        @class(['w-full', $clasesBase, $activo ? $clasesActivo : $clasesInactivo])>
                    <x-nav-icono :name="$grupo['icono']" class="w-5 h-5 shrink-0" />
                    <span class="flex-1 text-left truncate">{{ $grupo['etiqueta'] }}</span>
                    <svg data-chevron
                         class="w-4 h-4 shrink-0 transition-transform {{ $activo ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="menu-{{ $grupo['clave'] }}"
                     data-dropdown-menu="{{ $grupo['clave'] }}"
                     class="{{ $activo ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    @foreach ($grupo['hijos'] as $hijo)
                        @php $hijoActivo = request()->routeIs(...$hijo['activo']); @endphp
                        <a href="{{ route($hijo['ruta']) }}"
                           @class([
                               'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors',
                               $hijoActivo ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white',
                           ])>
                            {{ $hijo['etiqueta'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>
