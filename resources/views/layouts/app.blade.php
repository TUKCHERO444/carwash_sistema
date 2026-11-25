<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.theme-script')
</head>
<body data-caja-abierta="{{ $cajaAbiertaGlobal ? '1' : '0' }}" data-caja-activa="{{ $cajaActivaGlobal ? '1' : '0' }}" data-caja-url="{{ route('caja.index') }}" class="flex h-screen bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-text-primary-dark overflow-hidden transition-colors duration-300 print:overflow-visible print:h-auto">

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
        <nav aria-label="Navegación principal" class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                      {{ request()->routeIs('dashboard') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            {{-- Caja --}}
            @can('acceso-caja')
            <a href="{{ route('caja.index') }}"
               class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                      {{ $cajaActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                          d="M9 14h6m2 0a2 2 0 002-2V9a2 2 0 00-2-2h-2m-6 0H7a2 2 0 00-2 2v3a2 2 0 002 2m0 0v2a2 2 0 002 2h6a2 2 0 002-2v-2m-8 0h6"/>
                </svg>
                Caja
            </a>
            @endcan

            {{-- Gestión de Ventas --}}
            @can('acceso-ventas')
            <div data-dropdown="gestion-ventas">
                <button data-dropdown-toggle="gestion-ventas"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $gestionVentasActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                               d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span class="flex-1 text-left">Gestión de Ventas</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $gestionVentasActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="gestion-ventas"
                     class="{{ $gestionVentasActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    <a href="{{ route('ventas.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ $ventasActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Ventas
                    </a>
                    <a href="{{ route('lavados.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ $lavadosActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Lavados
                    </a>
                    <a href="{{ route('cambio-aceite.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ $cambioAceiteActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Cambio de Aceite
                    </a>
                </div>
            </div>
            @endcan

            @canany(['acceso-usuarios', 'acceso-roles', 'acceso-trabajadores', 'acceso-asistencia'])
            <div data-dropdown="user-management">
                <button data-dropdown-toggle="user-management"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $userManagementActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <span class="flex-1 text-left">Gestión de usuarios</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $userManagementActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="user-management"
                     class="{{ $userManagementActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    @can('acceso-usuarios')
                    <a href="{{ route('users.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('users.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Usuarios
                    </a>
                    @endcan
                    @can('acceso-roles')
                    <a href="{{ route('roles.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('roles.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Roles
                    </a>
                    @endcan
                    @can('acceso-trabajadores')
                     <a href="{{ route('trabajadores.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('trabajadores.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Trabajadores
                    </a>
                    @endcan
                    @can('acceso-asistencia')
                     <a href="{{ route('asistencia.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('asistencia.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Asistencia
                    </a>
                    @endcan
                </div>
            </div>
            @endcanany

            @can('acceso-inventario')
            <div data-dropdown="product-management">
                <button data-dropdown-toggle="product-management"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $productManagementActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span class="flex-1 text-left">Gestión de productos</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $productManagementActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="product-management"
                     class="{{ $productManagementActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    <a href="{{ route('productos.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('productos.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Productos
                    </a>
                    <a href="{{ route('categorias.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ $categoriasActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Categorías
                    </a>
                    <a href="{{ route('marcas.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('marcas.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Marcas
                    </a>
                </div>
            </div>
            @endcan

            @canany(['acceso-tipos-vehiculo', 'acceso-vehiculos', 'acceso-metodos-pago', 'acceso-servicios', 'acceso-clientes', 'acceso-proveedores'])
            <div data-dropdown="gestion-administrativa">
                <button data-dropdown-toggle="gestion-administrativa"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $gestionAdministrativaActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2 2h8l2-2z"/>
                    </svg>
                    <span class="flex-1 text-left">Gestión Administrativa</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $gestionAdministrativaActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="gestion-administrativa"
                     class="{{ $gestionAdministrativaActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    @can('acceso-tipos-vehiculo')
                    <a href="{{ route('tipos-vehiculo.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('tipos-vehiculo.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Tipos de vehículo
                    </a>
                    @endcan
                    @can('acceso-servicios')
                    <a href="{{ route('servicios.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('servicios.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Servicios
                    </a>
                    @endcan
                    @can('acceso-clientes')
                    <a href="{{ route('clientes.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('clientes.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Clientes
                    </a>
                    @endcan
                    @can('acceso-vehiculos')
                    <a href="{{ route('vehiculos.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('vehiculos.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Vehículos
                    </a>
                    @endcan
                    @can('acceso-metodos-pago')
                    <a href="{{ route('metodos-pago.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('metodos-pago.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Métodos de pago
                    </a>
                    @endcan
@can('acceso-proveedores')
                    <a href="{{ route('proveedores.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                             {{ request()->routeIs('proveedores.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Proveedores
                    </a>
                    @endcan
                    @can('acceso-ajustes')
                    <a href="{{ route('ajustes.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                             {{ request()->routeIs('ajustes.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Ajustes
                    </a>
                    @endcan
                    @can('acceso-compras')
                    <a href="{{ route('compras.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                             {{ request()->routeIs('compras.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Compras
                    </a>
                    @endcan
                </div>
            </div>
            @endcanany

            @can('acceso-contenido-web')
            <div data-dropdown="sitio-web">
                <button data-dropdown-toggle="sitio-web"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $sitioWebActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                    </svg>
                    <span class="flex-1 text-left">Sitio web</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $sitioWebActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="sitio-web"
                     class="{{ $sitioWebActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    <a href="{{ route('contenido-web.edit') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('contenido-web.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Contenido de la web
                    </a>
                </div>
            </div>
            @endcan

            @canany(['acceso-auditoria', 'acceso-reportes'])
            <div data-dropdown="auditoria">
                <button data-dropdown-toggle="auditoria"
                        class="w-full flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                               {{ $auditoriaActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span class="flex-1 text-left">Auditoría</span>
                    <svg data-chevron
                         class="w-4 h-4 transition-transform {{ $auditoriaActive ? 'rotate-180' : '' }}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div data-dropdown-menu="auditoria"
                     class="{{ $auditoriaActive ? '' : 'hidden' }} ml-4 mt-1 space-y-1">
                    @can('acceso-auditoria')
                    <a href="{{ route('kardex.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ $kardexActive ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Kardex
                    </a>
                    <a href="{{ route('auditoria.acciones.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('auditoria.acciones.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Acciones
                    </a>
                    @endcan
                    @can('acceso-reportes')
                    <a href="{{ route('reportes.index') }}"
                       class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors
                              {{ request()->routeIs('reportes.*') ? 'bg-gray-800 text-white font-semibold' : 'text-gray-400 hover:bg-gray-800 hover:text-white' }}">
                        Resumen de reportes
                    </a>
                    @endcan
                </div>
            </div>
            @endcanany
        </nav>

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
    <main class="flex-1 overflow-y-auto pb-[77px] lg:pb-0 print:overflow-visible print:pb-0">
        @yield('content')
    </main>

    {{-- Bottom Nav: visible en móvil (<1024px), oculto en desktop y al imprimir --}}
    <nav aria-label="Navegación móvil"
         class="lg:hidden fixed bottom-0 left-0 right-0 bg-gray-900 border-t border-gray-800 flex justify-around items-center h-[77px] z-50 print:hidden">
        <a href="{{ route('dashboard') }}"
           class="flex-1 flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                  {{ request()->routeIs('dashboard') ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Dashboard
        </a>
 
        {{-- Caja --}}
        @can('acceso-caja')
        <a href="{{ route('caja.index') }}"
           class="flex-1 flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                  {{ $cajaActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M9 14h6m2 0a2 2 0 002-2V9a2 2 0 00-2-2h-2m-6 0H7a2 2 0 00-2 2v3a2 2 0 002 2m0 0v2a2 2 0 002 2h6a2 2 0 002-2v-2m-8 0h6"/>
            </svg>
            Caja
        </a>
        @endcan

        {{-- Gestión de Ventas --}}
        @can('acceso-ventas')
        <div data-dropdown="gestion-ventas-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="gestion-ventas-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $gestionVentasActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                Ventas
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $gestionVentasActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="gestion-ventas-mobile"
                 {{ $gestionVentasActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $gestionVentasActive ? '' : 'hidden' }}">
                <a href="{{ route('ventas.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ $ventasActive ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Ventas
                </a>
                <a href="{{ route('lavados.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ $lavadosActive ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Lavados
                </a>
                <a href="{{ route('cambio-aceite.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ $cambioAceiteActive ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Cambio de Aceite
                </a>
            </div>
        </div>
        @endcan

        @canany(['acceso-usuarios', 'acceso-roles', 'acceso-trabajadores', 'acceso-asistencia'])
        <div data-dropdown="user-management-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="user-management-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $userManagementActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                Gestión de usuarios
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $userManagementActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="user-management-mobile"
                 {{ $userManagementActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $userManagementActive ? '' : 'hidden' }}">
                @can('acceso-usuarios')
                <a href="{{ route('users.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('users.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Usuarios
                </a>
                @endcan
                @can('acceso-roles')
                <a href="{{ route('roles.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('roles.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Roles
                </a>
                @endcan
                @can('acceso-trabajadores')
                <a href="{{ route('trabajadores.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('trabajadores.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Trabajadores
                </a>
                @endcan
                @can('acceso-asistencia')
                <a href="{{ route('asistencia.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('asistencia.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Asistencia
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        @can('acceso-inventario')
        <div data-dropdown="product-management-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="product-management-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $productManagementActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                Gestión de productos
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $productManagementActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="product-management-mobile"
                 {{ $productManagementActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $productManagementActive ? '' : 'hidden' }}">
                <a href="{{ route('productos.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('productos.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Productos
                </a>
                <a href="{{ route('categorias.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ $categoriasActive ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Categorías
                </a>
                <a href="{{ route('marcas.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('marcas.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Marcas
                </a>
            </div>
        </div>
        @endcan

        @canany(['acceso-tipos-vehiculo', 'acceso-vehiculos', 'acceso-metodos-pago', 'acceso-servicios', 'acceso-clientes', 'acceso-proveedores'])
        <div data-dropdown="gestion-administrativa-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="gestion-administrativa-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $gestionAdministrativaActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10l2 2h8l2-2z"/>
                </svg>
                Gestión Adm.
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $gestionAdministrativaActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="gestion-administrativa-mobile"
                 {{ $gestionAdministrativaActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $gestionAdministrativaActive ? '' : 'hidden' }}">
                @can('acceso-tipos-vehiculo')
                <a href="{{ route('tipos-vehiculo.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('tipos-vehiculo.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Tipos de vehículo
                </a>
                @endcan
                @can('acceso-servicios')
                <a href="{{ route('servicios.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('servicios.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Servicios
                </a>
                @endcan
                @can('acceso-clientes')
                <a href="{{ route('clientes.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('clientes.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Clientes
                </a>
                @endcan
                @can('acceso-vehiculos')
                <a href="{{ route('vehiculos.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('vehiculos.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Vehículos
                </a>
                 @endcan
                @can('acceso-metodos-pago')
                <a href="{{ route('metodos-pago.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('metodos-pago.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Métodos de pago
                </a>
                @endcan
@can('acceso-proveedores')
                <a href="{{ route('proveedores.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                         {{ request()->routeIs('proveedores.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Proveedores
                </a>
                @endcan
                @can('acceso-ajustes')
                <a href="{{ route('ajustes.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                         {{ request()->routeIs('ajustes.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Ajustes
                </a>
                @endcan
                @can('acceso-compras')
                <a href="{{ route('compras.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                         {{ request()->routeIs('compras.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Compras
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        @can('acceso-contenido-web')
        <div data-dropdown="sitio-web-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="sitio-web-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $sitioWebActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
                Sitio web
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $sitioWebActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="sitio-web-mobile"
                 {{ $sitioWebActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $sitioWebActive ? '' : 'hidden' }}">
                <a href="{{ route('contenido-web.edit') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('contenido-web.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Contenido de la web
                </a>
            </div>
        </div>
        @endcan

        @canany(['acceso-auditoria', 'acceso-reportes'])
        <div data-dropdown="auditoria-mobile" class="flex-1 relative">
            <button data-dropdown-toggle="auditoria-mobile"
                    class="w-full flex flex-col items-center gap-1 py-2 text-[10px] font-medium transition-colors
                           {{ $auditoriaActive ? 'text-blue-400' : 'text-gray-400 hover:text-white' }}">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                Auditoría
                <svg data-chevron
                     class="w-3 h-3 transition-transform {{ $auditoriaActive ? 'rotate-180' : '' }}"
                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div data-dropdown-menu="auditoria-mobile"
                 {{ $auditoriaActive ? 'data-persistent' : '' }}
                 class="absolute bottom-[77px] left-1/2 -translate-x-1/2 bg-gray-800 border border-gray-700 rounded-lg shadow-2xl min-w-max
                        {{ $auditoriaActive ? '' : 'hidden' }}">
                @can('acceso-auditoria')
                <a href="{{ route('kardex.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ $kardexActive ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Kardex
                </a>
                <a href="{{ route('auditoria.acciones.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('auditoria.acciones.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Acciones
                </a>
                @endcan
                @can('acceso-reportes')
                <a href="{{ route('reportes.index') }}"
                   class="flex items-center gap-2 px-4 py-2 text-sm font-medium transition-colors
                          {{ request()->routeIs('reportes.*') ? 'text-blue-400 bg-gray-700' : 'text-gray-300 hover:bg-gray-700 hover:text-white' }}">
                    Resumen de reportes
                </a>
                @endcan
            </div>
        </div>
        @endcanany

        {{-- Botón cambio de tema (móvil) --}}
        <button data-theme-toggle
                class="flex-1 flex flex-col items-center gap-1 py-2 text-[10px] font-medium text-gray-400 hover:text-white transition-colors"
                aria-label="Cambiar tema">
            <svg data-theme-icon="dark" class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/>
            </svg>
            <svg data-theme-icon="light" class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20">
                <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"/>
            </svg>
            Tema
        </button>
    </nav>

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

