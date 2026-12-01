@extends('layouts.app')

@section('content')
<div class="p-4 sm:p-6">

    {{-- Encabezado --}}
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800 dark:text-text-primary-dark">Cuentas web</h1>
            <p class="mt-1 max-w-2xl text-sm text-secondary">
                Accesos creados desde el registro público de clientes. No son usuarios del panel operativo.
                La ficha comercial se consulta y edita desde <strong>Clientes</strong>.
            </p>
        </div>
    </div>

    @include('clientes.partials.tabs', ['cuentasWebCount' => $cuentasWebCount])

    {{-- Resumen --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-main bg-surface p-4">
            <p class="text-xs font-medium uppercase tracking-wider text-secondary">Total</p>
            <p class="mt-1 text-2xl font-semibold text-primary">{{ $resumen['total'] }}</p>
        </div>
        <div class="rounded-xl border border-main bg-surface p-4">
            <p class="text-xs font-medium uppercase tracking-wider text-secondary">Activas</p>
            <p class="mt-1 text-2xl font-semibold text-green-600 dark:text-green-400">{{ $resumen['activas'] }}</p>
        </div>
        <div class="rounded-xl border border-main bg-surface p-4">
            <p class="text-xs font-medium uppercase tracking-wider text-secondary">Pendientes</p>
            <p class="mt-1 text-2xl font-semibold text-amber-600 dark:text-amber-400">{{ $resumen['pendientes'] }}</p>
        </div>
        <div class="rounded-xl border border-main bg-surface p-4">
            <p class="text-xs font-medium uppercase tracking-wider text-secondary">Bloqueadas / inactivas</p>
            <p class="mt-1 text-2xl font-semibold text-red-600 dark:text-red-400">
                {{ $resumen['bloqueadas'] + $resumen['inactivas'] }}
            </p>
        </div>
    </div>

    {{-- Filtros --}}
    <x-filtros-panel target="cuentas-web-filtros-panel" clave="cuentas-web">
        <form id="cuentas-web-filtros" method="GET" action="{{ route('clientes.cuentasWeb') }}"
              class="filtro-grid"
              aria-label="Filtros de cuentas web">
            <div class="flex items-center gap-2">
                <label for="cuentas-web-q" class="shrink-0 text-sm font-medium text-gray-700 dark:text-text-secondary-dark">Buscar</label>
                <input type="search" name="q" id="cuentas-web-q" value="{{ request('q') }}"
                       placeholder="Nombre, DNI o correo…"
                       class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
            </div>

            <div class="flex items-center gap-2">
                <label for="cuentas-web-estado" class="shrink-0 text-sm font-medium text-gray-700 dark:text-text-secondary-dark">Estado</label>
                <select name="estado" id="cuentas-web-estado" data-auto-submit
                        class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                    <option value="">Todos</option>
                    <option value="activa" {{ request('estado') === 'activa' ? 'selected' : '' }}>Activas</option>
                    <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>Pendientes</option>
                    <option value="inactiva" {{ request('estado') === 'inactiva' ? 'selected' : '' }}>Inactivas</option>
                    <option value="bloqueada" {{ request('estado') === 'bloqueada' ? 'selected' : '' }}>Bloqueadas</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <label for="cuentas-web-orden" class="shrink-0 text-sm font-medium text-gray-700 dark:text-text-secondary-dark">Orden</label>
                <select name="orden" id="cuentas-web-orden" data-auto-submit
                        class="w-full px-3 py-2 text-sm border border-main rounded-lg input-main">
                    <option value="alfabetico" {{ request('orden', 'alfabetico') === 'alfabetico' ? 'selected' : '' }}>Nombre A-Z</option>
                    <option value="nombre_desc" {{ request('orden') === 'nombre_desc' ? 'selected' : '' }}>Nombre Z-A</option>
                    <option value="recientes" {{ request('orden') === 'recientes' ? 'selected' : '' }}>Más recientes</option>
                    <option value="antiguos" {{ request('orden') === 'antiguos' ? 'selected' : '' }}>Más antiguos</option>
                </select>
            </div>

            <div class="filtro-acciones">
                <button type="submit"
                        class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors">
                    Filtrar
                </button>
                <a href="{{ route('clientes.cuentasWeb') }}"
                   class="px-4 py-2 bg-gray-100 dark:bg-slate-800 text-gray-700 dark:text-text-primary-dark text-sm font-medium rounded-lg hover:bg-gray-200 dark:hover:bg-slate-700 transition-colors">
                    Limpiar
                </a>
            </div>
        </form>
    </x-filtros-panel>

    @include('partials.filtros-activos', ['excepto' => ['page']])

    @if($cuentas->isEmpty())
        <div class="py-12 text-center text-sm text-gray-500 dark:text-text-secondary-dark">
            {{ request()->hasAny(['q', 'estado']) ? 'No hay cuentas web que coincidan con los filtros.' : 'Aún no hay cuentas web registradas.' }}
        </div>
    @else
        <x-lista-movil id="cuentas-web-cards" :items="$cuentas" vista="clientes.partials.cuentas-web-card" class="mb-4" />

        <div class="max-md:hidden overflow-x-auto rounded-lg border border-main bg-surface">
            <table class="min-w-full divide-y divide-main">
                <thead class="bg-gray-50 dark:bg-slate-800/50">
                    <tr>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Cliente</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Correo</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Estado</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Verificación</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Último acceso</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Google</th>
                        <th scope="col" class="px-4 py-4 md:px-6 md:py-6 text-left text-xs font-medium text-gray-500 dark:text-text-secondary-dark uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-main bg-surface">
                    @include('clientes.partials.cuentas-web-filas', ['cuentas' => $cuentas])
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $cuentas->links() }}
        </div>
    @endif

</div>
@endsection
